<?php

declare(strict_types=1);

namespace Web2project\Dev\PHPStan;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\AssignOp;
use PhpParser\Node\Expr\AssignRef;
use PhpParser\Node\Expr\BinaryOp;
use PhpParser\Node\Expr\Cast;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\Include_;
use PhpParser\Node\Expr\Match_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Ternary;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Identifier;
use PhpParser\Node\InterpolatedStringPart;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar;
use PhpParser\Node\Scalar\InterpolatedString;
use PhpParser\Node\Stmt;
use PhpParser\NodeVisitorAbstract;

/**
 * Marks the variables that QueryConcatenationRule may accept although PHPStan
 *   doesn't know their value: those whose value, on every path to where they
 *   are read, was last set from a quoting call.
 *
 *     $subtree = $q->quote($path . '/%');
 *     $q->addWhere('task_path_enumeration LIKE ' . $subtree);
 *
 * A value counts as quoted when it is a literal, an (int), (float) or (bool)
 *   cast, a call of one of QueryConcatenationRule's quoting methods or
 *   functions, a variable already marked, or a concatenation or ternary of
 *   these. Types aren't known here, so a date's format() and implode() of
 *   numbers don't count; the rule still accepts them where it sees the call.
 *
 * The walk follows the code's structure: a variable set in only one branch of
 *   an if, a switch or a try isn't marked after it, and one set to anything
 *   else anywhere in a loop isn't marked anywhere in that loop or after it.
 *   Anything that may set a variable in a way the walk can't follow (a
 *   reference, global, static, list(), foreach, catch, $$name, extract(),
 *   parse_str(), include, or passing the variable itself to a call, which may
 *   take it by reference) leaves it unmarked. Parameters and variables from
 *   elsewhere are never marked.
 *
 * Each variable read gets the attribute ATTRIBUTE, true or false.
 */
final class SafelyAssignedVariables extends NodeVisitorAbstract
{
    public const ATTRIBUTE = 'w2pSafelyAssigned';

    /** Functions that may set any variable of the scope they are called in. */
    private const SETS_ANY_VARIABLE = ['extract', 'parse_str', 'get_defined_vars'];

    /**
     * Names of the variables set to something else inside each loop being
     *   walked, innermost last.
     *
     * @var list<array<string, true>>
     */
    private array $loopWrites = [];

    /**
     * @param Node[] $nodes
     */
    public function beforeTraverse(array $nodes): ?array
    {
        $this->loopWrites = [];
        $this->block($nodes, []);

        return null;
    }

    /**
     * The marked variables after some statements.
     *
     * @param Node[] $stmts
     * @param array<string, true> $safe the variables marked before them
     *
     * @return array<string, true>
     */
    private function block(array $stmts, array $safe): array
    {
        foreach ($stmts as $stmt) {
            $safe = $stmt instanceof Stmt ? $this->stmt($stmt, $safe) : $this->expr($stmt, $safe);
        }

        return $safe;
    }

    /**
     * @param array<string, true> $safe
     *
     * @return array<string, true>
     */
    private function stmt(Stmt $stmt, array $safe): array
    {
        if ($stmt instanceof Stmt\Expression) {
            return $this->expr($stmt->expr, $safe);
        }
        if ($stmt instanceof Stmt\Function_ || $stmt instanceof Stmt\ClassMethod) {
            $this->block($stmt->stmts ?? [], []);

            return $safe;
        }
        if ($stmt instanceof Stmt\ClassLike) {
            foreach ($stmt->stmts as $member) {
                if ($member instanceof Stmt\ClassMethod) {
                    $this->block($member->stmts ?? [], []);
                }
            }

            return $safe;
        }
        if ($stmt instanceof Stmt\If_) {
            $safe = $this->expr($stmt->cond, $safe);
            $ends = [$this->block($stmt->stmts, $safe)];
            foreach ($stmt->elseifs as $elseif) {
                $safe = $this->expr($elseif->cond, $safe);
                $ends[] = $this->block($elseif->stmts, $safe);
            }
            $ends[] = null === $stmt->else ? $safe : $this->block($stmt->else->stmts, $safe);

            return $this->merge(...$ends);
        }
        if ($stmt instanceof Stmt\Switch_) {
            $safe = $this->expr($stmt->cond, $safe);
            $ends = [];
            $previous = null;
            $hasDefault = false;
            foreach ($stmt->cases as $case) {
                $hasDefault = $hasDefault || null === $case->cond;
                // A case without a break goes on into the next one.
                $start = null === $previous ? $safe : $this->merge($safe, $previous);
                if (null !== $case->cond) {
                    $start = $this->expr($case->cond, $start);
                }
                $previous = $this->block($case->stmts, $start);
                $ends[] = $previous;
            }
            if (!$hasDefault) {
                $ends[] = $safe;
            }

            return [] === $ends ? $safe : $this->merge(...$ends);
        }
        if ($stmt instanceof Stmt\For_) {
            $safe = $this->exprs($stmt->init, $safe);

            return $this->loop($safe, function (array $start) use ($stmt): array {
                $start = $this->exprs($stmt->cond, $start);
                $start = $this->block($stmt->stmts, $start);

                return $this->exprs($stmt->loop, $start);
            });
        }
        if ($stmt instanceof Stmt\Foreach_) {
            $safe = $this->expr($stmt->expr, $safe);

            return $this->loop($safe, function (array $start) use ($stmt): array {
                $start = $this->unmarkTargets($stmt->valueVar, $start);
                if (null !== $stmt->keyVar) {
                    $start = $this->unmarkTargets($stmt->keyVar, $start);
                }

                return $this->block($stmt->stmts, $start);
            });
        }
        if ($stmt instanceof Stmt\While_ || $stmt instanceof Stmt\Do_) {
            return $this->loop($safe, function (array $start) use ($stmt): array {
                if ($stmt instanceof Stmt\While_) {
                    $start = $this->expr($stmt->cond, $start);
                }
                $start = $this->block($stmt->stmts, $start);

                return $stmt instanceof Stmt\Do_ ? $this->expr($stmt->cond, $start) : $start;
            });
        }
        if ($stmt instanceof Stmt\TryCatch) {
            $this->loopWrites[] = [];
            $tryEnd = $this->block($stmt->stmts, $safe);
            $tryWrites = array_pop($this->loopWrites);
            $this->addWrites($tryWrites);
            // A catch can start anywhere in the try.
            $catchStart = array_diff_key($this->merge($safe, $tryEnd), $tryWrites);
            $ends = [$tryEnd];
            foreach ($stmt->catches as $catch) {
                $start = $catchStart;
                if (null !== $catch->var) {
                    $start = $this->unmarkTargets($catch->var, $start);
                }
                $ends[] = $this->block($catch->stmts, $start);
            }
            $safe = $this->merge(...$ends);
            if (null !== $stmt->finally) {
                $safe = $this->block($stmt->finally->stmts, array_diff_key($safe, $tryWrites));
            }

            return $safe;
        }
        if ($stmt instanceof Stmt\Global_ || $stmt instanceof Stmt\Static_) {
            $vars = $stmt instanceof Stmt\Global_ ? $stmt->vars : array_map(static fn ($v) => $v->var, $stmt->vars);
            foreach ($vars as $var) {
                $safe = $this->unmarkTargets($var, $safe);
            }

            return $safe;
        }
        if ($stmt instanceof Stmt\Unset_) {
            foreach ($stmt->vars as $var) {
                $safe = $this->unmarkTargets($var, $safe);
            }

            return $safe;
        }
        if ($stmt instanceof Stmt\Namespace_ || $stmt instanceof Stmt\Declare_ || $stmt instanceof Stmt\Block) {
            return $this->block($stmt->stmts ?? [], $safe);
        }

        // Anything else (return, echo, const, ...): its expressions are read in
        // order; statements inside it are walked as if they might not run.
        foreach ($stmt->getSubNodeNames() as $name) {
            $sub = $stmt->$name;
            if ($sub instanceof Expr) {
                $safe = $this->expr($sub, $safe);
            } elseif (is_array($sub)) {
                $exprs = array_filter($sub, static fn ($n) => $n instanceof Expr);
                $stmts = array_filter($sub, static fn ($n) => $n instanceof Stmt);
                $safe = $this->exprs($exprs, $safe);
                if ([] !== $stmts) {
                    $safe = $this->merge($safe, $this->block($stmts, $safe));
                }
            }
        }

        return $safe;
    }

    /**
     * A loop's body is walked twice: first to find what an earlier pass leaves
     *   set when the body starts again, then to mark the reads.
     *
     * @param array<string, true> $safe
     * @param callable(array<string, true>): array<string, true> $body
     *
     * @return array<string, true>
     */
    private function loop(array $safe, callable $body): array
    {
        $this->loopWrites[] = [];
        $end = $body($safe);
        $writes = array_pop($this->loopWrites);

        // A later pass, or a continue, may start with what anything in the
        // body set, and a break may leave with it.
        $start = array_diff_key($this->merge($safe, $end), $writes);
        $this->loopWrites[] = [];
        $end = $body($start);
        $writes += array_pop($this->loopWrites);
        $this->addWrites($writes);

        return array_diff_key($this->merge($start, $end), $writes);
    }

    /**
     * @param array<Expr|null> $exprs
     * @param array<string, true> $safe
     *
     * @return array<string, true>
     */
    private function exprs(array $exprs, array $safe): array
    {
        foreach ($exprs as $expr) {
            if (null !== $expr) {
                $safe = $this->expr($expr, $safe);
            }
        }

        return $safe;
    }

    /**
     * Marks the variables read in an expression, and returns the marked
     *   variables after it.
     *
     * @param array<string, true> $safe
     *
     * @return array<string, true>
     */
    private function expr(Node $expr, array $safe): array
    {
        if ($expr instanceof Variable) {
            if (is_string($expr->name)) {
                $expr->setAttribute(self::ATTRIBUTE, isset($safe[$expr->name]));

                return $safe;
            }

            return $this->expr($expr->name, $safe);
        }
        if ($expr instanceof Assign) {
            $safe = $this->expr($expr->expr, $safe);
            if ($expr->var instanceof Variable && is_string($expr->var->name)) {
                return $this->set($expr->var->name, $this->isQuoted($expr->expr, $safe), $safe);
            }

            return $this->unmarkTargets($expr->var, $safe);
        }
        if ($expr instanceof AssignOp) {
            $safe = $this->expr($expr->expr, $safe);
            if ($expr->var instanceof Variable && is_string($expr->var->name)) {
                $quoted = $expr instanceof AssignOp\Concat
                    && isset($safe[$expr->var->name]) && $this->isQuoted($expr->expr, $safe);

                return $this->set($expr->var->name, $quoted, $safe);
            }

            return $this->unmarkTargets($expr->var, $safe);
        }
        if ($expr instanceof AssignRef) {
            $safe = $this->unmarkTargets($expr->expr, $safe);

            return $this->unmarkTargets($expr->var, $safe);
        }
        if ($expr instanceof Closure) {
            foreach ($expr->uses as $use) {
                if ($use->byRef) {
                    $safe = $this->unmarkTargets($use->var, $safe);
                }
            }
            $this->block($expr->stmts, []);

            return $safe;
        }
        if ($expr instanceof ArrowFunction) {
            // It sees the variables as they are when it is made.
            $this->expr($expr->expr, $safe);

            return $safe;
        }
        if ($expr instanceof Include_) {
            $this->expr($expr->expr, $safe);

            return [];
        }
        if ($expr instanceof BinaryOp\BooleanAnd || $expr instanceof BinaryOp\BooleanOr
            || $expr instanceof BinaryOp\LogicalAnd || $expr instanceof BinaryOp\LogicalOr
            || $expr instanceof BinaryOp\Coalesce) {
            $safe = $this->expr($expr->left, $safe);

            return $this->merge($safe, $this->expr($expr->right, $safe));
        }
        if ($expr instanceof Ternary) {
            $safe = $this->expr($expr->cond, $safe);
            $if = null === $expr->if ? $safe : $this->expr($expr->if, $safe);

            return $this->merge($if, $this->expr($expr->else, $safe));
        }
        if ($expr instanceof Match_) {
            $safe = $this->expr($expr->cond, $safe);
            $ends = [$safe];
            foreach ($expr->arms as $arm) {
                $start = $this->exprs($arm->conds ?? [], $safe);
                $ends[] = $this->expr($arm->body, $start);
            }

            return $this->merge(...$ends);
        }
        if ($expr instanceof FuncCall || $expr instanceof MethodCall || $expr instanceof NullsafeMethodCall
            || $expr instanceof StaticCall || $expr instanceof Expr\New_) {
            $safe = $this->callTarget($expr, $safe);
            foreach ($expr->getArgs() as $arg) {
                $safe = $this->expr($arg->value, $safe);
            }
            if ($expr instanceof FuncCall && $expr->name instanceof Name
                && in_array($expr->name->toLowerString(), self::SETS_ANY_VARIABLE, true)) {
                return [];
            }
            if ($this->isQuoted($expr, $safe)) {
                // The quoting calls take nothing by reference.
                return $safe;
            }
            // A variable passed as it is may be taken by reference.
            foreach ($expr->getArgs() as $arg) {
                if ($arg->value instanceof Variable || $arg->value instanceof Expr\ArrayDimFetch
                    || $arg->value instanceof Expr\PropertyFetch) {
                    $safe = $this->unmarkTargets($arg->value, $safe);
                }
            }

            return $safe;
        }

        foreach ($expr->getSubNodeNames() as $name) {
            $sub = $expr->$name;
            if ($sub instanceof Node) {
                $safe = $this->subNode($sub, $safe);
            } elseif (is_array($sub)) {
                foreach ($sub as $item) {
                    if ($item instanceof Node) {
                        $safe = $this->subNode($item, $safe);
                    }
                }
            }
        }

        return $safe;
    }

    /**
     * @param array<string, true> $safe
     *
     * @return array<string, true>
     */
    private function subNode(Node $node, array $safe): array
    {
        if ($node instanceof Expr || $node instanceof Arg || $node instanceof ArrayItem) {
            return $this->expr($node, $safe);
        }

        return $safe;
    }

    /**
     * Walks the object or class a call is made on, and the name if it is an
     *   expression.
     *
     * @param FuncCall|MethodCall|NullsafeMethodCall|StaticCall|Expr\New_ $call
     * @param array<string, true> $safe
     *
     * @return array<string, true>
     */
    private function callTarget(Expr $call, array $safe): array
    {
        if ($call instanceof MethodCall || $call instanceof NullsafeMethodCall) {
            $safe = $this->expr($call->var, $safe);
        } elseif (($call instanceof StaticCall || $call instanceof Expr\New_) && $call->class instanceof Expr) {
            $safe = $this->expr($call->class, $safe);
        }
        if (!$call instanceof Expr\New_ && $call->name instanceof Expr) {
            $safe = $this->expr($call->name, $safe);
        }

        return $safe;
    }

    /**
     * True when the value of an expression is quoted, a literal or a number,
     *   by its shape alone.
     *
     * @param array<string, true> $safe
     */
    private function isQuoted(Expr $expr, array $safe): bool
    {
        if ($expr instanceof Scalar\String_ || $expr instanceof Scalar\Int_ || $expr instanceof Scalar\Float_) {
            return true;
        }
        if ($expr instanceof ConstFetch) {
            return in_array($expr->name->toLowerString(), ['true', 'false', 'null'], true);
        }
        if ($expr instanceof Cast\Int_ || $expr instanceof Cast\Double || $expr instanceof Cast\Bool_) {
            return true;
        }
        if ($expr instanceof Variable) {
            return is_string($expr->name) && isset($safe[$expr->name]);
        }
        if ($expr instanceof BinaryOp\Concat) {
            return $this->isQuoted($expr->left, $safe) && $this->isQuoted($expr->right, $safe);
        }
        if ($expr instanceof InterpolatedString) {
            foreach ($expr->parts as $part) {
                if (!$part instanceof InterpolatedStringPart && !$this->isQuoted($part, $safe)) {
                    return false;
                }
            }

            return true;
        }
        if ($expr instanceof Ternary) {
            return $this->isQuoted($expr->if ?? $expr->cond, $safe) && $this->isQuoted($expr->else, $safe);
        }
        if ($expr instanceof MethodCall || $expr instanceof NullsafeMethodCall || $expr instanceof StaticCall) {
            if (!$expr->name instanceof Identifier) {
                return false;
            }
            $method = $expr->name->toLowerString();

            return in_array($method, QueryConcatenationRule::QUOTING_METHODS, true) || str_starts_with($method, 'dbfn');
        }
        if ($expr instanceof FuncCall && $expr->name instanceof Name) {
            return in_array($expr->name->toLowerString(), QueryConcatenationRule::QUOTING_FUNCTIONS, true);
        }

        return false;
    }

    /**
     * @param array<string, true> $safe
     *
     * @return array<string, true>
     */
    private function set(string $name, bool $quoted, array $safe): array
    {
        if ($quoted) {
            $safe[$name] = true;

            return $safe;
        }
        unset($safe[$name]);
        $this->addWrites([$name => true]);

        return $safe;
    }

    /**
     * Unmarks every variable an expression may set: a variable, the variable
     *   an element or property belongs to, or the variables of a list().
     *   A $$name clears them all.
     *
     * @param array<string, true> $safe
     *
     * @return array<string, true>
     */
    private function unmarkTargets(Node $target, array $safe): array
    {
        if ($target instanceof Variable) {
            if (!is_string($target->name)) {
                return [];
            }

            return $this->set($target->name, false, $safe);
        }
        if ($target instanceof Expr\ArrayDimFetch || $target instanceof Expr\PropertyFetch
            || $target instanceof Expr\NullsafePropertyFetch) {
            if ($target instanceof Expr\ArrayDimFetch && null !== $target->dim) {
                $safe = $this->expr($target->dim, $safe);
            }

            return $this->unmarkTargets($target->var, $safe);
        }
        if ($target instanceof Expr\List_ || $target instanceof Expr\Array_) {
            foreach ($target->items as $item) {
                if (null !== $item) {
                    $safe = $this->unmarkTargets($item->value, $safe);
                }
            }

            return $safe;
        }
        if ($target instanceof Expr) {
            return $this->expr($target, $safe);
        }

        return $safe;
    }

    /**
     * @param array<string, true> $writes
     */
    private function addWrites(array $writes): void
    {
        if ([] === $this->loopWrites) {
            return;
        }
        $innermost = array_pop($this->loopWrites);
        $this->loopWrites[] = $innermost + $writes;
    }

    /**
     * The variables marked at the end of every one of the paths given.
     *
     * @param array<string, true> ...$paths
     *
     * @return array<string, true>
     */
    private function merge(array ...$paths): array
    {
        $safe = array_shift($paths) ?? [];
        foreach ($paths as $path) {
            $safe = array_intersect_key($safe, $path);
        }

        return $safe;
    }
}

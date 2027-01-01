<?php

declare(strict_types=1);

namespace Web2project\Dev\PHPStan;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp\Concat;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Ternary;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\InterpolatedStringPart;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\InterpolatedString;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\BooleanType;
use PHPStan\Type\FloatType;
use PHPStan\Type\IntegerType;
use PHPStan\Type\NullType;
use PHPStan\Type\Type;
use PHPStan\Type\UnionType;

/**
 * Reports SQL built by concatenation, in the query methods that take raw SQL,
 *   when a part of it may be an unquoted value.
 *
 * Checked: the first argument of addWhere(), addHaving() and addOrder(), and
 *   the join condition (third argument) of addJoin(), leftJoin(), innerJoin()
 *   and rightJoin(), on w2p_Database_Query or a value whose class PHPStan
 *   doesn't know. Only concatenations (`.` and "...$x...") are checked: a
 *   plain variable is not.
 *
 * A part is accepted when PHPStan knows it is a literal, a number, a boolean
 *   or null, or when it comes from quote(), quoteLike(), quote_db(),
 *   nameQuoted(), prepare() or a dbfn*() method; from w2PsafeIdentifier(),
 *   w2PsafeOrderBy(), w2PsqlDateTime(), intval(), date() or gmdate(); from a
 *   date object's format(); or from implode() of numbers. A variable is
 *   accepted when, on every path to it, it was last set from one of those
 *   calls (SafelyAssignedVariables marks them). Anything else should go
 *   through addWhereEquals(), addWhereIn(), a cast or quote().
 *
 * The places that existed when the rule was added are in phpstan-baseline.neon.
 *
 * @implements Rule<MethodCall>
 */
final class QueryConcatenationRule implements Rule
{
    private const QUERY_CLASS = 'w2p_Database_Query';

    /** Method name (lower case) => index of the argument that holds raw SQL. */
    private const CHECKED = [
        'addwhere' => 0,
        'addhaving' => 0,
        'addorder' => 0,
        'addjoin' => 2,
        'leftjoin' => 2,
        'innerjoin' => 2,
        'rightjoin' => 2,
    ];

    /**
     * Query methods whose result is quoted, a checked name, or SQL that the
     *   query builds itself (a subquery from prepare(), the dbfn*() functions).
     */
    public const QUOTING_METHODS = ['quote', 'quotelike', 'quote_db', 'namequoted', 'prepare'];

    /** Functions whose result is quoted, a checked name, a number or a date. */
    public const QUOTING_FUNCTIONS = ['w2psafeidentifier', 'w2psafeorderby', 'w2psqldatetime', 'intval', 'date', 'gmdate'];

    /** Date classes whose format() gives a date, not a value from outside. */
    private const DATE_CLASSES = ['DateTimeInterface', 'Date', 'w2p_Utilities_Date'];

    public function getNodeType(): string
    {
        return MethodCall::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        if (!$node->name instanceof Identifier) {
            return [];
        }
        $method = $node->name->toLowerString();
        if (!array_key_exists($method, self::CHECKED)) {
            return [];
        }
        if (!$this->mayBeQuery($scope->getType($node->var))) {
            return [];
        }
        $args = $node->getArgs();
        $index = self::CHECKED[$method];
        if (!isset($args[$index])) {
            return [];
        }
        $sql = $args[$index]->value;
        if (!$sql instanceof Concat && !$sql instanceof InterpolatedString) {
            return [];
        }
        $unsafe = $this->firstUnsafePart($sql, $scope);
        if (null === $unsafe) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf(
                'SQL passed to %s() is concatenated with a value that may not be quoted.',
                $node->name->toString()
            ))
                ->identifier('w2p.queryConcatenation')
                ->line($unsafe->getStartLine())
                ->tip('Use addWhereEquals() or addWhereIn(), cast the value to int, or quote it with $q->quote().')
                ->build(),
        ];
    }

    /**
     * True for w2p_Database_Query and its subclasses, and for values whose
     *   class PHPStan doesn't know (mixed, or an object of no known class).
     */
    private function mayBeQuery(Type $type): bool
    {
        if ([] === $type->getObjectClassNames()) {
            return !$type->isObject()->no();
        }
        foreach ($type->getObjectClassReflections() as $class) {
            if (self::QUERY_CLASS === $class->getName() || $class->isSubclassOf(self::QUERY_CLASS)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The first part of a concatenation that may be an unquoted value, or
     *   null when every part is accepted.
     */
    private function firstUnsafePart(Expr $expr, Scope $scope): ?Expr
    {
        if ($expr instanceof Concat) {
            return $this->firstUnsafePart($expr->left, $scope)
                ?? $this->firstUnsafePart($expr->right, $scope);
        }
        if ($expr instanceof InterpolatedString) {
            foreach ($expr->parts as $part) {
                if ($part instanceof InterpolatedStringPart) {
                    continue;
                }
                $unsafe = $this->firstUnsafePart($part, $scope);
                if (null !== $unsafe) {
                    return $unsafe;
                }
            }

            return null;
        }
        if ($expr instanceof Ternary) {
            $if = $expr->if ?? $expr->cond;

            return $this->firstUnsafePart($if, $scope)
                ?? $this->firstUnsafePart($expr->else, $scope);
        }

        return $this->isSafe($expr, $scope) ? null : $expr;
    }

    /**
     * True when a single part needs no quoting: PHPStan knows its value, or
     *   it is a number, boolean or null, or a quoting call made it.
     */
    private function isSafe(Expr $expr, Scope $scope): bool
    {
        if ($expr instanceof Variable && true === $expr->getAttribute(SafelyAssignedVariables::ATTRIBUTE)) {
            return true;
        }
        if ($this->isQuotingCall($expr, $scope)) {
            return true;
        }

        return $this->isSafeType($scope->getType($expr));
    }

    private function isDate(Type $type): bool
    {
        $classes = $type->getObjectClassReflections();
        if ([] === $classes) {
            return false;
        }
        foreach ($classes as $class) {
            $isDate = false;
            foreach (self::DATE_CLASSES as $dateClass) {
                if ($dateClass === $class->getName() || $class->isSubclassOf($dateClass) || $class->implementsInterface($dateClass)) {
                    $isDate = true;
                }
            }
            if (!$isDate) {
                return false;
            }
        }

        return true;
    }

    private function isSafeType(Type $type): bool
    {
        if ($type->isConstantScalarValue()->yes()) {
            return true;
        }
        if ($type->isNumericString()->yes()) {
            return true;
        }
        $scalar = new UnionType([new IntegerType(), new FloatType(), new BooleanType(), new NullType()]);

        return $scalar->isSuperTypeOf($type)->yes();
    }

    private function isQuotingCall(Expr $expr, Scope $scope): bool
    {
        if ($expr instanceof MethodCall || $expr instanceof StaticCall) {
            if (!$expr->name instanceof Identifier) {
                return false;
            }
            $method = $expr->name->toLowerString();
            if (in_array($method, self::QUOTING_METHODS, true) || str_starts_with($method, 'dbfn')) {
                return true;
            }

            return 'format' === $method && $expr instanceof MethodCall
                && $this->isDate($scope->getType($expr->var));
        }
        if (!$expr instanceof FuncCall || !$expr->name instanceof Name) {
            return false;
        }
        $function = $expr->name->toLowerString();
        if (in_array($function, self::QUOTING_FUNCTIONS, true)) {
            return true;
        }
        if ('implode' !== $function && 'join' !== $function) {
            return false;
        }
        $args = $expr->getArgs();
        $pieces = $args[1] ?? $args[0] ?? null;
        if (null === $pieces) {
            return false;
        }
        $type = $scope->getType($pieces->value);
        if (!$type->isIterable()->yes()) {
            return false;
        }

        return $this->isSafeType($type->getIterableValueType());
    }
}

<?php

declare(strict_types=1);

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use Web2project\Dev\PHPStan\QueryConcatenationRule;

/**
 * The project's PHPStan rule for SQL built by concatenation.
 *
 * @extends RuleTestCase<QueryConcatenationRule>
 */
final class QueryConcatenationRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new QueryConcatenationRule();
    }

    /**
     * The visitor that marks the variables set from a quoting call.
     *
     * @return list<string>
     */
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../../dev/PHPStan/rules.neon'];
    }

    public function testReportsUnquotedValuesOnly(): void
    {
        $tip = 'Use addWhereEquals() or addWhereIn(), cast the value to int, or quote it with $q->quote().';
        $message = static fn (string $method): string
            => 'SQL passed to ' . $method . '() is concatenated with a value that may not be quoted.';

        $this->analyse([__DIR__ . '/data/query-concatenation.php'], [
            [$message('addWhere'), 36, $tip],
            [$message('addWhere'), 37, $tip],
            [$message('addWhere'), 38, $tip],
            [$message('addOrder'), 39, $tip],
            [$message('addHaving'), 40, $tip],
            [$message('addJoin'), 41, $tip],
            [$message('leftJoin'), 42, $tip],
            [$message('addWhere'), 44, $tip],
            [$message('addWhere'), 50, $tip],
            [$message('addWhere'), 88, $tip],
            [$message('addWhere'), 91, $tip],
            [$message('addWhere'), 97, $tip],
            [$message('addWhere'), 101, $tip],
            [$message('addWhere'), 104, $tip],
            [$message('addWhere'), 107, $tip],
            [$message('addWhere'), 110, $tip],
            [$message('addWhere'), 113, $tip],
        ]);
    }
}

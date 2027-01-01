<?php
/**
 * addWhereEquals() and addWhereIn() put values into WHERE as numbers or
 *   quoted strings.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

class w2p_Database_QueryWhereHelpersTest extends CommonSetup
{
    private function sql(callable $build): string
    {
        $q = new w2p_Database_Query();
        $q->addTable('projects');
        $q->addQuery('project_id');
        $build($q);

        return (string) $q->prepare();
    }

    public function testAddWhereEqualsWritesAnIntegerAsANumber(): void
    {
        $sql = $this->sql(function (w2p_Database_Query $q): void {
            $q->addWhereEquals('project_id', 12);
        });

        $this->assertStringContainsString('project_id = 12', $sql);
    }

    public function testAddWhereEqualsQuotesAString(): void
    {
        $sql = $this->sql(function (w2p_Database_Query $q): void {
            $q->addWhereEquals('project_name', "O'Brien");
        });

        $this->assertStringContainsString("project_name = 'O\\'Brien'", $sql);
        $this->assertStringNotContainsString("project_name = 'O'Brien'", $sql);
    }

    public function testAddWhereEqualsWritesNullAsIsNull(): void
    {
        $sql = $this->sql(function (w2p_Database_Query $q): void {
            $q->addWhereEquals('project_owner', null);
        });

        $this->assertStringContainsString('project_owner IS NULL', $sql);
    }

    public function testAddWhereEqualsIgnoresAnInvalidColumn(): void
    {
        $sql = $this->sql(function (w2p_Database_Query $q): void {
            $q->addWhereEquals('project_id; DROP TABLE projects', 1);
        });

        $this->assertStringNotContainsString('WHERE', $sql);
        $this->assertStringNotContainsString('DROP', $sql);
    }

    public function testAddWhereInCastsEachId(): void
    {
        $sql = $this->sql(function (w2p_Database_Query $q): void {
            $q->addWhereIn('project_id', array('3', 7, '9 OR 1=1'));
        });

        $this->assertStringContainsString('project_id IN (3,7,9)', $sql);
    }

    public function testAddWhereInEmptyListUsesZero(): void
    {
        $sql = $this->sql(function (w2p_Database_Query $q): void {
            $q->addWhereIn('project_id', array());
        });

        $this->assertStringContainsString('project_id IN (0)', $sql);
    }

    public function testAddWhereInIgnoresAnInvalidColumn(): void
    {
        $sql = $this->sql(function (w2p_Database_Query $q): void {
            $q->addWhereIn('project_id FROM projects', array(1, 2));
        });

        $this->assertStringNotContainsString('WHERE', $sql);
        $this->assertStringNotContainsString('IN (', $sql);
    }

    public function testAddWhereEqualsAcceptsAPrefixedColumn(): void
    {
        $sql = $this->sql(function (w2p_Database_Query $q): void {
            $q->addWhereEquals('p.project_id', 4);
        });

        $this->assertStringContainsString('p.project_id = 4', $sql);
    }
}

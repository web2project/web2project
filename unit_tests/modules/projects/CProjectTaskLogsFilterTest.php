<?php
/**
 * The Task Logs tab's filters.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

/**
 * A query that keeps the SQL loadList() would run, and runs nothing.
 */
class CProjectTaskLogsFilterTest_Query extends w2p_Database_Query
{
    public $sql = '';

    public function loadList($maxrows = -1, $index = -1)
    {
        $this->sql = (string) $this->prepare();
        return array();
    }
}

class CProjectTaskLogsFilterTest extends CommonSetup
{
    private function sqlFor($user_id, $cost_code)
    {
        $query = new CProjectTaskLogsFilterTest_Query();
        $project = new CProject();
        $project->overrideDatabase($query);
        $project->getTaskLogs(null, 1, $user_id, false, false, $cost_code);

        return $query->sql;
    }

    /**
     * The user and billing code filters come from the request: only their
     *   ids reach the SQL.
     */
    public function testFiltersAreIds()
    {
        $sql = $this->sqlFor('2 OR 1=1', '3) OR (1=1');

        $this->assertStringContainsString('task_log_creator = 2', $sql);
        $this->assertStringContainsString('billingcode_id = 3', $sql);
        $this->assertStringNotContainsString('1=1', $sql);
    }

    public function testNoFilterForZeroOrText()
    {
        foreach (array(0, '0', '', 'abc') as $value) {
            $sql = $this->sqlFor($value, $value);
            $this->assertStringNotContainsString('task_log_creator = ', $sql);
            $this->assertStringNotContainsString('billingcode_id =', $sql);
        }
    }
}

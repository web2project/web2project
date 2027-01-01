<?php
/**
 * displayWeeks_r() (Tasks per User, by week) reads the task's assignees once,
 *   not once per week, and prints the same cells.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

class DisplayWeeksTest extends CommonSetup
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->insertRow('tasks', array('task_id' => 99921, 'task_name' => 'Weeks', 'task_parent' => 99921,
            'task_project' => 1, 'task_owner' => 1, 'task_path_enumeration' => '99921',
            'task_start_date' => '2031-03-03 08:00:00', 'task_end_date' => '2031-04-04 17:00:00'));
        $this->insertRow('user_tasks', array('user_id' => 1, 'task_id' => 99921, 'perc_assignment' => 60));
    }

    protected function tearDown(): void
    {
        $this->deleteRows('user_tasks', 'task_id = 99921');
        $this->deleteRows('tasks', 'task_id = 99921');
        parent::tearDown();
    }

    private function task(): CTask
    {
        $task = new CTask();
        $task->bind(array('task_id' => 99921, 'task_parent' => 99921, 'task_name' => 'Weeks',
            'task_start_date' => '2031-03-03 08:00:00', 'task_end_date' => '2031-04-04 17:00:00'));

        return $task;
    }

    private function queriesSoFar(): int
    {
        global $db;
        $row = $db->GetRow("SHOW SESSION STATUS LIKE 'Questions'");

        return is_array($row) && isset($row['Value']) && is_numeric($row['Value']) ? (int) $row['Value'] : -1;
    }

    /**
     * The cells as the old code printed them: 60% in each of the task's four
     *   weeks in the period, white in the other five.
     */
    public function testOneQueryAndTheSameCells()
    {
        // Bound from its row, as the report does.
        $task = $this->task();
        $list = array($task);

        $notices = array();
        set_error_handler(function ($errno, $errstr) use (&$notices) {
            $notices[] = $errstr;

            return true;
        }, E_USER_NOTICE);
        try {
            $before = $this->queriesSoFar();
            $row = displayWeeks_r($list, $task, 0, '2031-02-17 00:00:00', '2031-04-20 00:00:00', 1);
            $asked = $this->queriesSoFar() - $before;
        } finally {
            restore_error_handler();
        }

        $this->assertSame(array(), $notices, 'no deprecated call');
        $this->assertSame(2, $asked, 'the assignees query and the SHOW statement');
        // The old code's cells (and four E_USER_NOTICEs, one for each of
        // the task's weeks).
        $this->assertSame('<td bgcolor="#FFFFFF" class="center"><font color="#000000"></font></td><td bgcolor="#FFFFFF" class="center"><font color="#000000"></font></td><td bgcolor="#C0C0FF" class="center"><font color="#000000">60%</font></td><td bgcolor="#C0C0FF" class="center"><font color="#000000">60%</font></td><td bgcolor="#C0C0FF" class="center"><font color="#000000">60%</font></td><td bgcolor="#C0C0FF" class="center"><font color="#000000">60%</font></td><td bgcolor="#FFFFFF" class="center"><font color="#000000"></font></td><td bgcolor="#FFFFFF" class="center"><font color="#000000"></font></td><td bgcolor="#FFFFFF" class="center"><font color="#000000"></font></td>', $row);
        $this->assertSame('', displayWeeks_r($list, $task, 0, -1, -1, 1));
    }

    public function testNoAssigneesQueryWithoutAUser()
    {
        $task = $this->task();
        $before = $this->queriesSoFar();
        $row = displayWeeks_r(array($task), $task, 0, '2031-02-17 00:00:00', '2031-04-20 00:00:00');
        $this->assertSame(1, $this->queriesSoFar() - $before);
        $this->assertSame(0, substr_count($row, '%'));
    }
}

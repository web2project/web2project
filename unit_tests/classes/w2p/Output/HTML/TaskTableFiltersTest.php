<?php
/**
 * The task list's "my", "myunfinished" and "unassigned" filters show the same
 *   rows whether the assignees are read for the whole list (buildRows()) or
 *   for each row (buildRow()).
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

class w2p_Output_HTML_TaskTableFiltersTest extends CommonSetup
{
    private const PROJECT = 99991;

    protected function setUp(): void
    {
        parent::setUp();
        $this->insertRow('companies', array('company_id' => 99991, 'company_name' => 'Filter Co'));
        $this->insertRow('projects', array('project_id' => self::PROJECT, 'project_name' => 'Filters',
            'project_company' => 99991, 'project_owner' => 1, 'project_status' => 3));
        // 99992 is the admin's and done, 99993 the admin's and someone else's,
        // 99994 only someone else's, 99995 nobody's.
        foreach (array(99992 => 100, 99993 => 40, 99994 => 0, 99995 => 10) as $id => $percent) {
            $this->insertRow('tasks', array('task_id' => $id, 'task_name' => 'Task ' . $id, 'task_parent' => $id,
                'task_project' => self::PROJECT, 'task_owner' => 1, 'task_status' => 0,
                'task_percent_complete' => $percent, 'task_start_date' => '2031-01-0' . ($id - 99990) . ' 08:00:00',
                'task_end_date' => '2031-02-01 17:00:00', 'task_path_enumeration' => (string) $id));
        }
        $this->insertRow('users', array('user_id' => 99996, 'user_username' => 'filterother', 'user_contact' => 0));
        foreach (array(array(1, 99992), array(1, 99993), array(99996, 99993), array(99996, 99994)) as $pair) {
            $this->insertRow('user_tasks', array('user_id' => $pair[0], 'task_id' => $pair[1]));
        }
    }

    protected function tearDown(): void
    {
        $this->deleteRows('user_tasks', 'task_id BETWEEN 99992 AND 99995');
        $this->deleteRows('users', 'user_id = 99996');
        $this->deleteRows('tasks', 'task_project = ' . self::PROJECT);
        $this->deleteRows('projects', 'project_id = ' . self::PROJECT);
        $this->deleteRows('companies', 'company_id = 99991');
        parent::tearDown();
    }

    /**
     * @return array<string, array{0: string, 1: list<int>}> the filter and the tasks it shows
     */
    public static function filters(): array
    {
        return array(
            'my' => array('my', array(99992, 99993)),
            'myunfinished' => array('myunfinished', array(99993)),
            'unassigned' => array('unassigned', array(99995)),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('filters')]
    public function testSameRowsForTheListAsForEachRow(string $filter, array $shown): void
    {
        $rows = (new CTask())->getTaskTree(self::PROJECT, 0, null);
        $this->assertCount(4, $rows);

        $table = new w2p_Output_HTML_TaskTable($this->_AppUI);
        $table->setFilters($filter, 1);
        $byRow = '';
        foreach ($rows as $row) {
            $byRow .= $table->buildRow($row);
        }
        $list = $table->buildRows($rows);

        $this->assertSame('<tbody>' . $byRow . '</tbody>', $list);
        foreach (array_keys($rows) as $taskId) {
            $this->assertSame(in_array($taskId, $shown, true), str_contains($list, 'Task ' . $taskId), $filter . ' ' . $taskId);
        }
    }

    public function testTheAssigneesColumnIsTheSameForTheList(): void
    {
        $rows = (new CTask())->getTaskTree(self::PROJECT, 0, null);
        $table = new w2p_Output_HTML_TaskTable($this->_AppUI);
        $table->buildHeader(array('task_name' => 'Name', 'task_assignees' => 'Assignees'));
        $byRow = '';
        foreach ($rows as $row) {
            $byRow .= $table->buildRow($row);
        }

        $this->assertStringContainsString('user_id=99996', $byRow);
        $this->assertSame('<tbody>' . $byRow . '</tbody>', $table->buildRows($rows));
    }

    public function testAssigneeNamesAreThoseOfAssigneesByName(): void
    {
        $task = new CTask();
        $names = $task->assigneeNamesOf(array(99992, 99993, 99994, 99995));
        foreach ($names as $taskId => $assignees) {
            $this->assertSame(CTask::byAssigneeName($task->assignees($taskId)), $assignees, (string) $taskId);
        }
        // 99996 has no contact, so no name: it comes before "Admin Person".
        $this->assertSame(array(99996, 1), array_column($names[99993], 'user_id'));
        $this->assertSame(array(), $task->assigneeNamesOf(array()));
    }
}

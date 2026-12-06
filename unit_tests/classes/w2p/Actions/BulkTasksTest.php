<?php
/**
 * Copying a project's tasks (w2p_Actions_BulkTasks::importTasks()), on the
 * test database.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 * @link       http://www.web2project.net
 */

class w2p_Actions_BulkTasksTest extends CommonSetup
{
    private $projects = array(9101, 9102);

    protected function setUp(): void
    {
        parent::setUp();
        $this->cleanUp();

        // The copy only stores tasks in a project the user can see, and that
        // takes a company.
        $this->exec("INSERT INTO companies (company_id, company_name, company_owner) VALUES (9101, 'BulkTasksTest', 1)");
        foreach ($this->projects as $id) {
            $this->exec("INSERT INTO projects (project_id, project_company, project_name, project_short_name, project_owner, project_start_date, project_end_date, project_status, project_active)
                VALUES ($id, 9101, 'BulkTasksTest $id', 'BTT$id', 1, '2026-01-01 00:00:00', '2026-12-31 00:00:00', 3, 1)");
        }
    }

    protected function tearDown(): void
    {
        $this->cleanUp();
        parent::tearDown();
    }

    private function exec($sql)
    {
        global $db;
        $db->Execute($sql) or $this->fail($db->ErrorMsg() . ': ' . $sql);
    }

    private function cleanUp()
    {
        global $db;
        $list = implode(',', $this->projects);
        $db->Execute("DELETE FROM user_tasks WHERE task_id IN (SELECT task_id FROM tasks WHERE task_project IN ($list))");
        $db->Execute("DELETE FROM task_dependencies WHERE dependencies_task_id IN (SELECT task_id FROM tasks WHERE task_project IN ($list))");
        $db->Execute("DELETE FROM tasks WHERE task_project IN ($list)");
        $db->Execute("DELETE FROM projects WHERE project_id IN ($list)");
        $db->Execute("DELETE FROM companies WHERE company_id = 9101");
    }

    private function addTask($id, $parent, $name, $start, $end)
    {
        $this->exec("INSERT INTO tasks (task_id, task_name, task_parent, task_project, task_owner, task_start_date, task_end_date,
                task_duration, task_duration_type, task_status, task_percent_complete, task_dynamic, task_access, task_path_enumeration)
            VALUES ($id, '$name', $parent, 9101, 1, '$start', '$end', 1, 24, 0, 0, 0, 0, '')");
    }

    /**
     * A subtask can start before its parent (or on the same day; then the
     * order is up to the database), so it gets the lower new id. Its own
     * subtasks still need its path, not an empty one.
     */
    public function testSubtasksGetTheirParentsPath()
    {
        $this->addTask(91001, 91001, 'Parent', '2026-01-05 09:00:00', '2026-01-20 17:00:00');
        $this->addTask(91002, 91001, 'Child', '2026-01-02 09:00:00', '2026-01-10 17:00:00');
        $this->addTask(91003, 91002, 'Grandchild', '2026-01-08 09:00:00', '2026-01-09 17:00:00');

        $bulk = new w2p_Actions_BulkTasks();
        $errors = $bulk->importTasks(9101, 9102, '2026-03-02 00:00:00');
        $this->assertSame(array(), $errors);

        $q = new w2p_Database_Query();
        $q->addTable('tasks');
        $q->addQuery('task_name, task_id, task_parent, task_path_enumeration');
        $q->addWhere('task_project = 9102');
        $copied = $q->loadHashList('task_name');
        ksort($copied);
        $this->assertSame(array('Child', 'Grandchild', 'Parent'), array_keys($copied));

        $parent = $copied['Parent'];
        $child = $copied['Child'];
        $grandchild = $copied['Grandchild'];
        $this->assertLessThan($parent['task_id'], $child['task_id'], 'the child is copied first');

        $this->assertEquals($parent['task_id'], $child['task_parent']);
        $this->assertEquals($child['task_id'], $grandchild['task_parent']);
        $this->assertSame((string) $parent['task_id'], $parent['task_path_enumeration']);
        $this->assertSame($parent['task_id'] . '/' . $child['task_id'], $child['task_path_enumeration']);
        $this->assertSame($parent['task_id'] . '/' . $child['task_id'] . '/' . $grandchild['task_id'], $grandchild['task_path_enumeration']);
    }
}

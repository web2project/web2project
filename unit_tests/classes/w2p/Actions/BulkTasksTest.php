<?php
/**
 * Copying a project's tasks into another project
 *   (w2p_Actions_BulkTasks::importTasks()).
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

class w2p_Actions_BulkTasksTest extends CommonSetup
{
    /** Project and task ids used only by this test. */
    private const FROM = 99921;
    private const TO = 99922;

    protected function setUp(): void
    {
        parent::setUp();
        // Set before the objects are made: they keep the permissions they start with.
        $GLOBALS['acl'] = new w2p_Mocks_Permissions();
        $this->cleanUp();
    }

    protected function tearDown(): void
    {
        $this->cleanUp();
        parent::tearDown();
    }

    private function cleanUp()
    {
        $db = $GLOBALS['db'];
        $projects = self::FROM . ', ' . self::TO;
        $db->Execute('DELETE FROM task_dependencies WHERE dependencies_task_id IN (SELECT task_id FROM tasks WHERE task_project IN (' . $projects . '))'
            . ' OR dependencies_req_task_id IN (SELECT task_id FROM tasks WHERE task_project IN (' . $projects . '))');
        $db->Execute('DELETE FROM user_tasks WHERE task_id IN (SELECT task_id FROM tasks WHERE task_project IN (' . $projects . '))');
        $db->Execute('DELETE FROM tasks WHERE task_project IN (' . $projects . ')');
    }

    private function addTask($id, $name, $start)
    {
        $q = new w2p_Database_Query();
        $q->addTable('tasks');
        $q->addInsert('task_id', $id);
        $q->addInsert('task_name', $name);
        $q->addInsert('task_parent', $id);
        $q->addInsert('task_project', self::FROM);
        $q->addInsert('task_owner', 1);
        $q->addInsert('task_path_enumeration', (string) $id);
        $q->addInsert('task_start_date', $start);
        $q->addInsert('task_end_date', date('Y-m-d H:i:s', strtotime($start) + 8 * 3600));
        $q->addInsert('task_duration', 8);
        $q->addInsert('task_duration_type', 1);
        $q->exec();
    }

    private function copiedTasks()
    {
        $q = new w2p_Database_Query();
        $q->addTable('tasks');
        $q->addQuery('task_name');
        $q->addWhere('task_project = ' . self::TO);
        $q->addOrder('task_start_date');

        return $q->loadColumn();
    }

    public function testCopiesEveryTask()
    {
        $this->addTask(99921, 'first', '2026-02-02 09:00:00');
        $this->addTask(99922, 'second', '2026-02-03 09:00:00');

        $errors = (new w2p_Actions_BulkTasks())->importTasks(self::FROM, self::TO, '2026-03-02 09:00:00');

        $this->assertSame(array(), $errors);
        $this->assertSame(array('first', 'second'), $this->copiedTasks());
    }

    /**
     * A task that can't be saved stops the copy, the tasks copied before it
     *   are removed, and the errors say which task. Before, store()'s result
     *   was ignored: the copy went on and reported success.
     */
    public function testATaskThatCannotBeSavedUndoesTheCopy()
    {
        $this->addTask(99921, 'first', '2026-02-02 09:00:00');
        $this->addTask(99922, '', '2026-02-03 09:00:00');
        $this->addTask(99923, 'third', '2026-02-04 09:00:00');

        $errors = (new w2p_Actions_BulkTasks())->importTasks(self::FROM, self::TO, '2026-03-02 09:00:00');

        $this->assertNotEmpty($errors);
        foreach ($errors as $error) {
            $this->assertIsString($error);
            $this->assertStringStartsWith('Task : ', $error);
        }
        $this->assertSame(array(), $this->copiedTasks());
    }
}

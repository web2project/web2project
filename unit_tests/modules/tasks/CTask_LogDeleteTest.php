<?php
/**
 * What deleting a task log does to custom field values.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

/**
 * A task log whose task summary update does nothing, so the delete hook
 *   can run without a task.
 */
class CTask_LogDeleteTest_Log extends CTask_Log
{
    protected function updateTaskSummary($notUsed, $task_id) {}
}

class CTask_LogDeleteTest extends CommonSetup
{
    /** A task and a task log share this id. */
    const ID = 99731;
    const FIELD = 'w2p_unit_delete_test';

    private $fieldId = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $q = new w2p_Database_Query();
        $field = array('field_module' => 'tasks', 'field_page' => 'addedit', 'field_htmltype' => 'textinput',
            'field_datatype' => 'alpha', 'field_order' => 1, 'field_name' => self::FIELD,
            'field_extratags' => '', 'field_description' => 'Unit test field', 'field_tab' => 0, 'field_published' => 0);
        $this->fieldId = (int) $q->insertArray('custom_fields_struct', $field);
        $q->clear();
        $value = array('value_module' => '', 'value_object_id' => self::ID, 'value_field_id' => $this->fieldId,
            'value_charvalue' => 'the task value', 'value_intvalue' => 0);
        $q->insertArray('custom_fields_values', $value);
    }

    protected function tearDown(): void
    {
        $_POST = array();
        $q = new w2p_Database_Query();
        $q->setDelete('custom_fields_values');
        $q->addWhere('value_field_id = ' . (int) $this->fieldId);
        $q->exec();
        $q->clear();
        $q->setDelete('custom_fields_struct');
        $q->addWhere('field_id = ' . (int) $this->fieldId);
        $q->exec();
        $q->clear();
        $q->setDelete('history');
        $q->addWhere("history_table IN ('task_log', 'tasks') AND history_item = " . self::ID);
        $q->exec();
        parent::tearDown();
    }

    private function values()
    {
        $q = new w2p_Database_Query();
        $q->addTable('custom_fields_values');
        $q->addQuery('value_charvalue');
        $q->addWhere('value_field_id = ' . (int) $this->fieldId . ' AND value_object_id = ' . self::ID);

        return $q->loadColumn();
    }

    private function deleteHook($object, $class)
    {
        (new ReflectionProperty('w2p_Core_BaseObject', '_old_key'))->setValue($object, self::ID);
        (new ReflectionMethod($class, 'hook_postDelete'))->invoke($object);
    }

    /**
     * hook_postDelete() ran the parent's hook_postStore(), which stores the
     *   request's custom field values: a delete posted with a task field
     *   wrote it over the task with the log's id.
     */
    public function testDeletingALogStoresNoCustomFieldValues()
    {
        $_POST = array(self::FIELD => 'posted with the delete');
        $log = new CTask_LogDeleteTest_Log();
        $log->task_log_id = self::ID;
        $this->deleteHook($log, $log);

        $this->assertSame(array('the task value'), $this->values());
    }

    /**
     * Task logs have no custom fields of their own: removing values by the
     *   log's id would remove the task's with the same number.
     */
    public function testDeletingALogLeavesTheTasksValues()
    {
        $log = new CTask_LogDeleteTest_Log();
        $log->task_log_id = self::ID;
        $this->deleteHook($log, 'w2p_Core_BaseObject');

        $this->assertSame(array('the task value'), $this->values());
    }

    public function testDeletingATaskRemovesItsValues()
    {
        $task = new class extends w2p_Core_BaseObject {
            public $task_id = null;
            public function __construct() { parent::__construct('tasks', 'task_id'); }
        };
        $task->task_id = self::ID;
        $this->deleteHook($task, 'w2p_Core_BaseObject');

        $this->assertSame(array(), $this->values());
    }
}

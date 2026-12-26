<?php
/**
 * Unassigning a user from a task reports whether it worked.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

class CTaskRemoveAssignedTest extends CommonSetup
{
    private const TASK_ID = 987001;

    protected function tearDown(): void
    {
        $this->deleteRows('user_tasks', 'task_id = ' . self::TASK_ID);
        parent::tearDown();
    }

    /**
     * removeAssigned() returned nothing, so the Tasks per User page always
     *   said "User unassigned from Task", even when the delete failed.
     */
    public function testRemovesTheAssignmentAndSaysSo()
    {
        $this->insertRow('user_tasks', array('user_id' => 1, 'task_id' => self::TASK_ID, 'perc_assignment' => 100));
        $this->insertRow('user_tasks', array('user_id' => 2, 'task_id' => self::TASK_ID, 'perc_assignment' => 50));

        $task = new CTask();
        $task->task_id = self::TASK_ID;

        $this->assertTrue($task->removeAssigned(1));

        $q = new w2p_Database_Query();
        $q->addTable('user_tasks');
        $q->addQuery('user_id');
        $q->addWhere('task_id = ' . self::TASK_ID);
        $this->assertSame(array('2'), array_map('strval', $q->loadColumn()));
    }

    public function testAFailedDeleteReturnsFalse()
    {
        $task = new CTask();
        $task->task_id = self::TASK_ID;
        $failing = new class extends w2p_Database_Query {
            public function &exec($style = ADODB_FETCH_BOTH, $debug = false)
            {
                $result = false;

                return $result;
            }
        };
        $property = new ReflectionProperty(w2p_Core_BaseObject::class, '_query');
        $property->setValue($task, $failing);

        $this->assertFalse($task->removeAssigned(1));
    }
}

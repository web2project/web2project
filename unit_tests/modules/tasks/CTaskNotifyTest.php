<?php
/**
 * The subject of task notices.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

class CTaskNotifyTest extends CommonSetup
{
    private function action(CTask $task)
    {
        $method = new ReflectionMethod($task, 'notifyAction');
        $method->setAccessible(true);

        return $method->invoke($task);
    }

    private function setEvent(CTask $task, $event)
    {
        $property = new ReflectionProperty('w2p_Core_BaseObject', '_event');
        $property->setAccessible(true);
        $property->setValue($task, $event);
    }

    /**
     * The subject says "added" after store() created the task and "updated"
     *   otherwise. It used $this->_action, which nothing set, so the subject
     *   ended without the word (and PHP warned).
     */
    public function testSubjectActionFollowsTheLastStore()
    {
        $task = new CTask();
        $this->assertSame('updated', $this->action($task));

        $this->setEvent($task, 'Create');
        $this->assertSame('added', $this->action($task));

        $this->setEvent($task, 'Update');
        $this->assertSame('updated', $this->action($task));
    }
}

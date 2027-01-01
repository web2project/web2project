<?php
/**
 * CTask::assignees() gives the same rows, with the same keys in the same
 *   order, now that it selects each column once.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

class CTaskAssigneesColumnsTest extends CommonSetup
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->insertRow('tasks', array('task_id' => 99971, 'task_name' => 'Assigned', 'task_parent' => 99971,
            'task_project' => 1, 'task_owner' => 1, 'task_path_enumeration' => '99971'));
        $this->insertRow('users', array('user_id' => 99972, 'user_username' => 'nocontact', 'user_contact' => 0));
        $this->insertRow('user_tasks', array('user_id' => 1, 'task_id' => 99971, 'perc_assignment' => 40, 'user_task_priority' => 2));
        $this->insertRow('user_tasks', array('user_id' => 99972, 'task_id' => 99971, 'perc_assignment' => 60));
    }

    protected function tearDown(): void
    {
        $this->deleteRows('user_tasks', 'task_id = 99971');
        $this->deleteRows('users', 'user_id = 99972');
        $this->deleteRows('tasks', 'task_id = 99971');
        parent::tearDown();
    }

    /**
     * assignees() of 6144928a5, which selected u.*, perc_assignment and
     *   contact_display_name twice.
     *
     * @return array<int|string, mixed>
     */
    private function oldAssignees(int $taskId): array
    {
        $q = new w2p_Database_Query();
        $q->addTable('users', 'u');
        $q->addQuery('u.*, perc_assignment');
        $q->innerJoin('user_tasks', 'ut', 'ut.user_id = u.user_id');
        $q->leftJoin('contacts', 'co', ' co.contact_id = u.user_contact');
        $q->addQuery('u.*, ut.perc_assignment, ut.user_task_priority, contact_display_name,
            co.contact_last_name, co.contact_first_name, contact_display_name as contact_name,
			co.contact_email as user_email');
        $q->addQuery('co.contact_phone AS user_phone');
        $q->addWhere('ut.task_id = ' . $taskId);

        return $q->loadHashList('user_id');
    }

    public function testTheSameRows()
    {
        $expected = $this->oldAssignees(99971);
        $this->assertCount(2, $expected);
        $actual = (new CTask())->assignees(99971);
        $this->assertSame($expected, $actual);
        foreach ($expected as $userId => $row) {
            $this->assertSame(array_keys($row), array_keys($actual[$userId]));
        }
        $this->assertSame(array(), (new CTask())->assignees(99979));
    }
}

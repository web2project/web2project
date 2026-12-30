<?php
/**
 * Batch loading of Gantt chart assignees (#433).
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

class CTaskAssigneesTest extends CommonSetup
{
    public function testAssigneesForTasksUsesOneQueryAndGroupsByTaskAndUser(): void
    {
        $rows = array(
            array('task_id' => 10, 'user_id' => 1, 'perc_assignment' => 100, 'contact_display_name' => 'Alice'),
            array('task_id' => 10, 'user_id' => 2, 'perc_assignment' => 50, 'contact_display_name' => 'Bob'),
            array('task_id' => 20, 'user_id' => 1, 'perc_assignment' => 25, 'contact_display_name' => 'Alice'),
        );

        $query = $this->createMock(w2p_Database_Query::class);
        $query->expects($this->once())->method('addWhere')->with('ut.task_id IN (10,20,30)');
        $query->expects($this->once())->method('loadList')->willReturn($rows);

        $task = new CTask();
        $task->overrideDatabase($query);

        $assignees = $task->assigneesForTasks(array(10, '20', 10, 30));
        $this->assertSame(array(
            10 => array(1 => $rows[0], 2 => $rows[1]),
            20 => array(1 => $rows[2]),
        ), $assignees);
        $this->assertArrayNotHasKey(30, $assignees);
    }

    public function testAssigneesForNoTasksSkipsTheQuery(): void
    {
        $query = $this->createMock(w2p_Database_Query::class);
        $query->expects($this->never())->method('loadList');
        $query->expects($this->never())->method('addWhere');

        $task = new CTask();
        $task->overrideDatabase($query);

        $this->assertSame(array(), $task->assigneesForTasks(array()));
    }
}

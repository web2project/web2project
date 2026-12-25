<?php
/**
 * Checks that every task-list status is a visible badge, so forced colours
 * still name the state after the row fill is gone.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

class w2p_Output_HTML_TaskTableTest extends CommonSetup
{
    public function testEveryStatusIsAVisibleBadge()
    {
        $table = new class($this->_AppUI) extends w2p_Output_HTML_TaskTable {
            public function exposedStatusText($class)
            {
                return $this->statusText($class);
            }
        };

        $states = array(
            '' => 'Future Task',
            'active' => 'Started and on time',
            'done' => 'Done',
            'notstarted' => 'Should have started',
            'late' => 'Overdue',
            'inactive' => 'Inactive',
        );

        foreach ($states as $class => $label) {
            $html = $table->exposedStatusText($class);
            $this->assertStringContainsString('w2p-task-status', $html, $label);
            $this->assertStringContainsString($this->_AppUI->_($label), $html, $label);
            $this->assertStringNotContainsString('visually-hidden', $html, $label);
        }
    }
}

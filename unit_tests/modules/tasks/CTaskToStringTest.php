<?php
/**
 * Printing a task.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

class CTaskToStringTest extends CommonSetup
{
    /**
     * A task prints as its name. __toString() read $link, $type and $length,
     *   which CTask doesn't have: three warnings and "//".
     */
    public function testATaskPrintsAsItsName()
    {
        $task = new CTask();
        $task->task_name = 'Paint the shed';

        $warnings = array();
        set_error_handler(function ($errno, $errstr) use (&$warnings) {
            $warnings[] = $errstr;
            return true;
        });
        try {
            $printed = (string) $task;
            $empty = (string) new CTask();
        } finally {
            restore_error_handler();
        }

        $this->assertSame('Paint the shed', $printed);
        $this->assertSame('', $empty);
        $this->assertSame(array(), $warnings);
    }
}

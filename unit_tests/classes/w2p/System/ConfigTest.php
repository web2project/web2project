<?php
/**
 * System Configuration refuses working-calendar settings the date code
 *   can't use (#648), and daily working hours and minute increments it
 *   would divide by zero.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

class w2p_System_ConfigTest extends CommonSetup
{
    public static function workingDays(): array
    {
        return array(
            'Monday to Friday' => array('1,2,3,4,5', true),
            'one day'          => array('6', true),
            'every day'        => array('0,1,2,3,4,5,6', true),
            'with spaces'      => array(' 5, 6 ,0 ', true),
            'empty'            => array('', false),
            'spaces only'      => array('   ', false),
            'no day 0-6'       => array('7', false),
            'one bad day'      => array('0,8', false),
            'not a number'     => array('x', false),
            'two digits'       => array('12', false),
            'repeated day'     => array('1,1,2', false),
            'empty entry'      => array('1,,2', false),
            'trailing comma'   => array('1,2,', false),
            'semicolons'       => array('1;2', false),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('workingDays')]
    public function testWorkingDays($value, $valid)
    {
        $errors = w2p_System_Config::calendarSettingErrors(array('cal_working_days' => $value));
        $this->assertSame($valid ? 0 : 1, count($errors), var_export($value, true));
    }

    public static function dayHours(): array
    {
        return array(
            '9 to 17'            => array('9', '17', true),
            '0 to 24'            => array('0', '24', true),
            'with spaces'        => array(' 8 ', ' 18 ', true),
            'start equals end'   => array('9', '9', false),
            'start after end'    => array('17', '9', false),
            'end past 24'        => array('9', '25', false),
            'negative'           => array('-1', '17', false),
            'not a whole hour'   => array('8.5', '17', false),
            'empty start'        => array('', '17', false),
            'not a number'       => array('nine', '17', false),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dayHours')]
    public function testDayStartAndEnd($start, $end, $valid)
    {
        $errors = w2p_System_Config::calendarSettingErrors(array('cal_day_start' => $start, 'cal_day_end' => $end));
        $this->assertSame($valid ? 0 : 1, count($errors), var_export(array($start, $end), true));
    }

    public static function dailyWorkingHours(): array
    {
        return array(
            '8'               => array('8', true),
            '8.0'             => array('8.0', true),
            '7.5'             => array('7.5', true),
            '1'               => array('1', true),
            '24'              => array('24', true),
            'with spaces'     => array(' 8 ', true),
            '0'               => array('0', false),
            'under one hour'  => array('0.5', false),
            'over 24'         => array('25', false),
            'empty'           => array('', false),
            'negative'        => array('-8', false),
            'comma decimal'   => array('7,5', false),
            'not a number'    => array('eight', false),
            'SQL'             => array('8) + (1', false),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dailyWorkingHours')]
    public function testDailyWorkingHours($value, $valid)
    {
        $errors = w2p_System_Config::calendarSettingErrors(array('daily_working_hours' => $value));
        $this->assertSame($valid ? 0 : 1, count($errors), var_export($value, true));
    }

    public static function minuteIncrements(): array
    {
        return array(
            '15'           => array('15', true),
            '1'            => array('1', true),
            '60'           => array('60', true),
            'with spaces'  => array(' 30 ', true),
            '0'            => array('0', false),
            'over 60'      => array('90', false),
            'empty'        => array('', false),
            'decimal'      => array('7.5', false),
            'negative'     => array('-15', false),
            'not a number' => array('x', false),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('minuteIncrements')]
    public function testMinuteIncrement($value, $valid)
    {
        $errors = w2p_System_Config::calendarSettingErrors(array('cal_day_increment' => $value));
        $this->assertSame($valid ? 0 : 1, count($errors), var_export($value, true));
    }

    public function testSettingsThatAreNotPostedAreNotChecked()
    {
        $this->assertSame(array(), w2p_System_Config::calendarSettingErrors(array()));
        $this->assertSame(array(), w2p_System_Config::calendarSettingErrors(array('page_title' => '')));
        $this->assertSame(array(), w2p_System_Config::calendarSettingErrors(array('cal_day_end' => '17')));
        $this->assertCount(1, w2p_System_Config::calendarSettingErrors(array('cal_day_start' => '30')));
    }

    public function testEveryProblemIsReported()
    {
        $errors = w2p_System_Config::calendarSettingErrors(array(
            'cal_working_days' => '7', 'cal_day_start' => '17', 'cal_day_end' => '9',
            'daily_working_hours' => '0', 'cal_day_increment' => '0',
        ));
        $this->assertCount(4, $errors);
        $this->assertStringContainsString('Calendar Working Days', $errors[0]);
        $this->assertStringContainsString('Calendar Start Hour', $errors[1]);
        $this->assertStringContainsString('Daily Working Hours', $errors[2]);
        $this->assertStringContainsString('Calendar Minute Increment', $errors[3]);
    }
}

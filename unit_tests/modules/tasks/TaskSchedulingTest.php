<?php
/**
 * Characterization tests for the task scheduling math (#647): what
 *   pushDependencies(), getTaskDurationPerDay() and getTaskDurationPerWeek()
 *   return today, quirks included, so the working-calendar refactor can't
 *   change them by accident. Each expected value is today's output; the
 *   first case of each test was also worked out by hand.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

class TaskSchedulingTest extends CommonSetup
{
    /** Task, project and user ids used only by this test. */
    private const PROJECT = 99911;
    private const OTHER_USER = 99911;

    private $savedConfig = array();

    protected function setUp(): void
    {
        global $w2Pconfig;

        parent::setUp();
        foreach (array('cal_working_days', 'cal_day_start', 'cal_day_end', 'daily_working_hours', 'cal_day_increment') as $name) {
            $this->savedConfig[$name] = $w2Pconfig[$name] ?? null;
        }
        $this->cleanUp();
    }

    protected function tearDown(): void
    {
        global $w2Pconfig;

        $this->cleanUp();
        foreach ($this->savedConfig as $name => $value) {
            $w2Pconfig[$name] = $value;
        }
        parent::tearDown();
    }

    /**
     * The calendars, as in w2p_Utilities_DateTest:
     *   standard: Monday to Friday, 9:00 to 17:00, 8 working hours a day
     *   sunThu:   Sunday to Thursday, 8:00 to 18:00, 7 working hours a day
     *   empty:    cal_working_days empty (read as Monday to Friday), 9 to 17, 8 h
     */
    private function useCalendar($name)
    {
        global $w2Pconfig;

        $calendars = array(
            'standard' => array('1,2,3,4,5', 9, 17, 8),
            'sunThu'   => array('0,1,2,3,4', 8, 18, 7),
            'empty'    => array('', 9, 17, 8),
        );
        list($days, $start, $end, $hours) = $calendars[$name];
        $w2Pconfig['cal_working_days']    = $days;
        $w2Pconfig['cal_day_start']       = $start;
        $w2Pconfig['cal_day_end']         = $end;
        $w2Pconfig['daily_working_hours'] = $hours;
        $w2Pconfig['cal_day_increment']   = 15;
    }

    private function cleanUp()
    {
        $db = $GLOBALS['db'];
        $db->Execute('DELETE FROM task_dependencies WHERE dependencies_task_id IN (SELECT task_id FROM tasks WHERE task_project = ' . self::PROJECT . ')'
            . ' OR dependencies_req_task_id IN (SELECT task_id FROM tasks WHERE task_project = ' . self::PROJECT . ')');
        $db->Execute('DELETE FROM user_tasks WHERE task_id IN (SELECT task_id FROM tasks WHERE task_project = ' . self::PROJECT . ')');
        $db->Execute('DELETE FROM tasks WHERE task_project = ' . self::PROJECT);
        $db->Execute('DELETE FROM users WHERE user_id = ' . self::OTHER_USER);
    }

    private function addTask($id, $start, $end, $dynamic, $duration, $durationType = 1)
    {
        $q = new w2p_Database_Query();
        $q->addTable('tasks');
        $q->addInsert('task_id', $id);
        $q->addInsert('task_name', 'scheduling test ' . $id);
        $q->addInsert('task_parent', $id);
        $q->addInsert('task_project', self::PROJECT);
        $q->addInsert('task_owner', 1);
        $q->addInsert('task_dynamic', $dynamic);
        $q->addInsert('task_path_enumeration', (string) $id);
        $q->addInsert('task_start_date', $start);
        $q->addInsert('task_end_date', $end);
        $q->addInsert('task_duration', $duration);
        $q->addInsert('task_duration_type', $durationType);
        $q->exec();
    }

    private function addDependency($taskId, $requiredTaskId)
    {
        $GLOBALS['db']->Execute('INSERT INTO task_dependencies (dependencies_task_id, dependencies_req_task_id) VALUES ('
            . (int) $taskId . ', ' . (int) $requiredTaskId . ')');
    }

    /**
     * 99911 ends later (Wednesday 12:00); 99912 depends on it, 99913 and
     *   99915 on 99912, and 99914 on 99911. Hand-checked: 99912 (16 working
     *   hours, dependency tracking on) moves to Wednesday 12:00 and so ends
     *   Friday 12:00 in the standard calendar. 99914 already starts later and
     *   stays; 99915 has dependency tracking off (task_dynamic 0), so it
     *   stays too, although its start is now before 99912's end.
     */
    public static function pushDependenciesCases(): array
    {
        return array(
            array('standard', 99911, '2026-02-02 09:00:00', '2026-02-03 17:00:00'),
            array('standard', 99912, '2026-02-04 12:00:00', '2026-02-06 12:00:00'),
            array('standard', 99913, '2026-02-06 12:00:00', '2026-02-06 16:00:00'),
            array('standard', 99914, '2026-02-10 09:00:00', '2026-02-10 17:00:00'),
            array('standard', 99915, '2026-02-04 09:00:00', '2026-02-04 17:00:00'),
            array('sunThu', 99911, '2026-02-02 09:00:00', '2026-02-03 17:00:00'),
            array('sunThu', 99912, '2026-02-04 12:00:00', '2026-02-08 09:00:00'),
            array('sunThu', 99913, '2026-02-08 09:00:00', '2026-02-08 13:00:00'),
            array('sunThu', 99914, '2026-02-10 09:00:00', '2026-02-10 17:00:00'),
            array('sunThu', 99915, '2026-02-04 09:00:00', '2026-02-04 17:00:00'),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('pushDependenciesCalendars')]
    public function testPushDependenciesAlongAChain($calendar)
    {
        $this->useCalendar($calendar);
        $this->addTask(99911, '2026-02-02 09:00:00', '2026-02-03 17:00:00', 0, 16);
        $this->addTask(99912, '2026-02-03 09:00:00', '2026-02-04 17:00:00', 31, 16);
        $this->addTask(99913, '2026-02-05 09:00:00', '2026-02-05 13:00:00', 31, 4);
        $this->addTask(99914, '2026-02-10 09:00:00', '2026-02-10 17:00:00', 31, 8);
        $this->addTask(99915, '2026-02-04 09:00:00', '2026-02-04 17:00:00', 0, 8);
        $this->addDependency(99912, 99911);
        $this->addDependency(99913, 99912);
        $this->addDependency(99914, 99911);
        $this->addDependency(99915, 99912);

        (new CTask())->pushDependencies(99911, '2026-02-04 12:00:00');

        $rows = $GLOBALS['db']->GetAll('SELECT task_id, task_start_date, task_end_date FROM tasks WHERE task_project = '
            . self::PROJECT . ' ORDER BY task_id');
        $actual = array();
        foreach ($rows as $row) {
            $actual[] = array($calendar, (int) $row['task_id'], $row['task_start_date'], $row['task_end_date']);
        }
        $expected = array_values(array_filter(self::pushDependenciesCases(), function ($case) use ($calendar) {
            return $case[0] === $calendar;
        }));
        $this->assertSame($expected, $actual);
    }

    public static function pushDependenciesCalendars(): array
    {
        return array('standard' => array('standard'), 'sunThu' => array('sunThu'));
    }

    /**
     * The tasks the per-day and per-week figures are read from:
     *   99916: 16 hours, Monday 2 to Wednesday 4 February 2026
     *   99917: 3 days, Monday 2 to Friday 13 February 2026 (two weeks)
     *   99918: 4 hours on Sunday 1 February 2026
     * and who is assigned: nobody, user 1 at 100%, or user 1 at 100% and
     * a second user at 50%.
     */
    private function addDurationTasks($assignees)
    {
        $this->addTask(99916, '2026-02-02 09:00:00', '2026-02-04 17:00:00', 0, 16, 1);
        $this->addTask(99917, '2026-02-02 09:00:00', '2026-02-13 17:00:00', 0, 3, 24);
        $this->addTask(99918, '2026-02-01 10:00:00', '2026-02-01 14:00:00', 0, 4, 1);
        $users = array('none' => array(), 'one' => array(1 => 100), 'two' => array(1 => 100, self::OTHER_USER => 50));
        if (isset($users[$assignees][self::OTHER_USER])) {
            $GLOBALS['db']->Execute('INSERT INTO users (user_id, user_username, user_contact) VALUES ('
                . self::OTHER_USER . ", 'schedulingtest" . self::OTHER_USER . "', 0)");
        }
        foreach (array(99916, 99917, 99918) as $taskId) {
            foreach ($users[$assignees] as $userId => $percent) {
                $GLOBALS['db']->Execute('INSERT INTO user_tasks (user_id, task_id, perc_assignment) VALUES ('
                    . (int) $userId . ', ' . (int) $taskId . ', ' . (int) $percent . ')');
            }
        }
    }

    private function durationTask($taskId)
    {
        $tasks = array(
            99916 => array('2026-02-02 09:00:00', '2026-02-04 17:00:00', 16, 1),
            99917 => array('2026-02-02 09:00:00', '2026-02-13 17:00:00', 3, 24),
            99918 => array('2026-02-01 10:00:00', '2026-02-01 14:00:00', 4, 1),
        );
        $task = new CTask();
        $task->task_id = $taskId;
        list($task->task_start_date, $task->task_end_date, $task->task_duration, $task->task_duration_type) = $tasks[$taskId];

        return $task;
    }

    /**
     * Hand-checked: 99916, standard calendar, nobody assigned: 16 hours over
     *   3 working days is 5.3333 a day. With two people counted by
     *   percentage (1 + 0.5) it is 16 / 1.5 / 3 = 3.5556.
     */
    public static function perDayCases(): array
    {
        return array(
            array('standard', 99916, 'none', false, 5.3333333333),
            array('standard', 99916, 'none', true, 5.3333333333),
            array('standard', 99917, 'none', false, 2.4),
            array('standard', 99917, 'none', true, 2.4),
            array('standard', 99918, 'none', false, 4),
            array('standard', 99918, 'none', true, 4),
            array('sunThu', 99916, 'none', false, 5.3333333333),
            array('sunThu', 99916, 'none', true, 5.3333333333),
            array('sunThu', 99917, 'none', false, 2.3333333333),
            array('sunThu', 99917, 'none', true, 2.3333333333),
            array('sunThu', 99918, 'none', false, 4),
            array('sunThu', 99918, 'none', true, 4),
            array('empty', 99916, 'none', false, 5.3333333333),
            array('empty', 99916, 'none', true, 5.3333333333),
            array('empty', 99917, 'none', false, 2.4),
            array('empty', 99917, 'none', true, 2.4),
            array('empty', 99918, 'none', false, 4),
            array('empty', 99918, 'none', true, 4),
            array('standard', 99916, 'one', false, 5.3333333333),
            array('standard', 99916, 'one', true, 5.3333333333),
            array('standard', 99917, 'one', false, 2.4),
            array('standard', 99917, 'one', true, 2.4),
            array('standard', 99918, 'one', false, 4),
            array('standard', 99918, 'one', true, 4),
            array('sunThu', 99916, 'one', false, 5.3333333333),
            array('sunThu', 99916, 'one', true, 5.3333333333),
            array('sunThu', 99917, 'one', false, 2.3333333333),
            array('sunThu', 99917, 'one', true, 2.3333333333),
            array('sunThu', 99918, 'one', false, 4),
            array('sunThu', 99918, 'one', true, 4),
            array('empty', 99916, 'one', false, 5.3333333333),
            array('empty', 99916, 'one', true, 5.3333333333),
            array('empty', 99917, 'one', false, 2.4),
            array('empty', 99917, 'one', true, 2.4),
            array('empty', 99918, 'one', false, 4),
            array('empty', 99918, 'one', true, 4),
            array('standard', 99916, 'two', false, 2.6666666667),
            array('standard', 99916, 'two', true, 3.5555555556),
            array('standard', 99917, 'two', false, 1.2),
            array('standard', 99917, 'two', true, 1.6),
            array('standard', 99918, 'two', false, 2),
            array('standard', 99918, 'two', true, 2.6666666667),
            array('sunThu', 99916, 'two', false, 2.6666666667),
            array('sunThu', 99916, 'two', true, 3.5555555556),
            array('sunThu', 99917, 'two', false, 1.1666666667),
            array('sunThu', 99917, 'two', true, 1.5555555556),
            array('sunThu', 99918, 'two', false, 2),
            array('sunThu', 99918, 'two', true, 2.6666666667),
            array('empty', 99916, 'two', false, 2.6666666667),
            array('empty', 99916, 'two', true, 3.5555555556),
            array('empty', 99917, 'two', false, 1.2),
            array('empty', 99917, 'two', true, 1.6),
            array('empty', 99918, 'two', false, 2),
            array('empty', 99918, 'two', true, 2.6666666667),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('perDayCases')]
    public function testTaskDurationPerDay($calendar, $taskId, $assignees, $usePercent, $expected)
    {
        $this->addDurationTasks($assignees);
        $this->useCalendar($calendar);
        $this->assertEqualsWithDelta($expected, $this->durationTask($taskId)->getTaskDurationPerDay($usePercent), 0.0001);
    }

    /**
     * Hand-checked: 99917, standard calendar: 24 hours over 10 working days
     *   is 2 weeks, so 12 hours a week. The empty calendar gives 2.4 there:
     *   it divides the 10 working days by one working day a week instead of
     *   five (#648).
     */
    public static function perWeekCases(): array
    {
        return array(
            array('standard', 99916, 'none', false, 16),
            array('standard', 99916, 'none', true, 16),
            array('standard', 99917, 'none', false, 12),
            array('standard', 99917, 'none', true, 12),
            array('standard', 99918, 'none', false, 4),
            array('standard', 99918, 'none', true, 4),
            array('sunThu', 99916, 'none', false, 16),
            array('sunThu', 99916, 'none', true, 16),
            array('sunThu', 99917, 'none', false, 11.6666666667),
            array('sunThu', 99917, 'none', true, 11.6666666667),
            array('sunThu', 99918, 'none', false, 4),
            array('sunThu', 99918, 'none', true, 4),
            array('empty', 99916, 'none', false, 5.3333333333),
            array('empty', 99916, 'none', true, 5.3333333333),
            array('empty', 99917, 'none', false, 2.4),
            array('empty', 99917, 'none', true, 2.4),
            array('empty', 99918, 'none', false, 4),
            array('empty', 99918, 'none', true, 4),
            array('standard', 99916, 'one', false, 16),
            array('standard', 99916, 'one', true, 16),
            array('standard', 99917, 'one', false, 12),
            array('standard', 99917, 'one', true, 12),
            array('standard', 99918, 'one', false, 4),
            array('standard', 99918, 'one', true, 4),
            array('sunThu', 99916, 'one', false, 16),
            array('sunThu', 99916, 'one', true, 16),
            array('sunThu', 99917, 'one', false, 11.6666666667),
            array('sunThu', 99917, 'one', true, 11.6666666667),
            array('sunThu', 99918, 'one', false, 4),
            array('sunThu', 99918, 'one', true, 4),
            array('empty', 99916, 'one', false, 5.3333333333),
            array('empty', 99916, 'one', true, 5.3333333333),
            array('empty', 99917, 'one', false, 2.4),
            array('empty', 99917, 'one', true, 2.4),
            array('empty', 99918, 'one', false, 4),
            array('empty', 99918, 'one', true, 4),
            array('standard', 99916, 'two', false, 8),
            array('standard', 99916, 'two', true, 10.6666666667),
            array('standard', 99917, 'two', false, 6),
            array('standard', 99917, 'two', true, 8),
            array('standard', 99918, 'two', false, 2),
            array('standard', 99918, 'two', true, 2.6666666667),
            array('sunThu', 99916, 'two', false, 8),
            array('sunThu', 99916, 'two', true, 10.6666666667),
            array('sunThu', 99917, 'two', false, 5.8333333333),
            array('sunThu', 99917, 'two', true, 7.7777777778),
            array('sunThu', 99918, 'two', false, 2),
            array('sunThu', 99918, 'two', true, 2.6666666667),
            array('empty', 99916, 'two', false, 2.6666666667),
            array('empty', 99916, 'two', true, 3.5555555556),
            array('empty', 99917, 'two', false, 1.2),
            array('empty', 99917, 'two', true, 1.6),
            array('empty', 99918, 'two', false, 2),
            array('empty', 99918, 'two', true, 2.6666666667),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('perWeekCases')]
    public function testTaskDurationPerWeek($calendar, $taskId, $assignees, $usePercent, $expected)
    {
        $this->addDurationTasks($assignees);
        $this->useCalendar($calendar);
        $this->assertEqualsWithDelta($expected, $this->durationTask($taskId)->getTaskDurationPerWeek($usePercent), 0.0001);
    }
}

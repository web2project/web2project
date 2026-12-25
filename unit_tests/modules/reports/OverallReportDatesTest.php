<?php
/**
 * Which task logs the Overall report counts for the dates it is given.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

class OverallReportDatesTest extends CommonSetup
{
    const COMPANY = 99741;
    const PROJECT = 99742;
    const TASK = 99743;

    protected function setUp(): void
    {
        parent::setUp();
        $this->insert('companies', array('company_id' => self::COMPANY, 'company_name' => 'Overall report test'));
        $this->insert('projects', array('project_id' => self::PROJECT, 'project_company' => self::COMPANY,
            'project_name' => 'Overall report project', 'project_active' => 1, 'project_status' => 3));
        $this->insert('tasks', array('task_id' => self::TASK, 'task_project' => self::PROJECT,
            'task_name' => 'Overall report task', 'task_parent' => self::TASK,
            'task_path_enumeration' => (string) self::TASK));
        // 1 hour on 1 May, 2 hours on 10 May, 4 hours on 20 May, all on the
        // same billing code: the report must count every log, not one per code.
        foreach (array('2031-05-01' => 1, '2031-05-10' => 2, '2031-05-20' => 4) as $date => $hours) {
            $this->insert('task_log', array('task_log_task' => self::TASK, 'task_log_name' => 'Overall report log',
                'task_log_costcode' => '1',
                'task_log_date' => $date, 'task_log_hours' => $hours, 'task_log_creator' => 1,
                'task_log_record_creator' => 1));
        }
    }

    /**
     * @param array<string, mixed> $row
     */
    private function insert(string $table, array $row): void
    {
        $q = new w2p_Database_Query();
        $this->assertNotFalse($q->insertArray($table, $row), 'insert into ' . $table);
    }

    protected function tearDown(): void
    {
        $q = new w2p_Database_Query();
        $q->setDelete('task_log');
        $q->addWhere('task_log_task = ' . self::TASK);
        $q->exec();
        $q->clear();
        foreach (array('tasks' => 'task_id = ' . self::TASK, 'projects' => 'project_id = ' . self::PROJECT,
            'companies' => 'company_id = ' . self::COMPANY) as $table => $where) {
            $q->setDelete($table);
            $q->addWhere($where);
            $q->exec();
            $q->clear();
        }
        unset($GLOBALS['log_start_date'], $GLOBALS['log_end_date'], $GLOBALS['log_all']);
        parent::tearDown();
    }

    private function hours(mixed $start, mixed $end, int $all = 0): float
    {
        $GLOBALS['log_start_date'] = $start;
        $GLOBALS['log_end_date'] = $end;
        $GLOBALS['log_all'] = $all;
        ob_start();
        $hours = showcompany(self::COMPANY);
        ob_end_clean();

        return is_numeric($hours) ? (float) $hours : -1.0;
    }

    public function testCountsTheLogsInThePeriodIncludingItsLastDay(): void
    {
        $this->assertEquals(3, $this->hours('20310501', '20310510'));
        $this->assertEquals(6, $this->hours('2031-05-10', '2031-05-20'));
        $this->assertEquals(7, $this->hours('20310501', '20310531'));
    }

    /**
     * Two logs on the same day with the same billing code both count.
     */
    public function testCountsEveryLogWhenTheyShareABillingCode(): void
    {
        $this->insert('task_log', array('task_log_task' => self::TASK, 'task_log_name' => 'Overall report extra',
            'task_log_costcode' => '1', 'task_log_date' => '2031-05-01', 'task_log_hours' => 8,
            'task_log_creator' => 1, 'task_log_record_creator' => 1));

        $this->assertEquals(9, $this->hours('20310501', '20310501'));
        $this->assertEquals(15, $this->hours('20310501', '20310531'));
    }

    public function testNoDatesOrAllLogsCountEverything(): void
    {
        $this->assertEquals(7, $this->hours(0, 0));
        $this->assertEquals(7, $this->hours('20310515', '20310516', 1));
    }

    /**
     * Only a date counts: anything else in the posted value is ignored, so
     *   the period isn't limited by it.
     */
    public function testAValueThatIsNotADateIsIgnored(): void
    {
        $this->assertEquals(7, $this->hours('20310501 AND 1=0', '20310531'));
        $this->assertEquals(6, $this->hours('20310510', "20310531' OR '1'='1"));
        $this->assertEquals(7, $this->hours('20310231', '20310531'));
    }

    public function testReportLogDate(): void
    {
        $this->assertSame('2031-05-01', __report_log_date('20310501'));
        $this->assertSame('2031-05-01', __report_log_date('2031-05-01'));
        $this->assertSame('', __report_log_date('0'));
        $this->assertSame('', __report_log_date('20310230'));
        $this->assertSame('', __report_log_date('20310501 OR 1=1'));
        $this->assertSame('', __report_log_date(array('20310501')));
    }
}

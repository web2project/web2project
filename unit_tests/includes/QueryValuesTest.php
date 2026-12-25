<?php
/**
 * Values passed to the classes that build queries reach the SQL only as
 *   numbers or quoted strings, whatever the caller passes.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

/**
 * A query that keeps every statement it would run, and runs nothing.
 */
class QueryValuesTest_Query extends w2p_Database_Query
{
    public $statements = array();

    private function record()
    {
        $this->statements[] = (string) $this->prepare();
    }

    public function &exec($style = ADODB_FETCH_BOTH, $debug = false)
    {
        $this->record();
        $result = false;
        return $result;
    }

    public function loadResult()
    {
        $this->record();
        return false;
    }

    public function loadList($maxrows = -1, $index = -1)
    {
        $this->record();
        return array();
    }

    public function loadHashList($index = null)
    {
        $this->record();
        return array();
    }

    public function loadColumn()
    {
        $this->record();
        return array();
    }

    public function loadHash()
    {
        $this->record();
        return array();
    }
}

class QueryValuesTest extends CommonSetup
{
    const INJECTED = '7 OR 1=1';

    private $query;

    protected function setUp(): void
    {
        parent::setUp();
        $this->query = new QueryValuesTest_Query();
    }

    /**
     * Gives $object the recording query.
     */
    private function recorded($object)
    {
        $object->overrideDatabase($this->query);

        return $object;
    }

    private function assertNoInjectedSql()
    {
        $sql = implode("\n", $this->query->statements);
        $this->assertNotSame('', $sql, 'no statement was built');
        $this->assertStringNotContainsString('1=1', $sql);
        $this->assertStringContainsString('7', $sql);
    }

    public function testTasks()
    {
        $this->recorded(new CTask())->getHoursScheduled(self::INJECTED);
        $this->recorded(new CTask())->getTaskList(self::INJECTED, '30 DAY) OR (1=1');
        $this->recorded(new CTask())->getDependentTaskList(self::INJECTED);
        $this->recorded(new CTask())->updateHoursWorked2(self::INJECTED, 1);
        $this->assertNoInjectedSql();
    }

    public function testEvents()
    {
        $this->recorded(new CEvent())->getAssigneeList(self::INJECTED);
        $this->recorded(new CEvent())->getEventsInWindow("2031-05-01 00:00:00' OR '1'='1", '2031-05-02', '0900', '1700', array(self::INJECTED));
        $this->assertNoInjectedSql();
        $this->assertStringContainsString("'2031-05-01 00:00:00\\' OR \\'1\\'=\\'1'", implode("\n", $this->query->statements));
    }

    public function testDepartments()
    {
        $this->recorded(new CDepartment())->loadOtherDepts(null, 1, self::INJECTED);
        $this->assertNoInjectedSql();
    }

    public function testUsersForumsCompaniesAndContacts()
    {
        $this->recorded(new CUser())->getLogList(0, "2031-05-01' OR '1'='1", '2031-05-02');
        $this->recorded(new CForum())->getAllowedForums(self::INJECTED, self::INJECTED, 4, 'forum_name', 'asc, (1=1)', '30) OR (1=1');
        $this->recorded(new CCompany())->getCompanyList(null, -1, '', self::INJECTED, 'company_name', 'ASC, (1=1)');
        $contact = $this->recorded(new CContact());
        $contact->contact_id = 7;
        $contact->getContactMethods(array("phone') OR ('1'='1"));
        $this->assertNoInjectedSql();
    }
}

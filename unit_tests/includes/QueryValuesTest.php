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
    /** @var list<string> */
    public array $statements = array();

    private function record(): void
    {
        $this->statements[] = (string) $this->prepare();
    }

    public function &exec($style = ADODB_FETCH_BOTH, $debug = false)
    {
        $this->record();
        $result = false;
        return $result;
    }

    public function loadResult(): mixed
    {
        $this->record();
        return false;
    }

    /**
     * @return array<mixed>
     */
    public function loadList($maxrows = -1, $index = -1): array
    {
        $this->record();
        return array();
    }

    /**
     * @param mixed $index
     * @return array<mixed>
     */
    public function loadHashList($index = null): array
    {
        $this->record();
        return array();
    }

    /**
     * @return array<mixed>
     */
    public function loadColumn(): array
    {
        $this->record();
        return array();
    }

    /**
     * @return array<mixed>
     */
    public function loadHash(): array
    {
        $this->record();
        return array();
    }

    /**
     * @param object $object
     */
    public function loadObject(&$object, $bindAll = false, $strip = true): bool
    {
        $this->record();
        return false;
    }
}

class QueryValuesTest extends CommonSetup
{
    const INJECTED = '7 OR 1=1';

    private QueryValuesTest_Query $query;

    protected function setUp(): void
    {
        parent::setUp();
        $this->query = new QueryValuesTest_Query();
    }

    /**
     * Gives $object the recording query.
     *
     * @template T of w2p_Core_BaseObject
     * @param T $object
     * @return T
     */
    private function recorded(w2p_Core_BaseObject $object): w2p_Core_BaseObject
    {
        $object->overrideDatabase($this->query);

        return $object;
    }

    private function assertNoInjectedSql(): void
    {
        $sql = implode("\n", $this->query->statements);
        $this->assertNotSame('', $sql, 'no statement was built');
        $this->assertStringNotContainsString('1=1', $sql);
        $this->assertStringContainsString('7', $sql);
    }

    public function testTasks(): void
    {
        $this->recorded(new CTask())->getHoursScheduled(self::INJECTED);
        // @phpstan-ignore argument.type (a caller passing the wrong type is the point)
        $this->recorded(new CTask())->getTaskList(self::INJECTED, '30 DAY) OR (1=1');
        $this->recorded(new CTask())->getDependentTaskList(self::INJECTED);
        $this->recorded(new CTask())->updateHoursWorked2(self::INJECTED, 1);
        $this->assertNoInjectedSql();
    }

    public function testEvents(): void
    {
        $this->recorded(new CEvent())->getAssigneeList(self::INJECTED);
        $this->recorded(new CEvent())->getEventsInWindow("2031-05-01 00:00:00' OR '1'='1", '2031-05-02', '0900', '1700', array(self::INJECTED));
        $this->assertNoInjectedSql();
        $this->assertStringContainsString("'2031-05-01 00:00:00\\' OR \\'1\\'=\\'1'", implode("\n", $this->query->statements));
    }

    public function testDepartments(): void
    {
        // @phpstan-ignore argument.type (a caller passing the wrong type is the point)
        $this->recorded(new CDepartment())->loadOtherDepts(null, 1, self::INJECTED);
        $this->assertNoInjectedSql();
    }

    public function testUsersForumsCompaniesAndContacts(): void
    {
        $this->recorded(new CUser())->getLogList(0, "2031-05-01' OR '1'='1", '2031-05-02');
        // @phpstan-ignore argument.type (a caller passing the wrong type is the point)
        $this->recorded(new CForum())->getAllowedForums(self::INJECTED, self::INJECTED, 4, 'forum_name', 'asc, (1=1)', '30) OR (1=1');
        // @phpstan-ignore argument.type (a caller passing the wrong type is the point)
        $this->recorded(new CCompany())->getCompanyList(null, -1, '', self::INJECTED, 'company_name', 'ASC, (1=1)');
        $contact = $this->recorded(new CContact());
        $contact->contact_id = 7;
        $contact->getContactMethods(array("phone') OR ('1'='1"));
        $this->assertNoInjectedSql();
    }

    public function testResourcesBillingCodesLinksAndMessages(): void
    {
        $this->recorded(new CResource())->getTasksByResources(array(7 => 1), "2031-05-01' OR '1'='1", '2031-05-02');
        $this->recorded(new CSystem_Bcode())->calculateTaskCost(7, "2031-05-01' OR '1'='1", '2031-05-02');
        // @phpstan-ignore argument.type (a caller passing the wrong type is the point)
        $this->recorded(new CLink())->getProjectTaskLinksByCategory(null, 0, 0, self::INJECTED);
        // @phpstan-ignore argument.type (a caller passing the wrong type is the point)
        $this->recorded(new CForum_Message())->loadByParent(self::INJECTED);
        $this->recorded(new w2p_Core_CustomFieldManager())->getStructure("projects' OR '1'='1");
        $this->assertNoInjectedSql();
    }
}

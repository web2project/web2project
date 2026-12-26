<?php
/**
 * Class for testing Departments functionality
 *
 * PHP version 5
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @author     D. Keith Casey, Jr.<caseydk@users.sourceforge.net>
 * @category   CDepartments
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 * @link       http://www.web2project.net
 */

class CDepartmentsTest extends CommonSetup
{

    protected function setUp(): void
    {
        parent::setUp();

      // Set before the object is made: it keeps the permissions it starts with.
      $GLOBALS['acl'] = new w2p_Mocks_Permissions();
      $this->obj = new CDepartment();
      $this->obj->overrideDatabase($this->mockDB);

      $this->post_data = array(
          'dosql'             => 'do_dept_aed',
          'dept_id'           => 0,
          'dept_parent'       => 0,
          'dept_company'      => 1,
          'dept_name'         => 'My Department',
          'dept_phone'        => '815-555-1212',
          'dept_fax'          => '301-555-1212',
          'dept_address1'     => '123 Fake Street',
          'dept_address2'     => 'Suite A',
          'dept_city'         => 'Beverly Hills',
          'dept_state'        => 'CA',
          'dept_zip'          => '90210',
          'dept_country'      => 'US',
          'dept_url'          => 'http://web2project.net/',
          'dept_desc'         => 'This is my department description',
          'dept_owner'        => 1,
          'dept_email'        => 'test@example.org',
          'dept_type'         => '1'
      );
    }

    public function testObjectProperties()
    {
        parent::objectPropertiesTest('CDepartment', 17);
    }

    /**
     * Tests that the proper error message is returned when a dept is attempted
     * to be created without a name.
     */
    public function testCreateDepartmentNoName()
    {
        unset($this->post_data['dept_name']);
        $this->obj->bind($this->post_data);

        /**
        * Verify we got the proper error message
        */
        $this->assertFalse($this->obj->store());
        $this->assertArrayHasKey('dept_name', $this->obj->getError());

        /**
        * Verify that dept id was not set
        */
        $this->AssertEquals(0, $this->obj->dept_id);
    }

    /**
    * Tests that the proper error message is returned when a dept is attempted
    * to be created without a url.
    */
    public function testCreateDepartmentNoCompany()
    {
        $this->post_data['dept_company'] = '';
        $this->obj->bind($this->post_data);

        /**
        * Verify we got the proper error message
        */
        $this->assertFalse($this->obj->store());
        $this->assertArrayHasKey('dept_company', $this->obj->getError());

        /**
        * Verify that dept id was not set
        */
        $this->AssertEquals(0, $this->obj->dept_id);
    }

    /**
     * Tests loading the Department Object
     */
    public function testLoad()
    {
        $this->obj->bind($this->post_data);
        $result = $this->obj->store();
        $this->assertTrue($result);

        $item = new CDepartment();
        $item->overrideDatabase($this->mockDB);
        $this->post_data['dept_id'] = $this->obj->dept_id;
        $this->mockDB->stageHash($this->post_data);
        $item->load($this->obj->dept_id);

        $this->assertEquals($this->obj->dept_name,      $item->dept_name);
        $this->assertEquals($this->obj->dept_company,   $item->dept_company);
        $this->assertEquals($this->obj->dept_parent,    $item->dept_parent);
        $this->assertEquals($this->obj->dept_owner,     $item->dept_owner);
        $this->assertEquals($this->obj->dept_type,      $item->dept_type);
        $this->assertEquals($this->obj->dept_id,        $item->dept_id);
    }

    /**
     * Tests the proper creation of a dept
     */
    public function testStoreCreate()
    {
      $this->obj->bind($this->post_data);
      $result = $this->obj->store();

      $this->assertTrue($result);
      $this->assertEquals('My Department',  $this->obj->dept_name);
      $this->assertEquals(1,                $this->obj->dept_company);
      $this->assertEquals(0,                $this->obj->dept_parent);
      $this->assertEquals(1,                $this->obj->dept_owner);
      $this->assertEquals(1,                $this->obj->dept_type);
      $this->assertNotEquals(0,             $this->obj->dept_id);
    }

    /**
     * Tests the update of a dept
     */
    public function testStoreUpdate()
    {
        $this->obj->bind($this->post_data);
        $result = $this->obj->store();
        $this->assertTrue($result);
        $original_id = $this->obj->dept_id;

        $this->obj->dept_name = 'Change the department name';
        $result = $this->obj->store();

        $this->assertTrue($result);
        $new_id = $this->obj->dept_id;

        $this->assertEquals($original_id,                    $new_id);
        $this->assertEquals('Change the department name',    $this->obj->dept_name);
    }

    /**
     * Tests the delete of a dept
     */
    public function testDelete()
    {
        $this->obj->bind($this->post_data);
        $result = $this->obj->store();
        $this->assertTrue($result);
        $original_id = $this->obj->dept_id;
        $result = $this->obj->delete();

        $item = new CDepartment();
        $item->overrideDatabase($this->mockDB);
        $this->mockDB->stageHash(array('dept_name' => '', 'dept_owner' => ''));
        $item->load($original_id);

        $this->assertEquals('',              $item->dept_name);
        $this->assertEquals('',              $item->dept_owner);
    }

    /**
     * loadFull() loads the department by id
     */
    public function testLoadFull()
    {
        $this->withDepartments(function () {
            $department = new CDepartment();
            $department->loadFull(null, 99852);

            $this->assertSame('Alpha', $department->dept_name);
            $this->assertSame(99851, (int) $department->dept_company);
        });
    }

    /**
     * The company's other departments, by name
     */
    public function testLoadOtherDepts()
    {
        $this->withDepartments(function () {
            $department = new CDepartment();

            $this->assertSame(array(99853 => 'Beta', 99854 => 'Gamma'), $department->loadOtherDepts(null, 99851, 99852));
            $this->assertSame(array(99852 => 'Alpha', 99853 => 'Beta', 99854 => 'Gamma'), $department->loadOtherDepts(null, 99851));
        });
    }

    /**
     * The SQL getFilteredDepartmentList() built on the mock query, run
     *   against the real database.
     */
    private function filteredListSql($searchString)
    {
        global $db;

        $this->mockDB->stageList(array());
        $this->obj->getFilteredDepartmentList(null, -1, $searchString);
        $sql = $this->mockDB->prepare();

        $rs = $db->Execute($sql);
        $this->assertNotFalse($rs, 'getFilteredDepartmentList() built invalid SQL: ' . $sql);

        return array($sql, $rs->RecordCount());
    }

    /**
     * GHSA-mj5m-6227-52vv: a quote in the search term stays inside the SQL
     *   string, so it cannot add conditions to the query.
     */
    public function testGetFilteredDepartmentList()
    {
        list($sql, $count) = $this->filteredListSql("zzqqxx' OR 1=1 -- ");
        $this->assertStringNotContainsString("'%zzqqxx' OR 1=1", $sql);
        $this->assertStringContainsString("dept_name LIKE '%zzqqxx\\' OR 1=1 -- %'", $sql);
        $this->assertEquals(0, $count);

        list($sql, $count) = $this->filteredListSql("zzqqxx%' OR SLEEP(1) OR '%");
        $this->assertEquals(0, $count);

        list($sql) = $this->filteredListSql('');
        $this->assertStringNotContainsString('dept_name LIKE', $sql);
    }

    /**
     * check() gives the validation errors
     */
    public function testCheck()
    {
        $this->obj->bind($this->post_data);
        $this->assertSame(array(), $this->obj->check());

        $this->obj->dept_name = '';
        $this->obj->dept_company = 0;
        $errors = $this->obj->check();
        $this->assertArrayHasKey('dept_name', $errors);
        $this->assertArrayHasKey('dept_company', $errors);

        $department = new CDepartment();
        $department->overrideDatabase($this->mockDB);
        $department->bind($this->post_data);
        $department->dept_id = 7;
        $department->dept_parent = 7;
        $this->assertArrayHasKey('dept_parent', $department->check());
    }

    /**
     * Only allowed departments that aren't denied
     */
    public function testGetAllowedRecords()
    {
        $this->withDepartments(function () {
            $extra = array('from' => '', 'join' => '', 'on' => '', 'where' => 'dept_company = 99851');

            $department = $this->departmentWith(array(99852, 99853), array(99853));
            $this->assertSame(array(99852), array_map('intval', array_keys($department->getAllowedRecords(1, 'dept_id, dept_name', 'dept_name', 'dept_id', $extra))));

            $department = $this->departmentWith(array('0'), array(99854));
            $this->assertSame(array(99852, 99853), array_map('intval', array_keys($department->getAllowedRecords(1, 'dept_id, dept_name', 'dept_name', 'dept_id', $extra))));

            $this->assertSame(array(), $department->getAllowedRecords(0));

            // where alone, without from, join and on
            $records = $department->getAllowedRecords(1, 'dept_id', 'dept_id', 'dept_id', array('where' => 'dept_company = 99851'));
            $this->assertSame(array(99852, 99853), array_map('intval', array_keys($records)));
        });
    }

    /**
     * The WHERE conditions for allowed and denied departments
     */
    public function testGetAllowedSQL()
    {
        $this->assertSame(array('(dept_id IS NULL)'), $this->departmentWith(array(), array())->getAllowedSQL(1));
        $this->assertSame(array(), $this->departmentWith(array('0'), array())->getAllowedSQL(1));
        $this->assertSame(array('(d.dept_id IN (5,6) OR d.dept_id IS NULL)', '(d.dept_id NOT IN (6) OR d.dept_id IS NULL)'),
            $this->departmentWith(array(5, 6), array(6))->getAllowedSQL(1, 'd.dept_id'));
        $this->assertSame(array('(dept_id IS NULL)'), $this->departmentWith(array('0'), array('0'))->getAllowedSQL(1));
        $this->assertSame(array(), $this->departmentWith(array(5), array())->getAllowedSQL(0));
    }

    /**
     * The same conditions added to a query
     */
    public function testSetAllowedSQL()
    {
        $this->withDepartments(function () {
            $q = new w2p_Database_Query();
            $q->addTable('departments');
            $q->addQuery('dept_id');
            $q->addWhere('dept_company = 99851');
            $q->addOrder('dept_id');
            $q = $this->departmentWith(array(99852, 99854), array(99854))->setAllowedSQL(1, $q);
            $this->assertSame(array('99852'), array_map('strval', $q->loadColumn()));

            $q = new w2p_Database_Query();
            $q->addTable('departments');
            $q->addQuery('dept_id');
            $q->addWhere('dept_company = 99851');
            $q = $this->departmentWith(array(), array())->setAllowedSQL(1, $q);
            $this->assertSame(array(), $q->loadColumn(), 'nothing allowed: nothing listed');
        });
    }

    /**
     * getDepartmentList() is deprecated: it says so and gives the
     *   company's top departments
     */
    public function testGetDepartmentList()
    {
        $this->withDepartments(function () {
            $list = array();
            $notices = $this->captureNotices(function () use (&$list) {
                $list = CDepartment::getDepartmentList($this->_AppUI, 99851, 0);
            });

            $this->assertCount(1, $notices);
            $this->assertSame(array(99852, 99854), array_map('intval', array_keys($list)));
            $this->assertSame('Alpha', $list[99852]['dept_name']);
        });
    }

    /**
     * getContactList() is deprecated: it says so and gives the
     *   department's contacts
     */
    public function testGetContactList()
    {
        $this->withDepartments(function () {
            $this->insertRow('contacts', array('contact_id' => 99855, 'contact_first_name' => 'Dana',
                'contact_last_name' => 'Unit', 'contact_display_name' => 'Dana Unit', 'contact_owner' => 1,
                'contact_private' => 0, 'contact_company' => 99851, 'contact_department' => 99852));
            try {
                $list = array();
                $notices = $this->captureNotices(function () use (&$list) {
                    $list = CDepartment::getContactList($this->_AppUI, 99852);
                });

                $this->assertCount(1, $notices);
                $this->assertSame(array(99855), array_map('intval', array_keys($list)));
                $this->assertSame('Dana Unit', $list[99855]['contact_name']);
            } finally {
                $this->deleteRows('contacts', 'contact_id = 99855');
            }
        });
    }

    public function testHook_search() {
        $search = $this->obj->hook_search();

        $this->assertTrue(array_key_exists('search_fields', $search));
        $this->assertEquals(count($search), 8);
    }

    /*
     * As for companies: quotes and angle brackets go, a null URL stays null (#602).
     */
    public function testStoreStripsQuotesAndBracketsFromTheUrl()
    {
        $this->obj->bind($this->post_data);
        $this->obj->dept_url = 'https://a.example/"x\'<y>';
        $this->assertTrue($this->obj->store());
        $this->assertSame('https://a.example/xy', $this->obj->dept_url);

        $department = new CDepartment();
        $department->overrideDatabase($this->mockDB);
        $department->bind($this->post_data);
        $department->dept_url = null;
        $this->assertTrue($department->store());
        $this->assertNull($department->dept_url);
    }

    /**
     * Runs $test with company 99851 and its departments Alpha (99852), Beta
     *   (99853, under Alpha) and Gamma (99854) in the database.
     */
    private function withDepartments(callable $test): void
    {
        $this->insertRow('companies', array('company_id' => 99851, 'company_name' => 'Department test company'));
        foreach (array(99852 => array('Alpha', 0), 99853 => array('Beta', 99852), 99854 => array('Gamma', 0)) as $id => $dept) {
            $this->insertRow('departments', array('dept_id' => $id, 'dept_company' => 99851, 'dept_name' => $dept[0],
                'dept_parent' => $dept[1], 'dept_owner' => 1));
        }
        try {
            $test();
        } finally {
            $this->deleteRows('departments', 'dept_company = 99851');
            $this->deleteRows('companies', 'company_id = 99851');
        }
    }

    /**
     * A department whose permissions allow and deny these department ids.
     *
     * @param list<int|string> $allowed
     * @param list<int|string> $denied
     */
    private function departmentWith(array $allowed, array $denied): CDepartment
    {
        $saved = $GLOBALS['acl'];
        $GLOBALS['acl'] = new CDepartmentsTest_Permissions($allowed, $denied);
        try {
            return new CDepartment();
        } finally {
            $GLOBALS['acl'] = $saved;
        }
    }
}

/**
 * Permissions that allow and deny the items they are given.
 */
class CDepartmentsTest_Permissions extends w2p_Mocks_Permissions
{
    /** @var list<int|string> */
    private array $allowed;
    /** @var list<int|string> */
    private array $denied;

    /**
     * @param list<int|string> $allowed
     * @param list<int|string> $denied
     */
    public function __construct(array $allowed, array $denied)
    {
        $this->allowed = $allowed;
        $this->denied = $denied;
    }

    /**
     * @return list<int|string>
     */
    public function &getAllowedItems($module, $uid = null)
    {
        return $this->allowed;
    }

    /**
     * @return list<int|string>
     */
    public function &getDeniedItems($module, $uid = null)
    {
        return $this->denied;
    }
}

<?php
/**
 * Class for testing companies functionality
 *
 * PHP version 5
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @author     Trevor Morse <trevor.morse@gmail.com>
 * @category   CCompanies
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 * @link       http://www.web2project.net
 */

class CCompaniesTest extends CommonSetup
{

    public function setUp(): void
    {
        parent::setUp();

        // Set before the object is made: it keeps the permissions it starts with.
        $GLOBALS['acl'] = new w2p_Mocks_Permissions();
        $this->obj = new CCompany();
        $this->obj->overrideDatabase($this->mockDB);

        $this->post_data = array (
            'dosql'                 => 'do_company_aed',
            'company_id'            => 0,
            'company_name'          => 'UnitTestCompany',
            'company_email'         => 'web2project@example.org',
            'company_phone1'        => '1.999.999.9999',
            'company_phone2'        => '1.999.999.9998',
            'company_fax'           => '1.999.999.9997',
            'company_address1'      => 'Address 1',
            'company_address2'      => 'Address 2',
            'company_city'          => 'City',
            'company_state'         => 'CA',
            'company_zip'           => '90210',
            'company_country'       => 'US',
            'company_primary_url'   => 'web2project.net',
            'company_owner'         => 1,
            'company_type'          => 2,
            'company_description'   => 'This is a company.'

        );
    }

    public function testObjectProperties()
    {
        parent::objectPropertiesTest('CCompany', 16);
    }

    /**
     * Tests that the proper error message is returned when a company
     * is attempted to be created without a name.
     */
    public function testCreateCompanyNoName()
    {
        unset($this->post_data['company_name']);
        $this->obj->bind($this->post_data);

        /**
         * Verify we got the proper error message
         */
        $this->assertFalse($this->obj->store());
        $this->assertArrayHasKey('company_name', $this->obj->getError());

        /**
         * Verify that company id was not set
         */
        $this->assertEquals(0, $this->obj->company_id);
    }

    /**
     * Tests the proper creation of a company
     */
    public function testStoreCreate()
    {
        $this->obj->bind($this->post_data);
        $result = $this->obj->store();

        $this->assertTrue($result);
        $this->assertEquals('UnitTestCompany',          $this->obj->company_name);
        $this->assertEquals('web2project@example.org',  $this->obj->company_email);
        $this->assertEquals('1.999.999.9999',           $this->obj->company_phone1);
        $this->assertEquals('1.999.999.9998',           $this->obj->company_phone2);
        $this->assertEquals('1.999.999.9997',           $this->obj->company_fax);
        $this->assertEquals('Address 1',                $this->obj->company_address1);
        $this->assertEquals('Address 2',                $this->obj->company_address2);
        $this->assertEquals('City',                     $this->obj->company_city);
        $this->assertEquals('CA',                       $this->obj->company_state);
        $this->assertEquals('90210',                    $this->obj->company_zip);
        $this->assertEquals('US',                       $this->obj->company_country);
        $this->assertEquals('web2project.net',          $this->obj->company_primary_url);
        $this->assertEquals(1,                          $this->obj->company_owner);
        $this->assertEquals(2,                          $this->obj->company_type);
        $this->assertEquals('This is a company.' ,      $this->obj->company_description);
        $this->assertNotEquals(0,                       $this->obj->company_id);
    }

    /**
     * Tests loading the Company Object
     */
    public function testLoad()
    {
        $this->obj->bind($this->post_data);
        $result = $this->obj->store();
        $this->assertTrue($result);

        $item = new CCompany();
        $item->overrideDatabase($this->mockDB);
        $this->post_data['company_id'] = $this->obj->company_id;
        $this->mockDB->stageHash($this->post_data);
        $item->load($this->obj->company_id);

        $this->assertEquals($this->obj->company_name,         $item->company_name);
        $this->assertEquals($this->obj->company_primary_url,  $item->company_primary_url);
        $this->assertEquals($this->obj->company_owner,        $item->company_owner);
        $this->assertEquals($this->obj->company_type,         $item->company_type);
    }

    /**
     * Tests loading the Company Object
     */
    public function testLoadFull()
    {
        $this->mockDB->stageHash($this->post_data);

        $this->obj->loadFull(null, 1);

        $this->assertEquals('UnitTestCompany',          $this->obj->company_name);
        $this->assertEquals('web2project@example.org',  $this->obj->company_email);
        $this->assertEquals('1.999.999.9999',           $this->obj->company_phone1);
        $this->assertEquals('1.999.999.9998',           $this->obj->company_phone2);
        $this->assertEquals('1.999.999.9997',           $this->obj->company_fax);
        $this->assertEquals('Address 1',                $this->obj->company_address1);
        $this->assertEquals('Address 2',                $this->obj->company_address2);
        $this->assertEquals('City',                     $this->obj->company_city);
        $this->assertEquals('CA',                       $this->obj->company_state);
        $this->assertEquals('90210',                    $this->obj->company_zip);
        $this->assertEquals('US',                       $this->obj->company_country);
        $this->assertEquals('web2project.net',          $this->obj->company_primary_url);
        $this->assertEquals(1,                          $this->obj->company_owner);
        $this->assertEquals(2,                          $this->obj->company_type);
        $this->assertEquals('This is a company.' ,      $this->obj->company_description);
    }

    /**
     * Tests the update of a company
     */
    public function testStoreUpdate()
    {
        $this->obj->bind($this->post_data);
        $result = $this->obj->store();
        $this->assertTrue($result);
        $original_id = $this->obj->company_id;

        $this->obj->company_name = 'UpdatedCompany';
        $this->obj->company_address1 = 'Updated Address 1';
        $result = $this->obj->store();
        $this->assertTrue($result);
        $new_id = $this->obj->company_id;

        $this->assertEquals($original_id,        $new_id);
        $this->assertEquals('UpdatedCompany',    $this->obj->company_name);
        $this->assertEquals('Updated Address 1', $this->obj->company_address1);
    }

    /**
     * Tests the delete of a company
     */
    public function testDelete()
    {
        $this->obj->bind($this->post_data);
        $result = $this->obj->store();
        $this->assertTrue($result);
        $original_id = $this->obj->company_id;
        $result = $this->obj->delete();

        $item = new CCompany();
        $item->overrideDatabase($this->mockDB);
        $this->mockDB->stageHash(array('company_name' => '', 'company_owner' => ''));
        $item->load($original_id);

        $this->assertEquals('',              $item->company_name);
        $this->assertEquals('',              $item->company_owner);
    }

    /**
     * Tests loading list of companies with no criteria
     */
    public function testGetCompanyListNoCriteria()
    {

        $this->mockDB->stageList(
                array('company_id' => 2, 'company_name' => 'CreatedCompany',
                    'company_type' => 1, 'countp' => 1,
                    'contact_display_name' => 'Admin Person'));
        $this->mockDB->stageList(
                array('company_id' => 3, 'company_name' => 'CreatedCompany',
                    'company_type' => 2, 'countp' => 0,
                    'contact_display_name' => 'Admin Person'));
        $this->mockDB->stageList(
                array('company_id' => 1, 'company_name' => 'UnitTestCompany',
                    'company_type' => 2, 'countp' => 1,
                    'contact_display_name' => 'Admin Person'));
        $this->mockDB->stageList(
                array('company_id' => 4, 'company_name' => 'UpdatedCompany',
                    'company_type' => 2, 'countp' => 0,
                    'contact_display_name' => 'Admin Person'));

        $companies = $this->obj->getCompanyList();

        $this->assertIsArray($companies);
        $this->assertEquals(4,                             count($companies));
        $this->assertEquals(2,                             $companies[0]['company_id']);
        $this->assertEquals('CreatedCompany',              $companies[0]['company_name']);
        $this->assertEquals(1,                             $companies[0]['company_type']);
        $this->assertEquals(1,                             $companies[0]['countp']);
        $this->assertEquals('Admin Person',                $companies[0]['contact_display_name']);

        $this->assertEquals(3,                             $companies[1]['company_id']);
        $this->assertEquals('CreatedCompany',              $companies[1]['company_name']);
        $this->assertEquals(2,                             $companies[1]['company_type']);
        $this->assertEquals(0,                             $companies[1]['countp']);
        $this->assertEquals('Admin Person',                $companies[1]['contact_display_name']);

        $this->assertEquals(1,                             $companies[2]['company_id']);
        $this->assertEquals('UnitTestCompany',             $companies[2]['company_name']);
        $this->assertEquals(2,                             $companies[2]['company_type']);
        $this->assertEquals(1,                             $companies[2]['countp']);
        $this->assertEquals('Admin Person',                $companies[2]['contact_display_name']);

        $this->assertEquals(4,                             $companies[3]['company_id']);
        $this->assertEquals('UpdatedCompany',              $companies[3]['company_name']);
        $this->assertEquals(2,                             $companies[3]['company_type']);
        $this->assertEquals(0,                             $companies[3]['countp']);
        $this->assertEquals('Admin Person',                $companies[3]['contact_display_name']);
    }

    /**
    * Tests loading list of companies by Type
    */
    public function testGetCompanyListByTypeNoMatch()
    {
        $results = $this->obj->getCompanyList(null, 3);

        $this->assertIsArray($results);
        $this->assertEquals(0, count($results));
    }

    /**
    * Tests loading list of companies by Type
    */
    public function testGetCompanyListByType()
    {
        $this->mockDB->stageList(
                array('company_id' => 2, 'company_name' => 'CreatedCompany',
                    'company_type' => 1, 'countp' => 1,
                    'contact_display_name' => 'Admin Person'));

        $companies = $this->obj->getCompanyList(null, 1);

        $this->assertIsArray($companies);
        $this->assertEquals(1,                             count($companies));
        $this->assertEquals(2,                             $companies[0]['company_id']);
        $this->assertEquals('CreatedCompany',              $companies[0]['company_name']);
        $this->assertEquals(1,                             $companies[0]['company_type']);
        $this->assertEquals(1,                             $companies[0]['countp']);
        $this->assertEquals('Admin Person',                $companies[0]['contact_display_name']);
    }

    /**
    * Tests loading list of companies by search string
    */
    public function testGetCompanyListByStringNoMatch()
    {
        $results = $this->obj->getCompanyList(null, -1, 'This is a company');

        $this->assertIsArray($results);
        $this->assertEquals(0, count($results));
    }

    /**
    * Tests loading list of companies by owner id
    */
    public function testGetCompanyListByOwnerIDNoMatch()
    {
        $results = $this->obj->getCompanyList(null, -1, '', 2);

        $this->assertIsArray($results);
        $this->assertEquals(0, count($results));
    }

    /**
    * Tests loading list of companies by owner id
    */
    public function testGetCompanyListByOwnerID()
    {
        $this->mockDB->stageList(
                array('company_id' => 2, 'company_name' => 'CreatedCompany',
                    'company_type' => 1, 'countp' => 1,
                    'contact_display_name' => 'Admin Person'));
        $this->mockDB->stageList(
                array('company_id' => 3, 'company_name' => 'CreatedCompany',
                    'company_type' => 2, 'countp' => 0,
                    'contact_display_name' => 'Admin Person'));
        $this->mockDB->stageList(
                array('company_id' => 1, 'company_name' => 'UnitTestCompany',
                    'company_type' => 2, 'countp' => 1,
                    'contact_display_name' => 'Admin Person'));
        $this->mockDB->stageList(
                array('company_id' => 4, 'company_name' => 'UpdatedCompany',
                    'company_type' => 2, 'countp' => 0,
                    'contact_display_name' => 'Admin Person'));

        $companies = $this->obj->getCompanyList(null, -1, '', 1);

        $this->assertIsArray($companies);
        $this->assertEquals(4,                             count($companies));
        $this->assertEquals(2,                             $companies[0]['company_id']);
        $this->assertEquals('CreatedCompany',              $companies[0]['company_name']);
        $this->assertEquals(1,                             $companies[0]['company_type']);
        $this->assertEquals(1,                             $companies[0]['countp']);
        $this->assertEquals('Admin Person',                $companies[0]['contact_display_name']);

        $this->assertEquals(3,                             $companies[1]['company_id']);
        $this->assertEquals('CreatedCompany',              $companies[1]['company_name']);
        $this->assertEquals(2,                             $companies[1]['company_type']);
        $this->assertEquals(0,                             $companies[1]['countp']);
        $this->assertEquals('Admin Person',                $companies[1]['contact_display_name']);

        $this->assertEquals(1,                             $companies[2]['company_id']);
        $this->assertEquals('UnitTestCompany',             $companies[2]['company_name']);
        $this->assertEquals(2,                             $companies[2]['company_type']);
        $this->assertEquals(1,                             $companies[2]['countp']);
        $this->assertEquals('Admin Person',                $companies[2]['contact_display_name']);

        $this->assertEquals(4,                             $companies[3]['company_id']);
        $this->assertEquals('UpdatedCompany',              $companies[3]['company_name']);
        $this->assertEquals(2,                             $companies[3]['company_type']);
        $this->assertEquals(0,                             $companies[3]['countp']);
        $this->assertEquals('Admin Person',                $companies[3]['contact_display_name']);
    }

    /**
     * A company with a project can't be deleted; an empty one can
     */
    public function testCanDelete()
    {
        $this->withCompany(function () {
            $company = new CCompany();
            $company->load(99861);
            $this->assertTrue($company->canDelete());

            $this->insertRow('projects', array('project_id' => 99862, 'project_company' => 99861, 'project_owner' => 1,
                'project_name' => 'Company test project', 'project_active' => 1, 'project_status' => 3));
            try {
                $company = new CCompany();
                $company->load(99861);
                $this->assertFalse($company->canDelete());
                $this->assertArrayHasKey('noDeleteRecord-Projects', $company->getError());
            } finally {
                $this->deleteRows('projects', 'project_id = 99862');
            }
        });
    }

    /**
     * The company list: by name, type and owner, with its project counts
     */
    public function testGetCompanyList()
    {
        $this->withCompany(function () {
            $this->insertRow('projects', array('project_id' => 99863, 'project_company' => 99861, 'project_owner' => 1,
                'project_name' => 'Active project', 'project_active' => 1, 'project_status' => 3));
            $this->insertRow('projects', array('project_id' => 99864, 'project_company' => 99861, 'project_owner' => 1,
                'project_name' => 'Archived project', 'project_active' => 0, 'project_status' => 3));
            try {
                $company = new CCompany();
                $list = $company->getCompanyList(null, -1, 'Company test');
                $this->assertCount(1, $list);
                $this->assertSame(99861, (int) $list[0]['company_id']);
                $this->assertSame(1, (int) $list[0]['countp']);
                $this->assertSame(1, (int) $list[0]['inactive']);

                $this->assertCount(1, $company->getCompanyList(null, 3, 'Company test'));
                $this->assertCount(0, $company->getCompanyList(null, 2, 'Company test'));
                $this->assertCount(0, $company->getCompanyList(null, -1, 'Company test', 2), 'owned by someone else');
                $this->assertCount(0, $company->getCompanyList(null, -1, '%_none_%'), 'the search is literal');
            } finally {
                $this->deleteRows('projects', 'project_id IN (99863, 99864)');
            }
        });
    }

    public function testGetCompanies()
    {
        $results = $this->obj->loadAll();
        $this->assertEquals(0,                  count($results));

        $this->mockDB->stageHashList(1, array('company_id' => 1, 'company_name' => 'First Company'));
        $this->mockDB->stageHashList(2, array('company_id' => 2, 'company_name' => 'Second Company'));
        $results = $this->obj->loadAll();

        $this->assertEquals(2,                  count($results));
        $this->assertEquals('First Company',    $results[1]['company_name']);
        $this->assertEquals('Second Company',   $results[2]['company_name']);
    }

    /**
     * getProjects() is deprecated: it says so and gives the company's
     *   active or inactive projects
     */
    public function testGetProjects()
    {
        $this->withCompany(function () {
            $this->insertRow('projects', array('project_id' => 99865, 'project_company' => 99861, 'project_owner' => 1,
                'project_name' => 'Listed project', 'project_active' => 1, 'project_status' => 3));
            try {
                $active = $inactive = array();
                $notices = $this->captureNotices(function () use (&$active, &$inactive) {
                    $active = CCompany::getProjects($this->_AppUI, 99861);
                    $inactive = CCompany::getProjects($this->_AppUI, 99861, 0);
                });

                $this->assertCount(2, $notices);
                $this->assertSame(array(99865), array_map('intval', array_column($active, 'project_id')));
                $this->assertSame('Admin Person', $active[0]['contact_name']);
                $this->assertSame(array(), $inactive);
            } finally {
                $this->deleteRows('projects', 'project_id = 99865');
            }
        });
    }

    /**
     * getContacts() is deprecated: it says so and gives the company's
     *   contacts, without other people's private ones
     */
    public function testGetContacts()
    {
        $this->withCompany(function () {
            $this->insertRow('contacts', array('contact_id' => 99866, 'contact_first_name' => 'Pat', 'contact_last_name' => 'Public',
                'contact_display_name' => 'Pat Public', 'contact_owner' => 2, 'contact_private' => 0, 'contact_company' => 99861));
            $this->insertRow('contacts', array('contact_id' => 99867, 'contact_first_name' => 'Pri', 'contact_last_name' => 'Vate',
                'contact_display_name' => 'Pri Vate', 'contact_owner' => 2, 'contact_private' => 1, 'contact_company' => 99861));
            try {
                $list = array();
                $notices = $this->captureNotices(function () use (&$list) {
                    $list = CCompany::getContacts(null, 99861);
                });

                $this->assertCount(1, $notices);
                $this->assertSame(array(99866), array_map('intval', array_keys($list)));
                $this->assertSame('Pat Public', $list[99866]['contact_name']);
            } finally {
                $this->deleteRows('contacts', 'contact_id IN (99866, 99867)');
            }
        });
    }

    /**
     * getUsers() is deprecated: it says so and gives the company's users
     */
    public function testGetUsers()
    {
        $this->withCompany(function () {
            $this->insertRow('contacts', array('contact_id' => 99868, 'contact_first_name' => 'Uma', 'contact_last_name' => 'User',
                'contact_display_name' => 'Uma User', 'contact_owner' => 1, 'contact_private' => 0, 'contact_company' => 99861));
            $this->insertRow('users', array('user_id' => 99869, 'user_contact' => 99868, 'user_username' => 'w2p_unit_uma',
                'user_password' => '', 'user_type' => 0, 'user_signature' => ''));
            try {
                $list = array();
                $notices = $this->captureNotices(function () use (&$list) {
                    $list = CCompany::getUsers(null, 99861);
                });

                $this->assertCount(1, $notices);
                $this->assertSame(array(99869), array_map('intval', array_keys($list)));
                $this->assertSame('Uma User', $list[99869]['contact_name']);
            } finally {
                $this->deleteRows('users', 'user_id = 99869');
                $this->deleteRows('contacts', 'contact_id = 99868');
            }
        });
    }

    /**
     * getDepartments() is deprecated: it says so, and gives nothing while
     *   the Departments module is inactive (as it is in the test database)
     */
    public function testGetDepartments()
    {
        $this->withCompany(function () {
            $this->assertFalse((bool) $this->_AppUI->isActiveModule('departments'), 'the test database has Departments inactive');

            $list = 'not called';
            $notices = $this->captureNotices(function () use (&$list) {
                $list = CCompany::getDepartments(null, 99861);
            });

            $this->assertCount(1, $notices);
            $this->assertNull($list);
        });
    }

    /*
     * The URL loses quotes (both kinds) and angle brackets; an empty URL stays
     * null instead of going through str_replace(), which PHP 8.1 deprecates
     * for null (#602).
     */
    public function testStoreStripsQuotesAndBracketsFromTheUrl()
    {
        $this->obj->bind($this->post_data);
        $this->obj->company_primary_url = 'https://a.example/"x\'<y>';
        $this->assertTrue($this->obj->store());
        $this->assertSame('https://a.example/xy', $this->obj->company_primary_url);

        $company = new CCompany();
        $company->overrideDatabase($this->mockDB);
        $company->bind($this->post_data);
        $company->company_primary_url = null;
        $this->assertTrue($company->store());
        $this->assertNull($company->company_primary_url);
    }

    /**
     * Runs $test with company 99861 (type 3, owned by user 1) in the
     *   database.
     */
    private function withCompany(callable $test): void
    {
        $this->insertRow('companies', array('company_id' => 99861, 'company_name' => 'Company test 99861',
            'company_type' => 3, 'company_owner' => 1));
        try {
            $test();
        } finally {
            $this->deleteRows('companies', 'company_id = 99861');
        }
    }
}

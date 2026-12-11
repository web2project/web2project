<?php
/**
 * Class for testing contacts functionality
 *
 * PHP version 5
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @author     D. Keith Casey, Jr.<caseydk@users.sourceforge.net>
 * @category   CContacts
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 * @link       http://www.web2project.net
 */

class CContactsTest extends CommonSetup
{
    /**
     * The outputs filter_var($value, FILTER_SANITIZE_STRING) gave, which
     * contact methods were stored with before PHP 8.1 deprecated it.
     */
    public static function sanitizedMethodValues()
    {
        return array(
            array("o'brien", 'o&#39;brien'),
            array('say "hi"', 'say &#34;hi&#34;'),
            array('<b>bold</b> text', 'bold text'),
            array('a < b', 'a '),
            array('1 < 2 > 0', '1  0'),
            array('x<y', 'x'),
            array("a\0b", 'ab'),
            array('http://x.org/?a=1&b=2', 'http://x.org/?a=1&b=2'),
            array("<img src=x onerror='a'>z", 'z'),
            array('tel:+1 (555) 010-2000', 'tel:+1 (555) 010-2000'),
            array(null, ''),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('sanitizedMethodValues')]
    public function testSanitizeMethodValueMatchesTheOldFilter($value, $expected)
    {
        $this->assertSame($expected, CContact::sanitizeMethodValue($value));
    }


    protected function setUp(): void
    {
        parent::setUp();
        // The records come from the mock database, which the real
        // permission checks don't see.
        $GLOBALS['acl'] = new w2p_Mocks_Permissions();

        $this->obj = new CContact();
        $this->obj->overrideDatabase($this->mockDB);

        $this->post_data = array(
            'dosql'                     => 'do_contact_aed',
            'contact_id'                => 0,
            'contact_first_name'        => 'Firstname2',
            'contact_last_name'         => 'Lastname2',
            'contact_display_name'      => 'Firstname2 Lastname2',
            'contact_order_by'          => 'deprecated',
            'contact_title'             => 'Your Highness',
            'contact_birthday'          => '2002-02-02',
            'contact_company'           => 0,
            'contact_department'        => 0,
            'contact_type'              => 1,
            'contact_email'             => 'firstname2@example.org',
            'contact_phone'             => '703-555-1212',
            'contact_address1'          => '234 Fake Street',
            'contact_address2'          => 'Apartment #2',
            'contact_city'              => 'Arlington',
            'contact_state'             => 'Virginia',
            'contact_zip'               => '22204',
            'contact_country'           => 'United States',
            'contact_notes'             => 'no interesting notes',
            'contact_project'           => 0,
            'contact_icon'              => 'obj/contact',
            'contact_owner'             => 1,
            'contact_private'           => 0,
            'contact_job'               => 'King',
            'contact_lastupdate'        => '2010-02-02'
        );
    }

    public function testObjectProperties()
    {
        // worked out by the object, not columns of the contacts table
        $unset = array('contact_methods', 'user_username');

        parent::objectPropertiesTest('CContact', 24, $unset);
    }

    /**
     * Permissions that refuse everything, as for a visitor who isn't signed in.
     */
    private function denyAll()
    {
        return new class extends w2p_Mocks_Permissions {
            public function w2Pacl_nuclear($userid, $module, $item, $mod_class = array())
            {
                return array('access' => 0, 'acl_id' => false);
            }
            public function w2Pacl_check($application, $op, $user, $userid, $app, $module)
            {
                return false;
            }
            public function w2Pacl_query($application, $op, $user, $userid, $module, $item)
            {
                return array('access' => 0, 'acl_id' => false);
            }
        };
    }

    /**
     * The contact for a directory user is created whether or not public
     * sign-up is on (#437).
     */
    public function testDirectoryContactsDontNeedSignup()
    {
        $GLOBALS['acl'] = $this->denyAll();
        $GLOBALS['w2Pconfig']['activate_external_user_creation'] = 'false';

        $contact = new CContact();
        $contact->overrideDatabase($this->mockDB);
        $contact->bind($this->post_data);
        $this->assertFalse($contact->store(), 'sign-up off, no rights: refused');
        $contact->clearErrors();
        $this->assertTrue($contact->storeFromDirectory(), 'sign-up off: a directory contact is created');
        $this->assertNotEquals(0, $contact->contact_id);
    }

    public function testStoreCreate()
    {
        $this->obj->bind($this->post_data);
        $result = $this->obj->store();

        $this->assertTrue($result);
        $this->assertEquals('Firstname2',           $this->obj->contact_first_name);
        $this->assertEquals('Lastname2',            $this->obj->contact_last_name);
        $this->assertEquals('Firstname2 Lastname2', $this->obj->contact_display_name);
        $this->assertEquals(0,                      $this->obj->contact_company);
        $this->assertEquals(0,                      $this->obj->contact_department);
        $this->assertEquals('obj/contact',          $this->obj->contact_icon);
        $this->assertEquals(1,                      $this->obj->contact_owner);
        $this->assertNotEquals(0,                   $this->obj->contact_id);
    }

    public function testLoad()
    {
        $this->obj->bind($this->post_data);
        $result = $this->obj->store();
        $this->assertTrue($result);

        $item = new CContact();
        $item->overrideDatabase($this->mockDB);
        $this->post_data['contact_id'] = $this->obj->contact_id;
        $this->mockDB->stageHash($this->post_data);
        $item->load($this->obj->contact_id);

        $this->assertEquals($this->obj->contact_first_name,     $item->contact_first_name);
        $this->assertEquals($this->obj->contact_last_name,      $item->contact_last_name);
        $this->assertEquals($this->obj->contact_display_name,   $item->contact_display_name);
        $this->assertEquals($this->obj->contact_company,        $item->contact_company);
        $this->assertEquals($this->obj->contact_department,     $item->contact_department);
        $this->assertEquals($this->obj->contact_icon,           $item->contact_icon);
        $this->assertEquals($this->obj->contact_owner,          $item->contact_owner);
        $this->assertEquals($this->obj->contact_id,             $item->contact_id);
    }

    public function testStoreUpdate()
    {
        $this->obj->bind($this->post_data);
        $result = $this->obj->store();
        $this->assertTrue($result);
        $original_id = $this->obj->contact_id;

        $this->obj->contact_first_name = 'Firstname2';
        $this->obj->contact_display_name = 'Some other name';
        // The update checks the stored contact (GHSA-8xfc-h443-93qw).
        $this->mockDB->stageHash(array('contact_id' => $original_id, 'contact_private' => 0, 'contact_owner' => 1));
        $result = $this->obj->store();
        $this->assertTrue($result);
        $new_id = $this->obj->contact_id;

        $this->assertEquals($original_id,       $new_id);
        $this->assertEquals('Firstname2',       $this->obj->contact_first_name);
        $this->assertEquals('Some other name',  $this->obj->contact_display_name);
    }

    public function testDelete()
    {
        $this->obj->bind($this->post_data);
        $result = $this->obj->store();
        $this->assertTrue($result);
        $original_id = $this->obj->contact_id;
        $result = $this->obj->delete();

        $item = new CContact();
        $item->overrideDatabase($this->mockDB);
        $this->mockDB->stageHash(array('contact_first_name' => '', 'contact_display_name' => ''));
        $item->load($original_id);

        $this->assertTrue(is_a($item, 'CContact'));
        $this->assertEquals('',              $item->contact_first_name);
        $this->assertEquals('',              $item->contact_display_name);
    }

    public function testGetContactMethods()
    {
        $methods = array('phone_mobile' => '202-555-1212', 'url' => 'http://web2project.net',
                        'email_alt' => 'alternate@example.org', 'im_skype' => 'example_s',
                        'im_google' => 'example_g');

        foreach ($methods as $key => $value) {
            $this->mockDB->stageList(array('method_name' => $key, 'method_value' => $value));
        }

        $results = $this->obj->getContactMethods();
        foreach ($methods as $key => $value) {
            $this->assertContains($key,   $results['fields']);
            $this->assertContains($value, $results['values']);
        }
    }

    public function testIsUser()
    {
        $this->obj->contact_id = 1;
        $this->mockDB->stageResult(1);
        $this->assertTrue($this->obj->isUser());

        $this->obj->contact_id = 13;
        $this->mockDB->stageResult(0);
        $this->assertFalse($this->obj->isUser());

        $this->obj->contact_id = 'monkey!';
        $this->mockDB->stageResult(0);
        $this->assertFalse($this->obj->isUser());
    }

    public function testGetCompanyDetails()
    {
        $this->mockDB->stageHash(array('company_id' => 0, 'company_name' => ''));
        $results = $this->obj->getCompanyDetails();
        $this->AssertEquals(2,                      count($results));
        $this->assertNull($results['company_id']);
        $this->assertNull($results['company_name']);
        $this->mockDB->clearHash();

        $this->mockDB->stageHash(array('company_id' => 1, 'company_name' => 'UnitTestCompany'));
        $this->obj->contact_company = 1;
        $results = $this->obj->getCompanyDetails();
        $this->AssertEquals(2,                      count($results));
        $this->assertEquals(1,                      $results['company_id']);
        $this->assertEquals('UnitTestCompany',      $results['company_name']);
    }

    public function testGetDepartmentDetails()
    {
        $this->mockDB->stageHash(array('dept_id' => 0, 'dept_name' => ''));
        $results = $this->obj->getDepartmentDetails();
        $this->AssertEquals(2,                      count($results));
        $this->assertNull($results['dept_id']);
        $this->assertNull($results['dept_name']);
        $this->mockDB->clearHash();

        $this->mockDB->stageHash(array('dept_id' => 1, 'dept_name' => 'Department 1'));
        $this->obj->contact_department = 1;
        $results = $this->obj->getDepartmentDetails();
        $this->AssertEquals(2,                      count($results));
        $this->assertEquals(1,                      $results['dept_id']);
        $this->assertEquals('Department 1',         $results['dept_name']);
    }

    public function testGetAllowedRecords()
    {
        $this->markTestSkipped('This test has not been implemented yet.');
    }

    public function testSearchContacts()
    {
        $this->markTestSkipped('This method is static.');
    }

    /**
     * The SQL search() built on the mock query, run against the real database.
     */
    private function searchSql($term)
    {
        global $db;

        $this->mockDB->stageList(array());
        $this->obj->search($term);
        $sql = $this->mockDB->prepare();

        $rs = $db->Execute($sql);
        $this->assertNotFalse($rs, 'search() built invalid SQL: ' . $sql);

        return array($sql, $rs->RecordCount());
    }

    /**
     * GHSA-mj5m-6227-52vv: a quote in the search term stays inside the SQL
     *   string, so it cannot add conditions to the query.
     */
    public function testSearchQuotesTheTerm()
    {
        list($sql, $count) = $this->searchSql("zzqqxx' OR 1=1 -- ");
        $this->assertStringNotContainsString("'%zzqqxx' OR 1=1", $sql);
        $this->assertEquals(0, $count);

        list($sql, $count) = $this->searchSql('zzqqxx" OR 1=1 OR "');
        $this->assertEquals(0, $count);

        list($sql, $count) = $this->searchSql("'");
        $this->assertEquals(0, $count);
    }

    /**
     * An empty term and the list's '%' default still match every contact.
     */
    public function testSearchEmptyTermMatchesAll()
    {
        list($sql) = $this->searchSql('');
        $this->assertStringContainsString("contact_first_name LIKE '%'", $sql);

        list($sql) = $this->searchSql('%');
        $this->assertStringContainsString("contact_first_name LIKE '%'", $sql);
    }

    public function testGetFirstLetters()
    {
        $this->markTestSkipped('This method is static.');
    }

    public function testGetContactByUsername()
    {
        $this->markTestSkipped('This method is static.');
    }

    public function testGetContactByUserid()
    {
        $this->markTestSkipped('This method is static.');
    }

    public function testGetContactByEmail()
    {
        $this->markTestSkipped('This method is static.');
    }

    public function testGetContactByUpdatekey()
    {
        $this->markTestSkipped('This method is static.');
    }

    public function testGetProjects()
    {
        $this->markTestSkipped('This method is static.');
    }

    public function testClearOldUpdatekeys()
    {
        $this->markTestSkipped('This test has not been implemented yet.');
    }

    public function testLoadFull()
    {
        $this->markTestIncomplete('This test has not been implemented yet.');
    }

    public function testCanDelete()
    {
        $this->markTestIncomplete('This test has not been implemented yet.');
    }

    public function testGetCompanyID()
    {
        $this->markTestIncomplete('This test has not been implemented yet.');
    }

    public function testNotify()
    {
        $this->markTestIncomplete('This test has not been implemented yet.');
    }

    public function testHook_calendar()
    {
        $this->markTestIncomplete('This test has not been implemented yet.');
    }

    /**
     * GHSA-8xfc-h443-93qw: another user's private contact doesn't load (the
     * view page and the vCard export use load()), can't be edited or deleted,
     * and nothing of it is left in the object.
     */
    public function testOthersPrivateContactIsRefused()
    {
        $this->setPerms($this->obj, true);
        $row = array('contact_id' => 5, 'contact_first_name' => 'Pat', 'contact_notes' => 'secret',
            'contact_private' => 1, 'contact_owner' => 99);
        $this->mockDB->stageResult(12345);  // the user's own contact is another one

        $this->mockDB->stageHash($row);
        $this->assertFalse($this->obj->load(5));
        $this->assertNull($this->obj->contact_notes);

        $this->obj->bind(array('contact_id' => 5, 'contact_private' => 0));
        $this->mockDB->stageHash($row);
        $this->assertFalse($this->obj->canEdit());
        $this->mockDB->stageHash($row);
        $this->assertFalse($this->obj->canDelete());
    }

    public function testOwnAndPublicContactsLoad()
    {
        $this->setPerms($this->obj, true);
        $this->mockDB->stageResult(12345);
        $owner = (int) $this->userId();

        $this->mockDB->stageHash(array('contact_id' => 5, 'contact_notes' => 'mine', 'contact_private' => 1, 'contact_owner' => $owner));
        $this->assertTrue($this->obj->load(5));
        $this->assertEquals('mine', $this->obj->contact_notes);

        $other = new CContact();
        $other->overrideDatabase($this->mockDB);
        $this->setPerms($other, true);
        $this->mockDB->stageHash(array('contact_id' => 6, 'contact_notes' => 'public', 'contact_private' => 0, 'contact_owner' => 99));
        $this->assertTrue($other->load(6));
    }

    /**
     * A user always sees their own contact, even when it is marked private
     * and owned by someone else.
     */
    public function testOwnUserContactLoadsWhenPrivate()
    {
        $this->setPerms($this->obj, true);
        $this->mockDB->stageResult(5);
        $this->mockDB->stageHash(array('contact_id' => 5, 'contact_notes' => 'me', 'contact_private' => 1, 'contact_owner' => 99));
        $this->assertTrue($this->obj->load(5));
    }

    protected function userId()
    {
        $property = new ReflectionProperty('w2p_Core_BaseObject', '_AppUI');
        $property->setAccessible(true);

        return (int) $property->getValue($this->obj)->user_id;
    }

    /**
     * Gives the object permissions that allow everything, or everything but
     * the projects module.
     */
    protected function setPerms($object, $allowProjects)
    {
        $perms = new class extends w2p_Mocks_Permissions {
            public $allowProjects = true;
            public function checkModuleItem($module, $op, $item = null, $userid = null)
            {
                return ('projects' == $module) ? $this->allowProjects : true;
            }
        };
        $perms->allowProjects = $allowProjects;
        $property = new ReflectionProperty('w2p_Core_BaseObject', '_perms');
        $property->setAccessible(true);
        $property->setValue($object, $perms);
    }
}

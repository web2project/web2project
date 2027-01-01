<?php
/* vim: set expandtab tabstop=4 shiftwidth=4 softtabstop=4: */

/**
 * Class for testing admin/users functionality
 *
 * PHP version 5
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @author     D. Keith Casey, Jr.<caseydk@users.sourceforge.net>
 * @category   CUsers
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 * @link       http://www.web2project.net
 */

class CUsersTest extends CommonSetup
{

    protected function setUp(): void
    {
      parent::setUp();

      global $AppUI;
      $AppUI->user_id = 1;

      // Set before the object is made: it keeps the permissions it starts with.
      $GLOBALS['acl'] = new w2p_Mocks_Permissions();
      $this->obj    = new CUser();
      $this->obj->overrideDatabase($this->mockDB);

      $this->post_data = array(
          'dosql'              => 'do_user_aed',
          'user_id'            => 0,
          'user_username'      => 'myusername',
          'user_password'      => 'myPassword',
          'user_type'          => 1,
          'user_signature'     => 'My Signature',
          'password_check'     => 'myPassword',
          'contact_id'         => 0,
          'contact_first_name' => 'Myfirstname',
          'contact_last_name'  => 'Mylastname',
          'contact_company'    => 0,
          'contact_department' => 0,
          'contact_email'      => 'web2project@test.com'
      );
    }

    public function testObjectProperties()
    {
        parent::objectPropertiesTest('CUser', 7);
    }

    /**
     * loadFull() binds every column it reads (contact, company, department,
     * feed token). Those aren't users columns: CUser keeps them out of its
     * properties, so PHP 8.2 has nothing to deprecate and store() never sees
     * them, and they still read as $user->contact_email.
     */
    public function testLoadFullColumnsAreReadableButNotProperties()
    {
        $user = new CUser();
        $q = new w2p_Database_Query();
        $q->bindHashToObject(array(
            'user_id'       => 2,
            'user_username' => 'alice',
            'contact_email' => 'alice@example.com',
            'dept_name'     => 'Ops',
            'feed_token'    => null,
        ), $user, null, true, true);

        $this->assertSame('2', $user->user_id);
        $this->assertSame('alice', $user->user_username);
        $this->assertSame('alice@example.com', $user->contact_email);
        $this->assertSame('Ops', $user->dept_name);
        $this->assertTrue(isset($user->contact_email));
        $this->assertSame('', $user->feed_token);   // bind() decodes null to ''
        $this->assertFalse(isset($user->contact_phone));

        $properties = get_object_vars($user);
        $this->assertArrayNotHasKey('contact_email', $properties);
        $this->assertArrayNotHasKey('dept_name', $properties);
        $this->assertCount(7, $properties);

        // the user pages set form values the same way
        $user->_role = 3;
        $this->assertSame(3, $user->_role);
        unset($user->_role);
        $this->assertFalse(isset($user->_role));
    }

    public function testNonPublicPropertiesStayOutOfReach()
    {
        $this->expectException(Error::class);
        $this->obj->authenticator = null;
    }

    /**
     * Tests that the proper error message is returned when a link is attempted
     * to be created without a name.
     */
    public function testCreateUserNoPassword()
    {
        unset($this->post_data['user_password']);
        $this->obj->bind($this->post_data);

        /**
         * Verify we got the proper error message
         */
        $this->assertFalse($this->obj->store());
        $this->assertArrayHasKey('user_password', $this->obj->getError());

        /**
        * Verify that user_id was not set
        */
        $this->assertEquals(0, $this->obj->user_id);
    }

    /**
     * Tests that the proper error message is returned we try to create a user
     *   with the same username as another.
     */
    /**
     * The username is quoted: an apostrophe can't change the query.
     */
    public function testUserExistsQuotesUsername()
    {
        $user = new CUser();

        $this->assertTrue($user->user_exists('admin'));
        $this->assertFalse($user->user_exists("nobody' OR '1'='1"));
        $this->assertFalse($user->user_exists("O'Brien"));
    }

    /**
     * user_username is unique (migration 077); a clash that isValid() can't
     * see (here: renaming a user onto another's name) is reported as an
     * existing user, not as a database error.
     */
    public function testDuplicateUsernameIsReportedAsExistingUser()
    {
        $user = new CUser();
        $user->user_username = 'unique-index-test';
        $user->user_password = 'secret';
        $user->user_type = 0;
        $this->assertTrue($user->store());

        $user->user_username = 'admin';
        $this->assertFalse($user->store());
        $errors = $user->getError();
        $this->assertSame('A user with this username already exists', $errors['user_username'] ?? null);
        $this->assertArrayNotHasKey('store', $errors);

        $q = new w2p_Database_Query();
        $q->setDelete('users');
        $q->addWhere("user_username = 'unique-index-test'");
        $q->exec();
    }

    /**
     * exists() is deprecated: it says so and checks the username
     */
    public function testCreateUserExists()
    {
        $found = $missing = null;
        $notices = $this->captureNotices(function () use (&$found, &$missing) {
            $found = CUser::exists('admin');
            $missing = CUser::exists("w2p-no-such-user' OR '1'='1");
        });

        $this->assertTrue($found);
        $this->assertFalse($missing);
        $this->assertCount(2, $notices);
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
     * Public sign-up (store(null, true)) follows activate_external_user_creation;
     * users from a directory (storeFromDirectory()) don't (#437).
     */
    public function testDirectoryUsersDontNeedSignup()
    {
        $GLOBALS['acl'] = $this->denyAll();

        $GLOBALS['w2Pconfig']['activate_external_user_creation'] = 'false';
        $user = new CUser();
        $user->overrideDatabase($this->mockDB);
        $user->bind($this->post_data);
        $this->assertFalse($user->store(null, true), 'sign-up off: public sign-up is refused');
        $this->assertFalse($user->store(), 'no rights: a plain store is refused');
        $user->clearErrors();
        $this->assertTrue($user->storeFromDirectory(), 'sign-up off: a directory user is created');
        $this->assertNotEquals(0, $user->user_id);

        $GLOBALS['w2Pconfig']['activate_external_user_creation'] = 'true';
        $user = new CUser();
        $user->overrideDatabase($this->mockDB);
        $user->bind(array_merge($this->post_data, array('user_username' => 'signedup')));
        $this->assertTrue($user->store(null, true), 'sign-up on: public sign-up works');
    }

    /**
     * Tests the proper creation of a user & contact
     */
    public function testStoreCreate()
    {
        $this->obj->bind($this->post_data);
        $result = $this->obj->store();

        $contact = new CContact();
        $contact->overrideDatabase($this->mockDB);
        $contact->bind($this->post_data);
        $result = $contact->store();

        $this->assertTrue($result);
        $this->assertNotEquals(0,                   $contact->contact_id);

        $this->obj->user_contact = $contact->contact_id;
        $this->mockDB->stageHash(array(
            'user_id' => $this->obj->user_id,
            'user_password' => $this->obj->user_password,
        ));
        $result = $this->obj->store();

        $this->assertTrue($result);
        $this->assertNotEquals(0,                   $this->obj->user_id);
    }

    public function testExists()
    {
        $result = $this->obj->user_exists('admin');
        $this->assertFalse($result);

        $this->mockDB->stageHashList(1, $this->post_data);
        $result = $this->obj->user_exists('admin');
        $this->assertTrue($result);
    }

    public function testGetIdByContactId()
    {
        // Don't load a hashlist so the lookup fails
        $result = $this->obj->getIdByContactId(1);
        $this->assertEquals('',                     $result);

        $this->post_data['user_id'] = 1;
        $this->mockDB->stageHashList(1, $this->post_data);
        $result = $this->obj->getIdByContactId(1);
        $this->assertEquals(1,                      $result);
    }

    public function testGetIdByContactIdWhenIdsDiffer()
    {
        // The list is keyed by user_id, so a user whose id isn't its
        // contact id must still be found.
        $this->post_data['user_id'] = 7;
        $this->post_data['user_contact'] = 3;
        $this->mockDB->stageHashList(7, $this->post_data);
        $result = $this->obj->getIdByContactId(3);
        $this->assertSame('7',                      $result);
    }

    public function testValidatePassword()
    {
        // Don't load a dataset so the validation fails.
        $result = $this->obj->validatePassword(1, 'password');
        $this->assertFalse($result);

        $this->post_data['user_password'] = password_hash('password', PASSWORD_BCRYPT);
        $this->mockDB->stageHashList(1, $this->post_data);
        $result = $this->obj->validatePassword(1, 'password');
        $this->assertTrue($result);

        // The wrong password must not validate against the stored hash.
        $result = $this->obj->validatePassword(1, 'not-the-password');
        $this->assertFalse($result);
    }

    /**
     * generateUserToken() is deprecated: it says so and makes a feed token
     *   that leads back to the user
     */
    public function testGenerateUserToken()
    {
        $before = $this->feedTokens(1);
        $result = null;
        $notices = $this->captureNotices(function () use (&$result) {
            $result = CUser::generateUserToken(1);
        });

        $new = array_values(array_diff($this->feedTokens(1), $before));
        try {
            $this->assertCount(1, $notices);
            $this->assertTrue($result);
            $this->assertCount(1, $new);
            $this->assertMatchesRegularExpression('/^[0-9a-f]{40}$/', $new[0]);
            $user = new CUser();
            $this->assertSame(1, $user->getIdByToken($new[0]));
            $this->assertFalse($user->generateToken(0));
        } finally {
            foreach ($new as $token) {
                $this->deleteRows('user_feeds', "feed_token = '" . $token . "'");
            }
        }
    }

    /**
     * getFirstLetters() is deprecated: it says so and gives the usernames'
     *   first letters
     */
    public function testGetFirstLetters()
    {
        $letters = '';
        $notices = $this->captureNotices(function () use (&$letters) {
            $letters = CUser::getFirstLetters();
        });

        $this->assertCount(1, $notices);
        $this->assertStringContainsString('A', $letters);
        $this->assertSame(strtoupper($letters), $letters);
    }

    /**
     * getLogs() is deprecated: it says so and gives the user's sign-ins in
     *   the period, open ones included
     */
    public function testGetLogs()
    {
        $this->insertRow('user_access_log', array('user_id' => 1, 'user_ip' => '192.0.2.71',
            'date_time_in' => '2031-02-03 09:00:00', 'date_time_out' => null, 'date_time_last_action' => '2031-02-03 09:30:00'));
        try {
            $logs = $outside = array();
            $notices = $this->captureNotices(function () use (&$logs, &$outside) {
                $logs = CUser::getLogs(1, '2031-02-01 00:00:00', '2031-02-28 23:59:59');
                $outside = CUser::getLogs(1, '2031-03-01 00:00:00', '2031-03-31 23:59:59');
            });

            $this->assertCount(2, $notices);
            $this->assertSame(array('192.0.2.71'), array_column($logs, 'user_ip'));
            $this->assertSame('Admin', $logs[0]['contact_first_name']);
            $this->assertSame(array(), $outside);
        } finally {
            $this->deleteRows('user_access_log', "user_ip = '192.0.2.71'");
        }
    }

    /**
     * getUserDeptId() is deprecated: it says so and gives the department of
     *   the user's contact
     */
    public function testGetUserDeptId()
    {
        $this->insertUser(99891, 99892, 7);
        try {
            $dept = null;
            $notices = $this->captureNotices(function () use (&$dept) {
                $dept = CUser::getUserDeptId(99891);
            });

            $this->assertCount(1, $notices);
            $this->assertSame(7, (int) $dept);
        } finally {
            $this->deleteUser(99891, 99892);
        }
    }

    /**
     * getUserIdByToken() is deprecated: it says so and finds the user by
     *   feed token; an unknown token finds no one
     */
    public function testGetUserIdByToken()
    {
        $before = $this->feedTokens(1);
        $user = new CUser();
        $user->generateToken(1);
        $new = array_values(array_diff($this->feedTokens(1), $before));
        try {
            $found = $unknown = null;
            $notices = $this->captureNotices(function () use ($new, &$found, &$unknown) {
                $found = CUser::getUserIdByToken($new[0]);
                $unknown = CUser::getUserIdByToken('not-a-token');
            });

            $this->assertCount(2, $notices);
            $this->assertSame(1, $found);
            $this->assertSame(0, $unknown);
        } finally {
            foreach ($new as $token) {
                $this->deleteRows('user_feeds', "feed_token = '" . $token . "'");
            }
        }
    }

    /**
     * getUserList() and getList() are deprecated (removed in 6.0): they say
     *   so and give getList()'s users
     */
    public function testGetUserList()
    {
        $list = array();
        $notices = $this->captureNotices(function () use (&$list) {
            $list = CUser::getUserList();
        });

        $this->assertCount(2, $notices, 'getUserList() and the getList() it calls');
        $this->assertStringContainsString('removed in v6.0', $notices[0]);
        $this->assertStringContainsString('removed in v6.0', $notices[1]);
        // getList() matches users.user_contact to the signed-in user's id;
        // the admin's user and contact ids are both 1.
        $this->assertSame(array(1), array_map('intval', array_column($list, 'user_id')));
    }

    /**
     * isUserActive() is deprecated: it says so and asks the permissions
     */
    public function testIsUserActive()
    {
        $active = null;
        $notices = $this->captureNotices(function () use (&$active) {
            $active = CUser::isUserActive(1);
        });

        $this->assertCount(1, $notices);
        $this->assertTrue((bool) $active);
    }


    /**
     * A user who owns a project can't be deleted; one with nothing can
     */
    public function testCanDelete()
    {
        $this->insertUser(99893, 99894);
        try {
            $user = new CUser();
            $user->load(99893);
            $this->assertTrue($user->canDelete());

            $this->insertRow('projects', array('project_id' => 99895, 'project_company' => 1, 'project_owner' => 99893,
                'project_name' => 'User test project', 'project_active' => 1, 'project_status' => 3));
            try {
                $user = new CUser();
                $user->load(99893);
                $this->assertFalse($user->canDelete());
                $this->assertArrayHasKey('noDeleteRecord-Project Owner', $user->getError());
            } finally {
                $this->deleteRows('projects', 'project_id = 99895');
            }
        } finally {
            $this->deleteUser(99893, 99894);
        }
    }

    /**
     * Deleting a user removes their preferences too
     */
    public function testDelete()
    {
        $this->insertUser(99896, 99897);
        $this->insertRow('user_preferences', array('pref_user' => 99896, 'pref_name' => 'LOCALE', 'pref_value' => 'fr_FR'));
        try {
            $user = new CUser();
            $user->load(99896);
            $this->assertNotFalse($user->delete(), implode(', ', $user->getError()));

            $q = new w2p_Database_Query();
            $q->addTable('users');
            $q->addQuery('COUNT(*)');
            $q->addWhere('user_id = 99896');
            $this->assertSame(0, (int) $q->loadResult());

            $q = new w2p_Database_Query();
            $q->addTable('user_preferences');
            $q->addQuery('COUNT(*)');
            $q->addWhere('pref_user = 99896');
            $this->assertSame(0, (int) $q->loadResult());
        } finally {
            $this->deleteRows('user_preferences', 'pref_user = 99896');
            $this->deleteUser(99896, 99897);
        }
    }

    /**
     * Every user, as w2PgetUsers() lists them
     */
    public function testGetAllowedRecords()
    {
        $user = new CUser();

        $this->assertSame(w2PgetUsers(), $user->getAllowedRecords(1));
        $this->assertArrayHasKey(1, $user->getAllowedRecords(1));
    }

    /**
     * The contact's display name, or the username without a contact
     */
    public function testGetFullUserName()
    {
        $user = new CUser();
        $user->user_contact = 1;
        $user->user_username = 'admin';
        $this->assertSame('Admin Person', $user->getFullUserName());

        $user->user_contact = 999999;
        $this->assertSame('admin', $user->getFullUserName());
    }

    /**
     * loadFull() loads the user with their contact's fields
     */
    public function testLoadFull()
    {
        $user = new CUser();
        $user->loadFull(1);

        $this->assertSame('admin', $user->user_username);
        $this->assertSame('Admin Person', $user->contact_display_name);
        $this->assertSame('Admin', $user->contact_first_name);
    }

    /**
     * A user and their contact, in department $dept.
     */
    private function insertUser(int $userId, int $contactId, int $dept = 0): void
    {
        $this->insertRow('contacts', array('contact_id' => $contactId, 'contact_first_name' => 'Unit',
            'contact_last_name' => 'User ' . $userId, 'contact_display_name' => 'Unit User ' . $userId,
            'contact_owner' => 1, 'contact_private' => 0, 'contact_company' => 0, 'contact_department' => $dept));
        $this->insertRow('users', array('user_id' => $userId, 'user_contact' => $contactId,
            'user_username' => 'w2p_unit_' . $userId, 'user_password' => '', 'user_type' => 0, 'user_signature' => ''));
    }

    private function deleteUser(int $userId, int $contactId): void
    {
        $this->deleteRows('users', 'user_id = ' . $userId);
        $this->deleteRows('contacts', 'contact_id = ' . $contactId);
    }

    /**
     * The user's feed tokens.
     *
     * @return list<string>
     */
    private function feedTokens(int $userId): array
    {
        $q = new w2p_Database_Query();
        $q->addTable('user_feeds');
        $q->addQuery('feed_token');
        $q->addWhere('feed_user = ' . $userId);

        return array_map('strval', $q->loadColumn());
    }
}

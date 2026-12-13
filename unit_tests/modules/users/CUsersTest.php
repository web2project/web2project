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

    public function testCreateUserExists()
    {
        $this->markTestIncomplete("Unfortunately, we can't test this one because
            the CUser::exists() method is static and we don't have a way
            to override its database call.");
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

    /*
     * These tests are all marked as Skipped because we don't have a way of
     *   testing the static methods without hitting the database.
     */
    public function testGenerateUserToken() {       $this->markTestSkipped(); }
    public function testGetFirstLetters() {         $this->markTestSkipped(); }
    public function testGetLogs() {                 $this->markTestSkipped(); }
    public function testGetUserDeptId() {           $this->markTestSkipped(); }
    public function testGetUserIdByToken() {        $this->markTestSkipped(); }
    public function testGetUserList() {             $this->markTestSkipped(); }
    public function testIsUserActive() {            $this->markTestSkipped(); }

    /**
     * These tests are incomplete.
     */
    public function testCanDelete() {               $this->markTestIncomplete(); }
    public function testDelete() {                  $this->markTestIncomplete(); }
    public function testGetAllowedRecords() {       $this->markTestIncomplete(); }
    public function testGetFullUserName() {         $this->markTestIncomplete(); }
    public function testLoadFull() {                $this->markTestIncomplete(); }
}

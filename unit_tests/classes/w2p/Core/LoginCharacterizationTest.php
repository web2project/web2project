<?php
/**
 * Current SQL login, fileviewer login, and LDAP first-login behaviour,
 * recorded before the 5.2 login split.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

class w2p_Core_LoginCharacterizationTest extends CommonSetup
{
    private $createdUserId = 0;
    private $createdContactId = 0;

    protected function tearDown(): void
    {
        $this->removeCreatedUser();
        $_POST['login'] = 'login';
        $_REQUEST['login'] = 'sql';
        parent::tearDown();
    }

    public function testSqlLoginSucceedsForAdmin()
    {
        $_POST['login'] = 'login';
        $app = new w2p_Core_CAppUI();

        $this->assertTrue($app->login('admin', 'passwd'));
        $this->assertGreaterThan(0, (int) $app->user_id);
        $this->assertSame('admin', $this->adminUsername((int) $app->user_id));
    }

    public function testSqlLoginFailsForAWrongPassword()
    {
        $_POST['login'] = 'login';
        $app = new w2p_Core_CAppUI();

        $this->assertFalse($app->login('admin', 'not-the-password'));
    }

    public function testSqlLoginFailsForAnUnknownUser()
    {
        $_POST['login'] = 'login';
        $app = new w2p_Core_CAppUI();

        $this->assertFalse($app->login('no-such-user-for-login-test', 'passwd'));
    }

    public function testSqlLoginStripsCharactersOutsideTheUsernameAllowList()
    {
        $_POST['login'] = 'login';
        $app = new w2p_Core_CAppUI();

        $this->assertTrue($app->login('ad min!', 'passwd'));
        $this->assertSame('admin', $this->adminUsername((int) $app->user_id));
    }

    public function testSqlAuthenticatorAcceptsAdminAndRejectsAWrongPassword()
    {
        $auth = new w2p_Authenticators_SQL();

        $this->assertTrue($auth->authenticate('admin', 'passwd'));
        $this->assertGreaterThan(0, $auth->userId('admin'));
        $this->assertFalse($auth->authenticate('admin', 'not-the-password'));
    }

    public function testDisabledUserCannotLogIn()
    {
        $this->createLoginUser('logindis');
        $user = new CUser();
        $this->assertTrue($user->disable($this->createdUserId));

        $_POST['login'] = 'login';
        $app = new w2p_Core_CAppUI();
        $this->assertFalse($app->login($this->createdUsername(), 'secret-login'));
    }

    public function testFileviewerUsesTheSameLoginPath()
    {
        $source = file_get_contents(W2P_BASE_DIR . '/fileviewer.php');

        $this->assertNotFalse($source);
        $this->assertStringContainsString('$AppUI->login($username, $password)', $source);
    }

    public function testLdapFirstLoginCreatesALocalUserWhenSignUpIsOff()
    {
        global $w2Pconfig;

        $previous = $w2Pconfig['activate_external_user_creation'] ?? null;
        $w2Pconfig['activate_external_user_creation'] = 0;
        $username = 'ldaplogin' . substr(md5(uniqid('', true)), 0, 8);
        $ldap = new w2p_Authenticators_LDAP();

        try {
            $this->assertTrue($ldap->createsqluser($username, 'secret-' . $username));
            $this->createdUserId = (int) $ldap->userId($username);
            $this->assertGreaterThan(0, $this->createdUserId);
            $this->createdContactId = $this->contactIdFor($this->createdUserId);
        } finally {
            if (null === $previous) {
                unset($w2Pconfig['activate_external_user_creation']);
            } else {
                $w2Pconfig['activate_external_user_creation'] = $previous;
            }
        }
    }

    private function createLoginUser($prefix)
    {
        $username = $prefix . substr(md5(uniqid('', true)), 0, 8);
        $contact = new CContact();
        $contact->contact_first_name = $username;
        $this->assertTrue($contact->storeFromDirectory());
        $this->createdContactId = (int) $contact->contact_id;

        $user = new CUser();
        $user->user_username = $username;
        $user->user_password = 'secret-login';
        $user->user_type = 0;
        $user->user_contact = $this->createdContactId;
        $this->assertTrue($user->storeFromDirectory());
        $this->createdUserId = (int) $user->user_id;

        $acl = new w2p_Extensions_Permissions();
        $this->assertTrue($acl->insertUserRole($acl->get_group_id('normal'), $this->createdUserId));
    }

    private function createdUsername()
    {
        $query = new w2p_Database_Query();
        $query->addTable('users');
        $query->addQuery('user_username');
        $query->addWhere('user_id = ' . (int) $this->createdUserId);

        return (string) $query->loadResult();
    }

    private function adminUsername($userId)
    {
        $query = new w2p_Database_Query();
        $query->addTable('users');
        $query->addQuery('user_username');
        $query->addWhere('user_id = ' . (int) $userId);

        return (string) $query->loadResult();
    }

    private function contactIdFor($userId)
    {
        $query = new w2p_Database_Query();
        $query->addTable('users');
        $query->addQuery('user_contact');
        $query->addWhere('user_id = ' . (int) $userId);

        return (int) $query->loadResult();
    }

    private function removeCreatedUser()
    {
        if ($this->createdUserId < 1) {
            return;
        }
        $acl = new w2p_Extensions_Permissions();
        foreach ($acl->getUserRoles($this->createdUserId) as $role) {
            $acl->deleteUserRole($role['id'], $this->createdUserId);
        }
        $acl->deleteLogin($this->createdUserId);

        $query = new w2p_Database_Query();
        $query->setDelete('users');
        $query->addWhere('user_id = ' . (int) $this->createdUserId);
        $query->exec();
        $query->clear();
        if ($this->createdContactId > 0) {
            foreach (array('contacts_methods', 'contacts') as $table) {
                $query->setDelete($table);
                $query->addWhere('contact_id = ' . (int) $this->createdContactId);
                $query->exec();
                $query->clear();
            }
        }
        $this->createdUserId = 0;
        $this->createdContactId = 0;
    }
}

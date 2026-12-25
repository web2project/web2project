<?php
/**
 * Disable and enable keep a user's roles and cut off sign-in while disabled.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

class UserDisableEnableTest extends CommonSetup
{
    private $userId = 0;
    private $contactId = 0;
    private $username = '';

    protected function setUp(): void
    {
        parent::setUp();

        if (!(new CUser())->isAuthenticationStateSchemaAvailable()) {
            $this->markTestSkipped('Disable and enable require migration 081.');
        }

        $this->username = 'disen' . substr(md5(uniqid('', true)), 0, 8);
        $contact = new CContact();
        $contact->contact_first_name = $this->username;
        $this->assertTrue($contact->storeFromDirectory());
        $this->contactId = (int) $contact->contact_id;

        $user = new CUser();
        $user->user_username = $this->username;
        $user->user_password = 'secret-disen';
        $user->user_type = 0;
        $user->user_contact = $this->contactId;
        $this->assertTrue($user->storeFromDirectory());
        $this->userId = (int) $user->user_id;

        $acl = new w2p_Extensions_Permissions();
        $this->assertTrue($acl->insertUserRole($acl->get_group_id('normal'), $this->userId));
    }

    protected function tearDown(): void
    {
        if ($this->userId > 0) {
            $acl = new w2p_Extensions_Permissions();
            foreach ($acl->getUserRoles($this->userId) as $role) {
                $acl->deleteUserRole($role['id'], $this->userId);
            }
            $acl->deleteLogin($this->userId);

            $query = new w2p_Database_Query();
            $query->setDelete('users');
            $query->addWhere('user_id = ' . (int) $this->userId);
            $query->exec();
            $query->clear();
        }
        if ($this->contactId > 0) {
            $query = new w2p_Database_Query();
            foreach (array('contacts_methods', 'contacts') as $table) {
                $query->setDelete($table);
                $query->addWhere('contact_id = ' . (int) $this->contactId);
                $query->exec();
                $query->clear();
            }
        }
        parent::tearDown();
    }

    public function testDisableKeepsRolesAndBlocksLogin()
    {
        $user = new CUser();
        $acl = new w2p_Extensions_Permissions();
        $rolesBefore = $acl->getUserRoles($this->userId);
        $epochBefore = $this->authEpoch();

        $this->assertTrue($user->disable($this->userId));
        $this->assertSame('disabled', $user->getStatus($this->userId));
        $this->assertFalse($user->isLoginEnabled($this->userId));
        $this->assertSame($rolesBefore, $acl->getUserRoles($this->userId));
        $this->assertSame($epochBefore + 1, $this->authEpoch());

        $auth = new w2p_Authenticators_SQL();
        $this->assertFalse($auth->authenticate($this->username, 'secret-disen'));
    }

    public function testEnableRestoresLoginAndKeepsRoles()
    {
        $user = new CUser();
        $acl = new w2p_Extensions_Permissions();
        $this->assertTrue($user->disable($this->userId));
        $rolesWhileDisabled = $acl->getUserRoles($this->userId);

        $this->assertTrue($user->enable($this->userId));
        $this->assertSame('active', $user->getStatus($this->userId));
        $this->assertTrue($user->isLoginEnabled($this->userId));
        $this->assertSame($rolesWhileDisabled, $acl->getUserRoles($this->userId));

        $auth = new w2p_Authenticators_SQL();
        $this->assertTrue($auth->authenticate($this->username, 'secret-disen'));
    }

    private function authEpoch()
    {
        $query = new w2p_Database_Query();
        $query->addTable('users');
        $query->addQuery('user_auth_epoch');
        $query->addWhere('user_id = ' . (int) $this->userId);

        return (int) $query->loadResult();
    }
}

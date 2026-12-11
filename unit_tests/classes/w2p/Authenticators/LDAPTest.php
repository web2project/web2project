<?php
/**
 * Tests for w2p_Authenticators_LDAP that don't need a directory server.
 *
 * @package    web2project
 * @subpackage unit_tests
 */
class w2p_Authenticators_LDAPTest extends CommonSetup
{
    /**
     * Two logins for the same new directory user at once: the second finds
     *   the user already created and must use it. CUser reports that under
     *   user_username whether canCreate(), isValid() or the unique index
     *   catches it; the authenticator looked for user_exists, which
     *   canCreate() never set.
     */
    public function testCreatingAUserThatAlreadyExistsUsesTheExistingOne()
    {
        $q = new w2p_Database_Query();
        $q->addTable('users');
        $q->addQuery('user_id');
        $q->addWhere("user_username = 'admin'");
        $adminId = (int) $q->loadResult();
        $this->assertGreaterThan(0, $adminId);

        $q->clear();
        $q->addTable('contacts');
        $q->addQuery('COUNT(*)');
        $contactsBefore = (int) $q->loadResult();

        $ldap = new w2p_Authenticators_LDAP();
        $this->assertTrue($ldap->createsqluser('admin', 'secret'));
        $this->assertSame($adminId, (int) $ldap->user_id);

        $q->clear();
        $q->addTable('contacts');
        $q->addQuery('COUNT(*)');
        $this->assertSame($contactsBefore, (int) $q->loadResult(), 'the contact made for it is removed');
    }
}

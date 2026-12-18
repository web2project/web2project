<?php
/**
 * Tests for w2p_Authenticators_LDAP that don't need a directory server.
 *
 * @package    web2project
 * @subpackage unit_tests
 */
class w2p_TestableLDAP extends w2p_Authenticators_LDAP
{
    public function readSearchPassword()
    {
        return $this->loadLdapSearchPassword();
    }

    public function syncSqlPassword($username, $password)
    {
        $this->updateSqlPassword($username, $password);
    }

    public function uriFor($host, $port)
    {
        $this->ldap_host = $host;
        $this->ldap_port = $port;

        return $this->connectionUri();
    }
}

class w2p_Authenticators_LDAPTest extends CommonSetup
{
    /**
     * ldap_connect() gets one URI (its host-and-port form is deprecated
     *   since PHP 8.3); LDAP Host and LDAP Port are combined into it.
     */
    public function testConnectionUri()
    {
        $ldap = new w2p_TestableLDAP();
        $this->assertSame('ldap://ldap.example.com:389', $ldap->uriFor('ldap.example.com', '389'));
        $this->assertSame('ldap://ldap.example.com:3389', $ldap->uriFor(' ldap.example.com ', 3389));
        $this->assertSame('ldap://ldap.example.com', $ldap->uriFor('ldap.example.com', ''));
        $this->assertSame('ldap://10.0.0.5:389', $ldap->uriFor('10.0.0.5', '389'));
        $this->assertSame('ldap://[2001:db8::5]:389', $ldap->uriFor('2001:db8::5', '389'));
        $this->assertSame('ldap://[2001:db8::5]:389', $ldap->uriFor('[2001:db8::5]', '389'));
        $this->assertSame('ldaps://ldap.example.com:636', $ldap->uriFor('ldaps://ldap.example.com:636', '389'), 'a URI is used as given');
        $this->assertSame('ldapi:///var/run/slapd/ldapi', $ldap->uriFor('ldapi:///var/run/slapd/ldapi', '389'));
        $this->assertSame('ldap://a.example.com:389 ldap://b.example.com:389', $ldap->uriFor('a.example.com b.example.com', '389'));
        $this->assertSame('ldap://a.example.com:389 ldaps://b.example.com', $ldap->uriFor('a.example.com ldaps://b.example.com', '389'));
    }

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

    public function testLegacySearchPasswordMovesToEncryptedStorage()
    {
        global $w2Pconfig;

        if (!(new CUser())->isAuthenticationStateSchemaAvailable()) {
            $this->markTestSkipped('Encrypted LDAP password storage requires migration 081.');
        }

        $q = new w2p_Database_Query();
        $q->addTable('config');
        $q->addQuery('config_value');
        $q->addWhere("config_name = 'ldap_search_pass'");
        $originalConfigValue = (string) $q->loadResult();
        $originalEnvironmentKey = getenv('W2P_APP_KEY');
        $testPassword = 'legacy-ldap-secret-for-test';
        putenv('W2P_APP_KEY=' . base64_encode(random_bytes(SODIUM_CRYPTO_SECRETBOX_KEYBYTES)));

        try {
            $w2Pconfig['ldap_search_pass'] = $testPassword;
            $q->clear();
            $q->addTable('config');
            $q->addUpdate('config_value', $testPassword);
            $q->addWhere("config_name = 'ldap_search_pass'");
            $this->assertNotFalse($q->exec());
            $q->clear();

            $ldap = new w2p_TestableLDAP();
            $this->assertSame($testPassword, $ldap->readSearchPassword());

            $q->addTable('config');
            $q->addQuery('config_value');
            $q->addWhere("config_name = 'ldap_search_pass'");
            $this->assertSame('secret:auth.ldap.search_password', $q->loadResult());
            $this->assertSame('secret:auth.ldap.search_password', $w2Pconfig['ldap_search_pass']);

            require_once W2P_BASE_DIR . '/src/Security/SecretScope.php';
            require_once W2P_BASE_DIR . '/src/Security/SecretProvider.php';
            require_once W2P_BASE_DIR . '/src/Security/DatabaseSecretProvider.php';
            require_once W2P_BASE_DIR . '/src/Security/SecretStore.php';
            $store = new \Web2project\Security\SecretStore();
            $this->assertSame(
                $testPassword,
                $store->get(\Web2project\Security\SecretScope::application(), 'auth.ldap.search_password')
            );
        } finally {
            $q->clear();
            $q->addTable('config');
            $q->addUpdate('config_value', $originalConfigValue);
            $q->addWhere("config_name = 'ldap_search_pass'");
            $q->exec();
            $q->clear();
            $q->setDelete('app_secrets');
            $q->addWhere("secret_scope = 'application'");
            $q->addWhere("secret_name = 'auth.ldap.search_password'");
            $q->exec();
            $q->clear();
            $w2Pconfig['ldap_search_pass'] = $originalConfigValue;
            if (false === $originalEnvironmentKey) {
                putenv('W2P_APP_KEY');
            } else {
                putenv('W2P_APP_KEY=' . $originalEnvironmentKey);
            }
        }
    }

    public function testLegacySearchPasswordRemainsUsableBeforeMigration()
    {
        global $w2Pconfig;

        if ((new CUser())->isAuthenticationStateSchemaAvailable()) {
            $this->markTestSkipped('This compatibility path is for databases before migration 081.');
        }

        $q = new w2p_Database_Query();
        $q->addTable('config');
        $q->addQuery('config_value');
        $q->addWhere("config_name = 'ldap_search_pass'");
        $originalConfigValue = (string) $q->loadResult();
        $testPassword = 'legacy-ldap-secret-for-test';

        try {
            $q->addTable('config');
            $q->addUpdate('config_value', $testPassword);
            $q->addWhere("config_name = 'ldap_search_pass'");
            $this->assertNotFalse($q->exec());
            $q->clear();

            $w2Pconfig['ldap_search_pass'] = $testPassword;
            $ldap = new w2p_TestableLDAP();
            $this->assertSame($testPassword, $ldap->readSearchPassword());

            $q->addTable('config');
            $q->addQuery('config_value');
            $q->addWhere("config_name = 'ldap_search_pass'");
            $this->assertSame($testPassword, $q->loadResult());
        } finally {
            $q->clear();
            $q->addTable('config');
            $q->addUpdate('config_value', $originalConfigValue);
            $q->addWhere("config_name = 'ldap_search_pass'");
            $q->exec();
            $q->clear();
            $w2Pconfig['ldap_search_pass'] = $originalConfigValue;
        }
    }

    public function testLdapPasswordSyncWorksBeforeMigration()
    {
        if ((new CUser())->isAuthenticationStateSchemaAvailable()) {
            $this->markTestSkipped('This compatibility path is for databases before migration 081.');
        }

        $q = new w2p_Database_Query();
        $q->addTable('users');
        $q->addQuery('user_password');
        $q->addWhere("user_username = 'admin'");
        $originalPassword = (string) $q->loadResult();
        $testPassword = 'preupgrade-ldap-password';

        try {
            (new w2p_TestableLDAP())->syncSqlPassword('admin', $testPassword);

            $q->addTable('users');
            $q->addQuery('user_password');
            $q->addWhere("user_username = 'admin'");
            $this->assertTrue(password_verify($testPassword, (string) $q->loadResult()));
        } finally {
            $q->clear();
            $q->addTable('users');
            $q->addUpdate('user_password', $originalPassword);
            $q->addWhere("user_username = 'admin'");
            $q->exec();
            $q->clear();
        }
    }
}

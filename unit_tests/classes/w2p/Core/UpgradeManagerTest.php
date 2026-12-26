<?php
/**
 * Class for testing UpgradeManager functionality
 *
 * PHP version 5
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @author     D. Keith Casey, Jr.<caseydk@users.sourceforge.net>
 * @category   w2p_System_UpgradeManager
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 * @link       http://www.web2project.net
 */

class w2p_Core_UpgradeManagerTest extends CommonSetup
{
    public function setUp(): void
    {
        parent::setUp();

        $this->obj = new w2p_System_UpgradeManager();
    }

    public function testManagerSetup()
    {
        $this->obj->getActionRequired();

        $this->assertEquals(W2P_BASE_DIR.'/includes', $this->obj->getConfigDir());
        $this->assertEquals(W2P_BASE_DIR.'/includes/config.php', $this->obj->getConfigFile());
        $this->assertEquals(W2P_BASE_DIR.'/files', $this->obj->getUploadDir());
        $this->assertEquals(W2P_BASE_DIR.'/locales/en', $this->obj->getLanguageDir());
        $this->assertEquals(W2P_BASE_DIR.'/files/temp', $this->obj->getTempDir());
    }

    public function testDatabaseConfiguration()
    {
        global $w2Pconfig;

        $this->obj->getActionRequired();

        $this->assertTrue($this->obj->testDatabaseCredentials($w2Pconfig));
        $this->assertEquals($w2Pconfig, $this->obj->getConfigOptions());
    }

    public function testCreateConfigString()
    {
        global $w2Pconfig;

        $configString = $this->obj->createConfigString($w2Pconfig);
        $this->assertMatchesRegularExpression('/dbtype/', $configString);
        $this->assertMatchesRegularExpression('/'.$w2Pconfig['dbtype'].'/', $configString);
        $this->assertMatchesRegularExpression('/dbhost/', $configString);
        $this->assertMatchesRegularExpression('/'.$w2Pconfig['dbhost'].'/', $configString);
        $this->assertMatchesRegularExpression('/dbname/', $configString);
        $this->assertMatchesRegularExpression('/'.$w2Pconfig['dbname'].'/', $configString);
        $this->assertMatchesRegularExpression('/dbuser/', $configString);
        $this->assertMatchesRegularExpression('/'.$w2Pconfig['dbuser'].'/', $configString);
        $this->assertMatchesRegularExpression('/dbpass/', $configString);
        $this->assertMatchesRegularExpression('/'.$w2Pconfig['dbpass'].'/', $configString);
        $this->assertMatchesRegularExpression("/W2P_APP_KEY'\\] = '[A-Za-z0-9+\\/]+=*';/", $configString);
    }

    public function testGetMaxFileUpload()
    {
        $upload_max_filesize = str_replace('M', '', ini_get('upload_max_filesize'));
        $post_max_size = str_replace('M', '', ini_get('post_max_size'));
        $maxUpload = min($upload_max_filesize, $post_max_size).'M';
        $this->assertEquals($maxUpload, $this->obj->getMaxFileUpload());
    }

    /*
     * Realistically, the install/upgrade paths are almost identical and
     * even a system identified for "upgrade" will start with the first database
     * update required even if it's the first (install) script.
     */
    public function testInstallSystem()
    {
        global $w2Pconfig;

        switch ($this->obj->getActionRequired()) {
            case 'install':
                $this->assertTrue($this->obj->testDatabaseCredentials($w2Pconfig));

                $errors = $this->obj->upgradeSystem();
                // On failure, say which migration and statement failed.
                $this->assertEquals(0, count($errors), implode("\n", $errors) . "\n" . $this->obj->getFailureReport());

                $updates = $this->obj->getUpdatesApplied();
                $this->assertGreaterThanOrEqual(5, count($updates));
                break;

            case 'upgrade':
                $this->assertTrue($this->obj->testDatabaseCredentials($w2Pconfig));

                $errors = $this->obj->upgradeSystem();
                // On failure, say which migration and statement failed.
                $this->assertEquals(0, count($errors), implode("\n", $errors) . "\n" . $this->obj->getFailureReport());

                $updates = $this->obj->getUpdatesApplied();
                $this->assertGreaterThanOrEqual(0, count($updates));
                break;

            default:
                $this->fail('w2p_System_UpgradeManager action was not matched.');
        }
    }

    /**
     * With a web2project config.php in place, the installer upgrades
     */
    public function testGetActionRequired()
    {
        $this->assertSame('upgrade', $this->obj->getActionRequired());
        $this->assertSame('upgrade', $this->obj->getActionRequired(), 'worked out once');
    }

    /**
     * The folders and files the installer uses, once it has looked at
     *   the configuration
     */
    public function testGetConfigDir()
    {
        $this->assertSame('', $this->obj->getConfigDir(), 'unknown until getActionRequired()');

        $this->obj->getActionRequired();
        $this->assertSame(W2P_BASE_DIR . '/includes', $this->obj->getConfigDir());
        $this->assertSame(W2P_BASE_DIR . '/includes/config.php', $this->obj->getConfigFile());
        $this->assertSame(W2P_BASE_DIR . '/files', $this->obj->getUploadDir());
        $this->assertSame(W2P_BASE_DIR . '/locales/en', $this->obj->getLanguageDir());
        $this->assertSame(W2P_BASE_DIR . '/files/temp', $this->obj->getTempDir());
    }

    /**
     * The database settings: config.php's for an upgrade, or the ones the
     *   credentials were tested with
     */
    public function testGetConfigOptions()
    {
        global $w2Pconfig;

        $this->obj->getActionRequired();
        $this->assertSame($w2Pconfig, $this->obj->getConfigOptions());

        $other = array_merge($w2Pconfig, array('dbname' => 'another_db'));
        $this->obj->testDatabaseCredentials($other);
        $this->assertSame('another_db', $this->obj->getConfigOptions()['dbname']);
    }

    /**
     * On an up-to-date database, upgradeSystem() applies nothing and
     *   reports no errors
     */
    public function testUpgradeSystem()
    {
        $this->obj->getActionRequired();

        $errors = $this->obj->upgradeSystem();

        $this->assertSame(array(), $errors, $this->obj->getFailureReport());
        $this->assertSame(array(), $this->obj->getUpdatesApplied());
        $this->assertFalse($this->obj->upgradeRequired());
    }

    /**
     * Nothing is applied before an upgrade runs
     */
    public function testGetUpdatesApplied()
    {
        $this->assertSame(array(), $this->obj->getUpdatesApplied());
    }

    /**
     * convertDotProject() needs a dotProject database
     */
    public function testConvertDotProject()
    {
        $this->markTestSkipped('convertDotProject() converts a dotProject database in place; the suite has none, and the RC test pass checks conversions.');
    }

    /**
     * The test database's settings connect; a wrong password doesn't
     */
    public function testTestDatabaseCredentials()
    {
        global $w2Pconfig;

        $this->assertTrue($this->obj->testDatabaseCredentials($w2Pconfig));

        $wrong = array_merge($w2Pconfig, array('dbpass' => 'not-the-password-' . bin2hex(random_bytes(4))));
        $this->assertFalse(@$this->obj->testDatabaseCredentials($wrong));
    }

    /**
     * The test database has every migration
     */
    public function testUpgradeRequired()
    {
        $this->obj->getActionRequired();

        $this->assertFalse($this->obj->upgradeRequired());
    }

    public function testGetExtensionChecks()
    {
        $checks = $this->obj->getExtensionChecks();

        foreach (array('ctype', 'filter', 'gd', 'json', 'session', 'sodium') as $required) {
            $this->assertTrue($checks[$required]['required'], $required);
        }
        foreach (array('mbstring', 'iconv', 'zlib', 'curl', 'ldap') as $optional) {
            $this->assertFalse($checks[$optional]['required'], $optional);
        }
        foreach ($checks as $name => $check) {
            $this->assertSame(extension_loaded($name), $check['loaded'], $name);
            $this->assertNotEmpty($check['purpose'], $name);
        }
    }
}

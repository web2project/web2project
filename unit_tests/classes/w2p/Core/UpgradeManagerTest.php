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
     * @todo Implement testGetActionRequired().
     */
    public function testGetActionRequired()
    {
        // Remove the following lines when you implement this test.
        $this->markTestIncomplete(
                'This test has not been implemented yet.'
        );
    }

    /**
     * @todo Implement testGetConfigDir().
     */
    public function testGetConfigDir()
    {
        // Remove the following lines when you implement this test.
        $this->markTestIncomplete(
                'This test has not been implemented yet.'
        );
    }

    /**
     * @todo Implement testGetConfigFile().
     */
    public function testGetConfigFile()
    {
        // Remove the following lines when you implement this test.
        $this->markTestIncomplete(
                'This test has not been implemented yet.'
        );
    }

    /**
     * @todo Implement testGetUploadDir().
     */
    public function testGetUploadDir()
    {
        // Remove the following lines when you implement this test.
        $this->markTestIncomplete(
                'This test has not been implemented yet.'
        );
    }

    /**
     * @todo Implement testGetLanguageDir().
     */
    public function testGetLanguageDir()
    {
        // Remove the following lines when you implement this test.
        $this->markTestIncomplete(
                'This test has not been implemented yet.'
        );
    }

    /**
     * @todo Implement testGetTempDir().
     */
    public function testGetTempDir()
    {
        // Remove the following lines when you implement this test.
        $this->markTestIncomplete(
                'This test has not been implemented yet.'
        );
    }

    /**
     * @todo Implement testGetConfigOptions().
     */
    public function testGetConfigOptions()
    {
        // Remove the following lines when you implement this test.
        $this->markTestIncomplete(
                'This test has not been implemented yet.'
        );
    }

    /**
     * @todo Implement testUpgradeSystem().
     */
    public function testUpgradeSystem()
    {
        // Remove the following lines when you implement this test.
        $this->markTestIncomplete(
                'This test has not been implemented yet.'
        );
    }

    /**
     * @todo Implement testGetUpdatesApplied().
     */
    public function testGetUpdatesApplied()
    {
        // Remove the following lines when you implement this test.
        $this->markTestIncomplete(
                'This test has not been implemented yet.'
        );
    }

    /**
     * @todo Implement testConvertDotProject().
     */
    public function testConvertDotProject()
    {
        // Remove the following lines when you implement this test.
        $this->markTestIncomplete(
                'Not a clue how to test this one...'
        );
    }

    /**
     * @todo Implement testTestDatabaseCredentials().
     */
    public function testTestDatabaseCredentials()
    {
        // Remove the following lines when you implement this test.
        $this->markTestIncomplete(
                'This test has not been implemented yet.'
        );
    }

    /**
     * @todo Implement testUpgradeRequired().
     */
    public function testUpgradeRequired()
    {
        // Remove the following lines when you implement this test.
        $this->markTestIncomplete(
                'This test has not been implemented yet.'
        );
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

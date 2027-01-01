<?php
/**
 * Class for testing FileSystem Loader functionality
 *
 * PHP version 5
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @author     D. Keith Casey, Jr.<caseydk@users.sourceforge.net>
 * @category   w2p_FileSystem_Loader
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 * @link       http://www.web2project.net
 */

class w2p_FileSystem_LoaderTest extends CommonSetup
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->obj = new w2p_FileSystem_Loader();
    }

    public function testReadDirsInvalidPath()
    {
        $dirs = $this->obj->readDirs('blah');

        $this->assertEquals(0,                count($dirs));
    }

    public function testReadDirs() {
        $dirs = $this->obj->readDirs('.');

        $this->assertTrue(array_key_exists('modules', $dirs));
        $this->assertTrue(array_key_exists('includes', $dirs));
        $this->assertGreaterThan(10, count($dirs));
    }

    public function testReadFiles() {
        $files1 = $this->obj->readFiles('..');

        $this->assertTrue(array_key_exists('COPYING', $files1));
        $this->assertTrue(array_key_exists('index.php', $files1));

        $files2 = $this->obj->readFiles('.', 'php');
        $this->assertFalse(array_key_exists('COPYING', $files2));
        $this->assertTrue(array_key_exists('index.php', $files2));

    }

    /**
     * A plain name comes back; one with a dot, slash, backslash or
     *   semicolon, or an array, sends the user to the access-denied page
     */
    public function testCheckFileName()
    {
        global $AppUI;
        $saved = $AppUI;
        $AppUI = new w2p_FileSystem_LoaderTest_AppUI();

        try {
            $this->assertSame('vw_idx_active', $this->obj->checkFileName('vw_idx_active'));
            $this->assertSame('', $this->obj->checkFileName(''));

            foreach (array('../index', 'a/b', 'a\\b', 'a;b', 'view.php', array('x')) as $bad) {
                try {
                    $this->obj->checkFileName($bad);
                    $this->fail('accepted ' . var_export($bad, true));
                } catch (w2p_FileSystem_LoaderTest_Redirect $redirect) {
                    $this->assertSame(ACCESS_DENIED, $redirect->getMessage());
                }
            }
        } finally {
            $AppUI = $saved;
        }
    }

    public function testMakeFileNameSafe() {
        $this->assertEquals('index.php', $this->obj->makeFileNameSafe('index.php'));
        $this->assertEquals('.', $this->obj->makeFileNameSafe('.'));
        $this->assertEquals('index.php', $this->obj->makeFileNameSafe('../index.php'));
        $this->assertEquals('index.php', $this->obj->makeFileNameSafe('..\index.php'));
    }
}

/**
 * Thrown in place of a redirect, which would end the test run.
 */
class w2p_FileSystem_LoaderTest_Redirect extends RuntimeException
{
}

/**
 * An AppUI whose redirect() throws instead of exiting.
 */
class w2p_FileSystem_LoaderTest_AppUI extends w2p_Core_CAppUI
{
    public function redirect($params = '', $hist = ''): never
    {
        throw new w2p_FileSystem_LoaderTest_Redirect((string) $params);
    }
}

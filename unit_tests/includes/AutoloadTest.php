<?php
/**
 * The PSR-4 root for new core classes (#631): Web2project\ maps to src/,
 * beside the existing w2p_* and module autoloaders.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 * @link       http://www.web2project.net
 */

class AutoloadTest extends \PHPUnit\Framework\TestCase
{
    public function testWeb2projectNamespaceMapsToSrc()
    {
        $src = realpath(W2P_BASE_DIR . '/src');
        $this->assertNotFalse($src, 'src/ exists');

        $mapped = array();
        foreach (\Composer\Autoload\ClassLoader::getRegisteredLoaders() as $loader) {
            $prefixes = $loader->getPrefixesPsr4();
            foreach ($prefixes['Web2project\\'] ?? array() as $dir) {
                $mapped[] = realpath($dir);
            }
        }

        $this->assertContains($src, $mapped, 'composer.json maps Web2project\\ to src/; run composer dump-autoload');
    }

    public function testComposerLoaderComesFirst()
    {
        $loaders = spl_autoload_functions();
        $composer = $legacy = null;
        foreach ($loaders as $i => $loader) {
            if (is_array($loader) && $loader[0] instanceof \Composer\Autoload\ClassLoader && null === $composer) {
                $composer = $i;
            }
            if ('web2project_autoload' === $loader) {
                $legacy = $i;
            }
        }

        $this->assertNotNull($composer);
        $this->assertNotNull($legacy);
        $this->assertLessThan($legacy, $composer);
    }

    public function testUnknownNamespacedClassFailsQuietly()
    {
        $this->assertFalse(class_exists('Web2project\\NoSuchClass\\ForAutoloadTest'));
    }

    public function testExistingClassesStillLoad()
    {
        $this->assertTrue(class_exists('w2p_Utilities_Date'));
        $this->assertTrue(class_exists('CProject'));
    }
}

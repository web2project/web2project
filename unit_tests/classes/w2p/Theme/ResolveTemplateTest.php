<?php
/**
 * Tests for w2p_Theme_Base::resolveTemplate().
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @category   w2p_Theme_ResolveTemplate_Test
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 * @link       http://www.web2project.net
 */

class w2p_Theme_ResolveTemplateTest extends CommonSetup
{
    /**
     * A module folder that no real module uses, made for each test and removed
     *   afterwards with everything in it.
     */
    private string $module = 'zz_resolvetemplate_test';

    /** @var string[] */
    private array $made = array();

    private function theme(): w2p_Theme_Base
    {
        return $this->_AppUI->getTheme();
    }

    private function put(string $path): void
    {
        $file = W2P_BASE_DIR . '/' . $path;
        $dir = dirname($file);
        $stack = array();
        while (!is_dir($dir)) {
            $stack[] = $dir;
            $dir = dirname($dir);
        }
        foreach (array_reverse($stack) as $new) {
            mkdir($new);
            $this->made[] = $new;
        }
        file_put_contents($file, "<?php\n");
        $this->made[] = $file;
    }

    protected function tearDown(): void
    {
        foreach (array_reverse($this->made) as $path) {
            is_dir($path) ? rmdir($path) : unlink($path);
        }
        $this->made = array();
        parent::tearDown();
    }

    public function testCoreTemplatesResolveAsBefore(): void
    {
        $theme = $this->theme();
        $this->assertSame(W2P_BASE_DIR . '/style/_common/companies/view.php', $theme->resolveTemplate('companies/view'));
        $this->assertSame(W2P_BASE_DIR . '/style/_common/list.php', $theme->resolveTemplate('list'));
        $this->assertSame(W2P_BASE_DIR . '/style/' . W2P_UISTYLE . '/header.php', $theme->resolveTemplate('header'));
    }

    public function testAModuleCanShipItsOwnTemplates(): void
    {
        $this->put('modules/' . $this->module . '/templates/view.php');
        $this->put('modules/' . $this->module . '/templates/tabs/notes.php');

        $theme = $this->theme();
        $this->assertSame(W2P_BASE_DIR . '/modules/' . $this->module . '/templates/view.php',
            $theme->resolveTemplate($this->module . '/view'));
        $this->assertSame(W2P_BASE_DIR . '/modules/' . $this->module . '/templates/tabs/notes.php',
            $theme->resolveTemplate($this->module . '/tabs/notes'));
    }

    public function testTheThemeOverridesAModuleTemplate(): void
    {
        $this->put('modules/' . $this->module . '/templates/view.php');
        $this->put('style/' . W2P_UISTYLE . '/' . $this->module . '/view.php');

        $this->assertSame(W2P_BASE_DIR . '/style/' . W2P_UISTYLE . '/' . $this->module . '/view.php',
            $this->theme()->resolveTemplate($this->module . '/view'));
    }

    public function testAMissingModuleTemplateFallsBackToCommon(): void
    {
        $this->put('modules/' . $this->module . '/templates/view.php');

        $this->assertSame(W2P_BASE_DIR . '/style/_common/' . $this->module . '/addedit.php',
            $this->theme()->resolveTemplate($this->module . '/addedit'));
    }

    public static function badNames(): array
    {
        return array(
            'empty'           => array(''),
            'parent folder'   => array('../includes/config'),
            'inner parent'    => array('companies/../../includes/config'),
            'leading slash'   => array('/etc/passwd'),
            'trailing slash'  => array('companies/'),
            'double slash'    => array('companies//view'),
            'extension'       => array('companies/view.php'),
            'null byte'       => array("companies/view\0"),
            'backslash'       => array('companies\\view'),
            'space'           => array('companies/ view'),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('badNames')]
    public function testABadNameIsRefused(string $name): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->theme()->resolveTemplate($name);
    }

    // Every template that core includes has to exist where it resolves to.
    //   Core's modules only; an Add On module's templates are its own.
    public function testEveryCoreTemplateNameResolvesToAFile(): void
    {
        $files = array_merge(
            glob(W2P_BASE_DIR . '/*.php'),
            glob(W2P_BASE_DIR . '/includes/*.php'),
            self::coreModuleFiles('*.php'),
            glob(W2P_BASE_DIR . '/style/_common/*/*.php')
        );
        $names = array();
        foreach ($files as $file) {
            preg_match_all("/resolveTemplate\\('([^']+)'\\)/", file_get_contents($file), $found);
            foreach ($found[1] as $name) {
                $names[$name] = $file;
            }
        }
        $this->assertGreaterThan(30, count($names));
        foreach ($names as $name => $file) {
            $this->assertFileExists($this->theme()->resolveTemplate($name), $name . ' from ' . $file);
        }
    }

    // A template run on its own, by a request straight to its file, must stop.
    //   Core's templates only, including any in core's modules.
    public function testEveryTemplateRefusesADirectRequest(): void
    {
        $files = array_merge(
            glob(W2P_BASE_DIR . '/style/_common/*.php'),
            glob(W2P_BASE_DIR . '/style/_common/*/*.php'),
            glob(W2P_BASE_DIR . '/style/' . W2P_UISTYLE . '/*.php'),
            self::coreModuleFiles('templates/*.php')
        );
        $this->assertGreaterThan(40, count($files));
        foreach ($files as $file) {
            if ('README.php' === basename($file)) {
                continue;
            }
            $this->assertStringContainsString("if (!defined('W2P_BASE_DIR'))", file_get_contents($file), $file);
        }
    }
}

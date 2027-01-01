<?php
/**
 * Scripts and style sheets carry a tag for the release in their URL, so
 *   browsers can keep them and still fetch them again after an upgrade; the
 *   tag doesn't name the release.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

class AssetUrlTest extends CommonSetup
{
    private function release(): string
    {
        $url = w2PassetUrl('./x.css');
        $this->assertMatchesRegularExpression('/^\.\/x\.css\?v=[0-9a-f]{10}$/', $url);

        return substr($url, strlen('./x.css?v='));
    }

    public function testTheTagDoesNotNameTheRelease()
    {
        $this->assertStringNotContainsString($this->_AppUI->getVersion(), w2PassetUrl('./x.css'));
        $this->assertStringNotContainsString(rawurlencode($this->_AppUI->getVersion()), w2PassetUrl('./x.css'));
    }

    public function testAddsTheRelease()
    {
        $this->assertSame('./style/bootstrap/main.css?v=' . $this->release(), w2PassetUrl('./style/bootstrap/main.css'));
    }

    public function testLeavesAQueryStringAlone()
    {
        $this->assertSame('./js/x.js?a=1', w2PassetUrl('./js/x.js?a=1'));
    }

    public function testThemeScriptsCarryTheRelease()
    {
        $theme = new class($this->_AppUI) extends w2p_Theme_Base {
        };
        $theme->addFooterJavascriptFile('js/passwordstrength.js');
        $footer = $theme->loadFooterJS();
        $this->assertStringContainsString('js/passwordstrength.js?v=' . $this->release() . "'", $footer);

        ob_start();
        $theme->getModuleJS('tasks', 'addedit');
        $module = (string) ob_get_clean();
        $this->assertStringContainsString('modules/tasks/addedit.js?v=' . $this->release() . '"', $module);
    }
}

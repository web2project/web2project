<?php
/**
 * Scripts and style sheets carry the release in their URL, so browsers can
 *   keep them and still fetch them again after an upgrade.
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
        return rawurlencode($this->_AppUI->getVersion());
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

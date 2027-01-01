<?php
/**
 * The module lists (installed, active, menu, the first readable module and
 *   isActiveModule()) come from one read of the modules table per request,
 *   and are the same as the queries they replaced.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

class ModuleListsTest extends CommonSetup
{
    private const DIR = 'w2ptestmods';

    protected function tearDown(): void
    {
        $q = new w2p_Database_Query();
        $q->setDelete('modules');
        $q->addWhere("mod_directory LIKE 'w2ptestmod%' OR mod_directory = 'Public '");
        $q->exec();
        parent::tearDown();
    }

    private function addModule(string $dir, array $fields = array()): void
    {
        $row = $fields + array('mod_name' => $dir, 'mod_directory' => $dir, 'mod_version' => '1.0',
            'mod_setup_class' => '', 'mod_type' => 'user', 'mod_active' => 1, 'mod_ui_name' => $dir,
            'mod_ui_icon' => '', 'mod_ui_order' => 3, 'mod_ui_active' => 1, 'mod_description' => '',
            'mod_main_class' => '');
        $q = new w2p_Database_Query();
        $q->insertArray('modules', $row);
    }

    /**
     * The lists as the queries before this change read them.
     *
     * @return array<string, mixed>
     */
    private function queried(string $menuOrder): array
    {
        $lists = array();
        $q = new w2p_Database_Query;
        $q->addTable('modules');
        $q->addQuery('mod_directory, mod_ui_name');
        $q->addOrder('mod_directory');
        $lists['installed'] = $q->loadHashList();

        $q = new w2p_Database_Query;
        $q->addTable('modules');
        $q->addQuery('mod_directory, mod_ui_name');
        $q->addWhere('mod_active = 1');
        $q->addOrder('mod_directory');
        $lists['active'] = $q->loadHashList();

        $q = new w2p_Database_Query;
        $q->addTable('modules');
        $q->addQuery('mod_directory, mod_ui_name, mod_ui_icon');
        $q->addWhere("mod_active > 0 AND mod_ui_active > 0 AND mod_directory <> 'public'");
        $q->addWhere("mod_type <> 'utility'");
        $q->addOrder($menuOrder);
        $lists['menu'] = $q->loadList();

        $q = new w2p_Database_Query;
        $q->addTable('modules');
        $q->addQuery('mod_directory, mod_active');
        $lists['flags'] = $q->loadHashList();

        return $lists;
    }

    /**
     * @param string $menuOrder the menu query's order: with the module
     *   rows, modules that share a menu position are listed by directory
     *   (the query left them in no set order)
     */
    private function assertSameAsQueried(string $menuOrder = 'mod_ui_order, mod_directory'): void
    {
        $expected = $this->queried($menuOrder);
        w2p_Core_CAppUI::clearActiveModules();
        $this->assertSame($expected['installed'], $this->_AppUI->getInstalledModules());
        $this->assertSame($expected['active'], $this->_AppUI->getActiveModules());
        $this->assertSame($expected['menu'], $this->_AppUI->getMenuModules());
        foreach ($expected['flags'] + array('nosuchmodule' => false) as $dir => $active) {
            $this->assertSame($active, $this->_AppUI->isActiveModule($dir), (string) $dir);
        }
    }

    public function testTheListsAreTheQueriedOnes()
    {
        $this->assertSameAsQueried();
        $this->assertNotNull(w2p_Core_CAppUI::moduleRows());
    }

    public function testTheMenuLeavesOutWhatTheQueryDid()
    {
        // Not active, not in the menu, a utility in any case, and "public"
        // in another case and with a trailing space; one sharing its menu
        // position with another; directories that sort differently by byte
        // and by the database's rules.
        $this->addModule(self::DIR . 'a', array('mod_active' => 0));
        $this->addModule(self::DIR . '_x');
        $this->addModule(self::DIR . 'X');
        $this->addModule(self::DIR . '-y');
        $this->addModule(self::DIR . 'b', array('mod_ui_active' => 0));
        $this->addModule(self::DIR . 'c', array('mod_type' => 'Utility '));
        $this->addModule('Public ', array('mod_ui_order' => 1));
        $this->addModule(self::DIR . 'd', array('mod_ui_order' => 2));
        $this->assertSameAsQueried();
        $this->assertNotNull(w2p_Core_CAppUI::moduleRows());
    }

    public function testOtherNamesAreAskedOfTheDatabase()
    {
        $this->addModule(self::DIR . "\u{e9}");
        w2p_Core_CAppUI::clearActiveModules();
        $this->assertNull(w2p_Core_CAppUI::moduleRows());
        $this->assertSameAsQueried('mod_ui_order');
    }

    public function testTheFirstReadableModuleIsInMenuOrder()
    {
        $q = new w2p_Database_Query;
        $q->addTable('modules');
        $q->addQuery('mod_directory');
        $q->addWhere('mod_active = 1');
        $q->addOrder('mod_ui_order, mod_directory');
        $expected = null;
        foreach ($q->loadColumn() as $mod) {
            if (canAccess($mod)) {
                $expected = $mod;
                break;
            }
        }
        $this->assertSame($expected, getReadableModule());
    }

    public function testAWriteToTheModulesTableIsSeen()
    {
        $this->assertArrayNotHasKey(self::DIR . 'e', $this->_AppUI->getInstalledModules());
        $this->addModule(self::DIR . 'e');
        $this->assertArrayHasKey(self::DIR . 'e', $this->_AppUI->getInstalledModules());
    }
}

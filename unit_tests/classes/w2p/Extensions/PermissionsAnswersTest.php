<?php
/**
 * w2p_Extensions_Permissions reads each permission question once per
 *   request, and again after the permissions table changes.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

class PermissionsAnswersTest extends CommonSetup
{
    private const MODULE = 'w2ptestanswers';
    private const USER_ID = 1;

    protected function tearDown(): void
    {
        $q = new w2p_Database_Query();
        $q->setDelete('gacl_permissions');
        $q->addWhere("module = '" . self::MODULE . "'");
        $q->exec();
        parent::tearDown();
    }

    private function grant(int $access, int $itemId = 0): void
    {
        $row = array('user_id' => self::USER_ID, 'user_name' => 'admin', 'module' => self::MODULE,
            'item_id' => $itemId, 'action' => 'view', 'access' => $access, 'acl_id' => 99000 + $itemId);
        $q = new w2p_Database_Query();
        $q->insertArray('gacl_permissions', $row);
    }

    /**
     * The statements this connection has sent so far, this one included.
     */
    private function queriesSoFar(): int
    {
        global $db;
        $row = $db->GetRow("SHOW SESSION STATUS LIKE 'Questions'");

        return is_array($row) && isset($row['Value']) && is_numeric($row['Value']) ? (int) $row['Value'] : -1;
    }

    /**
     * The same answers as before, and no query after the first time a
     *   question is asked.
     */
    public function testAsksEachQuestionOnce(): void
    {
        $this->grant(1);
        $this->grant(0, 7);
        $perms = new w2p_Extensions_Permissions();
        $module = $perms->checkModule(self::MODULE, 'view', self::USER_ID);
        $items = $perms->getItemACLs(self::MODULE, self::USER_ID);
        $this->assertEquals('1', $module);
        $this->assertIsArray($items);
        $this->assertCount(2, $items);

        $before = $this->queriesSoFar();
        for ($i = 0; $i < 5; $i++) {
            $this->assertSame($module, $perms->checkModule(self::MODULE, 'view', self::USER_ID));
            $this->assertSame($items, (new w2p_Extensions_Permissions())->getItemACLs(self::MODULE, self::USER_ID));
        }
        // The one statement between the two counts is the second count.
        $this->assertSame(1, $this->queriesSoFar() - $before);
    }

    /**
     * A change to the permissions table through w2p_Database_Query shows at
     *   the next check.
     */
    public function testSeesAChangedTable(): void
    {
        $perms = new w2p_Extensions_Permissions();
        $this->assertFalse((bool) $perms->checkModule(self::MODULE, 'view', self::USER_ID));

        $this->grant(1);
        $this->assertEquals('1', $perms->checkModule(self::MODULE, 'view', self::USER_ID));

        $q = new w2p_Database_Query();
        $q->addTable('gacl_permissions');
        $q->addUpdate('access', 0);
        $q->addWhere("module = '" . self::MODULE . "'");
        $q->exec();
        $this->assertEquals('0', $perms->checkModule(self::MODULE, 'view', self::USER_ID));
    }
}

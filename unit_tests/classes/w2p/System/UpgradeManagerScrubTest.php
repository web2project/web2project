<?php
/**
 * The dotProject conversion's scrub step, which splits dotProject's one-row
 * lists ("id|value" lines) into one sysvals row per value.
 *
 * @package    web2project
 * @subpackage unit_tests
 */

class w2p_ScrubbingUpgradeManager extends w2p_System_UpgradeManager
{
    public function scrub($dbConn)
    {
        return $this->_scrubDotProjectData($dbConn);
    }
}

class w2p_System_UpgradeManagerScrubTest extends CommonSetup
{
    private string $title = 'W2PTestScrubList';

    protected function tearDown(): void
    {
        global $db;
        $db->Execute("DELETE FROM sysvals WHERE sysval_title = " . $db->qstr($this->title));
        parent::tearDown();
    }

    private function values()
    {
        $q = new w2p_Database_Query();
        $q->addTable('sysvals');
        $q->addQuery('sysval_value_id, sysval_value');
        $q->addWhereEquals('sysval_title', $this->title);
        $q->addOrder('sysval_id');
        return $q->loadHashList();
    }

    /*
     * Ids that aren't numbers and values with quotes each get their row, and
     * the original row goes. The values used to be put into the SQL unquoted,
     * so these were lost, and the original row was deleted anyway.
     */
    public function testEachLineBecomesARow()
    {
        global $db;
        $list = "Web|FFE0AE\r\nO'Neil|Bob's team\r\n7|Archived\r\n";
        $db->Execute("INSERT INTO sysvals (sysval_key_id, sysval_title, sysval_value, sysval_value_id) VALUES (3, " .
            $db->qstr($this->title) . ", " . $db->qstr($list) . ", '0')");

        $manager = new w2p_ScrubbingUpgradeManager();
        $this->assertGreaterThanOrEqual(1, $manager->scrub($db));

        $this->assertSame(array('Web' => 'FFE0AE', "O'Neil" => "Bob's team", '7' => 'Archived'), $this->values());
        $this->assertEquals(3, $db->GetOne("SELECT MIN(sysval_key_id) FROM sysvals WHERE sysval_title = " . $db->qstr($this->title)));
    }
}

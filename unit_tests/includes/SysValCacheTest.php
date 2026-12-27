<?php
/**
 * w2PgetSysVal() reads each list once per request, and again after the list
 *   changes.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

class SysValCacheTest extends CommonSetup
{
    private string $title = 'W2PTestCachedList';

    protected function tearDown(): void
    {
        $q = new w2p_Database_Query();
        $q->setDelete('sysvals');
        $q->addWhereEquals('sysval_title', $this->title);
        $q->exec();
        parent::tearDown();
    }

    private function addList(string $value): void
    {
        $sysval = new CSystem_SysVal();
        $sysval->sysval_key_id = 1;
        $sysval->sysval_title = $this->title;
        $sysval->sysval_value = $value;
        $this->assertTrue($sysval->store());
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
     * The same list as w2PreadSysVal() gives, and no query after the first call.
     */
    public function testReadsEachListOnce(): void
    {
        $expected = w2PreadSysVal('TaskStatus');
        $this->assertSame($expected, w2PgetSysVal('TaskStatus'));

        $before = $this->queriesSoFar();
        for ($i = 0; $i < 5; $i++) {
            $this->assertSame($expected, w2PgetSysVal('TaskStatus'));
        }
        // The one statement between the two counts is the second count.
        $this->assertSame(1, $this->queriesSoFar() - $before);
    }

    /**
     * Saving the list through CSystem_SysVal, or changing it with any
     *   w2p_Database_Query, shows at the next call.
     */
    public function testShowsAChangedList(): void
    {
        $this->assertSame(array(), w2PgetSysVal($this->title));

        $this->addList("1|One\n2|Two");
        $this->assertSame(array(1 => 'One', 2 => 'Two'), w2PgetSysVal($this->title));

        $q = new w2p_Database_Query();
        $q->addTable('sysvals');
        $q->addUpdate('sysval_value', 'Uno');
        $q->addWhereEquals('sysval_title', $this->title);
        $q->addWhere('sysval_value_id = 1');
        $q->exec();
        $this->assertSame(array(1 => 'Uno', 2 => 'Two'), w2PgetSysVal($this->title));

        $sysval = new CSystem_SysVal();
        $sysval->sysval_title = $this->title;
        $sysval->delete();
        $this->assertSame(array(), w2PgetSysVal($this->title));
    }
}

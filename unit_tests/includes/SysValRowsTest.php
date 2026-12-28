<?php
/**
 * w2PgetSysVal() builds every list from one read of the sysvals table per
 *   request, with the same lists as the query by title it replaced.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

class SysValRowsTest extends CommonSetup
{
    protected function tearDown(): void
    {
        $q = new w2p_Database_Query();
        $q->setDelete('sysvals');
        $q->addWhere("sysval_title LIKE 'W2PTestRows%' OR sysval_title = 'W2PT\u{e9}stRows'");
        $q->exec();
        parent::tearDown();
    }

    private function addRow(string $title, string $id, string $value): void
    {
        $q = new w2p_Database_Query();
        $row = array('sysval_key_id' => 1, 'sysval_title' => $title, 'sysval_value_id' => $id, 'sysval_value' => $value);
        $q->insertArray('sysvals', $row);
    }

    /**
     * The list as the query by title before this change built it.
     *
     * @return array<int|string, string>
     */
    private function queried(string $title): array
    {
        $q = new w2p_Database_Query;
        $q->addTable('sysvals');
        $q->addQuery('sysval_value_id, sysval_value');
        $q->addWhere('sysval_title = ' . $q->quote($title));
        $q->addOrder('sysval_value_id ASC');
        $arr = array();
        $key_sort = SORT_NUMERIC;
        foreach ($q->loadList() as $item) {
            if ($item) {
                $arr[trim($item['sysval_value_id'])] = trim($item['sysval_value']);
                if (!is_numeric(trim($item['sysval_value_id']))) {
                    $key_sort = SORT_REGULAR;
                }
            }
        }
        ksort($arr, $key_sort);

        return $arr;
    }

    private function queriesSoFar(): int
    {
        global $db;
        $row = $db->GetRow("SHOW SESSION STATUS LIKE 'Questions'");

        return is_array($row) && isset($row['Value']) && is_numeric($row['Value']) ? (int) $row['Value'] : -1;
    }

    public function testEveryListIsTheQueriedOne()
    {
        $q = new w2p_Database_Query();
        $q->addTable('sysvals');
        $q->addQuery('DISTINCT sysval_title');
        $titles = $q->loadColumn();
        $this->assertGreaterThan(10, count($titles));
        $titles[] = 'NoSuchList';
        $titles[] = '';
        foreach ($titles as $title) {
            w2PclearSysValCache();
            $this->assertSame($this->queried($title), w2PgetSysVal($title), $title);
        }
    }

    public function testCaseTrailingSpacesAndOddIdsAsInTheDatabase()
    {
        // Ids that sort differently as strings and numbers, an id with a
        // space, and a row whose title differs in case and a trailing space.
        $this->addRow('W2PTestRows', '10', 'ten');
        $this->addRow('W2PTestRows', '9', 'nine');
        $this->addRow('W2PTestRows', ' 2', 'two');
        $this->addRow('w2ptestrows ', '3', 'three');
        $this->addRow('W2PTestRowsWords', 'b', 'bee');
        $this->addRow('W2PTestRowsWords', 'a', 'ay');
        foreach (array('W2PTestRows', 'W2PTESTROWS', 'w2ptestrows  ', 'W2PTestRowsWords') as $title) {
            w2PclearSysValCache();
            $this->assertSame($this->queried($title), w2PgetSysVal($title), $title);
        }
    }

    public function testOtherTitlesAreAskedOfTheDatabase()
    {
        $this->addRow('W2PTestRows', '1', 'one');
        foreach (array("W2PT\u{e9}stRows", ' W2PTestRows', 'W2PTestRow%') as $title) {
            w2PclearSysValCache();
            $this->assertSame($this->queried($title), w2PgetSysVal($title), $title);
        }
        $this->addRow("W2PT\u{e9}stRows", '2', 'two');
        w2PclearSysValCache();
        $this->assertSame($this->queried('W2PTestRows'), w2PgetSysVal('W2PTestRows'));
        $this->assertCount(2, w2PgetSysVal('W2PTestRows'));
    }

    public function testOneQueryForSeveralLists()
    {
        w2PclearSysValCache();
        $before = $this->queriesSoFar();
        foreach (array('TaskStatus', 'TaskPriority', 'ProjectStatus', 'ProjectType', 'UserType') as $title) {
            w2PgetSysVal($title);
        }
        // The rows query, and the SHOW statement that counts.
        $this->assertSame(2, $this->queriesSoFar() - $before);
    }

    public function testAChangeIsSeen()
    {
        $this->assertSame(array(), w2PgetSysVal('W2PTestRowsNew'));
        $this->addRow('W2PTestRowsNew', '1', 'one');
        $this->assertSame(array(1 => 'one'), w2PgetSysVal('W2PTestRowsNew'));
    }
}

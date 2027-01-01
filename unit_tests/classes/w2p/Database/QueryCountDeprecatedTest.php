<?php
/**
 * includeCount() and foundRows() are deprecated (removed in 6.0): they say
 *   so and still count the rows a limited SELECT matched.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

class w2p_Database_QueryCountDeprecatedTest extends CommonSetup
{
    public function testIncludeCountAndFoundRowsSayTheyAreDeprecatedAndStillCount(): void
    {
        $q = new w2p_Database_Query();
        $q->addTable('users');
        $q->addQuery('user_id');
        $q->setLimit(1);

        $notices = $this->captureNotices(function () use ($q) {
            $q->includeCount();
        });
        $this->assertCount(1, $notices);
        $this->assertStringContainsString('includeCount() has been deprecated in v5.1', $notices[0]);
        $this->assertStringContainsString('removed in v6.0', $notices[0]);

        $q->loadList();

        $count = 0;
        $notices = $this->captureNotices(function () use ($q, &$count) {
            $count = $q->foundRows();
        });
        $this->assertCount(1, $notices);
        $this->assertStringContainsString('foundRows() has been deprecated in v5.1', $notices[0]);
        $this->assertStringContainsString('removed in v6.0', $notices[0]);
        $this->assertTrue(is_numeric($count));
        $this->assertGreaterThanOrEqual(1, (int) $count);
    }

    public function testFoundRowsWithoutIncludeCountStillReturnsFalse(): void
    {
        $q = new w2p_Database_Query();
        $result = true;
        $notices = $this->captureNotices(function () use ($q, &$result) {
            $result = $q->foundRows();
        });

        $this->assertCount(1, $notices);
        $this->assertFalse($result);
    }
}

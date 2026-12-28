<?php
/**
 * CProject::getDeniedRecords() is read once per request for each user, and
 *   again after any write.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

class CProjectDeniedOnceTest extends CommonSetup
{
    protected function tearDown(): void
    {
        $this->deleteRows('projects', 'project_id = 99931');
        parent::tearDown();
    }

    private function queriesSoFar(): int
    {
        global $db;
        $row = $db->GetRow("SHOW SESSION STATUS LIKE 'Questions'");

        return is_array($row) && isset($row['Value']) && is_numeric($row['Value']) ? (int) $row['Value'] : -1;
    }

    public function testReadOncePerRequest()
    {
        $first = (new CProject())->getDeniedRecords(1);
        $before = $this->queriesSoFar();
        $again = (new CProject())->getDeniedRecords(1);
        $this->assertSame(1, $this->queriesSoFar() - $before, 'only the SHOW statement');
        $this->assertSame($first, $again);

        w2p_Core_BaseObject::forgetAllowedRecords();
        $this->assertSame($first, (new CProject())->getDeniedRecords(1), 'the same when read again');
    }

    public function testAWriteIsSeen()
    {
        // A project of a company that doesn't exist: getAllowedRecords()
        // leaves it out, so it is denied.
        $before = (new CProject())->getDeniedRecords(1);
        $this->assertNotContains(99931, $before);
        $this->insertRow('projects', array('project_id' => 99931, 'project_name' => 'Nowhere',
            'project_company' => 99932, 'project_owner' => 1, 'project_status' => 3));
        $after = (new CProject())->getDeniedRecords(1);
        $this->assertContains(99931, $after);
    }
}

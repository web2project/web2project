<?php
/**
 * getAllowedRecords() reads each question once per request, and again
 *   after the database changes.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

class AllowedRecordsOnceTest extends CommonSetup
{
    private const COMPANY = 99961;

    protected function tearDown(): void
    {
        $this->deleteRows('companies', 'company_id = ' . self::COMPANY);
        parent::tearDown();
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
     * The same records each time, with no query after the first, for a
     *   module (companies) and one with its own getAllowedRecords()
     *   (departments).
     */
    public function testReadsEachQuestionOnce(): void
    {
        $companies = (new CCompany())->getAllowedRecords(1, 'company_id, company_name');
        $departments = (new CDepartment())->getAllowedRecords(1, 'dept_id, dept_name');

        $before = $this->queriesSoFar();
        for ($i = 0; $i < 5; $i++) {
            $this->assertSame($companies, (new CCompany())->getAllowedRecords(1, 'company_id, company_name'));
            $this->assertSame($departments, (new CDepartment())->getAllowedRecords(1, 'dept_id, dept_name'));
        }
        // The one statement between the two counts is the second count.
        $this->assertSame(1, $this->queriesSoFar() - $before);
    }

    /**
     * A record added through w2p_Database_Query shows at the next call.
     */
    public function testSeesANewRecord(): void
    {
        $before = (new CCompany())->getAllowedRecords(1, 'company_id, company_name');
        $this->assertArrayNotHasKey(self::COMPANY, $before);

        $this->insertRow('companies', array('company_id' => self::COMPANY, 'company_name' => 'Allowed once'));
        $after = (new CCompany())->getAllowedRecords(1, 'company_id, company_name');
        $this->assertArrayHasKey(self::COMPANY, $after);
        $this->assertCount(count($before) + 1, $after);
    }
}

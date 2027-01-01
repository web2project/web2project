<?php
/**
 * The Task Logs billing-code filter lists every code, deleted or not.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

class CProjectBillingCodesTest extends CommonSetup
{
    /**
     * Active and deleted codes for the company and for every company are
     *   listed; another company's codes are not.
     */
    public function testListsActiveAndDeletedCodes(): void
    {
        $this->insertRow('billingcode', array(
            'billingcode_id' => 99941, 'billingcode_name' => 'Active co',
            'billingcode_company' => 99940, 'billingcode_status' => 0,
            'billingcode_value' => 1, 'billingcode_desc' => '', 'billingcode_category' => 0,
        ));
        $this->insertRow('billingcode', array(
            'billingcode_id' => 99942, 'billingcode_name' => 'Deleted co',
            'billingcode_company' => 99940, 'billingcode_status' => 1,
            'billingcode_value' => 1, 'billingcode_desc' => '', 'billingcode_category' => 0,
        ));
        $this->insertRow('billingcode', array(
            'billingcode_id' => 99943, 'billingcode_name' => 'Active all',
            'billingcode_company' => 0, 'billingcode_status' => 0,
            'billingcode_value' => 1, 'billingcode_desc' => '', 'billingcode_category' => 0,
        ));
        $this->insertRow('billingcode', array(
            'billingcode_id' => 99944, 'billingcode_name' => 'Deleted all',
            'billingcode_company' => 0, 'billingcode_status' => 1,
            'billingcode_value' => 1, 'billingcode_desc' => '', 'billingcode_category' => 0,
        ));
        $this->insertRow('billingcode', array(
            'billingcode_id' => 99945, 'billingcode_name' => 'Other co',
            'billingcode_company' => 99946, 'billingcode_status' => 0,
            'billingcode_value' => 1, 'billingcode_desc' => '', 'billingcode_category' => 0,
        ));

        try {
            $codes = CProject::getBillingCodes(99940);
            $this->assertIsArray($codes);

            $this->assertSame('Active co', $codes[99941]);
            $this->assertSame('Deleted co', $codes[99942]);
            $this->assertSame('Active all', $codes[99943]);
            $this->assertSame('Deleted all', $codes[99944]);
            $this->assertArrayNotHasKey(99945, $codes);
        } finally {
            $this->deleteRows('billingcode', 'billingcode_id IN (99941, 99942, 99943, 99944, 99945)');
        }
    }
}

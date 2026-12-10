<?php
/**
 * Class for testing HTML FormHelper functionality
 *
 * Many of the tests are quite similar with the only difference being the field
 *   names being tested. The duplication is on purpose because the formatting is
 *   vitally important to various parts of the system. If the formatting on a
 *   field changes, we need to know about it.
 *
 * PHP version 5
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @author     D. Keith Casey, Jr.<contrib@caseysoftware.com>
 * @category   w2p_Output_HTMLHelper
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 * @link       http://www.web2project.net
 */

class w2p_Output_HTML_ViewHelperTest extends CommonSetup
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->obj = new w2p_Output_HTML_ViewHelper($this->_AppUI);

        // The user and contact the 'owner' field shows (the test used to
        // expect whatever user 2 was in the database).
        $this->deleteOwner();
        $q = new w2p_Database_Query();
        $q->addTable('contacts');
        $q->addInsert('contact_id', 99951);
        $q->addInsert('contact_first_name', 'Contact');
        $q->addInsert('contact_last_name', 'Number 1');
        $q->addInsert('contact_display_name', 'Contact Number 1');
        $q->exec();
        $q->clear();
        $q->addTable('users');
        $q->addInsert('user_id', 99951);
        $q->addInsert('user_contact', 99951);
        $q->addInsert('user_username', 'viewhelper-owner');
        $q->addInsert('user_password', '');
        $q->exec();
    }

    protected function tearDown(): void
    {
        $this->deleteOwner();
        parent::tearDown();
    }

    protected function deleteOwner()
    {
        $q = new w2p_Database_Query();
        $q->setDelete('users');
        $q->addWhere('user_id = 99951');
        $q->exec();
        $q->clear();
        $q->setDelete('contacts');
        $q->addWhere('contact_id = 99951');
        $q->exec();
    }

    public function testAddLabel()
    {
        $this->assertEquals('<label>Project:</label>', $this->obj->addLabel('Project'));
    }

    public function testAddField()
    {
        $output = $this->obj->addField('email', 'monkey@example.com');
        $this->assertEquals('<a href="mailto:monkey@example.com">monkey@example.com</a>', $output);

        $output = $this->obj->addField('url', 'http://google.com');
        $this->assertEquals('<a href="http://google.com" target="_new" rel="noopener">http://google.com<span class="visually-hidden"> (opens in a new window)</span></a>', $output);

        $output = $this->obj->addField('owner', '99951');
        $this->assertEquals('<a href="?m=users&a=view&user_id=99951">Contact Number 1</a>', $output);

        $output = $this->obj->addField('description', 'test');
        $this->assertEquals('test', $output);

        $output = $this->obj->addField('description', 'test w/ a link: http://web2project.net');
        $this->assertEquals('test w/ a link: <a href="http://web2project.net" target="_blank" rel="noopener">http://web2project.net<span class="visually-hidden"> (opens in a new window)</span></a>', $output);

        $output = $this->obj->addField('percent', '38.7');
        $this->assertEquals('39%', $output);
    }

    private function address(array $fields)
    {
        $object = new stdClass();
        foreach (array('address1', 'address2', 'city', 'state', 'zip', 'country') as $field) {
            $object->{'company_' . $field} = $fields[$field] ?? '';
        }

        return $object;
    }

    public function testAddAddressPrintsEachLineAndAMapLink()
    {
        $output = $this->obj->addAddress('company', $this->address(array(
            'address1' => '1420 Cedar Lane', 'address2' => 'Suite 2',
            'city' => 'Springfield', 'state' => 'IL', 'zip' => '62704', 'country' => 'US',
        )));
        $countries = w2PgetSysVal('GlobalCountries');
        $country = $countries['US'] ?? 'US';

        $this->assertEquals(
            '<span class="d-inline-block align-top w2p-address">1420 Cedar Lane<br />Suite 2<br />Springfield IL, 62704<br />' . $country .
            ' <a class="w2p-map-link text-nowrap" href="https://www.google.com/maps/search/?api=1&amp;query=' .
            rawurlencode('1420 Cedar Lane, Suite 2, Springfield IL, 62704, ' . $country) .
            '" target="_blank" rel="noopener"><i class="bi bi-geo-alt" aria-hidden="true"></i> Map' .
            '<span class="visually-hidden"> (opens in a new window)</span></a></span>',
            $output
        );
    }

    public function testAddAddressSkipsEmptyParts()
    {
        $output = $this->obj->addAddress('company', $this->address(array('state' => 'IL', 'zip' => '62704')));

        $this->assertStringStartsWith('<span class="d-inline-block align-top w2p-address">IL, 62704 <a ', $output);
        $this->assertStringContainsString('query=IL%2C%2062704"', $output);
    }

    public function testAddAddressWithNoAddressPrintsNothing()
    {
        $this->assertSame('', $this->obj->addAddress('company', $this->address(array())));
        $this->assertSame('', $this->obj->addAddress('company', $this->address(array('address1' => '  '))));
    }

    public function testAddAddressEscapesTheAddress()
    {
        $output = $this->obj->addAddress('company', $this->address(array('address1' => '<b>"Main" & 1st</b>')));

        $this->assertStringContainsString('&lt;b&gt;&quot;Main&quot; &amp; 1st&lt;/b&gt; <a ', $output);
        $this->assertStringContainsString('query=%3Cb%3E%22Main%22%20%26%201st%3C%2Fb%3E"', $output);
        $this->assertStringNotContainsString('<b>', $output);
    }
}

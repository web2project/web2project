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

class w2p_Output_HTML_FormHelperTest extends CommonSetup
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->obj = new w2p_Output_HTML_FormHelper($this->_AppUI);

        // The company the 'company' field links to (the test used to expect
        // whatever company 1 was in the database).
        $this->deleteCompany();
        $q = new w2p_Database_Query();
        $q->addTable('companies');
        $q->addInsert('company_id', 99951);
        $q->addInsert('company_name', 'UnitTest <Company>');
        $q->addInsert('company_owner', 1);
        $q->exec();
    }

    protected function tearDown(): void
    {
        $this->deleteCompany();
        parent::tearDown();
    }

    protected function deleteCompany()
    {
        $q = new w2p_Database_Query();
        $q->setDelete('companies');
        $q->addWhere('company_id = 99951');
        $q->exec();
    }

    public function testAddLabel()
    {
        $this->assertEquals('<label>Project:</label>', $this->obj->addLabel('Project'));
    }

    public function testAddLabelFor()
    {
        $this->assertEquals('<label for="project_name">Name:</label>', $this->obj->addLabel('Name', 'project_name'));
        // a date field's label points at the visible text field, not the hidden one
        $this->assertEquals('<label for="start_date">Start Date:</label>', $this->obj->addLabel('Start Date', 'project_start_date'));
    }

    public function testRequiredFields()
    {
        $this->assertSame('', $this->obj->addRequiredLegend());

        $this->obj->setRequired(array('project_name', 'project_status', 'project_start_date', 'project_description'));
        $this->assertTrue($this->obj->isRequired('project_name'));
        $this->assertFalse($this->obj->isRequired('project_owner'));

        $this->assertEquals('<label for="project_name">Name <span class="w2p-required" aria-hidden="true">*</span>:</label>', $this->obj->addLabel('Name', 'project_name'));
        $this->assertEquals('<label for="project_owner">Owner:</label>', $this->obj->addLabel('Owner', 'project_owner'));

        $this->assertGreaterThan(0, strpos($this->obj->addField('project_name', 'x'), 'aria-required="true"'));
        $this->assertGreaterThan(0, strpos($this->obj->addField('project_status', 0, array(), array(0 => 'a')), 'aria-required="true"'));
        $this->assertGreaterThan(0, strpos($this->obj->addField('project_description', 'x'), 'aria-required="true"'));
        $this->assertMatchesRegularExpression('/id="start_date" aria-required="true"/', $this->obj->addField('project_start_date', '2014-02-01'));
        $this->assertFalse(strpos($this->obj->addField('project_owner_name', 'x'), 'aria-required'));

        $this->assertGreaterThan(0, strpos($this->obj->addRequiredLegend(), 'w2p-required-legend'));
    }

    public function testAutocomplete()
    {
        $this->assertFalse(strpos($this->obj->addField('contact_email', 'x'), 'autocomplete'));

        $this->obj->setAutocomplete(array('contact_email' => 'email', 'contact_country' => 'country'));
        $this->assertGreaterThan(0, strpos($this->obj->addField('contact_email', 'x'), 'autocomplete="email"'));
        $this->assertGreaterThan(0, strpos($this->obj->addField('contact_country', 'US', array(), array('US' => 'United States')), 'autocomplete="country"'));
        $this->assertFalse(strpos($this->obj->addField('contact_phone', 'x'), 'autocomplete'));
    }

    public function testRequiredFieldNames()
    {
        $sysval = array(
            'f.project_color_identifier.value.length' => '<3',
            'f.project_company.options[f.project_company.selectedIndex].value' => '<1',
            'not a test' => '<1',
        );
        $this->assertSame(array('project_color_identifier', 'project_company'), w2PrequiredFieldNames($sysval));
    }

    public function testAddFieldIds()
    {
        $this->assertGreaterThan(0, strpos($this->obj->addField('project_name', 'x'), 'id="project_name"'));
        $this->assertGreaterThan(0, strpos($this->obj->addField('company_email', 'x'), 'id="company_email"'));
        $this->assertGreaterThan(0, strpos($this->obj->addField('project_url', 'x'), 'id="project_url"'));
        $this->assertGreaterThan(0, strpos($this->obj->addField('event_private', '1'), 'id="event_private"'));
        $this->assertGreaterThan(0, strpos($this->obj->addField('project_status', 0, array(), array(0 => 'a')), 'id="project_status"'));
        $this->assertGreaterThan(0, strpos($this->obj->addField('task_end_date', '2014-02-01'), 'id="end_date"'));
        // a caller's own id wins
        $output = $this->obj->addField('project_name', 'x', array('id' => 'mine'));
        $this->assertSame(1, substr_count($output, 'id='));
        $this->assertGreaterThan(0, strpos($output, 'id="mine"'));
    }

    public function testSelectKeepsOptions()
    {
        $values = array(1 => 'Ann', 2 => 'Bob');

        $output = $this->obj->addField('project_owner', 2, array('onchange' => 'changed()', 'class' => 'wide', 'disabled' => 'disabled'), $values);
        $this->assertSame(0, strpos($output, '<select id="project_owner" name="project_owner"'));
        $this->assertGreaterThan(0, strpos($output, 'onchange="changed()"'));
        $this->assertGreaterThan(0, strpos($output, 'disabled="disabled"'));
        $this->assertGreaterThan(0, strpos($output, 'size="1"'));
        $this->assertSame(1, substr_count($output, 'class='), 'one class attribute on the select');
        $this->assertGreaterThan(0, strpos($output, 'class="text owner wide"'));

        // a caller's own id and size win
        $output = $this->obj->addField('project_owner', 2, array('id' => 'mine', 'size' => '5'), $values);
        $this->assertSame(0, strpos($output, '<select id="mine" name="project_owner"'));
        $this->assertSame(1, substr_count($output, 'size='));
        $this->assertGreaterThan(0, strpos($output, 'size="5"'));

        // no options: the same select as before
        $this->assertSame(0, strpos($this->obj->addField('project_owner', 2, array(), $values), '<select id="project_owner" name="project_owner" size="1" class="text owner">'));
    }

    public function testTextFieldsKeepOneClass()
    {
        foreach (array('project_name' => 'x', 'contact_birthday' => '2002-02-02', 'event_private' => '1', 'project_url' => 'example.org') as $field => $value) {
            $output = $this->obj->addField($field, $value, array('class' => 'wide', 'maxlength' => '20'));
            // the field itself (a web address also has its [test] link after it)
            preg_match('/<(input|textarea|select)\b[^>]*>/', $output, $tag);
            $this->assertSame(1, substr_count($tag[0], 'class='), $field . ': one class attribute');
            $this->assertMatchesRegularExpression('/class="text [a-z]+ wide"/', $output, $field);
            $this->assertStringContainsString('maxlength="20"', $output, $field);
        }
        // no class option: as before
        $this->assertStringContainsString('class="text name" id="project_name"', $this->obj->addField('project_name', 'x'));
    }

    public function testAddCancelButton()
    {
        $this->assertEquals('<input type="button" value="back" class="cancel button btn btn-danger" onclick="javascript:history.back(-1);" />', $this->obj->addCancelButton());
    }

    public function testAddSaveButton()
    {
        $this->assertEquals('<input type="button" value="save" class="save button btn btn-primary" onclick="submitIt()" />', $this->obj->addSaveButton());
    }

    public function testAddNonce()
    {
        $this->assertGreaterThan(0, strpos($this->obj->addNonce(), '__nonce'));
    }

    public function testAddField()
    {
        $options = array();
        $values  = array();

        $output = $this->obj->addField('description', 'test');
        $this->assertEquals('<textarea id="description" name="description" class="description">test</textarea>', $output);

        $output = $this->obj->addField('birthday', '2014-02-01');
        // @todo $this->assertEquals('<input type="text" class="text birthday" name="birthday" value="2014-02-01" />', $output);

        $output = $this->obj->addField('task_end_date', '2014-02-01');
        $this->assertGreaterThan(0, strpos($output, 'value="20140201"'));
        $this->assertGreaterThan(0, strpos($output, 'value="01/Feb/2014"'));
        $this->assertGreaterThan(0, strpos($output, "return showCalendar('end_date'"));

        $output = $this->obj->addField('private', 'fieldvalue');
        // @todo $this->assertEquals('<input type="checkbox" value="1" class="text private" name="private" />', $output);

        $output = $this->obj->addField('type', 0, array(), array(0 => 'monkey', 2 => 'dog'));
        $this->assertGreaterThan(0, strpos($output, '<option value="0" selected="selected">monkey</option>'));

        $output = $this->obj->addField('url', 'http://google.com', $options, $values);
        $this->assertGreaterThan(0, strpos($output, 'class="text url"'));
        $this->assertGreaterThan(0, strpos($output, 'value="http://google.com"'));
        // theme.js opens the address; the link says it opens a new window.
        $this->assertStringContainsString('data-w2p-test-url', $output);
        $this->assertStringNotContainsString('testURL', $output);
        $this->assertStringContainsString('(opens in a new window)', $output);

        $output = $this->obj->addField('company', '99951');
        $this->assertEquals('<a href="?m=companies&a=view&company_id=99951">UnitTest &lt;Company&gt;</a>', $output);

        $output = $this->obj->addField('other', 'fieldvalue', $options, $values);
        // @todo $this->assertEquals('<input type="text" xx="text other" name="other" value="fieldvalue" />', $output);
    }
}

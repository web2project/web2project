<?php
/**
 * Class for testing HTMLHelper functionality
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
 * @author     D. Keith Casey, Jr.<caseydk@users.sourceforge.net>
 * @category   w2p_Output_HTMLHelper
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 * @link       http://www.web2project.net
 */

class w2p_Output_HTMLHelperTest extends CommonSetup
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->obj = new w2p_Output_HTMLHelper($this->_AppUI);
    }

    /*
     * This test makes sure that the right formatting is applied to all of the
     *   individual _name fields within the modules.
     */
    public function testCreateCell_name()
    {
        $this->obj->stageRowData(
                array('project_id' => 1, 'dept_id' => 2, 'message_id' => 3, 'forum_id' => 4)
            );

        // This is the default case used for most modules
        $cell = $this->obj->createCell('project_name', 'project name');
        $this->assertEquals('<td class="_name"><a href="?m=projects&a=view&project_id=1">project name</a></td>', $cell);

        // This handles the department/dept misnaming special case
        $cell = $this->obj->createCell('dept_name', 'department name');
        $this->assertEquals('<td class="_name"><a href="?m=departments&a=view&dept_id=2">department name</a></td>', $cell);

        // This handles the forum module's different path special case
        $cell = $this->obj->createCell('message_name', 'message name');
        $this->assertEquals('<td class="_name"><a href="?m=forums&a=view&message_id=3">message name</a></td>', $cell);

        // This handles the file module's different path special case
        $cell = $this->obj->createCell('forum_name', 'forum name');
        $this->assertEquals('<td class="_name"><a href="?m=forums&a=view&forum_id=4">forum name</a></td>', $cell);
    }

    /*
     * Names come from user input, so markup in them must be printed as text.
     */
    public function testCreateCell_nameIsEscaped()
    {
        $this->obj->stageRowData(array('link_id' => 5));

        $cell = $this->obj->createCell('link_name', '<img src=x onerror=alert(1)> & Jordan\'s');
        $this->assertEquals('<td class="_name"><a href="?m=links&a=view&link_id=5">&lt;img src=x onerror=alert(1)&gt; &amp; Jordan&#039;s</a></td>', $cell);

        $cell = $this->obj->createCell('x_owner', '<b>someone</b>');
        $this->assertEquals('<td class="_owner">&lt;b&gt;someone&lt;/b&gt;</td>', $cell);
    }

    /*
     * An unset reference ('0') or a missing object shows '-', not an empty link.
     */
    public function testCreateCell_objectLinkWithoutObject()
    {
        foreach (array('link_task', 'link_project', 'x_company', 'x_contact', 'x_department') as $field) {
            $suffix = substr($field, strrpos($field, '_'));
            $this->assertEquals('<td class="' . $suffix . '">-</td>', $this->obj->createCell($field, '0'), $field);
            $this->assertEquals('<td class="' . $suffix . '">-</td>', $this->obj->createCell($field, '999999'), $field);
        }
    }

    /*
     * This test makes sure that the lookups against our custom arrays are
     *   applied properly.
     */
    public function testCreateCell_lookups()
    {
        $custom = array(
            'x_category'=> array('one' => 'a',   'two' => 'b'),
            'x_status'=>   array('three' => 'c', 'four' => 'd'),
            'x_type'=>     array('five' => 'e',  'six' => 'f'),
          );

        $cell = $this->obj->createCell('file_type', 'default value', $custom);
        $this->assertEquals('<td class="_type">default value</td>', $cell);
        $cell = $this->obj->createCell('x_category', 'one', $custom);
        $this->assertEquals('<td class="_category">a</td>', $cell);
        $cell = $this->obj->createCell('x_category', 'notthere', $custom);
        $this->assertEquals('<td class="_category"></td>', $cell);
        $cell = $this->obj->createCell('x_status', 'three', $custom);
        $this->assertEquals('<td class="_status">c</td>', $cell);
        $cell = $this->obj->createCell('x_type', 'five', $custom);
        $this->assertEquals('<td class="_type">e</td>', $cell);
    }

    /*
     * This test checks to make sure that these fields pass through without any
     *   formatting or modification applied.
     */
    public function testCreateCell_passthrough()
    {
        // The formatting for _author, _creator, _owner, and _updator are the same.
        $cell = $this->obj->createCell('x_author', 'default value');
        $this->assertEquals('<td class="_author">default value</td>', $cell);
        $cell = $this->obj->createCell('x_owner', 'default value');
        $this->assertEquals('<td class="_owner">default value</td>', $cell);
        $cell = $this->obj->createCell('x_creator', 'default value');
        $this->assertEquals('<td class="_creator">default value</td>', $cell);
        $cell = $this->obj->createCell('x_updator', 'default value');
        $this->assertEquals('<td class="_updator">default value</td>', $cell);

        // The formatting for _count, _duration, and _hours are the same.
        $cell = $this->obj->createCell('x_count', 'default value');
        $this->assertEquals('<td class="_count">default value</td>', $cell);
        $cell = $this->obj->createCell('x_duration', 'default value');
        $this->assertEquals('<td class="_duration">default value </td>', $cell);
        $cell = $this->obj->createCell('x_hours', 'default value');
        $this->assertEquals('<td class="_hours">default value</td>', $cell);
    }

    public function testCreateCell_size()
    {
        $cell = $this->obj->createCell('x_size', 5000);
        $this->assertEquals('<td class="_size">4.88 Kb</td>', $cell);
        $cell = $this->obj->createCell('x_size', 'monkey');
        $this->assertEquals('<td class="_size">0 B</td>', $cell);
    }

    /*
     * This test covers the general purpose fields used throughout the system.
     *   They're not related to any specific module.
     */
    public function testCreateCell_common()
    {
        $cell = $this->obj->createCell('x_budget', 12345.67);
        $this->assertEquals('<td class="_budget">$12,345.67</td>', $cell);

        $cell = $this->obj->createCell('x_url', 'http://web2project.net');
        $this->assertEquals('<td class="_url"><a href="http://web2project.net" target="_new" rel="noopener">http://web2project.net<span class="visually-hidden"> (opens in a new window)</span></a></td>', $cell);

        $cell = $this->obj->createCell('x_email', 'admin@web2project.net');
        $this->assertEquals('<td class="_email"><a href="mailto:admin@web2project.net">admin@web2project.net</a></td>', $cell);

        // The formatting for _complete and _assignment are the same.
        $cell = $this->obj->createCell('x_complete', 37.7);
        $this->assertEquals('<td class="_complete">38%</td>', $cell);
        $cell = $this->obj->createCell('x_assignment', 'xxx');
        $this->assertEquals('<td class="_assignment">0%</td>', $cell);

        $cell = $this->obj->createCell('x_password', 'monkey');
        $this->assertEquals('<td class="_password">(hidden)</td>', $cell);

        $cell = $this->obj->createCell('x_version', 1);
        $this->assertEquals('<td class="_version">1.00</td>', $cell);
        $cell = $this->obj->createCell('x_version', 1.8);
        $this->assertEquals('<td class="_version">1.80</td>', $cell);
        $cell = $this->obj->createCell('x_version', 'monkey');
        $this->assertEquals('<td class="_version">0.00</td>', $cell);

        $cell = $this->obj->createCell('x_priority', '0');
        $this->assertEquals('<td class="_priority"></td>', $cell);
        $cell = $this->obj->createCell('x_priority', 1);
        $this->assertEquals('<td class="_priority"><img src="./style/web2project/images/icons/priority+1.gif" width="13" height="16" alt="Priority: high" /></td>', $cell);
        $cell = $this->obj->createCell('x_priority', -2);
        $this->assertEquals('<td class="_priority"><img src="./style/web2project/images/icons/priority-2.gif" width="13" height="16" alt="Priority: low" /></td>', $cell);

        $cell = $this->obj->createCell('x_description', 'This is a simple test');
        $this->assertEquals('<td class="_description"><div class="w2p-prose">This is a simple test</div></td>', $cell);
        $cell = $this->obj->createCell('x_description', 'This is a url test with http://google.com in the middle');
        $this->assertEquals('<td class="_description"><div class="w2p-prose">This is a url test ' .
                'with <a href="http://google.com" target="_blank" rel="noopener">http://google.com<span class="visually-hidden"> (opens in a new window)</span></a> ' .
                'in the middle</div></td>', $cell);
    }

    public function testCreateCell_dates()
    {
        // The formatting for _birthday and _date are exactly the same
        $cell = $this->obj->createCell('x_birthday', '1776-07-04');
        $this->assertEquals('<td class="_birthday">04/Jul/1776</td>', $cell);
        $cell = $this->obj->createCell('x_date', '1776-07-04');
        $this->assertEquals('<td class="_date">04/Jul/1776</td>', $cell);
        // only '' (and null) skip the cell's class; 0 is a value since PHP 8
        $cell = $this->obj->createCell('x_date', 0);
        $this->assertEquals('<td class="_date">-</td>', $cell);

        $cell = $this->obj->createCell('x_datetime', null);
        $this->assertEquals('<td>-</td>', $cell);
        // The formatting for _created, _datetime, _update, _updated are the same
        $cell = $this->obj->createCell('x_created', '2012-04-01 12:00:00');
        $this->assertEquals('<td class="_created">01/Apr/2012 07:00 am</td>', $cell);
        $cell = $this->obj->createCell('x_update', '2012-04-01 15:00:00');
        $this->assertEquals('<td class="_update">01/Apr/2012 10:00 am</td>', $cell);
        $cell = $this->obj->createCell('x_updated', '2012-04-01 01:00:00');
        $this->assertEquals('<td class="_updated">31/Mar/2012 08:00 pm</td>', $cell);
    }

    /*
     * I really have no clue on how to properly test these cases.. they're
     *   dependent on doing a $object->load() but we don't have dependency
     *   injection so we need to figure something else out.
     */
    /**
     * A late project's actual end date uses the theme's danger colour, an
     * on-time one its success colour, as classes (inline pure red was 4.0:1
     * on white, below WCAG AA).
     */
    public function testCreateCell_actualEndDate()
    {
        $this->obj->stageRowData(array('project_end_date' => '2026-01-10 17:00:00', 'project_actual_end_date' => '2026-01-20 17:00:00', 'project_last_task' => 7));
        $cell = $this->obj->createCell('project_actual', 'x');
        $this->assertStringContainsString('class="w2p-late"', $cell);
        $this->assertStringContainsString('task_id=7', $cell);
        $this->assertStringNotContainsString('style=', $cell);

        $this->obj->stageRowData(array('project_end_date' => '2026-01-30 17:00:00', 'project_actual_end_date' => '2026-01-20 17:00:00', 'project_last_task' => 7));
        $this->assertStringContainsString('class="w2p-on-time"', $this->obj->createCell('project_actual', 'x'));
    }

    /**
     * Columns that name a record link to it by name, escaped; an empty or
     *   unknown id shows '-'
     */
    public function testCreateCell_classes()
    {
        // Departments is inactive in the test database, so the real
        // permissions refuse to load one; CommonSetup puts them back.
        $GLOBALS['acl'] = new w2p_Mocks_Permissions();
        $this->insertRow('companies', array('company_id' => 99921, 'company_name' => 'Cell <Company>'));
        $this->insertRow('projects', array('project_id' => 99922, 'project_company' => 99921, 'project_owner' => 1,
            'project_name' => 'Cell & project', 'project_active' => 1, 'project_status' => 3, 'project_color_identifier' => '336699'));
        $this->insertRow('tasks', array('task_id' => 99923, 'task_project' => 99922, 'task_parent' => 99923,
            'task_name' => 'Cell "task"', 'task_path_enumeration' => '99923'));
        $this->insertRow('departments', array('dept_id' => 99924, 'dept_company' => 99921, 'dept_name' => 'Cell dept', 'dept_parent' => 0, 'dept_owner' => 1));
        $this->insertRow('file_folders', array('file_folder_id' => 99925, 'file_folder_parent' => 0, 'file_folder_name' => 'Cell folder',
            'file_folder_description' => ''));

        try {
            $this->assertStringContainsString('<a href="?m=companies&a=view&company_id=99921">Cell &lt;Company&gt;</a>',
                $this->obj->createCell('project_company', 99921));
            $this->assertStringContainsString('class="_company _name"', $this->obj->createCell('project_company', 99921));
            $this->assertStringContainsString('<a href="?m=tasks&a=view&task_id=99923">Cell &quot;task&quot;</a>',
                $this->obj->createCell('file_task', 99923));
            $project = $this->obj->createCell('file_project', 99922);
            $this->assertStringContainsString('background-color:#336699', $project);
            $this->assertStringContainsString('>Cell &amp; project</a>', $project);
            $this->assertStringContainsString('<a href="?m=departments&a=view&dept_id=99924">Cell dept</a>',
                $this->obj->createCell('contact_department', 99924));
            $this->assertStringContainsString('?m=files&tab=4&folder=99925', $this->obj->createCell('file_folder', 99925));
            $this->assertStringContainsString('Cell folder</a>', $this->obj->createCell('file_folder', 99925));
            $this->assertStringContainsString(' Root</a>', $this->obj->createCell('file_folder', 0));

            $this->obj->stageRowData(array('user_id' => 1));
            $this->assertStringContainsString('<a href="?m=users&a=view&user_id=1">admin</a>', $this->obj->createCell('log_user', 1));

            foreach (array('project_company', 'file_task', 'file_project', 'contact_department') as $field) {
                $this->assertStringContainsString('>-</td>', $this->obj->createCell($field, 0), $field);
                $this->assertStringContainsString('>-</td>', $this->obj->createCell($field, 999999), $field);
            }
        } finally {
            $this->deleteRows('file_folders', 'file_folder_id = 99925');
            $this->deleteRows('departments', 'dept_id = 99924');
            $this->deleteRows('tasks', 'task_id = 99923');
            $this->deleteRows('projects', 'project_id = 99922');
            $this->deleteRows('companies', 'company_id = 99921');
        }
    }

    /**
     * A list shows the same company and owner on many rows: the helper loads
     *   each once, and every row shows the same cell as the first.
     */
    public function testCreateCell_loadsEachObjectOnce(): void
    {
        $this->insertRow('companies', array('company_id' => 99931, 'company_name' => 'Once Co'));

        try {
            $first = $this->obj->createCell('project_company', 99931);
            $owner = $this->obj->createCell('project_owner', 1);
            $before = $this->queriesSoFar();
            for ($row = 0; $row < 5; $row++) {
                $this->assertSame($first, $this->obj->createCell('project_company', 99931));
                $this->assertSame($owner, $this->obj->createCell('project_owner', 1));
            }
            // The one statement between the two counts is the second count.
            $this->assertSame(1, $this->queriesSoFar() - $before);

            $fresh = new w2p_Output_HTMLHelper($this->_AppUI);
            $this->assertSame($first, $fresh->createCell('project_company', 99931));
            $this->assertSame($owner, $fresh->createCell('project_owner', 1));
        } finally {
            $this->deleteRows('companies', 'company_id = 99931');
        }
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
     * The deprecated owner column still names the user, without an
     * undefined $s warning.
     */
    public function testRenderColumn_owner()
    {
        $result = w2p_Output_HTMLHelper::renderColumn($this->_AppUI, 'project_owner', array('project_owner' => 1));

        $this->assertSame('<td nowrap="nowrap">Admin Person</td>', $result);
    }

    public function testRenderContactTableEmpty()
    {
        $result = $this->obj->renderContactTable('companies', array());

        $this->assertEquals('<div class="table-responsive"><table id="contacts-companies_view" class="tbl list"><thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Department</th></tr></thead><tbody><tr><td colspan="4">No data available</td></tr></tbody></table></div>',     $result);
    }

    public function testRenderContactTable()
    {
        $result = $this->obj->renderContactTable('companies',
            array(
                1 => array( 'contact_id' => 1,
                            'contact_name' => 'Tony Stark',
                            'contact_email' => 'iron.man@example.com',
                            'contact_phone' => '1212555IRON')
            ));

        $this->assertEquals('<div class="table-responsive"><table id="contacts-companies_view" class="tbl list"><thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Department</th></tr></thead><tbody><tr><td class="_name"><a href="?m=contacts&a=view&contact_id=1">Tony Stark</a></td><td class="_email"><a href="mailto:iron.man@example.com">iron.man@example.com</a></td><td class="_phone">1212555IRON</td><td>-</td></tr></tbody></table></div>',     $result);
    }
}

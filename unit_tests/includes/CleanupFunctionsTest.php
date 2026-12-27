<?php
/**
 * Class for testing cleanup_functions functionality
 *
 * PHP version 5
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @author     D. Keith Casey, Jr.<caseydk@users.sourceforge.net>
 * @category   main_functions
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 * @link       http://www.web2project.net
 */

class CleanupFunctionsTest extends \PHPUnit\Framework\TestCase
{
    /** @var w2p_Core_CAppUI */
    protected $_AppUI;

    protected function setUp(): void
    {
        parent::setUp();

        global $AppUI;
        $this->_AppUI  = $AppUI;
    }

    /**
     * Tests generating options for a department selection list.
     */
    public function testGetDepartmentSelectionListIDOnly()
    {
        global $departments_count;
        $departments_count = 0;

        $options = getDepartmentSelectionList(1);

        if ($this->_AppUI->isActiveModule('departments')) {
            $this->assertEquals('<option value="1">Department 1</option>', $options);
        } else {
            $this->assertEquals('', $options);
        }
    }

    /**
     * Tests generating options for a department selection list with some checked
     */
    public function testGetDepartmentSelectionListCheckedArray()
    {
        global $departments_count;
        $departments_count = 0;
        $checked = array(1);

        $options = getDepartmentSelectionList(1, $checked);

        if ($this->_AppUI->isActiveModule('departments')) {
            $this->assertEquals('<option value="1" selected="selected">Department 1</option>', $options);
        } else {
            $this->assertEquals('', $options);
        }
    }

    /**
     * Tests generating options for a department selection list with a dept parent passed
     */
    public function testGetDepartmentSelectionListDeptParent()
    {
        global $departments_count;
        $departments_count = 0;

        $options = getDepartmentSelectionList(1, array(), 1);

        $this->assertEquals('', $options);
    }

    /**
     * Tests generating options for a department selection list with
     * set spaces in front to the option
     */
    public function testGetDepartmentSelectionListSpaces()
    {
        global $departments_count;
        $departments_count = 0;

        $options = getDepartmentSelectionList(1, array(), 0, 1);

        if ($this->_AppUI->isActiveModule('departments')) {
            $this->assertEquals('<option value="1">&nbsp;Department 1</option>', $options);
        } else {
            $this->assertEquals('', $options);
        }

        $options = getDepartmentSelectionList(1, array(), 0, 5);

        if ($this->_AppUI->isActiveModule('departments')) {
            $this->assertEquals('<option value="1">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Department 1</option>', $options);
        } else {
            $this->assertEquals('', $options);
        }
    }

    /**
     * arraySelect() takes its list by value, so an expression can be passed,
     * and compares keys as strings (#554).
     */
    public function testArraySelectAcceptsExpressionsAndNullSelected()
    {
        $html = arraySelect(array_merge(array('' => 'None'), array(5 => 'Five')), 'x', '', null);
        $this->assertStringContainsString('<option value="" selected="selected">None</option>', $html);
        $this->assertStringContainsString('<option value="0">Five</option>', $html);

        $html = arraySelect(array(0 => 'Zero', 1 => 'One', '1a' => 'Odd'), 'x', '', '1');
        $this->assertStringContainsString('<option value="1" selected="selected">One</option>', $html);
        $this->assertStringNotContainsString('<option value="0" selected', $html);
        $this->assertStringNotContainsString('<option value="1a" selected', $html);
    }

    /**
     * The Users list's letter filter (stub) and the preferences key are
     * quoted, not pasted into the SQL.
     */
    public function testUserStubAndPreferenceNameAreQuoted()
    {
        $sql = getUsers("A' OR '1'='1")->prepare();
        $this->assertStringContainsString("LIKE 'A\\' OR \\'1\\'=\\'1%'", $sql);

        $users = w2PgetUsersList("zz' OR '1'='1");
        $this->assertSame(array(), $users);

        $pref = new w2p_System_Preferences();
        $pref->pref_user = 0;
        $pref->pref_name = "NOSUCHPREF' OR '1'='1";
        $this->assertNull($pref->delete());

        $q = new w2p_Database_Query();
        $q->addTable('user_preferences');
        $q->addQuery('COUNT(*)');
        $q->addWhere('pref_user = 0');
        $this->assertGreaterThan(0, (int) $q->loadResult());
    }

    /**
     * Tooltips are plain text in a title attribute: markup in the tip
     * becomes lines, names stay literal and everything is escaped.
     */
    public function testToolTipIsPlainEscapedText()
    {
        $tip = '<dl><dt>Type</dt><dd>Meeting</dd><dt>Note</dt><dd>' . htmlspecialchars('a "quoted" <b>note</b>') . '</dd></dl>';
        $html = w2PtoolTip('O\'Brien <img src=x onerror=alert(1)>', $tip, true);

        $this->assertSame('<span title="O&#039;Brien &lt;img src=x onerror=alert(1)&gt;&#10;Type: Meeting&#10;Note: a &quot;quoted&quot; &lt;b&gt;note&lt;/b&gt;">', $html);
        $this->assertSame('<span id="x" title="Edit This&#10;click to edit">', w2PtoolTip('edit this', 'Click to edit', false, 'x'));
        // one line, so it can sit inside a JavaScript string
        $this->assertStringNotContainsString("\n", w2PtoolTip('add tasks panel', 'click here to add a description<br />click again to collapse it.'));
    }

    /**
     * Forum titles and bodies are escaped on output, whether the row holds
     * plain text or entity-encoded text (#533).
     */
    public function testBestColorPicksTheHigherContrast()
    {
        $this->assertSame('#ffffff', bestColor('000000'));
        $this->assertSame('#000000', bestColor('FFFFFF'));
        // mid tones: white was 3.8:1 on #CC6633 and 3.3:1 on #3399FF
        $this->assertSame('#000000', bestColor('CC6633'));
        $this->assertSame('#000000', bestColor('#3399ff'));
        $this->assertSame('#ffffff', bestColor('3366CC'));
        $this->assertSame('#ffffff', bestColor('#036'));
        // not a colour: the light colour, as before
        $this->assertSame('#ffffff', bestColor(''));
        $this->assertSame('#ffffff', bestColor('nonsense'));
        // custom colours: the Gantt chart asks for the bar colour or black on white
        $this->assertSame('#000000', bestColor('#ffffff', '#CC6633', '#000000'));
        $this->assertEqualsWithDelta(1.0, w2PrelativeLuminance('fff'), 0.0001);
        $this->assertNull(w2PrelativeLuminance('12345'));
    }

    public function testShowImageAltText()
    {
        // alt given: used, and escaped once
        $this->assertStringContainsString('alt="Previous &amp; next"', w2PshowImage('prev.gif', 16, 16, 'Previous &amp; next'));
        $this->assertStringContainsString('alt="O&#039;Brien &lt;x&gt;"', w2PshowImage('prev.gif', 16, 16, "O'Brien <x>"));
        // only a title: it is the text alternative too
        $this->assertStringContainsString('alt="edit"', w2PshowImage('icons/pencil.gif', 16, 16, '', 'edit'));
        // neither: decorative
        $this->assertStringContainsString('alt=""', w2PshowImage('icons/pencil.gif', 16, 16));
    }

    public function testForumTextAndBodyAreEscaped()
    {
        $bbparser = new HTML_BBCodeParser();

        $raw = "<script>alert(1)</script> Café & co\n[b]bold[/b] [url=http://example.com/?a=1&b=2]link[/url] <img src=x onerror=alert(2)>";
        $encoded = htmlentities($raw, ENT_QUOTES, 'UTF-8');

        foreach (array($raw, $encoded) as $text) {
            $html = w2PforumBody($text, $bbparser);
            $this->assertStringNotContainsString('<script', $html);
            $this->assertStringNotContainsString('<img', $html);
            $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
            $this->assertStringContainsString('Café &amp; co<br />', $html);
            $this->assertStringContainsString('<strong>bold</strong>', $html);
            $this->assertStringContainsString('<a href="http://example.com/?a=1&amp;b=2">link</a>', $html);
        }
        $this->assertSame(w2PforumBody($raw, $bbparser), w2PforumBody($encoded, $bbparser));
        $this->assertStringNotContainsString('<br />', w2PforumBody($raw, $bbparser, false));

        $this->assertSame('Re: &lt;b&gt; &amp; &quot;co&quot;', w2PforumText('Re: <b> & "co"'));
        $this->assertSame('Re: &lt;b&gt; &amp; &quot;co&quot;', w2PforumText('Re: &lt;b&gt; &amp; &quot;co&quot;'));
    }

    /**
     * NULL, empty and zero task dates are missing (RC2 test pass: a task with
     *  a NULL end date, as migrations 056 and 070 leave them, hung the Gantt).
     */
    public function testGanttDateMissing()
    {
        foreach (array(null, '', '  ', '0000-00-00', '0000-00-00 00:00:00') as $date) {
            $this->assertTrue(__gantt_date_missing($date), var_export($date, true));
        }
        $this->assertFalse(__gantt_date_missing('2012-05-01 09:00:00'));
    }

    public function testGanttTaskDatesFilledWhenMissing()
    {
        $row = array('task_start_date' => '2012-05-01 09:00:00', 'task_end_date' => null,
            'task_duration' => 3, 'task_duration_type' => 24);
        $this->assertSame('20120504', __extract_from_projects_gantt4($row));

        $row['task_end_date'] = '';
        $this->assertSame('20120504', __extract_from_projects_gantt4($row));

        $row = array('task_start_date' => null, 'task_end_date' => '2012-06-01 17:00:00',
            'task_duration' => 0, 'task_duration_type' => 1);
        $this->assertSame('2012-06-01 17:00:00', __extract_from_projects_gantt3($row));

        $row = array('task_start_date' => null, 'task_end_date' => null,
            'task_duration' => 5, 'task_duration_type' => 24);
        // FMT_TIMESTAMP_DATE (Ymd), as for zero dates
        $today = date('Ymd');
        $this->assertSame($today, __extract_from_projects_gantt3($row));
        $this->assertSame($today, __extract_from_projects_gantt4($row));

        $row = array('task_start_date' => '2012-05-01 09:00:00', 'task_end_date' => '2012-05-09 17:00:00');
        $this->assertSame('2012-05-01 09:00:00', __extract_from_projects_gantt3($row));
        $this->assertSame('2012-05-09 17:00:00', __extract_from_projects_gantt4($row));
    }

    public static function durations(): array
    {
        return array(
            'an hour and a half'  => array('1:30', 5400),
            'padded'              => array('01:30', 5400),
            'more than a day'     => array('25:00', 90000),
            'negative'            => array('-1:30', -5400),
            'negative minutes'    => array('-0:15', -900),
            'hours only'          => array('8', 28800),
            'spaces'              => array(' 2:05 ', 7500),
        );
    }

    /**
     * HM2seconds() reads what seconds2HM() writes. Its range checks
     *   (> 23 && < 0) could never be true and are gone; "-1:30" gave -1800
     *   and "8" an "Undefined array key" warning.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('durations')]
    public function testHM2seconds($HM, $seconds)
    {
        $this->assertSame($seconds, HM2seconds($HM));
    }

    public function testHM2secondsReadsWhatSeconds2HMWrites()
    {
        foreach (array(0, 60, 5400, 90000, -900, -5400) as $seconds) {
            $this->assertSame($seconds, HM2seconds(seconds2HM($seconds)), seconds2HM($seconds));
        }
    }

    /**
     * A System Lookup Value whose key no longer exists shows an empty key
     *   cell. "(string) $keys[$key] ?? ''" cast before the "??", so the
     *   fallback never applied and the row raised "Undefined array key".
     */
    public function testShowRowWithAKeyThatIsGone(): void
    {
        global $canEdit, $sysval_id, $keys, $fixedSysVals;
        $canEdit = true;
        $sysval_id = '';
        $keys = array(1 => 'SelectList');
        $fixedSysVals = array();

        $warnings = array();
        set_error_handler(function ($errno, $errstr) use (&$warnings) {
            $warnings[] = $errstr;
            return true;
        });
        try {
            $known = showRow('1', 1, 'ProjectStatus', '0|Not Defined');
            $gone = showRow('2', 99, 'OldList', '0|None');
        } finally {
            restore_error_handler();
        }

        $this->assertSame(array(), $warnings);
        $this->assertStringContainsString('<td valign="top">SelectList</td>', $known);
        $this->assertStringContainsString('<td valign="top"></td><td valign="top">OldList</td>', $gone);
    }
}

<?php
/**
 * Class for testing main_functions functionality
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

class MainFunctionsTest extends \PHPUnit\Framework\TestCase
{
	public function testW2PgetParam()
	{
		$params = array('m' => 'projects', 'a' => 'view', 'v' => '<script>alert</script>', 
				'html' => '<div onclick="doSomething()">asdf</div>', '<script>' => 'Something Nasty',
                'key' => array(1,2,3));

        $this->assertEquals('', w2PgetParam($params, 'NotGonnaBeThere'));

        $this->assertEquals('Some Default', w2PgetParam($params, 'NotGonnaBeThere', 'Some Default'));


        $this->assertEquals('alert', w2PgetParam($params, 'v'));

        $this->assertEquals('asdf', w2PgetParam($params, 'html'));

        $this->assertEquals('Some Default', w2PgetParam($params, '<script>', 'Some Default'));

        $this->assertEquals(array(1,2,3), w2PgetParam($params, 'key', array()));

        $this->assertEquals(array(), w2PgetParam($params, 'not-there', array()));
	}

    public function testArrayMerge()
    {
        $array1 = array('a', 'b', 'c', 4 => 'd', 5 => 'e');
        $array2 = array('z', 6 => 'y', 7 => 'x', 4 => 'w', 5 => 'v');
        $newArray = arrayMerge($array1, $array2);

        $this->assertEquals('b', $newArray[1]);        //    Tests no overwrite
        $this->assertEquals('w', $newArray[4]);        //    Tests explicit overwrite
        $this->assertEquals('z', $newArray[0]);        //    Tests conincidental overwrite
    }
    public function testW2PgetConfig()
    {
        global $w2Pconfig;

        $this->assertEquals('web2project.net', w2PgetConfig('site_domain'));
        $this->assertEquals(null, w2PgetConfig('NotGonnaBeThere'));
        $this->assertEquals('Some Default', w2PgetConfig('NotGonnaBeThere', 'Some Default'));
    }

    public function testFilterCurrency()
    {
        $this->assertEquals('123456789', filterCurrency('123456789'));

        $this->assertEquals('1234567.89', filterCurrency('1234567,89'));
        $this->assertEquals('1234567.89', filterCurrency('1.234.567,89'));

        $this->assertEquals('1234567.89', filterCurrency('1234567.89'));
        $this->assertEquals('1234567.89', filterCurrency('1,234,567.89'));
    }

    public function testConvert2days()
    {
        $hours = 1;
        $this->assertEquals(0.125, convert2days($hours, 0));

        $hoursIndicator = 1;
        $hours = 8;
        $this->assertEquals(1, convert2days($hours, $hoursIndicator));

        $dayIndicator = 24;
        $days = 1;
        $this->assertEquals(1, convert2days($days, $dayIndicator));
    }

    public function test__autoload()
    {
        $this->assertTrue(class_exists('CProject'));
        $search = new CSmartSearch();
        $this->assertTrue(class_exists('CSmartSearch'));
    }

    /**
    * Tests the proper creation of a link
    */
    public function test_w2p_url()
    {
        $target = '<a href="http://web2project.net" target="_new" rel="noopener">http://web2project.net<span class="visually-hidden"> (opens in a new window)</span></a>';
        $linkText = w2p_url('http://web2project.net');
        $this->assertEquals($target, $linkText);

        $target = '';
        $linkText = w2p_url('');
        $this->assertEquals($target, $linkText);

        $target = '<a href="http://web2project.net" target="_new" rel="noopener">web2project<span class="visually-hidden"> (opens in a new window)</span></a>';
        $linkText = w2p_url('http://web2project.net', 'web2project');
        $this->assertEquals($target, $linkText);
    }

    /**
    * Tests the proper creation of an email link
    */
    public function test_w2p_email()
    {
        $target = '<a href="mailto:test@test.com">test@test.com</a>';
        $linkText = w2p_email('test@test.com');
        $this->assertEquals($target, $linkText);

        $target = '';
        $linkText = w2p_email('');
        $this->assertEquals($target, $linkText);

        $target = '<a href="mailto:test@test.com">web2project</a>';
        $linkText = w2p_email('test@test.com', 'web2project');
        $this->assertEquals($target, $linkText);
    }

    public function test_w2p_check_email()
    {
        $this->assertEquals('tests@web2project.net', w2p_check_email('tests@web2project.net'));
        $this->assertEquals('tests@bugs.web2project.net', w2p_check_email('tests@bugs.web2project.net'));

        $this->assertFalse(w2p_check_email('@web2project.net'));
        $this->assertFalse(w2p_check_email('testsweb2project.net'));
        $this->assertFalse(w2p_check_email('tests@web2project'));
        $this->assertFalse(w2p_check_email('tests@'));
        $this->assertFalse(w2p_check_email('tests@.net'));
    }

    /**
    * Tests the proper creation of an email link
    */
    public function test_w2p_textarea()
    {
        $target = '';
        $linkText = w2p_textarea('');
        $this->assertEquals($target, $linkText);

        $target = 'Have you seen this - <a href="http://web2project.net" target="_blank" rel="noopener">http://web2project.net<span class="visually-hidden"> (opens in a new window)</span></a> ?';
        $linkText = w2p_textarea('Have you seen this - http://web2project.net ?');
        $this->assertEquals($target, $linkText);

        $target = '<a href="http://web2project.net" target="_blank" rel="noopener">http://web2project.net<span class="visually-hidden"> (opens in a new window)</span></a> is a fork of <a href="http://dotproject.net" target="_blank" rel="noopener">http://dotproject.net<span class="visually-hidden"> (opens in a new window)</span></a>';
        $linkText = w2p_textarea('http://web2project.net is a fork of http://dotproject.net');
        $this->assertEquals($target, $linkText);

        $target = '<a href="http://web2project.net" target="_blank" rel="noopener">http://web2project.net<span class="visually-hidden"> (opens in a new window)</span></a> is a great site';
        $linkText = w2p_textarea('http://web2project.net is a great site');
        $this->assertEquals($target, $linkText);

        $target = 'Please check out <a href="http://web2project.net" target="_blank" rel="noopener">http://web2project.net<span class="visually-hidden"> (opens in a new window)</span></a>';
        $linkText = w2p_textarea('Please check out http://web2project.net');
        $this->assertEquals($target, $linkText);
    }

    /**
     * A link that opens a new window says so, for screen readers only.
     */
    public function test_w2p_new_window_note()
    {
        $this->assertEquals('<span class="visually-hidden"> (opens in a new window)</span>', w2p_new_window_note());
    }

    /**
     * Abbreviated column titles get their full word (WCAG 3.1.4); others
     * are only translated.
     */
    public function test_w2p_column_title()
    {
        $this->assertEquals('Task Name', w2p_column_title('Task Name'));
        $this->assertEquals('<abbr title="Priority" aria-hidden="true">P</abbr><span class="visually-hidden">Priority</span>',
            w2p_column_title('P'));
        $this->assertEquals('<abbr title="User specific Task Priority" aria-hidden="true">U</abbr>' .
            '<span class="visually-hidden">User specific Task Priority</span>', w2p_column_title('U'));
        $this->assertEquals('<abbr title="Reference" aria-hidden="true">Ref</abbr><span class="visually-hidden">Reference</span>',
            w2p_column_title('Ref'));
    }

    public function test_w2p_pluralize()
    {
        $this->assertEquals('projects',  w2p_pluralize('project'));
        $this->assertEquals('links',     w2p_pluralize('link'));
        $this->assertEquals('companies', w2p_pluralize('company'));
        $this->assertEquals('holidays',  w2p_pluralize('holiday'));
        $this->assertEquals('todos',     w2p_pluralize('todo'));
    }

    public function test_w2Psgn()
    {
        $this->assertEquals(-1, w2Psgn(-56.2));
        $this->assertEquals( 0, w2Psgn(0));
        $this->assertEquals( 1, w2Psgn(0.01));
    }

    public function test_w2pFindTaskComplete()
    {
        $empty   = null;    //we don't care what this value is
        $past    = date('Y-m-d', strtotime('-1 week'));
        $future  = date('Y-m-d', strtotime('+1 week'));

        $this->assertEquals('done',       w2pFindTaskComplete($empty,  $empty,  100));
        $this->assertEquals('',           w2pFindTaskComplete($future, $empty,  0));
        $this->assertEquals('active',     w2pFindTaskComplete($past,   $future, 50));
        $this->assertEquals('notstarted', w2pFindTaskComplete($past,   $future, 0));
        $this->assertEquals('late',       w2pFindTaskComplete($past,   $empty,  0));
    }

    public function test_notifyNewExternalUser()
    {
        $emailUtility = $this->getMockBuilder(w2p_Utilities_Mail::class)
                             ->onlyMethods(array('Send', 'Body', 'Subject'))
                             ->getMock();
        $emailUtility->expects($this->once())
                     ->method('Subject')
                     ->with($this->stringContains('New Account Created'));
        $emailUtility->expects($this->once())
                     ->method('Body')
                     ->with($this->stringContains('logname'));
        $emailUtility->expects($this->once())
                     ->method('Send');

        notifyNewExternalUser('test@test.com', 'username', 'logname', 'logpwd', $emailUtility);
    }

    public function test_notifyNewUser()
    {
        $emailUtility = $this->getMockBuilder(w2p_Utilities_Mail::class)
                             ->onlyMethods(array('Send', 'Body', 'Subject'))
                             ->getMock();
        $emailUtility->expects($this->once())
                     ->method('Subject')
                     ->with($this->stringContains('New Account Created'));
        $emailUtility->expects($this->once())
                     ->method('Body')
                     ->with($this->stringContains('username'));
        $emailUtility->expects($this->once())
                     ->method('Send');

        notifyNewUser('test@test.com', 'username', $emailUtility);
    }

    public function test_getAuth()
    {
        $object = getAuth('sql');
        $this->assertInstanceOf('w2p_Authenticators_SQL', $object);

        $object = getAuth('ldap');
        $this->assertInstanceOf('w2p_Authenticators_LDAP', $object);

        $object = getAuth('something else');
        $this->assertInstanceOf('w2p_Authenticators_SQL', $object);
    }

    public function testSafeOrderBy()
    {
        $this->assertEquals('company_name', w2PsafeOrderBy('company_name', 'x'));
        $this->assertEquals('p.project_name DESC', w2PsafeOrderBy('p.project_name DESC', 'x'));
        $this->assertEquals('x', w2PsafeOrderBy('company_name, (SELECT 1)', 'x'));
        $this->assertEquals('x', w2PsafeOrderBy("1; DROP TABLE users", 'x'));
        $this->assertEquals('x', w2PsafeOrderBy(null, 'x'));
        $this->assertEquals('x', w2PsafeOrderBy(array('a'), 'x'));
    }

    public function testValidTimezone()
    {
        $this->assertEquals('America/Halifax', w2PvalidTimezone('America/Halifax'));
        $this->assertEquals('Europe/Paris', w2PvalidTimezone('Halifax', 'Europe/Paris'));
        $this->assertEquals(w2PvalidTimezone(w2PgetConfig('system_timezone')), w2PvalidTimezone(''));
        $this->assertEquals(w2PvalidTimezone(w2PgetConfig('system_timezone')), w2PvalidTimezone(null));
        $this->assertEquals(w2PvalidTimezone(w2PgetConfig('system_timezone')), w2PvalidTimezone('US/Atlantic'));

        global $AppUI;
        $saved = $AppUI->user_prefs['TIMEZONE'] ?? null;
        $AppUI->user_prefs['TIMEZONE'] = '';
        $this->assertNotEquals('', $AppUI->getPref('TIMEZONE'));
        $AppUI->user_prefs['TIMEZONE'] = 'Nowhere/Special';
        $this->assertEquals(w2PvalidTimezone(''), $AppUI->getPref('TIMEZONE'));
        $AppUI->user_prefs['TIMEZONE'] = $saved;
    }

    /**
     * Download names from stored data: a safe quoted ASCII fallback, and
     *   the full name in filename*.
     */
    public function testContentDisposition()
    {
        $this->assertSame(
            'Content-Disposition: attachment; filename="JoSmith.vcf"; filename*=UTF-8\'\'JoSmith.vcf',
            w2p_content_disposition('JoSmith.vcf'));
        $this->assertSame(
            'Content-Disposition: attachment; filename="A_B_C_.vcf"; filename*=UTF-8\'\'A%20B%3BC%22.vcf',
            w2p_content_disposition('A B;C".vcf'));
        $this->assertSame(
            'Content-Disposition: attachment; filename="Ren_Mu_ller.vcf"; filename*=UTF-8\'\'Ren%C3%A9Mu%CC%88ller.vcf',
            w2p_content_disposition("Ren\u{e9}Mu\u{308}ller.vcf"));
        $this->assertSame(
            'Content-Disposition: attachment; filename="download.vcf"; filename*=UTF-8\'\'.vcf',
            w2p_content_disposition('.vcf'));
        $this->assertStringNotContainsString("\n", w2p_content_disposition("a\r\nSet-Cookie: x=1.vcf"));
    }

    public function testSafeIdentifier(): void
    {
        $this->assertSame('task_id', w2PsafeIdentifier('task_id'));
        $this->assertSame('t.task_id', w2PsafeIdentifier('t.task_id'));
        foreach (array('task_id = 1', 'task_id;', '1task', 'a.b.c', '', null, 3, array('x'), 'name`') as $bad) {
            $this->assertSame('', w2PsafeIdentifier($bad));
        }
        $this->assertSame('project_name', w2PsafeIdentifier('x OR 1=1', 'project_name'));
    }

    public function testSqlDateTime(): void
    {
        $q = new w2p_Database_Query();
        $this->assertSame("'2031-05-01 10:00:00'", w2PsqlDateTime($q, '2031-05-01 10:00:00'));
        $this->assertSame("'2031-05-01 10:00:00'", w2PsqlDateTime($q, "'2031-05-01 10:00:00'"));
        $this->assertSame("'2031-05-01'", w2PsqlDateTime($q, '2031-05-01'));
        $this->assertSame("'2031-05-01 10:00:00'", w2PsqlDateTime($q, new w2p_Utilities_Date('2031-05-01 10:00:00')));
        foreach (array("2031-05-01' OR '1'='1", '2031-02-30', '20310501', '', null, 5, array()) as $bad) {
            $this->assertSame('', w2PsqlDateTime($q, $bad));
        }
    }
}

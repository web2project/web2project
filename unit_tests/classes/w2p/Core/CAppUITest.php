<?php
/**
 * Class for testing AppUI functionality
 *
 * PHP version 5
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @author     D. Keith Casey, Jr.<caseydk@users.sourceforge.net>
 * @category   w2p_Core_CAppUI
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 * @link       http://www.web2project.net
 */

class w2p_Core_CAppUITest extends CommonSetup
{

    /**
     * Tests the attributes of a new AppUI object
     */
    public function testNewAppUIAttributes()
    {
        global $w2Pconfig;

        $AppUI = $this->_AppUI;

        $this->assertInstanceOf('w2p_Core_CAppUI',          $AppUI);
        $this->assertTrue(property_exists($AppUI, 'state'),            'AppUI should have state property');
        $this->assertTrue(property_exists($AppUI, 'user_id'),          'AppUI should have user_id property');
        $this->assertTrue(property_exists($AppUI, 'user_first_name'),  'AppUI should have user_first_name property');
        $this->assertTrue(property_exists($AppUI, 'user_last_name'),   'AppUI should have user_last_name property');
        $this->assertTrue(property_exists($AppUI, 'user_company'),     'AppUI should have user_company property');
        $this->assertTrue(property_exists($AppUI, 'user_department'),  'AppUI should have user_department property');
        $this->assertTrue(property_exists($AppUI, 'user_email'),       'AppUI should have user_email property');
        $this->assertTrue(property_exists($AppUI, 'user_type'),        'AppUI should have user_type property');
        $this->assertTrue(property_exists($AppUI, 'user_prefs'),       'AppUI should have user_prefs property');
        $this->assertTrue(property_exists($AppUI, 'day_selected'),     'AppUI should have day_selected property');
        $this->assertTrue(property_exists($AppUI, 'user_locale'),      'AppUI should have user_locale property');
        $this->assertTrue(property_exists($AppUI, 'user_lang'),        'AppUI should have user_lang property');
        $this->assertTrue(property_exists($AppUI, 'base_locale'),      'AppUI should have base_locale property');
        $this->assertTrue(property_exists($AppUI, 'msg'),              'AppUI should have msg property');
        $this->assertTrue(property_exists($AppUI, 'msgNo'),            'AppUI should have msgNo property');
        $this->assertTrue(property_exists($AppUI, 'defaultRedirect'),  'AppUI should have defaultRedirect property');
        $this->assertTrue(property_exists($AppUI, 'cfg'),              'AppUI should have cfg property');
        $this->assertTrue(property_exists($AppUI, 'version_major'),    'AppUI should have version_major property');
        $this->assertTrue(property_exists($AppUI, 'version_minor'),    'AppUI should have version_minor property');
        $this->assertTrue(property_exists($AppUI, 'version_patch'),    'AppUI should have version_patch property');
        $this->assertTrue(property_exists($AppUI, 'version_string'),   'AppUI should have version_string property');
        $this->assertTrue(property_exists($AppUI, 'last_insert_id'),   'AppUI should have last_insert_id property');
        $this->assertTrue(property_exists($AppUI, 'user_style'),       'AppUI should have user_style property');
        $this->assertTrue(property_exists($AppUI, 'long_date_format'), 'AppUI should have long_date_format property');
        $this->assertTrue(property_exists($AppUI, 'objStore'),         'AppUI should have objStore property');
        $this->assertTrue(property_exists($AppUI, 'project_id'),       'AppUI should have project_id property');
    }

    /**
     * Tests the value of the attributes of a new AppUI object
     */
    public function testNewAppUIAttributeValues()
    {
        global $w2Pconfig;

        $AppUI = new w2p_Core_CAppUI();

        $user_lang = array (
            0 => 'en_US.utf-8',
            1 => 'en_US',
            2 => 'en_US',
            3 => 'en',
        );

        $cfg = array(
            'locale_warn' => '',
        );

        $this->assertEquals(array(),    $AppUI->state);
        $this->assertEquals(-1,         $AppUI->user_id);
        $this->assertEquals('',         $AppUI->user_first_name);
        $this->assertEquals('',         $AppUI->user_last_name);
        $this->assertEquals(0,          $AppUI->user_company);
        $this->assertEquals(0,          $AppUI->user_department);
        $this->assertEquals('',         $AppUI->user_email);
        $this->assertEquals(0,          $AppUI->user_type);
        $this->assertEquals(array(),    $AppUI->user_prefs);
        $this->assertEquals('',         $AppUI->day_selected);
        $this->assertEquals('en',       $AppUI->user_locale);
        $this->assertEquals($user_lang, $AppUI->user_lang);
        $this->assertEquals('en',       $AppUI->base_locale);
        $this->assertEquals('',         $AppUI->msg);
        $this->assertEquals('',         $AppUI->msgNo);
        $this->assertEquals('',         $AppUI->defaultRedirect);
        $this->assertEquals($cfg,       $AppUI->cfg);
        $this->assertEquals('',         $AppUI->version_major);
        $this->assertEquals('',         $AppUI->version_minor);
        $this->assertEquals('',         $AppUI->version_patch);
        $this->assertEquals('',         $AppUI->version_string);
        $this->assertEquals('',         $AppUI->last_insert_id);
        $this->assertEquals('',         $AppUI->user_style);
        $this->assertEquals('',         $AppUI->long_date_format);
        // Use reflection to read private/protected property
        $reflection = new \ReflectionClass($AppUI);
        $property = $reflection->getProperty('objStore');
        $property->setAccessible(true);
        $this->assertEquals('',         $property->getValue($AppUI));
        $this->assertEquals(0,          $AppUI->project_id);
    }


    /**
     * Test the translation function
     */
    public function test__()
    {
        $AppUI = $this->_AppUI;
        global $w2Pconfig;

        $w2Pconfig['locale_warn'] = false;
        $this->assertEquals('Company',        $AppUI->__('Company'));
        $this->assertEquals('NoGonnaBeThere', $AppUI->__('NoGonnaBeThere'));

        /* Turn on 'untranslatable' warning */
        $w2Pconfig['locale_warn'] = true;
        // CommonSetup loads the English translations, so only strings missing
        // from them get the marker
        $this->assertEquals('Projects', $AppUI->__('Projects'));
        $this->assertEquals('Not A Real Key^', $AppUI->__('Not A Real Key'));

        /* Change to another language and reload tranlations */
        $AppUI->user_locale = 'es';
        require W2P_BASE_DIR . '/locales/core.php';
        $this->assertEquals('Proyectos',      $AppUI->__('Projects'));
        $this->assertEquals('Ciudad',         $AppUI->__('City'));
        $this->assertEquals('StillNotThere^', $AppUI->__('StillNotThere'));

        /* Change back to English and reload tranlations */
        $AppUI->user_locale = 'en';
        require W2P_BASE_DIR . '/locales/core.php';
        $this->assertEquals('Projects',        $AppUI->__('Projects'));
        $this->assertEquals('NoGonnaBeThere^', $AppUI->__('NoGonnaBeThere'));
    }

    /**
     * Tests getting a preference
     */
    public function testGetPref()
    {
        $AppUI = $this->_AppUI;

        $this->assertEquals('en_US', $AppUI->getPref('LOCALE'));
        $this->assertEquals('',   $AppUI->getPref('NotGonnaBeThere'));
    }

    public function testForUserLoadsAContextWithoutLoginSideEffects()
    {
        global $AppUI;

        $originalAppUI = $AppUI;
        $originalAcl = $GLOBALS['acl'];
        $hadSession = array_key_exists('_SESSION', $GLOBALS);
        $session = $GLOBALS['_SESSION'] ?? null;
        $hadLocaleCharset = array_key_exists('locale_char_set', $GLOBALS);
        $localeCharset = $GLOBALS['locale_char_set'] ?? null;
        $accessLogCount = $this->userAccessLogCount(1);

        $context = w2p_Core_CAppUI::forUser(1, 'UTC');

        $this->assertInstanceOf(w2p_Core_CAppUI::class, $context);
        $this->assertNotSame($originalAppUI, $context);
        $this->assertSame(1, (int) $context->user_id);
        $this->assertSame('active', $context->user_status);
        $this->assertSame((new CUser())->isAuthenticationStateSchemaAvailable(), $context->user_auth_state_available);
        $this->assertGreaterThanOrEqual(0, (int) $context->user_auth_epoch);
        $this->assertNotEmpty($context->user_prefs);
        $this->assertSame('UTC', $context->getPref('TIMEZONE'));
        $this->assertSame($originalAppUI, $AppUI);
        $this->assertSame($originalAcl, $GLOBALS['acl']);
        $this->assertSame($hadSession, array_key_exists('_SESSION', $GLOBALS));
        $this->assertSame($session, $GLOBALS['_SESSION'] ?? null);
        $this->assertSame($hadLocaleCharset, array_key_exists('locale_char_set', $GLOBALS));
        $this->assertSame($localeCharset, $GLOBALS['locale_char_set'] ?? null);
        $this->assertSame($accessLogCount, $this->userAccessLogCount(1));
    }

    public function testForUserRejectsAnUnknownUser()
    {
        $this->expectException(\Web2project\Exceptions\NotFound::class);

        w2p_Core_CAppUI::forUser(99999999);
    }

    private function userAccessLogCount(int $userId): int
    {
        $q = new w2p_Database_Query();
        $q->addTable('user_access_log');
        $q->addQuery('COUNT(*)');
        $q->addWhere('user_id = ' . $userId);

        return (int) $q->loadResult();
    }

    /**
     * Tests setting a preference
     */
    public function testSetPref()
    {
        $AppUI = $this->_AppUI;

        $this->assertEquals('en_US',     $AppUI->getPref('LOCALE'));
        $AppUI->setPref('AddingThis', 'Monkey');
        $this->assertEquals('Monkey', $AppUI->getPref('AddingThis'));
    }

    /**
     * Test setting the global state
     */
    public function testSetState()
    {
        $AppUI = $this->_AppUI;

        $AppUI->setState('testSetState',    'someValue');
        $this->assertEquals('someValue',    $AppUI->getState('testSetState'));
        $AppUI->setState('testSetState',    'anotherValue');
        $this->assertEquals('anotherValue', $AppUI->getState('testSetState'));
    }

    /**
     * Tests processing the tab state
     */
    public function testProcessTabState()
    {
        $AppUI = $this->_AppUI;

        $myArray = array('existingKey' => 13, 'existingKey2' => 42);

        $AppUI->processIntState('testProcessState', null,     'existingKey', 9);
        $this->assertEquals(9, $AppUI->getState('testProcessState'));

        $AppUI->processIntState('testProcessState', $myArray, 'existingKey', 9);
        $this->assertEquals(13, $AppUI->getState('testProcessState'));

        $AppUI->processIntState('testProcessNull', $myArray,  'missingKey',  14);
        $this->assertEquals(14, $AppUI->getState('testProcessNull'));

        $AppUI->processIntState('testProcessState', $myArray, 'missingKey',  79);
        $this->assertEquals(13, $AppUI->getState('testProcessState'));
    }

    /**
     * Tests restoring an object from the global scope
     */
    public function testHoldRestoreObject()
    {
        $AppUI = $this->_AppUI;

      $this->assertNull($AppUI->restoreObject());
      $myArray = array('one' => 'something', 2 => 'another');
      $AppUI->holdObject($myArray);

      $result = $AppUI->restoreObject();
      $this->AssertEquals(2, count($result));
      $this->assertArrayHasKey('one', $result);
      $this->assertArrayHasKey(2, $result);
      $this->assertNull($AppUI->restoreObject());
    }

    /**
     * Tests setting a message
     */
    public function testSetMsg()
    {
        $AppUI = $this->_AppUI;
        global $w2Pconfig;

      $w2Pconfig['locale_warn'] = false;

      $msg = 'This is a test';
      $AppUI->setMsg($msg, 0, false);
      $this->AssertEquals($msg, $AppUI->msg);
      $AppUI->setMsg($msg, 0, true);
      $this->AssertEquals($msg.' '.$msg, $AppUI->msg);
      $AppUI->setMsg($msg, 0, false);
      $this->AssertEquals($msg, $AppUI->msg);

      $myArray = array('one' => 'First Message', 'two' => 'Second Message');
      $AppUI->setMsg($myArray, 0, false);
      $this->AssertEquals('First Message<br />Second Message', $AppUI->msg);

      $AppUI->setMsg($msg, 0, false);
      $this->AssertEquals($msg, $AppUI->msg);
    }

    /**
     * Tests getting an ajax module file for a module
     */
    public function testGetModuleAjaxValid()
    {
        $AppUI = $this->_AppUI;

        $this->assertEquals(W2P_BASE_DIR . '/modules/tasks/tasks.ajax.php', $AppUI->getModuleAjax('tasks'));
    }

    /**
     * Tests getting an ajax class for a module when no name is passed
     */
    public function testGetModuleAjaxNoName()
    {
        $AppUI = $this->_AppUI;

        $this->assertNull($AppUI->getModuleAjax());
    }

    /**
     * Tests that the proper version number is reported
     */
    public function testGetVersion()
    {
        $AppUI = $this->_AppUI;

        include W2P_BASE_DIR . '/includes/version.php';

        $version = $w2p_version_major . '.' . $w2p_version_minor;
        if (isset($w2p_version_patch)) {
            $version .= '.' . $w2p_version_patch;
        }
        if (isset($w2p_version_prepatch)) {
            $version .= '-' . $w2p_version_prepatch;
        }

        $this->assertEquals($version, $AppUI->getVersion());
    }

    /**
     * Tests getting the time, taking into account the timezone
     */
    public function testGetTZAwareTime()
    {
        $AppUI = $this->_AppUI;

        $timezone     = $AppUI->getPref('TIMEZONE');
        $datetimezone = new DateTimeZone($timezone);
        $datetime     = new DateTime('now', $datetimezone);
        $df           = $AppUI->getPref('FULLDATEFORMAT');

        $this->assertEquals($datetime->format($df), $AppUI->getTZAwareTime());
    }

    /**
     * Tests converting to system timezone(GMT) with no parameters
     */
    public function testConvertToSystemTZNoParams()
    {
        $AppUI = $this->_AppUI;

        $timezone     = $AppUI->getPref('TIMEZONE');
        $datetimezone = new DateTimeZone($timezone);
        $datetime     = new DateTime('now', $datetimezone);
        $datetime->setTimezone(new DateTimeZone('UTC'));

        $this->assertEquals($datetime->format('Y-m-d H:i:s'), $AppUI->convertToSystemTZ());
    }

    /**
     * Tests converting to system timezone(GMT) with a date passed
     */
    public function testConvertToSystemTZWithDateTime()
    {
        $AppUI = $this->_AppUI;

        $timezone     = $AppUI->getPref('TIMEZONE');
        $datetimezone = new DateTimeZone($timezone);
        $datetime     = new DateTime('2011-01-01 10:00:00', $datetimezone);
        $datetime->setTimezone(new DateTimeZone('UTC'));

        $this->assertEquals($datetime->format('Y-m-d H:i:s'), $AppUI->convertToSystemTZ('2011-01-01 10:00:00'));
    }

    /**
     * Tests converting to system timezone(GMT) with a format passed
     */
    public function testConvertToSystemTZWithFormat()
    {
        $AppUI = $this->_AppUI;

        $timezone     = $AppUI->getPref('TIMEZONE');
        $datetimezone = new DateTimeZone($timezone);
        $datetime     = new DateTime('now', $datetimezone);
        $datetime->setTimeZone(new DateTimeZone('UTC'));

        $this->assertEquals($datetime->format('d/m/Y h:i:s a'), $AppUI->convertToSystemTZ('', 'd/m/Y h:i:s a'));
    }

    /**
     * Tests converting to system timezone(GMT) with a date and format passed
     */
    public function testConvertToSystemTZWithDateTimeAndFormat()
    {
        $AppUI = $this->_AppUI;

        $timezone     = $AppUI->getPref('TIMEZONE');
        $datetimezone = new DateTimeZone($timezone);
        $datetime     = new DateTime('2011-01-1 10:00:00', $datetimezone);
        $datetime->setTimezone(new DateTimeZone('UTC'));

        $this->assertEquals($datetime->format('d/m/Y h:i:s a'), $AppUI->convertToSystemTZ('2011-01-01 10:00:00', 'd/m/Y h:i:s a'));
    }

    /**
     * Tests formatting timezone aware with no params
     */
    public function testFormatTZAwareTimeNoParams()
    {
        $AppUI = $this->_AppUI;

        $timezone     = $AppUI->getPref('TIMEZONE');
        $datetimezone = new DateTimeZone($timezone);
        $datetime     = new DateTime('now', $datetimezone);

        $this->assertEquals($datetime->format($AppUI->getPref('FULLDATEFORMAT')), $AppUI->formatTZAwareTime());
    }

    /**
     * Tests formatting timezone aware with a date
     */
    public function testFormatTZAwareTimeWithDateTime()
    {
        $AppUI = $this->_AppUI;

        $timezone     = new DateTimezone($AppUI->getPref('TIMEZONE'));
        $datetimezone = new DateTimeZone('UTC');
        $datetime     = new DateTime('2011-01-01 10:00:00', $datetimezone);
        $datetime->setTimeZone($timezone);

        $this->assertEquals($datetime->format($AppUI->getPref('FULLDATEFORMAT')), $AppUI->formatTZAwareTime('2011-01-01 10:00:00'));
    }

    /**
     * Tests formatting timezone aware with a format
     */
    public function testFormatTZAwareTimeWithFormat()
    {
        $AppUI = $this->_AppUI;

        $timezone     = $AppUI->getPref('TIMEZONE');
        $datetimezone = new DateTimeZone($timezone);
        $datetime     = new DateTime('now', $datetimezone);

        $this->assertEquals($datetime->format('d/m/Y h:i:s a'), $AppUI->formatTZAwareTime('', '%d/%m/%Y %I:%M:%S %p'));
    }

    /**
     * Tests formatting timezone aware with a date and format: a stored UTC
     *   time shown in the user's zone, whatever the server's zone is
     */
    public function testFormatTZAwareTimeWithDateTimeAndFormat()
    {
        $AppUI = new w2p_Core_CAppUI();
        $AppUI->setPref('TIMEZONE', 'America/New_York');

        $this->assertEquals('01/01/2011 05:00:00 am', $AppUI->formatTZAwareTime('2011-01-01 10:00:00', '%d/%m/%Y %I:%M:%S %p'));
        $this->assertEquals('01/07/2011 06:00:00 am', $AppUI->formatTZAwareTime('2011-07-01 10:00:00', '%d/%m/%Y %I:%M:%S %p'));
    }

    /**
     * The interface style is fixed, whatever the stored preference says
     */
    public function testSetStyleAlwaysUsesBootstrap()
    {
        $AppUI = $this->_AppUI;

        $AppUI->setPref('UISTYLE', 'web2project');
        $AppUI->setStyle();

        $this->assertEquals('bootstrap', $AppUI->getPref('UISTYLE'));
    }

    /**
     * Tests that an unknown style preference is replaced too
     */
    public function testSetStyleReplacesUnknownStyle()
    {
        $AppUI = $this->_AppUI;

        $AppUI->setPref('UISTYLE', 'trevors-style');
        $AppUI->setStyle();

        $this->assertEquals('bootstrap', $AppUI->getPref('UISTYLE'));
    }

    /**
     * Tests that the theme object is always the Bootstrap theme
     */
    public function testGetThemeReturnsBootstrapTheme()
    {
        $AppUI = $this->_AppUI;

        $AppUI->setPref('UISTYLE', 'web2project');

        $this->assertInstanceOf('style_bootstrap', $AppUI->getTheme());
    }

    /**
     * A module's AJAX file is modules/<name>/<name>.ajax.php
     */
    public function testGetModuleAjax()
    {
        $AppUI = new w2p_Core_CAppUI();

        $this->assertSame(W2P_BASE_DIR . '/modules/tasks/tasks.ajax.php', $AppUI->getModuleAjax('tasks'));
        $this->assertNull($AppUI->getModuleAjax());
    }

    /**
     * A time in the user's zone converted to UTC, winter and summer time
     */
    public function testConvertToSystemTZ()
    {
        $AppUI = new w2p_Core_CAppUI();
        $AppUI->setPref('TIMEZONE', 'America/New_York');

        $this->assertSame('2011-01-01 10:00:00', $AppUI->convertToSystemTZ('2011-01-01 05:00:00'));
        $this->assertSame('2011-07-01 10:00:00', $AppUI->convertToSystemTZ('2011-07-01 06:00:00'));
        $this->assertSame('20110101', $AppUI->convertToSystemTZ('2011-01-01 05:00:00', 'Ymd'));
    }

    /**
     * Without a format, the time is shown in the user's zone with their
     *   FULLDATEFORMAT preference
     */
    public function testFormatTZAwareTime()
    {
        $AppUI = new w2p_Core_CAppUI();
        $AppUI->setPref('TIMEZONE', 'America/New_York');
        $AppUI->setPref('FULLDATEFORMAT', 'Y-m-d H:i');

        $this->assertSame('2011-07-01 06:00', $AppUI->formatTZAwareTime('2011-07-01 10:00:00'));
    }

    /**
     * checkStyle() is deprecated: it says so and sets the installed style
     */
    public function testCheckStyle()
    {
        $AppUI = new w2p_Core_CAppUI();
        $AppUI->setPref('UISTYLE', 'web2project');

        $notices = $this->captureNotices(function () use ($AppUI) {
            $AppUI->checkStyle();
        });

        $this->assertCount(1, $notices);
        $this->assertStringContainsString('checkStyle() has been deprecated', $notices[0]);
        $this->assertSame(W2P_UISTYLE, $AppUI->getPref('UISTYLE'));
    }

    /**
     * setUserLocale() applies the locale: an installed one as given, a
     *   language with another country through findLanguage(), and English
     *   for a language that isn't installed
     */
    public function testSetUserLocale()
    {
        $AppUI = new w2p_Core_CAppUI();

        $AppUI->setUserLocale('fr_FR');
        $this->assertSame('fr', $AppUI->user_locale);
        $this->assertSame(array('fr_FR.utf-8', 'fr_FR', 'fr_FR', 'fr'), $AppUI->user_lang);

        $AppUI->setUserLocale('pt_XX');
        $this->assertStringStartsWith('pt_', $AppUI->user_lang[2], 'the first installed pt_ locale');

        $AppUI->setUserLocale('xx_YY');
        $this->assertSame('en', $AppUI->user_locale);
        $this->assertSame('en_US', $AppUI->user_lang[2]);
    }

    /**
     * The installed locale for a language and country
     */
    public function testFindLanguage()
    {
        $AppUI = new w2p_Core_CAppUI();

        $this->assertSame('pt_BR', $AppUI->findLanguage('pt', 'BR'));
        $this->assertSame('pt_BR', $AppUI->findLanguage('PT', 'br'));
        $this->assertSame('en_US', $AppUI->findLanguage('en'));
        $this->assertSame('en_US', $AppUI->findLanguage('en', 'ZZ'));
        $this->assertNull($AppUI->findLanguage('xx'));
    }

    /**
     * Every installed language, read from locales/<dir>/lang.php
     */
    public function testLoadLanguages()
    {
        $AppUI = new w2p_Core_CAppUI();
        $languages = $AppUI->loadLanguages();

        $this->assertSame(array('en', 'English', 'English', 'en_US', 'utf-8'), $languages['en_US']);
        $this->assertArrayHasKey('fr_FR', $languages);
        $this->assertArrayHasKey('pt_BR', $languages);
        foreach ($languages as $code => $language) {
            $this->assertFileExists(W2P_BASE_DIR . '/locales/' . $language[0] . '/lang.php', $code);
        }
    }

    /**
     * Translation: the translated text, case and output flags, arrays, and
     *   the untranslated-string marker when locale_warn is on
     */
    public function test_()
    {
        $AppUI = new w2p_Core_CAppUI();
        $saved = $GLOBALS['translate'];
        $GLOBALS['translate']['w2p unit test key'] = "Bob's <b>list</b>";
        $GLOBALS['w2Pconfig']['locale_warn'] = false;

        try {
            $this->assertSame('Bob&#039;s &lt;b&gt;list&lt;/b&gt;', str_replace("'", '&#039;', $AppUI->_('w2p unit test key')));
            $this->assertSame("Bob's <b>list</b>", $AppUI->_('w2p unit test key', UI_OUTPUT_RAW));
            $this->assertSame("Bob\\'s <b>list</b>", $AppUI->_('w2p unit test key', UI_OUTPUT_JS));
            $this->assertSame("BOB'S <B>LIST</B>", $AppUI->_('w2p unit test key', UI_CASE_UPPER | UI_OUTPUT_RAW));
            $this->assertSame('not translated', $AppUI->_('not translated', UI_OUTPUT_RAW));
            $this->assertSame("Bob's <b>list</b> not translated", $AppUI->_(array('w2p unit test key', 'not translated'), UI_OUTPUT_RAW));
            $this->assertSame('', $AppUI->_('   '));

            $GLOBALS['w2Pconfig']['locale_warn'] = true;
            $GLOBALS['w2Pconfig']['locale_alert'] = '^';
            $this->assertSame('not translated^', $AppUI->_('not translated', UI_OUTPUT_RAW));
            $this->assertSame("Bob's <b>list</b>", $AppUI->_('w2p unit test key', UI_OUTPUT_RAW));
        } finally {
            $GLOBALS['translate'] = $saved;
        }
    }

    /**
     * setWarning() sets locale_warn and returns the value it replaced
     */
    public function testSetWarning()
    {
        $AppUI = new w2p_Core_CAppUI();
        $AppUI->cfg['locale_warn'] = true;

        $this->assertTrue($AppUI->setWarning(false));
        $this->assertFalse($AppUI->cfg['locale_warn']);
        $this->assertFalse($AppUI->setWarning());
        $this->assertTrue($AppUI->cfg['locale_warn']);
    }

    /**
     * The saved place, and resetPlace() clearing it
     */
    public function testGetPlace()
    {
        $AppUI = new w2p_Core_CAppUI();

        $AppUI->setState('SAVEDPLACE', 'm=projects&a=view&project_id=3');
        $this->assertSame('m=projects&a=view&project_id=3', $AppUI->getPlace());

        $AppUI->resetPlace();
        $this->assertSame('', $AppUI->getPlace());
    }

    /**
     * A held object comes back once
     */
    public function testHoldObject()
    {
        $AppUI = new w2p_Core_CAppUI();
        $task = new CTask();
        $task->task_id = 5;

        $AppUI->holdObject($task);
        $this->assertSame($task, $AppUI->restoreObject());
        $this->assertNull($AppUI->restoreObject());
    }

    /**
     * Given the edit page's object, the held one comes back only for the
     *   same class and record
     */
    public function testRestoreObject()
    {
        $AppUI = new w2p_Core_CAppUI();
        $task = new CTask();
        $task->task_id = 5;

        $same = new CTask();
        $same->task_id = 5;
        $AppUI->holdObject($task);
        $this->assertSame($task, $AppUI->restoreObject($same));

        $other = new CTask();
        $other->task_id = 9;
        $AppUI->holdObject($task);
        $this->assertNull($AppUI->restoreObject($other));
        $this->assertNull($AppUI->restoreObject($same), 'a refused object is not kept');

        $AppUI->holdObject($task);
        $this->assertNull($AppUI->restoreObject(new CLink()));
    }

    /**
     * redirect() can't be run in the suite
     */
    public function testRedirect()
    {
        $this->markTestSkipped('redirect() sends a Location header and calls exit(), which would end the test run.');
    }

    /**
     * The message box for each message type, and the reset
     */
    public function testGetMsg()
    {
        $AppUI = new w2p_Core_CAppUI();

        $this->assertSame('', $AppUI->getMsg());

        $AppUI->setMsg('Saved', UI_MSG_OK);
        $html = $AppUI->getMsg(false);
        $this->assertStringContainsString('alert-success', $html);
        $this->assertStringContainsString('<span class="message">Saved</span>', $html);
        $this->assertSame($html, $AppUI->getMsg(), 'getMsg(false) keeps the message');
        $this->assertSame('', $AppUI->getMsg(), 'getMsg() clears it');

        $AppUI->setMsg('Careful', UI_MSG_WARNING);
        $this->assertStringContainsString('<span class="warning">Careful</span>', $AppUI->getMsg());
        $AppUI->setMsg('Failed', UI_MSG_ERROR);
        $html = $AppUI->getMsg();
        $this->assertStringContainsString('alert-danger', $html);
        $this->assertStringContainsString('<span class="error">Failed</span>', $html);
        $AppUI->setMsg('Note', UI_MSG_ALERT);
        $this->assertStringContainsString('alert-info', $AppUI->getMsg());
        $this->assertSame(0, $AppUI->msgNo);
    }

    /**
     * A state, a default stored on first use, and null otherwise
     */
    public function testGetState()
    {
        $AppUI = new w2p_Core_CAppUI();

        $this->assertNull($AppUI->getState('w2pUnitState'));
        $this->assertSame('first', $AppUI->getState('w2pUnitState', 'first'));
        $this->assertSame('first', $AppUI->getState('w2pUnitState', 'second'));
        $AppUI->setState('w2pUnitState', 'set');
        $this->assertSame('set', $AppUI->getState('w2pUnitState'));
        $AppUI->setState('w2pUnitState');
        $this->assertSame('set', $AppUI->getState('w2pUnitState'), 'setState() ignores null');
    }

    /**
     * An integer state from the request, the stored one, or the default
     */
    public function testProcessIntState()
    {
        $AppUI = new w2p_Core_CAppUI();

        $this->assertSame(3, $AppUI->processIntState('w2pUnitInt', array(), 'tab', 3));
        $this->assertSame(5, $AppUI->processIntState('w2pUnitInt', array('tab' => '5x'), 'tab', 3));
        $this->assertSame(5, $AppUI->processIntState('w2pUnitInt', array(), 'tab', 3), 'keeps the stored value');
        $this->assertSame(2, $AppUI->processIntState('w2pUnitInt', null, 'tab', 2), 'no request array: the default');
    }

    /**
     * A page state from the value, the stored state, the user's preference
     *   or the default, in that order
     */
    public function testCheckPrefState()
    {
        $AppUI = new w2p_Core_CAppUI();
        $AppUI->setPref('w2pUnitPref', 'from pref');

        $this->assertSame('from pref', $AppUI->checkPrefState('w2pUnitA', null, 'w2pUnitPref', 'default'));
        $this->assertSame('from pref', $AppUI->getState('w2pUnitA'));
        $this->assertSame('given', $AppUI->checkPrefState('w2pUnitA', 'given', 'w2pUnitPref', 'default'));
        $this->assertSame('given', $AppUI->checkPrefState('w2pUnitA', null, 'w2pUnitPref', 'default'));

        // getPref() gives '' for a missing preference, which counts as set
        $this->assertSame('', $AppUI->checkPrefState('w2pUnitB', null, 'w2pUnitMissing', 'default'));
    }

    /**
     * Signing in with the right and the wrong password
     */
    public function testLogin()
    {
        $_POST['login'] = 'login';
        $_REQUEST['login'] = 'sql';

        $AppUI = new w2p_Core_CAppUI();
        $this->assertFalse($AppUI->login('admin', 'not the password'));
        $this->assertSame(-1, $AppUI->user_id);

        $this->assertTrue($AppUI->login('admin', 'passwd'));
        $this->assertSame(1, (int) $AppUI->user_id);
        $this->assertNotEmpty($AppUI->user_prefs);
        $this->assertFalse($AppUI->doLogin());
    }

    /**
     * Signing in, the last action and signing out are recorded in
     *   user_access_log
     */
    public function testRegisterLogin()
    {
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
        $AppUI = new w2p_Core_CAppUI();
        $AppUI->user_id = 1;

        $AppUI->registerLogin();
        $id = (int) $AppUI->last_insert_id;
        $this->assertGreaterThan(0, $id);

        try {
            $row = $this->accessLogRow($id);
            $this->assertSame('1', (string) $row['user_id']);
            $this->assertSame('127.0.0.1', $row['user_ip']);
            $this->assertNull($row['date_time_out']);

            $q = new w2p_Database_Query();
            $q->addTable('user_access_log');
            $q->addUpdate('date_time_last_action', '2001-01-01 00:00:00');
            $q->addWhere('user_access_log_id = ' . $id);
            $q->exec();

            $AppUI->updateLastAction($id);
            $this->assertNotSame('2001-01-01 00:00:00', $this->accessLogRow($id)['date_time_last_action']);

            $AppUI->registerLogout(1, $id);
            $this->assertNotNull($this->accessLogRow($id)['date_time_out']);
        } finally {
            $q = new w2p_Database_Query();
            $q->setDelete('user_access_log');
            $q->addWhere('user_access_log_id = ' . $id);
            $q->exec();
        }
    }

    /**
     * Signing out closes only the given entry when there is one, or every
     *   open entry of the user
     */
    public function testRegisterLogout()
    {
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
        $AppUI = new w2p_Core_CAppUI();
        $AppUI->user_id = 1;
        $AppUI->registerLogin();
        $first = (int) $AppUI->last_insert_id;
        $AppUI->registerLogin();
        $second = (int) $AppUI->last_insert_id;

        try {
            $AppUI->registerLogout(1, $first);
            $this->assertNotNull($this->accessLogRow($first)['date_time_out']);
            $this->assertNull($this->accessLogRow($second)['date_time_out']);

            $AppUI->registerLogout(1);
            $this->assertNotNull($this->accessLogRow($second)['date_time_out']);
        } finally {
            $q = new w2p_Database_Query();
            $q->setDelete('user_access_log');
            $q->addWhere('user_access_log_id IN (' . $first . ',' . $second . ')');
            $q->exec();
        }
    }

    /**
     * updateLastAction() does nothing without an entry id
     */
    public function testUpdateLastAction()
    {
        $q = new w2p_Database_Query();
        $q->addTable('user_access_log');
        $q->addQuery('MAX(date_time_last_action)');
        $before = $q->loadResult();

        $AppUI = new w2p_Core_CAppUI();
        $AppUI->updateLastAction(0);

        $q = new w2p_Database_Query();
        $q->addTable('user_access_log');
        $q->addQuery('MAX(date_time_last_action)');
        $this->assertSame($before, $q->loadResult());
    }

    /**
     * logout() is deprecated and only says so
     */
    public function testLogout()
    {
        $AppUI = new w2p_Core_CAppUI();
        $AppUI->user_id = 1;

        $notices = $this->captureNotices(function () use ($AppUI) {
            $AppUI->logout();
        });

        $this->assertCount(1, $notices);
        $this->assertStringContainsString('logout() method has been deprecated', $notices[0]);
        $this->assertSame(1, $AppUI->user_id);
    }

    /**
     * Whether nobody is signed in
     */
    public function testDoLogin()
    {
        $AppUI = new w2p_Core_CAppUI();
        $this->assertTrue($AppUI->doLogin());

        $AppUI->user_id = 1;
        $this->assertFalse($AppUI->doLogin());
    }

    /**
     * The stored preferences (user 0 holds the defaults) plus the display
     *   formats built from the current date and time formats
     */
    public function testLoadPrefs()
    {
        $AppUI = new w2p_Core_CAppUI();
        $AppUI->setPref('SHDATEFORMAT', '%d/%m/%Y');
        $AppUI->setPref('TIMEFORMAT', '%I:%M %p');

        $prefs = $AppUI->loadPrefs(0, true);
        $this->assertArrayHasKey('TIMEZONE', $prefs);
        $this->assertArrayHasKey('LOCALE', $prefs);
        $this->assertSame('%d/%m/%Y %I:%M %p', $prefs['DISPLAYFORMAT']);
        $this->assertSame('d/m/Y h:i a', $prefs['FULLDATEFORMAT']);
        $this->assertSame('%d/%m/%Y', $AppUI->getPref('SHDATEFORMAT'), 'returning the list changes nothing');

        $AppUI->setPref('w2pUnitKept', 'yes');
        $AppUI->loadPrefs(0);
        $this->assertSame('yes', $AppUI->getPref('w2pUnitKept'));
        $this->assertSame($prefs['LOCALE'], $AppUI->getPref('LOCALE'));
    }

    /**
     * Every module, by directory
     */
    public function testGetInstalledModules()
    {
        $modules = $this->_AppUI->getInstalledModules();

        $this->assertSame($this->countModules(''), count($modules));
        $this->assertSame('Projects', $modules['projects']);
        $this->assertArrayHasKey('departments', $modules);
    }

    /**
     * Active modules only
     */
    public function testGetActiveModules()
    {
        $modules = $this->_AppUI->getActiveModules();

        $this->assertSame($this->countModules('mod_active = 1'), count($modules));
        $this->assertSame('Projects', $modules['projects']);
        $this->assertArrayNotHasKey($this->firstModule('mod_active = 0'), $modules);
    }

    /**
     * The sidebar's modules: active, shown, not Public and not utilities,
     *   in menu order
     */
    public function testGetMenuModules()
    {
        $modules = $this->_AppUI->getMenuModules();
        $directories = array_column($modules, 'mod_directory');

        $this->assertSame($this->countModules("mod_active > 0 AND mod_ui_active > 0 AND mod_directory <> 'public' AND mod_type <> 'utility'"), count($modules));
        $this->assertContains('projects', $directories);
        $this->assertNotContains('public', $directories);
        $this->assertArrayHasKey('mod_ui_icon', $modules[0]);
    }

    /**
     * Active modules with a main class
     */
    public function testGetLoadableModuleList()
    {
        $modules = $this->_AppUI->getLoadableModuleList();
        $directories = array_column($modules, 'mod_directory');

        $this->assertSame($this->countModules("mod_active = 1 AND mod_main_class <> ''"), count($modules));
        $this->assertContains('projects', $directories);
        $this->assertNotContains('public', $directories);
        foreach ($modules as $module) {
            $this->assertNotSame('', $module['mod_main_class']);
        }
    }

    /**
     * Modules with item permissions, by name, with their item table
     */
    public function testGetPermissionableModuleList()
    {
        $modules = $this->_AppUI->getPermissionableModuleList();

        $this->assertSame($this->countModules("permissions_item_table IS NOT NULL AND permissions_item_table <> ''"), count($modules));
        $this->assertSame('projects', $modules['Projects']['permissions_item_table']);
        $this->assertSame('project_id', $modules['Projects']['permissions_item_field']);
        $this->assertArrayNotHasKey('Public', $modules);
    }

    /**
     * A held object is only restored into an edit page for the same record.
     */
    public function testRestoreObjectOnlyForSameRecord()
    {
        $AppUI = new w2p_Core_CAppUI();

        $link = new CLink();
        $link->link_id = 0;
        $link->link_name = 'held';

        // another class: not restored, and the held object is gone
        $AppUI->holdObject($link);
        $contact = new CContact();
        $contact->setId(0);
        $this->assertNull($AppUI->restoreObject($contact));
        $this->assertNull($AppUI->restoreObject());

        // same class, another record: not restored
        $AppUI->holdObject($link);
        $other = new CLink();
        $other->setId(9);
        $this->assertNull($AppUI->restoreObject($other));

        // same class and record (both new): restored once
        $AppUI->holdObject($link);
        $same = new CLink();
        $same->setId(0);
        $this->assertSame($link, $AppUI->restoreObject($same));
        $this->assertNull($AppUI->restoreObject($same));

        // without an expected object it works as before
        $AppUI->holdObject($link);
        $this->assertSame($link, $AppUI->restoreObject());
    }

    /**
     * setUserLocale() returns the locale details whether or not it applies
     *   them; only applying changes the session's locale.
     */
    public function testSetUserLocaleReturnsTheDetailsEitherWay(): void
    {
        $AppUI = new w2p_Core_CAppUI();
        $AppUI->setUserLocale('en_US');
        $before = $AppUI->user_lang;

        $details = $AppUI->setUserLocale('fr_FR', false);
        $this->assertSame('fr_FR', $details[2]);
        $this->assertSame($before, $AppUI->user_lang);

        $applied = $AppUI->setUserLocale('fr_FR');
        $this->assertSame($details, $applied);
        $this->assertSame($applied, $AppUI->user_lang);
    }

    /**
     * The E_USER_NOTICE messages $run raises.
     *
     * @return list<string>
     */
    private function captureNotices(callable $run): array
    {
        $notices = array();
        set_error_handler(function (int $errno, string $errstr) use (&$notices): bool {
            $notices[] = $errstr;

            return true;
        }, E_USER_NOTICE);
        try {
            $run();
        } finally {
            restore_error_handler();
        }

        return $notices;
    }

    /**
     * @return array<string, mixed>
     */
    private function accessLogRow(int $id): array
    {
        $q = new w2p_Database_Query();
        $q->addTable('user_access_log');
        $q->addWhere('user_access_log_id = ' . $id);
        $row = $q->loadHash();

        return is_array($row) ? $row : array();
    }

    private function countModules(string $where): int
    {
        $q = new w2p_Database_Query();
        $q->addTable('modules');
        $q->addQuery('COUNT(*)');
        if ('' !== $where) {
            $q->addWhere($where);
        }

        return (int) $q->loadResult();
    }

    private function firstModule(string $where): string
    {
        $q = new w2p_Database_Query();
        $q->addTable('modules');
        $q->addQuery('mod_directory');
        $q->addWhere($where);
        $q->setLimit(1);

        return (string) $q->loadResult();
    }
}

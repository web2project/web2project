<?php

/*
 * All of the module tests go through a common process of setting up the globals,
 *   doing the includes, logging in and setting the base configuration.
 *   Unfortunately, not all of it can immediately go into a common setUp
 *   method but a bunch of it can.
 */

/**
 * Necessary global variables
 */
global $db;
global $ADODB_FETCH_MODE;
global $w2p_performance_dbtime;
global $w2p_performance_old_dbqueries;
global $AppUI;

require_once '../base.php';
require_once W2P_BASE_DIR . '/includes/main_functions.php';
require_once W2P_BASE_DIR . '/includes/config.php';

/*
 * The tests change and delete data and expect a fresh install, so they run on
 * their own database, never the one in includes/config.php. See test-db.php.
 */
require_once __DIR__ . '/test-db.php';
$appConfig = $w2Pconfig;
$w2Pconfig = w2p_unit_test_db_config($w2Pconfig);
$testDbProblem = w2p_unit_test_db_problem($appConfig, $w2Pconfig);
if (null === $testDbProblem) {
    try {
        mysqli_report(MYSQLI_REPORT_OFF);
        $check = @new mysqli($w2Pconfig['dbhost'], $w2Pconfig['dbuser'], $w2Pconfig['dbpass'], $w2Pconfig['dbname']);
        if ($check->connect_errno) {
            $testDbProblem = $check->connect_error;
        } else {
            $check->close();
        }
    } catch (Throwable $e) {
        $testDbProblem = $e->getMessage();
    }
    if (null !== $testDbProblem) {
        $testDbProblem = "Can't use the test database " . $w2Pconfig['dbname'] . ' on ' . $w2Pconfig['dbhost'] .
            ': ' . $testDbProblem . "\nBuild it with: php unit_tests/build-test-db.php (see unit_tests/test-db.php).";
    }
}
if (null !== $testDbProblem) {
    fwrite(STDERR, $testDbProblem . "\n");
    exit(1);
}
unset($appConfig, $testDbProblem, $check);

require_once W2P_BASE_DIR . '/includes/db_adodb.php';

/*
 * Need this to not get the annoying timezone warnings in tests.
 */
$defaultTZ = w2PgetConfig('system_timezone', 'UTC');
$defaultTZ = ('' == $defaultTZ) ? 'UTC' : $defaultTZ;
date_default_timezone_set($defaultTZ);

/*
 * Need this to test actions that require permissions.
 */
$AppUI  = new w2p_Core_CAppUI();
$_POST['login'] = 'login';
$_REQUEST['login'] = 'sql';
$AppUI->login('admin', 'passwd');
$AppUI->user_email = 'something@something.com';

/*
 * Load the translations as index.php does, so tests that check translated
 * text (e.g. mail bodies) don't depend on an earlier test having loaded them.
 */
$AppUI->setUserLocale();
$AppUI->loadLocale();

class CommonSetup extends \PHPUnit\Framework\TestCase
{
    protected $backupGlobals = false;
    protected $obj = null;
    protected $post_data = array();
    protected $mockDB = null;
    protected $_AppUI = null;
    private $_savedAcl = null;
    private $_savedConfig = null;

    /**
     * The modules that ship with core. Add On modules installed in modules/
     *   aren't core's to test: they may support older versions of core on
     *   purpose (an addCrumbDelete() fallback for 5.0, say). Add a module
     *   here when core gains one; testCoreModulesAreAllPresent() fails when
     *   one listed here is missing.
     */
    public const CORE_MODULES = array(
        'admin', 'calendar', 'companies', 'contacts', 'departments', 'events',
        'files', 'forums', 'help', 'history', 'links', 'projectdesigner',
        'projects', 'public', 'reports', 'resources', 'smartsearch', 'system',
        'tasks', 'users',
    );

    /**
     * Files in core's modules only, for a pattern inside a module's folder
     *   ('*.php', 'templates/*.php'). Public so tests that don't extend
     *   this class can use it too (it is the suite's bootstrap).
     */
    public static function coreModuleFiles(string $pattern): array
    {
        $files = array();
        foreach (self::CORE_MODULES as $module) {
            $files = array_merge($files, glob(W2P_BASE_DIR . '/modules/' . $module . '/' . $pattern) ?: array());
        }

        return $files;
    }

    /**
     * Inserts a row into the test database (for tests of code that reads
     *   the database itself); remove it with deleteRows() in a finally.
     *
     * @param array<string, mixed> $row
     */
    protected function insertRow(string $table, array $row): void
    {
        $q = new w2p_Database_Query();
        $this->assertNotFalse($q->insertArray($table, $row), 'insert into ' . $table);
    }

    /**
     * The highest $key in $table, 0 when it is empty: take it in setUp() and
     *   deleteRows($table, "$key > $max") in tearDown() to remove what a test
     *   saved through store().
     */
    protected function maxId(string $table, string $key): int
    {
        $q = new w2p_Database_Query();
        $q->addTable($table);
        $q->addQuery('MAX(' . $key . ')');
        $max = $q->loadResult();

        return is_numeric($max) ? (int) $max : 0;
    }

    /**
     * Deletes the rows of $table that match $where.
     */
    protected function deleteRows(string $table, string $where): void
    {
        $q = new w2p_Database_Query();
        $q->setDelete($table);
        $q->addWhere($where);
        $q->exec();
    }

    /**
     * The E_USER_NOTICE messages $run raises (deprecated methods say so
     *   with one), caught so they don't count as the test's notices.
     *
     * @return list<string>
     */
    protected function captureNotices(callable $run): array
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

    protected function setUp(): void
    {
        parent::setUp();

        // Each test starts as a new request does, without the lookup lists,
        // permission answers, allowed records, modules and recurring events
        // an earlier test read (the database may have been put back since).
        w2PclearSysValCache();
        w2p_Extensions_Permissions::forgetAnswers();
        w2p_Core_BaseObject::forgetAllowedRecords();
        w2p_Core_CAppUI::clearActiveModules();
        CEvent::forgetRecurringEvents();

        // Several tests swap in the allow-all w2p_Mocks_Permissions; put the
        // real one back afterwards so the next test class doesn't inherit
        // it (and pass or fail depending on the order the tests run in).
        $this->_savedAcl = isset($GLOBALS['acl']) ? $GLOBALS['acl'] : null;
        // The same for settings a test changes (locale_warn adds a ^ to
        // every untranslated string in the tests after it).
        $this->_savedConfig = $GLOBALS['w2Pconfig'];

        global $AppUI;
        $this->_AppUI  = $AppUI;
        $this->_AppUI->restoreObject();

        $this->mockDB = new w2p_Mocks_Query();
    }

    protected function tearDown(): void
    {
        unset($this->obj, $this->post_data);
        $GLOBALS['acl'] = $this->_savedAcl;
        $GLOBALS['w2Pconfig'] = $this->_savedConfig;

        parent::tearDown();
    }

    /**
     * Runs a callback as a user with no permissions at all (an id with no
     *   user and no ACL entries), with the real permission checks (some
     *   tests leave the allow-all w2p_Mocks_Permissions in place), then
     *   switches both back.
     *
     * @param callable $callback
     *
     * @return mixed what the callback returns
     */
    protected function asUserWithNoRights(callable $callback)
    {
        global $AppUI;
        $userId = $AppUI->user_id;
        $acl = isset($GLOBALS['acl']) ? $GLOBALS['acl'] : null;
        $AppUI->user_id = 999999;
        $GLOBALS['acl'] = new w2p_Extensions_Permissions();
        try {
            return $callback();
        } finally {
            $AppUI->user_id = $userId;
            $GLOBALS['acl'] = $acl;
        }
    }

    /**
     * Tests the Attributes of a new object.
     *
     * This method is not prefixed with 'test' because it is a helper and should not be tested on its own.
     */
    public function objectPropertiesTest($classname, $fieldCount, $removeFields = array())
    {
        $params = get_object_vars($this->obj);
        foreach ($removeFields as $key => $value) {
            unset($params[$value]);
        }

        $this->assertInstanceOf($classname,     $this->obj);
        $this->assertEquals($fieldCount,        count($params));

        foreach ($params as $key => $value) {
            $this->assertNull($this->obj->{$key}, "$classname::$key did not pass validation");
        }
    }
}

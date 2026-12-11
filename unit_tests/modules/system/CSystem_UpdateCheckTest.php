<?php
/**
 * The update check: the event it sends to PostHog, and how it reads the latest
 * release from the flags response (#576).
 *
 * @package    web2project
 * @subpackage unit_tests
 */

/* A fake request that records what it was sent and returns a set answer. */
class w2p_FakeStatsRequest
{
    public $url;
    public $sent = array();
    public $answer;

    public function __construct($url, $answer)
    {
        $this->url = $url;
        $this->answer = $answer;
    }

    public function sendJson($data)
    {
        $this->sent[] = $data;
        return $this->answer;
    }
}

class w2p_TestUpdateCheck extends CSystem
{
    const STATS_TOKEN = 'phc_test_token';

    public $requests = array();
    public $flagsAnswer = false;

    protected function _httpRequest($url)
    {
        $answer = (false !== strpos($url, '/flags')) ? $this->flagsAnswer : '{"status":"Ok"}';
        $request = new w2p_FakeStatsRequest($url, $answer);
        $this->requests[] = $request;
        return $request;
    }
}

class w2p_NoTokenUpdateCheck extends w2p_TestUpdateCheck
{
    const STATS_TOKEN = '';
}

class w2p_JsonRequestOptions extends w2p_Utilities_HTTPRequest
{
    public function options($body, $contentType)
    {
        return $this->_streamOptions($body, $contentType);
    }
}

class CSystem_UpdateCheckTest extends CommonSetup
{
    private $saved = array();

    protected function setUp(): void
    {
        parent::setUp();
        $q = new w2p_Database_Query();
        $q->addTable('config');
        $q->addQuery('config_name, config_value');
        $q->addWhere('config_name IN (' . $this->rows() . ')');
        $this->saved = $q->loadHashList();
        $q = new w2p_Database_Query();
        $q->setDelete('config');
        $q->addWhere("config_name IN ('available_version_security', 'available_version_url', 'system_update_last_attempt')");
        $q->exec();
    }

    protected function tearDown(): void
    {
        $q = new w2p_Database_Query();
        $q->setDelete('config');
        $q->addWhere('config_name IN (' . $this->rows() . ')');
        $q->addWhere("config_name <> 'system_update_last_check'");
        $q->exec();
        foreach ($this->saved as $name => $value) {
            $q = new w2p_Database_Query();
            if ('system_update_last_check' == $name) {
                $q->addTable('config');
                $q->addUpdate('config_value', $value);
                $q->addWhere("config_name = 'system_update_last_check'");
            } else {
                $q->addTable('config');
                $q->addInsert('config_name', $name);
                $q->addInsert('config_value', $value);
                $q->addInsert('config_group', 'internal');
                $q->addInsert('config_type', 'text');
            }
            $q->exec();
        }
        parent::tearDown();
    }

    private function rows()
    {
        return "'install_id', 'available_version', 'available_version_security', 'available_version_url', "
            . "'system_update_last_check', 'system_update_last_attempt'";
    }

    private function config($name)
    {
        $q = new w2p_Database_Query();
        $q->addTable('config');
        $q->addQuery('config_value');
        $q->addWhere('config_name = ' . $q->quote($name));
        return $q->loadResult();
    }

    private function flags($payload, array $extra = array())
    {
        return json_encode($extra + array(
            'flags' => array('latest-release' => array(
                'key' => 'latest-release',
                'enabled' => true,
                'reason' => array('code' => 'condition_match'),
                'metadata' => array('id' => 1, 'version' => 3, 'payload' => $payload),
            )),
            'errorsWhileComputingFlags' => false,
            'requestId' => 'abc',
        ));
    }

    public function testTheEventCarriesVersionsAndTheInstallIdOnly()
    {
        $check = new w2p_TestUpdateCheck();
        $event = $check->getUpdateCheckEvent();

        $this->assertSame('phc_test_token', $event['api_key']);
        $this->assertSame('w2p_update_check', $event['event']);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $event['distinct_id']);
        $this->assertSame($event['distinct_id'], $check->getUpdateCheckEvent()['distinct_id'], 'the id is kept');

        $properties = $event['properties'];
        $this->assertFalse($properties['$process_person_profile']);
        $this->assertSame(array('$process_person_profile', 'w2p_ver', 'php_ver', 'db_type', 'db_server_ver',
            'db_client_ver', 'os_family', 'sapi', 'locale', 'ext', 'modules'), array_keys($properties));
        $this->assertSame(PHP_VERSION, $properties['php_ver']);
        $this->assertSame(array('gd', 'curl', 'libxml', 'intl', 'tidy'), array_keys($properties['ext']));
        $this->assertArrayHasKey('companies', $properties['modules']);
        $this->assertNotSame('', $properties['db_server_ver']);
        // The old check sent the web server's name; nothing about the host goes now.
        $this->assertStringNotContainsString((string) gethostname(), json_encode($event));
    }

    public function testTheInstallIdIsHiddenFromSystemConfiguration()
    {
        (new w2p_TestUpdateCheck())->getInstallId();
        $q = new w2p_Database_Query();
        $q->addTable('config');
        $q->addQuery('config_group');
        $q->addWhere("config_name = 'install_id'");
        $this->assertSame('internal', $q->loadResult());
    }

    public function testTheLatestReleaseIsReadFromTheFlagPayload()
    {
        $payload = '{"w2p_ver":"5.1.0","security":true,"url":"https://example.org/r","released":"2027-02-22"}';
        $this->assertSame(array('w2p_ver' => '5.1.0', 'security' => true, 'url' => 'https://example.org/r', 'released' => '2027-02-22'),
            CSystem::parseLatestRelease($this->flags($payload)));
        $this->assertSame(array('w2p_ver' => '5.1.0'), CSystem::parseLatestRelease($this->flags(array('w2p_ver' => '5.1.0'))),
            'a payload that is already an object');
    }

    public function testNoUsableAnswerReadsAsFalse()
    {
        $good = '{"w2p_ver":"5.1.0"}';
        $this->assertFalse(CSystem::parseLatestRelease(false), 'request failed');
        $this->assertFalse(CSystem::parseLatestRelease('<html>Bad gateway</html>'));
        $this->assertFalse(CSystem::parseLatestRelease('{"flags":{},"quotaLimited":["feature_flags"]}'));
        $this->assertFalse(CSystem::parseLatestRelease($this->flags($good, array('quotaLimited' => array('feature_flags')))));
        $this->assertFalse(CSystem::parseLatestRelease(str_replace('"errorsWhileComputingFlags":false', '"errorsWhileComputingFlags":true', $this->flags($good))));
        $this->assertFalse(CSystem::parseLatestRelease('{"flags":{"other-flag":{"enabled":true}},"errorsWhileComputingFlags":false}'));
        $this->assertFalse(CSystem::parseLatestRelease(str_replace('"enabled":true', '"enabled":false', $this->flags($good))));
        $this->assertFalse(CSystem::parseLatestRelease($this->flags('{"w2p_ver":"<b>5.1</b>"}')));
        $this->assertFalse(CSystem::parseLatestRelease($this->flags('{"version":"5.1.0"}')));
        $this->assertFalse(CSystem::parseLatestRelease($this->flags('not json')));
    }

    public function testACheckSendsTheEventAndStoresTheRelease()
    {
        $check = new w2p_TestUpdateCheck();
        $check->flagsAnswer = $this->flags('{"w2p_ver":"9.8.7"}');

        $this->assertSame(array('w2p_ver' => '9.8.7'), $check->checkForUpdates());

        $this->assertCount(2, $check->requests);
        $this->assertSame('https://stats.web2project.net/i/v0/e/', $check->requests[0]->url);
        $this->assertSame('w2p_update_check', $check->requests[0]->sent[0]['event']);
        $this->assertSame('https://stats.web2project.net/flags?v=2', $check->requests[1]->url);
        $this->assertSame(array('api_key' => 'phc_test_token', 'distinct_id' => $check->requests[0]->sent[0]['distinct_id']),
            $check->requests[1]->sent[0]);

        $this->assertSame('9.8.7', $this->config('available_version'));
        $this->assertSame('0', $this->config('available_version_security'));
        $this->assertSame('', $this->config('available_version_url'));
        $this->assertSame(date('Y-m-d'), substr((string) $this->config('system_update_last_check'), 0, 10));
    }

    public function testAFailedCheckChangesNothing()
    {
        $q = new w2p_Database_Query();
        $q->addTable('config');
        $q->addUpdate('config_value', '2001-01-01 00:00:00');
        $q->addWhere("config_name = 'system_update_last_check'");
        $q->exec();

        $check = new w2p_TestUpdateCheck();
        $check->flagsAnswer = '{"flags":{},"quotaLimited":["feature_flags"]}';
        $this->assertFalse($check->checkForUpdates());
        $this->assertFalse($this->config('available_version') ?: false);
        $this->assertSame('2001-01-01 00:00:00', $this->config('system_update_last_check'));
    }

    public function testWithoutATokenNothingIsSent()
    {
        $check = new w2p_NoTokenUpdateCheck();
        $this->assertFalse($check->checkForUpdates());
        $this->assertSame(array(), $check->requests);
    }

    public function testRequestsWithoutCurlPostJsonWithATimeout()
    {
        $request = new w2p_JsonRequestOptions('https://stats.web2project.net/i/v0/e/', 5);
        $options = $request->options('{"a":1}', 'application/json');
        $this->assertSame('POST', $options['http']['method']);
        $this->assertSame('{"a":1}', $options['http']['content']);
        $this->assertStringContainsString("Content-Type: application/json\r\n", $options['http']['header']);
        $this->assertSame(5, $options['http']['timeout']);
    }

    public function testAnUpdateCheckIsDueWeeklyAndRetriedDaily()
    {
        $now = strtotime('2026-12-08 12:00:00');
        $this->assertTrue(CSystem::updateCheckDue('', '', $now), 'never checked');
        $this->assertTrue(CSystem::updateCheckDue('2001-01-01 00:00:00', '', $now), 'the value 029 seeds');
        $this->assertTrue(CSystem::updateCheckDue('2026-12-01 12:00:00', '', $now), 'exactly 7 days');
        $this->assertFalse(CSystem::updateCheckDue('2026-12-01 12:00:01', '', $now), 'just under 7 days');
        $this->assertFalse(CSystem::updateCheckDue('2026-11-03 09:00:00', '2026-12-08 01:00:00', $now), 'failed today');
        $this->assertTrue(CSystem::updateCheckDue('2026-11-03 09:00:00', '2026-12-07 12:00:00', $now), 'failed yesterday');
        // The old check read only the days part of the gap: a month and two days read as 2.
        $this->assertTrue(CSystem::updateCheckDue('2026-11-06 12:00:00', '', $now));
    }

    public function testOnlyAnHttpsReleaseLinkIsKept()
    {
        $this->assertSame('https://github.com/web2project/web2project/releases/tag/v5.1.0',
            CSystem::releaseUrl(array('url' => ' https://github.com/web2project/web2project/releases/tag/v5.1.0 ')));
        $this->assertSame('', CSystem::releaseUrl(array('url' => 'javascript:alert(1)')));
        $this->assertSame('', CSystem::releaseUrl(array('url' => 'http://example.org/')));
        $this->assertSame('', CSystem::releaseUrl(array('url' => 'https://a.example/"onmouseover="x')));
        $this->assertSame('', CSystem::releaseUrl(array()));
    }

    public function testASecurityReleaseAndItsLinkAreStoredOutOfSystemConfiguration()
    {
        $check = new w2p_TestUpdateCheck();
        $check->flagsAnswer = $this->flags('{"w2p_ver":"9.8.7","security":true,"url":"https://example.org/notes"}');
        $check->checkForUpdates();

        $this->assertSame('1', $this->config('available_version_security'));
        $this->assertSame('https://example.org/notes', $this->config('available_version_url'));
        $q = new w2p_Database_Query();
        $q->addTable('config');
        $q->addQuery('DISTINCT config_group');
        $q->addWhere("config_name IN ('install_id', 'available_version_security', 'available_version_url', 'system_update_last_check')");
        $this->assertSame(array('internal'), $q->loadColumn());
    }

    public function testCronRunsTheCheckOnlyWhenItIsDueAndTurnedOn()
    {
        $q = new w2p_Database_Query();
        $q->addTable('config');
        $q->addUpdate('config_value', '2001-01-01 00:00:00');
        $q->addWhere("config_name = 'system_update_last_check'");
        $q->exec();

        $GLOBALS['w2Pconfig']['system_update_check'] = false;
        $check = new w2p_TestUpdateCheck();
        $check->hook_cron();
        $this->assertSame(array(), $check->requests, 'turned off');

        $GLOBALS['w2Pconfig']['system_update_check'] = true;
        $check = new w2p_TestUpdateCheck();
        $check->flagsAnswer = '{"flags":{},"quotaLimited":["feature_flags"]}';
        $check->hook_cron();
        $this->assertCount(2, $check->requests, 'due: it runs');
        $this->assertSame(date('Y-m-d'), substr($this->config('system_update_last_attempt'), 0, 10));
        $this->assertSame('2001-01-01 00:00:00', $this->config('system_update_last_check'));

        $check = new w2p_TestUpdateCheck();
        $check->flagsAnswer = $this->flags('{"w2p_ver":"9.8.7"}');
        $check->hook_cron();
        $this->assertSame(array(), $check->requests, 'it failed today: not again until tomorrow');

        $q = new w2p_Database_Query();
        $q->setDelete('config');
        $q->addWhere("config_name = 'system_update_last_attempt'");
        $q->exec();
        $check->hook_cron();
        $this->assertCount(2, $check->requests);
        $this->assertSame('9.8.7', $this->config('available_version'));

        $check = new w2p_TestUpdateCheck();
        $check->hook_cron();
        $this->assertSame(array(), $check->requests, 'checked today: not again for a week');
    }
}

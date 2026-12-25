<?php
/**
 * @package web2project\modules\core
 *
 * @todo remove declarations before the class
 */

class CSystem
{
    private $upgrader = null;
    protected $_w2Pconfig;

	/**
	 * The System module: upgrades and the update check.
	 */
	public function __construct() {
        $this->upgrader = new w2p_System_UpgradeManager();

        global $w2Pconfig;
        $this->_w2Pconfig = $w2Pconfig;
	}

    /**
     * Whether the database is missing migrations.
     */
    public function upgradeRequired() {
        $this->upgrader->getActionRequired();
        return $this->upgrader->upgradeRequired();
    }

    /**
     * Runs the missing migrations; returns the errors.
     */
    public function upgradeSystem() {
        $this->upgrader->getActionRequired();
        return $this->upgrader->upgradeSystem();
    }

    /**
     * The migrations the last upgrade applied.
     */
    public function getUpdatesApplied() {
        return $this->upgrader->getUpdatesApplied();
    }

    /**
     * The full report when the last upgradeSystem() stopped on an error, otherwise ''.
     */
    public function getFailureReport() {
        return $this->upgrader->getFailureReport();
    }

    /**
     * Runs the update check once every 7 days while "Check for updates" is
     * on. A check that got no usable answer is tried again a day later, not
     * on every cron run, so a PostHog outage doesn't repeat the event.
     *
     * @return void
     */
    public function hook_cron()
    {
        if (!w2PgetConfig('system_update_check', true)) {
            return;
        }
        $now = time();
        if (!static::updateCheckDue($this->_configValue('system_update_last_check'),
                $this->_configValue('system_update_last_attempt'), $now)) {
            return;
        }
        $this->_saveConfig('system_update_last_attempt', date('Y-m-d H:i:s', $now));
        $this->checkForUpdates();
    }

    /**
     * Whether the update check should run at $now: its last successful check
     * is 7 days old or more (or there was none), and its last attempt is a
     * day old or more. Both are 'Y-m-d H:i:s' strings, '' when never.
     *
     * @return bool
     */
    public static function updateCheckDue($lastCheck, $lastAttempt, $now)
    {
        $checked = strtotime((string) $lastCheck);
        if (false !== $checked && $checked > $now - 7 * 86400) {
            return false;
        }
        $attempted = strtotime((string) $lastAttempt);

        return false === $attempted || $attempted <= $now - 86400;
    }

    /**
     * Where the update check goes: PostHog, through its managed reverse proxy
     * on stats.web2project.net. The capture call records the install's
     * versions; the flags call returns the latest release.
     */
    const STATS_HOST = 'https://stats.web2project.net';
    /** The PostHog project token. It is public by design; empty turns the check off. */
    const STATS_TOKEN = 'phc_r6vUDoG9qXvMhuNgRrzHzCURKETKckdwDZMME3EpakoG';
    const STATS_EVENT = 'w2p_update_check';
    const STATS_RELEASE_FLAG = 'latest-release';
    const STATS_TIMEOUT = 5;

    /**
     * Sends this install's versions and stores the latest release from
     * PostHog. Returns the release (see parseLatestRelease()), or false when
     * there is no token or no usable answer; then nothing is stored and the
     * next run tries again.
     */
    public function checkForUpdates()
    {
        if ('' == static::STATS_TOKEN) {
            return false;
        }

        $event = $this->getUpdateCheckEvent();
        $capture = $this->_httpRequest(static::STATS_HOST . '/i/v0/e/');
        $capture->sendJson($event);

        $flags = $this->_httpRequest(static::STATS_HOST . '/flags?v=2');
        $response = $flags->sendJson(array(
            'api_key'     => static::STATS_TOKEN,
            'distinct_id' => $event['distinct_id'],
        ));
        $release = static::parseLatestRelease($response);
        if (false === $release) {
            return false;
        }

        $this->_saveConfig('available_version', $release['w2p_ver']);
        $this->_saveConfig('available_version_security', empty($release['security']) ? '0' : '1');
        $this->_saveConfig('available_version_url', static::releaseUrl($release));
        $this->_saveConfig('system_update_last_check', date('Y-m-d H:i:s'));

        return $release;
    }

    /**
     * The capture event: this install's random id and the versions of
     * web2project, its modules, PHP, the database and a few extensions.
     * Nothing about users, projects or the host; the person profile is off.
     *
     * @return array
     */
    public function getUpdateCheckEvent()
    {
        $AppUI = new w2p_Core_CAppUI();

        $q = new w2p_Database_Query();
        $q->addTable('modules');
        $q->addQuery('mod_directory, mod_version');
        $q->addWhere('mod_active = 1');
        $q->addOrder('mod_directory');
        $modules = $q->loadHashList();

        // The libraries' own versions; phpversion() would give PHP's for most.
        $extensions = array(
            'gd'     => function_exists('gd_info') ? (string) gd_info()['GD Version'] : '',
            'curl'   => function_exists('curl_version') ? (string) curl_version()['version'] : '',
            'libxml' => defined('LIBXML_DOTTED_VERSION') ? LIBXML_DOTTED_VERSION : '',
            'intl'   => defined('INTL_ICU_VERSION') ? INTL_ICU_VERSION : '',
            'tidy'   => function_exists('tidy_get_release') ? (string) tidy_get_release() : '',
        );

        return array(
            'api_key'     => static::STATS_TOKEN,
            'event'       => static::STATS_EVENT,
            'distinct_id' => $this->getInstallId(),
            'properties'  => array(
                '$process_person_profile' => false,
                'w2p_ver'       => $AppUI->getVersion(),
                'php_ver'       => PHP_VERSION,
                'db_type'       => (string) w2PgetConfig('dbtype', ''),
                'db_server_ver' => $this->_databaseServerVersion(),
                'db_client_ver' => function_exists('mysqli_get_client_info') ? (string) mysqli_get_client_info() : '',
                'os_family'     => PHP_OS_FAMILY,
                'sapi'          => php_sapi_name(),
                'locale'        => (string) w2PgetConfig('host_locale', 'en'),
                'ext'           => $extensions,
                'modules'       => $modules,
            ),
        );
    }

    /**
     * This install's random id, the event's distinct_id: a version 4 UUID,
     * made on the first check and kept in the config row install_id (group
     * internal, which System Configuration doesn't list). It is random rather
     * than MySQL's UUID(), which carries the host's MAC address and the time.
     */
    public function getInstallId()
    {
        $id = $this->_configValue('install_id');
        if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/', $id)) {
            return $id;
        }

        $bytes = random_bytes(16);
        $bytes[6] = chr(ord($bytes[6]) & 0x0f | 0x40);
        $bytes[8] = chr(ord($bytes[8]) & 0x3f | 0x80);
        $id = vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
        $this->_saveConfig('install_id', $id);

        return $id;
    }

    /**
     * Reads the latest release from a /flags?v=2 response: the payload of the
     * latest-release flag, a JSON string such as
     *   {"w2p_ver": "5.1.0", "security": true, "url": "...", "released": "2027-02-22"}
     * Returns that array with w2p_ver checked, or false when the request
     * failed, PostHog is over quota or had errors, the flag is missing or off,
     * or w2p_ver isn't a version number.
     */
    public static function parseLatestRelease($response)
    {
        $data = is_string($response) ? json_decode($response, true) : null;
        if (!is_array($data) || !empty($data['quotaLimited']) || !empty($data['errorsWhileComputingFlags'])) {
            return false;
        }
        $flag = $data['flags'][static::STATS_RELEASE_FLAG] ?? null;
        if (!is_array($flag) || empty($flag['enabled']) || !isset($flag['metadata']['payload'])) {
            return false;
        }
        $payload = $flag['metadata']['payload'];
        if (is_string($payload)) {
            $payload = json_decode($payload, true);
        }
        if (!is_array($payload) || !isset($payload['w2p_ver']) || !is_string($payload['w2p_ver'])
                || !preg_match('/^\d+\.\d+\.\d+$/', $payload['w2p_ver'])) {
            return false;
        }

        return $payload;
    }

    /**
     * The release notes link from the payload, if it is an https:// address
     * (it is shown in System Admin), otherwise ''.
     *
     * @param array $release
     */
    public static function releaseUrl(array $release)
    {
        $url = isset($release['url']) && is_string($release['url']) ? trim($release['url']) : '';

        return preg_match('#^https://[^\s"<>]+$#i', $url) ? $url : '';
    }

    /**
     * A request to $url, with the update check's timeout.
     *
     * @return w2p_Utilities_HTTPRequest
     */
    protected function _httpRequest($url)
    {
        return new w2p_Utilities_HTTPRequest($url, static::STATS_TIMEOUT);
    }

    /**
     * The database server's version, or an empty string.
     */
    protected function _databaseServerVersion()
    {
        global $db;
        if (is_object($db) && method_exists($db, 'ServerInfo')) {
            $info = $db->ServerInfo();
            return isset($info['version']) ? (string) $info['version'] : '';
        }

        return '';
    }

    /**
     * A configuration value, or an empty string.
     *
     * @return string
     */
    protected function _configValue($name)
    {
        $q = new w2p_Database_Query();
        $q->addTable('config');
        $q->addQuery('config_value');
        $q->addWhere('config_name = ' . $q->quote($name));

        return (string) $q->loadResult();
    }

    /**
     * Stores a config value, adding the row if it isn't there. The update
     * check's rows are in the group internal, which System Configuration
     * doesn't list; System Admin shows the results.
     *
     * @param string $group
     *
     * @return void
     */
    protected function _saveConfig($name, $value, $group = 'internal')
    {
        $q = new w2p_Database_Query();
        $q->addTable('config');
        $q->addQuery('COUNT(*)');
        $q->addWhere('config_name = ' . $q->quote($name));
        $exists = (int) $q->loadResult();

        $q = new w2p_Database_Query();
        $q->addTable('config');
        if ($exists) {
            $q->addUpdate('config_value', $value);
            $q->addWhere('config_name = ' . $q->quote($name));
        } else {
            $q->addInsert('config_name', $name);
            $q->addInsert('config_value', $value);
            $q->addInsert('config_group', $group);
            $q->addInsert('config_type', 'text');
        }
        $q->exec();
    }
}

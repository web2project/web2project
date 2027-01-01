<?php
/**
 * The Application User Interface Class.
 *
 * @package web2project\core
 * @author  Andrew Eddie <eddieajau@users.sourceforge.net>
 *
 * @todo refactor to w2p/System/AppUI
 */

class w2p_Core_CAppUI
{

    /**
     * @var array generic array for holding the state of anything
     */
    public $state = null;

    /**
     * @var int
     */
    public $user_id = null;

    /**
     * @var int the user's own contact record
     */
    public $user_contact = null;

    /**
     * @var string
     */
    public $user_first_name = null;

    /**
     * @var string
     */
    public $user_last_name = null;

    /**
     * @var string
     */
    public $user_display_name = null;

    /**
     * @var int|string|null
     */
    public $user_company = null;

    /**
     * @var int
     */
    public $user_department = null;

    /**
     * @var string
     */
    public $user_email = null;

    /**
     * @var int
     */
    public $user_type = null;

    /**
     * The authentication state copied into this user's session at login.
     *
     * @var string|null
     */
    public $user_status = null;

    /**
     * @var int|null
     */
    public $user_auth_epoch = null;

    /**
     * Whether the database has the authentication-state migration.
     *
     * @var bool
     */
    public $user_auth_state_available = false;

    /**
     * @var array
     */
    public $user_prefs = null;

    /**
     * @var int Unix time stamp
     */
    public $day_selected = null;
    // localisation
    /**
     * @var string
     */
    public $user_locale = null;

    /**
     * @var array<int, mixed>|null
     */
    public $user_lang = null;

    /**
     * @var string
     */
    public $base_locale = 'en'; // do not change - the base 'keys' will always be in english

    /**
     * @var string Message string
     */
    public $msg = '';

    /**
     * @var int|string
     */
    public $msgNo = '';

    /**
     * @var string Default page for a redirect call
     */
    public $defaultRedirect = '';

    /**
     * @var array Configuration variable array
     */
    public $cfg = null;

    /**
     * @var int|null Version major
     */
    public $version_major = null;

    /**
     * @var int|null Version minor
     */
    public $version_minor = null;

    /**
     * @var int|null Version patch level
     */
    public $version_patch = null;

    /**
     * @var string Version string
     */
    public $version_string = null;

    /**
     * @var int for register log ID
     */
    public $last_insert_id = null;

    /**
     * @var string
     */
    public $user_style = null;

    public $long_date_format = null;
    protected $objStore = null;

    /**
     * The session's form token (CSRF protection), see getFormToken().
     *
     * @var string
     */
    public $__nonce = '';

    /**
     * The project a module last worked with (set by modules and the theme).
     *
     * @var int
     */
    public $project_id = 0;

    /**
     * Whether the title block already drew the top of the content box.
     *
     * @var bool
     */
    public $boxTopRendered = false;

    /**
     * The attendees (comma-separated user ids) of the event being saved, so
     * the event form can show them again when the save fails.
     *
     * @var string
     */
    public $_assigned = '';

    /**
     * Holds an array of additional javascript files to be loaded
     * in the footer of the page
     *
     * @var array
     */
    protected $footerJavascriptFiles = array();

    /**
     * CAppUI Constructor
     */
    public function __construct()
    {
        $this->state = array();

        $this->user_id = -1;
        $this->user_first_name = '';
        $this->user_last_name = '';
        $this->user_company = 0;
        $this->user_department = 0;
        $this->user_type = 0;

        // cfg['locale_warn'] is the only cfgVariable stored in session data (for security reasons)
        // this guarants the functionality of this->setWarning
        $this->cfg['locale_warn'] = w2PgetConfig('locale_warn');

        $this->project_id = 0;

        $this->defaultRedirect = '';
        // set up the default preferences
        $this->setUserLocale($this->base_locale);
        $this->user_prefs = array();
    }

    /**
     * Used to load a php class file from the module directory
     *
     * @param string $name The class root file name (excluding .ajax.php)
     *
     * @return string|null The path to the include file
     */
    public function getModuleAjax($name = null)
    {
        if ($name) {
            return W2P_BASE_DIR . '/modules/' . $name . '/' . $name . '.ajax.php';
        }
    }

    /**
     * Determines the version.
     *
     * @return string value indicating the current web2project version
     */
    public function getVersion()
    {
        if (!isset($this->version_major)) {
            include W2P_BASE_DIR . '/includes/version.php';
            $this->version_major = $w2p_version_major;
            $this->version_minor = $w2p_version_minor;
            $this->version_patch = $w2p_version_patch;
            $this->version_string = $this->version_major . '.' . $this->version_minor;
            if (isset($this->version_patch)) {
                $this->version_string .= '.' . $this->version_patch;
            }
            if (isset($w2p_version_prepatch)) {
                $this->version_string .= '-' . $w2p_version_prepatch;
            }
        }
        return $this->version_string;
    }

    /**
     * The current time in the user's time zone (see formatTZAwareTime()).
     *
     * @deprecated
     */
    public function getTZAwareTime()
    {
        return $this->formatTZAwareTime();
    }

    /**
     * Converts a date and time in the user's time zone to UTC, the time zone
     * the database stores.
     *
     * @param string $format
     */
    public function convertToSystemTZ($datetime = '', $format = 'Y-m-d H:i:s')
    {
        $userTZ = $this->getPref('TIMEZONE');
        if ($userTZ === null || $userTZ == '') {
            // Avoid deprecated null to DateTimeZone
            $userTZ = date_default_timezone_get();
        }
        $userTimezone = new DateTimeZone($userTZ);

        $systemTimezone = new DateTimeZone('UTC');

        $ts = new DateTime((string) $datetime, $userTimezone);
        $ts->setTimezone($systemTimezone);

        return $ts->format($format);
    }

    /**
     * This converts the date from the GMT/UTC value stored in the database to the
     *   user-specific timezone specified by the user.
     *
     * @param string $format
     */
    public function formatTZAwareTime($datetime = '', $format = '')
    {
        $userTimezone = $this->getPref('TIMEZONE');
        $userTimezone = ('' == $userTimezone) ? 'UTC' : $userTimezone;
        $userTZ = new DateTimeZone($userTimezone);
        $systemTZ = new DateTimeZone('UTC');
        $ts = new DateTime((string) $datetime, $systemTZ);
        $ts->setTimezone($userTZ);

        if ('' == $format) {
            $df = $this->getPref('FULLDATEFORMAT');
        } else {
            $df = $format;
            $ts = new w2p_Utilities_Date($ts->format('Y-m-d H:i:s'));
        }

        return $ts->format($df);
    }

    /**
     * Sets the user's theme preference to the installed theme (W2P_UISTYLE).
     *
     * @return void
     */
    public function setStyle()
    {
        // the interface style is no longer selectable
        $this->setPref('UISTYLE', W2P_UISTYLE);
    }

    /**
     * This creates and returns a theme object (which extends w2p_Theme_Base)
     *  which is then used for all templating, etc.
     *
     * @return w2p_Theme_Base object
     */
    public function getTheme() : w2p_Theme_Base
    {
        $this->setStyle();
        require_once W2P_BASE_DIR . '/style/' . W2P_UISTYLE . '/overrides.php';
        $uiClass = 'style_' . W2P_UISTYLE;

        return new $uiClass($this);
    }

    /**
     * Checks that the current user preferred style is valid/exists.
     *
     * @deprecated
     *
     * @return void
     */
    public function checkStyle()
    {
        trigger_error("AppUI->checkStyle() has been deprecated in v3.0 and will be removed in v6.0. Please use AppUI->setStyle() instead.", E_USER_NOTICE);

        $this->setStyle();
    }

    /**
     * Deprecated: use w2p_FileSystem_Loader::readDirs().
     *
     * @deprecated
     */
    public function readDirs($path)
    {
        trigger_error("AppUI->readDirs() has been deprecated in v3.0 and will be removed in v6.0. Please use w2p_FileSystem_Loader->readDirs() instead.", E_USER_NOTICE);

        $loader = new w2p_FileSystem_Loader();
        return $loader->readDirs($path);
    }

    /**
     * Deprecated: use w2p_FileSystem_Loader::readFiles().
     *
     * @deprecated v3.0, removed in v6.0: use w2p_FileSystem_Loader::readFiles()
     * @param string $filter
     */
    public function readFiles($path, $filter = '.')
    {
        trigger_error("CAppUI->readFiles() has been deprecated in v3.0 and will be removed in v6.0. Please use w2p_FileSystem_Loader->readFiles() instead.", E_USER_NOTICE);

        $loader = new w2p_FileSystem_Loader();
        return $loader->readFiles($path, $filter);
    }

    /**
     * Deprecated: use w2p_FileSystem_Loader::checkFileName().
     *
     * @deprecated v3.0, removed in v6.0: use w2p_FileSystem_Loader::checkFileName()
     */
    public function checkFileName($file)
    {
        trigger_error("CAppUI->checkFileName() has been deprecated in v3.0 and will be removed in v6.0. Please use w2p_FileSystem_Loader->checkFileName() instead.", E_USER_NOTICE);

        $loader = new w2p_FileSystem_Loader();
        return $loader->checkFileName($file);
    }

    /**
     * Deprecated: use w2p_FileSystem_Loader::makeFileNameSafe().
     *
     * @deprecated
     */
    public function makeFileNameSafe($file)
    {
        trigger_error("AppUI->makeFileNameSafe() has been deprecated in v3.0 and will be removed in v6.0. Please use w2p_FileSystem_Loader->makeFileNameSafe() instead.", E_USER_NOTICE);

        $loader = new w2p_FileSystem_Loader();
        return $loader->makeFileNameSafe($file);
    }

    /**
     * Sets the user locale.
     *
     * Looks in the user preferences first.  If this value has not been set by the user it uses the system default set in config.php.
     *
     * @param string $loc Locale abbreviation corresponding to the sub-directory name in the locales directory (usually the abbreviated language code).
     * @param bool   $set Whether to apply it to the session; when false the
     *   locale is only worked out and returned
     *
     * @return array<int, mixed> the locale details: locale and character
     *   set, language, locale, base locale
     */
    public function setUserLocale($loc = '', $set = true)
    {
        global $locale_char_set;

        $LANGUAGES = $this->loadLanguages();

        if (!$loc) {
            $loc = isset($this->user_prefs['LOCALE']) ? $this->user_prefs['LOCALE'] : w2PgetConfig('host_locale');
        }

        if (isset($LANGUAGES[$loc])) {
            $lang = $LANGUAGES[$loc];
        } else {
            // Need to try and find the language the user is using, find the first one
            // that has this as the language part
            $parts = explode('_', (string) $loc, 2);
            $loc = $this->findLanguage($parts[0], isset($parts[1]) ? $parts[1] : false);
            if (null === $loc) {
                // The user's (or the host's) language isn't installed: use English.
                $loc = 'en_US';
            }
            $lang = isset($LANGUAGES[$loc]) ? $LANGUAGES[$loc] : array('en', 'English', 'English', 'en_US', 'utf-8');
        }
        list($base_locale, $notUsed, $notUsed2, $default_language, $lcs) = $lang;
        if (!isset($lcs)) {
            $lcs = (isset($locale_char_set)) ? $locale_char_set : 'utf-8';
        }
        $user_lang = array($loc . '.' . $lcs, $default_language, $loc, $base_locale);

        if ($set) {
            $this->user_locale = $base_locale;
            $this->user_lang = $user_lang;
            $locale_char_set = $lcs;
        }

        return $user_lang;
    }

    /**
     * Loads the user's language: its locales.php (LOCALE_FIRST_DAY and the
     * other locale settings) and its translations (locales/core.php).
     *
     * Falls back to English when the language isn't installed, so a
     * preference naming a removed language can't break the calendars.
     * Call setUserLocale() first.
     *
     * @return void
     */
    public function loadLocale()
    {
        // locales.php and core.php run in this scope; give them the globals
        // they read or set.
        global $locale_char_set, $m, $perms, $w2Pconfig;
        $AppUI = $this;

        if ('' == (string) $this->user_locale
            || !file_exists(W2P_BASE_DIR . '/locales/' . $this->user_locale . '/locales.php')) {
            $this->user_locale = 'en';
        }
        // locales.php defines constants, which can't change later in the
        // request (saving preferences loads the language a second time).
        if (!defined('LOCALE_FIRST_DAY')) {
            include W2P_BASE_DIR . '/locales/' . $this->user_locale . '/locales.php';
        }
        include W2P_BASE_DIR . '/locales/core.php';
    }

    /**
     * The installed locale code for a language and, optionally, a country
     * (such as "en_US"); the language's first locale when the country has
     * none.
     *
     * @param string       $language
     * @param string|false $country
     */
    public function findLanguage($language, $country = false)
    {
        $LANGUAGES = $this->loadLanguages();
        $language = strtolower($language);
        if ($country) {
            $country = strtoupper($country);
            // Try constructing the code again
            $code = $language . '_' . $country;
            if (isset($LANGUAGES[$code])) {
                return $code;
            }
        }

        // Just use the country code and try and find it in the
        // languages list.
        $first_entry = null;
        foreach ($LANGUAGES as $lang => $notUsed) {
            list($l, $c) = explode('_', $lang);
            if ($l == $language) {
                if (!$first_entry) {
                    $first_entry = $lang;
                }
                if ($country && $c == $country) {
                    return $lang;
                }
            }
        }
        return $first_entry;
    }

    /**
     * The installed languages, from each locales/<dir>/lang.php.
     *
     * Read once per request (scanning locales/ is cheap), not kept in the
     * session, so a language added or removed shows up without logging out.
     *
     * @return array<string, array<int, string>>
     */
    public function loadLanguages()
    {
        static $languages = null;

        if (null === $languages) {
            $LANGUAGES = array();
            $loader = new w2p_FileSystem_Loader();
            $langs = $loader->readDirs('locales');
            foreach ($langs as $lang) {
                if (file_exists(W2P_BASE_DIR . '/locales/' . $lang . '/lang.php')) {
                    include W2P_BASE_DIR . '/locales/' . $lang . '/lang.php';
                }
            }
            $languages = $LANGUAGES;
        }
        // Sessions from before this change still carry the old cache.
        unset($_SESSION['LANGUAGES']);

        return $languages;
    }

    /**
     * Translate string to the local language [same form as the gettext abbreviation]
     *
     * This is the order of precedence:
     * <ul>
     * <li>If the key exists in the lang array, return the value of the key
     * <li>If no key exists and the base lang is the same as the local lang, just return the string
     * <li>If this is not the base lang, then return string with a red star appended to show
     * that a translation is required.
     * </ul>
     *
     * @param string|array<string> $str The string to translate
     * @param int $flags Option flags, can be case handling or'd with output styles
     *
     * @return string
     */
    public function _($str, $flags = 0)
    {
        if (is_array($str)) {
            $translated = array();
            foreach ($str as $s) {
                $translated[] = $this->__($s, $flags);
            }
            return implode(' ', $translated);
        } else {
            return $this->__($str, $flags);
        }
    }

    /**
     * Translates $str, changing its case as $flags asks (UI_CASE_*); the work
     * behind _().
     *
     * @param int $flags
     */
    public function __($str, $flags = 0)
    {
        $str = trim((string) $str);
        if (empty($str)) {
            return '';
        }
        $x = isset($GLOBALS['translate'][$str]) ? $GLOBALS['translate'][$str] : '';

        if ($x) {
            $str = $x;
        } elseif (w2PgetConfig('locale_warn')) {
            if ($this->base_locale != $this->user_locale || ($this->base_locale == $this->user_locale && !in_array($str, $GLOBALS['translate']))) {
                $str .= w2PgetConfig('locale_alert');
            }
        }
        switch ($flags & UI_CASE_MASK) {
            case UI_CASE_UPPER:
                $str = strtoupper($str);
                break;
            case UI_CASE_LOWER:
                $str = strtolower($str);
                break;
            case UI_CASE_UPPERFIRST:
                $str = ucwords($str);
                break;
        }
        /* Altered to support multiple styles of output, to fix
         * bugs where the same output style cannot be used succesfully
         * for both javascript and HTML output.
         * PLEASE NOTE: The default is currently UI_OUTPUT_HTML,
         * which is different to the previous version (which was
         * effectively UI_OUTPUT_RAW).  If this causes problems,
         * and they are localised, then use UI_OUTPUT_RAW in the
         * offending call.  If they are widespread, change the
         * default to UI_OUTPUT_RAW and use the other options
         * where appropriate.
         * AJD - 2004-12-10
         */
        global $locale_char_set;

        if (!$locale_char_set) {
            $locale_char_set = 'utf-8';
        }

        switch ($flags & UI_OUTPUT_MASK) {
            case UI_OUTPUT_HTML:
                $str = htmlspecialchars(stripslashes($str), ENT_COMPAT, $locale_char_set);
                $str = nl2br($str);
                break;
            case UI_OUTPUT_JS:
                $str = addslashes(stripslashes($str)); //, ENT_COMPAT, $locale_char_set);
                break;
            case UI_OUTPUT_RAW:
                $str = stripslashes($str);
                break;
        }
        return $str;
    }

    /**
     * Set the display of warning for untranslated strings
     *
     * @param bool $state
     */
    public function setWarning($state = true)
    {
        $temp = $this->cfg['locale_warn'];
        $this->cfg['locale_warn'] = $state;
        return $temp;
    }

    /**
     * Resets the internal variable
     *
     * @return void
     */
    public function resetPlace()
    {
        $this->state['SAVEDPLACE'] = '';
    }

    /**
     * Get the saved place (usually one that could contain an edit button)
     *
     * @return string
     */
    public function getPlace()
    {
        return $this->state['SAVEDPLACE'];
    }

    /**
     * The token every form that changes data must post as __nonce. It is
     *   random, made once per session (a new CAppUI is made at login and
     *   logout), and checked for every dosql request in index.php.
     *
     * @return string
     */
    public function getFormToken()
    {
        if (!is_string($this->__nonce) || 64 != strlen($this->__nonce)) {
            $this->__nonce = bin2hex(random_bytes(32));
        }

        return $this->__nonce;
    }

    /**
     * Whether $token is this session's form token (compared in constant
     * time).
     *
     * @param mixed $token the posted __nonce
     *
     * @return bool
     */
    public function checkFormToken($token)
    {
        return is_string($token) && is_string($this->__nonce) && 64 == strlen($this->__nonce)
            && hash_equals($this->__nonce, $token);
    }

    /**
     * Provides a way to temporary store an object from call to call.
     *
     * Primarily useful for holding an object after a failed validation check
     * without it actually being saved. The next page restores it with
     * restoreObject().
     *
     * @param object $obj The item to be temporarily stored
     *
     * @return void
     */
    public function holdObject($obj)
    {
        $this->objStore = $obj;
    }

    /**
     * Returns the object held after a failed save (holdObject()), once.
     *
     * Pass the edit page's own object (its key already set) and the held
     * one is only returned when it is the same record: same class, same
     * id. Otherwise a failed link save would be restored into the next
     * contact form (fatal: CLink::isUser()), or a failed save of task 5
     * shown, and saved, as task 9.
     *
     * @param object|null $expected
     *
     * @return object|null
     */
    public function restoreObject($expected = null)
    {
        $obj = $this->objStore;
        $this->objStore = null;

        if (null === $expected || null === $obj) {
            return $obj;
        }
        if (!is_object($obj) || get_class($obj) !== get_class($expected)) {
            return null;
        }
        if (method_exists($expected, 'getId') && (int) $obj->getId() !== (int) $expected->getId()) {
            return null;
        }

        return $obj;
    }

    /**
     * Redirects the browser to a new page.
     *
     * It is generally used to prevent nasties from doing a browser refresh after a db update.  The
     * method deliberately does not use javascript to effect the redirect.
     *
     * @param string $params The URL query string to append to the URL
     * @param string $hist A marker for a historic 'place, only -1 or an empty string is valid.
     *
     * @return never
     */
    public function redirect($params = '', $hist = '')
    {
        session_write_close();
        // are the params empty
        if (!$params) {
            // has a place been saved
            $params = !empty($this->state['SAVEDPLACE' . $hist]) ? $this->state['SAVEDPLACE' . $hist] : $this->defaultRedirect;
        }
        // The session id is never put in the URL: it travels in the session
        // cookie only, so it can't leak through logs, history or Referer.
        ob_implicit_flush(); // Ensure any buffering is disabled.
        header('Location: index.php?' . $params);
        exit(); // stop the PHP execution
    }

    /**
     * Set the page message.
     *
     * The page message is displayed above the title block and then again
     * at the end of the page.
     *
     * IMPORTANT: Please note that append should not be used, since for some
     * languagues atomic-wise translation doesn't work. Append should be
     * deprecated.
     *
     * @param mixed $msg The (untranslated) message
     * @param int $msgNo The type of message
     * @param bool $append If true, $msg is appended to the current string otherwise
     * the existing message is overwritten with $msg.
     *
     * @return void
     */
    public function setMsg($msg, $msgNo = 0, $append = false)
    {
        $this->msgNo = $msgNo;

        if (is_array($msg)) {
            $tmp_msg = '';
            foreach ($msg as $value) {
                $tmp_msg .= $this->_($value, UI_OUTPUT_RAW) . '<br />';
            }
            $tmp_msg = trim($tmp_msg, '<br />');
            $this->msg = ($append) ? $this->msg . ' ' . $tmp_msg : $tmp_msg;
        } else {
            $msg = $this->_($msg, UI_OUTPUT_RAW);
            $this->msg = ($append) ? $this->msg . ' ' . $msg : $msg;
        }
    }

    /**
     * Display the formatted message and icon
     *
     * @param bool $reset If true the current message state is cleared.
     */
    public function getMsg($reset = true)
    {
        $msg = $this->msg;
        $class = 'message';
        $alert = 'info';

        switch ($this->msgNo) {
            case UI_MSG_ALERT:
                $img = w2PshowImage('rc-gui-status-downgr.png');
                break;
            case UI_MSG_WARNING:
                $img = w2PshowImage('rc-gui-status-downgr.png');
                $class = 'warning';
                $alert = 'warning';
                break;
            case UI_MSG_ERROR:
                $img = w2PshowImage('stock_cancel-16.png');
                $class = 'error';
                $alert = 'danger';
                break;
            case UI_MSG_OK:
            default:
                $img = w2PshowImage('stock_ok-16.png');
                $alert = 'success';
                break;
        }
        if ($reset) {
            $this->msg = '';
            $this->msgNo = 0;
        }
        return $msg ? '<div class="alert alert-' . $alert . ' d-flex align-items-center gap-2 py-2 w2p-message" role="alert">' .
            $img . '<span class="' . $class . '">' . $msg . '</span></div>' : '';
    }

    /**
     * Set the value of a temporary state variable.
     *
     * The state is only held for the duration of a session.  It is not stored in the database.
     * Also do not set the value if it is unset.
     *
     * @param string $label The label or key of the state variable
     * @param mixed $value Value to assign to the label/key
     *
     * @return void
     */
    public function setState($label, $value = null)
    {
        if (isset($value)) {
            $this->state[$label] = $value;
        }
    }

    /**
     * Get the value of a temporary state variable.
     * If a default value is supplied and no value is found, set the default.
     *
     * @return mixed
     */
    public function getState($label, $default_value = null)
    {
        if (array_key_exists($label, $this->state)) {
            return $this->state[$label];
        } else {
            if (isset($default_value)) {
                $this->setState($label, $default_value);
                return $default_value;
            } else {
                return null;
            }
        }
    }

    /**
     * Stores an integer page state, from $valueArray[$name] when it is set,
     * else keeps the stored one or $default_value, and returns it.
     *
     * @param string $name
     */
    public function processIntState($label, $valueArray = array(), $name = '', $default_value = 0)
    {
        if (isset($valueArray)) {
            if (isset($valueArray[$name])) {
                $this->setState($label, (int) $valueArray[$name]);
            } else {
                if ($this->getState($label) === null) {
                    $this->setState($label, (int) $default_value);
                }
            }
        } else {
            $this->setState($label, (int) $default_value);
        }
        return $this->getState($label);
    }

    /**
     * A page state from $value when given, else the stored state, the user's
     * $prefname preference or $default_value (stored for next time).
     */
    public function checkPrefState($label, $value, $prefname, $default_value = null)
    {
        // Check if we currently have it set
        if (isset($value)) {
            $result = $value;
            $this->state[$label] = $value;
        } else
        if (array_key_exists($label, $this->state)) {
            $result = $this->state[$label];
        } else
        if (($pref = $this->getPref($prefname)) !== null) {
            $this->state[$label] = $pref;
            $result = $pref;
        } else
        if (isset($default_value)) {
            $this->state[$label] = $default_value;
            $result = $default_value;
        } else {
            $result = null;
        }
        return $result;
    }

    /**
     * Builds a user context without authenticating or changing session state.
     *
     * The caller is responsible for authenticating the user and installing this
     * context as the request's AppUI before constructing model objects.
     *
     * @param int         $userId
     * @param string|null $timezone
     *
     * @return self
     */
    public static function forUser(int $userId, ?string $timezone = null): self
    {
        if ($userId < 1) {
            throw new \Web2project\Exceptions\NotFound('The requested user was not found.');
        }
        if (null !== $timezone) {
            new \DateTimeZone($timezone);
        }

        $hadLocaleCharset = array_key_exists('locale_char_set', $GLOBALS);
        $localeCharset = $GLOBALS['locale_char_set'] ?? null;
        try {
            $context = new self();
            if (!$context->loadUserFields($userId)) {
                throw new \Web2project\Exceptions\NotFound('The requested user was not found.');
            }

            $context->loadUserPreferences();
            if (null !== $timezone) {
                $context->setPref('TIMEZONE', $timezone);
            }

            return $context;
        } finally {
            if ($hadLocaleCharset) {
                $GLOBALS['locale_char_set'] = $localeCharset;
            } else {
                unset($GLOBALS['locale_char_set']);
            }
        }
    }

    /**
     * Loads the profile fields shared by password login and stateless contexts.
     *
     * @param int         $userId
     * @param string|null $username
     *
     * @return bool
     */
    private function loadUserFields(int $userId, ?string $username = null): bool
    {
        $q = new w2p_Database_Query;
        $q->addTable('users');
        $q->addQuery('user_id, user_contact, contact_first_name as user_first_name, ' .
            'contact_last_name as user_last_name, ' .
            'contact_company as user_company, contact_department as user_department, user_type');
        $q->addJoin('contacts', 'con', 'con.contact_id = user_contact', 'inner');

        /* Begin Hack */
        /*
         * This is a particularly annoying hack but I don't know of a better
         *   way to resolve #457. In v2.0, there was a refactoring to allow for
         *   muliple contact methods which resulted in the contact_email being
         *   removed from the contacts table. If the user is upgrading from
         *   v1.x and they try to log in before applying the database, crash.
         *   Info: http://bugs.web2project.net/view.php?id=457
         * This hack was deprecated in dbVersion 26 for v2.2 in December 2010.
         */

        $qTest = new w2p_Database_Query();
        $qTest->addTable('w2pversion');
        $qTest->addQuery('max(db_version)');
        $dbVersion = $qTest->loadResult();
        if (false === $dbVersion) {
            throw new \RuntimeException('The database version could not be read.');
        }

        $this->user_status = 'active';
        $this->user_auth_epoch = 0;
        $this->user_auth_state_available = $dbVersion >= 81;
        if ($this->user_auth_state_available) {
            $q->addQuery('user_status, user_auth_epoch');
        }
        if ($dbVersion >= 21 && $dbVersion < 26) {
            $q->leftJoin('contacts_methods', 'cm', 'cm.contact_id = con.contact_id');
            $q->addWhere("cm.method_name = 'email_primary'");
            $q->addQuery('cm.method_value AS user_email');
        }
        if ($dbVersion < 29) {
            $q->addQuery("CONCAT(contact_first_name, ' ', contact_last_name) as user_display_name");
        } else {
            $q->addQuery('contact_display_name as user_display_name');
        }

        /* End Hack */

        $where = 'user_id = ' . $userId;
        if (null !== $username) {
            $where .= ' AND user_username = ' . $q->quote($username);
        }
        $q->addWhere($where);

        return $q->loadObject($this) && 'active' === $this->user_status;
    }

    /**
     * Loads the preferences and presentation settings for the current user.
     */
    private function loadUserPreferences(): void
    {
        $this->loadPrefs((int) $this->user_id);
        $this->setUserLocale();
        $this->setStyle();
    }

    /**
     * Login function
     *
     * @param string $username The user login name
     * @param string $password The user password
     *
     * @return bool True if successful, false if not
     */
    public function login($username, $password)
    {
        $auth_method = w2PgetConfig('auth_method', 'sql');
        if ($_POST['login'] != 'login' && $_POST['login'] != $this->_('login', UI_OUTPUT_RAW) && $_REQUEST['login'] != $auth_method) {
            die('You have chosen to log in using an unsupported or disabled login method');
        }
        $auth = &getauth($auth_method);

        $username = preg_replace("/[^A-Za-z0-9._@-]/", "", $username);
        $username = trim($username);
        $password = trim($password);

        if (!$auth->authenticate($username, $password)) {
            return false;
        }

        $user_id = $auth->userId($username);
        $username = $auth->username; // Some authentication schemes may collect username in various ways.
        // Now that the password has been checked, see if they are allowed to
        // access the system
        if (!isset($GLOBALS['acl'])) {
            $GLOBALS['acl'] = new w2p_Extensions_Permissions();
        }
        if (!$GLOBALS['acl']->checkLogin($user_id)) {
            dprint(__file__, __line__, 1, 'Permission check failed');
            return false;
        }

        if (!$this->loadUserFields((int) $user_id, (string) $username)) {
            dprint(__file__, __line__, 1, 'Failed to load user information');
            return false;
        }

        // Signed in: switch to a new session id and drop the old one, so an
        // id that was set or seen before login (session fixation) is useless.
        if (PHP_SESSION_ACTIVE == session_status()) {
            session_regenerate_id(true);
        }

        $this->loadUserPreferences();

        return true;
    }

    /*     * **********************************************************************************************************************
      /**
     * @Function for regiser log in dotprojet table "user_access_log"
     */

    /**
     * Records the user's sign-in in user_access_log.
     *
     * @return void
     */
    public function registerLogin()
    {
        $userId = ($this->user_id > 0) ? $this->user_id : 1;

        $q = new w2p_Database_Query;
        $q->addTable('user_access_log');
        $q->addInsert('user_id', '' . $userId);
        $q->addInsert('date_time_in', "'" . $q->dbfnNowWithTZ() . "'", false, true);
        $q->addInsert('user_ip', $_SERVER['REMOTE_ADDR']);
        if (!$q->exec()) {
            $q->clear();
            if ($this->user_auth_state_available) {
                throw new RuntimeException('The user login could not be recorded.');
            }
            // Before the upgrade (db_version < 81) a failed record doesn't
            // stop the login, or the admin couldn't reach Apply System
            // Updates. 3.x's migration 056 dropped this table's
            // AUTO_INCREMENT, and 4.0's 058 puts it back.
            error_log('web2project: the login could not be recorded in user_access_log; run Apply System Updates.');
            $this->last_insert_id = 0;
            return;
        }
        // The session and "last action" tracking use this id (it was lost
        // when db_insert_id() was removed).
        $this->last_insert_id = (int) $q->_db->insert_id();

        $q->clear();
        if (!$this->user_auth_state_available) {
            return;
        }

        $q->addTable('users');
        $q->addUpdate('user_last_login', "'" . $q->dbfnNowWithTZ() . "'", false, true);
        $q->addWhere('user_id = ' . (int) $userId);
        if (!$q->exec()) {
            $q->clear();
            throw new RuntimeException('The user last-login time could not be updated.');
        }
        $q->clear();
    }

    /**
     * Records the user's sign-out in user_access_log: the given entry, or
     * every open one of that user.
     *
     * @Function for register log out in web2project table "user_acces_log"
     *
     * @return void
     */
    public function registerLogout($user_id, $access_log_id = 0)
    {
        if ($user_id > 0) {
            $q = new w2p_Database_Query;
            $q->addTable('user_access_log');
            $q->addUpdate('date_time_out', "'" . $q->dbfnNowWithTZ() . "'", false, true);
            $q->addWhere('user_id = ' . (int) $user_id . ' AND date_time_out IS NULL');
            // only the login that is ending; the user may be logged in elsewhere
            if ((int) $access_log_id > 0) {
                $q->addWhere('user_access_log_id = ' . (int) $access_log_id);
            }
            $q->exec();
        }
    }

    /**
     * Records the time of the user's last request on their user_access_log
     * entry.
     *
     * @Function for update table user_acces_log in field date_time_lost_action
     *
     * @return void
     */
    public function updateLastAction($last_insert_id)
    {
        if ($last_insert_id > 0) {
            $q = new w2p_Database_Query;
            $q->addTable('user_access_log');
            $q->addUpdate('date_time_last_action', "'" . $q->dbfnNowWithTZ() . "'", false, true);
            $q->addWhere('user_access_log_id = ' . (int) $last_insert_id);
            $q->exec();
        }
    }

    /**
     * Deprecated since 2.0; does nothing.
     *
     * @deprecated
     *
     * @return void
     */
    public function logout()
    {
        trigger_error("The AppUI->logout() method has been deprecated in 2.0 and will be removed in v6.0. Please use CCompany->projects() instead.", E_USER_NOTICE );
    }

    /**
     * Checks whether there is any user logged in.
     */
    public function doLogin()
    {
        return ($this->user_id < 0) ? true : false;
    }

    /**
     * Gets the value of the specified user preference
     *
     * @param string $name Name of the preference
     */
    public function getPref($name)
    {
        $value = isset($this->user_prefs[$name]) ? $this->user_prefs[$name] : '';

        // Callers pass TIMEZONE straight to DateTimeZone / convertTZ(), so it
        // is always a zone PHP knows: an empty or unknown preference gives
        // the system time zone.
        return ('TIMEZONE' === $name) ? w2PvalidTimezone($value) : $value;
    }

    /**
     * Sets the value of a user preference specified by name
     *
     * @param string $name Name of the preference
     * @param mixed $val The value of the preference
     *
     * @return void
     */
    public function setPref($name, $val)
    {
        $this->user_prefs[$name] = $val;
    }

    /**
     * Loads the stored user preferences from the database into the internal
     * preferences variable.
     *
     * @param int $uid User id number
     * @param bool $return If false (default) then sture internally, if true return pref array
     */
    public function loadPrefs($uid = 0, $return = false)
    {
        // Temp pref object to store result in

        $q = new w2p_Database_Query;
        $q->addTable('user_preferences');
        $q->addQuery('pref_name, pref_value');
        $q->addWhere('pref_user = ' . (int) $uid);
        $prefs = $q->loadHashList();

        $df = $this->getPref('SHDATEFORMAT');
        $df .= ' ' . $this->getPref('TIMEFORMAT');
        $prefs['DISPLAYFORMAT'] = $df;

        $cal_df = $df;
        $cal_df = str_replace('%S', '%s', $cal_df);
        $cal_df = str_replace('%M', '%i', $cal_df);
        $cal_df = str_replace('%p', '%a', $cal_df);
        $cal_df = str_replace('%I', '%h', $cal_df);
        $cal_df = str_replace('%b', '%M', $cal_df);
        $cal_df = str_replace('%', '', $cal_df);
        $prefs['FULLDATEFORMAT'] = $cal_df;

        if($return) {
            return $prefs;
        }
        else {
            $this->user_prefs = is_array($this->user_prefs) ? $this->user_prefs : array();
            $this->user_prefs = array_merge($this->user_prefs, $prefs);
        }
    }

    // --- Module connectors
    /**
     * Gets a list of the installed modules
     *
     * @return array Named array list in the form 'module directory'=>'module name'
     */
    public function getInstalledModules()
    {
        $rows = self::moduleRows();
        if (null !== $rows) {
            $installed = array();
            foreach (self::inDirectoryOrder($rows) as $row) {
                $installed[$row['mod_directory']] = $row['mod_ui_name'];
            }

            return $installed;
        }

        $q = new w2p_Database_Query;
        $q->addTable('modules');
        $q->addQuery('mod_directory, mod_ui_name');
        $q->addOrder('mod_directory');
        return $q->loadHashList();
    }

    /**
     * Gets a list of the active modules
     *
     * @return array Named array list in the form 'module directory'=>'module name'
     */
    public function getActiveModules()
    {
        $rows = self::moduleRows();
        if (null !== $rows) {
            $active = array();
            foreach (self::inDirectoryOrder($rows) as $row) {
                if (1 === (int) $row['mod_active']) {
                    $active[$row['mod_directory']] = $row['mod_ui_name'];
                }
            }

            return $active;
        }

        $q = new w2p_Database_Query;
        $q->addTable('modules');
        $q->addQuery('mod_directory, mod_ui_name');
        $q->addWhere('mod_active = 1');
        $q->addOrder('mod_directory');
        return $q->loadHashList();
    }

    /**
     * Gets a list of the modules that should appear in the menu
     *
     * @return array Named array list in the form
     * ['module directory', 'module name', 'module_icon']
     */
    public function getMenuModules()
    {
        $rows = self::moduleRows();
        if (null !== $rows) {
            $menu = array();
            foreach ($rows as $row) {
                if ((int) $row['mod_active'] > 0 && (int) $row['mod_ui_active'] > 0
                    && 'PUBLIC' !== self::moduleNameKey($row['mod_directory'])
                    && 'UTILITY' !== self::moduleNameKey($row['mod_type'])) {
                    $menu[] = array('mod_directory' => $row['mod_directory'],
                        'mod_ui_name' => $row['mod_ui_name'], 'mod_ui_icon' => $row['mod_ui_icon']);
                }
            }

            return $menu;
        }

        $q = new w2p_Database_Query;
        $q->addTable('modules');
        $q->addQuery('mod_directory, mod_ui_name, mod_ui_icon');
        $q->addWhere("mod_active > 0 AND mod_ui_active > 0 AND mod_directory <> 'public'");
        $q->addWhere("mod_type <> 'utility'");
        $q->addOrder('mod_ui_order');
        return $q->loadList();
    }

    /**
     * Gets a list of the active modules
     *
     * @return array Named array list in the form 'module directory'=>'module name'
     */
    public function getLoadableModuleList()
    {
        $q = new w2p_Database_Query;
        $q->addTable('modules', 'm');
        $q->addQuery('mod_directory, mod_main_class, mod_version');
        $q->addWhere('mod_active = 1');
        $q->addWhere("mod_main_class <> ''");
        $q->addOrder('mod_ui_order');
        return $q->loadList();
    }

    /**
     * The modules that have item-level permissions, keyed by module name, with
     * their item table, field and label.
     */
    public function getPermissionableModuleList()
    {
        $q = new w2p_Database_Query;
        $q->addTable('modules', 'm');
        $q->addQuery('mod_id, mod_name, permissions_item_table, permissions_item_field, permissions_item_label');
        $q->addWhere('permissions_item_table is not null');
        $q->addWhere("permissions_item_table <> ''");
        return $q->loadHashList('mod_name');
    }

    /**
     * mod_directory => mod_active for every installed module, loaded on the
     * first isActiveModule() call of the request.
     *
     * @var array<string, mixed>|null
     */
    protected static $activeModules = null;

    /**
     * Says whether a module is installed and active.
     *
     * The module list is read once per request, so this can be called per
     * breadcrumb or per calendar cell without a query each time.
     *
     * @param string $module the module's directory name
     *
     * @return mixed mod_active ('1' or '0'), or false if not installed
     */
    public function isActiveModule($module)
    {
        if (null === self::$activeModules && null !== self::moduleRows()) {
            self::$activeModules = array();
            foreach (self::moduleRows() as $row) {
                self::$activeModules[$row['mod_directory']] = $row['mod_active'];
            }
        }
        if (null === self::$activeModules) {
            $q = new w2p_Database_Query;
            $q->addTable('modules');
            $q->addQuery('mod_directory, mod_active');
            $modules = $q->loadHashList();
            if (!$modules) {
                // Don't cache a failed lookup as "nothing is active".
                return false;
            }
            self::$activeModules = $modules;
        }

        return self::$activeModules[(string) $module] ?? false;
    }

    /**
     * Forgets the cached module list, for code that installs, removes or
     * (de)activates a module.
     *
     * @return void
     */
    public static function clearActiveModules()
    {
        self::$activeModules = null;
        self::$moduleRows = null;
    }

    /**
     * The modules table, read on the first module lookup of the request, in
     *   menu order (mod_ui_order, then mod_directory).
     *
     * @var list<array<string, mixed>>|null
     */
    private static $moduleRows = null;

    /**
     * Every installed module's row, in menu order (mod_ui_order, then
     *   mod_directory), from one query per request; the module
     *   lists above are built from it. null when it
     *   can't be read, or when a directory or type isn't a plain name: the
     *   database compares those ignoring case, trailing spaces and accents,
     *   which moduleNameKey() only matches for plain names. The lists then
     *   ask the database as before.
     *
     * @return list<array<string, mixed>>|null
     */
    public static function moduleRows(): ?array
    {
        if (null === self::$moduleRows) {
            $q = new w2p_Database_Query;
            $q->addTable('modules');
            $q->addQuery('mod_directory, mod_ui_name, mod_ui_icon, mod_active, mod_ui_active, mod_type');
            // Modules that share a menu position were in no set order; they
            // are listed by directory now.
            $q->addOrder('mod_ui_order, mod_directory');
            $rows = $q->loadList();
            if (!$rows) {
                return null;
            }
            foreach ($rows as $row) {
                foreach (array((string) $row['mod_directory'], (string) $row['mod_type']) as $name) {
                    if (1 !== preg_match('/^[A-Za-z0-9_-]* *$/', $name)) {
                        return null;
                    }
                }
            }
            self::$moduleRows = $rows;
        }

        return self::$moduleRows;
    }

    /**
     * The module rows in mod_directory order, as the database sorts plain
     *   names (by moduleNameKey()); rows with the same name stay in menu
     *   order.
     *
     * @param list<array<string, mixed>> $rows
     *
     * @return list<array<string, mixed>>
     */
    private static function inDirectoryOrder(array $rows): array
    {
        $position = array_flip(array_keys($rows));
        uksort($rows, function ($a, $b) use ($rows, $position) {
            return strcmp(self::moduleNameKey($rows[$a]['mod_directory']), self::moduleNameKey($rows[$b]['mod_directory']))
                ?: ($position[$a] <=> $position[$b]);
        });

        return array_values($rows);
    }

    /**
     * A plain module name as the database compares it.
     */
    private static function moduleNameKey($name): string
    {
        return strtoupper(rtrim((string) $name, ' '));
    }

    /**
     * Returns the global dpACL class or creates it as neccessary.
     *
     * @return w2p_Extensions_Permissions
     */
    public function &acl()
    {
        if (!isset($GLOBALS['acl'])) {
            $GLOBALS['acl'] = new w2p_Extensions_Permissions();
        }
        return $GLOBALS['acl'];
    }

    /**
     * Deprecated: use the theme's loadHeaderJS().
     *
     * @deprecated
     * @return void
     */
    public function loadHeaderJS()
    {
        trigger_error("CAppUI->loadHeaderJS() has been deprecated in v3.2 and will be removed in v5.0", E_USER_NOTICE);

        $this->getTheme()->loadHeaderJS();
    }

    /**
     * Deprecated: use the theme's getModuleJS().
     *
     * @deprecated
     * @param bool $load_all
     * @return void
     */
    public function getModuleJS($module, $file = null, $load_all = false)
    {
        trigger_error("CAppUI->getModuleJS() has been deprecated in v3.2 and will be removed in v5.0", E_USER_NOTICE);

        $this->getTheme()->getModuleJS($module, $file, $load_all);
    }

    /**
     * Deprecated: use the theme's addFooterJavascriptFile().
     *
     * @deprecated
     * @return void
     */
    public function addFooterJavascriptFile($pathTo)
    {
        trigger_error("CAppUI->addFooterJavascriptFile() has been deprecated in v3.2 and will be removed in v5.0", E_USER_NOTICE);

        $this->getTheme()->addFooterJavascriptFile($pathTo);
    }

    /**
     * Deprecated: use the theme's loadFooterJS().
     *
     * @deprecated
     */
    public function loadFooterJS()
    {
        trigger_error("CAppUI->loadFooterJS() has been deprecated in v3.2 and will be removed in v5.0", E_USER_NOTICE);

        return $this->getTheme()->loadFooterJS();
    }

    /**
     * Deprecated: use the theme's loadCalendarJS().
     *
     * @deprecated v3.2, removed in v6.0: use $AppUI->getTheme()->loadCalendarJS()
     * @return void
     */
    public function loadCalendarJS()
    {
        trigger_error('CAppUI->loadCalendarJS() has been deprecated in v3.2 and will be removed in v6.0. Please use $AppUI->getTheme()->loadCalendarJS() instead.', E_USER_NOTICE);

        $this->getTheme()->loadCalendarJS();
    }
}

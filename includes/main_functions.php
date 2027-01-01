<?php

require_once W2P_BASE_DIR . '/includes/backcompat_functions.php';
require_once W2P_BASE_DIR . '/includes/cleanup_functions.php';
require_once W2P_BASE_DIR . '/classes/w2p/web2project.php';
require_once W2P_BASE_DIR . '/vendor/autoload.php';

spl_autoload_register('web2project_autoload');
spl_autoload_register('w2p_old_autoload');

/**
 * For all intents and purposes, this autoloader should be considered
 *  deprecated. As we move forward, we'll continue to simplify and clean this
 *  up so that it should eventually be nothing except the module autoloader.
 *
 * @return void
 */
function w2p_old_autoload($class_name)
{
    $name = strtolower($class_name);
    switch ($name) {
        /*
         * These are our library helper libraries. They're included here to simplify usage.
         */
        case 'captcha':
            require_once W2P_BASE_DIR . '/lib/captcha/Captcha.class.php';
            break;
        case 'contact_vcard_build':
            require_once W2P_BASE_DIR . '/lib/PEAR/Contact_Vcard_Build.php';
            break;
        case 'contact_vcard_parse':
            require_once W2P_BASE_DIR . '/lib/PEAR/Contact_Vcard_Parse.php';
            break;
        case 'date':
        case 'date_calc':
        case 'date_human':
        case 'date_span':
        case 'date_timezone':
        case 'html_bbcodeparser_filter':
        case 'html_bbcodeparser_filter_basic':
        case 'html_bbcodeparser_filter_email':
        case 'html_bbcodeparser_filter_extended':
        case 'html_bbcodeparser_filter_links':
        case 'html_bbcodeparser_filter_lists':
            $filename = str_replace('_', '/', $class_name) . '.php';
            require_once W2P_BASE_DIR . '/lib/PEAR/' . $filename;
            break;
        case 'html_bbcodeparser':
            require_once W2P_BASE_DIR . '/lib/PEAR/BBCodeParser.php';
            break;
        case 'gacl':
            require_once W2P_BASE_DIR . '/lib/phpgacl/gacl.class.php';
            break;
        case 'gacl_api':
            require_once W2P_BASE_DIR . '/lib/phpgacl/gacl_api.class.php';
            break;
        case 'ganttgraph':
            require_once W2P_BASE_DIR . '/lib/jpgraph/src/jpgraph.php';
            require_once W2P_BASE_DIR . '/lib/jpgraph/src/jpgraph_gantt.php';
            break;
        case 'phpmailer':
            require_once W2P_BASE_DIR . '/lib/PHPMailer/class.phpmailer.php';
            break;
        case 'xajax':
            require_once W2P_BASE_DIR . '/lib/xajax/xajax_core/xajax.inc.php';
            break;
        case 'xajaxresponse':
            require_once W2P_BASE_DIR . '/lib/xajax/xajax_core/xajaxResponse.inc.php';
            break;

        default:
            if ($name[0] == 'c') {
                $name = substr($name, 1);
            }
            $pieces = (strpos($name, '_') === false) ?
                    array($name, $name) : explode('_', $name);

            /*
             * I switched the order of the path resolution on the modules. The
             *   vast majority of module names/structures fall into this
             *   category, so we'll have marginally faster resolution.
             */
            $plural_pieces = array_map('w2p_pluralize', $pieces);
            if ('systems' == $plural_pieces[0]) {
                $plural_pieces[0] = 'system';
            }
            $path = implode('/', $plural_pieces);
            if (file_exists(W2P_BASE_DIR . '/modules/' . $path . '.class.php')) {
                require_once W2P_BASE_DIR . '/modules/' . $path . '.class.php';

                return;
            }

            $path = implode('/', $pieces);
            if (file_exists(W2P_BASE_DIR . '/modules/' . $path . '.class.php')) {
                require_once W2P_BASE_DIR . '/modules/' . $path . '.class.php';

                return;
            }

            break;
    }
}

/**
 * Merges arrays maintaining/overwriting shared numeric indicees
 *
 * @param mixed $a1
 * @param mixed $a2
 *
 * @return mixed
 */
function arrayMerge($a1, $a2)
{
    if (is_array($a1) && !is_array($a2)) {
        return $a1;
    }
    if (is_array($a2) && !is_array($a1)) {
        return $a2;
    }
    foreach ($a2 as $k => $v) {
        $a1[$k] = $v;
    }

    return $a1;
}

/**
 * The security headers every web2project response carries: no other site
 *   may frame these pages (clickjacking), the browser keeps to the
 *   Content-Type sent, links to other sites get only this site's origin (not
 *   the page's address and ids), and the PHP version isn't announced
 *   (expose_php). Each entry point (index.php, fileviewer.php, newuser.php,
 *   ...) sends them before any output.
 */
function w2PsendSecurityHeaders(): void
{
    header('X-Frame-Options: SAMEORIGIN');
    header("Content-Security-Policy: frame-ancestors 'self'");
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header_remove('X-Powered-By');
}

/**
 * A Content-Disposition value that downloads a file under its name: an
 *   ASCII copy of the name in filename="..." (quotes, backslashes, control
 *   and non-ASCII characters become _), for old clients, and the exact name
 *   in filename*=UTF-8''..., which browsers prefer (RFC 6266).
 */
function w2PattachmentDisposition(string $name): string
{
    // One _ for each character; byte by byte if the name isn't UTF-8.
    $ascii = preg_replace('/[^\x20-\x7E]|["\\\\]/u', '_', $name)
        ?? preg_replace('/[^\x20-\x7E]|["\\\\]/', '_', $name);

    return 'attachment; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($name);
}

/**
 * A URL of one of web2project's own scripts or style sheets, with a tag for
 *   the release in its query string (?v=3f9c2a81d0), so that browsers can
 *   keep the file and still fetch it again after an upgrade. The tag is a
 *   hash of the release and this install (its app key, folder and
 *   database), so the signed-out pages don't tell visitors which release
 *   runs here. A URL that already has a query string is left alone.
 */
function w2PassetUrl(string $url): string
{
    static $version = null;

    if (null === $version) {
        include W2P_BASE_DIR . '/includes/version.php';
        $release = $w2p_version_major . '.' . $w2p_version_minor;
        if (isset($w2p_version_patch)) {
            $release .= '.' . $w2p_version_patch;
        }
        if (isset($w2p_version_prepatch)) {
            $release .= '-' . $w2p_version_prepatch;
        }
        $appKey = getenv('W2P_APP_KEY');
        $install = (false !== $appKey ? $appKey : (string) w2PgetConfig('W2P_APP_KEY', ''))
            . '|' . W2P_BASE_DIR . '|' . (string) w2PgetConfig('dbname', '');
        $version = substr(hash_hmac('sha256', $release, $install), 0, 10);
    }
    if (false !== strpos($url, '?')) {
        return $url;
    }

    return $url . '?v=' . $version;
}

/**
 * Retrieves a configuration setting.
 *
 * @param string          $key The name of a configuration setting
 * @param mixed $default The default value to return if the key not found.
 *
 * @return mixed The value of the setting, or the default value if not found.
 */
function w2PgetConfig($key, $default = null)
{
    global $w2Pconfig;

    if (isset($w2Pconfig[$key])) {
        return $w2Pconfig[$key];
    } else {
        return $default;
    }
}

/**
 * The first of $candidates that PHP knows as a time zone, else the system
 * time zone (system_timezone), PHP's default or UTC. Empty values and
 * anything that isn't a string are skipped.
 *
 * @param mixed ...$candidates time zone names to try, in order
 *
 * @return string
 */
function w2PvalidTimezone(...$candidates)
{
    /*
     * The first of $candidates that PHP knows as a time zone, else the
     * system time zone, PHP's default or UTC. A user preference or config
     * value can be empty or hold a name this PHP doesn't know ("Halifax",
     * "US/Atlantic", or "US/Eastern" where the tz database has no backward
     * links), and new DateTimeZone() throws on those.
     */
    static $known = array();

    $candidates[] = w2PgetConfig('system_timezone', '');
    $candidates[] = date_default_timezone_get();
    foreach ($candidates as $tz) {
        $tz = is_string($tz) ? trim($tz) : '';
        if ('' === $tz) {
            continue;
        }
        if (!isset($known[$tz])) {
            try {
                new DateTimeZone($tz);
                $known[$tz] = true;
            } catch (Exception $e) {
                $known[$tz] = false;
            }
        }
        if ($known[$tz]) {
            return $tz;
        }
    }

    return 'UTC';
}

/**
 * A sort column taken from the request, safe to pass to addOrder(): a
 * column name (optionally table-qualified) with an optional ASC/DESC.
 * Anything else gives $default, since ORDER BY can't be quoted.
 *
 * @param mixed  $value
 * @param string $default
 *
 * @return string
 */
function w2PsafeOrderBy($value, $default)
{
    if (!is_string($value)) {
        return $default;
    }
    $value = trim($value);

    return preg_match('/^[A-Za-z_][A-Za-z0-9_]*(\.[A-Za-z_][A-Za-z0-9_]*)?( (ASC|DESC))?$/i', $value) ? $value : $default;
}

/**
 * A table or column name to put into SQL: $value when it is a plain name
 *  (letters, digits and _, optionally with a table prefix such as t.task_id),
 *  otherwise $default. For names read from module setup or other stored rows.
 *
 * @param mixed  $value
 * @param string $default
 *
 * @return string
 */
function w2PsafeIdentifier($value, $default = '')
{
    if (!is_string($value)) {
        return $default;
    }

    return preg_match('/^[A-Za-z_][A-Za-z0-9_]*(\.[A-Za-z_][A-Za-z0-9_]*)?$/', $value) ? $value : $default;
}

/**
 * A date and time to put into SQL, quoted, or '' when $value isn't one.
 *  Takes a w2p_Utilities_Date or a 'Y-m-d H:i:s' string, which may already
 *  be in single quotes (as some report pages pass it).
 *
 * @param w2p_Database_Query $q
 * @param mixed              $value
 *
 * @return string
 */
function w2PsqlDateTime($q, $value)
{
    if ($value instanceof w2p_Utilities_Date) {
        $value = $value->format(FMT_DATETIME_MYSQL);
    }
    if (!is_string($value)) {
        return '';
    }
    $value = trim($value, " '");
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})( \d{2}:\d{2}:\d{2})?$/', $value, $parts)
        || !checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
        return '';
    }

    return $q->quote($value);
}

/**
 * Utility function to return a value from a named array or a specified
 *  default.
 *
 * A string value has its HTML tags removed (strip_tags()); nothing else is
 *  filtered, and array values are returned as they are. The result is NOT
 *  safe for SQL or HTML: cast it ((int)), quote it (w2p_Database_Query::quote())
 *  or escape it (w2PformSafe()/htmlspecialchars()) where it is used.
 *
 *  Earlier versions also ran preg_replace() with a pattern meant to remove
 *  quotes, brackets and semicolons. It wasn't a character class, so it only
 *  matched that exact sequence and never removed anything.
 *
 * @param array<mixed> $arr  Source array, usually $_GET or $_POST
 * @param string       $name Key to read
 * @param mixed        $def  Default when the key is missing
 *
 * @return mixed
 */
function w2PgetParam(&$arr, $name, $def = null)
{
    $key = preg_replace("/[^A-Za-z0-9_]/", "", $name);

    if (isset($arr[$key])) {
        if (is_array($arr[$key])) {
            $result = $arr[$key];
        } else {
            $result = strip_tags($arr[$key]);
        }
    } else {
        $result = $def;
    }

    return $result;
}

/**
 * Whether this request asks to log the user out. A logged-in user is only
 *  logged out when the request carries the session's form token (POSTed by
 *  the Logout button, or in the URL for internal redirects), so another site
 *  can't log users out (CSRF).
 *
 * @return bool
 */
function w2p_logout_requested()
{
    if (!isset($_GET['logout']) && !isset($_POST['logout'])) {
        return false;
    }
    if (!isset($_SESSION['AppUI']) || !is_object($_SESSION['AppUI']) || empty($_SESSION['AppUI']->user_id)) {
        return true;    // nobody is logged in, nothing to protect
    }
    $token = isset($_POST['__nonce']) ? $_POST['__nonce'] : (isset($_GET['__nonce']) ? $_GET['__nonce'] : null);

    return $_SESSION['AppUI']->checkFormToken($token);
}

/**
 * Output filter: adds the session's form token (__nonce) to every POST form
 *  in an HTML page that doesn't already have one, so forms that never called
 *  w2p_Output_HTML_FormHelper::addNonce() still pass the token check.
 *
 * @param string $buffer
 *
 * @return string
 */
function w2p_add_form_tokens($buffer)
{
    /** @var w2p_Core_CAppUI|null $AppUI */
    global $AppUI;

    if (!is_object($AppUI) || !$AppUI->user_id || false === stripos($buffer, '<form')) {
        return $buffer;
    }
    foreach (headers_list() as $header) {
        if (0 === stripos($header, 'Content-Type:') && false === stripos($header, 'text/html')) {
            return $buffer;
        }
    }

    $input = '<input type="hidden" name="__nonce" value="' . $AppUI->getFormToken() . '" />';
    $parts = preg_split('/(<form\b[^>]*>)/i', $buffer, -1, PREG_SPLIT_DELIM_CAPTURE);
    if (!is_array($parts)) {
        return $buffer;
    }
    $result = '';
    $count = count($parts);
    for ($i = 0; $i < $count; $i++) {
        $result .= $parts[$i];
        if (1 == $i % 2 && preg_match('/\bmethod\s*=\s*["\']?post\b/i', $parts[$i])) {
            // Skip forms that already carry the token.
            $body = isset($parts[$i + 1]) ? $parts[$i + 1] : '';
            $end = stripos($body, '</form');
            $body = (false === $end) ? $body : substr($body, 0, $end);
            if (false === strpos($body, 'name="__nonce"')) {
                $result .= $input;
            }
        }
    }

    return $result;
}

/**
 * A duration in days: hours (units 0 or 1) divided by the working day, days
 * (units 24) as they are.
 */
function convert2days($durn, $units)
{
    switch ($units) {
        case 0:
        case 1:
            return $durn / w2PgetConfig('daily_working_hours');
        case 24:
            return $durn;
    }
}

/**
 * A money amount as a numeric string, whether written "1.234,56" or
 * "1,234.56".
 */
function filterCurrency($number)
{
    $number = (string) $number;

    if (substr($number, -3, 1) == ',') {
        // This is the European format, so convert it to the US decimal format.
        $number = str_replace('.', '', $number);
        $number = str_replace(',', '.', $number);
    } else {
        // This is the US format, so just make sure it's clean.
        $number = str_replace(',', '', $number);
    }

    return $number;
}

/**
 * The task's state for its row's colour: done, late, active, notstarted, or
 * empty when it hasn't started yet.
 */
function w2pFindTaskComplete($start_date, $end_date, $percent)
{
    $start = strtotime((string) $start_date);
    $end   = strtotime((string) $end_date);
    $now   = time();

    if ($percent >= 100) { return 'done'; }
    if ($now < $start) { return ''; }
    if ($now > $end) { return 'late'; }
    if ($now > $start && $percent > 0) { return 'active'; }
    if ($now > $start && $percent == 0) { return 'notstarted'; }
}

/**
 * PHP doesn't come with a signum function
 */
function w2Psgn($x)
{
    return $x ? ($x > 0 ? 1 : -1) : 0;
}

/**
 * Makes a user-entered URL safe to use as a link target.
 *
 * Only http, https, ftp and mailto links are allowed. Text without a scheme
 *  (example.com/page) gets http://. Anything else, such as javascript: or
 *  data: URLs, returns ''.
 *
 * The result is not HTML-escaped; escape it when printing it.
 *
 * @param string $url
 *
 * @return string
 */
function w2p_safe_url($url)
{
    // Browsers ignore control characters and whitespace inside a scheme
    // ("java\tscript:"), so drop them before looking at it.
    // Stored values are often HTML-encoded (bind() runs htmlentities()), and
    // the browser decodes entities in an href, so check the decoded text.
    $url = trim(preg_replace('/[\x00-\x20\x7f]+/', ' ', (string) $url));
    if ('' == $url) {
        return '';
    }
    $squashed = preg_replace('/[\x00-\x20\x7f]+/', '', html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8'));

    if (preg_match('/^([a-z][a-z0-9+.\-]*):/i', $squashed, $matches)) {
        if (!in_array(strtolower($matches[1]), array('http', 'https', 'ftp', 'mailto'))) {
            // Could still be host:port without a scheme (example.com:8080).
            if (!preg_match('/^[a-z0-9.\-]+:\d+(\/|$)/i', $squashed)) {
                return '';
            }
            return 'http://' . $squashed;
        }
        return $url;
    }
    if (0 === strpos($squashed, '//')) {
        return 'http:' . $squashed;
    }

    return 'http://' . ltrim($url, '/');
}

/**
 * A list column's title, translated. A title that is an abbreviation (P, U,
 * Ref) also gets its full word (WCAG 3.1.4): as a tooltip for pointer users
 * and as the name screen readers announce.
 *
 * @param string          $name  the untranslated title
 * @param w2p_Core_CAppUI $AppUI defaults to the global one
 *
 * @return string HTML
 */
function w2p_column_title($name, $AppUI = null)
{
    if (null === $AppUI) {
        $AppUI = $GLOBALS['AppUI'];
    }
    $abbreviations = array(
        'P'   => 'Priority',
        'U'   => 'User specific Task Priority',
        'Ref' => 'Reference',
    );

    $title = $AppUI->_($name);
    if (!isset($abbreviations[$name])) {
        return $title;
    }
    $full = $AppUI->_($abbreviations[$name]);

    return '<abbr title="' . htmlspecialchars($full, ENT_QUOTES, 'UTF-8', false) . '" aria-hidden="true">' . $title . '</abbr>' .
        '<span class="visually-hidden">' . $full . '</span>';
}

/**
 * Visually hidden text for a link that opens a new window, so screen reader
 * users know before they follow it (WCAG 3.2.5, technique G201). Put it
 * inside the link, after its text.
 *
 * @param w2p_Core_CAppUI $AppUI defaults to the global one
 *
 * @return string HTML
 */
function w2p_new_window_note($AppUI = null)
{
    return '<span class="visually-hidden"> ' . w2p_new_window_text($AppUI) . '</span>';
}

/**
 * The same warning as plain text, for an aria-label: a button whose text
 * is its value can't hold the hidden span. Start the label with the
 * button's visible text (WCAG 2.5.3).
 *
 * @param w2p_Core_CAppUI $AppUI defaults to the global one
 *
 * @return string
 */
function w2p_new_window_text($AppUI = null)
{
    if (null === $AppUI) {
        $AppUI = isset($GLOBALS['AppUI']) ? $GLOBALS['AppUI'] : null;
    }

    return is_object($AppUI) ? $AppUI->_('(opens in a new window)') : '(opens in a new window)';
}

/**
 * A link that opens in a new window, for a safe URL; empty otherwise.
 *
 * @param string $text
 *
 * @return string
 */
function w2p_url($link, $text = '')
{
    $result = '';

    $link = w2p_safe_url($link);
    if ($link != '') {
        $text = ('' != $text) ? $text : $link;
        // Don't double-encode values that were stored HTML-encoded.
        $result = '<a href="' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8', false) . '" target="_new" rel="noopener">' . htmlspecialchars($text, ENT_QUOTES, 'UTF-8', false) .
            w2p_new_window_note() . '</a>';
    }

    return $result;
}

/**
 * A mailto: link; empty without an address.
 *
 * @param string $name
 *
 * @return string
 */
function w2p_email($email, $name = '')
{
    $result = '';

    if ($email != '') {
        $name = ('' != $name) ? $name : $email;
        $result = '<a href="mailto:' . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8', false) . '</a>';
    }

    return $result;
}

/**
 * The Content-Disposition header for a download whose name comes from
 * stored data (a contact's or the company's name). The quoted filename is
 * an ASCII fallback with anything else replaced by _; filename* (RFC 6266,
 * RFC 5987) carries the full UTF-8 name for browsers that read it.
 *
 * @param string $filename the name the download should have
 *
 * @return string the whole header line
 */
function w2p_content_disposition($filename)
{
    $filename = str_replace(array("\r", "\n", "\0"), '', (string) $filename);
    $fallback = trim(preg_replace('/[^A-Za-z0-9._-]+/', '_', $filename), '_');
    if ('' === $fallback || '.' === $fallback[0]) {
        $fallback = 'download' . $fallback;
    }

    return 'Content-Disposition: attachment; filename="' . $fallback . '"; filename*=UTF-8\'\'' . rawurlencode($filename);
}

/**
 * The address when it is a valid e-mail address, otherwise false.
 */
function w2p_check_email($email)
{
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Text for display: escaped, with its links made clickable and its line breaks
 * kept as <br />.
 */
function w2p_textarea($content)
{
    $result = '';

    if ($content != '') {
        $result = $content;
        $result = htmlentities($result, ENT_QUOTES |8|ENT_IGNORE, 'UTF-8',false);

        /*
         * Thanks to Alison Gianotto for two regular expressions to make our
         *   links all linky.  This code is based on her work here:
         *   http://www.snipe.net/2009/09/php-twitter-clickable-links
         */
        $note = str_replace(array('\\', '$'), array('\\\\', '\\$'), w2p_new_window_note());
        $result = preg_replace("#(^|[\n ])([\w]+?://[\w]+[^ \"\n\r\t< ]*)#", "\\1<a href=\"\\2\" target=\"_blank\" rel=\"noopener\">\\2" . $note . "</a>", $result);
        $result = preg_replace("#(^|[\n ])((www|ftp)\.[^ \"\t\n\r< ]*)#", "\\1<a href=\"http://\\2\" target=\"_blank\" rel=\"noopener\">\\2" . $note . "</a>", $result);
        $result = nl2br($result);
    }

    return $result;
}

/**
 * E-mails someone who signed up that their account awaits approval; returns
 * whether it was sent.
 */
function notifyNewExternalUser($emailAddress, $username, $logname, $logpwd, $emailUtility = null)
{
    /** @var w2p_Core_CAppUI $AppUI */
    global $AppUI;
    $emailManager = new w2p_Output_EmailManager($AppUI);
    $body = $emailManager->notifyNewExternalUser($logname, $logpwd);

    $mail = (!is_null($emailUtility)) ? $emailUtility : new w2p_Utilities_Mail();
    $mail->To($emailAddress);
    $mail->Subject('New Account Created');
    $mail->Body($body);
    return $mail->Send();
}

/**
 * E-mails a user that their account is now active; returns whether it was
 * sent.
 */
function notifyNewUser($emailAddress, $username, $emailUtility = null)
{
    /** @var w2p_Core_CAppUI $AppUI */
    global $AppUI;
    $emailManager = new w2p_Output_EmailManager($AppUI);
    $body = $emailManager->getNotifyNewUser($username);

    $mail = (!is_null($emailUtility)) ? $emailUtility : new w2p_Utilities_Mail();
    $mail->To($emailAddress);
    $mail->Subject('New Account Created');
    $mail->Body($body);
    return $mail->Send();
}

/**
 * Authenticator Factory
 *
 * @param mixed $auth_mode
 *
 * @return w2p_Authenticators_Base
 */
function &getAuth($auth_mode) {
    switch ($auth_mode) {
        case 'ldap':
            $auth = new w2p_Authenticators_LDAP();
            break;
        case 'pn':
            $auth = new w2p_Authenticators_PostNuke();
            break;
        default:
            $auth = new w2p_Authenticators_SQL();
    }
    return $auth;
}
<?php
/**
 * This file is part of web2Project.
 *
 * web2Project is free software; you can redistribute it and/or modify it under the terms of the Clear BSD License as
 *  published by MetaCarta. The full text of this license is included in LICENSE.
 */

$loginFromPage = 'index.php';
require_once 'base.php';

clearstatcache();

// Checks that we've run composer
if (!is_file(W2P_BASE_DIR . '/vendor/autoload.php')) {
	echo '<html><head></head><body>';
	echo 'Fatal Error. You must use Composer to install dependencies. For full install instructions, please visit the <a href="https://docs.web2project.net/docs/installation.html">web2Project Install Guide</a></body></html>';
	exit();
}

// Checks if we've finished the install process
if (!file_exists(W2P_BASE_DIR . '/includes/config.php') || filesize(W2P_BASE_DIR . '/includes/config.php') == 0) {
	echo '<html><head><meta http-equiv="refresh" content="5; URL=' . W2P_BASE_URL . '/install/index.php"></head><body>';
	echo 'Fatal Error. You haven\'t created a config file yet.<br/><a href="./install/index.php">' . 'Click Here To Start Installation and Create One!</a> (forwarded in 5 sec.)</body></html>';
	exit();
}

require_once W2P_BASE_DIR . '/includes/config.php';

// Check if we are converting from dotProject
if (isset($dPconfig)) {
	echo '<html><head><meta http-equiv="refresh" content="5; URL=' . W2P_BASE_URL . '/install/index.php"></head><body>';
	echo 'Fatal Error. It appears you\'re converting from dotProject.<br/><a href="./install/index.php">' . 'Click Here To Start the Conversion!</a> (forwarded in 5 sec.)</body></html>';
	exit();
}

require_once W2P_BASE_DIR . '/includes/main_functions.php';
require_once W2P_BASE_DIR . '/includes/db_adodb.php';

$defaultTZ = w2PgetConfig('system_timezone', 'UTC');
$defaultTZ = ('' == $defaultTZ) ? 'UTC' : $defaultTZ;
date_default_timezone_set($defaultTZ);

// don't output anything. Usefull for fileviewer.php, gantt.php, etc.
$suppressHeaders = w2PgetParam($_GET, 'suppressHeaders', false);

$session = new w2p_System_Session();
$session->start();

// Hardening for every response: no other site may frame these pages
// (clickjacking), the browser keeps to the Content-Type sent, and links to
// other sites get only this site's origin, not the page's address and ids.
header('X-Frame-Options: SAMEORIGIN');
header("Content-Security-Policy: frame-ancestors 'self'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
// Don't tell every visitor which PHP version runs the site (expose_php).
header_remove('X-Powered-By');

// write the HTML headers
if (!$suppressHeaders) {
    header('Expires: Mon, 26 Jul 1997 05:00:00 GMT'); // Date in the past
    header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT'); // always modified
    header('Cache-Control: no-cache, must-revalidate, no-store'); // HTTP/1.1
    header('Pragma: no-cache'); // HTTP/1.0
    header("Content-type: text/html; charset=UTF-8");
}
// Force POSIX locale (to prevent functions such as strtolower() from messing up UTF-8 strings)
setlocale(LC_CTYPE, 'C');

// check if session has previously been initialised
$logout = w2p_logout_requested();
if (!isset($_SESSION['AppUI']) || $logout) {
	if ($logout && isset($_SESSION['AppUI']->user_id)) {
		$AppUI = &$_SESSION['AppUI'];
		$user_id = $AppUI->user_id;
		// the access log row of the login that is ending
		$logout_log_id = (int) $AppUI->last_insert_id;
		addHistory('login', $AppUI->user_id, 'logout', $AppUI->user_first_name . ' ' . $AppUI->user_last_name);
	}

	$_SESSION['AppUI'] = new w2p_Core_CAppUI();
}
$AppUI = &$_SESSION['AppUI'];
if (!$logout && (int) $AppUI->user_id > 0) {
    $userId = (int) $AppUI->user_id;
    $user = new CUser();
    if (!$user->isSessionCurrent(
        $userId,
        (string) $AppUI->user_status,
        (int) $AppUI->user_auth_epoch,
        (bool) $AppUI->user_auth_state_available
    )) {
        $loginLogId = (int) $AppUI->last_insert_id;
        if ($loginLogId > 0) {
            $AppUI->registerLogout($userId, $loginLogId);
        }
        session_unset();
        session_regenerate_id(true);
        $_SESSION['AppUI'] = new w2p_Core_CAppUI();
        $AppUI = &$_SESSION['AppUI'];
    } elseif (!$AppUI->user_auth_state_available && $user->isAuthenticationStateSchemaAvailable()) {
        $AppUI->user_status = 'active';
        $AppUI->user_auth_epoch = 0;
        $AppUI->user_auth_state_available = true;
    }
}
$last_insert_id = $AppUI->last_insert_id;

//Function for update lost action in user_access_log
$AppUI->updateLastAction($last_insert_id);
// load default preferences if not logged in
if ($AppUI->doLogin()) {
	$AppUI->loadPrefs(0);
}

//Function register logout in user_acces_log
if (isset($user_id) && $logout) {
	$AppUI->registerLogout($user_id, isset($logout_log_id) ? $logout_log_id : 0);
}

// the ui style is fixed (see W2P_UISTYLE); $uistyle stays global for templates
$uistyle = W2P_UISTYLE;
$theme = $AppUI->getTheme();

// the link from the lost password e-mail: choose a new password
if (w2PgetParam($_REQUEST, 'resetpass', 0)) {
	$AppUI->setUserLocale();
	$AppUI->loadLocale();
	setlocale(LC_TIME, $AppUI->user_lang);
	resetPassword();
	exit();
}

// check is the user needs a new password
if (w2PgetParam($_POST, 'lostpass', 0)) {
	$AppUI->setUserLocale();
	$AppUI->loadLocale();
	setlocale(LC_TIME, $AppUI->user_lang);
	if (w2PgetParam($_POST, 'sendpass', 0)) {
		sendNewPass();
	} else {
        include $theme->resolveTemplate('lostpass');
	}
	exit();
}

// check if the user is trying to log in
// Note the change to REQUEST instead of POST.  This is so that we can
// support alternative authentication methods such as the PostNuke
// and HTTP auth methods now supported.
if (isset($_POST['login'])) {
	$username = w2PgetParam($_POST, 'username', '');
	$password = w2PgetParam($_POST, 'password', '');
	$redirect = w2PgetParam($_POST, 'redirect', '');
	$AppUI->setUserLocale();
	$AppUI->loadLocale();
	$ok = $AppUI->login($username, $password);
	if (!$ok) {
		$AppUI->setMsg('Login Failed', UI_MSG_ERROR);
	} else {
		//Register login in user_acces_log
		$AppUI->registerLogin();
	}
	addHistory('login', $AppUI->user_id, 'login', $AppUI->user_first_name . ' ' . $AppUI->user_last_name);
	$AppUI->redirect('' . $redirect);
}

// clear out main url parameters
$m = '';
$a = '';
$u = '';

// check if we are logged in
if ($AppUI->doLogin()) {
	// load basic locale settings
	$AppUI->setUserLocale();
	$AppUI->loadLocale();
	setlocale(LC_TIME, $AppUI->user_lang);
	$redirect = !empty($_SERVER['QUERY_STRING']) ? strip_tags($_SERVER['QUERY_STRING']) : '';
	if (strpos($redirect, 'logout') !== false) {
		$redirect = '';
	}

	if (isset($locale_char_set)) {
		header('Content-type: text/html;charset=' . $locale_char_set);
	}

    include $theme->resolveTemplate('login');
	// destroy the current session and output login page
	session_unset();
	session_destroy();
	exit;
}
$AppUI->setUserLocale();

// bring in the rest of the support and localisation files
$perms = &$AppUI->acl();

$loader = new w2p_FileSystem_Loader();
// The module in $m is checked (active, and accessible to this user) below,
// once $m, $a and $u are known.
$def_a = 'index';
if (!isset($_GET['m']) && !empty($w2Pconfig['default_view_m'])) {
	if (!$perms->checkModule($w2Pconfig['default_view_m'], 'view', $AppUI->user_id)) {
		$m = 'public';
		$def_a = 'welcome';
	} else {
		$m = $w2Pconfig['default_view_m'];
		$def_a = !empty($w2Pconfig['default_view_a']) ? $w2Pconfig['default_view_a'] : $def_a;
		$tab = $w2Pconfig['default_view_tab'];
        $_GET['tab'] = $tab;
	}
} else {
	// set the module from the url
	$m = $loader->checkFileName(w2PgetParam($_GET, 'm', getReadableModule()));
}
$m = preg_replace("/[^a-z0-9_]/", "", $m);
// set the action from the url
$a = $loader->checkFileName(w2PgetParam($_GET, 'a', $def_a));
$a = preg_replace("/[^a-z0-9_]/", "", $a);
if ($m == 'projects' && $a == 'view' && $w2Pconfig['projectdesigner_view_project'] && !w2PgetParam($_GET, 'bypass') && !(isset($_GET['tab']))) {
	if ($AppUI->isActiveModule('projectdesigner') && canAccess('projectdesigner')) {
		$m = 'projectdesigner';
		$a = 'index';
	}
}

/* This check for $u implies that a file located in a subdirectory of higher depth than 1
* in relation to the module base can't be executed. So it would'nt be possible to
* run for example the file module/directory1/directory2/file.php
* Also it won't be possible to run modules/module/abc.zyz.class.php for that dots are
* not allowed in the request parameters.
*/

$u = $loader->checkFileName(w2PgetParam($_GET, 'u', ''));
$u = preg_replace("/[^a-z0-9_]/", "", $u);

// load module based locale settings
$AppUI->loadLocale();

setlocale(LC_TIME, $AppUI->user_lang);
$m_config = w2PgetConfig($m);

if (!$suppressHeaders) {
	// output the character set header
	if (isset($locale_char_set)) {
		header('Content-type: text/html;charset=' . $locale_char_set);
	}
}

if ($u && file_exists(W2P_BASE_DIR . '/modules/' . $m . '/' . $u . '/' . $u . '.class.php')) {
	include W2P_BASE_DIR . '/modules/' . $m . '/' . $u . '/' . $u . '.class.php';
}

// Every request that changes data must carry the session's form token
// (CSRF protection): dosql posts, and the action files that change data
// directly (a=do_*, a=domodsql). Forms get the token from
// w2p_add_form_tokens() below; the few GET links put it in the URL.
$isAction = isset($_POST['dosql']) || 0 === strpos($a, 'do_') || 'domodsql' == $a;
if ($isAction) {
	$token = isset($_POST['__nonce']) ? $_POST['__nonce'] : (isset($_GET['__nonce']) ? $_GET['__nonce'] : null);
	if (!$AppUI->checkFormToken($token)) {
		$AppUI->setMsg('Your form has expired or did not come from this site. Please try again.', UI_MSG_ERROR);
		$AppUI->redirect();
	}

	// ...and may only run for an active module the user can access, so a
	// handler that forgets its own permission check can't be reached by
	// users who can't open the module. The exceptions are the self-service
	// handlers, and only while a user is changing their own record: users
	// without the Users or System module still edit their own details,
	// preferences and calendar feed. Each handler keeps its own checks.
	$handler = $m . '/' . ($u ? $u . '/' : '') . (isset($_POST['dosql']) ? $loader->checkFileName($_POST['dosql']) : $a);
	$selfService = array(
		'system/do_preference_aed' => 'pref_user',
		'users/do_user_aed'        => 'user_id',
		'users/do_user_token'      => 'user_id',
	);
	$ownRecord = isset($selfService[$handler]) && !w2PgetParam($_POST, 'del', 0)
		&& (int) w2PgetParam($_POST, $selfService[$handler], 0) === (int) $AppUI->user_id;
	if (!$ownRecord && !($AppUI->isActiveModule($m) && canAccess($m))) {
		$AppUI->redirect(ACCESS_DENIED);
	}
} else {
	// Every page load, too, may only open an active module the user can
	// access (#547). Core modules mostly relied on per-object checks, and an
	// add-on without its own canAccess() check was open to every user even
	// when switched off. Exceptions: the public pages, the m=admin and
	// m=calendar stubs (they only redirect to m=users and m=events, which
	// are checked in turn), and the pages users open for their own record.
	$openModules = array('public', 'admin', 'calendar');
	$selfServicePages = array(
		'users/view'         => 'user_id',
		'users/addedit'      => 'user_id',
		'system/addeditpref' => 'user_id',
	);
	$page = $m . '/' . ($u ? $u . '/' : '') . $a;
	$ownPage = isset($selfServicePages[$page])
		&& (int) w2PgetParam($_GET, $selfServicePages[$page], 0) === (int) $AppUI->user_id;
	if (!in_array($m, $openModules, true) && !$ownPage && !($AppUI->isActiveModule($m) && canAccess($m))) {
		$AppUI->redirect(ACCESS_DENIED);
	}
}

// include the module ajax file - we use file_exists instead of @ so  that any parse errors in the file are reported,
//   rather than errors further down the track.
$modajax = $AppUI->getModuleAjax($m);
if (file_exists($modajax)) {
	include $modajax;
}
if ($u && file_exists(W2P_BASE_DIR . '/modules/' . $m . '/' . $u . '/' . $u . '.ajax.php')) {
	include W2P_BASE_DIR . '/modules/' . $m . '/' . $u . '/' . $u . '.ajax.php';
}

// do some db work if dosql is set
// TODO - MUST MOVE THESE INTO THE MODULE DIRECTORY
if (isset($_POST['dosql'])) {
	$dosql_file = W2P_BASE_DIR . '/modules/' . $m . '/' . ($u ? ($u . '/') : '') . $loader->checkFileName($_POST['dosql']) . '.php';
	if (!is_file($dosql_file)) {
		// No such handler: say so instead of a fatal error that shows the path.
		$AppUI->setMsg('The requested action does not exist.', UI_MSG_ERROR);
		$AppUI->redirect('m=' . $m);
	}
	require $dosql_file;
}

// start output proper
if (isset($_POST['dosql']) && $_POST['dosql'] == 'do_file_co') {
	ob_start();
} else {
	if(!ob_start('ob_gzhandler')) {
		ob_start();
	}
}
// adds the form token to every POST form on the page
ob_start('w2p_add_form_tokens');

if (!$suppressHeaders) {
	// puts the title block's heading, object and tab into the <title>
	ob_start(array('w2p_Output_PageTitle', 'filter'));
	include $theme->resolveTemplate('header');
}

if (W2P_PERFORMANCE_DEBUG) {
	$w2p_performance_setuptime = (array_sum(explode(' ', microtime())) - $w2p_performance_time);
}


$pageHandler = new w2p_Output_PageHandler();
// Other modules' tabs and crumbs for this module, kept in the session
$pageHandler->loadExtras($_SESSION, $AppUI, $m, 'tabs');
$pageHandler->loadExtras($_SESSION, $AppUI, $m, 'crumbs');

$module_file = W2P_BASE_DIR . '/modules/' . $m . '/' . ($u ? ($u . '/') : '') . $a . '.php';
if (file_exists($module_file)) {
	require $module_file;
} else {
	// TODO: make this part of the public module?
	$titleBlock = new w2p_Theme_TitleBlock($AppUI->_('Warning'), 'log-error.gif');
	$titleBlock->show();

    echo $theme->styleRenderBoxTop();
    include $theme->resolveTemplate('missing_module');
}
if (!$suppressHeaders) {
 	//Theme footer goes before the performance box
    include $theme->resolveTemplate('footer');
	if (W2P_PERFORMANCE_DEBUG) {
		include $theme->resolveTemplate('performance');
	}
    include $theme->resolveTemplate('message_loading');

	//close the body and html here, instead of on the theme footer.
	echo '</body>
          </html>';
	ob_end_flush();
}
ob_end_flush();
ob_end_flush();

<?php
//file viewer
require_once 'base.php';
require_once W2P_BASE_DIR . '/includes/config.php';
require_once W2P_BASE_DIR . '/includes/main_functions.php';
w2PsendSecurityHeaders();
require_once W2P_BASE_DIR . '/includes/db_adodb.php';

$loginFromPage = 'fileviewer.php';

$session = new w2p_System_Session();
$session->start();

$AppUI = new w2p_Core_CAppUI();
// check if session has previously been initialised
// if no ask for logging and do redirect
if (!isset($_SESSION['AppUI']) || w2p_logout_requested()) {
	$_SESSION['AppUI'] = new w2p_Core_CAppUI();
	$AppUI = &$_SESSION['AppUI'];
	$AppUI->setStyle();

	if ($AppUI->doLogin()) {
		$AppUI->loadPrefs(0);
    }
	// check if the user is trying to log in
	if (isset($_POST['login'])) {
		$username = w2PgetParam($_POST, 'username', '');
		$password = w2PgetParam($_POST, 'password', '');
		$redirect = w2PgetParam($_POST, 'redirect', '');
		$ok = $AppUI->login($username, $password);
		if (!$ok) {
			//display login failed message
			$uistyle = W2P_UISTYLE;
			$AppUI->setMsg('Login Failed', UI_MSG_ERROR);
			require W2P_BASE_DIR . '/style/' . $uistyle . '/login.php';
			session_unset();
			exit;
		}
		header('Location: fileviewer.php?' . $redirect);
		exit;
	}

	$uistyle = W2P_UISTYLE;
	// check if we are logged in
	if ($AppUI->doLogin()) {
		$AppUI->setUserLocale();
		$AppUI->loadLocale();
		setlocale(LC_TIME, $AppUI->user_locale);

		$redirect = @$_SERVER['QUERY_STRING'];
		if (strpos($redirect, 'logout') !== false) {
			$redirect = '';
		}
		if (isset($locale_char_set)) {
			header('Content-type: text/html;charset=' . $locale_char_set);
		}
		require W2P_BASE_DIR . '/style/' . $uistyle . '/login.php';
		session_unset();
		session_destroy();
		exit;
	}
}
$AppUI = &$_SESSION['AppUI'];
$AppUI->loadLocale();

$file_id = (int) w2PgetParam($_GET, 'file_id', 0);

if (!$file_id) {
    $AppUI->setMsg('fileIdError', UI_MSG_ERROR);
    $AppUI->redirect();
}

$file = new CFile;
// load() checks canView() on the stored row and refuses a file the user may
// not see (GHSA-63pq-jm27-h4jf, GHSA-g2p5-mjxx-34ff).
if (!$file->load($file_id) || !$file->canView()) {
    $AppUI->redirect(ACCESS_DENIED);
}

$exists = $file->getFileSystem()->exists($file->file_project, $file->file_real_filename);

if (!$exists) {
    $AppUI->setMsg('fileIdError', UI_MSG_ERROR);
    $AppUI->redirect();
}

ob_end_clean();
header('Pragma: ');
// Only the user's own browser may keep the file: a shared proxy or cache
// mustn't hand it to people who may not open it.
header('Cache-Control: private');
header('Content-length: ' . $file->file_size);
header('Content-type: ' . $file->file_type);
header('Content-disposition: ' . w2PattachmentDisposition((string) $file->file_name));

$file->getFileSystem()->read($file->file_project, $file->file_real_filename);

flush();
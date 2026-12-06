<?php
/** @var w2p_Core_CAppUI $AppUI */
if (!defined('W2P_BASE_DIR')) {
	die('You should not access this file directly.');
}
// @todo    refactor to use a core controller

$del = (int) w2PgetParam($_POST, 'del', 0);
$pref_user = (int) w2PgetParam($_POST, 'pref_user', 0);

$perms = &$AppUI->acl();
// The same rule as addeditpref.php: your own preferences, the defaults
// with System edit, another user's with edit on that user.
if ($pref_user == $AppUI->user_id && $pref_user) {
	$canEditPrefs = true;
} elseif (!$pref_user) {
	$canEditPrefs = canEdit('system');
} else {
	$canEditPrefs = canEdit('users', $pref_user);
}
if (!$canEditPrefs) {
	$AppUI->redirect(ACCESS_DENIED);
}
$emails = (isset($_POST['tl_assign'])) ? 1 : 0;
$emails += (isset($_POST['tl_task'])) ? 2 : 0;
$emails += (isset($_POST['tl_proj'])) ? 4 : 0;
$_POST['pref_name']['TASKLOGEMAIL'] = $emails;

$obj = new w2p_System_Preferences();
$obj->pref_user = (string) $pref_user;
foreach ($_POST['pref_name'] as $name => $value) {
	$obj->pref_name = $name;
	$obj->pref_value = $value;
	// prepare (and translate) the module name ready for the suffix
	$AppUI->setMsg('Preferences');
	if ($del) {
		if (($msg = $obj->delete())) {
			$AppUI->setMsg($msg, UI_MSG_ERROR);
		} else {
			$AppUI->setMsg('deleted', UI_MSG_ALERT, true);
		}
	} else {
		if (($msg = $obj->store())) {
			$AppUI->setMsg($msg, UI_MSG_ERROR);
		} else {
			if ($obj->pref_user) {
				$AppUI->setMsg('Preferences');
			}
			$AppUI->setMsg('updated', UI_MSG_OK, true);
		}
	}
}

// reload user preferences now, even the language files
$prefs = $AppUI->loadPrefs($AppUI->user_id);
$AppUI->setUserLocale();
$AppUI->loadLocale();

$returnPath = ($pref_user) ? 'm=users&a=view&user_id='.$pref_user : 'm=system';
$AppUI->redirect($returnPath);
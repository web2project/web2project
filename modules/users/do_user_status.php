<?php
/** @var w2p_Core_CAppUI $AppUI */
if (!defined('W2P_BASE_DIR')) {
    die('You should not access this file directly.');
}

$userIdParam = w2PgetParam($_POST, 'user_id', '0');
$user_id = is_numeric($userIdParam) ? intval($userIdParam) : 0;
$action = w2PgetParam($_POST, 'status_action', '');
if (!is_string($action)) {
    $action = '';
}

if (!$user_id || !canEdit('users')) {
    $AppUI->redirect(ACCESS_DENIED);
}
if ($user_id === (int) $AppUI->user_id) {
    $AppUI->setMsg('You cannot disable or enable your own account.', UI_MSG_ERROR);
    $AppUI->redirect('m=users&a=view&user_id=' . $user_id);
}

$user = new CUser();
if (!$user->load($user_id)) {
    $AppUI->redirect(ACCESS_DENIED);
}

if ('disable' === $action) {
    $ok = $user->disable($user_id);
    $AppUI->setMsg($ok ? 'User disabled' : 'The user could not be disabled.', $ok ? UI_MSG_OK : UI_MSG_ERROR, $ok);
} elseif ('enable' === $action) {
    $ok = $user->enable($user_id);
    $AppUI->setMsg($ok ? 'User enabled' : 'The user could not be enabled.', $ok ? UI_MSG_OK : UI_MSG_ERROR, $ok);
} else {
    $AppUI->redirect(ACCESS_DENIED);
}

$AppUI->redirect('m=users&a=view&user_id=' . $user_id);

<?php
/** @var w2p_Core_CAppUI $AppUI */
if (!defined('W2P_BASE_DIR')) {
	die('You should not access this file directly.');
}

$delete = (int) w2PgetParam($_POST, 'del', 0);

$controller = new w2p_Controllers_Base(
    new CEvent(), $delete, 'Event', 'm=events', 'm=events&a=addedit'
);

// These lines take care of some pre-processing we need to do before the save
// attempt. A delete posts only the event id.
if (!$delete) {
    $start_date = new w2p_Utilities_Date(w2PgetParam($_POST, 'event_start_datetime', '') . w2PgetParam($_POST, 'start_time', ''));
    $_POST['event_start_datetime'] = $start_date->format(FMT_DATETIME_MYSQL);
    $end_date = new w2p_Utilities_Date(w2PgetParam($_POST, 'event_end_datetime', '') . w2PgetParam($_POST, 'end_time', ''));
    $_POST['event_end_datetime'] = $end_date->format(FMT_DATETIME_MYSQL);
    $AppUI->_assigned = w2PgetParam($_POST, 'event_assigned', '');
}

$AppUI = $controller->process($AppUI, $_POST);
$AppUI->redirect($controller->resultPath);
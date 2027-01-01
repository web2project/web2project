<?php
/** @var w2p_Core_CAppUI $AppUI */
if (!defined('W2P_BASE_DIR')) {
	die('You should not access this file directly.');
}

// Retry or delete a dead event-queue entry (#645). index.php has already
// checked the form token for this dosql request.
if (!canEdit('system')) {
	$AppUI->redirect(ACCESS_DENIED);
}

$id = (int) w2PgetParam($_POST, 'queue_id', 0);
$action = (string) w2PgetParam($_POST, 'queue_action', '');
$queue = new w2p_System_EventQueue();

if ('retry' === $action) {
    if ($queue->retry($id)) {
        $AppUI->setMsg('The entry will run at the next event queue scan.', UI_MSG_OK);
    } else {
        $AppUI->setMsg('No dead event queue entry has that id.', UI_MSG_ERROR);
    }
} elseif ('delete' === $action) {
    if ($queue->removeDead($id)) {
        $AppUI->setMsg('The event queue entry was deleted.', UI_MSG_OK);
    } else {
        $AppUI->setMsg('No dead event queue entry has that id.', UI_MSG_ERROR);
    }
} else {
    $AppUI->setMsg('Unknown action.', UI_MSG_ERROR);
}

$AppUI->redirect('m=system&a=event_queue');

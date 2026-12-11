<?php
if (!defined('W2P_BASE_DIR')) {
	die('You should not access this file directly.');
}

$delete = (int) w2PgetParam($_POST, 'del', 0);

$contact = new CContact();

$controller = new w2p_Controllers_Base(
                    $contact, $delete, 'Contact', 'm=contacts', 'm=contacts&a=addedit'
                  );

$AppUI = $controller->process($AppUI, $_POST);
$AppUI->redirect($controller->resultPath);

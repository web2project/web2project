<?php
if (!defined('W2P_BASE_DIR')) {
	die('You should not access this file directly.');
}

if (!canEdit('system')) {
	return;
}

$field_id       = (int) w2PgetParam($_POST, 'field_id', 0);
$list_value     = strip_tags(w2PgetParam($_POST, 'field_value', ''));
$list_option_id = (int) w2PgetParam($_POST, 'list_option_id', 0);
$delete         = (int) w2PgetParam($_POST, 'del', 0);

$option_list = new w2p_Core_CustomOptionList($field_id);
$option_list->options = array($list_value);
$option_list->list_option_id = $list_option_id;

$result = ($delete) ? $option_list->delete() : $option_list->store();

// The page adds or removes the option only when this says it worked.
if (!$result) {
    http_response_code(400);
}
header('Content-Type: application/json; charset=utf-8');
echo json_encode(array('ok' => $result, 'id' => $result ? (int) $option_list->list_option_id : 0));
die();
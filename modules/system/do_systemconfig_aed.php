<?php
/** @var w2p_Core_CAppUI $AppUI */
if (!defined('W2P_BASE_DIR')) {
	die('You should not access this file directly.');
}
// @todo    refactor to use a core controller

if (!canEdit('system')) {
	$AppUI->redirect(ACCESS_DENIED);
}

$obj = new w2p_System_Config();

// Refuse working-calendar settings the date code can't use, before anything
// is saved (the next step resets every checkbox).
$posted = (isset($_POST['w2Pcfg']) && is_array($_POST['w2Pcfg'])) ? $_POST['w2Pcfg'] : array();
$errors = w2p_System_Config::calendarSettingErrors($posted);
if ($errors) {
    $AppUI->setMsg($errors, UI_MSG_ERROR);
    $AppUI->redirect('m=system&a=systemconfig');
}
// The numbers are saved without surrounding spaces; they go into queries.
foreach (array('cal_day_start', 'cal_day_end', 'daily_working_hours', 'cal_day_increment') as $name) {
    if (isset($posted[$name])) {
        $_POST['w2Pcfg'][$name] = trim((string) $posted[$name]);
    }
}
if (isset($posted['cal_working_days'])) {
    // Saved sorted and without spaces, for example 1,2,3,4,5.
    $_POST['w2Pcfg']['cal_working_days'] = implode(',', w2p_Utilities_Date::parseWorkingDays($posted['cal_working_days']));
}

__extract_from_systemconfig_aed();


foreach ($_POST['w2Pcfg'] as $name => $value) {
    $obj->config_name = $name;
	$obj->config_value = $value;

	// grab the appropriate id for the object in order to ensure
	// that the db is updated well (config_name must be unique)
	$obj->config_id = (int) ($_POST['w2PcfgId'][$name] ?? 0);
    $update = false;

    // This is really kludgy, but it works.. suggestions?
    if (strpos($name, '_pass') !== false) {
        if (1 == $_POST[$name.'_mod']) {
            $update = true;
        }
    } else {
        $update = true;
    }

    if ($update) {
        // prepare (and translate) the module name ready for the suffix
        $AppUI->setMsg('System Configuration');
        if ($obj->store()) {
            $AppUI->setMsg('updated', UI_MSG_OK, true);
        } else {
            $AppUI->setMsg($obj->getError(), UI_MSG_ERROR);
        }
    }
}
$obj->cleanUp();
$AppUI->redirect('m=system&a=systemconfig');
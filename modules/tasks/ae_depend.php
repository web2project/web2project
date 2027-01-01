<?php
/** @var w2p_Core_CAppUI $AppUI */
if (!defined('W2P_BASE_DIR')) {
	die('You should not access this file directly.');
}
// @todo    convert to template
// @todo    remove database query

global $AppUI, $w2Pconfig, $task_parent_options, $loadFromTab;
global $can_edit_time_information, $object;
global $durnTypes, $task_project, $object_id, $tab;
global $form;

// Pull tasks dependencies
$deps = false;
$taskDep = __extract_from_ae_depend2($object_id);
// keep every dependency, but not the names of tasks the user may not see
$maskTask = new CTask();
$taskDep = $maskTask->maskInaccessibleNames($taskDep, (int) $task_project);

include $AppUI->getTheme()->resolveTemplate('tasks/addedit_depend');
?>
<script language="javascript" type="text/javascript">
	subForm.push( new FormDefinition(<?php echo $tab; ?>, document.dependFrm, checkDepend, saveDepend));
</script>

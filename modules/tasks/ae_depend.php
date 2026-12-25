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

?>
<script>
    function toggleDependencies()
    {
        if(document.getElementById('task_dynamic').checked) {
            document.getElementById('dep-row-1').style.display = "none";
            document.getElementById('dep-row-2').style.display = "none";
            document.getElementById('dep-row-3').style.display = "none";
            //TODO: clear dependencies
        } else {
            document.getElementById('dep-row-1').style.display = "";
            document.getElementById('dep-row-2').style.display = "";
            document.getElementById('dep-row-3').style.display = "";
            //TODO: reset dependencies?
        }
    }
</script>
<?php
include $AppUI->getTheme()->resolveTemplate('tasks/addedit_depend');
?>
<script language="javascript" type="text/javascript">
	subForm.push( new FormDefinition(<?php echo $tab; ?>, document.dependFrm, checkDepend, saveDepend));
</script>

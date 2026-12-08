<?php
/** @var w2p_Core_CAppUI $AppUI */
if (!defined('W2P_BASE_DIR')) {
	die('You should not access this file directly.');
}
global $project_id, $m;
global $st_projects_arr;

$df = $AppUI->getPref('SHDATEFORMAT');
$projectPriority = w2PgetSysVal('ProjectPriority');
$projectStatus = w2PgetSysVal('ProjectStatus');
?>
<div class="text-center p-1">
<?php
// The width is added in the browser (#543).
echo w2p_Output_GanttImage::render(array('m' => 'tasks', 'a' => 'gantt', 'suppressHeaders' => 1, 'showLabels' => 0,
    'f' => 'all', 'project_id' => (int) $project_id), 0.90, $AppUI->_('Gantt Chart', UI_OUTPUT_RAW));
?>
</div>
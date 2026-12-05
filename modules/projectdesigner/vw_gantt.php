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
$src = '?m=tasks&a=gantt&suppressHeaders=1&showLabels=0&f=all&project_id=' . $project_id . '&width=\' + ((navigator.appName==\'Netscape\'?window.innerWidth:document.body.offsetWidth)*0.90) + \'';
echo '<script>document.write(\'<img src="' . $src . '" alt="' . htmlspecialchars($AppUI->_('Gantt Chart', UI_OUTPUT_RAW), ENT_QUOTES, 'UTF-8') . '">\')</script>';
?>
</div>
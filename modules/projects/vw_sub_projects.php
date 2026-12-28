<?php
/** @var w2p_Core_CAppUI $AppUI */
if (!defined('W2P_BASE_DIR')) {
	die('You should not access this file directly.');
}
// @todo    convert to template

global $project;

$projectPriority = w2PgetSysVal('ProjectPriority');
$projectStatus = w2PgetSysVal('ProjectStatus');

$original_project_id = $project->project_original_parent;
// $project is the project being viewed and is shared with the other tabs.
// A status of -1 asks getStructuredProjects() for every status, so restore
// the real one afterwards.
$saved_status = $project->project_status;
$project->project_status = -1;
$st_projects_arr = $project->getStructuredProjects();
$project->project_status = $saved_status;


$module = new w2p_System_Module();
$fields = $module->loadSettings('projects', 'subproject_list');

if (0 == count($fields)) {
    $fieldList = array('project_name', 'project_company', 'project_start_date', 'project_end_date', 'project_priority', 'project_status');
    $fieldNames = array('Project', 'Company', 'Start', 'End', 'P', 'Status');

    $module->storeSettings('projects', 'subproject_list', $fieldList, $fieldNames);
    $fields = array_combine($fieldList, $fieldNames);
}
$fieldList = array_keys($fields);
$fieldNames = array_values($fields);

$listTable = new w2p_Output_ListTable($AppUI);
$listTable->addBefore('edit', 'project_id');

echo $listTable->startTable('projects-subprojects_view', 'list subprojects');
echo $listTable->buildHeader($fields);

$s = '';

$customLookups = array('project_status' => $projectStatus, 'project_priority' => $projectPriority);

if (is_array($st_projects_arr)) {
    // Not $project: that is the global CProject the other tabs use (Task Logs
    // calls $project->company() and failed with "company() on array").
    foreach ($st_projects_arr as $st_project) {
        $line = $st_project[0];
        $level = $st_project[1];
        if ($line['project_id']) {
            $s_project = new CProject();
            $s_project->load($line['project_id']);

            $row = get_object_vars($s_project);
            $row['company_id'] = $row['project_company'];
            $listTable->stageRowData($row);

            $s  = '<tr>';
            $s .= '<td><a href="./index.php?m=projects&a=addedit&project_id=' . $s_project->project_id . '"><img src="' . w2PfindImage('icons/' . ($project_id == $s_project->project_id ? 'pin' : 'pencil') . '.gif') . '" alt="' . $AppUI->_('Edit') . '" /></a></td>';
            foreach ($fieldList as $field) {
                if ('project_name' == $field) {
                    $s .= '<td class="_name">';
                    if ($level) {
                        $s .= str_repeat('&nbsp;&nbsp;&nbsp;&nbsp;', ($level - 1)) . w2PshowImage('corner-dots.gif', 16, 12) . '&nbsp;' . '<a href="./index.php?m=projects&a=view&project_id=' . $s_project->project_id . '">' . htmlspecialchars((string) $s_project->project_name, ENT_QUOTES, 'UTF-8') . '</a>';
                    } else {
                        $s .= '<a href="./index.php?m=projects&a=view&project_id=' . $s_project->project_id . '">' . htmlspecialchars((string) $s_project->project_name, ENT_QUOTES, 'UTF-8') . '</a>';
                    }
                    $s .= '</td>';
                } else {
                    $s .= $listTable->createCell($field, $s_project->{$field}, $customLookups);
                }
            }
            $s .= '</tr>';

            echo $s;
        }
    }
}

?>
<?php echo $listTable->endTable(); ?>
<div class="text-center p-1">
<?php
$ganttParams = array(
    'm' => 'projects',
    'a' => 'vw_sub_projects_gantt',
    'suppressHeaders' => 1,
    'showLabels' => 1,
    'proFilter' => '',
    'showInactive' => 1,
    'showAllGantt' => 1,
    'original_project_id' => (int) $original_project_id,
);
echo w2p_Output_GanttImage::render($ganttParams, 0.90, $AppUI->_('Gantt Chart', UI_OUTPUT_RAW));
?>
</div>
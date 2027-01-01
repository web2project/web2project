<?php
/** @var w2p_Core_CAppUI $AppUI */
if (!defined('W2P_BASE_DIR')) {
	die('You should not access this file directly.');
}
// @todo    convert to template

global $AppUI, $project, $project_statuses, $tab, $company_id, $owner, $project_type, $orderby, $orderdir, $m;

$currentTabId = $tab;
$project_status_filter = $currentTabId - 1;

switch($tab) {
    case 0:
        //do nothing
        $filter = '1 = 1';
        break;
    case 1:
        $filter = 'project_active = 1';
        break;
    case count($project_statuses) - 1:
        $filter = 'project_active = 0';
        break;
    default:
        $filter = 'project_active = 1 AND project_status = ' . ($tab - 2);
}

$filter .= (($company_id > 0) ? ' AND project_company = ' . $company_id : '');
$filter .= (($owner > 0) ? ' AND project_owner = ' . $owner : '');
$filter .= (($project_type > -1) ? ' AND project_type = ' . $project_type : '');
$orderby = property_exists('CProject', $orderby) ? $orderby : 'project_name';
$orderby = ($orderby == 'project_company') ? 'company_name' : $orderby;

$projects = $project->loadAll($orderby . ' ' . $orderdir, $filter);
$projects = array_values($projects);

// The "LP" column flags projects with a task log marked as a problem.
// loadAll() only returns project columns, so without this the column was
// always "-" (and logged an undefined key per row).
$q = new w2p_Database_Query();
$q->addTable('tasks', 't');
$q->addQuery('DISTINCT t.task_project');
$q->addJoin('task_log', 'tl', 'tl.task_log_task = t.task_id', 'inner');
$q->addWhere('tl.task_log_problem = 1');
$problem_projects = array_flip($q->loadColumn());
foreach ($projects as $index => $project_row) {
    $projects[$index]['task_log_problem'] = isset($problem_projects[$project_row['project_id']]) ? 1 : 0;
}

$fieldList = array();
$fieldNames = array();

$module = new w2p_System_Module();
$fields = $module->loadSettings('projects', 'index_list');

if (0 == count($fields)) {
    // TODO: This is only in place to provide an pre-upgrade-safe
    //   state for versions earlier than v2.3
    //   At some point at/after v4.0, this should be deprecated
    $fieldList = array('project_color_identifier', 'project_priority',
        'project_name', 'project_company', 'project_start_date',
        'project_end_date', 'project_actual_end_date', 'project_owner', 'project_task_count');
    $fieldNames = array('%', 'P', 'Project Name', 'Company',
        'Start', 'End', 'Actual', 'Owner', 'Tasks');

    $module->storeSettings('projects', 'index_list', $fieldList, $fieldNames);
    $fields = array_combine($fieldList, $fieldNames);
}
$fieldList = array_keys($fields);
$fieldNames = array_values($fields);

$page = (int) w2PgetParam($_GET, 'page', 1);
$paginator = new w2p_Utilities_Paginator($projects);
$items = $paginator->getItemsOnPage($page);

?>

<form action="./index.php?m=projects" method="post" accept-charset="utf-8">
    <?php echo $paginator->buildNavigation($AppUI, $m, $tab, array('orderby' => $orderby), 'top'); ?>
    <div class="table-responsive"><table id="tblProjects-list" class="tbl list">
        <thead>
            <tr>
                <?php
                foreach ($fieldNames as $index => $name) {
                    $column = ('project_color_identifier' == $fieldList[$index]) ? 'project_percent_complete' : $fieldList[$index];
                    ?><th>
                        <a href="?m=projects&orderby=<?php echo $column; ?>" class="hdr">
                            <?php echo w2p_column_title($fieldNames[$index]); ?>
                        </a>
                    </th><?php
                }
                ?>
                <th>
                    <?php echo $AppUI->_('Selection'); ?>
                </th>
            </tr>
        </thead>
        <tbody>
            <?php
            $none = true;

            $project_types = w2PgetSysVal('ProjectType');
            $project_status = w2PgetSysVal('ProjectStatus');
            $customLookups = array('project_status' => $project_status, 'project_type' => $project_types);

            // Each project's place in $items, so a project's row is found
            // without searching the list (the first one wins, as
            // getProjectIndex() did).
            $itemKeys = array();
            foreach ($items as $key => $item) {
                if (!isset($itemKeys[$item['project_id']])) {
                    $itemKeys[$item['project_id']] = $key;
                }
            }

            // The Departments column: every listed project's departments in
            // one query (getDepartmentList() for each, by department id).
            $departmentLists = in_array('project_departments', $fieldList, true)
                ? (new CProject())->departmentListsOf(array_map('intval', array_column($items, 'project_id'))) : null;

            foreach ($items as $row) {
                $tmpProject = new CProject();
                $st_projects_arr = array();

                if ($row['project_id'] == $row['project_original_parent']) {
                    $tmpProject->project_original_parent = $row['project_original_parent'];
                    $tmpProject->project_status = -1;

                    if ($project_status_filter == -2) {
                        $st_projects_arr = $tmpProject->getStructuredProjects(true);
                    } else {
                        $st_projects_arr = $tmpProject->getStructuredProjects();
                    }
                } else {
                    $st_projects_arr[0][1] = 0;
                }
                if (!is_array($st_projects_arr)) {
                    continue;
                }
                $htmlHelper = new w2p_Output_HTMLHelper($AppUI);

                foreach ($st_projects_arr as $st_project) {
                    $multiproject_id = 0;
                    $project_id = (isset($st_project[0])) ? $st_project[0]['project_id'] : 0;
                    $level = $st_project[1];

                    if ($project_id) {
                        $row = $items[$itemKeys[$project_id] ?? false];
                    }
                    $none = false;
                    $end_date = intval($row['project_end_date']) ? new w2p_Utilities_Date($row['project_end_date']) : null;
                    $actual_end_date = intval($row['project_actual_end_date']) ? new w2p_Utilities_Date($row['project_actual_end_date']) : null;

                    $s = '';
                    if ($level) {
                        $s .= '<tr style="display:none" id="multiproject_tr_' . $row['project_original_parent'] . '_' . $row['project_id'] . '_">';
                        $s .= '<div id="multiproject_' . $row['project_original_parent'] . '_' . $row['project_id'] . '">';
                    } else {
                        $s .= '<tr>';
                    }

                    $htmlHelper->stageRowData($row);
                    foreach ($fieldList as $field) {
                        switch ($field) {
                            case 'project_name':
                                // Only this column needs it: one query per
                                // row instead of one per column.
                                $count_projects = $tmpProject->hasChildProjects($row['project_id']);
                                $s .= '<td width="40%" class="data _name">';
                                if ($level) {
                                    $s .= str_repeat('&nbsp;&nbsp;&nbsp;&nbsp;', ($level - 1));
                                    $s .= '<img src="' . w2PfindImage('corner-dots.gif') . '" alt="" />&nbsp;';
                                    $s .= '<a href="./index.php?m=projects&a=view&project_id=' . $row["project_id"] . '">';
                                    $s .= (nl2br((string) $row['project_description']) ? w2PtoolTip($row[$field], nl2br((string) $row['project_description']), true) : w2PtoolTip($row[$field], $AppUI->_('No information available'), true));
                                    $s .= htmlspecialchars((string) $row[$field], ENT_QUOTES, 'UTF-8') . (nl2br((string) $row['project_description']) ? w2PendTip() : '') . '</a>';
                                } elseif ($count_projects > 0 && !$level) {
                                    $s .= w2PtoolTip($row[$field], nl2br((string) $row['project_description']) .'<br />'.
                                            $AppUI->_('this project is a parent on a multi-project structure').'<br />'.
                                            $AppUI->_('click to show/hide its children'));
                                    $s .= '<a href="javascript: void(0);" onclick="expand_collapse(\'multiproject_tr_' . $row["project_id"] . '_\', \'tblProjects\')">';
                                    $s .= '<img id="multiproject_tr_' . $row["project_id"] . '__expand" src="' . w2PfindImage('icons/expand.gif') . '" alt="' . $AppUI->_('Expand') . '" />';
                                    $s .= '<img id="multiproject_tr_' . $row["project_id"] . '__collapse" src="' . w2PfindImage('icons/collapse.gif') . '" alt="' . $AppUI->_('Collapse') . '" style="display:none" /></a>&nbsp;';
                                    $s .= '<a href="./index.php?m=projects&a=view&project_id=' . $row["project_id"] . '">' . (nl2br((string) $row['project_description']) ? w2PtoolTip($row[$field], nl2br((string) $row['project_description']), true) : '') . htmlspecialchars((string) $row[$field], ENT_QUOTES, 'UTF-8') . (nl2br((string) $row['project_description']) ? w2PendTip() : '') . '</a>' . w2PendTip();
                                } else {
                                    $s .= '<a href="./index.php?m=projects&a=view&project_id=' . $row["project_id"] . '">';
                                    $s .= (nl2br((string) $row['project_description']) ? w2PtoolTip($row[$field], nl2br((string) $row['project_description']), true) : w2PtoolTip($row[$field], $AppUI->_('No information available'), true));
                                    $s .= htmlspecialchars((string) $row[$field], ENT_QUOTES, 'UTF-8') . (nl2br((string) $row['project_description']) ? w2PendTip() : '') . '</a>';
                                }
                                $s .= '</td>';
                                break;
                            case 'project_departments':
                                // hasChildProjects() in a later Name column
                                // reads this project_id (row 262), so it is
                                // still set here.
                                $tmpProject->project_id = $row['project_id'];
                                $dept_array = (null !== $departmentLists)
                                    ? ($departmentLists[(int) $row['project_id']] ?? array()) : null;
                                $s .= '<td class="data _list">';
                                if (is_array($dept_array)) {
                                    foreach ($dept_array as $dept) {
                                        $s .= '<a href="?m=departments&a=view&dept_id='.$dept['dept_id'].'">';
                                        $s .= htmlspecialchars((string) $dept['dept_name'], ENT_QUOTES, 'UTF-8');
                                        $s .= '</a>';
                                        $s .= '<br />';
                                    }
                                }
                                $s .= '</td>';
                                break;
                            default:
                                $s .= $htmlHelper->createCell($field, $row[$field], $customLookups);
                        }
                    }

                    $s .= '<td class="center"><input type="checkbox" name="project_ids[]" value="' . $row['project_id'] . '" aria-label="' . $AppUI->_('Select') . ' ' . htmlspecialchars((string) $row['project_name'], ENT_QUOTES, 'UTF-8') . '" /></td>';

                    if ($level) {
                        $s .= '</div>';
                    }
                    $s .= '</tr>';

                    echo $s;
                }
            }
            $pstatus = w2PgetSysVal('ProjectStatus');
            if ($none) {
                echo '<tr><td colspan="25"><div class="w2p-prose">' . $AppUI->_('No projects to display for this Company, Owner and Type, or your Search returned no results. Please check the filters above and try again.') . '</div></td></tr>';
            }
            ?>
        </tbody>
	</table></div>
	<?php if (!$none) { ?>
        <div class="d-flex flex-wrap justify-content-end align-items-center gap-2">
            <input type="submit" class="btn btn-primary btn-sm" value="<?php echo $AppUI->_('Update projects status'); ?>" />
            <input type="hidden" name="dosql" value="do_project_action" />
            <input type="hidden" name="m" value="projects" />
            <?php // Tabs 0 and 1 are All / All Active, so status N is tab N + 2 ($project_status_filter is tab - 1). ?>
            <?php echo arraySelect($pstatus, 'project_status', 'size="1" class="text" aria-label="' . $AppUI->_('New status for the selected projects') . '"', $project_status_filter - 1, true); ?>
        </div>
	<?php } ?>
    <?php echo $paginator->buildNavigation($AppUI, $m, $tab, array('orderby' => $orderby), 'bottom'); ?>
</form>

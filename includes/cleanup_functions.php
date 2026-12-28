<?php
/**
* This file exists in order to list individual functions which need to be
*   cleaned up, reorganized or eliminated based on usage. Before you touch
*   these, please ensure there are Unit Tests to validate that things work
*   before and after.
*
* @todo/TODO: Every single function in this file.
*
* WARNING: The functions in this file are likely to move to other files as they
*   are updated. Since this file is included within main_functions.php
*   this shouldn't be a problem.
*/


$fixedSysVals = array('CompanyType', 'EventType', 'FileType', 'GlobalCountries', 'GlobalYesNo', 'ProjectPriority', 'ProjectStatus', 'ProjectType', 'TaskDurationType', 'TaskLogReference', 'TaskPriority', 'TaskStatus', 'TaskType', 'UserType');

/**
 * Whether the task is in the global $gantt_arr already.
 *
 * @return bool
 */
function is_task_in_gantt_arr($task)
{
    global $gantt_arr;

    $gantt_arr = isset($gantt_arr) ? $gantt_arr : [];
    $n = count($gantt_arr);
    for ($x = 0; $x < $n; $x++) {
        if ($gantt_arr[$x][0]['task_id'] == $task['task_id']) {
            return true;
        }
    }

    return false;
}

/**
 * E-mails the administrator that someone signed up; returns whether it was
 * sent.
 */
function notifyHR($address, $notUsed, $uaddress, $uusername, $logname, $notUsed2, $userid)
{
    /** @var w2p_Core_CAppUI $AppUI */
    global $AppUI;
    $emailManager = new w2p_Output_EmailManager($AppUI);
    $body = $emailManager->notifyHR($uusername, $logname, $uaddress, $userid);

    $mail = new w2p_Utilities_Mail();
    $mail->To($address);
    $mail->Subject('New External User Created');
    $mail->Body($body);
    return $mail->Send();
}

/**
 * E-mails a new user their login details; returns whether it was sent.
 */
function notifyNewUserCredentials($address, $username, $logname, $logpwd)
{
    /** @var w2p_Core_CAppUI $AppUI */
    global $AppUI;
    $emailManager = new w2p_Output_EmailManager($AppUI);
    $body = $emailManager->notifyNewUserCredentials($username, $logname, $logpwd);

    $mail = new w2p_Utilities_Mail();
    $mail->To($address);
    $mail->Subject('New Account Created - web2Project Project Management System');
    $mail->Body($body);
    return $mail->Send();
}

/**
 * The string without single quotes.
 *
 * @return string
 */
function clean_value($str)
{
    $bad_values = array("'");

    return str_replace($bad_values, '', $str);
}


/**
 * Converts $text to UTF-8 from its detected encoding. Despite the name, this
 * encodes to UTF-8; it never decoded. Without mbstring, $text is returned as is.
 *
 * @param string $text
 *
 * @return string
 *
 * @deprecated No core code calls this. Kept for add-on modules. Use
 *             mb_convert_encoding() directly instead.
 */
function strUTF8Decode($text)
{
    trigger_error('strUTF8Decode() has been deprecated in v5.0 and will be removed in a later version. Use mb_convert_encoding() instead.', E_USER_NOTICE);

    if (!function_exists('mb_convert_encoding')) {
        return $text;
    }
    $encoding = mb_detect_encoding($text . ' ');

    return $encoding ? mb_convert_encoding($text, 'UTF-8', $encoding) : $text;
}

/**
*  This is a kludgy mess because of how the arraySelectTree function is used..
*    it expects - nay, demands! - that the first element of the subarray is the
*    id and the third is the parent id. In most cases, that is fine.. in this
*    one we're using the existing ACL-respecting functions and it has additional
*    fields in "improper" places.
*
* @return array
*/
function temp_filterArrayForSelectTree($projectData)
{
    unset($projectData['project_id']);
    unset($projectData['project_color_identifier']);
    unset($projectData['project_name']);
    unset($projectData['project_start_date']);
    unset($projectData['project_end_date']);
    unset($projectData['project_company']);
    unset($projectData['project_parent']);

    unset($projectData[1]);
    unset($projectData[3]);
    unset($projectData[4]);
    unset($projectData[5]);
    $projectData[6] = ($projectData[0] == $projectData[6]) ? '' : $projectData[6];

    return array_values($projectData);
}

/**
 * The first active module, in menu order, the user can access; null when there
 * is none.
 */
function getReadableModule()
{
    $rows = w2p_Core_CAppUI::moduleRows();
    if (null !== $rows) {
        $modules = array();
        foreach ($rows as $row) {
            if (1 === (int) $row['mod_active']) {
                $modules[] = $row['mod_directory'];
            }
        }
    } else {
        $q = new w2p_Database_Query;
        $q->addTable('modules');
        $q->addQuery('mod_directory');
        $q->addWhere('mod_active = 1');
        $q->addOrder('mod_ui_order');
        $modules = $q->loadColumn();
    }
    foreach ($modules as $mod) {
        if (canAccess($mod)) {
            return $mod;
        }
    }

    return null;
}

/**
 * This function is used to check permissions.
 */
function checkFlag($flag, $perm_type, $old_flag)
{
    if ($old_flag) {
        return (($flag == PERM_DENY) || // permission denied
            ($perm_type == PERM_EDIT && $flag == PERM_READ) // we ask for editing, but are only allowed to read
            ) ? 0 : 1;
    } else {
        if ($perm_type == PERM_READ) {
            return ($flag != PERM_DENY) ? 1 : 0;
        } else {
            // => $perm_type == PERM_EDIT
            return ($flag == $perm_type) ? 1 : 0;
        }
    }
}

/**
 * This function checks certain permissions for
 * a given module and optionally an item_id.
 *
 * $perm_type can be PERM_READ or PERM_EDIT
 *
 * @param int|string $item_id
 */
function isAllowed($perm_type, $mod, $item_id = 0)
{
    $invert = false;
    switch ($perm_type) {
        case PERM_READ:
            $perm_type = 'view';
            break;
        case PERM_EDIT:
            $perm_type = 'edit';
            break;
        case PERM_ALL:
            $perm_type = 'edit';
            break;
        case PERM_DENY:
            $perm_type = 'view';
            $invert = true;
            break;
    }
    $allowed = getPermission($mod, $perm_type, $item_id);
    if ($invert) {
        return !$allowed;
    }

    return $allowed;
}

/**
 * Whether the current user may do $perm on the module, or on one of its
 * records. A task the user can't reach by itself is allowed when its project
 * is.
 */
function getPermission($mod, $perm, $item_id = 0)
{
    // First check if the module is readable, i.e. has view permission.
    $perms = &$GLOBALS['AppUI']->acl();
    $result = $perms->checkModule($mod, $perm);
    // If we have access then we need to ensure we are not denied access to the particular
    // item.
    if ($result && $item_id) {
        if ($perms->checkModuleItemDenied($mod, $perm, $item_id)) {
            $result = false;
        }
    }
    // If denied we need to check if we are allowed the task.  This can be done
    // a lot better in PHPGACL, but is here for compatibility.
    if ($mod == 'tasks' && !$result && $item_id > 0) {
        $q = new w2p_Database_Query;
        $q->addTable('tasks');
        $q->addQuery('task_project');
        $q->addWhere('task_id = ' . (int) $item_id);
        $project_id = $q->loadResult();
        $result = getPermission('projects', $perm, $project_id);
    }

    return $result;
}

/**
 * Whether the current user may view the module, or the record given.
 *
 * @param int|string $item_id
 */
function canView($mod, $item_id = 0)
{
    return getPermission($mod, 'view', $item_id);
}
/**
 * Whether the current user may edit the module, or the record given.
 *
 * @param int|string $item_id
 */
function canEdit($mod, $item_id = 0)
{
    return getPermission($mod, 'edit', $item_id);
}
/**
 * Whether the current user may add to the module.
 *
 * @param int|string $item_id
 */
function canAdd($mod, $item_id = 0)
{
    return getPermission($mod, 'add', $item_id);
}
/**
 * Whether the current user may delete from the module, or the record given.
 *
 * @param int|string $item_id
 */
function canDelete($mod, $item_id = 0)
{
    return getPermission($mod, 'delete', $item_id);
}
/**
 * Whether the current user may access the module.
 */
function canAccess($mod)
{
    return getPermission($mod, 'access');
}

/**
 * The <option>s for a task and its subtasks, indented by depth, leaving out
 * $task_id (the task being edited).
 *
 * @return string
 */
function buildTaskTree($task_data, $depth, $projTasks, $all_tasks, $parents, $task_parent, $task_id)
{
    $output = '';

    $projTasks[$task_data['task_id']] = $task_data['task_name'];
    $task_data['task_name'] = mb_strlen($task_data['task_name']) > 45 ? mb_substr($task_data['task_name'], 0, 45) . '...' : $task_data['task_name'];
    $selected = $task_data['task_id'] == $task_parent ? ' selected="selected"' : '';

    $output .= '<option value="' . $task_data['task_id'] . '"' . $selected . '>' . str_repeat('&nbsp;', $depth * 3) . w2PFormSafe($task_data['task_name']) . '</option>';

    if (isset($parents[$task_data['task_id']])) {
        foreach ($parents[$task_data['task_id']] as $child_task) {
            if ($child_task != $task_id) {
                $output .= buildTaskTree($all_tasks[$child_task], ($depth + 1), $projTasks, $all_tasks, $parents, $task_parent, $task_id);
            }
        }
    }

    return $output;
}

// from modules/tasks/addedit.php and modules/projectdesigners/vw_actions.php
/**
 * Adds the date a task's dependants start from (its end, a milestone's start,
 * or the project's start) to $date_array.
 *
 * @return void
 */
function build_date_list(&$date_array, $row)
{
    global $project;
    // if this task_dynamic is not tracked, set end date to proj start date
    if (!in_array($row['task_dynamic'], CTask::$tracked_dynamics)) {
        $date = new w2p_Utilities_Date($project->project_start_date);
    } elseif ($row['task_milestone'] == 0) {
        $date = new w2p_Utilities_Date($row['task_end_date']);
    } else {
        $date = new w2p_Utilities_Date($row['task_start_date']);
    }
    $sdate = $date->format('%d/%m/%Y');
    $shour = $date->format('%H');
    $smin = $date->format('%M');

    $date_array[$row['task_id']] = array($row['task_name'], $sdate, $shour, $smin);
}

// from modules/tasks/ae_dates.php
/**
 * The translated short name of a weekday, counted from LOCALE_FIRST_DAY.
 *
 * @return string
 */
function cal_work_day_conv($val)
{
    /** @var w2p_Core_CAppUI $AppUI */
    global $locale_char_set, $AppUI;
    setlocale(LC_TIME, 'en');
    $wk = Date_Calc::getCalendarWeek(null, null, null, '%a', LOCALE_FIRST_DAY);
    setlocale(LC_ALL, $AppUI->user_lang);

    // Translations are already UTF-8.
    $day_name = $AppUI->_($wk[($val - LOCALE_FIRST_DAY) % 7]);

    return htmlspecialchars($day_name, ENT_COMPAT, $locale_char_set);
}

/**
 * Does nothing any more: returns an empty string.
 *
 * @param array $fields
 *
 * @return string
 */
function __extract_from_showtask(&$arr, $level, $today_view, $listTable, $fields = array())
{
    return '';
}

/**
 * Does nothing any more: returns an empty string.
 *
 * @param int   $level
 * @param bool  $today_view
 * @param array $fields
 */
function showtask_new(&$arr, $level = 0, $today_view = false, $listTable = null, $fields = array())
{
    return __extract_from_showtask($arr, $level, $today_view, $listTable, $fields);
}

/**
 * Adds a task to the global $gantt_arr, unless it is already there.
 *
 * $gantt_arr is a flat list in drawing order. Each entry is
 * array(task, level): the task row (task_id, task_project, task_name,
 * task_start_date, task_end_date, task_percent_complete, task_milestone, ...)
 * and its depth in the task tree, 0 for a top-level task. To draw one
 * project's tasks, filter on task_project.
 *
 * @param array $a        The task row
 * @param int   $level    Depth in the task tree
 * @param mixed $notUsed  Unused, kept for old callers
 *
 * @return void
 */
function showgtask(&$a, $level = 0, $notUsed = 0)
{
    /* Add tasks to gantt chart */
    global $gantt_arr;
    if (!is_task_in_gantt_arr($a)) {
        $gantt_arr[] = array($a, $level);
    }
}

/**
 * Prints a task's subtasks with showtask_new(), all the way down.
 *
 * @param int $level
 *
 * @return void
 */
function findchild_new(&$tarr, $parent, $level = 0)
{
    global $shown_tasks;

    $level++;
    $n = count($tarr);

    for ($x = 0; $x < $n; $x++) {
        if ($tarr[$x]['task_parent'] == $parent && $tarr[$x]['task_parent'] != $tarr[$x]['task_id']) {
            echo showtask_new($tarr[$x], $level, true);
            $shown_tasks[$tarr[$x]['task_id']] = $tarr[$x]['task_id'];
            findchild_new($tarr, $tarr[$x]['task_id'], $level);
        }
    }
}

/**
 * Adds a task's subtasks to the Gantt chart with showgtask(), all the way
 * down.
 *
 * @param int $level
 *
 * @return void
 */
function findchild_gantt(&$tarr, $parent, $level = 0)
{
    $level++;
    $n = count($tarr);

    for ($x = 0; $x < $n; $x++) {
        if ($tarr[$x]['task_parent'] == $parent && $tarr[$x]['task_parent'] != $tarr[$x]['task_id']) {
            showgtask($tarr[$x], $level, 0);
            findchild_gantt($tarr, $tarr[$x]['task_id'], $level);
        }
    }
}

// from modules/tasks/tasks.class.php
/**
 * Sorts an array of rows by columns: array_csort($rows, 'col', 'col2', ...).
 * Tasks with no end date sort by their start plus duration. Only the
 * columns are passed on to array_multisort(): flags such as SORT_DESC are
 * accepted but have never had an effect.
 *
 * @deprecated since v5.1, to be removed in v6.0: nothing calls it
 */
function array_csort() { //coded by Ichier2003
    trigger_error('array_csort() has been deprecated in v5.1 and will be removed in v6.0. Sort with array_multisort() or usort() instead.', E_USER_NOTICE);

    $args = func_get_args();
    $marray = array_shift($args);

    if (empty($marray)) {
        return array();
    }

    $i = 0;
    $sortarr = array();
    // The columns to sort by, then the rows, all by reference.
    $columns = array();
    foreach ($args as $arg) {
        $i++;
        if (is_string($arg)) {
            for ($j = 0, $j_cmp = count($marray); $j < $j_cmp; $j++) {

                /* we have to calculate the end_date via start_date+duration for
                ** end='0000-00-00 00:00:00' before sorting, see mantis #1509:

                ** Task definition writes the following to the DB:
                ** A without start date: start = end = NULL
                ** B with start date and empty end date: start = startdate,
                end = '0000-00-00 00:00:00'
                ** C start + end date: start= startdate, end = end date

                ** A the end_date for the middle task (B) is ('dynamically') calculated on display
                ** via start_date+duration, it may be that the order gets wrong due to the fact
                ** that sorting has taken place _before_.
                */
                if ($marray[$j]['task_end_date'] == '0000-00-00 00:00:00') {
                    $marray[$j]['task_end_date'] = calcEndByStartAndDuration($marray[$j]);
                }

                if ('' == $arg) { continue; }

                $sortarr[$i][] = $marray[$j][$arg];
            }
        } else {
            $sortarr[$i] = $arg;
        }
        if (!isset($sortarr[$i]) || !is_array($sortarr[$i])) {
            continue;
        }
        $columns[] = &$sortarr[$i];
    }
    $columns[] = &$marray;

    array_multisort(...$columns);

    return $marray;
}

// from modules/tasks/tasks.class.php
/**
 * Calc End Date via Startdate + Duration
 *
 * @param array  $task A DB row from the earlier fetched tasklist
 *
 * @return string Return calculated end date in MySQL-TIMESTAMP format
 */
function calcEndByStartAndDuration($task)
{
    $end_date = new w2p_Utilities_Date($task['task_start_date']);
    $end_date->addSeconds($task['task_duration'] * $task['task_duration_type'] * 3600);

    return $end_date->format(FMT_DATETIME_MYSQL);
}

// from modules/tasks/tasks.class.php
/**
 * A task list's column heading that sorts by the item (and flips the order
 * when it already does).
 *
 * @param string $a
 *
 * @return string
 */
function sort_by_item_title($title, $item_name, $item_type, $a = '')
{
    /** @var w2p_Core_CAppUI $AppUI */
    global $AppUI, $project_id, $task_id, $m;
    global $task_sort_item1, $task_sort_type1, $task_sort_order1;
    global $task_sort_item2, $task_sort_type2, $task_sort_order2;

    if ($task_sort_item2 == $item_name) {
        $item_order = $task_sort_order2;
    }
    if ($task_sort_item1 == $item_name) {
        $item_order = $task_sort_order1;
    }

    $s = '';

    if (isset($item_order)) {
        $show_icon = true;
    } else {
        $show_icon = false;
        $item_order = SORT_DESC;
    }

    /* flip the sort order for the link */
    $item_order = ($item_order == SORT_ASC) ? SORT_DESC : SORT_ASC;
    if ($m == 'tasks') {
        $s .= '<a href="./index.php?m=tasks' . (($task_id > 0) ? ('&amp;a=view&amp;task_id=' . $task_id) : $a);
    } elseif ($m == 'calendar') {
        $s .= '<a href="./index.php?m=events&amp;a=day_view';
    } else {
        $s .= '<a href="./index.php?m=projects&amp;bypass=1' . (($project_id > 0) ? ('&amp;a=view&amp;project_id=' . $project_id) : '');
    }
    $s .= '&amp;task_sort_item1=' . $item_name;
    $s .= '&amp;task_sort_type1=' . $item_type;
    $s .= '&amp;task_sort_order1=' . $item_order;
    if ($task_sort_item1 == $item_name) {
        $s .= '&amp;task_sort_item2=' . $task_sort_item2;
        $s .= '&amp;task_sort_type2=' . $task_sort_type2;
        $s .= '&amp;task_sort_order2=' . $task_sort_order2;
    } else {
        $s .= '&amp;task_sort_item2=' . $task_sort_item1;
        $s .= '&amp;task_sort_type2=' . $task_sort_type1;
        $s .= '&amp;task_sort_order2=' . $task_sort_order1;
    }
    $s .= '" class="hdr">' . $AppUI->_($title);
    if ($show_icon) {
        $s .= '&nbsp;<img src="' . w2PfindImage('arrow-' . (($item_order == SORT_ASC) ? 'up' : 'down') . '.gif') . '" alt="' . $AppUI->_(($item_order == SORT_ASC) ? 'Ascending' : 'Descending') . '" />';
    }

    return $s.'</a>';
}

// from modules/tasks/tasksperuser_sub.php
/**
 * The rows of a task's subtasks the user is assigned to, for the Tasks per
 * User report.
 *
 * @return string
 */
function doChildren($list, $N, $id, $uid, $level, $maxlevels, $display_week_hours, $ss, $se)
{
    $tmp = '';
    if ($maxlevels == -1 || $level < $maxlevels) {
        for ($c = 0; $c < $N; $c++) {
            $task = $list[$c];
            if (($task->task_parent == $id) and isChildTask($task)) {
                // we have a child, do we have the user as a member?
                if (isMemberOfTask($list, $N, $uid, $task)) {
                    $tmp .= displayTask($list, $task, $level, $display_week_hours, $ss, $se, $uid);
                    $tmp .= doChildren($list, $N, $task->task_id, $uid, $level++, $maxlevels, $display_week_hours, $ss, $se);
                }
            }
        }
    }

    return $tmp;
}

// from modules/reports/tasksperuser.php
/**
 * The rows of a task's subtasks the user is assigned to, for the Tasks per
 * User report (the per-user view).
 *
 * @param bool $log_all_projects
 *
 * @return string
 */
function doChildren_r($list, $Lusers, $N, $id, $uid, $level, $maxlevels, $display_week_hours, $ss, $se, $log_all_projects = false)
{
    $tmp = "";
    if ($maxlevels == -1 || $level < $maxlevels) {
        for ($c = 0; $c < $N; $c++) {
            $task = $list[$c];
            if (($task->task_parent == $id) and isChildTask($task)) {
                // we have a child, do we have the user as a member?
                if (isMemberOfTask_r($list, $Lusers, $N, $uid, $task)) {
                    $tmp .= displayTask_r($list, $task, $level, $display_week_hours, $ss, $se, $log_all_projects, $uid);
                    $tmp .= doChildren_r($list, $Lusers, $N, $task->task_id, $uid, $level++, $maxlevels, $display_week_hours, $ss, $se, $log_all_projects);
                }
            }
        }
    }

    return $tmp;
}

// from modules/tasks/tasksperuser_sub.php
/**
 * Whether the user is assigned to the task (from the global
 * $user_assigned_tasks).
 *
 * @return bool
 */
function isMemberOfTask($notUsed, $notUsed2, $user_id, $task)
{
    global $user_assigned_tasks;

    if (isset($user_assigned_tasks[$user_id])) {
        if (in_array($task->task_id, $user_assigned_tasks[$user_id])) {
            return true;
        }
    }

    return false;
}

// from modules/reports/tasksperuser.php
/**
 * Whether the user is among the task's assignees in $Lusers.
 *
 * @return bool
 */
function isMemberOfTask_r($list, $Lusers, $N, $user_id, $task)
{
    for ($i = 0; $i < $N && $list[$i]->task_id != $task->task_id; $i++)
        ;
    $users = $Lusers[$i];

    foreach ($users as $task_user_id => $notUsed) {
        if ($task_user_id == $user_id) {
            return true;
        }
    }

    // check child tasks if any

    for ($c = 0; $c < $N; $c++) {
        $ntask = $list[$c];
        if (($ntask->task_parent == $task->task_id) and isChildTask($ntask)) {
            // we have a child task
            if (isMemberOfTask_r($list, $Lusers, $N, $user_id, $ntask)) {
                return true;
            }
        }
    }

    return false;
}

// from modules/tasks/tasksperuser_sub.php
/**
 * A task's row for the Tasks per User report.
 */
function displayTask($list, $task, $level, $display_week_hours, $fromPeriod, $toPeriod, $user_id)
{
    /** @var w2p_Core_CAppUI $AppUI */
    global $AppUI, $durnTypes, $active_users, $zi, $projects;
    //if the user has no permission to the project don't show the tasks
    if (!(key_exists($task->task_project, $projects))) {
        return;
    }

    $htmlHelper = new w2p_Output_HTMLHelper($AppUI);

    $zi++;
    $users = $task->task_assigned_users;
    $task->userPriority = $task->getUserSpecificTaskPriority($user_id);
    $project = $task->getProject();
    $tmp = '<tr>';
    $tmp .= '<td align="center" nowrap="nowrap">';
    $tmp .= '<input type="checkbox" name="selected_task[' . $task->task_id . ']" value="' . $task->task_id . '" />';
    $tmp .= '</td>';
    $tmp .= $htmlHelper->createCell('user_priority', $task->userPriority);
    $tmp .= '<td class="_name">';

    for ($i = 0; $i < $level; $i++) {
        $tmp .= '&#160';
    }

    if ($task->task_milestone == true) {
        $tmp .= '<b>';
    }
    if ($level >= 1) {
        $tmp .= '<img src="' . w2PfindImage('corner-dots.gif') . '" width="16" height="12" alt="" style="float: left;">';
    }
    $tmp .= '<a href="?m=tasks&a=view&task_id=' . $task->task_id . '">' . htmlspecialchars((string) $task->task_name, ENT_QUOTES, 'UTF-8') . '</a>';
    if ($task->task_milestone == true) {
        $tmp .= '</b>';
    }
    if (0 != $task->task_priority) {
        $tmp .= '&nbsp;(' . w2PpriorityIcon($task->task_priority) . ')';
    }
    $tmp .= '</td>';
    $tmp .= '<td align="left">';
    $tmp .= '<a href="?m=projects&a=view&project_id=' . $task->task_project . '" style="background-color:#' . $project['project_color_identifier'] . '; color:' . bestColor($project['project_color_identifier']) . '">' . htmlspecialchars((string) $project['project_name'], ENT_QUOTES, 'UTF-8') . '</a>';
    $tmp .= '</td>';
    $tmp .= $htmlHelper->createCell('task_duration', $task->task_duration . ' ' . mb_substr($AppUI->_($durnTypes[$task->task_duration_type]), 0, 1));
    $tmp .= $htmlHelper->createCell('task_start_date', $task->task_start_date);
    $tmp .= $htmlHelper->createCell('task_end_date', $task->task_end_date);
    if ($display_week_hours) {
        $tmp .= displayWeeks($list, $task, $level, $fromPeriod, $toPeriod);
    }
    $tmp .= '<td>';
    $sep = $us = '';
    foreach ($users as $notUsed => $row) {
        if ($row['user_id']) {
            $us .= '<a href="?m=users&a=view&user_id=' . (int) $row['user_id'] . '">' . $sep . htmlspecialchars((string) $row['contact_name'], ENT_QUOTES, 'UTF-8') . '&nbsp;(' . $row['perc_assignment'] . '%)</a>';
            $sep = ', ';
        }
    }
    $tmp .= $us;
    $tmp .= '</td>';

    // create the list of possible assignees
    $size = (count($active_users) > 5) ? 5 : 3;
    $tmp .= '<td valign="top" align="center" nowrap="nowrap">';
    $tmp .= '<select name="add_users" style="width:200px" size="'.$size.'" class="text" multiple="multiple" ondblclick="javascript:chAssignment(' . $user_id . ', 0, false)">';
    foreach ($active_users as $id => $name) {
        $tmp .= '<option value="' . $id . '">' . htmlspecialchars((string) $name, ENT_QUOTES, 'UTF-8') . '</option>';
    }
    $tmp .= '</select>';
    $tmp .= '</td>';

    $tmp .= '</tr>';

    return $tmp;
}

// from modules/reports/tasksperuser.php
/**
 * A task's row for the Tasks per User report (the per-user view).
 *
 * @param bool $log_all_projects
 * @param int  $user_id
 *
 * @return string
 */
function displayTask_r($list, $task, $level, $display_week_hours, $fromPeriod, $toPeriod, $log_all_projects = false, $user_id = 0)
{
    /** @var w2p_Core_CAppUI $AppUI */
    global $AppUI;

    $htmlHelper = new w2p_Output_HTMLHelper($AppUI);

    $tmp = '';
    $tmp .= '<tr><td align="left" nowrap="nowrap">&#160&#160&#160';
    for ($i = 0; $i < $level; $i++) {
        $tmp .= '&#160&#160&#160';
    }
    if ($level == 0) {
        $tmp .= '<b>';
    } elseif ($level == 1) {
        $tmp .= '<i>';
    }
    $tmp .= htmlspecialchars((string) $task->task_name, ENT_QUOTES, 'UTF-8');
    if ($level == 0) {
        $tmp .= '</b>';
    } elseif ($level == 1) {
        $tmp .= '</i>';
    }
    $tmp .= '&#160&#160&#160</td>';
    if ($log_all_projects) {
        //Show project name when we are logging all projects
        $project = $task->getProject();
        $tmp .= '<td nowrap="nowrap">';
        if (!isChildTask($task)) {
            //However only show the name on parent tasks and not the children to make it a bit cleaner
            $tmp .= htmlspecialchars((string) $project['project_name'], ENT_QUOTES, 'UTF-8');
        }
        $tmp .= '</td>';
    }

    $tmp .= $htmlHelper->createCell('task_start_date', $task->task_start_date);
    $tmp .= $htmlHelper->createCell('task_end_date', $task->task_end_date);

    if ($display_week_hours) {
        $tmp .= displayWeeks_r($list, $task, $level, $fromPeriod, $toPeriod, $user_id);
    }
    $tmp .= "</tr>\n";

    return $tmp;
}

// from modules/tasks/tasksperuser_sub.php
/**
 * Whether the task has a parent.
 *
 * @return bool
 */
function isChildTask($task)
{
    return $task->task_id != $task->task_parent;
}

// from modules/tasks/tasksperuser_sub.php
/**
 * The week headings of the report's period; empty without a period or
 * allocated hours.
 *
 * @return string
 */
function weekDates($display_allocated_hours, $fromPeriod, $toPeriod)
{
    if ($fromPeriod == -1) {
        return '';
    }
    if (!$display_allocated_hours) {
        return '';
    }

    $s = new w2p_Utilities_Date($fromPeriod);
    $e = new w2p_Utilities_Date($toPeriod);
    $sw = getBeginWeek($s);
    $dw = ceil($e->dateDiff($s) / 7);
    $ew = $sw + $dw;
    $row = '';
    for ($i = $sw; $i <= $ew; $i++) {
        $wn = $s->getWeekofYear() % 52;
        $wn = ($wn != 0) ? $wn : 52;

        $row .= '<th title="' . $s->getYear() . '" nowrap="nowrap">' . $wn . '</th>';
        $s->addSeconds(168 * 3600); // + one week
    }

    return $row;
}

// from modules/reports/tasksperuser.php
/**
 * The week headings of the report's period (the per-user view); empty without
 * a period or allocated hours.
 *
 * @return string
 */
function weekDates_r($display_allocated_hours, $fromPeriod, $toPeriod)
{
    /** @var w2p_Core_CAppUI $AppUI */
    global $AppUI;

    if ($fromPeriod == -1) {
        return '';
    }
    if (!$display_allocated_hours) {
        return '';
    }

    $s = new w2p_Utilities_Date($fromPeriod);
    $e = new w2p_Utilities_Date($toPeriod);
    $sw = getBeginWeek($s);
    $ew = getEndWeek($e);

    $row = '';
    for ($i = $sw; $i <= $ew; $i++) {
        $sdf = substr($AppUI->getPref('SHDATEFORMAT'), 3);
        $row .= '<td nowrap="nowrap" bgcolor="#A0A0A0"><font color="black"><b>' . $s->format($sdf) . '</b></font></td>';
        $s->addSeconds(168 * 3600); // + one week
    }

    return $row;
}

// from modules/tasks/tasksperuser_sub.php
/**
 * How many week columns the report's period has; 0 without a period or
 * allocated hours.
 */
function weekCells($display_allocated_hours, $fromPeriod, $toPeriod)
{
    if ($fromPeriod == -1) {
        return 0;
    }
    if (!$display_allocated_hours) {
        return 0;
    }

    $s = new w2p_Utilities_Date($fromPeriod);
    $e = new w2p_Utilities_Date($toPeriod);
    $sw = getBeginWeek($s);
    $dw = ceil($e->dateDiff($s) / 7);
    $ew = $sw + $dw;

    return $ew - $sw + 1;
}

// from modules/reports/tasksperuser.php
/**
 * How many week columns the report's period has (the per-user view); 0 without
 * a period or allocated hours.
 */
function weekCells_r($display_allocated_hours, $fromPeriod, $toPeriod)
{
    if ($fromPeriod == -1) {
        return 0;
    }
    if (!$display_allocated_hours) {
        return 0;
    }

    $s = new w2p_Utilities_Date($fromPeriod);
    $e = new w2p_Utilities_Date($toPeriod);
    $sw = getBeginWeek($s);
    $ew = getEndWeek($e);

    return $ew - $sw + 1;
}

// from modules/tasks/tasksperuser_sub.php
// Look for a user when he/she has been allocated
// to this task and when. Report this in weeks
// This function is called within 'displayTask()'
/**
 * A task's week cells for the report's period, marking the weeks it runs.
 *
 * @return string
 */
function displayWeeks($list, $task, $level, $fromPeriod, $toPeriod)
{
    if ($fromPeriod == -1) {
        return '';
    }

    $s = new w2p_Utilities_Date($fromPeriod);
    $e = new w2p_Utilities_Date($toPeriod);
    $sw = getBeginWeek($s);
    $dw = ceil($e->dateDiff($s) / 7);
    $ew = $sw + $dw;

    $st = new w2p_Utilities_Date($task->task_start_date);
    $et = new w2p_Utilities_Date($task->task_end_date);
    $stw = getBeginWeek($st);
    $dtw = ceil($et->dateDiff($st) / 7);
    $etw = $stw + $dtw;

    $row = '';
    for ($i = $sw; $i <= $ew; $i++) {
        if ($i >= $stw and $i < $etw) {
            $color = 'blue';
            if ($level == 0 and hasChildren($list, $task)) {
                $color = '#C0C0FF';
            } elseif ($level == 1 and hasChildren($list, $task)) {
                $color = '#9090FF';
            }
            $row .= '<td  nowrap="nowrap" bgcolor="' . $color . '">';
        } else {
            $row .= '<td nowrap="nowrap">';
        }
        $row .= '&#160&#160</td>';
    }

    return $row;
}

/**
 * Look for a user when he/she has been allocated
 * to this task and when. Report this in weeks
 * This function is called within 'displayTask_r()'
 * from modules/reports/tasksperuser.php
 *
 * @param int $user_id
 *
 * @return string
 */
function displayWeeks_r($list, $task, $level, $fromPeriod, $toPeriod, $user_id = 0)
{
    if ($fromPeriod == -1) {
        return '';
    }
    $s = new w2p_Utilities_Date($fromPeriod);
    $e = new w2p_Utilities_Date($toPeriod);
    $sw = getBeginWeek($s);
    $ew = getEndWeek($e);

    $st = new w2p_Utilities_Date($task->task_start_date);
    $et = new w2p_Utilities_Date($task->task_end_date);
    $stw = getBeginWeek($st);
    $etw = getEndWeek($et);

    $row = '';
    // The task's assignees, read the first time a week of the task needs
    // them (they don't change from week to week).
    $users = null;
    for ($i = $sw; $i <= $ew; $i++) {
        $assignment = '';

        if ($i >= $stw and $i < $etw) {
            $color = '#0000FF';
            if ($level == 0 and hasChildren($list, $task)) {
                $color = '#C0C0FF';
            } elseif ($level == 1 and hasChildren($list, $task)) {
                $color = '#9090FF';
            }

            if ($user_id) {
                if (null === $users) {
                    $users = $task->assignees($task->task_id);
                }
                $assignment = ($users[$user_id]['perc_assignment']) ? $users[$user_id]['perc_assignment'].'%' : '';
            }
        } else {
            $color = '#FFFFFF';
        }
        $row .= '<td bgcolor="' . $color . '" class="center">';
        $row .= '<font color="'.bestColor($color).'">';
        $row .= $assignment;
        $row .= '</font>';
        $row .= '</td>';
    }

    return $row;
}

// from modules/tasks/tasksperuser_sub.php
// from modules/reports/tasksperuser.php
/**
 * The number of the week a period or task starts in.
 *
 * Weeks are ISO weeks (Monday to Sunday), the numbering of %U, so this is
 * the ISO week of the date. (These used to step to the Sunday before, or
 * the Saturday after, and number that. Stepping to a Sunday and taking its
 * ISO week would put Monday-Saturday dates one week early.)
 *
 * @param w2p_Utilities_Date $d
 *
 * @return int
 */
function getBeginWeek($d)
{
    return (int) $d->format('%U');
}

// from modules/tasks/tasksperuser_sub.php
// from modules/reports/tasksperuser.php
/**
 * The number of the week a period or task ends in (see getBeginWeek()).
 *
 * @param w2p_Utilities_Date $d
 *
 * @return int
 */
function getEndWeek($d)
{
    return (int) $d->format('%U');
}

// from modules/tasks/tasksperuser_sub.php
// from modules/reports/tasksperuser.php
/**
 * Whether any task in the list has this task as its parent.
 *
 * @return bool
 */
function hasChildren($list, $task)
{
    foreach ($list as $t) {
        if ($t->task_parent == $task->task_id) {
            return true;
        }
    }

    return false;
}

// from modules/tasks/tasksperuser_sub.php
/**
 * The task when no one is assigned to it, otherwise null.
 */
function getOrphanedTasks($tval)
{
    return (sizeof($tval->task_assigned_users) > 0) ? null : $tval;
}

// from modules/tasks/viewgantt.php
/**
 * Adds a task to the global $filter_task_list, at its level.
 *
 * @param int $level
 *
 * @return void
 */
function showfiltertask(&$a, $level=0)
{
     /* Add tasks to the filter task aray */
     global $filter_task_list, $parents;
     $filter_task_list[] = array($a, $level);
     $parents[$a['task_parent']] = true;
}
// from modules/tasks/viewgantt.php
/**
 * Adds a task's subtasks to the global $filter_task_list, all the way down.
 *
 * @param int $level
 *
 * @return void
 */
function findfiltertaskchild(&$tarr, $parent, $level=0)
{
     $level++;
     $n = count($tarr);
     for ($x=0; $x < $n; $x++) {
          if ($tarr[$x]['task_parent'] == $parent && $tarr[$x]['task_parent'] != $tarr[$x]['task_id']) {
               showfiltertask($tarr[$x], $level);
               findfiltertaskchild($tarr, $tarr[$x]['task_id'], $level);
          }
     }
}

// from modules/system/roles/roles.class.php
/**
 * A role's row on the Roles page, or the form to add or edit one.
 *
 * @return string
 */
function showRoleRow($role = null)
{
    /** @var w2p_Core_CAppUI $AppUI */
    global $canEdit, $canDelete, $role_id, $AppUI, $roles;

    // called without a role for the "add role" row
    $id = $role['id'] ?? 0;
    $name = $role['value'] ?? '';
    $description = $role['name'] ?? '';

    if (!$id) {
        $roles_arr = array(0 => '(' . $AppUI->_('Copy Role') . '...)');
        foreach ($roles as $role) {
            $roles_arr[$role['id']] = $role['name'];
        }
    }

    $s = '';
    if (($role_id == $id || $id == 0) && $canEdit) {
        // edit form
        $s .= '<form name="roleFrm" method="post" action="?m=system&u=roles" accept-charset="utf-8">';
        $s .= '<input type="hidden" name="dosql" value="do_role_aed" />';
        $s .= '<input type="hidden" name="del" value="0" />';
        $s .= '<input type="hidden" name="role_id" value="' . $id . '" />';
        $s .= '<tr><td>&nbsp;</td>';
        $s .= '<td valign="top"><input type="text" size="20" name="role_name" value="' . htmlspecialchars((string) $name, ENT_QUOTES, 'UTF-8') . '" class="text" aria-label="' . $AppUI->_('Role ID') . '" /></td>';
        $s .= '<td valign="top"><input type="text" size="50" name="role_description" class="text" aria-label="' . $AppUI->_('Description') . '" value="' . htmlspecialchars((string) $description, ENT_QUOTES, 'UTF-8') . '">' . ($id ? '' : '&nbsp;&nbsp;&nbsp;&nbsp;' . arraySelect($roles_arr, 'copy_role_id', 'class="text" aria-label="' . $AppUI->_('Copy permissions from') . '"', 0, true));
        $s .= '<input type="submit" value="' . $AppUI->_($id ? 'save' : 'add') . '" class="button btn btn-primary btn-mini right" /></td>';
    } else {
        $s .= '<tr><td width="50" valign="top">';
        if ($canEdit) {
            $s .= '<a href="?m=system&u=roles&role_id=' . $id . '" aria-label="' . $AppUI->_('Edit') . '">' . w2PshowImage('icons/stock_edit-16.png') . '</a><a href="?m=system&u=roles&a=viewrole&role_id=' . $id . '" aria-label="' . $AppUI->_('Permissions') . '">' . w2PshowImage('obj/lock.gif') . '</a>';
        }
        if ($canDelete && strpos($name, 'admin') === false) {
            $s .= '<a href=\'javascript:delIt(' . $id . ')\' aria-label="' . $AppUI->_('Delete') . '">' . w2PshowImage('icons/stock_delete-16.png') . '</a>';
        }
        $s .= '</td><td valign="top">' . htmlspecialchars((string) $name, ENT_QUOTES, 'UTF-8') . '</td><td valign="top">' . $AppUI->_($description) . '</td>';
    }
    $s .= '</tr>';

    return $s;
}

// from modules/system/syskeys/syskeys.class.php
/**
 * A system value's text split into key => value, with its key's separators.
 *
 * @return array
 */
function parseFormatSysval($text, $syskey)
{
    $q = new w2p_Database_Query;
    $q->addTable('syskeys');
    $q->addQuery('syskey_type, syskey_sep1, syskey_sep2');
    $q->addWhere('syskey_id = ' . (int) $syskey);
    $q->exec();
    $row = $q->fetchRow();
    $q->clear();
    // type 0 = list
    $sep1 = $row['syskey_sep1']; // item separator
    $sep2 = $row['syskey_sep2']; // alias separator

    // A bit of magic to handle newlines and returns as separators
    // Missing sep1 is treated as a newline.
    if (!isset($sep1) || empty($sep1)) {
        $sep1 = "\n";
    }
    if ($sep1 == "\\n") {
        $sep1 = "\n";
    }
    if ($sep1 == "\\r") {
        $sep1 = "\r";
    }

    $temp = explode($sep1, $text);
    $arr = array();
    // We use trim() to make sure a numeric that has spaces
    // is properly treated as a numeric
    foreach ($temp as $item) {
        if ($item) {
            $sep2 = empty($sep2) ? "\n" : $sep2;
            $temp2 = explode($sep2, $item);
            if (isset($temp2[1])) {
                $arr[mb_trim($temp2[0])] = mb_trim($temp2[1]);
            } else {
                $arr[mb_trim($temp2[0])] = mb_trim($temp2[0]);
            }
        }
    }

    return $arr;
}

// from modules/system/billingcode.php
/**
 * A billing code's row on the Billing Codes page.
 *
 * @return string
 */
function showcodes(&$a)
{
    /** @var w2p_Core_CAppUI $AppUI */
    global $AppUI, $company_id;

    $s = '
<tr>
    <td width=40>
        <a href="?m=system&amp;a=billingcode&amp;company_id=' . $company_id . '&amp;billingcode_id=' . $a['billingcode_id'] . '" title="' . $AppUI->_('edit') . '">
            <img src="' . w2PfindImage('icons/stock_edit-16.png') . '" alt="Edit" /></a>';

    if ($a['billingcode_status'] == 0)
        $s .= '<a href="javascript:delIt2(' . $a['billingcode_id'] . ');" title="' . $AppUI->_('delete') . '">
            <img src="' . w2PfindImage('icons/stock_delete-16.png') . '" alt="Delete" /></a>';

    $s .= '
    </td>
    <td align="left">&nbsp;' . htmlspecialchars((string) $a['billingcode_name'], ENT_QUOTES, 'UTF-8') . ($a['billingcode_status'] == 1 ? ' (deleted)' : '') . '</td>
    <td nowrap="nowrap" align="center">' . $a['billingcode_value'] . '</td>
    <td nowrap="nowrap">' . htmlspecialchars((string) $a['billingcode_desc'], ENT_QUOTES, 'UTF-8') . '</td>
</tr>';

    return $s;
}

// from modules/smartsearch/smartsearch.class.php
/**
 * Returns $text HTML-escaped, with every match of the search keywords wrapped
 * in <span class="highlightN">. The text is escaped piece by piece around the
 * matches, so values from the database can't inject markup and a keyword can
 * never match inside the markup this adds.
 *
 * @param string       $text   plain text, e.g. a record's fields
 * @param string|array $keyval the keyword(s) to highlight
 *
 * @return string HTML
 */
function highlight($text, $keyval)
{
    global $ssearch;

    $text = (string) $text;
    $ignoreCase = !isset($ssearch['ignore_case']) || 'on' == $ssearch['ignore_case'];
    $ignoreSpecChar = isset($ssearch['ignore_specchar']) && 'on' == $ssearch['ignore_specchar'];

    // one capture group per keyword, remembering which keyword each group is
    $groups = array();
    $keyIndexes = array();
    $keys = (!is_array($keyval)) ? array($keyval) : $keyval;
    foreach ($keys as $key_idx => $key) {
        $key = (string) $key;
        if (mb_strlen($key) > 0) {
            // escape every regex metacharacter, including the '/' delimiter
            $pattern = preg_quote($key, '/');
            // named, because a recoded pattern has (unnamed) groups of its own
            $groups[] = '(?<k' . count($groups) . '>' . ($ignoreSpecChar ? recode2regexp_utf8($pattern) : $pattern) . ')';
            $keyIndexes[] = $key_idx;
        }
    }

    $escape = function ($s) {
        return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    };
    if (!count($groups)) {
        return $escape($text);
    }

    $regex = '/' . implode('|', $groups) . '/u' . ($ignoreCase ? 'i' : '');
    if (!preg_match_all($regex, $text, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
        // no matches, or the text isn't valid UTF-8
        return $escape($text);
    }

    $html = '';
    $pos = 0;
    foreach ($matches as $match) {
        list($found, $offset) = $match[0];
        if ('' === $found) {
            continue;
        }
        // the keyword group that took part in the match tells us which keyword it was
        $keyIdx = $keyIndexes[0];
        foreach ($keyIndexes as $i => $idx) {
            if (isset($match['k' . $i]) && -1 !== $match['k' . $i][1] && '' !== $match['k' . $i][0]) {
                $keyIdx = $idx;
                break;
            }
        }
        $html .= $escape(substr($text, $pos, $offset - $pos));
        $html .= '<span class="highlight' . $keyIdx . '" >' . $escape($found) . '</span>';
        $pos = $offset + strlen($found);
    }

    return $html . $escape(substr($text, $pos));
}

// from modules/smartsearch/smartsearch.class.php
/**
 * Turns a (preg_quote()d) keyword into a regular expression that also matches
 * accented forms of its letters, e.g. "cafe" also matches "café". Each letter
 * with accented forms becomes a group of alternatives in the letter's own case:
 * "e" becomes (e|é|è|ê|ë|ě|ę|ė|ē). Plain groups are used, rather than character
 * classes or (?:), so the pattern works with MySQL's REGEXP as well as PCRE.
 *
 * @param string $input the keyword, with regex metacharacters already escaped
 *
 * @return string
 */
function recode2regexp_utf8($input)
{
    static $variants = null;
    static $baseOf = null;

    if (is_null($variants)) {
        $variants = array(
            'a' => 'aáàâäãåąăā', 'c' => 'cçćčĉċ', 'd' => 'dďđ',
            'e' => 'eéèêëěęėē', 'i' => 'iíìîïīį', 'l' => 'lĺľłļ',
            'n' => 'nñńňņ', 'o' => 'oóòôöõøőō', 'r' => 'rŕřŗ',
            's' => 'sśšşș', 't' => 'tťţț', 'u' => 'uúùûüůűūų',
            'y' => 'yýÿ', 'z' => 'zźžż',
        );
        $baseOf = array();
        foreach ($variants as $base => $chars) {
            $variants[$base] = mb_str_split($chars);
            foreach ($variants[$base] as $char) {
                $baseOf[$char] = $base;
            }
        }
    }

    $result = '';
    foreach (mb_str_split((string) $input) as $char) {
        $lower = mb_strtolower($char);
        if (!isset($baseOf[$lower])) {
            $result .= $char;
            continue;
        }
        $alternatives = $variants[$baseOf[$lower]];
        if ($char !== $lower) {
            $alternatives = array_map('mb_strtoupper', $alternatives);
        }
        $result .= '(' . implode('|', array_unique($alternatives)) . ')';
    }

    return $result;
}

// from modules/public/selector.php
/**
 * An SQL condition limiting $idfld to the records the user is allowed; null
 * when there are none.
 *
 * @param string $prefix
 *
 * @return string|null
 */
function selPermWhere($obj, $idfld, $namefield, $prefix = '')
{
    /** @var w2p_Core_CAppUI $AppUI */
    global $AppUI;

    $allowed = $obj->getAllowedRecords($AppUI->user_id, $idfld . ', ' . $namefield, '', '', '', $prefix);
    if (count($allowed)) {
        return ' ' . $idfld . ' IN (' . implode(',', array_keys($allowed)) . ') ';
    } else {
        return null;
    }
}

//comes from modules/departments/departments.class.php
//writes out a single <option> element for display of departments
/**
 * A department's <option>, indented by level.
 *
 * @param int $level
 *
 * @return string
 */
function showchilddept(&$a, $level = 1)
{
    global $department;
    $s = '<option value="' . $a['dept_id'] . '"' . (isset($department) && $department == $a['dept_id'] ? 'selected="selected"' : '') . '>';

    for ($y = 0; $y < $level; $y++) {
        if ($y + 1 == $level) {
            $s .= '';
        } else {
            $s .= '&nbsp;&nbsp;';
        }
    }

    $s .= '&nbsp;&nbsp;' . htmlspecialchars((string) $a['dept_name'], ENT_QUOTES, 'UTF-8') . '</option>';

    return $s;
}

//comes from modules/departments/departments.class.php
//recursive function to display children departments.
/**
 * Walks a department's subdepartments, all the way down.
 *
 * @param int $level
 *
 * @return void
 */
function findchilddept(&$tarr, $parent, $level = 1)
{
    $level++;
    $n = count($tarr);
    for ($x = 0; $x < $n; $x++) {
        if ($tarr[$x]['dept_parent'] == $parent && $tarr[$x]['dept_parent'] != $tarr[$x]['dept_id']) {
            findchilddept($tarr, $tarr[$x]['dept_id'], $level);
        }
    }
}

//comes from modules/departments/departments.class.php
/**
 * Adds the ids of a department's subdepartments to the global $dept_ids, all
 * the way down.
 *
 * @return void
 */
function addDeptId($dataset, $parent)
{
    global $dept_ids;
    foreach ($dataset as $data) {
        if ($data['dept_parent'] == $parent) {
            $dept_ids[] = $data['dept_id'];
            addDeptId($dataset, $data['dept_id']);
        }
    }
}

// From: modules/files/filefolder.class.php
/**
 * The folders for a folder select list, Root first.
 *
 * @param int $exclude_id leave out this folder and everything below it (for
 *                        the "Subfolder of" list, so a folder can't be moved
 *                        into itself)
 *
 * @return array
 */
function getFolderSelectList($exclude_id = 0)
{
    /** @var w2p_Core_CAppUI $AppUI */
    global $AppUI;

    $q = new w2p_Database_Query();
    $q->addTable('file_folders');
    $q->addQuery('file_folder_id, file_folder_name, file_folder_parent');
    $q->addOrder('file_folder_name');
    $folderList = $q->loadHashList('file_folder_id');

    $excluded = array();
    if ($exclude_id) {
        $folder = new CFile_Folder();
        $excluded = $folder->getDescendantIds($exclude_id);
        $excluded[] = (int) $exclude_id;
    }

    $folders = array(0 => 'Root');
    foreach((array) $folderList as $folder => $data) {
        if (!in_array((int) $folder, $excluded)) {
            $folders[$folder] = $data['file_folder_name'];
        }
    }

    return $folders;
}

/**
 * The folders under $parent the user may see, with their file counts and
 * actions, all the way down.
 *
 * $parent is the parent of the children we want to see
 * $level is increased when we go deeper into the tree, used to display a nice indented tree
 *
 * From: modules/files/filefolder.class.php
 *
 * @return string
 */
function getFolders($parent)
{
    /** @var w2p_Core_CAppUI $AppUI */
    global $AppUI, $allowed_folders_ary, $tab, $m, $a, $company_id, $project_id, $task_id;
    // retrieve all children of $parent

    $file_folder = new CFile_Folder();
    $folders = $file_folder->getFoldersByParent($parent);

    $s = '';
    // display each child
    foreach ($folders as $row) {
        if (array_key_exists($row['file_folder_id'], $allowed_folders_ary) or array_key_exists($parent, $allowed_folders_ary)) {
            $file_count = $file_folder->countFiles($row['file_folder_id'], $task_id, $project_id, $company_id);

            $s .= '<div class="d-flex align-items-center gap-2 border-bottom py-1 w2p-folder">';
            $s .= '<ul class="me-auto">';
            $s .= '<li><a href="./index.php?m=files&amp;a=addedit_folder&amp;file_folder_parent=' . $row['file_folder_id'] . '&amp;file_folder_id=0">' . w2PshowImage('edit_add.png', '', '', 'new folder', 'add a new subfolder', 'files') . '</a></li>';
            $s .= '<li><a href="./index.php?m=files&amp;a=addedit&amp;folder=' . $row['file_folder_id'] . '&amp;project_id=' . $project_id . '&amp;file_id=0">' . w2PshowImage('folder_new.png', '', '', 'new file', 'add new file to this folder', 'files') . '</a></li>';
            $s .= '<li><a href="./index.php?m=files&amp;a=addedit_folder&amp;folder=' . $row['file_folder_id'] . '">' . w2PshowImage('filesaveas.png', '', '', 'edit icon', 'edit this folder', 'files') . '</a></li>';
            if ($m == 'files') {
                $s .= '<li class="info-text"><a href="./index.php?m=' . $m . '&amp;a=' . $a . '&amp;tab=' . $tab . '&folder=' . $row['file_folder_id'] . '" name="ff' . $row['file_folder_id'] . '">';
            }
            $s .= w2PshowImage('folder5_small.png', '22', '22', '', '', 'files');
            $s .= $row['file_folder_name'];
            if ($m == 'files') {
                $s .= '</a></li>';
            }
            if ($file_count > 0) {
                $s .= '<li class="info-text"><a href="javascript: void(0);" onClick="expand(\'files_' . $row['file_folder_id'] . '\')" class="has-files">(' . $file_count . ' ' . $AppUI->_($file_count == 1 ? 'file' : 'files') . ') +</a></li>';
            }
            $s .= '</ul>';
            $s .= '<form name="frm_remove_folder_' . $row['file_folder_id'] . '" action="?m=files" method="post" accept-charset="utf-8">
                    <input type="hidden" name="dosql" value="do_folder_aed" />
                    <input type="hidden" name="del" value="1" />
                    <input type="hidden" name="file_folder_id" value="' . $row['file_folder_id'] . '" />
                    </form>';
            $s .= '<a class="small-delete" href="javascript: void(0);" onclick="if (confirm(\'Are you sure you want to delete this folder?\')) {document.frm_remove_folder_' . $row['file_folder_id'] . '.submit()}">' . w2PshowImage('remove.png', '', '', 'delete icon', 'delete this folder', 'files') . '</a>';
            $s .= '</div>';
            if ($file_count > 0) {
                $s .= '<div class="files-list" id="files_' . $row['file_folder_id'] . '" style="display: none;">';
                $s .= '<table class="tbl list">' . displayFiles($AppUI, $row['file_folder_id'], $task_id, $project_id, $company_id) . '</table>';
                $s .= "</div>";
            }
        }
    }

    return $s;
}

/**
 * The number of files in the folder the user may see.
 *
 * From: modules/files/filefolder.class.php
 */
function countFiles($folder)
{
    global $company_id, $allowed_companies;
    global $deny1, $deny2, $project_id, $task_id;

    $q = new w2p_Database_Query();
    $q->addTable('files');
    $q->addQuery('count(files.file_id)');
    $q->addJoin('projects', 'p', 'p.project_id = file_project');
    $q->addJoin('users', 'u', 'u.user_id = file_owner');
    $q->addJoin('tasks', 't', 't.task_id = file_task');
    $q->addJoin('file_folders', 'ff', 'ff.file_folder_id = file_folder');
    $q->addWhere('file_folder = ' . (int) $folder);
    if (count($deny1) > 0) {
        $q->addWhere('file_project NOT IN (' . implode(',', array_map('intval', $deny1)) . ')');
    }
    if (count($deny2) > 0) {
        $q->addWhere('file_task NOT IN (' . implode(',', array_map('intval', $deny2)) . ')');
    }
    if ($project_id) {
        $q->addWhere('file_project = ' . (int) $project_id);
    }
    if ($task_id) {
        $q->addWhere('file_task = ' . (int) $task_id);
    }
    if ($company_id) {
        $q->innerJoin('companies', 'co', 'co.company_id = p.project_company');
        $q->addWhere('company_id = ' . (int) $company_id);
        $q->addWhere('company_id IN (' . implode(',', array_map('intval', explode(',', (string) $allowed_companies))) . ')');
    }

    $files_in_folder = $q->loadResult();
    $q->clear();

    return $files_in_folder;
}

/**
 * From: modules/files/filefolder.class.php
 * 
 * @deprecated
 *
 * @return string
 */
function displayFiles($AppUI, $folder_id = 0, $task_id = 0, $project_id = 0, $company_id = 0, $category_id = -1)
{
    global $m, $tab, $xpg_min, $xpg_pagesize, $showProject, $file_types,
            $company_id, $current_uri, $canEdit;

    $module = new w2p_System_Module();
    $fields = $module->loadSettings('files', 'index_list');

    if (count($fields) > 0) {
        $fieldList = array_keys($fields);
        $fieldNames = array_values($fields);
    } else {
        // TODO: This is only in place to provide an pre-upgrade-safe
        //   state for versions earlier than v3.0
        //   At some point at/after v4.0, this should be deprecated
        $fieldList = array('file_name', 'file_description',
            'file_category', 'file_task', 'file_owner', 'file_datetime');
        $fieldNames = array('File Name', 'Description', 
            'Category', 'Task Name', 'Owner', 'Date',);

        $module->storeSettings('files', 'index_list', $fieldList, $fieldNames);
    }

    // SETUP FOR FILE LIST
    $q = new w2p_Database_Query();
    $q->addQuery($fieldList);
    $q->addQuery('file_id, file_project, file_type');
    $q->addQuery('project_name, project_color_identifier');
    $q->addTable('files', 'f');
    $q->addJoin('projects', 'p', 'p.project_id = file_project');

    // Remove disallowed projects
    $project = new CProject();
    $deny1 = $project->getDeniedRecords($AppUI->user_id);
    if (count($deny1) > 0) {
        $q->addWhere('file_project NOT IN (' . implode(',', array_map('intval', $deny1)) . ')');
    }
    // Remove disallowed tasks
    $task = new CTask();
    $deny2 = $task->getDeniedRecords($AppUI->user_id);
    if (count($deny2) > 0) {
        $q->addWhere('file_task NOT IN (' . implode(',', array_map('intval', $deny2)) . ')');
    }

    if ($folder_id > -1) {
        $q->addWhere('file_folder = ' . (int) $folder_id);
    }
    if ($project_id) {
        $q->addWhere('file_project = ' . (int) $project_id);
    }
    if ($task_id) {
        $q->addWhere('file_task = ' . (int) $task_id);
    }
    if ($company_id) {
        $q->addWhere('project_company = ' . (int) $company_id);
    }
    if ($category_id > -1) {
        $q->addWhere('file_category = ' . (int) $category_id);
    }

    $files = $q->loadList();
    $file_versions = [];//$qv->loadHashList('file_id');

    $s  = '<thead><tr>';
    $s .= '<th><span class="visually-hidden">' . $AppUI->_('Edit') . '</span></th>';
    // $s .= '<th>' . $AppUI->_('co') . '</th>';
    foreach ($fieldNames as $index => $name) {
        $s .= '<th>' . $AppUI->_($fieldNames[$index]) . '</th>';
    }
    $s .= '</tr></thead><tbody>';

    $fp = -1;
    $htmlHelper = new w2p_Output_HTMLHelper($AppUI);
    $htmlHelper->df .= ' ' . $AppUI->getPref('TIMEFORMAT');

    $file_types = w2PgetSysVal('FileType');
    $customLookups = array('file_category' => $file_types);

    foreach ($files as $row) {

        if ($fp != $row['file_project']) {
            if (!$row['file_project']) {
                $row['project_name'] = $AppUI->_('Not attached to a project');
                $row['project_color_identifier'] = 'f4efe3';
            }
            if ($showProject) {
                $style = 'background-color:#' . $row['project_color_identifier'] . ';color:' . bestColor($row['project_color_identifier']);
                $s .= '<tr>';
                $s .= '<td colspan="20" style="text-align: left; border: outset 2px #eeeeee;' . $style . '">';
                if ($row['file_project'] > 0) {
                    $href = './index.php?m=projects&a=view&project_id=' . $row['file_project'];
                } else {
                    $href = './index.php?m=projects';
                }
                $s .= '<a href="' . $href . '">';
                $s .= '<span style="' . $style . '">' . htmlspecialchars((string) $row['project_name'], ENT_QUOTES, 'UTF-8') . '</span></a>';
                $s .= '</td></tr>';
            }
        }
        $fp = $row['file_project'];

        $htmlHelper->stageRowData($row);

        $s .= '<tr>';
        $s .= '<td class="data">';
        if ($canEdit) {
            $s .= '<a href="./index.php?m=files&a=addedit&file_id=' . $row['file_id'] . '">' . w2PshowImage('kedit.png', '16', '16', 'edit file', 'edit file', 'files') . '</a>';
        }
        $s .= '</td>';

        foreach ($fieldList as $index => $column) {
            $s .= $htmlHelper->createCell($fieldList[$index], $row[$fieldList[$index]], $customLookups);
        }

        $s .= '</tr>';
    }
    if (0 == count($files)) {
        $s .= '<tr><td colspan="' . (count($fieldNames) + 3 ) . '">' . $AppUI->_('No data available') . '</td></tr>';
    }

    return $s . '</tbody>';
}

/**
 * The latest version of a file in a project, or null.
 *
 * From: modules/files/files.class.php
 */
function last_file($file_versions, $file_name, $file_project)
{
    $latest = null;

    if (isset($file_versions))
        foreach ($file_versions as $file_version)
            if ($file_version['file_name'] == $file_name && $file_version['file_project'] == $file_project)
                if ($latest == null || $latest['file_version'] < $file_version['file_version'])
                    $latest = $file_version;

    return $latest;
}

/**
 * The icon for a file's MIME type: the style's own, else a general one for its
 * kind.
 *
 * From: modules/files/files.class.php
 */
function getIcon($file_type)
{
    $icon = 'icons/gnome-mime-' . str_replace('/', '-', $file_type) . '.png';
    // w2PfindImage() resolves the returned path against the same style folders
    foreach (array_unique(array(W2P_UISTYLE, 'web2project')) as $style) {
        if (is_file(W2P_BASE_DIR . '/style/' . $style . '/images/modules/files/' . $icon)) {
            return $icon;
        }
    }

    return __extract_from_files_index_table($file_type);
}

/**
 * A general icon for a MIME type's kind (audio, image, text, video and so
 * on).
 *
 * @param mixed $file_type
 *
 * @return string
 */
function __extract_from_files_index_table($file_type)
{
    $mime = explode('/', $file_type);
    switch ($mime[0]) {
        case 'audio':
            $result = 'icons/wav.png';
            break;
        case 'image':
            $result = 'icons/image.png';
            break;
        case 'text':
            $result = 'icons/text.png';
            break;
        case 'video':
            $result = 'icons/video.png';
            break;
        case 'application':
            switch ($mime[1]) {
                case 'vnd.ms-excel':
                    $result = 'icons/spreadsheet.png';
                    break;
                case 'vnd.ms-powerpoint':
                    $result = 'icons/quicktime.png';
                    break;
                case 'octet-stream':
                    $result = 'icons/source_c.png';
                    break;
                default:
                    $result = 'icons/documents.png';
            }
            break;
    }

    return $result;
}

/**
 * The id of the Helpdesk file folder; 0 when there is none.
 *
 * From: modules/files/files.class.php
 *
 * @return int
 */
function getHelpdeskFolder()
{
    $q = new w2p_Database_Query();
    $q->addTable('file_folders', 'ff');
    $q->addQuery('file_folder_id');
    $q->addWhere('ff.file_folder_name = \'Helpdesk\'');
    $ffid = $q->loadResult();

    return (int) $ffid;
}

/**
 * The file form's project, task, category and folder fields.
 *
 * From: modules/files/files.class.php
 *
 * @return string
 */
function file_show_attr($AppUI, $form)
{
    global $object, $canAdmin, $file_project, $file_task, $task_name, $preserve, $ci, $folders, $file_folder;

    $str_out = '';
    $select_disabled = ' ';
    $onclick_task = ' aria-label="' . $AppUI->_('select task') . '... ' . w2p_new_window_text() . '" onclick="popTask()" ';
    if ($ci && $preserve) {
        $select_disabled = ' disabled="disabled" ';
        $onclick_task = ' ';
        // need because when a html is disabled, it's value it's not sent in submit
        $str_out .= '<input type="hidden" name="file_project" value="' . $file_project . '" />';
        $str_out .= '<input type="hidden" name="file_category" value="' . $object->file_category . '" />';
    }

    // Category
    $str_out .= '<p>' . $form->addLabel('Category', 'file_category');
    $fileTypes = w2PgetSysVal('FileType');
    $str_out .= arraySelect($fileTypes, 'file_category', 'class="text"' . $select_disabled, $object->file_category, true) . '</p>';

    // ---------------------------------------------------------------------------------

    $str_out .= '<p>' . $form->addLabel('Project', 'file_project');
    $str_out .= projectSelectWithOptGroup($AppUI->user_id, 'file_project', 'id="file_project" size="1" class="text"' . $select_disabled, $file_project) . '</p>';

    // Folder
    if (is_array($folders)) {
        $str_out .= '<p>' . $form->addLabel('Folder', 'file_folder');
        $str_out .= arraySelect($folders, 'file_folder', 'size="1" class="text"', (int) $file_folder) . '</p>';
    }

    // ---------------------------------------------------------------------------------

    // Task
    $str_out .= '<p>' . $form->addLabel('Task', 'task_name');
    $str_out .= '<input type="hidden" name="file_task" value="' . $file_task . '" /><input type="text" class="text" name="task_name" id="task_name" value="' . htmlspecialchars((string) $task_name, ENT_QUOTES, 'UTF-8') . '" size="40" disabled /><input type="button" class="button btn btn-primary btn-mini" value="' . $AppUI->_('select task') . '..."' . $onclick_task . '/></p>';

    return ($str_out);
}

/**
 * Retrieve tasks with first task_end_dates within given project
 *
 * @param int $project_id Project_id
 * @param int $limit SQL-limit to limit the number of returned tasks
 *
 * @return array List of criticalTasks
 *
 * @deprecated No core code calls this since the task gantt stopped using it.
 *             Kept for add-on modules. Query the tasks table directly instead.
 */
function getCriticalTasksInverted($project_id = null, $limit = 1)
{
    trigger_error('getCriticalTasksInverted() has been deprecated in v5.0 and will be removed in a later version. Query the tasks table directly instead.', E_USER_NOTICE);

    if (!$project_id) {
        $result = array();
        $result[0]['task_end_date'] = '0000-00-00 00:00:00';

        return $result;
    } else {
        $q = new w2p_Database_Query();
        $q->addTable('tasks');
        $q->addWhere('task_project = ' . (int) $project_id);
        $q->addWhere('task_end_date IS NOT NULL');
        $q->addOrder('task_start_date ASC');
        $q->setLimit($limit);

        return $q->loadList();
    }
}

//TODO: modules/projectdesigner/projectdesigner.class.php
/**
 * When a task was last worked on: its latest history entry, or its latest task
 * log.
 */
function get_actual_end_date_pd($task_id, $task)
{
    /** @var w2p_Core_CAppUI $AppUI */
    global $AppUI;

    $q = new w2p_Database_Query();
    $mods = $AppUI->getActiveModules();

    if (!empty($mods['history']) && canView('history')) {
        $q->addQuery('MAX(history_datetime) as actual_end_date');
        $q->addTable('history');
        $q->addWhere('history_table=\'tasks\' AND history_item=' . (int) $task_id);
    } else {
        $q->addQuery('MAX(task_log_date) AS actual_end_date');
        $q->addTable('task_log');
        $q->addWhere('task_log_task = ' . (int) $task_id);
    }

    $task_log_end_date = $q->loadResult();

    $edate = $task_log_end_date;

    $edate = ($edate > $task->task_end_date || $task->task_percent_complete == 100) ? $edate : $task->task_end_date;

    return $edate;
}

// From: modules/projects/project.class.php
/**
 * The next lines of code have resided in projects/index.php before
 * and have been moved into this 'encapsulated' function
 * for reusability of that central code (2006-02-25).
 *
 * E.g. this code is used as well in a tab for the admin/view site
 *
 * @param mixed $user_id userId as filter for tasks/projects that are shown, if nothing is specified,
 *                       current viewing user $AppUI->user_id is used.
 *
 * @author gregorerhardt
 */
function projects_list_data($user_id = false)
{
    /** @var w2p_Core_CAppUI $AppUI */
    global $AppUI, $addPwOiD, $buffer, $company, $company_id, $company_prefix,
        $deny, $department, $dept_ids, $orderby, $orderdir,
        $tasks_problems, $owner, $project_type;

    $addProjectsWithAssignedTasks = $AppUI->getState('addProjWithTasks') ? $AppUI->getState('addProjWithTasks') : 0;

    // get any records denied from viewing
    $obj = new CProject();
    $deny = $obj->getDeniedRecords($AppUI->user_id);

    // Let's delete temproary tables
    $q = new w2p_Database_Query;
    $q->setDelete('tasks_problems');
    $q->exec();
    $q->clear();

    $q->setDelete('tasks_users');
    $q->exec();
    $q->clear();

    // support task problem logs
    $q->addInsertSelect('tasks_problems');
    $q->addTable('tasks');
    $q->addQuery('task_project, task_log_problem');
    $q->addJoin('task_log', 'tl', 'tl.task_log_task = task_id', 'inner');
    $q->addWhere('task_log_problem = 1');
    $q->addGroup('task_project');
    $tasks_problems = $q->exec();
    $q->clear();

    if ($addProjectsWithAssignedTasks) {
        // support users tasks
        $q->addInsertSelect('tasks_users');
        $q->addTable('tasks');
        $q->addQuery('task_project');
        $q->addQuery('ut.user_id');
        $q->addJoin('user_tasks', 'ut', 'ut.task_id = tasks.task_id');
        if ($user_id) {
            $q->addWhere('ut.user_id = ' . (int) $user_id);
        }
        $q->addOrder('task_end_date DESC');
        $q->addGroup('task_project');
        $q->exec();
        $q->clear();
    }

    // add Projects where the Project Owner is in the given department
    if ($addPwOiD && isset($department)) {
        $q->addTable('users');
        $q->addQuery('user_id');
        $q->addJoin('contacts', 'c', 'c.contact_id = user_contact', 'inner');
        $q->addWhere('c.contact_department = ' . (int) $department);
        $owner_ids = $q->loadColumn();
        $q->clear();
    }

    if (isset($department)) {
        //If a department is specified, we want to display projects from the department, and all departments under that, so we need to build that list of departments
        $dept_ids = array();
        $q->addTable('departments');
        $q->addQuery('dept_id, dept_parent');
        $q->addOrder('dept_parent,dept_name');
        $rows = $q->loadList();
        addDeptId($rows, $department);
        $dept_ids[] = isset($department->dept_id) ? $department->dept_id : 0;
        $dept_ids[] = ($department > 0) ? $department : 0;
    }
    $q->clear();

    // retrieve list of records
    // modified for speed
    // by Pablo Roca (pabloroca@mvps.org)
    // 16 August 2003
    // get the list of permitted companies
    $obj = new CCompany();
    $companies = $obj->getAllowedRecords($AppUI->user_id, 'companies.company_id,companies.company_name', 'companies.company_name');
    if (count($companies) == 0) {
        $companies = array();
    }

    $q->addTable('projects', 'pr');
    $q->addQuery('pr.*, project_scheduled_hours as project_duration,
        project_actual_end_date as project_end_actual,
        company_id, company_name, project_last_task as critical_task,
        tp.task_log_problem, user_username, task_log_problem, u.user_id');

    $fields = w2p_System_Module::getSettings('projects', 'index_list');
    unset($fields['department_list']);  // added as an alias below
    foreach ($fields as $field => $notUsed) {
        $q->addQuery($field);
    }
    $q->addQuery('ct.contact_display_name AS owner_name');
    $q->addJoin('companies', 'c', 'c.company_id = pr.project_company');
    $q->addJoin('users', 'u', 'pr.project_owner = u.user_id');
    $q->addJoin('contacts', 'ct', 'ct.contact_id = u.user_contact');
    $q->addJoin('tasks_problems', 'tp', 'pr.project_id = tp.task_project');
    if ($addProjectsWithAssignedTasks) {
        $q->addJoin('tasks_users', 'tu', 'pr.project_id = tu.task_project');
    }
    if (!isset($department) && $company_id > 0 && !$addPwOiD) {
        $q->addWhere('pr.project_company = ' . (int) $company_id);
    }
    if ($project_type > -1) {
        $q->addWhere('pr.project_type = ' . (int) $project_type);
    }
    if (isset($department) && !$addPwOiD) {
        $q->addWhere('project_departments.department_id in ( ' . implode(',', array_map('intval', $dept_ids)) . ' )');
    }
    if ($user_id && $addProjectsWithAssignedTasks) {
        $q->addWhere('(tu.user_id = ' . (int) $user_id . ' OR pr.project_owner = ' . (int) $user_id . ' )');
    } elseif ($user_id) {
        $q->addWhere('pr.project_owner = ' . (int) $user_id);
    }
    if ($owner > 0) {
        $q->addWhere('pr.project_owner = ' . (int) $owner);
    }
    // Show Projects where the Project Owner is in the given department
    if ($addPwOiD && !empty($owner_ids)) {
        $q->addWhere('pr.project_owner IN (' . implode(',', array_map('intval', $owner_ids)) . ')');
    }
    $orderby = ('project_company' == $orderby) ? 'company_name' : $orderby;
    $q->addGroup('pr.project_id');
    $q->addOrder(w2PsafeOrderBy($orderby, 'project_end_date') . ' ' . ('desc' === strtolower((string) $orderdir) ? 'DESC' : 'ASC'));
    $prj = new CProject();
    $q = $prj->setAllowedSQL($AppUI->user_id, $q, null, 'pr');
    $dpt = new CDepartment();
    $projects = $q->loadList();

    // get the list of permitted companies
    $companies = arrayMerge(array('0' => $AppUI->_('All')), $companies);
    $company_array = $companies;

    //get list of all departments, filtered by the list of permitted companies.
    $q->clear();
    $q->addTable('companies');
    $q->addQuery('company_id, company_name, dep.*');
    $q->addJoin('departments', 'dep', 'companies.company_id = dep.dept_company');
    $q->addOrder('company_name,dept_parent,dept_name');
    $q = $obj->setAllowedSQL($AppUI->user_id, $q);
    $q = $dpt->setAllowedSQL($AppUI->user_id, $q);
    $rows = $q->loadList();

    //display the select list
    $buffer = '<select name="department" id="department" data-w2p-autosubmit class="text" style="width: 200px;">';
    $company = '';

    foreach ($company_array as $key => $c_name) {
        $buffer .= '<option value="' . $company_prefix . $key . '" style="font-weight:bold;"' . ($company_id == $key ? 'selected="selected"' : '') . '>' . htmlspecialchars((string) $c_name, ENT_QUOTES, 'UTF-8') . '</option>' . "\n";
        foreach ($rows as $row) {
            if ($row['dept_parent'] == 0) {
                if ($key == $row['company_id']) {
                    if ($row['dept_parent'] != null) {
                        findchilddept($rows, $row['dept_id']);
                    }
                }
            }
        }
    }
    $buffer .= '</select>';

    return $projects;
}

/**
 * getProjectIndex() gets the key nr of a project record within an array of projects finding its primary key within the records so that you can call that array record to get the projects data
 *
 * @param mixed $arraylist array list of project elements to search
 * @param mixed $project_id project id to search for
 *
 * @return int|false returns the array key of the project record in the array list or false if not found
 */
// From: modules/projects/project.class.php
function getProjectIndex($arraylist, $project_id)
{
    $result = false;
    foreach ($arraylist as $key => $data) {
        if ($data['project_id'] == $project_id) {
            return $key;
        }
    }

    return $result;
}

/**
 * getDepartmentSelectionList() returns a tree of departments in <option> tags (originally used on the addedit interface to display the departments of a project)
 *
 * @param mixed $company_id the id of the company we are searching departments
 * @param mixed $checked_array an array with the ids of the departments that should be selected on the list
 * @param int $dept_parent used when to determine the starting level on the tree, or by recursion
 * @param int $spaces used by recursion to add spaces to form the visual tree on the <select> element
 *
 * @return string returns the html <option> elements
 */
// From: modules/projects/project.class.php
function getDepartmentSelectionList($company_id, $checked_array = array(), $dept_parent = 0, $spaces = 0)
{
    /** @var w2p_Core_CAppUI $AppUI */
    global $departments_count, $AppUI;
    $parsed = '';

    if ($AppUI->isActiveModule('departments') && canView('departments')) {
        $department = new CDepartment();
        $depts_list = $department->departments($company_id, $dept_parent);

        foreach ($depts_list as $dept_id => $dept_info) {
            $selected = in_array($dept_id, $checked_array) ? ' selected="selected"' : '';

            $parsed .= '<option value="' . $dept_id . '"' . $selected . '>' . str_repeat('&nbsp;', $spaces) . htmlspecialchars((string) $dept_info['dept_name'], ENT_QUOTES, 'UTF-8') . '</option>';
            $parsed .= getDepartmentSelectionList($company_id, $checked_array, $dept_id, $spaces + 5);
        }
    }

    return $parsed;
}

/**
 * Adds the task's hours to each assignee's weeks, for the allocation report.
 *
 * From: modules/reports/reports/allocateduserhours.php
 *
 * @return void
 */
function userUsageWeeks()
{
    global $task_start_date, $task_end_date, $hours_added, $actual_date, $users, $user_data, $user_usage, $use_assigned_percentage, $user_tasks_counted_in, $task, $start_date, $end_date;

    $task_duration_per_week = $task->getTaskDurationPerWeek($use_assigned_percentage);
    $ted = new w2p_Utilities_Date(Date_Calc::endOfWeek($task_end_date->day, $task_end_date->month, $task_end_date->year));
    $tsd = new w2p_Utilities_Date(Date_Calc::beginOfWeek($task_start_date->day, $task_start_date->month, $task_start_date->year));

    // Work on copies: workingDaysInSpan() moves the date it's called on, and
    // stepping $start_date itself left the next task (and showWeeks())
    // starting from where this one stopped.
    $span_end = new w2p_Utilities_Date($end_date);
    $week_difference = $span_end->workingDaysInSpan(new w2p_Utilities_Date($start_date)) / count(w2p_Utilities_Date::workingDaysOfWeek());

    $actual_date = new w2p_Utilities_Date($start_date);

    for ($i = 0; $i <= $week_difference; $i++) {
        if (!$actual_date->before($tsd) && !$actual_date->after($ted)) {
            $awoy = $actual_date->format('%Y%U');
            foreach ($users as $user_id => $user_data) {
                if (!isset($user_usage[$user_id][$awoy])) {
                    $user_usage[$user_id][$awoy] = 0;
                }
                $percentage_assigned = $use_assigned_percentage ? ($user_data['perc_assignment'] / 100) : 1;
                $hours_added = $task_duration_per_week * $percentage_assigned;
                $user_usage[$user_id][$awoy] += $hours_added;
                if ($user_usage[$user_id][$awoy] < 0.005) {
                    //We want to show at least 0.01 even when the assigned time is very small so we know
                    //that at that time the user has a running task
                    $user_usage[$user_id][$awoy] += 0.006;
                    $hours_added += 0.006;
                }

                // Let's register the tasks counted in for calculation
                if (!array_key_exists($user_id, $user_tasks_counted_in)) {
                    $user_tasks_counted_in[$user_id] = array();
                }

                if (!array_key_exists($task->task_project, $user_tasks_counted_in[$user_id])) {
                    $user_tasks_counted_in[$user_id][$task->task_project] = array();
                }

                if (!array_key_exists($task->task_id, $user_tasks_counted_in[$user_id][$task->task_project])) {
                    $user_tasks_counted_in[$user_id][$task->task_project][$task->task_id] = 0;
                }
                // We add it up
                $user_tasks_counted_in[$user_id][$task->task_project][$task->task_id] += $hours_added;
            }
        }
        $actual_date->addDays(7); // + one week (168 hours drifts across DST)
    }
}

/**
 * Builds the allocation report's table by week.
 *
 * From: modules/reports/reports/allocateduserhours.php
 *
 * @return void
 */
function showWeeks()
{
    /** @var w2p_Core_CAppUI $AppUI */
    global $allocated_hours_sum, $end_date, $start_date, $AppUI, $user_list, $user_names, $user_usage, $table_header, $table_rows, $working_days_count, $total_hours_capacity, $total_hours_capacity_all;

    if (!is_array($user_list)) {
        $user_list = [];
    }

    $working_days_count = 0;
    $allocated_hours_sum = 0;

    $ed = new w2p_Utilities_Date(Date_Calc::endOfWeek($end_date->day, $end_date->month, $end_date->year));
    $sd = new w2p_Utilities_Date(Date_Calc::beginOfWeek($start_date->day, $start_date->month, $start_date->year));

    $week_difference = ceil($ed->workingDaysInSpan($sd) / count(w2p_Utilities_Date::workingDaysOfWeek()));

    $actual_date = $sd;

    $table_header = '<tr><th>' . $AppUI->_('User') . '</th>';
    for ($i = 0; $i < $week_difference; $i++) {
        $actual_date->addDays(7); // + one week (168 hours drifts across DST)
        $working_days_count = $working_days_count + count(w2p_Utilities_Date::workingDaysOfWeek());
    }
    $table_header .= '<th nowrap="nowrap" colspan="2">' . $AppUI->_('Allocated') . '</th></tr>';

    $table_rows = '';

    foreach ($user_list as $user_id => $user_data) {
        $user_names[$user_id] = htmlspecialchars((string) ($user_data['contact_first_name'] . ' ' . $user_data['contact_last_name']), ENT_QUOTES, 'UTF-8');
        if (isset($user_usage[$user_id])) {
            $table_rows .= '<tr><td nowrap="nowrap">(' . htmlspecialchars((string) $user_data['user_username'], ENT_QUOTES, 'UTF-8') . ') ' . htmlspecialchars((string) ($user_data['contact_first_name'] . ' ' . $user_data['contact_last_name']), ENT_QUOTES, 'UTF-8') . '</td>';
            $array_sum = array_sum($user_usage[$user_id]);

            $average_user_usage = number_format(($array_sum / ($week_difference * count(w2p_Utilities_Date::workingDaysOfWeek()) * w2PgetConfig('daily_working_hours'))) * 100, 2);
            $allocated_hours_sum += $array_sum;

            $bar_color = 'blue';
            if ($average_user_usage > 100) {
                $bar_color = 'red';
                $average_user_usage = 100;
            }
            $table_rows .= '<td ><div align="left">' . round($array_sum, 2) . ' ' . $AppUI->_('hours') . '</td> <td align="right"> ' . $average_user_usage;
            $table_rows .= '%</div>';
            $table_rows .= '<div align="left" style="height:2px;width:' . $average_user_usage . '%; background-color:' . $bar_color . '">&nbsp;</div></td>';
            $table_rows .= '</tr>';
        }
    }
    // the same capacity per user as the percentages above, times the users
    $total_hours_capacity = $working_days_count * w2PgetConfig('daily_working_hours') * count($user_usage);
    $total_hours_capacity_all = $working_days_count * w2PgetConfig('daily_working_hours') * count($user_list);
}

/**
 * Adds the task's hours to each assignee's working days, for the allocation
 * report.
 *
 * From: modules/reports/reports/allocateduserhours.php
 *
 * @return void
 */
function userUsageDays()
{
    global $day_difference, $hours_added, $actual_date, $users, $user_data, $user_usage, $use_assigned_percentage, $user_tasks_counted_in, $task, $start_date, $end_date;

    $task_duration_per_day = $task->getTaskDurationPerDay($use_assigned_percentage);

    for ($i = 0; $i <= $day_difference; $i++) {
        if (!$actual_date->before($start_date) && !$actual_date->after($end_date) && $actual_date->isWorkingDay()) {

            foreach ($users as $user_id => $user_data) {
                if (!isset($user_usage[$user_id][$actual_date->format('%Y%m%d')])) {
                    $user_usage[$user_id][$actual_date->format('%Y%m%d')] = 0;
                }
                $percentage_assigned = $use_assigned_percentage ? ($user_data['perc_assignment'] / 100) : 1;
                $hours_added = $task_duration_per_day * $percentage_assigned;
                $user_usage[$user_id][$actual_date->format('%Y%m%d')] += $hours_added;
                if ($user_usage[$user_id][$actual_date->format('%Y%m%d')] < 0.005) {
                    //We want to show at least 0.01 even when the assigned time is very small so we know
                    //that at that time the user has a running task
                    $user_usage[$user_id][$actual_date->format('%Y%m%d')] += 0.006;
                    $hours_added += 0.006;
                }

                // Let's register the tasks counted in for calculation
                if (!array_key_exists($user_id, $user_tasks_counted_in)) {
                    $user_tasks_counted_in[$user_id] = array();
                }

                if (!array_key_exists($task->task_project, $user_tasks_counted_in[$user_id])) {
                    $user_tasks_counted_in[$user_id][$task->task_project] = array();
                }

                if (!array_key_exists($task->task_id, $user_tasks_counted_in[$user_id][$task->task_project])) {
                    $user_tasks_counted_in[$user_id][$task->task_project][$task->task_id] = 0;
                }
                // We add it up
                $user_tasks_counted_in[$user_id][$task->task_project][$task->task_id] += $hours_added;
            }
        }
        $actual_date->addDays(1);
    }
}

/**
 * Builds the allocation report's table by day.
 *
 * From: modules/reports/reports/allocateduserhours.php
 *
 * @return void
 */
function showDays()
{
    /** @var w2p_Core_CAppUI $AppUI */
    global $allocated_hours_sum, $end_date, $start_date, $AppUI, $user_list, $user_names, $user_usage, $hideNonWd, $table_header, $table_rows, $working_days_count, $total_hours_capacity, $total_hours_capacity_all;

    if (!is_array($user_list)) {
        $user_list = [];
    }

    $days_difference = $end_date->dateDiff($start_date);

    $actual_date = $start_date;
    $working_days_count = 0;
    $allocated_hours_sum = 0;

    $table_header = '<tr><th>' . $AppUI->_('User') . '</th>';
    for ($i = 0; $i <= $days_difference; $i++) {
        if ($actual_date->isWorkingDay()) {
            $working_days_count++;
        }
        $actual_date->addDays(1);
    }
    $table_header .= '<th nowrap="nowrap" colspan="2">' . $AppUI->_('Allocated') . '</th></tr>';

    $table_rows = '';

    foreach ($user_list as $user_id => $user_data) {
        $user_names[$user_id] = htmlspecialchars((string) ($user_data['contact_first_name'] . ' ' . $user_data['contact_last_name']), ENT_QUOTES, 'UTF-8');
        if (isset($user_usage[$user_id])) {
            $table_rows .= '<tr><td nowrap="nowrap">(' . htmlspecialchars((string) $user_data['user_username'], ENT_QUOTES, 'UTF-8') . ') ' . htmlspecialchars((string) ($user_data['contact_first_name'] . ' ' . $user_data['contact_last_name']), ENT_QUOTES, 'UTF-8') . '</td>';
            $array_sum = array_sum($user_usage[$user_id]);
            $average_user_usage = number_format(($array_sum / ($working_days_count * w2PgetConfig('daily_working_hours'))) * 100, 2);
            $allocated_hours_sum += $array_sum;

            $bar_color = 'blue';
            if ($average_user_usage > 100) {
                $bar_color = 'red';
                $average_user_usage = 100;
            }
            $table_rows .= '<td ><div align="left">' . round($array_sum, 2) . ' ' . $AppUI->_('hours') . '</td> <td align="right"> ' . $average_user_usage;
            $table_rows .= '%</div>';
            $table_rows .= '<div align="left" style="height:2px;width:' . $average_user_usage . '%; background-color:' . $bar_color . '">&nbsp;</div></td>';
            $table_rows .= '</tr>';

        }
    }
    $total_hours_capacity = $working_days_count * w2PgetConfig('daily_working_hours') * count($user_usage);
    $total_hours_capacity_all = $working_days_count * w2PgetConfig('daily_working_hours') * count($user_list);
}

/**
 * A system value's row on the System Lookup Values page, or the form to edit
 * it.
 *
 * From: modules/system/syskeys/index.php
 *
 * @param string $id
 * @param int    $key
 * @param string $title
 *
 * @return string
 */
function showRow($id = '', $key = 0, $title = '', $value = '')
{
  /** @var w2p_Core_CAppUI $AppUI */
  global $canEdit, $sysval_id, $AppUI, $keys;
  global $fixedSysVals;
  $s = '';
  if (($sysval_id == $title) && $canEdit) {
    // edit form
    $s .= '<tr><td><input type="hidden" name="sysval_id" value="' . $title . '" />&nbsp;</td>';
    $s .= '<td valign="top"><a name="'.$title.'"> </a>' . arraySelect($keys, 'sysval_key_id', 'size="1" class="text" aria-label="' . $AppUI->_('Key Type') . '"', $key) . '</td>';
    $s .= '<td valign="top"><input type="text" name="sysval_title" value="' . w2PformSafe($title) . '" class="text" aria-label="' . $AppUI->_('Title') . '" /></td>';
    $s .= '<td valign="top"><textarea name="sysval_value" class="small" rows="5" cols="40" aria-label="' . $AppUI->_('Values') . '">' . htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') . '</textarea></td>';
    $s .= '<td><input type="submit" value="' . $AppUI->_($id ? 'save' : 'add') . '" class="button btn btn-primary btn-mini" /></td><td>&nbsp;</td>';
  } else {
    $s = '<tr><td width="12" valign="top">';
    if ($canEdit) {
      $s .= '<a href="?m=system&u=syskeys&sysval_id=' . $title . '#'.$title.'" title="' . $AppUI->_('edit') . '" aria-label="' . $AppUI->_('Edit') . ' ' . w2PformSafe($title) . '">' . w2PshowImage('icons/stock_edit-16.png', 16, 16, '') . '</a></td>';
    }
    $s .= '<td valign="top">' . htmlspecialchars((string) ($keys[$key] ?? ''), ENT_QUOTES, 'UTF-8') . '</td>';
    $s .= '<td valign="top">' . w2PformSafe($title) . '</td>';
    $s .= '<td valign="top" colspan="2">' . htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') . '</td>';
    $s .= '<td valign="top" width="16">';
    if ($canEdit && !in_array($title, $fixedSysVals)) {
      $s .= '<a href="javascript:delIt(\'' . $title . '\')" title="' . $AppUI->_('delete') . '" aria-label="' . $AppUI->_('Delete') . ' ' . w2PformSafe($title) . '">' . w2PshowImage('icons/stock_delete-16.png', 16, 16, '') . '</a>';
    }
    $s .= '</td>';
  }
  $s .= '</tr>';

  return $s;
}

/**
 * A system key's row on the System Keys page, or the form to edit it.
 *
 * From: modules/system/syskeys/keys.php
 *
 * @param int  $id
 * @param bool $canEdit
 *
 * @return string
 */
function showRow_keys($id = 0, $name = '', $label = '', $canEdit = false)
{
    /** @var w2p_Core_CAppUI $AppUI */
    global $canEdit, $syskey_id, $CR, $AppUI;
    $s = '';
    if ($syskey_id == $id && $canEdit) {
        $s .= '<form name="sysKeyFrm" method="post" action="?m=system&u=syskeys&a=do_syskey_aed" accept-charset="utf-8">';
        $s .= '<input type="hidden" name="del" value="0" />';
        $s .= '<input type="hidden" name="syskey_id" value="' . $id . '" />';
        $s .= '<tr>';
        $s .= '<td>&nbsp;</td>';
        $s .= '<td><input type="text" name="syskey_name" value="' . htmlspecialchars((string) $name, ENT_QUOTES, 'UTF-8') . '" class="text" aria-label="' . $AppUI->_('Name') . '" /></td>';
        $s .= '<td><textarea name="syskey_label" class="small" rows="2" cols="40" aria-label="' . $AppUI->_('Label') . '">' . htmlspecialchars((string) $label, ENT_QUOTES, 'UTF-8') . '</textarea></td>';
        $s .= '<td><input type="submit" value="' . $AppUI->_($id ? 'edit' : 'add') . '" class="button btn btn-primary btn-mini" /></td>';
        $s .= '<td>&nbsp;</td>';
    } else {
        $s .= '<tr>';
        $s .= '<td width="12">';
        if ($canEdit) {
            $s .= '<a href="?m=system&u=syskeys&a=keys&syskey_id=' . $id . '"><img src="' . w2PfindImage('icons/pencil.gif') . '" alt="' . $AppUI->_('Edit') . ' ' . w2PformSafe($name) . '" /></a>';
            $s .= '</td>' . $CR;
        }
        $s .= '<td>' . htmlspecialchars((string) $name, ENT_QUOTES, 'UTF-8') . '</td>' . $CR;
        $s .= '<td colspan="2">' . htmlspecialchars((string) $label, ENT_QUOTES, 'UTF-8') . '</td>' . $CR;
        $s .= '<td width="16">';
        if ($canEdit) {
            $s .= '<a href="javascript:delIt(' . $id . ')"><img align="absmiddle" src="' . w2PfindImage('icons/trash.gif') . '" alt="' . $AppUI->_('Delete') . ' ' . w2PformSafe($name) . '" /></a>';
        }
        $s .= '</td>' . $CR;
    }
    $s .= '</tr>' . $CR;

    return $s;
}

##
## Returns the best color based on a background color (x is cross-over)
##
/**
 * Whichever of $lt and $dk is easier to read on the background colour.
 *
 * @param string $lt
 * @param string $dk
 */
function bestColor($bg, $lt = '#ffffff', $dk = '#000000')
{
    // The text colour, light or dark, with the higher WCAG contrast ratio
    // against the background. The old test (weighted sum of the gamma
    // encoded values against 128) put white on mid tones such as #CC6633,
    // 3.8:1 where black gives 5.5:1.
    $background = w2PrelativeLuminance($bg);
    if (null === $background) {
        return $lt;
    }
    $light = w2PrelativeLuminance($lt);
    $dark = w2PrelativeLuminance($dk);
    $light = (null === $light) ? 1.0 : $light;
    $dark = (null === $dark) ? 0.0 : $dark;

    $contrast = function ($a, $b) {
        return (max($a, $b) + 0.05) / (min($a, $b) + 0.05);
    };

    return ($contrast($background, $light) > $contrast($background, $dark)) ? $lt : $dk;
}

/**
 * WCAG relative luminance (0 black to 1 white) of a hex colour such as
 *   'CC6633', '#cc6633' or '#c63'. Null when it isn't one.
 *
 * @param mixed $color
 *
 * @return float|null
 */
function w2PrelativeLuminance($color)
{
    $hex = ltrim(trim((string) $color), '#');
    if (3 == strlen($hex)) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    if (!preg_match('/^[0-9a-f]{6}$/i', $hex)) {
        return null;
    }
    $channels = array();
    foreach (array(0, 2, 4) as $offset) {
        $c = hexdec(substr($hex, $offset, 2)) / 255;
        $channels[] = ($c <= 0.03928) ? $c / 12.92 : pow(($c + 0.055) / 1.055, 2.4);
    }

    return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
}

##
## returns a select box based on an key,value array where selected is based on key
##
/**
 * A <select> of the array's key => label, with $selected chosen (several for a
 * multiple select).
 *
 * @param bool $translate
 *
 * @return string
 */
function arraySelect($arr, $select_name, $select_attribs, $selected, $translate = false)
{
    /** @var w2p_Core_CAppUI $AppUI */
    global $AppUI;
    if (!is_array($arr)) {
        dprint(__file__, __line__, 0, 'arraySelect called with no array');

        return '';
    }
    reset($arr);
    $s = '<select id="' . $select_name . '" name="' . $select_name . '" ' . $select_attribs . '>';
    // if we are dealing with multiple selected itens for multiple kind of listboxes
    // we need to count them so that only those get selected.
    if (is_array($selected)) {
        $multiple = count($selected);
    }
    $did_selected = 0;
    // Keys and the selected value are compared as strings (what the old
    // `$k == $selected && strcmp($k, $selected) == 0` meant), without
    // passing null to strcmp().
    $selectedKey = is_array($selected) ? null : (string) $selected;
    foreach ($arr as $k => $v) {
        if ($translate) {
            $v = $AppUI->_($v);
        }
        // Option labels are often user data (company, project, user names), so
        // escape them. Existing entities are kept, because several callers
        // indent with &nbsp; (double_encode = false).
        $label = htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8', false);
        $value = htmlspecialchars((string) $k, ENT_QUOTES);
        if (is_array($selected)) {
            $s .= '<option value="' . $value . '"' . ((in_array($k, $selected) && !$did_selected) ? ' selected="selected"' : '') . '>' . $label . '</option>';
            if (in_array($k, $selected)) {
                // We found a match. Lets decrease the $multiples yet to be found
                $multiple--;
            }
            if (!$multiple) {
                // As soon as we found $multiple nr of matches we make sure no other gets selected by computer mistake by using the $did_selected lock
                $did_selected = 1;
            }
        } else {
            $s .= '<option value="' . $value . '"' . ((((string) $k === $selectedKey) && !$did_selected) ? ' selected="selected"' : '') . '>' . $label . '</option>';
            if ((string) $k === $selectedKey) {
                // As soon as we find a match we make sure no other gets selected by computer mistake by using the $did_selected lock
                $did_selected = 1;
            }
        }
    }
    $s .= '</select>';

    return $s;
}

##
## returns a select box based on an key,value array where selected is based on key
##
/**
 * A <select> of a tree of rows (id, label, parent id), indented under their
 * parents.
 *
 * @param bool $translate
 */
function arraySelectTree($arr, $select_name, $select_attribs, $selected, $translate = false)
{
    reset($arr);

    $children = array();
    // first pass - collect children
    foreach ($arr as $notUsed => $v) {
        $pt = $v[2];
        $list = isset($children[$pt]) ? $children[$pt] : array();
        array_push($list, $v);
        $children[$pt] = $list;
    }
    $list = tree_recurse($arr[0][2], '', array(), $children);

    return arraySelect($list, $select_name, $select_attribs, $selected, $translate);
}

/**
 * Adds the children of $id to $list, indented, all the way down.
 */
function tree_recurse($id, $indent, $list, $children)
{
    if (isset($children[$id])) {
        foreach ($children[$id] as $v) {
            $id = $v[0];
            $txt = $v[1];
            $list[$id] = $indent . ' ' . $txt;
            $list = tree_recurse($id, $indent . '--', $list, $children);
        }
    }

    return $list;
}

/**
 *	Provide Projects Selectbox sorted by Companies
 *
 *	@param int $user_id 		userID
 *	@param string $select_name 	HTML select box name identifier
 *	@param string $select_attribs	HTML attributes
 *	@param int $selected			Proejct ID for preselection
 *	@param int $excludeProjWithId			Project ID which will be excluded from the list
 *									(e.g. in the tasks import list exclude the project to import into)
 *
 *	@author gregorerhardt with special thanks to original author aramis
 *
 *	@return string 	HTML selectbox
 */

function projectSelectWithOptGroup($user_id, $select_name, $select_attribs, $selected, $excludeProjWithId = null)
{
    /** @var w2p_Core_CAppUI $AppUI */
    global $AppUI;
    $q = new w2p_Database_Query();
    $q->addTable('projects', 'pr');
    $q->addQuery('DISTINCT pr.project_id, co.company_name, project_name');
    $q->addJoin('companies', 'co', 'co.company_id = pr.project_company');
    if (!empty($excludeProjWithId)) {
        $q->addWhere('pr.project_id <> ' . (int) $excludeProjWithId);
    }
    $proj = new CProject();
    $q = $proj->setAllowedSQL($user_id, $q, null, 'pr');
    $q->addOrder('co.company_name, project_name');
    $projects = $q->loadList();
    $s = '<select name="' . $select_name . '" ' . $select_attribs . '>';
    $s .= '<option value="0" ' . ($selected == 0 ? 'selected="selected"' : '') . ' >' . $AppUI->_('None') . '</option>';
    $current_company = '';
    foreach ($projects as $p) {
        if ($p['company_name'] != $current_company) {
            $current_company = $p['company_name'];
            $company = htmlspecialchars((string) $current_company, ENT_QUOTES, 'UTF-8', false);
            $s .= '<optgroup label="' . $company . '" >' . $company . '</optgroup>';
        }
        $s .= '<option value="' . (int) $p['project_id'] . '" ' . ($selected == $p['project_id'] ? 'selected="selected"' : '') . '>&nbsp;&nbsp;&nbsp;' . htmlspecialchars((string) $p['project_name'], ENT_QUOTES, 'UTF-8', false) . '</option>';
    }
    $s .= '</select>';

    return $s;
}

##
## breadCrumbs - show a separated list of crumbs
## array is in the form url => title
##
/**
 * Links for each URL => label.
 *
 * @return string
 */
function breadCrumbs(&$arr)
{
    /** @var w2p_Core_CAppUI $AppUI */
    global $AppUI;
    $crumbs = array();
    foreach ($arr as $k => $v) {
        $crumbs[] = '<a class="button" href="' . $k . '"><span>' . $AppUI->_($v) . '</span></a>';
    }

    return '<span class="d-inline-flex flex-wrap gap-1 w2p-crumbs">' . implode('', $crumbs) . '</span>';
}

/**
 * The users the current user may see (by their companies), user id => name.
 */
function w2PgetUsers()
{
    /** @var w2p_Core_CAppUI $AppUI */
    global $AppUI;

    $q = new w2p_Database_Query;
    $q->addTable('users');
    $q->addQuery('user_id, concat_ws(\' \', contact_first_name, contact_last_name) as name');
    $q->addJoin('contacts', 'con', 'con.contact_id = user_contact', 'inner');
    $q->addOrder('contact_first_name,contact_last_name');

    $obj = new CCompany();
    $companies = $obj->getAllowedSQL($AppUI->user_id, 'company_id');
    $q->addJoin('companies', 'com', 'company_id = contact_company');
    if ($companies) {
        $q->addWhere('(' . implode(' OR ', $companies) . ' OR contact_company=\'\' OR contact_company IS NULL OR contact_company = 0)');
    }

    if ($AppUI->isActiveModule('departments')) {
        $dpt = new CDepartment();
        $depts = $dpt->getAllowedSQL($AppUI->user_id, 'dept_id');
        $q->addJoin('departments', 'dep', 'dept_id = contact_department');
        if ($depts) {
            $q->addWhere('(' . implode(' OR ', $depts) . ' OR contact_department=0)');
        }
    }

    return $q->loadHashList();
}

/**
 * The query for users and their contacts, found by $stub (the start of a name)
 * or $where, that the user may see.
 *
 * @param string $orderby
 */
function getUsers($stub = null, $where = null, $orderby = 'contact_first_name, contact_last_name')
{
    /** @var w2p_Core_CAppUI $AppUI */
    global $AppUI;
    $q = new w2p_Database_Query;
    $q->addTable('users');
    $q->addQuery('DISTINCT(user_id), user_username, contact_last_name, contact_first_name,
         company_name, contact_company, dept_id, dept_name, contact_display_name,
         contact_display_name as contact_name, contact_email, user_type');
    $q->addJoin('contacts', 'con', 'con.contact_id = user_contact', 'inner');
    if ($stub) {
        $like = $q->quoteLike(strtoupper((string) $stub), 'starts');
        $q->addWhere('(UPPER(user_username) LIKE ' . $like . ' OR UPPER(contact_first_name) LIKE ' . $like . ' OR UPPER(contact_last_name) LIKE ' . $like . ')');
    } elseif ($where) {
        $where = $q->quoteLike($where);
        $q->addWhere('(UPPER(user_username) LIKE ' . $where . ' OR UPPER(contact_first_name) LIKE ' . $where . ' OR UPPER(contact_last_name) LIKE ' . $where . ')');
    }

    $q->addGroup('user_id');
    $q->addOrder($orderby);

    // get CCompany() to filter by company
    $obj = new CCompany();
    $companies = $obj->getAllowedSQL($AppUI->user_id, 'company_id');
    $q->addJoin('companies', 'com', 'company_id = contact_company');
    if ($companies) {
        $q->addWhere('(' . implode(' OR ', $companies) . ' OR contact_company=\'\' OR contact_company IS NULL OR contact_company = 0)');
    }
    $dpt = new CDepartment();
    $depts = $dpt->getAllowedSQL($AppUI->user_id, 'dept_id');
    $q->addJoin('departments', 'dep', 'dept_id = contact_department');
    if ($depts) {
        $q->addWhere('(' . implode(' OR ', $depts) . ' OR contact_department=0)');
    }

    return $q;
}

/**
 * The users getUsers() finds, as rows.
 *
 * @param string $orderby
 */
function w2PgetUsersList($stub = null, $where = null, $orderby = 'contact_first_name, contact_last_name')
{
    $q = getUsers($stub, $where, $orderby);
    return $q->loadList();
}

/**
 * The users getUsers() finds, by user id.
 *
 * @param string $orderby
 */
function w2PgetUsersHashList($stub = null, $where = null, $orderby = 'contact_first_name, contact_last_name')
{
    $q = getUsers($stub, $where, $orderby);
    return $q->loadHashList('user_id');
}

##
## @deprecated This is no longer used anywhere for anything.
##
/**
 * Does nothing any more: returns an empty string.
 *
 * @return string
 */
function w2PshowModuleConfig($config)
{
    return '';
}

/**
 *	Function to recussively find an image in a number of places
 *
 *	@param string $name The name of the image
 *	@param string $module Optional name of the current module
 *
 * @return string
 */
function w2PfindImage($name, $module = null)
{
    if ($module && file_exists(W2P_BASE_DIR . '/modules/' . $module . '/images/' . $name)) {
        return './modules/' . $module . '/images/' . $name;
    }
    // the active style first, then the images shipped with the web2project style
    foreach (array_unique(array(W2P_UISTYLE, 'web2project')) as $style) {
        $paths = array('icons/', 'obj/', '');
        if ($module) {
            array_unshift($paths, 'modules/' . $module . '/');
        }
        foreach ($paths as $path) {
            if (file_exists(W2P_BASE_DIR . '/style/' . $style . '/images/' . $path . $name)) {
                return './style/' . $style . '/images/' . $path . $name;
            }
        }
    }

    return './style/web2project/images/' . $name;
}

/**
 *	Workaround removed due to problems in Opera and other issues
 *	with IE6.
 *	Workaround to display png images with alpha-transparency in IE6.0
 *
 *	@param string     $src      The name of the image
 *	@param int|string $notUsed  Not used (was the image width)
 *	@param int|string $notUsed2 Not used (was the image height)
 *	@param string     $alt      The alt text for the image
 *	@param string     $title    The image's title
 *	@param string|null $module  The module whose images folder holds it
 *
 *	@return string
 */
function w2PshowImage($src, $notUsed = '', $notUsed2 = '', $alt = '', $title = '', $module = null)
{
    /** @var w2p_Core_CAppUI $AppUI */
    global $m, $AppUI;

    if ($src == '') {
        return '';
    } elseif ($module) {
        $src = w2PfindImage($src, $module);
    } else {
        $src = w2PfindImage($src, $m);
    }

    if (!$alt && !$title) {
        $result = '';
    } elseif ($alt && $title) {
        $result = w2PtoolTip($alt, $title);
    } elseif ($alt && !$title) {
        $result = w2PtoolTip($m, $alt);
    } elseif (!$alt && $title) {
        $result = w2PtoolTip($m, $title);
    }
    // The text alternative is the alt text, or the title when only that is
    // given: inside an icon-only link it is the link's only name. With
    // neither the image is decorative (alt="").
    // Callers pass plain or already escaped text, so it is decoded, then
    // translated and escaped once.
    $altText = html_entity_decode((string) (('' != $alt) ? $alt : $title), ENT_QUOTES | ENT_HTML401, 'UTF-8');
    if ('' != $altText && is_object($AppUI)) {
        $altText = $AppUI->_($altText, UI_OUTPUT_RAW);
    }
    $result .= '<img src="' . $src . '" alt="' . htmlspecialchars($altText, ENT_QUOTES, 'UTF-8') . '" />';
    if ($alt || $title) {
        $result .= w2PendTip();
    }

    return $result;
}

// ****************************************************************************
// Page numbering variables
// Pablo Roca (pabloroca@Xmvps.org) (Remove the X)
// 19 August 2003
//
// $tab             - file category
// $page            - actual page to show
// $xpg_pagesize    - max rows per page
// $xpg_min         - initial record in the SELECT LIMIT
// $xpg_totalrecs   - total rows selected
// $xpg_sqlrecs     - total rows from SELECT LIMIT
// $xpg_total_pages - total pages
// $xpg_next_page   - next pagenumber
// $xpg_prev_page   - previous pagenumber
// $xpg_break       - stop showing page numbered list?
// $xpg_sqlcount    - SELECT for the COUNT total
// $xpg_sqlquery    - SELECT for the SELECT LIMIT
// $xpg_result      - pointer to results from SELECT LIMIT

/**
 * The page links under (or over) a paged list.
 *
 * @param w2p_Core_CAppUI $AppUI
 * @param string $m             the module the list belongs to
 * @param int|string $tab       the tab the list is on
 * @param int $xpg_totalrecs    the number of records in the list
 * @param int $xpg_pagesize     records per page
 * @param int $page             the page shown, from 1
 * @param string $position 'top' or 'bottom': lists show the navigation above
 *                         and below the table, and the two landmarks need
 *                         different names.
 *
 * @return string
 */
function buildPaginationNav($AppUI, $m, $tab, $xpg_totalrecs, $xpg_pagesize, $page, $position = 'top')
{
    if ($xpg_totalrecs <= $xpg_pagesize) {
        return '';
    }

    $xpg_total_pages = ceil($xpg_totalrecs / $xpg_pagesize);
    $xpg_prev_page = $page - 1;
    $xpg_next_page = $page + 1;
    $url = './index.php?m=' . $m . '&amp;tab=' . $tab . '&amp;page=';

    $item = function ($href, $label, $state = '', $name = '') {
        $aria = ('' == $name) ? '' : ' aria-label="' . $name . '"';
        if ('active' == $state) {
            $aria .= ' aria-current="page"';
        }
        if ('' != $state) {
            return '<li class="page-item ' . $state . '"><span class="page-link"' . $aria . '>' . $label . '</span></li>';
        }
        return '<li class="page-item"><a class="page-link" href="' . $href . '"' . $aria . '>' . $label . '</a></li>';
    };

    $navName = $AppUI->_(('bottom' == $position) ? 'Page(s), end of list' : 'Page(s)');
    $s = '<nav class="d-flex flex-wrap align-items-center gap-2 my-2 w2p-pagination" aria-label="' . $navName . '">';
    $s .= '<ul class="pagination pagination-sm flex-wrap mb-0">';

    // left buttons
    $s .= $item($url . '1', '<img src="' . w2PfindImage('navfirst.gif') . '" alt="First Page" />', ($xpg_prev_page > 0) ? '' : 'disabled');
    $s .= $item($url . $xpg_prev_page, '<img src="' . w2PfindImage('navleft.gif') . '" alt="Previous page (' . $xpg_prev_page . ')" />', ($xpg_prev_page > 0) ? '' : 'disabled');

    // Page numbered list, up to 30 pages
    for ($n = $page > 16 ? $page - 16 : 1; $n <= $xpg_total_pages; $n++) {
        $s .= $item($url . $n, $n, ($n == $page) ? 'active' : '', $AppUI->_('Page') . ' ' . $n);
        if ($n >= 30 + $page - 15) {
            break;
        }
    }

    // right buttons
    $s .= $item($url . $xpg_next_page, '<img src="' . w2PfindImage('navright.gif') . '" alt="Next Page (' . $xpg_next_page . ')" />', ($xpg_next_page <= $xpg_total_pages) ? '' : 'disabled');
    $s .= $item($url . $xpg_total_pages, '<img src="' . w2PfindImage('navlast.gif') . '" alt="Last Page" />', ($xpg_next_page <= $xpg_total_pages) ? '' : 'disabled');
    $s .= '</ul>';

    // central text (files, total pages, ...)
    $s .= '<span class="text-body-secondary small">' . $xpg_totalrecs . ' ' . $AppUI->_('Record(s)') . ' ' . $xpg_total_pages . ' ' . $AppUI->_('Page(s)') . '</span>';
    $s .= '</nav>';

    return $s;
}

/**
 * Function to return a default value if a variable is not set
 */
function defVal($var, $def)
{
    return isset($var) ? $var : $def;
}

/**
 * Records the change in History, when that module is active.
 *
 * @param string $description
 *
 * @return void
 */
function addHistory($table, $id, $action = 'modify', $description = '', $project_id = 0)
{
    /** @var w2p_Core_CAppUI $AppUI */
    global $AppUI;
    /*
    * TODO:
    * 1) description should be something like:
    * 		command(arg1, arg2...)
    *  The command should be as module_action
    *  for example:
    * 		forums_new('Forum Name', 'URL')
    *
    * This way, the history module will be able to display descriptions
    * using locale definitions:
    * 		"forums_new" -> "New forum '%s' was created" -> "Se ha creado un nuevo foro llamado '%s'"
    *
    * 2) project_id and module_id should be provided in order to filter history entries
    *
    */
    if (!$AppUI->isActiveModule('history')) {
        return;
    }
    if (is_null($action)) {
        $action = 'delete';
    }

    $q = new w2p_Database_Query;
    $q->addTable('history');
    $q->addInsert('history_action', $action);
    $q->addInsert('history_item', (int) $id);
    $q->addInsert('history_description', $description);
    $q->addInsert('history_user', (int) $AppUI->user_id);
    $q->addInsert('history_datetime', "'".$q->dbfnNowWithTZ()."'", false, true);
    $q->addInsert('history_project', (int) $project_id);
    $q->addInsert('history_table', $table);
    $q->exec();
}

/**
 * The priority arrow for a task or project, with its level as its text
 * alternative ("Priority: high"), or '' for normal priority.
 *
 * @param int    $priority
 * @param string $sysval   TaskPriority or ProjectPriority, for the level names
 *
 * @return string
 */
function w2PpriorityIcon($priority, $sysval = 'TaskPriority')
{
    /** @var w2p_Core_CAppUI $AppUI */
    global $AppUI;
    static $levels = array();

    $priority = (int) $priority;
    if (0 == $priority) {
        return '';
    }
    if (!isset($levels[$sysval])) {
        $levels[$sysval] = w2PgetSysVal($sysval);
    }
    $level = isset($levels[$sysval][$priority]) ? $levels[$sysval][$priority] : (($priority > 0) ? 'high' : 'low');
    $alt = $AppUI->_('Priority') . ': ' . $AppUI->_($level);

    return '<img src="' . w2PfindImage('icons/priority' . (($priority > 0) ? '+' : '-') . abs($priority) . '.gif') . '" width="13" height="16" alt="' . $alt . '" />';
}

/**
 * A system value list, id => value (lists of numbers sorted as numbers).
 *
 * Each list is read from the database once per request: pages ask for the
 *   same lists many times. Any change to the sysvals table through
 *   w2p_Database_Query empties the cache (w2PclearSysValCache()).
 *
 * @return array
 */
function w2PgetSysVal($title)
{
    $cache = &w2PsysValCache();
    $key = (string) $title;
    if (!array_key_exists($key, $cache)) {
        $cache[$key] = w2PreadSysVal($title);
    }

    return $cache[$key];
}

/**
 * The lists w2PgetSysVal() has read in this request, by title.
 *
 * @return array<string, array<int|string, string>>
 */
function &w2PsysValCache(): array
{
    /** @var array<string, array<int|string, string>> $cache */
    static $cache = array();

    return $cache;
}

/**
 * Forgets the lists w2PgetSysVal() has read, so the next call reads them
 *   from the database again.
 */
function w2PclearSysValCache(): void
{
    $cache = &w2PsysValCache();
    $cache = array();
    $rows = &w2PsysValRows();
    $rows = false;
}

/**
 * Every system value row, by title (as the database compares titles), in
 *   sysval_value_id order: read in one query the first time a list is
 *   asked for, so a page that needs several lists reads the table once.
 *   null when a title isn't a plain name (letters, digits, _ and -): the
 *   database compares titles ignoring case, trailing spaces and accents,
 *   which w2PsysValTitleKey() only matches for plain names. false until it
 *   is read.
 *
 * @return array<string, list<array<string, mixed>>>|false|null
 */
function &w2PsysValRows()
{
    /** @var array<string, list<array<string, mixed>>>|false|null $rows */
    static $rows = false;

    return $rows;
}

/**
 * A plain system value title as the database compares it; null for any
 *   other title.
 */
function w2PsysValTitleKey(string $title): ?string
{
    return 1 === preg_match('/^[A-Za-z0-9_-]* *$/', $title) ? strtoupper(rtrim($title, ' ')) : null;
}

/**
 * The rows of one system value list, as the query by title gives them,
 *   from the rows read for the whole request; null when they can't be used
 *   (see w2PsysValRows()).
 *
 * @return list<array<string, mixed>>|null
 */
function w2PsysValRowsOf(string $title): ?array
{
    $key = w2PsysValTitleKey($title);
    if (null === $key) {
        return null;
    }
    $all = &w2PsysValRows();
    if (false === $all) {
        $q = new w2p_Database_Query;
        $q->addTable('sysvals');
        $q->addQuery('sysval_title, sysval_value_id, sysval_value');
        $q->addOrder('sysval_title, sysval_value_id ASC');
        $all = array();
        foreach ($q->loadList() as $row) {
            $rowKey = w2PsysValTitleKey((string) $row['sysval_title']);
            if (null === $rowKey) {
                $all = null;
                break;
            }
            $all[$rowKey][] = array('sysval_value_id' => $row['sysval_value_id'], 'sysval_value' => $row['sysval_value']);
        }
    }
    if (null === $all) {
        return null;
    }

    return $all[$key] ?? array();
}

/**
 * A system value list as stored, from the rows read for the request (see
 *   w2PsysValRowsOf()), or read from the database on its own.
 *
 * @param mixed $title
 *
 * @return array<int|string, string>
 */
function w2PreadSysVal($title)
{
    $rows = w2PsysValRowsOf((string) $title);
    if (null === $rows) {
        $q = new w2p_Database_Query;
        $q->addTable('sysvals');
        $q->addQuery('sysval_value_id, sysval_value');
        $q->addWhere('sysval_title = ' . $q->quote((string) $title));
        $q->addOrder('sysval_value_id ASC');
        $rows = $q->loadList();
    }

    $arr = array();
    // We use trim() to make sure a numeric that has spaces
    // is properly treated as a numeric
    $key_sort = SORT_NUMERIC;
    foreach ($rows as $notUsed => $item) {
        if ($item) {
            $arr[trim($item['sysval_value_id'])] = trim($item['sysval_value']);
            if (!is_numeric(trim($item['sysval_value_id']))) {
                $key_sort = SORT_REGULAR;
            }
        }
    }
    ksort($arr, $key_sort);

    return $arr;
}

/**
 * The id of the role, if the current user has it.
 */
function w2PuserHasRole($name)
{
    /** @var w2p_Core_CAppUI $AppUI */
    global $AppUI;
    $uid = $AppUI->user_id;
    $q = new w2p_Database_Query;
    $q->addTable('roles', 'r');
    $q->addTable('user_roles', 'ur');
    $q->addQuery('r.role_id');
    $q->addWhere('ur.user_id = ' . (int) $uid . ' AND ur.role_id = r.role_id AND r.role_name = ' . $q->quote((string) $name));

    return $q->loadResult();
}

/**
 * Hours as days and hours ("2 days 3 hours"), by the working day's length.
 */
function w2PformatDuration($x)
{
    /** @var w2p_Core_CAppUI $AppUI */
    global $AppUI;

    $dur_day = floor($x / w2PgetConfig('daily_working_hours'));
    $dur_hour = $x - $dur_day * w2PgetConfig('daily_working_hours');
    $str = '';
    if ($dur_day > 1) {
        $str .= $dur_day . ' ' . $AppUI->_('days') . ' ';
    } elseif ($dur_day == 1) {
        $str .= $dur_day . ' ' . $AppUI->_('day') . ' ';
    }

    if ($dur_hour > 1) {
        $str .= $dur_hour . ' ' . $AppUI->_('hours');
    } elseif ($dur_hour > 0 and $dur_hour <= 1) {
        $str .= $dur_hour . ' ' . $AppUI->_('hour');
    }

    if ($str == '') {
        $str = $AppUI->_('n/a');
    }

    return $str;

}

/**
 * Records the time, for w2PgetMicroDiff().
 *
 * @return void
 */
function w2PsetMicroTime()
{
    global $microTimeSet;
    list($usec, $sec) = explode(' ', microtime());
    $microTimeSet = (float) $usec + (float) $sec;
}

/**
 * Raises the time and memory limits for a long job.
 *
 * @return void
 */
function w2PsetExecutionConditions()
{
    $memoryLimt = (w2PgetConfig('reset_memory_limit') != '') ? w2PgetConfig('reset_memory_limit') : '64M';
    ini_set('max_execution_time', 180);
    ini_set('memory_limit', $memoryLimt);
}

/**
 * The seconds since w2PsetMicroTime(), to three places; records the time
 * again.
 *
 * @return string
 */
function w2PgetMicroDiff()
{
    global $microTimeSet;
    $mt = $microTimeSet;
    w2PsetMicroTime();

    return sprintf('%.3f', $microTimeSet - $mt);
}

/**
 * Make text safe to output into double-quote enclosed attirbutes of an HTML tag
 *
 * @param bool $deslash
 */
function w2PformSafe($txt, $deslash = false)
{
    global $locale_char_set;

    if (!$locale_char_set) {
        $locale_char_set = 'utf-8';
    }

    if (is_object($txt)) {
        // Work on a copy so the caller's object is not escaped in place.
        $txt = clone $txt;
        foreach (get_object_vars($txt) as $k => $v) {
            if (!is_scalar($v) && null !== $v) {
                continue;
            }
            $v = (string) $v;
            if ($deslash) {
                $txt->$k = htmlspecialchars(stripslashes($v), ENT_COMPAT, $locale_char_set);
            } else {
                $txt->$k = htmlspecialchars($v, ENT_COMPAT, $locale_char_set);
            }
        }
    } elseif (is_array($txt)) {
        foreach ($txt as $k => $v) {
            $v = $v ?? '';
            if ($deslash) {
                $txt[$k] = htmlspecialchars(stripslashes($v), ENT_COMPAT, $locale_char_set);
            } else {
                $txt[$k] = htmlspecialchars($v, ENT_COMPAT, $locale_char_set);
            }
        }
    } else {
        $txt = $txt ?? '';
        if ($deslash) {
            $txt = htmlspecialchars(stripslashes($txt), ENT_COMPAT, $locale_char_set);
        } else {
            $txt = htmlspecialchars($txt, ENT_COMPAT, $locale_char_set);
        }
    }

    return $txt;
}

/**
 * A Unix time as a date in the user's format.
 */
function formatTime($uts)
{
    /** @var w2p_Core_CAppUI $AppUI */
    global $AppUI;
    $date = new w2p_Utilities_Date();
    $date->setDate($uts, DATE_FORMAT_UNIXTIME);

    return $date->format($AppUI->getPref('SHDATEFORMAT'));
}

/**
 * A size in bytes, in B, Kb, Mb or Gb.
 *
 * @return string
 */
function file_size($size)
{
    $size = (int) $size;
    if ($size > 1024 * 1024 * 1024)
        return round($size / 1024 / 1024 / 1024, 2) . ' Gb';
    if ($size > 1024 * 1024)
        return round($size / 1024 / 1024, 2) . ' Mb';
    if ($size > 1024)
        return round($size / 1024, 2) . ' Kb';
    return $size . ' B';
}

/**
 * This function is necessary because Windows likes to
 * write their own standards.  Nothing that depends on locales
 * can be trusted in Windows.
 */
function formatCurrency($number, $format)
{

    // Even money_format can't be trusted in Windows. It simply does not work on systems that don't have strfmon capabilities. Use number_format as fallback.
    return function_exists('money_format') ? money_format('%i', $number) : number_format((float) $number, 2);
}

/**
 * Logs the error and its backtrace as warnings.
 *
 * @return void
 */
function format_backtrace($bt, $file, $line, $msg)
{
    trigger_error('ERROR: ' . $file . '(' . $line . ') : ' . $msg, E_USER_WARNING);
    trigger_error('Backtrace:', E_USER_WARNING);
    foreach ($bt as $level => $frame) {
        trigger_error($level . ' ' . $frame['file'] . ':' . $frame['line'] . ' ' . $frame['function'] . "()", E_USER_WARNING);
    }
}

/**
 * Logs a debug message when $level is within the debug setting (and shows it
 * if display_debug is on); level 0 adds a backtrace.
 *
 * @return void
 */
function dprint($file, $line, $level, $msg)
{
    $max_level = (int) w2PgetConfig('debug');
    $display_debug = w2PgetConfig('display_debug', false);
    if ($level <= $max_level) {
        error_log($file . '(' . $line . '): ' . $msg);
        if ($display_debug) {
            echo $file . '(' . $line . '): ' . $msg . ' <br />';
        }
        if ($level == 0 && $max_level > 0) {
            format_backtrace(debug_backtrace(), $file, $line, $msg);
        }
    }
}

/**
 * Return a list of modules that are associated with tabs for this
 * page.  This can be used to find post handlers, for instance.
 */
function findTabModules($module, $file = null)
{
    $modlist = array();
    if (!isset($_SESSION['all_tabs']) || !isset($_SESSION['all_tabs'][$module])) {
        return $modlist;
    }

    if (isset($file)) {
        if (isset($_SESSION['all_tabs'][$module][$file]) && is_array($_SESSION['all_tabs'][$module][$file])) {
            $tabs_array = &$_SESSION['all_tabs'][$module][$file];
        } else {
            return $modlist;
        }
    } else {
        $tabs_array = &$_SESSION['all_tabs'][$module];
    }
    foreach ($tabs_array as $tab) {
        if (isset($tab['module'])) {
            $modlist[] = $tab['module'];
        }
    }

    return array_unique($modlist);
}

/**
 * Return a list of modules that are associated with crumbs for this
 * page.  This can be used to find post handlers, for instance.
 */
function findCrumbModules($module, $file = null)
{
    $modlist = array();
    if (!isset($_SESSION['all_crumbs']) || !isset($_SESSION['all_crumbs'][$module])) {
        return $modlist;
    }

    if (isset($file)) {
        if (isset($_SESSION['all_crumbs'][$module][$file]) && is_array($_SESSION['all_crumbs'][$module][$file])) {
            $crumbs_array = &$_SESSION['all_crumbs'][$module][$file];
        } else {
            return $modlist;
        }
    } else {
        $crumbs_array = &$_SESSION['all_crumbs'][$module];
    }
    foreach ($crumbs_array as $crumb) {
        if (isset($crumb['module'])) {
            $modlist[] = $crumb['module'];
        }
    }

    return array_unique($modlist);
}

/**
 * The users the current user may see, by user id.
 */
function getUsersArray()
{
    return w2PgetUsersHashList();

}

/**
 * A <select> of the users the current user may see, with "All users" first
 * unless $first_option is empty.
 *
 * @param int    $default_user_id
 * @param string $first_option
 *
 * @return string
 */
function getUsersCombo($default_user_id = 0, $first_option = 'All users')
{
    /** @var w2p_Core_CAppUI $AppUI */
    global $AppUI;

    $parsed = '<select name="user_id" class="text">';
    if ($first_option != '') {
        $parsed .= '<option value="0" ' . (!$default_user_id ? 'selected="selected"' : '') . '>' . $AppUI->_($first_option) . '</option>';
    }
    foreach (getUsersArray() as $user_id => $user) {
        $selected = $user_id == $default_user_id ? ' selected="selected"' : '';
        $parsed .= '<option value="' . $user_id . '"' . $selected . '>' . htmlspecialchars((string) ($user['contact_first_name'] . ' ' . $user['contact_last_name']), ENT_QUOTES, 'UTF-8') . '</option>';
    }
    $parsed .= '</select>';

    return $parsed;
}

/**
 * Function to format hours into useful numbers.
 * Supplied by GrahamJB.
 *
 * @return string
 */
function formatHours($hours)
{
    /** @var w2p_Core_CAppUI $AppUI */
    global $AppUI;

    $hours = (int) $hours;
    $working_hours = w2PgetConfig('daily_working_hours');

    if ($hours < $working_hours) {
        if ($hours == 1) {
            return '1 ' . $AppUI->_('hour');
        } else {
            return $hours . ' ' . $AppUI->_('hours');
        }
    }

    $hoursPart = $hours % $working_hours;
    $daysPart = (int) ($hours / $working_hours);
    if ($hoursPart == 0) {
        if ($daysPart == 1) {
            return '1 ' . $AppUI->_('day');
        } else {
            return $daysPart . ' ' . $AppUI->_('days');
        }
    }

    if ($daysPart == 1) {
        return '1 ' . $AppUI->_('day') . ' ' . $hoursPart . ' ' . $AppUI->_('hr');
    } else {
        return $daysPart . ' ' . $AppUI->_('days') . ' ' . $hoursPart . ' ' . $AppUI->_('hr');
    }
}

/**
 * The field names in a *RequiredFields sysval, whose keys are JavaScript
 * tests such as f.project_name.value.length, for marking them required.
 *
 * @param array $requiredFields
 *
 * @return array
 */
function w2PrequiredFieldNames($requiredFields)
{
    $names = array();
    foreach ((array) $requiredFields as $test => $notUsed) {
        if (preg_match('/^f\.([A-Za-z0-9_]+)/', trim((string) $test), $match)) {
            $names[] = $match[1];
        }
    }

    return $names;
}

/**
 * Create the Required Fields (From Sysvals) JavaScript Code
 * For instance implemented in projects and tasks addedit.php
 *
 * @param array $requiredFields required field array from SysVals
 *
 * @return string the script that checks the form's required fields before it is sent
 */
function w2PrequiredFields($requiredFields)
{
    /** @var w2p_Core_CAppUI $AppUI */
    global $AppUI;
    $buffer = 'var foc=false;';

    if (!empty($requiredFields)) {
        foreach ($requiredFields as $rf => $comparator) {
            $buffer .= 'if (' . $rf . html_entity_decode($comparator, ENT_QUOTES) . ') {';
            $buffer .= 'msg += "\n' . $AppUI->_('required_field_' . $rf, UI_OUTPUT_JS) . '";';

            /* MSIE cannot handle the focus command for some disabled or hidden fields like the start/end date fields
            ** Another workaround would be to check whether the field is disabled,
            ** but then one would for instance need to use end_date instead of project_end_date in the projects addedit site.
            ** As this cannot be guaranteed since these fields are grabbed from a user-specifiable
            ** System Value it's IMHO more safe to disable the focus for MSIE.
            */
            $r = strstr($rf, '.');
            $buffer .= 'if ((foc==false) && (navigator.userAgent.indexOf(\'MSIE\')== -1)) {';
            $buffer .= 'f.' . substr($r, 1, strpos($r, '.', 1) - 1) . '.focus();';
            $buffer .= 'foc=true;}}';
        }
    }

    return $buffer;
}

/**
 * Return the number of bytes represented by a PHP.INI value
 */
function w2PgetBytes($str)
{
    $val = $str;
    if (preg_match('/^([0-9]+)([kmg])?$/i', $str, $match)) {
        if (!empty($match[2])) {
            switch (strtolower($match[2])) {
                case 'k':
                    $val = $match[1] * 1024;
                    break;
                case 'm':
                    $val = $match[1] * 1024 * 1024;
                    break;
                case 'g':
                    $val = $match[1] * 1024 * 1024 * 1024;
                    break;
            }
        }
    }

    return $val;
}

/**
 * Check for a memory limit, if we can't generate it then we fail.
 *
 * @param int $min minimum amount of memory needed
 * @param bool $revert revert back to original config after test.
 *
 * @return bool true if we have the minimum amount of RAM and if we can modify RAM
 */
function w2PcheckMem($min = 0, $revert = false)
{
    // First of all check if we have the minimum memory requirement.
    $want = w2PgetBytes(w2PgetConfig('reset_memory_limit'));
    $have = ini_get('memory_limit');
    // Try upping the memory limit based on our config
    ini_set('memory_limit', w2PgetConfig('reset_memory_limit'));
    $now = w2PgetBytes(ini_get('memory_limit'));
    // Revert, if necessary, back to the original after testing.
    if ($revert) {
        ini_set('memory_limit', $have);
    }
    if ($now < $want || $now < $min) {
        return false;
    } else {
        return true;
    }
}

/**
 * Reverses the htmlentities() that w2p_Core_BaseObject::bind() applies.
 * The flags must match bind()'s: with ENT_COMPAT here, the &#039; that
 * PHP 8.1+ produces for ' was never decoded and ended up in the database.
 */
function w2PHTMLDecode($txt)
{
    global $locale_char_set;

    if (!$locale_char_set) {
        $locale_char_set = 'utf-8';
    }

    if (is_object($txt)) {
        foreach (get_object_vars($txt) as $k => $v) {
            $txt->$k = html_entity_decode($v ?? '', ENT_QUOTES | ENT_HTML401, 'UTF-8');
        }
    } else {
        if (is_array($txt)) {
            foreach ($txt as $k => $v) {
                $txt[$k] = (is_array($v)) ? $v : html_entity_decode($v ?? '', ENT_QUOTES | ENT_HTML401, 'UTF-8');
            }
        } else {
            $txt = html_entity_decode($txt ?? '', ENT_QUOTES | ENT_HTML401, 'UTF-8');
        }
    }

    return $txt;
}

/**
 * Opens a tooltip: its header and text, read by screen readers too. Close it
 * with w2PendTip().
 *
 * @param string $header
 * @param string $tip
 * @param bool   $raw
 *
 * @return string
 */
function w2PtoolTip($header = '', $tip = '', $raw = false, $id = '')
{
    /** @var w2p_Core_CAppUI $AppUI */
    global $AppUI;

    // The header and tip become a native title tooltip, which shows plain
    // text: no script renders HTML from it. Callers pass object names,
    // descriptions and tooltip markup (getTaskTooltip(), getEventTooltip()),
    // so the markup is turned into lines of text ("Label: value" for
    // <dt>/<dd>) and the result is escaped for the attribute.
    $text = function ($html) {
        $html = html_entity_decode((string) $html, ENT_QUOTES | ENT_HTML401, 'UTF-8');
        $html = preg_replace('#</dt>\s*<dd[^>]*>#i', ': ', $html);
        $html = preg_replace('#<br\s*/?>|</(p|div|dd|dt|li|tr|h[1-6])>#i', "\n", $html);
        $plain = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML401, 'UTF-8');
        $plain = str_replace("\xc2\xa0", ' ', $plain);
        $plain = preg_replace('/[ \t]+/', ' ', $plain);
        $plain = preg_replace('/ *\r?\n[\s]*/', "\n", $plain);

        return trim($plain);
    };
    // The header is a name or label (plain text), the tip may be markup.
    $header = trim(html_entity_decode($AppUI->_($header), ENT_QUOTES | ENT_HTML401, 'UTF-8'));
    $tip = $text($AppUI->_($tip));
    if (!$raw) {
        $header = ucwords(strtolower($header));
        $tip = strtolower($tip);
    }
    $title = trim($header . "\n" . $tip);
    $id = ('' == $id) ? '' : 'id="' . htmlspecialchars((string) $id, ENT_QUOTES, 'UTF-8') . '" ';
    // Line breaks go in as &#10;: the browser shows them the same, and the
    // markup stays on one line. Pages put tooltips inside JavaScript string
    // literals (ProjectDesigner's add-task rows), where a raw line break is a
    // syntax error that stops the whole script.
    $starttip = '<span ' . $id . 'title="' . str_replace(array("\r", "\n"), array('', '&#10;'), htmlspecialchars($title, ENT_QUOTES, 'UTF-8')) . '">';

    return $starttip;
}

/**
 * Closes a tooltip opened by w2PtoolTip().
 *
 * @return string
 */
function w2PendTip()
{
    $endtip = '</span>';

    return $endtip;
}

/**
 *    Write debugging to debug.log file
 *
 *    @param string $s the debug message
 *    @param string $t the header of the message
 *    @param string $f the script filename
 *    @param string $l the script line
 *
 * @return void
 */
function w2PwriteDebug($s, $t = '', $f = '?', $l = '?')
{
    global $debug;

    $debug_file = W2P_BASE_DIR . '/files/debug.log';
    if ($debug && ($fp = fopen($debug_file, "at"))) {
        fputs($fp, "Debug message from file [$f], line [$l], at: " . date('H:s'));
        if ($t) {
            fputs($fp, "\n * * $t * *\n");
        }
        fputs($fp, "\n$s\n\n");
        fclose($fp);
    }
}

/**
 * The plural of an English word.
 */
function w2p_pluralize($word)
{
    $rules= array(
        '/(matr|vert|ind)(ix|ex)$/i' => '\1ices', # matrix, vertex, index
        '/(ss|sh|ch|x|z)$/i' => '\1es', # sibilant rule (no ending e)
        '/([^aeiou])o$/i' => '\1oes', # -oes rule
        '/([^aeiou]|qu)y$/i' => '\1ies', # -ies rule
        '/sis$/i' => 'ses', # synopsis, diagnosis
        '/(m|l)ouse$/i' => '\1ice', # mouse, louse
        '/(t|i)um$/i' => '\1a', # datum, medium
        '/([li])fe?$/i' => '\1ves', # knife, life, shelf
        '/(octop|vir|syllab)us$/i' => '\1i', # octopus, virus, syllabus
        '/(ax|test)is$/i' => '\1es', # axis, testis
        '/([a-rt-z])$/i' => '\1s' # not ending in s
    );
    $irregulars = array(
        'bus' => 'busses',
        'child' => 'children',
        'equipment' => 'equipment',
        'fish' => 'fish',
        'information' => 'information',
        'man' => 'men',
        'money' => 'money',
        'moose' => 'moose',
        'news' => 'news',
        'person' => 'people',
        'quiz' => 'quizzes',
        'rice' => 'rice',
        'series' => 'series',
        'sheep' => 'sheep',
        'species' => 'species',
        'todo' => 'todos'
    );
    if (isset($irregulars[$word])) {
        return $irregulars[$word];
    }
    foreach ($rules as $regex => $replace) {
        $word = preg_replace($regex, $replace, $word, 1, $count);
        if ($count) {
            return $word;
        }
    }

    return $word;
}


/**
 * Seconds as hours and minutes, "HH:MM" ("-0:30" for minus half an hour).
 *
 * @param bool $padHours
 *
 * @return string
 */
function seconds2HM($sec, $padHours = true)
{
    $HM = "";
    // there are 3600 seconds in an hour, so if we
    // divide total seconds by 3600 and throw away
    // the remainder, we've got the number of hours
    $hours = (int) ($sec / 3600);
    // with the remaining seconds divide them by 60
    // and then round the floating number to get the precise minute
    $minutes = intval(round(($sec - ($hours * 3600)) / 60) ,0);

    if (intval($hours) == 0 && intval($minutes) < 0) {
        $HM .= '-0:';
    } else {
        // add to $hms, with a leading 0 if asked for
        $HM .= ($padHours) ? str_pad($hours, 2, "0", STR_PAD_LEFT). ':' : $hours. ':';
    }
    if (intval($hours) < 0 || intval($minutes) < 0) {
        $minutes = $minutes * (-1);
    }
    $HM .= str_pad($minutes, 2, "0", STR_PAD_LEFT);

    return $HM;
}

/**
 * Seconds in a duration written as hours and minutes, the reverse of
 *   seconds2HM(): "1:30" is 5400, "25:00" 90000, "-1:30" -5400 and "8" 28800.
 *
 * @param string $HM
 *
 * @return int
 */
function HM2seconds($HM)
{
    $HM = trim((string) $HM);
    $sign = (0 === strpos($HM, '-')) ? -1 : 1;
    list($h, $m) = explode(':', ltrim($HM, '-'), 2) + array(0, 0);

    return $sign * ((int) $h * 3600 + (int) $m * 60);
}

/**
 * Parse the SQL file and get out the timezones from it to use it on the install
 * screen. The SQL file used is: install/sql/mysql/018_add_timezones.sql
 *
 * @return array
 */
function w2PgetTimezonesForInstall()
{
    $file = W2P_BASE_DIR . '/install/sql/018_add_timezones.sql';

    $timezones = array();

    if (is_file($file) and is_readable($file)) {
        $sql = file_get_contents($file);
        // get it from this kind of a string:
        // (1, 'Timezones', 'Pacific/Auckland', 43200);
        preg_match_all("#\(.*Timezones',\s*'(.*)',.*\);#", $sql, $matchedTimezones);

        sort($matchedTimezones[1]);

        foreach ($matchedTimezones[1] as $timezone) {
            $timezones[$timezone] = $timezone;
        }
    }

    return $timezones;
}

/**
 * Lost password form (#443): e-mails a link to choose a new password.
 *
 * The answer is the same whether or not the username and e-mail address
 * match an account, so the form can't be used to find out which accounts
 * exist. Nothing changes until the user opens the link and picks a password
 * (see resetPassword()).
 *
 * @return void
 */
function sendNewPass()
{
    /** @var w2p_Core_CAppUI $AppUI */
    global $AppUI;

    // The same characters CAppUI::login() accepts in a username, so users
    // whose login contains . _ @ or - can reset their password too.
    $checkusername = trim(preg_replace("/[^A-Za-z0-9._@-]/", "", (string) w2PgetParam($_POST, 'checkusername', '')));
    $confirmEmail = strtolower(trim((string) w2PgetParam($_POST, 'checkemail', '')));
    if ('' == $checkusername || !w2p_check_email($confirmEmail)) {
        $AppUI->setMsg('Please enter your username and e-mail address.', UI_MSG_ERROR);
        $AppUI->redirect();
    }

    $reset = new w2p_Authenticators_PasswordReset();
    $user_id = $reset->findUser($checkusername, $confirmEmail);
    $token = $user_id ? $reset->createToken($user_id) : '';

    if ('' != $token) {
        $link = W2P_BASE_URL . '/index.php?resetpass=1&token=' . $token;
        $emailManager = new w2p_Output_EmailManager($AppUI);
        $body = $emailManager->notifyPasswordResetLink($checkusername, $link, w2p_Authenticators_PasswordReset::LIFETIME / 60);

        $m = new w2p_Utilities_Mail;
        $m->To($confirmEmail);
        $m->Subject(w2PgetConfig('page_title') . ' :: ' . $AppUI->_('Choose a new password', UI_OUTPUT_RAW));
        $m->Body($body, isset($GLOBALS['locale_char_set']) ? $GLOBALS['locale_char_set'] : '');
        $m->Send();
    }

    $AppUI->setMsg('If the username and e-mail address match an account, a link to choose a new password has been sent to that address.', UI_MSG_OK);
    $AppUI->redirect();
}

/**
 * The page behind the lost password link: shows the form to choose a new
 * password, and saves it.
 *
 * @return void
 */
function resetPassword()
{
    /** @var w2p_Core_CAppUI $AppUI */
    global $AppUI, $theme, $loginFromPage, $w2Pconfig, $locale_char_set;

    $token = (string) w2PgetParam($_REQUEST, 'token', '');
    $reset = new w2p_Authenticators_PasswordReset();

    if ('POST' == $_SERVER['REQUEST_METHOD']) {
        // Read the passwords exactly as the login form does (index.php).
        $error = $reset->resetPassword($token, (string) w2PgetParam($_POST, 'new_pwd1', ''),
            (string) w2PgetParam($_POST, 'new_pwd2', ''));
        if ('' == $error) {
            $AppUI->setMsg('Your password has been changed. Please log in with your new password.', UI_MSG_OK);
            $AppUI->redirect();
        }
        $AppUI->setMsg($error, UI_MSG_ERROR);
    }

    $tokenValid = $reset->userForToken($token) > 0;
    if (!$tokenValid) {
        $AppUI->setMsg('This link is invalid or has expired. Please ask for a new one.', UI_MSG_ERROR);
    }
    include $theme->resolveTemplate('resetpass');
}

// from modules/reports/overall.php
/**
 * A report's date as Y-m-d, or '' when it isn't a real date.
 *
 * The report form posts dates as YYYYMMDD; Y-m-d is accepted too.
 *
 * @param mixed $value the date as posted
 * @return string
 */
function __report_log_date($value)
{
    $value = is_scalar($value) ? (string) $value : '';
    if (!preg_match('/^(\d{4})-?(\d{2})-?(\d{2})$/', $value, $parts)) {
        return '';
    }
    if (!checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
        return '';
    }

    return $parts[1] . '-' . $parts[2] . '-' . $parts[3];
}

/**
 * A company's projects and hours for the task log report.
 *
 * @param bool $restricted
 */
function showcompany($company_id, $restricted = false)
{
    /** @var w2p_Core_CAppUI $AppUI */
    global $AppUI, $log_start_date, $log_end_date, $log_all;
    $q = new w2p_Database_Query;
    $q->addTable('projects');
    $q->addQuery('project_id, project_name');
    $q->addWhere('project_company = ' . (int) $company_id);
    $projects = $q->loadHashList();
    $q->clear();

    $company = new CCompany();
    $company->load($company_id);
    $company_name = $company->company_name;

    $table = '<h2>Company: ' . htmlspecialchars((string) $company_name, ENT_QUOTES, 'UTF-8') . '</h2>
        <table cellspacing="1" cellpadding="4" border="0" class="tbl">';
    $project_row = '
        <tr>
                <th>' . $AppUI->_('Project') . '</th>';

    $project_row .= '<th>' . $AppUI->_('Total') . '</th></tr>';

    $hours = 0.0;
    $table .= $project_row;

    foreach ($projects as $project => $name) {
        $project_hours = 0;
        $project_row = '<tr><td>' . htmlspecialchars((string) $name, ENT_QUOTES, 'UTF-8') . '</td>';

        $q->addTable('projects');
        $q->addTable('tasks');
        $q->addTable('task_log');
        $q->addQuery('SUM(task_log_hours) AS hours');
        $q->addWhere('project_id = ' . (int) $project);
        $q->addWhere('project_active = 1');
        if (($template_status = w2PgetConfig('template_projects_status_id')) != '') {
            $q->addWhere('project_status <> ' . (int) $template_status);
        }

        if (!$log_all) {
            $from = __report_log_date($log_start_date);
            if ($from !== '') {
                $q->addWhere('task_log_date >= ' . $q->quote($from));
            }
            $to = __report_log_date($log_end_date);
            if ($to !== '') {
                $q->addWhere('task_log_date <= ' . $q->quote($to));
            }
        }
        if ($restricted) {
            $q->addWhere('task_log_creator = ' . (int) $AppUI->user_id);
        }

        $q->addWhere('project_id = task_project');
        $q->addWhere('task_id = task_log_task');

        $sum = $q->loadResult();
        $project_hours = is_numeric($sum) ? (float) $sum : 0.0;
        $project_row .= '<td style="text-align:right;">' . sprintf('%.2f', round($project_hours, 2)) . '</td></tr>';
        $hours += $project_hours;
        if ($project_hours > 0) {
            $table .= $project_row;
        }
    }

    if ($hours > 0) {
        echo $table;
        echo '<tr><td>' . $AppUI->_('Total') . '</td><td style="text-align:right;">' . sprintf('%.2f', round($hours, 2)) . '</td></tr></table>';
    }

    return $hours;
}

/**
 * Sub-function to collect events within a period
 *
 * @param Date $startPeriod the starting date of the period
 * @param Date $endPeriod the ending date of the period
 * @param array $links by-ref an array of links to append new items to
 * @param int $notUsed the length to truncate entries by (not used)
 * @param bool $minical whether the links are for the small month calendar
 *
 * @author Andrew Eddie <eddieajau@users.sourceforge.net>
 */
function getEventLinks($startPeriod, $endPeriod, $links, $notUsed = null, $minical = false)
{
    global $event_filter;
    $events = CEvent::getEventsForPeriod($startPeriod, $endPeriod, $event_filter);
    $cwd = w2p_Utilities_Date::workingDaysOfWeek();

    // assemble the links for the events
    foreach ($events as $row) {
        $start = new w2p_Utilities_Date($row['event_start_datetime']);
        $end = new w2p_Utilities_Date($row['event_end_datetime']);
        $date = $start;

        for ($i = 0, $i_cmp = $start->dateDiff($end); $i <= $i_cmp; $i++) {
            // the link
            // optionally do not show events on non-working days
            if (($row['event_cwd'] && in_array($date->getDayOfWeek(), $cwd)) || !$row['event_cwd']) {
                if ($minical) {
                    $link = array();
                } else {
                    $url = '?m=events&a=view&event_id=' . $row['event_id'];
                    $link['href'] = '';
                    $link['alt'] = '';
                    $link['text'] = w2PtoolTip($row['event_name'], getEventTooltip($row['event_id']), true) . w2PshowImage('modules/events/event' . $row['event_type'] . '.png', 16, 16, '', '', 'calendar') . '</a>&nbsp;' . '<a href="' . $url . '"><span class="event">' . htmlspecialchars((string) $row['event_name'], ENT_QUOTES, 'UTF-8') . '</span></a>' . w2PendTip();
                }
                $links[$date->format(FMT_TIMESTAMP_DATE)][] = $link;
            }
            $date = $date->getNextDay();
        }
    }

    return $links;
}

/**
 * The tooltip for an event: its dates, type, recurrence and attendees.
 *
 * @return string
 */
function getEventTooltip($event_id)
{
    /** @var w2p_Core_CAppUI $AppUI */
    global $AppUI;

    if (!$event_id) {
        return '';
    }

    $event = new CEvent();
    $event->load($event_id);
    $assigned = $event->getAssigned();

    // load the event types
    $types = w2PgetSysVal('EventType');
    // load the event recurs types
    $recurs = array('Never', 'Hourly', 'Daily', 'Weekly', 'Bi-Weekly', 'Every Month', 'Quarterly', 'Every 6 months', 'Every Year');

    $view = new w2p_Output_HTML_ViewHelper($AppUI);

    $tt = '<div class="d-flex gap-3 tool-tip">';
    $tt .= '	<div class="tip-column">';
    $tt .= '		<strong>' . $AppUI->_('Details') . '</strong>';
    $tt .= '		<dl class="tip-details">';
    $tt .= '			<dt class="tip-label">' . $AppUI->_('Type') . '</dt>';
    $tt .= '			<dd>' . $view->addField('event_type', $types[$event->event_type]) . '</dd>';
    $tt .= '			<dt class="tip-label">' . $AppUI->_('Starts') . '</dt>';
    $tt .= '			<dd>' . $view->addField('event_datetime', $event->event_start_datetime) . '</dd>';
    $tt .= '			<dt class="tip-label">' . $AppUI->_('Ends') . '</dt>';
    $tt .= '			<dd>' . $view->addField('event_datetime', $event->event_end_datetime) . '</dd>';
    $tt .= '			<dt class="tip-label">' . $AppUI->_('Recurs') . '</dt>';
    $tt .= '			<dd>' . $view->addField('event_recurs', $recurs[$event->event_recurs]) . '</dd>';
    $tt .= '			<dt class="tip-label">' . $AppUI->_('Attendees') . '</dt>';
    $tt .= '			<dd>' . implode('<br />', $assigned) . '</dd>';
    $tt .= '		</dl>';
    $tt .= '	</div>';
    $tt .= '	<div class="tip-column">';
    $tt .= '		<strong>' . $AppUI->_('Note') . '</strong>';
    $tt .= '		<div class="description">' . $view->addField('event_description', $event->event_description) . '</div>';
    $tt .= '	</div>';
    $tt .= '</div>';

    return $tt;
}

/**
 * Sub-function to collect tasks within a period
 *
 * @param Date $startPeriod the starting date of the period
 * @param Date $endPeriod the ending date of the period
 * @param array $links by-ref an array of links to append new items to
 * @param int $strMaxLen the length to truncate entries by
 * @param int $company_id the company id to filter by
 * @param bool $minical whether the links are for the small month calendar
 * @param int $userid only tasks this user is assigned to (0 for all)
 *
 * @author Andrew Eddie <eddieajau@users.sourceforge.net>
 */
function getTaskLinks($startPeriod, $endPeriod, $links, $strMaxLen, $company_id = 0, $minical = false, $userid=0)
{
    /** @var w2p_Core_CAppUI $AppUI */
    global $a, $AppUI;
    $tasks = CTask::getTasksForPeriod($startPeriod, $endPeriod, $company_id, $userid);
    $tf = $AppUI->getPref('TIMEFORMAT');
    //subtract one second so we don't have to compare the start dates for exact matches with the startPeriod which is 00:00 of a given day.
    $startPeriod->subtractSeconds(1);

    $link = array();

    // assemble the links for the tasks
    foreach ($tasks as $row) {
        // the link
        $link['task'] = true;

        if (!$minical) {
            $link['href'] = '?m=tasks&a=view&task_id=' . $row['task_id'];
            // the link text
            if (mb_strlen($row['task_name']) > $strMaxLen) {
                $row['short_name'] = mb_substr($row['task_name'], 0, $strMaxLen) . '...';
            } else {
                $row['short_name'] = $row['task_name'];
            }

            $link['text'] = '<span style="color:' . bestColor($row['color']) . ';background-color:#' . htmlspecialchars((string) $row['color'], ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars((string) $row['short_name'], ENT_QUOTES, 'UTF-8') . ($row['task_milestone'] ? '&nbsp;' . '<img src="' . w2PfindImage('icons/milestone.gif') . '" alt="' . $AppUI->_('Milestone') . '" />' : '') . '</span>';
        }

        // determine which day(s) to display the task
        $start = new w2p_Utilities_Date($AppUI->formatTZAwareTime($row['task_start_date'], '%Y-%m-%d %T'));
        $end = $row['task_end_date'] ? new w2p_Utilities_Date($AppUI->formatTZAwareTime($row['task_end_date'], '%Y-%m-%d %T')) : null;

        // First we test if the Tasks Starts and Ends are on the same day, if so we don't need to go any further.
        if (($start->after($startPeriod)) && ($end && $end->after($startPeriod) && $end->before($endPeriod) && !($start->dateDiff($end)))) {
            if ($minical) {
                $temp = array('task' => true);
            } else {
                $temp = $link;
                if ($a != 'day_view') {
                    $temp['text'] = w2PtoolTip($row['task_name'], getTaskTooltip($row['task_id']), true) . w2PshowImage('block-start-16.png') . $start->format($tf) . ' ' . $temp['text'] . ' ' . $end->format($tf) . w2PshowImage('block-end-16.png') . w2PendTip();
                    $temp['text'].= '<a href="?m=tasks&amp;a=view&amp;task_id=' . $row['task_id'] . '&amp;tab=1&amp;date=' . $AppUI->formatTZAwareTime($row['task_end_date'], '%Y%m%d'). '" aria-label="' . $AppUI->_('Add Log') . '">' . w2PtoolTip('Add Log', 'create a new log record against this task') . w2PshowImage('edit_add.png') . w2PendTip() . '</a>';
                }
            }
            $links[$end->format(FMT_TIMESTAMP_DATE)][] = $temp;
        } else {
            // If they aren't, we will now need to see if the Tasks Start date is between the requested period
            if ($start->after($startPeriod) && $start->before($endPeriod)) {
                if ($minical) {
                    $temp = array('task' => true);
                } else {
                    $temp = $link;
                    if ($a != 'day_view') {
                        $temp['text'] = w2PtoolTip($row['task_name'], getTaskTooltip($row['task_id']), true) . w2PshowImage('block-start-16.png') . $start->format($tf) . ' ' . $temp['text'] . w2PendTip();
                        $temp['text'].= '<a href="?m=tasks&amp;a=view&amp;task_id=' . $row['task_id'] . '&amp;tab=1&amp;date=' . $AppUI->formatTZAwareTime($row['task_start_date'], '%Y%m%d'). '" aria-label="' . $AppUI->_('Add Log') . '">' . w2PtoolTip('Add Log', 'create a new log record against this task') . w2PshowImage('edit_add.png') . w2PendTip() . '</a>';
                    }
                }
                $links[$start->format(FMT_TIMESTAMP_DATE)][] = $temp;
            }
            // And now the Tasks End date is checked if it is between the requested period too.
            if ($end && $end->after($startPeriod) && $end->before($endPeriod) && $start->before($end)) {
                if ($minical) {
                    $temp = array('task' => true);
                } else {
                    $temp = $link;
                    if ($a != 'day_view') {
                        $temp['text'] = w2PtoolTip($row['task_name'], getTaskTooltip($row['task_id']), true) . ' ' . $temp['text'] . ' ' . $end->format($tf) . w2PshowImage('block-end-16.png') . w2PendTip();
                        $temp['text'].= '<a href="?m=tasks&amp;a=view&amp;task_id=' . $row['task_id'] . '&amp;tab=1&amp;date=' . $AppUI->formatTZAwareTime($row['task_end_date'], '%Y%m%d'). '" aria-label="' . $AppUI->_('Add Log') . '">' . w2PtoolTip('Add Log', 'create a new log record against this task') . w2PshowImage('edit_add.png') . w2PendTip() . '</a>';
                    }
                }
                $links[$end->format(FMT_TIMESTAMP_DATE)][] = $temp;
            }
        }
    }

    return $links;
}

/**
 * The tooltip for a task: its project, dates, type, progress and assignees.
 *
 * @return string
 */
function getTaskTooltip($task_id)
{
    /** @var w2p_Core_CAppUI $AppUI */
    global $AppUI;

    if (!$task_id) {
        return '';
    }

    $df = $AppUI->getPref('SHDATEFORMAT');
    $tf = $AppUI->getPref('TIMEFORMAT');

    $task = new CTask();

    // load the record data
    $task->load($task_id);

    // load the event types
    $types = w2PgetSysVal('TaskType');

    $assignees = $task->assignees($task_id);
    $assigned = array();
    foreach ($assignees as $user) {
        $assigned[] = $user['contact_name'] . ' ' . $user['perc_assignment'] . '%';
    }

    $start_date = (int) $task->task_start_date ? new w2p_Utilities_Date($AppUI->formatTZAwareTime($task->task_start_date, '%Y-%m-%d %T')) : null;
    $end_date = (int) $task->task_end_date ? new w2p_Utilities_Date($AppUI->formatTZAwareTime($task->task_end_date, '%Y-%m-%d %T')) : null;

    // load the record data
    $project = new CProject();
    $project->load($task->task_project);
    $task_project = $project->project_name;

    $company = new CCompany();
    $company->load($project->project_company);
    $task_company = $company->company_name;

    $tt = '<div class="d-flex gap-3 tool-tip">';
    $tt .= '	<div class="tip-column">';
    $tt .= '		<strong>' . $AppUI->_('Details') . '</strong>';
    $tt .= '		<dl class="tip-details">';
    $tt .= '			<dt class="tip-label">' . $AppUI->_('Company') . '</dt>';
    $tt .= '			<dd>' . $task_company . '</dd>';
    $tt .= '			<dt class="tip-label">' . $AppUI->_('Project') . '</dt>';
    $tt .= '			<dd>' . $task_project . '</dd>';
    $tt .= '			<dt class="tip-label">' . $AppUI->_('Type') . '</dt>';
    $tt .= '			<dd>' . $AppUI->_($types[$task->task_type]) . '</dd>';
    $tt .= '			<dt class="tip-label">' . $AppUI->_('Progress') . '</dt>';
    $tt .= '			<dd>' . sprintf("%.1f%%", $task->task_percent_complete) . '</dd>';
    $tt .= '			<dt class="tip-label">' . $AppUI->_('Starts') . '</dt>';
    $tt .= '			<dd>' . ($start_date ? $start_date->format($df . ' ' . $tf) : '-') . '</dd>';
    $tt .= '			<dt class="tip-label">' . $AppUI->_('Ends') . '</dt>';
    $tt .= '			<dd>' . ($end_date ? $end_date->format($df . ' ' . $tf) : '-') . '</dd>';
    $tt .= '			<dt class="tip-label">' . $AppUI->_('Assignees') . '</dt>';
    $tt .= '			<dd>' . implode('<br />', $assigned) . '</dd>';
    $tt .= '		</dl>';
    $tt .= '	</div>';
    $tt .= '	<div class="tip-column">';
    $tt .= '		<strong>' . $AppUI->_('Description') . '</strong>';
    $tt .= '		<div class="description">' . $task->task_description . '</div>';
    $tt .= '	</div>';
    $tt .= '</div>';

    return $tt;
}

/**
 * A user's permissions, for one module and action or all of them.
 *
 * @param mixed $perms
 * @param mixed $user_id
 * @param mixed $module
 * @param mixed $action
 *
 * @return array
 */
function getPermissions($perms, $user_id, $module, $action)
{
    $q = new w2p_Database_Query;
    $q->addTable($perms->_db_acl_prefix . 'permissions', 'gp');
    $q->addQuery('gp.*');
    $q->addWhere('user_id = ' . (int) $user_id);
    if ('all' != $module) {
        $q->addWhere('module = ' . $q->quote((string) $module));
    }
    if ('all' != $action) {
        $q->addWhere('action = ' . $q->quote((string) $action));
    }

    $q->addOrder('user_name');
    $q->addOrder('module');
    $q->addOrder('action');
    $q->addOrder('item_id');
    $q->addOrder('acl_id');
    $permissions = $q->loadList();

    return $permissions;
}

/**
 * The id and label columns of a module's records, for permissions.
 *
 * @param mixed $row
 *
 * @return array<mixed>|false
 */
function getPermissionField($row)
{
    $q = new w2p_Database_Query;
    $q->addTable('modules');
    $q->addQuery('permissions_item_field,permissions_item_label');
    $q->addWhere('mod_directory = ' . $q->quote((string) $row['module']));
    $field = $q->loadHash();

    return $field;
}

/**
 * The label of the record a permission is on.
 *
 * @param mixed $row
 * @param mixed $field
 *
 * @return mixed
 */
function getPermissionItem($row, $field)
{
    $table = w2PsafeIdentifier($row['module']);
    $label = w2PsafeIdentifier($field['permissions_item_label']);
    $column = w2PsafeIdentifier($field['permissions_item_field']);
    if ('' === $table || '' === $label || '' === $column) {
        return null;
    }
    $q = new w2p_Database_Query;
    $q->addTable($table);
    $q->addQuery($label);
    $q->addWhereEquals($column, (int) $row['item_id']);
    $item = $q->loadResult();

    return $item;
}

/**
 * A user's preferences, name => value.
 *
 * @param mixed $user_id
 *
 * @return array
 */
function getPreferences($user_id)
{
    $q = new w2p_Database_Query;
    $q->addTable('user_preferences');
    $q->addQuery('pref_name, pref_value');
    $q->addWhere('pref_user = ' . (int) $user_id);
    $prefs = $q->loadHashList();

    return $prefs;
}

/**
 * The contacts of a task.
 *
 * @param mixed $obj
 *
 * @return ADORecordSet|false
 */
function getTaskLogContacts($obj)
{
    $q = new w2p_Database_Query();
    $q->addTable('task_contacts', 'tc');
    $q->addJoin('contacts', 'c', 'c.contact_id = tc.contact_id', 'inner');
    $q->addWhere('tc.task_id = ' . (int) $obj->task_id);
    $q->addQuery('tc.contact_id');
    $q->addQuery('c.contact_first_name, c.contact_last_name');
    $req = & $q->exec();

    return $req;
}

/**
 * The contacts of a task's project.
 *
 * @param mixed $obj
 *
 * @return ADORecordSet|false
 */
function getContactsfromProjects($obj)
{
    $q = new w2p_Database_Query();
    $q->addTable('project_contacts', 'pc');
    $q->addJoin('contacts', 'c', 'c.contact_id = pc.contact_id', 'inner');
    $q->addWhere('pc.project_id = ' . (int) $obj->task_project);
    $q->addQuery('pc.contact_id');
    $q->addQuery('c.contact_first_name, c.contact_last_name');
    $req = & $q->exec();

    return $req;
}

/**
 * Tasks: the dynamic tasks of active projects, or of one project, for the
 * Gantt chart.
 *
 * @param mixed $project_id
 * @param mixed $AppUI
 *
 * @return array<mixed>
 */
function __extract_from_tasks_viewgantt($project_id, $AppUI)
{
    $q = new w2p_Database_Query;
    $q->addTable('tasks', 't');
    $q->addJoin('projects', 'p', 'p.project_id = t.task_project');
    $q->addQuery('t.task_id, task_parent, task_name, task_start_date, task_end_date'
    . ', task_duration, task_duration_type, task_priority, task_percent_complete'
    . ', task_order, task_project, task_milestone, project_name, task_dynamic');

    $q->addWhere('project_status != 7 AND task_dynamic = 1');
    if ($project_id) {
        $q->addWhere('task_project = ' . (int) $project_id);
    }
    $task = new CTask;
    $q = $task->setAllowedSQL($AppUI->user_id, $q);
    $proTasks = $q->loadHashList('task_id');

    return $proTasks;
}

/**
 * My Tasks to Do: the user's open tasks, with the filters chosen.
 *
 * @param mixed $user_id
 * @param mixed $showArcProjs
 * @param mixed $showLowTasks
 * @param mixed $showInProgress
 * @param mixed $showHoldProjs
 * @param mixed $showDynTasks
 * @param mixed $showPinned
 * @param mixed $showEmptyDate
 * @param mixed $task_type
 * @param mixed $allowedTasks
 * @param mixed $allowedProjects
 *
 * @return array
 */
function __extract_from_todo($user_id, $showArcProjs, $showLowTasks, $showInProgress, $showHoldProjs, $showDynTasks, $showPinned, $showEmptyDate, $task_type, $allowedTasks, $allowedProjects)
{
// query my sub-tasks (ignoring task parents)

    $q = new w2p_Database_Query;
    $q->addQuery('distinct(ta.task_id), ta.*, ta.task_start_date as task_start_datetime, ta.task_end_date as task_end_datetime');
    $q->addQuery('project_name, pr.project_id, project_color_identifier');
    $q->addQuery('tp.task_pinned');
    $q->addQuery('ut.user_task_priority');
    $dateDiffString = $q->dbfnDateDiff('ta.task_end_date', $q->dbfnNow()) . ' AS task_due_in';
    $q->addQuery($dateDiffString);

    $q->addTable('projects', 'pr');
    $q->addTable('tasks', 'ta');
    $q->addTable('user_tasks', 'ut');
    $q->leftJoin('user_task_pin', 'tp', 'tp.task_id = ta.task_id and tp.user_id = ' . (int) $user_id);

    $q->addWhere('ut.task_id = ta.task_id');
    $q->addWhere('ut.user_id = ' . (int) $user_id);
    $q->addWhere('( ta.task_percent_complete < 100 or ta.task_percent_complete is null)');

    $q->addWhere('ta.task_status = 0');
    $q->addWhere('pr.project_id = ta.task_project');
    if (!$showArcProjs) {
        $q->addWhere('project_active = 1');
        if (($template_status = w2PgetConfig('template_projects_status_id')) != '') {
            $q->addWhere('project_status <> ' . (int) $template_status);
        }
    }
    if (!$showLowTasks) {
        $q->addWhere('task_priority >= 0');
    }
    if ($showInProgress) {
        $q->addWhere('project_status = 3');
    }
    if (!$showHoldProjs) {
        if (($on_hold_status = w2PgetConfig('on_hold_projects_status_id')) != '') {
            $q->addWhere('project_status <> ' . (int) $on_hold_status);
        }
    }
    if (!$showDynTasks) {
        $q->addWhere('task_dynamic <> 1');
    }
    if ($showPinned) {
        $q->addWhere('task_pinned = 1');
    }
    if (!$showEmptyDate) {
        $q->addWhere('ta.task_start_date IS NOT NULL');
    }
    if ($task_type != '') {
        $q->addWhere('ta.task_type = ' . (int) $task_type);
    }

    if (count($allowedTasks)) {
        $q->addWhere($allowedTasks);
    }

    if (count($allowedProjects)) {
        $q->addWhere($allowedProjects);
    }

    $q->addOrder('task_end_date, task_start_date, task_priority');
    $tasks = $q->loadList();

    return $tasks;
}

/**
 * Tasks per User report: the tasks of active projects, by user, project,
 * company and period.
 *
 * @param mixed $use_period
 * @param mixed $ss
 * @param mixed $se
 * @param mixed $log_userfilter
 * @param mixed $project_id
 * @param mixed $company_id
 * @param mixed $proj
 * @param mixed $AppUI
 * @param string $all_proj_status 'off': only projects in progress (status 3); otherwise every project but templates
 *
 * @return mixed
 */
function __extract_from_tasksperuser($use_period, $ss, $se, $log_userfilter, $project_id, $company_id, $proj, $AppUI, $all_proj_status='on')
{
    $q = new w2p_Database_Query;
    $q->addTable('tasks', 't');
    $q->addQuery('t.*');
    $q->addJoin('projects', 'pr', 'pr.project_id = t.task_project', 'inner');
    $q->addWhere('pr.project_active = 1');
    if ('off'==$all_proj_status) {
		 $q->addWhere('pr.project_status = 3 ');
		}
		else {
			
		  if (($template_status = w2PgetConfig('template_projects_status_id')) != '') {
        $q->addWhere('pr.project_status <> ' . (int) $template_status);
    }
	}

    $ss = w2PsqlDateTime($q, $ss);
    $se = w2PsqlDateTime($q, $se);
    if ('on' == $use_period && '' !== $ss && '' !== $se) {
        $q->addWhere('(( task_start_date >= ' . $ss . ' AND task_start_date <= ' . $se . ' ) OR ' . '  ( task_end_date <= ' . $se . ' AND task_end_date >= ' . $ss . ' ))');
    }
    $q->addWhere('(task_percent_complete < 100)');

    $q->addJoin('user_tasks', 'ut', 'ut.task_id = t.task_id');
    if ($log_userfilter > -1) {
        $q->addWhere('ut.user_id = ' . (int) $log_userfilter);
    }

    // "All" reaches here as 'all' or, cast to int by the page, as 0. Filter
    // only on a real id: on PHP 8, 0 != 'all' is true, which made the
    // report look for project 0 and company 0 and come back empty.
    if ((int) $project_id > 0) {
        $q->addWhere('t.task_project = ' . (int) $project_id);
    }

    if ((int) $company_id > 0) {
        $q->addWhere('pr.project_company = ' . (int) $company_id);
    }

    $q->addOrder('task_project');
    $q->addOrder('task_end_date');
    $q->addOrder('task_start_date');
    $q = $proj->setAllowedSQL($AppUI->user_id, $q, null, 'pr');

    $task_list_hash = $q->loadHashList('task_id');

    return $task_list_hash;
}

/**
 * Tasks: the subquery counting a task's children.
 *
 * @return string
 */
function __extract_from_tasks1()
{
//subquery the parent state
    $sq = new w2p_Database_Query;
    $sq->addTable('tasks', 'stasks');
    $sq->addQuery('COUNT(stasks.task_id)');
    $sq->addWhere('stasks.task_id <> tasks.task_id AND stasks.task_parent = tasks.task_id');
    $subquery = $sq->prepare();

    return $subquery;
}

/**
 * The tasks of a project, or the user's, task id => name.
 *
 * @param mixed $userFilter
 * @param mixed $AppUI
 * @param mixed $proj
 *
 * @return array
 */
function __extract_from_listtasks($userFilter, $AppUI, $proj)
{
    $q = new w2p_Database_Query();
    $q->addQuery('t.task_id, t.task_name');
    $q->addTable('tasks', 't');

    if ($userFilter) {
        $q->addJoin('user_tasks', 'ut', 'ut.task_id = t.task_id');
        $q->addWhere('ut.user_id = ' . (int) $AppUI->user_id);
    }
    if ($proj != 0) {
        $q->addWhere('task_project = ' . (int) $proj);
    }
    $tasks = $q->loadList();

    return $tasks;
}

/**
 * My Tasks to Do: marks the selected tasks complete, deletes them or sets
 * their priority.
 *
 * @param mixed $selected
 * @param mixed $task_priority
 *
 * @return void
 */
function __extract_from_tasks_todo($selected, $task_priority)
{
    $q = new w2p_Database_Query;
    foreach ($selected as $key => $val) {
        if ($task_priority == 'c') {
            // mark task as completed
            $q->addTable('tasks');
            $q->addUpdate('task_percent_complete', '100');
            $q->addWhere('task_id=' . (int) $val);
        } else {
            if ($task_priority == 'd') {
                // delete task
                $q->setDelete('tasks');
                $q->addWhere('task_id=' . (int) $val);
            } else
                if ($task_priority > -2 && $task_priority < 2) {
                    // set priority
                    $q->addTable('tasks');
                    $q->addUpdate('task_priority', $task_priority);
                    $q->addWhere('task_id=' . (int) $val);
                }
        }
        $q->exec();
        echo (new w2p_Database_Connection($GLOBALS['db']))->failureDescription('tasks', (int) $val);
        $q->clear();
    }
}

/**
 * System Lookup Values: the system keys, id => name.
 *
 * @return array<mixed>
 */
function __extract_from_syskeys_index1()
{
// pull all the key types
    $q = new w2p_Database_Query;
    $q->addTable('syskeys');
    $q->addQuery('syskey_id,syskey_name');
    $q->addOrder('syskey_name');
    $keys = arrayMerge(array(0 => '- Select Type -'), $q->loadHashList());

    return $keys;
}

/**
 * System Lookup Values: the titles, with their keys.
 *
 * @return array
 */
function __extract_from_syskeys_index2()
{
    $q = new w2p_Database_Query;
    $q->addTable('syskeys');
    $q->addTable('sysvals');
    $q->addQuery('DISTINCT sysval_title, sysval_key_id, syskeys.*');
    $q->addWhere('sysval_key_id = syskey_id');
    $q->addOrder('sysval_title');

    return $q->loadList();
}

/**
 * System Lookup Values: the values, with their keys' separators.
 *
 * @return array
 */
function __extract_from_syskeys_index3()
{
    $q = new w2p_Database_Query;
    $q->addTable('sysvals');
    $q->addTable('syskeys');
    $q->addQuery('sysval_title, sysval_value_id, sysval_value, syskey_sep1, syskey_sep2');
    $q->addWhere('sysval_key_id = syskey_id');
    $q->addOrder('sysval_title');
    $q->addOrder('sysval_id');
    $vals = $q->loadList();

    return $vals;
}

/**
 * System Keys: the keys.
 *
 * @return array
 */
function __extract_from_syskeys_syskey()
{
    $q = new w2p_Database_Query;
    $q->addTable('syskeys');
    $q->addQuery('*');
    $q->addOrder('syskey_name');
    $keys = $q->loadList();

    return $keys;
}

/**
 * System Configuration: turns every checkbox setting off before the posted
 * ones are saved.
 *
 * @return void
 */
function __extract_from_systemconfig_aed()
{
// set all checkboxes to false
// overwrite the true/enabled/checked checkboxes later
    $q = new w2p_Database_Query;
    $q->addTable('config');
    $q->addUpdate('config_value', 'false');
    $q->addWhere("config_type = 'checkbox'");
    $q->loadResult();
}

/**
 * Modules: the modules, in menu order, without the hidden ones.
 *
 * @param mixed $hidden_modules
 *
 * @return array
 */
function __extract_from_modules_index($hidden_modules)
{
    $q = new w2p_Database_Query;
    $q->addQuery('*');
    $q->addTable('modules');
    foreach ($hidden_modules as $no_show) {
        $q->addWhere('mod_directory <> ' . $q->quote((string) $no_show));
    }
    $q->addOrder('mod_ui_order');
    $modules = $q->loadList();

    return $modules;
}

/**
 * Role permissions: the label of the record a permission is on.
 *
 * @param mixed $module
 * @param mixed $mod_data
 *
 * @return mixed
 */
function __extract_from_role_perms($module, $mod_data)
{
    $table = w2PsafeIdentifier($module['permissions_item_table']);
    $label = w2PsafeIdentifier($module['permissions_item_label']);
    $column = w2PsafeIdentifier($module['permissions_item_field']);
    if ('' === $table || '' === $label || '' === $column) {
        return null;
    }
    $q = new w2p_Database_Query();
    $q->addTable($table);
    $q->addQuery($label);
    $q->addWhereEquals($column, (int) $mod_data['name']);
    $data = $q->loadResult();
    $q->clear();

    return $data;
}

/**
 * Task form: the tasks a task depends on, id => name.
 *
 * @param mixed $deps
 *
 * @return array<mixed>
 */
function __extract_from_ae_depend1($deps)
{
    $q = new w2p_Database_Query;
    $q->addTable('tasks');
    $q->addQuery('task_id, task_name');
    $q->addWhere('task_id IN (' . implode(',', array_map('intval', explode(',', (string) $deps))) . ')');
    $taskDep = $q->loadHashList();

    return $taskDep;
}

/**
 * Task form: the tasks that depend on the task, id => name.
 *
 * @param mixed $task_id
 *
 * @return array<mixed>
 */
function __extract_from_ae_depend2($task_id)
{
    if (0 == (int) $task_id)
    {
        return array();
    }

    $q = new w2p_Database_Query;
    $q->addTable('tasks', 't');
    $q->addTable('task_dependencies', 'td');
    $q->addQuery('t.task_id, t.task_name');
    $q->addWhere('td.dependencies_task_id = ' . (int) $task_id);
    $q->addWhere('t.task_id = td.dependencies_req_task_id');
    $taskDep = $q->loadHashList();

    return $taskDep;
}

/**
 * My Tasks Gantt: the user's tasks, with the filters chosen.
 *
 * @param mixed $user_id
 * @param mixed $showArcProjs
 * @param mixed $showLowTasks
 * @param mixed $showHoldProjs
 * @param mixed $showDynTasks
 * @param mixed $showPinned
 * @param mixed $task
 * @param mixed $AppUI
 *
 * @return array
 */
function __extract_from_tasks_gantt1($user_id, $showArcProjs, $showLowTasks, $showHoldProjs, $showDynTasks, $showPinned, $task, $AppUI)
{
    $q = new w2p_Database_Query;
    $q->addQuery('t.*');
    $q->addQuery('project_name, project_id, project_color_identifier');
    $q->addQuery('tp.task_pinned');
    $q->addTable('tasks', 't');
    $q->innerJoin('projects', 'pr', 'pr.project_id = t.task_project');
    $q->innerJoin('user_tasks', 'ut', 'ut.task_id = t.task_id AND ut.user_id = ' . (int) $user_id);
    $q->leftJoin('user_task_pin', 'tp', 'tp.task_id = t.task_id and tp.user_id = ' . (int) $user_id);
    $q->addWhere('(t.task_percent_complete < 100 OR t.task_percent_complete IS NULL)');
    $q->addWhere('t.task_status = 0');
    if (!$showArcProjs) {
        $q->addWhere('pr.project_active = 1');
        if (($template_status = w2PgetConfig('template_projects_status_id')) != '') {
            $q->addWhere('pr.project_status <> ' . (int) $template_status);
        }
    }
    if (!$showLowTasks) {
        $q->addWhere('task_priority >= 0');
    }
    if (!$showHoldProjs) {
        $q->addWhere('project_active = 1');
    }
    if (!$showDynTasks) {
        $q->addWhere('task_dynamic <> 1');
    }
    if ($showPinned) {
        $q->addWhere('task_pinned = 1');
    }

    $q->addGroup('t.task_id');
    $q->addOrder('t.task_start_date, t.task_end_date, t.task_priority');
    // get any specifically denied tasks
    $q = $task->setAllowedSQL($AppUI->user_id, $q, 't.task_id');
    $proTasks = $q->loadHashList('task_id');

    return $proTasks;
}

/**
 * Project Gantt: the project's tasks, with the filters chosen.
 *
 * @param mixed $showNoMilestones
 * @param mixed $showMilestonesOnly
 * @param mixed $ganttTaskFilter
 * @param mixed $where
 * @param mixed $project_id
 * @param mixed $f
 * @param mixed $AppUI
 * @param mixed $task
 *
 * @return array
 */
function __extract_from_tasks_gantt2($showNoMilestones, $showMilestonesOnly, $ganttTaskFilter, $where, $project_id, $f, $AppUI, $task)
{
// pull tasks
    $q = new w2p_Database_Query;
    $q->addTable('tasks', 't');
    $q->addQuery('t.task_id, task_parent, task_name, task_start_date, task_end_date,' .
    ' task_duration, task_duration_type, task_priority, task_percent_complete,' .
    ' task_hours_worked, task_order, task_project, task_milestone, task_access,' .
    ' task_owner, project_name, project_color_identifier, task_dynamic');
    $q->addJoin('projects', 'p', 'project_id = t.task_project', 'inner');

    // don't add milestones if box is checked//////////////////////////////////////////////////////////
    if ($showNoMilestones) {
        $q->addWhere('task_milestone != 1');
    }
    if ($showMilestonesOnly) {
        $q->addWhere('task_milestone = 1');
    }
    if ($ganttTaskFilter) {
        $q->addWhere($where);
    }
    if ($project_id) {
        $q->addWhere('task_project = ' . (int) $project_id);
    }

    switch ($f) {
        case 'all':
            $q->addWhere('task_status > -1');
            break;
        case 'myproj':
            $q->addWhere('task_status > -1');
            $q->addWhere('project_owner = ' . (int) $AppUI->user_id);
            break;
        case 'mycomp':
            $q->addWhere('task_status > -1');
            $q->addWhere('project_company = ' . (int) $AppUI->user_company);
            break;
        case 'myinact':
            $q->innerJoin('user_tasks', 'ut', 'ut.task_id = t.task_id');
            $q->addWhere('task_project = p.project_id');
            $q->addWhere('ut.user_id = ' . (int) $AppUI->user_id);
            break;
        default:
            $q->innerJoin('user_tasks', 'ut', 'ut.task_id = t.task_id');
            $q->addWhere('task_status > -1');
            $q->addWhere('task_project = p.project_id');
            $q->addWhere('ut.user_id = ' . (int) $AppUI->user_id);
            break;
    }
    $q->addOrder('t.task_start_date, t.task_end_date, t.task_priority');
    // get any specifically denied tasks

    $q = $task->setAllowedSQL($AppUI->user_id, $q, 't.task_id');
    $proTasks = $q->loadHashList('task_id');

    return $proTasks;
}

/**
 * Projects Gantt: the users in the department.
 *
 * @param mixed $department
 *
 * @return array
 */
function __extract_from_projects_gantt($department)
{
    $q = new w2p_Database_Query;
    $q->addTable('users');
    $q->addQuery('user_id');
    $q->addJoin('contacts', 'c', 'c.contact_id = user_contact', 'inner');
    $q->addWhere('c.contact_department = ' . (int) $department);
    $owner_ids = $q->loadColumn();

    return $owner_ids;
}

/**
 * Projects Gantt: the projects, with the filters chosen.
 *
 * @param mixed $department
 * @param mixed $addPwOiD
 * @param mixed $project_type
 * @param mixed $owner
 * @param mixed $statusFilter
 * @param mixed $company_id
 * @param mixed $owner_ids
 * @param mixed $showInactive
 * @param mixed $AppUI
 * @param mixed $pjobj
 *
 * @return mixed
 */
function __extract_from_projects_gantt2($department, $addPwOiD, $project_type, $owner, $statusFilter, $company_id, $owner_ids, $showInactive, $AppUI, $pjobj)
{
// pull valid projects and their percent complete information
    $q = new w2p_Database_Query;
    $q->addTable('projects', 'pr');
    $q->addQuery('DISTINCT pr.project_id, project_color_identifier, project_name, project_start_date, project_end_date,
                max(t1.task_end_date) AS project_actual_end_date, project_percent_complete,
                project_status, project_active');
    $q->addJoin('tasks', 't1', 'pr.project_id = t1.task_project');
    $q->addJoin('companies', 'c1', 'pr.project_company = c1.company_id');
    if ($department > 0 && !$addPwOiD) {
        $q->addWhere('project_departments.department_id = ' . (int) $department);
    }
    if ($project_type > -1) {
        $q->addWhere('pr.project_type = ' . (int) $project_type);
    }
    if ($owner > 0) {
        $q->addWhere('pr.project_owner = ' . (int) $owner);
    }
    if ($statusFilter > -1) {
        $q->addWhere('pr.project_status = ' . (int) $statusFilter);
    }
    if (!($department > 0) && $company_id > 0 && !$addPwOiD) {
        $q->addWhere('pr.project_company = ' . (int) $company_id);
    }
// Show Projects where the Project Owner is in the given department
    if ($addPwOiD && !empty($owner_ids)) {
        $q->addWhere('pr.project_owner IN (' . implode(',', array_map('intval', $owner_ids)) . ')');
    }

    if ($showInactive != '1') {
        $q->addWhere('pr.project_active = 1');
        if (($template_status = w2PgetConfig('template_projects_status_id')) != '') {
            $q->addWhere('pr.project_status <> ' . (int) $template_status);
        }
    }
    $q = $pjobj->setAllowedSQL($AppUI->user_id, $q, null, 'pr');
    $q->addGroup('pr.project_id');
    $q->addOrder('pr.project_name, project_actual_end_date DESC');

    $projects = $q->loadList();

    return $projects;
}

/**
 * Subprojects Gantt: the projects in the project's tree.
 *
 * @param mixed $department
 * @param mixed $company_id
 * @param mixed $original_project_id
 * @param mixed $pjobj
 * @param mixed $AppUI
 *
 * @return array
 */
function __extract_from_subprojects_gantt($department, $company_id, $original_project_id, $pjobj, $AppUI)
{
// pull valid projects and their percent complete information
// GJB: Note that we have to special case duration type 24 and this refers to the hours in a day, NOT 24 hours

    $q = new w2p_Database_Query;
    $q->addTable('projects', 'pr');
    $q->addQuery('DISTINCT pr.project_id, project_color_identifier, project_name, project_start_date, project_end_date,
                max(t1.task_end_date) AS project_actual_end_date, project_percent_complete, project_status, project_active');
    $q->addJoin('tasks', 't1', 'pr.project_id = t1.task_project');
    $q->addJoin('companies', 'c1', 'pr.project_company = c1.company_id');
    if ($department > 0) {
        $q->addWhere('project_departments.department_id = ' . (int) $department);
    }

    if (!($department > 0) && $company_id != 0) {
        $q->addWhere('project_company = ' . (int) $company_id);
    }

    $q->addWhere('project_original_parent = ' . (int) $original_project_id);

    $q = $pjobj->setAllowedSQL($AppUI->user_id, $q, null, 'pr');
    $q->addGroup('pr.project_id');
    $q->addOrder('project_start_date, project_end_date, project_name');

    $projects = $q->loadHashList('project_id');

    return $projects;
}

/**
 * Subprojects Gantt: the tasks of a project in the tree.
 *
 * @param mixed $original_project_id
 * @param mixed $task
 * @param mixed $AppUI
 *
 * @return array
 */
function __extract_from_subprojects_gantt2($original_project_id, $task, $AppUI)
{
// insert tasks into Gantt Chart
    // select for tasks for each project
    // pull tasks
    $q = new w2p_Database_Query;
    $q->addTable('tasks', 't');
    $q->addQuery('t.task_id, task_parent, task_name, task_start_date, task_end_date, task_duration, task_duration_type, task_priority, task_percent_complete, task_order, task_project, task_milestone, project_id, project_name, task_dynamic');
    $q->addJoin('projects', 'p', 'project_id = t.task_project');
    $q->addOrder('project_id, task_start_date');
    $q->addWhere('project_original_parent = ' . (int) $original_project_id);
    $q = $task->setAllowedSQL($AppUI->user_id, $q);
    $proTasks = $q->loadHashList('task_id');

    return $proTasks;
}

/**
 * Project Designer: the user's view options.
 *
 * @param mixed $AppUI
 *
 * @return array
 */
function __extract_from_projectdesigner1($AppUI)
{
//Lets load the users panel viewing options
    $q = new w2p_Database_Query;
    $q->addTable('project_designer_options', 'pdo');
    $q->addQuery('pdo.*');
    $q->addWhere('pdo.pd_option_user = ' . (int) $AppUI->user_id);
    $view_options = $q->loadList();

    return $view_options;
}

/**
 * Project Designer: the company of each project, project id => company name.
 *
 * @return array
 */
function __extract_from_projectdesigner2()
{
    $q = new w2p_Database_Query;
    $q->addTable('projects');
    $q->addQuery('projects.project_id, company_name');
    $q->addJoin('companies', 'co', 'co.company_id = project_company');
    $idx_companies = $q->loadHashList();

    return $idx_companies;
}


/**
 * Users: the user's last sign-in.
 *
 * @param mixed $row
 *
 * @return array
 */
function __extract_from_vw_usr($row)
{
    $q = new w2p_Database_Query;
    $q->addTable('user_access_log', 'ual');
    $q->addQuery('user_access_log_id, ( unix_timestamp( \'' . $q->dbfnNowWithTZ() . '\' ) - unix_timestamp( date_time_in ) ) / 3600 as 		hours');
    $q->addQuery('( unix_timestamp( \'' . $q->dbfnNowWithTZ() . '\' ) - unix_timestamp( date_time_last_action ) ) / 3600 as idle');
    // an open login has no date_time_out (see migration 067)
    $q->addQuery('date_time_out IS NULL as online');
    $q->addWhere('user_id = ' . (int) $row['user_id']);
    $q->addOrder('user_access_log_id DESC');
    $q->setLimit(1);
    $user_logs = $q->loadList();

    return $user_logs;
}

/**
 * Users list: each user's latest login, as __extract_from_vw_usr() gives it
 *   for one user (a list of none or one row), for all the users in two
 *   queries: user id => list.
 *
 * @param list<int> $userIds
 *
 * @return array<int, list<array<string, mixed>>>
 */
function __extract_from_vw_usr_last_logins(array $userIds): array
{
    $logins = array_fill_keys(array_map('intval', $userIds), array());
    if (array() === $logins) {
        return $logins;
    }
    // Each user's newest row, as ORDER BY user_access_log_id DESC LIMIT 1.
    $q = new w2p_Database_Query;
    $q->addTable('user_access_log', 'ual');
    $q->addQuery('MAX(user_access_log_id)');
    $q->addWhereIn('user_id', array_keys($logins));
    $q->addGroup('user_id');
    $newest = array_map('intval', $q->loadColumn());
    if (array() === $newest) {
        return $logins;
    }

    $q = new w2p_Database_Query;
    $q->addTable('user_access_log', 'ual');
    $q->addQuery('ual.user_id, user_access_log_id, ( unix_timestamp( \'' . $q->dbfnNowWithTZ() . '\' ) - unix_timestamp( date_time_in ) ) / 3600 as 		hours');
    $q->addQuery('( unix_timestamp( \'' . $q->dbfnNowWithTZ() . '\' ) - unix_timestamp( date_time_last_action ) ) / 3600 as idle');
    // an open login has no date_time_out (see migration 067)
    $q->addQuery('date_time_out IS NULL as online');
    $q->addWhereIn('user_access_log_id', $newest);
    foreach ($q->loadList() as $row) {
        $userId = (int) $row['user_id'];
        unset($row['user_id']);
        $logins[$userId] = array($row);
    }

    return $logins;
}

/**
 * User permissions: the label of the record a permission is on.
 *
 * @param mixed $module
 * @param mixed $mod_data
 *
 * @return mixed
 */
function __extract_from_vw_usr_perms($module, $mod_data)
{
    $table = w2PsafeIdentifier($module['permissions_item_table']);
    $label = w2PsafeIdentifier($module['permissions_item_label']);
    $column = w2PsafeIdentifier($module['permissions_item_field']);
    if ('' === $table || '' === $label || '' === $column) {
        return null;
    }
    $q = new w2p_Database_Query();
    $q->addTable($table);
    $q->addQuery($label);
    $q->addWhereEquals($column, (int) $mod_data['value']);
    $data = $q->loadResult();

    return $data;
}

/**
 * Users: the sessions signed in now.
 *
 * @param mixed $orderby
 *
 * @return array
 */
function __extract_from_vw_usr_sessions($orderby)
{
    $q = new w2p_Database_Query;
    $q->addTable('sessions', 's');
    $q->addQuery('DISTINCT(session_id), user_access_log_id, u.user_id, u.user_id as u_user_id,
    user_username, contact_last_name, contact_display_name, contact_first_name,
    company_name, contact_company, date_time_in, user_ip');

    $q->addJoin('user_access_log', 'ual', 'session_user = user_access_log_id');
    $q->addJoin('users', 'u', 'ual.user_id = u.user_id');
    $q->addJoin('contacts', 'con', 'u.user_contact = contact_id');
    $q->addJoin('companies', 'com', 'contact_company = company_id');
    $q->addOrder($orderby);
    $rows = $q->loadList();

    return $rows;
}

/**
 * Forums: who wrote the message.
 *
 * @param mixed $row
 *
 * @return array
 */
function __extract_from_forums_view_messages($row)
{
    $q = new w2p_Database_Query;
    $q->addTable('forum_messages');
    $q->addTable('users');
    $q->addQuery('DISTINCT contact_first_name, contact_last_name, contact_display_name as contact_name, user_username, contact_email');
    $q->addJoin('contacts', 'con', 'contact_id = user_contact', 'inner');
    $q->addWhere('users.user_id = ' . (int) $row['message_editor']);
    $editor = $q->loadList();

    return $editor;
}

/**
 * Now we need to update the forum visits with the new messages so they don't show again.
 *
 * @param mixed $AppUI
 * @param mixed $forum_id
 * @param mixed $msg_id
 * @param mixed $date
 *
 * @return void
 */
function __extract_from_forums_view_messages2($AppUI, $forum_id, $msg_id, $date)
{
    $q = new w2p_Database_Query;
    $q->addTable('forum_visits');
    $q->addInsert('visit_user', $AppUI->user_id);
    $q->addInsert('visit_forum', $forum_id);
    $q->addInsert('visit_message', $msg_id);
    $q->addInsert('visit_datetime', $date->getDate());
    $q->exec();
}

/**
 * Forums: the forum's topics, with reply counts, with the filter chosen.
 *
 * @param mixed $AppUI
 * @param mixed $forum_id
 * @param mixed $f
 * @param mixed $orderby
 * @param mixed $orderdir
 *
 * @return array
 */
function __extract_from_forums_view_topics($AppUI, $forum_id, $f, $orderby, $orderdir)
{
//Pull All Messages
    $q = new w2p_Database_Query;
    $q->addTable('forum_messages', 'fm1');
    $q->addQuery('fm1.*, u.*, fm1.message_title as message_name, fm1.message_forum as forum_id');
    $q->addQuery('COUNT(distinct fm2.message_id) AS replies');
    $q->addQuery('MAX(fm2.message_datetime) AS latest_reply');
    $q->addQuery('user_username, contact_first_name, contact_last_name, contact_display_name as contact_name, watch_user');
    $q->addQuery('count(distinct v1.visit_message) as reply_visits');
    $q->addQuery('v1.visit_user');
    $q->leftJoin('users', 'u', 'fm1.message_author = u.user_id');
    $q->leftJoin('contacts', 'con', 'contact_id = user_contact');
    $q->leftJoin('forum_messages', 'fm2', 'fm1.message_id = fm2.message_parent');
    $q->leftJoin('forum_watch', 'fw', 'watch_user = ' . (int) $AppUI->user_id . ' AND watch_topic = fm1.message_id');
    $q->leftJoin('forum_visits', 'v1', 'v1.visit_user = ' . (int) $AppUI->user_id . ' AND v1.visit_message = fm1.message_id');
    $q->addWhere('fm1.message_forum = ' . (int) $forum_id);
    $q->addWhere('fm1.message_parent < 1');

    switch ($f) {
        case 1:
            $q->addWhere('watch_user IS NOT NULL');
            break;
        case 2:
            $q->addWhere('(NOW() < DATE_ADD(fm2.message_datetime, INTERVAL 30 DAY) OR NOW() < DATE_ADD(fm1.message_datetime, INTERVAL 30 DAY))');
            break;
    }
    $q->addGroup('fm1.message_id, fm1.message_parent');
    $q->addOrder(w2PsafeOrderBy($orderby, 'latest_reply') . ' ' . ('asc' === strtolower((string) $orderdir) ? 'ASC' : 'DESC'));
    $items = $q->loadList();

    return $items;
}

/**
 * Tasks: the task's assignees.
 *
 * @param mixed $row
 *
 * @return array
 */
function __extract_from_tasks2($row)
{
    $q = new w2p_Database_Query;
    $q->addQuery('ut.user_id,	u.user_username, ut.user_task_priority');
    $q->addQuery('ut.perc_assignment');
    $q->addQuery('contact_display_name AS assignee, contact_email');
    $q->addTable('user_tasks', 'ut');
    $q->addJoin('users', 'u', 'u.user_id = ut.user_id', 'inner');
    $q->addJoin('contacts', 'c', 'u.user_contact = c.contact_id', 'inner');
    $q->addWhere('ut.task_id = ' . (int) $row['task_id']);
    $q->addOrder('perc_assignment desc, contact_first_name, contact_last_name');
    $assigned_users = $q->loadList();

    return $assigned_users;
}

/**
 * The company of each project, project id => company name.
 *
 * @return array
 */
function __extract_from_vw_actions()
{
    $q = new w2p_Database_Query;
    $q->addTable('projects');
    $q->addQuery('projects.project_id, company_name');
    $q->addJoin('companies', 'co', 'co.company_id = project_company');

    return $q->loadHashList();
}

/**
 * Tasks: adds the filter chosen (mine, finished in 7 days, unassigned and so
 * on) to the task list's query.
 *
 * @param mixed $f
 * @param mixed $q
 * @param mixed $user_id
 * @param mixed $task_id
 * @param mixed $AppUI
 *
 * @return string
 */
function __extract_from_tasks3($f, $q, $user_id, $task_id, $AppUI)
{
    $f = (($f) ? $f : '');
    if ($task_id) {
        //if we are on a task context make sure we show ALL the children tasks
        $f = 'deepchildren';
    }

    switch ($f) {
        case 'myfinished7days':
            $q->addWhere('ut.user_id = ' . (int) $user_id);
        case 'allfinished7days':
            $q->addTable('user_tasks');
            $q->addWhere('user_tasks.user_id = ' . (int) $user_id);
            $q->addWhere('user_tasks.task_id = tasks.task_id');

            $q->addWhere('task_percent_complete = 100');
            //TODO: use date class to construct date.
            $q->addWhere('task_end_date >= \'' . date('Y-m-d 00:00:00', mktime(0, 0, 0, date('m'), date('d') - 7, date('Y'))) . '\'');
            break;
        case 'children':
            $q->addWhere('task_parent = ' . (int) $task_id);
            $q->addWhere('tasks.task_id <> ' . (int) $task_id);
            break;
        case 'deepchildren':
            $taskobj = new CTask;
            $taskobj->load((int) $task_id);
            $deepchildren = $taskobj->getDeepChildren();
            $q->addWhere('tasks.task_id IN (' . (implode(',', array_map('intval', $deepchildren)) ?: '0') . ')');
            $q->addWhere('tasks.task_id <> ' . (int) $task_id);
            break;
        case 'myproj':
            $q->addWhere('project_owner = ' . (int) $user_id);
            break;
        case 'mycomp':
            if (!$AppUI->user_company) {
                $AppUI->user_company = 0;
            }
            $q->addWhere('project_company = ' . (int) $AppUI->user_company);
            break;
        case 'myunfinished':
            $q->addTable('user_tasks');
            $q->addWhere('user_tasks.user_id = ' . (int) $user_id);
            $q->addWhere('user_tasks.task_id = tasks.task_id');
            $q->addWhere('(task_percent_complete < 100 OR task_end_date IS NULL)');
            break;
        case 'allunfinished':
            $q->addWhere('(task_percent_complete < 100 OR task_end_date IS NULL)');
            break;
        case 'unassigned':
            $q->leftJoin('user_tasks', 'ut_empty', 'tasks.task_id = ut_empty.task_id');
            $q->addWhere('ut_empty.task_id IS NULL');
            break;
        case 'taskcreated':
            $q->addWhere('task_creator = ' . (int) $user_id);
            break;
        case 'taskowned':
            $q->addWhere('task_owner = ' . (int) $user_id);
            break;
        case 'all':
            //break;
        default:
            if ($user_id) {
                $q->addTable('user_tasks');
                $q->addWhere('user_tasks.user_id = ' . (int) $user_id);
                $q->addWhere('user_tasks.task_id = tasks.task_id');
            }
            break;
    }

    return $q;
}

/**
 * Tasks: the task status the list shows, from the request or the tab.
 *
 * @param mixed $min_view
 * @param mixed $currentTabId
 * @param mixed $project_id
 * @param mixed $currentTabName
 * @param mixed $AppUI
 *
 * @return int
 */
function __extract_from_tasks($min_view, $currentTabId, $project_id, $currentTabName, $AppUI)
{
//TODO: This whole structure is hard-coded based on the TaskStatus SelectList.
    $task_status = 0;
    if ($min_view && isset($_GET['task_status'])) {
        $task_status = (int)w2PgetParam($_GET, 'task_status', null);
        return $task_status;
    } elseif ($currentTabId == 1 && $project_id) {
        $task_status = -1;
        return $task_status;
    } elseif ($currentTabId > 1 && $project_id) {
        $task_status = $currentTabId - 1;
        return $task_status;
    } elseif (!$currentTabName) {
        // If we aren't tabbed we are in the tasks list.
        $task_status = (int)$AppUI->getState('inactive');
        return $task_status;
    }
    return $task_status;
}

/**
 * Tasks: the projects the task list shows.
 *
 * @param mixed $where_list
 * @param mixed $project_id
 * @param mixed $task_id
 *
 * @return array
 */
function __extract_from_tasks4($where_list, $project_id, $task_id)
{
    $q = new w2p_Database_Query;
    $q->addTable('projects', 'p');
    $q->addQuery('company_name, p.project_id, project_color_identifier, project_name, project_percent_complete, project_task_count');
    $q->addJoin('companies', 'com', 'company_id = project_company', 'inner');
    $q->addJoin('tasks', 't1', 'p.project_id = t1.task_project', 'inner');
    $q->leftJoin('project_departments', 'project_departments', 'p.project_id = project_departments.project_id OR project_departments.project_id IS NULL');
    $q->leftJoin('departments', 'departments', 'departments.dept_id = project_departments.department_id OR dept_id IS NULL');
    $q->addWhere($where_list . (($where_list) ? ' AND ' : '') . 't1.task_id = t1.task_parent');
    $q->addGroup('p.project_id');
    if (!$project_id && !$task_id) {
        $q->addOrder('project_name');
    }
    if ($project_id > 0) {
        $q->addWhere('p.project_id = ' . (int) $project_id);
    }

    $projects = $q->loadList(-1, 'project_id');
    return $projects;
}

/**
 * Tasks: adds the task list's columns to the query.
 *
 * @param mixed $q
 * @param mixed $subquery
 */
function __extract_from_tasks5($q, $subquery)
{
    $q->addQuery('tasks.task_id, task_parent, task_name');
    $q->addQuery('task_start_date, task_end_date, task_dynamic');
    $q->addQuery('task_pinned, pin.user_id as pin_user');
    $q->addQuery('task_priority, task_percent_complete');
    $q->addQuery('task_duration, task_duration_type');
    $q->addQuery('task_project, task_represents_project');
    $q->addQuery('task_description, task_owner, task_status');
    $q->addQuery('usernames.user_username, usernames.user_id');
    $q->addQuery('count(distinct assignees.user_id) as assignee_count');
    $q->addQuery('co.contact_first_name, co.contact_last_name');
    $q->addQuery('contact_display_name AS contact_name');
    $q->addQuery('contact_display_name AS owner');
    $q->addQuery('task_milestone');
    $q->addQuery('count(distinct f.file_task) as file_count');
    $q->addQuery('task_access');
    $q->addQuery('(' . $subquery . ') AS task_nr_of_children');
    $q->addTable('tasks');

    return $q;
}

/**
 * Tasks: pins or unpins the task, from the request.
 *
 * @param mixed $AppUI
 * @param mixed $task_id
 *
 * @return void
 */
function __extract_from_tasks_pinning($AppUI, $task_id)
{
    if (isset($_GET['pin'])) {
        $pin = (int)w2PgetParam($_GET, 'pin', 0);

        $task = new CTask();
        // load the record data
        if (1 == $pin) {
            $result = $task->pinTask($AppUI->user_id, $task_id);
        }
        if (-1 == $pin) {
            $result = $task->unpinTask($AppUI->user_id, $task_id);
        }

        if (!$result) {
            $AppUI->setMsg('Pinning ', UI_MSG_ERROR, true);
        }
		$task->load($task_id);
        $AppUI->redirect('m=projects&a=view&project_id='.$task->task_project, -1);
    }
}

/**
 * Whether a task date is missing: NULL or empty (what migrations 056 and 070
 *  leave where 4.x stored a zero date) or a zero date. A missing date that
 *  reached JpGraph made the chart loop without end.
 *
 * @param mixed $date
 *
 * @return bool
 */
function __gantt_date_missing($date)
{
    $date = trim((string) $date);

    return '' === $date || 0 === strpos($date, '0000-00-00');
}

/**
 * Check if start date exists, if not try giving it the end date. If the end date does not exist then set it for
 *   today. This avoids jpgraphs internal errors that render the gantt completely useless
 *
 * @param mixed $row
 *
 * @return array
 */
function __extract_from_projects_gantt3($row)
{
    if (__gantt_date_missing($row['task_start_date'] ?? null)) {
        if (__gantt_date_missing($row['task_end_date'] ?? null)) {
            $todaydate = new w2p_Utilities_Date();
            $row['task_start_date'] = $todaydate->format(FMT_TIMESTAMP_DATE);
        } else {
            $row['task_start_date'] = $row['task_end_date'];
        }
    }
    return $row['task_start_date'];
}

/**
 * Check if end date exists, if not try giving it the start date. If the start date does not exist then set it for
 *   today. This avoids jpgraphs internal errors that render the gantt completely useless
 *
 * @param mixed $row
 *
 * @return array
 */
function __extract_from_projects_gantt4($row)
{
    if (__gantt_date_missing($row['task_end_date'] ?? null)) {
        if ($row['task_duration'] && !__gantt_date_missing($row['task_start_date'] ?? null)) {
            $date = new w2p_Utilities_Date($row['task_start_date']);
            $date->addDuration($row['task_duration'], $row['task_duration_type']);
        } else {
            $date = new w2p_Utilities_Date();
        }

        $row['task_end_date'] = $date->format(FMT_TIMESTAMP_DATE);
    }

    return $row['task_end_date'];
}

/**
 * Forum text (titles, names) for HTML output.
 *
 * Rows are a mix: plain text, and (saved by 3.2 to 5.0-rc) text whose
 * entities came back from bind(). Decoding first and escaping once shows
 * both the same way, without double-encoding "&amp;". (#533)
 *
 * @param mixed $text
 *
 * @return string
 */
function w2PforumText($text)
{
    return htmlspecialchars(html_entity_decode((string) $text, ENT_QUOTES | ENT_HTML5, 'UTF-8'), ENT_QUOTES, 'UTF-8');
}

/**
 * A forum message body for HTML output: escaped like w2PforumText(), then
 * BBCode turned into markup. HTML_BBCodeParser passes HTML through
 * untouched, so the body is never given to it unescaped. (#533)
 *
 * @param mixed $text
 * @param HTML_BBCodeParser $bbparser
 * @param bool $lineBreaks
 *
 * @return string
 */
function w2PforumBody($text, $bbparser, $lineBreaks = true)
{
    $html = $bbparser->qparse(w2PforumText($text));

    return $lineBreaks ? nl2br($html) : $html;
}

/**
 * Forums: a message in the one-column view.
 *
 * @param mixed $s
 * @param mixed $style
 * @param mixed $row
 * @param mixed $editor
 * @param mixed $AppUI
 * @param mixed $bbparser
 *
 * @return string
 */
function __extract_from_view_messages1($s, $style, $row, $editor, $AppUI, $bbparser)
{
    $s .= '<div class="border-bottom px-2 py-1 w2p-forum-message" style="' . $style . '">';
    $s .= '<a href="mailto:' . w2PforumText($row['contact_email']) . '">';
    $s .= w2PforumText($row['contact_name']) . '</a> ';
    if (sizeof($editor) > 0) {
        $s .= '<small>(' . $AppUI->_('last edited by');
        $s .= ': <a href="mailto:' . w2PforumText($editor[0]['contact_email']) . '">';
        $s .= w2PforumText($editor[0]['contact_name']) . '</a>)</small> ';
    }
    $s .= '<a name="' . (int) $row['message_id'] . '" href="javascript: void(0);" onclick="toggle(' . (int) $row['message_id'] . ')">';
    $s .= '<strong>' . w2PforumText($row['message_title']) . '</strong></a>';
    $s .= '<div class="message w2p-prose" id="' . (int) $row['message_id'] . '" style="display: none">';
    $s .= w2PforumBody($row['message_body'], $bbparser, false);
    $s .= '</div>';

    $s .= '</div>';
    return $s;
}

/**
 * Forums: a message in the two-column view.
 *
 * @param mixed $s
 * @param mixed $style
 * @param mixed $AppUI
 * @param mixed $row
 * @param mixed $df
 * @param mixed $tf
 * @param mixed $editor
 * @param mixed $side
 * @param mixed $bbparser
 * @param mixed $first
 * @param mixed $messages
 *
 * @return array
 */
function __extract_from_view_messages3($s, $style, $AppUI, $row, $df, $tf, $editor, $side, $bbparser, $first, $messages)
{
    $s .= '<div class="border-bottom px-2 py-1 w2p-forum-message" style="' . $style . '">';
    $s .= $AppUI->formatTZAwareTime($row['message_datetime'], $df . ' ' . $tf) . ' - ';
    $s .= '<a href="mailto:' . w2PforumText($row['contact_email']) . '">' . w2PforumText($row['contact_name']) . '</a>';
    if (sizeof($editor) > 0) {
        $s .= ' <small>(' . $AppUI->_('last edited by');
        $s .= ': <a href="mailto:' . w2PforumText($editor[0]['contact_email']) . '">';
        $s .= w2PforumText($editor[0]['contact_name']) . '</a>)</small>';
    }
    $s .= '<br />';
    $s .= '<a href="javascript: void(0);" onclick="toggle(' . (int) $row['message_id'] . ')">';
    $s .= '<strong>' . w2PforumText($row['message_title']) . '</strong></a>';
    $s .= '</div>';
    $side .= '<div class="message w2p-prose" id="' . (int) $row['message_id'] . '" style="display: none">';
    $side .= w2PforumBody($row['message_body'], $bbparser);
    $side .= '</div>';
    return array($s, $side);
}


/**
 * Forums: a message in the full view, with its actions.
 *
 * @param mixed $s
 * @param mixed $style
 * @param mixed $row
 * @param mixed $hideEmail
 * @param mixed $editor
 * @param mixed $AppUI
 * @param mixed $new_messages
 * @param mixed $bbparser
 * @param mixed $m
 * @param mixed $df
 * @param mixed $tf
 * @param mixed $canEdit
 * @param mixed $canAdminEdit
 * @param mixed $canDelete
 *
 * @return array
 */
function __extract_from_view_messages4($s, $style, $row, $hideEmail, $editor, $AppUI, $new_messages, $bbparser, $m, $df, $tf, $canEdit, $canAdminEdit, $canDelete)
{
    $s .= '<div class="row g-2 border-bottom py-2 mx-0 w2p-forum-message" style="' . $style . '">';

    $s .= '<div class="col-md-3 text-nowrap">';
    $s .= '<a href="?m=users&amp;a=view&amp;user_id=' . (int) $row['message_author'] . '">';
    $s .= w2PforumText($row['contact_name']);
    $s .= '</a>';
    if (!$hideEmail) {
        $s .= '&nbsp;';
        $s .= '<a href="mailto:' . w2PforumText($row['contact_email']) . '">';
        $s .= '<img src="' . w2PfindImage('email.gif') . '" alt="email" />';
        $s .= '</a>';
    }

    if (sizeof($editor) > 0) {
        $s .= '<br/>&nbsp;<br/>' . $AppUI->_('last edited by');
        $s .= ':<br/>';
        if (!$hideEmail) {
            $s .= '<a href="mailto:' . w2PforumText($editor[0]['contact_email']) . '">';
        }
        $s .= w2PforumText($editor[0]['contact_name']);
        if (!$hideEmail) {
            $s .= '</a>';
        }
    }
    if ($row['visit_user'] != $AppUI->user_id) {
        $s .= '<br />&nbsp;' . w2PshowImage('icons/stock_new_small.png');
        $new_messages[] = $row['message_id'];
    }
    $s .= '<div class="mt-2"><img src="' . w2PfindImage('icons/posticon.gif', $m) . '" alt="date posted" />' . $AppUI->formatTZAwareTime($row['message_datetime'], $df . ' ' . $tf) . '</div>';
    $s .= '</div>';
    $s .= '<div class="col-md-9">';
    $s .= '<strong>' . w2PforumText($row['message_title']) . '</strong><hr />';
    $s .= '<div class="w2p-prose">' . w2PforumBody($row['message_body'], $bbparser) . '</div>';

    $s .= '<div class="d-flex justify-content-end gap-2">';
    // Edit and delete: the message's owner (author) or an admin (System
    // edit), as CForum_Message::canEdit() and canDelete() check.
    if ($AppUI->user_id == $row['message_author'] || $canAdminEdit) {
        // edit message
        $s .= '<a href="./index.php?m=forums&amp;a=view&amp;post_message=1&amp;forum_id=' . $row['message_forum'] . '&amp;message_parent=' . $row['message_parent'] . '&amp;message_id=' . $row["message_id"] . '" title="' . $AppUI->_('Edit') . ' ' . $AppUI->_('Message') . '">';
        $s .= w2PshowImage('icons/stock_edit-16.png', '16', '16');
        $s .= '</a>';
    }
    if ($AppUI->user_id == $row['message_author'] || $canAdminEdit) {
        // delete message
        $s .= '<a href="javascript:delIt(' . $row['message_id'] . ')" title="' . $AppUI->_('delete') . '">';
        $s .= w2PshowImage('icons/stock_delete-16.png', '16', '16');
        $s .= '</a>';
    }
    $s .= '</div>';

    $s .= '</div>';
    $s .= '</div>';
    return array($s, $new_messages);
}

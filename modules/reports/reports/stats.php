<?php
/** @var w2p_Core_CAppUI $AppUI */
if (!defined('W2P_BASE_DIR')) {
	die('You should not access this file directly.');
}
// @todo    convert to template

$q = new w2p_Database_Query;
$q->addTable('projects');
$q->addQuery('*');
$q->addJoin('tasks', '', 'task_project = project_id');

if (!empty($project_id)) {
	$q->addWhere('project_id = ' . (int)$project_id);
}
$obj = new CTask();
$allowedTasks = $obj->getAllowedSQL($AppUI->user_id);
if (count($allowedTasks)) {
	$obj->getAllowedSQL($AppUI->user_id);
}
$all_tasks = $q->loadList();
$q->clear();

$q = new w2p_Database_Query();
$q->addTable('projects');
$q->addQuery('*, round(sum(task_log_hours),2) as work');
$q->addJoin('tasks', '', 'task_project = project_id');
$q->addJoin('user_tasks', '', 'user_tasks.task_id = tasks.task_id');
$q->addJoin('users', '', 'user_tasks.user_id = users.user_id');
$q->addJoin('contacts', '', 'users.user_contact = contact_id');
$q->addJoin('task_log', '', 'task_log_task = tasks.task_id AND task_log_creator = users.user_id');
$q->addWhere('project_active = 1');
if (($template_status = w2PgetConfig('template_projects_status_id')) != '') {
	$q->addWhere('project_status <> ' . (int)$template_status);
}
if (!empty($project_id)) {
	$q->addWhere('project_id = ' . (int)$project_id);
}
$q->addGroup('tasks.task_id');
$q->addGroup('users.user_id');
$obj = new CTask();
$allowedTasks = $obj->getAllowedSQL($AppUI->user_id);
if (count($allowedTasks)) {
	$obj->getAllowedSQL($AppUI->user_id);
}
$users_all = $q->loadList();
$q->clear();

// Both stay empty when there are no projects (e.g. a fresh install), and
// count($users) below needs an array.
$users = array();
$users_per_task = array();
foreach ($users_all as $user) {
	$users_per_task[$user['task_id']][] = $user['user_id'];
	$users[$user['user_id']]['all'][$user['task_id']] = $user;
	$users[$user['user_id']]['name'] = (!empty($user['contact_first_name'])) ? $user['contact_first_name'] . ' ' . $user['contact_last_name'] : ((!empty($user['user_username'])) ? $user['user_username'] : $user['user_id']);
	$users[$user['user_id']]['hours'] = 0;
	$users[$user['user_id']]['completed'] = 0;
	$users[$user['user_id']]['inprogress'] = 0;
	$users[$user['user_id']]['pending'] = 0;
	$users[$user['user_id']]['overdue'] = 0;
}

$tasks['hours'] = 0;
$tasks['inprogress'] = 0;
$tasks['completed'] = 0;
$tasks['pending'] = 0;
$tasks['overdue'] = 0;
foreach ($all_tasks as $task) {
	if ($task['task_percent_complete'] == 100) {
		$tasks['completed']++;
	} else {
		if ($task['task_end_date'] < date('Y-m-d')) {
			$tasks['overdue']++;
		}
		if ($task['task_percent_complete'] == 0) {
			$tasks['pending']++;
		} else {
			$tasks['inprogress']++;
		}
	}

	if (isset($users_per_task[$task['task_id']])) {
		foreach ($users_per_task[$task['task_id']] as $user) {
			if ($task['task_percent_complete'] == 100) {
				$users[$user]['completed']++;
			} else {
				if ($task['task_end_date'] < date('Y-m-d')) {
					$users[$user]['overdue']++;
				}
				if ($task['task_percent_complete'] == 0) {
					$users[$user]['pending']++;
				} else {
					$users[$user]['inprogress']++;
				}
			}

			$users[$user]['hours'] += $users[$user]['all'][$task['task_id']]['work'];
			$tasks['hours'] += $users[$user]['all'][$task['task_id']]['work'];
		}
	} else {
        // Unassigned tasks are counted on one "No Assignee" row. Its counters
        // were reset for every unassigned task (so they never went past 1)
        // and it had no name, task list or hours.
        if (!isset($users[0])) {
            $users[0] = array('name' => '', 'all' => array(), 'hours' => 0,
                'completed' => 0, 'overdue' => 0, 'pending' => 0, 'inprogress' => 0);
        }
        $users[0]['all'][$task['task_id']] = $task;
        if ($task['task_percent_complete'] == 100) {
            $users[0]['completed']++;
        } else {
            if ($task['task_end_date'] < date('Y-m-d')) {
                $users[0]['overdue']++;
            }
            if ($task['task_percent_complete'] == 0) {
                $users[0]['pending']++;
            } else {
                $users[0]['inprogress']++;
            }
        }

        // no assignee, so no assigned hours
    }
}

$q = new w2p_Database_Query;
$q->addTable('files');
$q->addQuery('sum(file_size)');
if ($project_id) {
	$q->addWhere('file_project = ' . (int)$project_id);
} else {
	$q->addWhere('file_project = 0');
}
$q->addGroup('file_project');
$files = $q->loadResult();
$q->clear();

// Percentages of all tasks. A project (or the "all projects" view) with no
// tasks shows 0% instead of dividing by zero, which is a fatal error in PHP 8.
$taskCount = count($all_tasks);
$percentOfTasks = function ($value) use ($taskCount) {
    return $taskCount ? round($value / $taskCount * 100) : 0;
};
$ontime = $taskCount ? round(100 * (1 - ($tasks['overdue'] / $taskCount) - ($tasks['completed'] / $taskCount))) : 0;
?>

<h2 class="h6"><?php echo $AppUI->_('Progress Chart (completed/in progress/pending)'); ?></h2>
<div class="progress-stacked mb-3" style="height: 1.5rem;">
    <div class="progress" role="progressbar" aria-label="<?php echo $AppUI->_('completed'); ?>" aria-valuenow="<?php echo (int) $percentOfTasks($tasks['completed']); ?>" aria-valuemin="0" aria-valuemax="100" style="width: <?php echo $percentOfTasks($tasks['completed']); ?>%; height: 1.5rem;"><div class="progress-bar bg-success"><?php echo $AppUI->_('completed'); ?></div></div>
    <div class="progress" role="progressbar" aria-label="<?php echo $AppUI->_('in progress'); ?>" aria-valuenow="<?php echo (int) $percentOfTasks($tasks['inprogress']); ?>" aria-valuemin="0" aria-valuemax="100" style="width: <?php echo $percentOfTasks($tasks['inprogress']); ?>%; height: 1.5rem;"><div class="progress-bar bg-info"><?php echo $AppUI->_('in progress'); ?></div></div>
    <div class="progress" role="progressbar" aria-label="<?php echo $AppUI->_('pending'); ?>" aria-valuenow="<?php echo (int) $percentOfTasks($tasks['pending']); ?>" aria-valuemin="0" aria-valuemax="100" style="width: <?php echo $percentOfTasks($tasks['pending']); ?>%; height: 1.5rem;"><div class="progress-bar bg-warning text-dark"><?php echo $AppUI->_('pending'); ?></div></div>
</div>
<h2 class="h6"><?php echo $AppUI->_('Time Chart (completed/on time/overdue)'); ?></h2>
<div class="progress-stacked mb-3" style="height: 1.5rem;">
    <div class="progress" role="progressbar" aria-label="<?php echo $AppUI->_('completed'); ?>" aria-valuenow="<?php echo (int) $percentOfTasks($tasks['completed']); ?>" aria-valuemin="0" aria-valuemax="100" style="width: <?php echo $percentOfTasks($tasks['completed']); ?>%; height: 1.5rem;"><div class="progress-bar bg-success"><?php echo $AppUI->_('completed'); ?></div></div>
    <div class="progress" role="progressbar" aria-label="<?php echo $AppUI->_('on time'); ?>" aria-valuenow="<?php echo (int) $ontime; ?>" aria-valuemin="0" aria-valuemax="100" style="width: <?php echo $ontime; ?>%; height: 1.5rem;"><div class="progress-bar bg-info"><?php echo $AppUI->_('on time'); ?></div></div>
    <div class="progress" role="progressbar" aria-label="<?php echo $AppUI->_('overdue'); ?>" aria-valuenow="<?php echo (int) $percentOfTasks($tasks['overdue']); ?>" aria-valuemin="0" aria-valuemax="100" style="width: <?php echo $percentOfTasks($tasks['overdue']); ?>%; height: 1.5rem;"><div class="progress-bar bg-danger"><?php echo $AppUI->_('overdue'); ?></div></div>
</div>
<div class="row g-3">
        <div class="col-lg-4">
            <table width="100%" cellspacing="1" cellpadding="4" border="0" class="tbl">
                <tr>
                    <th colspan="3"><?php echo $AppUI->_('Current Project Status'); ?></th>
                </tr>
                <tr>
                    <th><?php echo $AppUI->_('Status'); ?></th>
                    <th><?php echo $AppUI->_('Task Details'); ?></th>
                    <th>%</th>
                </tr>
                <tr>
                    <td nowrap="nowrap"><?php echo $AppUI->_('Complete'); ?>:</td>
                    <td align="right"><?php echo $tasks['completed']; ?></td>
                    <td align="right"><?php echo $percentOfTasks($tasks['completed']); ?>%</td>
                </tr>
                <tr>
                    <td nowrap="nowrap" valign="top"><?php echo $AppUI->_('Past Due'); ?>:</td>
                    <td align="right" nowrap="nowrap">
                        <?php echo $tasks['overdue']; ?><br /><br />
                        (<?php echo $AppUI->_('In Progress'); ?>: <?php echo $tasks['inprogress']; ?>)<br />
                        (<?php echo $AppUI->_('Not Started'); ?>: <?php echo $tasks['pending']; ?>)
                    </td>
                    <td align="right"><?php echo $percentOfTasks($tasks['overdue']); ?>%</td>
                </tr>
                <tr>
                    <td><?php echo $AppUI->_('Total'); ?>:</td>
                    <td align="right"><?php echo count($all_tasks); ?></td>
                    <td align="right">100%</td>
                </tr>
            </table>
            <table width="100%" cellspacing="1" cellpadding="4" border="0" class="tbl">
                <tr>
                    <th colspan="2"><?php echo $AppUI->_('Project Assignee Details'); ?></th>
                </tr>
                <tr>
                    <td><?php echo $AppUI->_('Team Size'); ?>:</td>
                    <td align="right"><?php echo count($users); ?> <?php echo $AppUI->_('users'); ?></td>
                </tr>
            </table>
            <table width="100%" cellspacing="1" cellpadding="4" border="0" class="tbl">
                <tr>
                    <th colspan="2"><?php echo $AppUI->_('Document Space Utilized'); ?></th>
                </tr>
                <tr>
                    <td><?php echo $AppUI->_('Space Utilized'); ?>:</td>
                    <td align="right" nowrap="nowrap"><?php echo file_size($files); ?></td>
                </tr>
            </table>
        </div>
        <div class="col-lg-8">
            <table width="100%" cellspacing="1" cellpadding="4" border="0" class="tbl">
                <tr>
                    <th><?php echo $AppUI->_('Task Assignee'); ?></th>
                    <th><?php echo $AppUI->_('Past Due'); ?></th>
                    <th><?php echo $AppUI->_('In progress'); ?></th>
                    <th><?php echo $AppUI->_('Not Started'); ?></th>
                    <th><?php echo $AppUI->_('Complete'); ?></th>
                    <th><?php echo $AppUI->_('Total Tasks'); ?></th>
                    <th><?php echo $AppUI->_('Hours worked'); ?></th>
                </tr>
                <?php foreach ($users as $user => $stats) { ?>
                <tr>
                    <td><?php echo (strlen((string) ($stats['name'] ?? '')) > 0) ? htmlspecialchars((string) $stats['name'], ENT_QUOTES, 'UTF-8') : $AppUI->_('No Assignee'); ?></td>
                    <td align="right"><?php echo $stats['overdue']; ?></td>
                    <td align="right"><?php echo $stats['inprogress']; ?></td>
                    <td align="right"><?php echo $stats['pending']; ?></td>
                    <td align="right"><?php echo $stats['completed']; ?></td>
                    <td align="right">
                        <?php 
                            if (!is_null($stats) && !is_null($stats['all'])) {
                                echo count($stats['all']);
                            }
                        ?>
                    </td>
                    <td align="right"><?php echo $stats['hours']; ?> <?php echo $AppUI->_('hours'); ?></td>
                </tr>
                <?php } ?>
                <tr>
                    <td class="highlight"><?php echo $AppUI->_('Total'); ?>:</td>
                    <td align="right" class="highlight"><?php echo $tasks['overdue']; ?></td>
                    <td align="right" class="highlight"><?php echo $tasks['inprogress']; ?></td>
                    <td align="right" class="highlight"><?php echo $tasks['pending']; ?></td>
                    <td align="right" class="highlight"><?php echo $tasks['completed']; ?></td>
                    <td align="right" class="highlight"><?php echo count($all_tasks); ?></td>
                    <td align="right" class="highlight"><?php echo $tasks['hours']; ?> <?php echo $AppUI->_('hours'); ?></td>
                </tr>
            </table>
        </div>
</div>
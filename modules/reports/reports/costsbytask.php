<?php
/** @var w2p_Core_CAppUI $AppUI */
if (!defined('W2P_BASE_DIR')) {
	die('You should not access this file directly.');
}
// @todo    convert to template

global $AppUI, $cal_sdf;
$AppUI->getTheme()->loadCalendarJS();
//TODO: block execution unless I tell it to
/**
 * Generates a report of the task logs for given dates
 */
$do_report = w2PgetParam($_POST, 'do_report', 0);

$log_start_date = w2PgetParam($_POST, 'log_start_date', '2008-01-01');
$log_end_date   = w2PgetParam($_POST, 'log_end_date',   '2014-01-01');
// create Date objects from the datetime fields
$start_date = intval($log_start_date) ? new w2p_Utilities_Date($log_start_date) : new w2p_Utilities_Date();
$end_date = intval($log_end_date) ? new w2p_Utilities_Date($log_end_date) : new w2p_Utilities_Date();

if (!$log_start_date) {
	$start_date->addDays(-14);
}
$end_date->setTime(23, 59, 59);
$billingCategory = w2PgetSysVal('BudgetCategory');
?>

<form name="editFrm" action="index.php?m=reports" method="post" accept-charset="utf-8">
    <input type="hidden" name="project_id" value="<?php echo $project_id; ?>" />
    <input type="hidden" name="report_type" value="<?php echo $report_type; ?>" />
    <input type="hidden" name="datePicker" value="log" />

    <?php
    echo $AppUI->getTheme()->styleRenderBoxTop();
    ?>
    <div class="d-flex flex-wrap align-items-center gap-2 mb-3 std w2p-report-filter">
        <label for="start_date" class="text-nowrap"><?php echo $AppUI->_('For period'); ?>:</label>
        <span class="text-nowrap">
            <input type="hidden" name="log_start_date" id="log_start_date" value="<?php echo $start_date ? $start_date->format(FMT_TIMESTAMP_DATE) : ''; ?>" />
            <input type="text" name="start_date" id="start_date" onchange="setDate_new('editFrm', 'start_date');" value="<?php echo $start_date ? $start_date->format($df) : ''; ?>" class="text" />
            <a href="javascript: void(0);" onclick="return showCalendar('start_date', '<?php echo $df ?>', 'editFrm', null, true, true)">
                <img src="<?php echo w2PfindImage('calendar.gif'); ?>" alt="<?php echo $AppUI->_('Calendar'); ?>" />
            </a>
        </span>
        <label for="end_date" class="text-nowrap"><?php echo $AppUI->_('to'); ?></label>
        <span class="text-nowrap">
            <input type="hidden" name="log_end_date" id="log_end_date" value="<?php echo $end_date ? $end_date->format(FMT_TIMESTAMP_DATE) : ''; ?>" />
            <input type="text" name="end_date" id="end_date" onchange="setDate_new('editFrm', 'end_date');" value="<?php echo $end_date ? $end_date->format($df) : ''; ?>" class="text" />
            <a href="javascript: void(0);" onclick="return showCalendar('end_date', '<?php echo $df ?>', 'editFrm', null, true, true)">
                <img src="<?php echo w2PfindImage('calendar.gif'); ?>" alt="<?php echo $AppUI->_('Calendar'); ?>" />
            </a>
        </span>
        <span class="text-nowrap">
            <input class="button" type="submit" name="do_report" value="<?php echo $AppUI->_('submit'); ?>" />
        </span>
    </div>
</form>

<table width="100%" class="tbl" cellspacing="1" cellpadding="3" border="0">
	<tr>
        <th width="10px" nowrap="nowrap"><?php echo $AppUI->_('Work'); ?></th>
        <th><?php echo $AppUI->_('Task Name'); ?></th>
        <th width="10px" align="center"><?php echo $AppUI->_('Task Owner'); ?></th>
        <th width="10px" align="center"><?php echo $AppUI->_('Start Date'); ?></th>
        <th width="10px" align="center"><?php echo $AppUI->_('Finish Date'); ?></th>
        <th width="10px" align="center"><?php echo $AppUI->_('Target Budget'); ?></th>
        <th width="10px" align="center"><?php echo $AppUI->_('Actual Cost'); ?></th>
        <th width="10px" align="center"><?php echo $AppUI->_('Difference'); ?></th>
    </tr>
    <?php
    //TODO: rotate the headers by 90 degrees?
    $task = new CTask();
    $taskList = $task->getAllowedTaskList(null, $project_id);
    $bcode = new CSystem_Bcode();

    if (count($taskList)) {
        foreach ($taskList as $taskItem) {
            $task->load($taskItem['task_id']);
            $costs = $bcode->calculateTaskCost($taskItem['task_id'],
                    $start_date->format(FMT_DATETIME_MYSQL),
                    $end_date->format(FMT_DATETIME_MYSQL));
            $tstart = new w2p_Utilities_Date($task->task_start_date);
            $tend   = new w2p_Utilities_Date($task->task_end_date);
            $filterStart = $start_date;
            $filterEnd = $end_date;
            $workingDaysInSpans = $filterStart->findDaysInRangeOverlap($tstart, $tend, $filterStart, $filterEnd);
            $workingDaysForTask = $tstart->workingDaysInSpan($tend);
            if ($workingDaysForTask > 0) {
                // The share of the task's working days that fall in the period.
                $factor = min(1, $workingDaysInSpans / $workingDaysForTask);
            } else {
                // A task with no working days (on a weekend or holiday) can't
                // be split: its whole budget counts if it falls in the period.
                $factor = ($tend->before($filterStart) || $tstart->after($filterEnd)) ? 0 : 1;
            }
            ?><tr>
                <td align="center"><?php echo sprintf('%.0f%%', $task->task_percent_complete); ?></td>
                <td>
                    <?php if ($task->task_id != $task->task_parent) { ?>
                        <img src="<?php echo w2PfindImage('corner-dots.gif'); ?>" alt="" />
                    <?php } ?>
                    <a href="?m=tasks&amp;a=view&amp;task_id=<?php echo $task->task_id; ?>">
                        <?php
                        $taskName = htmlentities($task->task_name);
                        echo $taskName;
                        if ($task->task_id != $task->task_parent) {
                            $taskName = '--'.$taskName;
                        }
                        ?>
                    </a>
                </td>
                <td align="center" nowrap="nowrap">
                    <?php
                        $contactName = htmlentities(CContact::getContactByUserid($task->task_owner));
                        echo $contactName;
                    ?>
                </td>
                <td><?php echo $AppUI->formatTZAwareTime($task->task_start_date, $df); ?></td>
                <td><?php echo $AppUI->formatTZAwareTime($task->task_end_date, $df); ?></td>
                <td align="center">
                    <?php
                        $targetBudget = $w2Pconfig['currency_symbol'].(int) ($task->task_target_budget*$factor);
                        echo $targetBudget;
                    ?>
                </td>
                <td align="center">
                    <?php
                        $actualCost = $w2Pconfig['currency_symbol'].((int) $costs['totalCosts']);
                        echo $actualCost;
                    ?>
                </td>
                <td align="center">
                    <?php
                    $diff_total = (int) ($task->task_target_budget*$factor - $costs['totalCosts']);
                    echo ($diff_total < 0) ? '<span class="w2p-text-danger">' : '';
                    echo $w2Pconfig['currency_symbol'].$diff_total;
                    echo ($diff_total < 0) ? '</span>' : '';
                    ?>
                </td>
            </tr><?php
        }

    } else {
        echo '<tr><td colspan="13">'.$AppUI->_('There are no tasks on this project').'</td></tr>';
    }
    ?>
</table>
<?php
/** @var w2p_Core_CAppUI $AppUI */
if (!defined('W2P_BASE_DIR')) {
	die('You should not access this file directly.');
}
// @todo    convert to template

global $AppUI, $cal_sdf;
$AppUI->getTheme()->loadCalendarJS();

$company_id = (int) w2PgetParam($_POST, 'company_id', 0);
$active_projects = w2PgetParam($_POST, 'active_projects', 0);
$active_projects = (isset($_POST['company_id'])) ? $active_projects : 1;

/**
 * Generates a report of the task logs for given dates
 */
$do_report = w2PgetParam($_POST, 'do_report', 0);

$log_start_date = w2PgetParam($_POST, 'log_start_date', '2008-01-01');
$log_end_date   = w2PgetParam($_POST, 'log_end_date',   '2012-01-01');
// create Date objects from the datetime fields
$start_date = intval($log_start_date) ? new w2p_Utilities_Date($log_start_date) : new w2p_Utilities_Date();
$end_date = intval($log_end_date) ? new w2p_Utilities_Date($log_end_date) : new w2p_Utilities_Date();

if (!$log_start_date) {
	$start_date->addDays(-14);
}
$end_date->setTime(23, 59, 59);
$billingCategory = w2PgetSysVal('BudgetCategory');

$company = new CCompany();
$companies = $company->getAllowedRecords($AppUI->user_id, 'company_id,company_name', 'company_name');
$companies = arrayMerge(array('0' => 'All Companies'), $companies);
?>

<form name="editFrm" action="index.php?m=reports" method="post" accept-charset="utf-8">
    <input type="hidden" name="company_id" value="<?php echo $company_id; ?>" />
    <input type="hidden" name="report_type" value="<?php echo $report_type; ?>" />
    <input type="hidden" name="datePicker" value="log" />

    <?php echo $AppUI->getTheme()->styleRenderBoxTop(); ?>
    <div class="d-flex flex-wrap align-items-center gap-2 mb-3 std w2p-report-filter">
        <label for="company_id" class="text-nowrap"><?php echo $AppUI->_('For Company'); ?>:</label>
        <span class="text-nowrap">
            <?php echo arraySelect($companies, 'company_id', 'class="text" size="1"', $company_id); ?> *
        </span>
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
            <input type="checkbox" name="active_projects" id="active_projects" <?php if ($active_projects)
        echo 'checked="checked"' ?> />
            <label for="active_projects"><?php echo $AppUI->_('Active Projects Only'); ?></label>
        </span>
        <span class="text-nowrap">
            <input class="button" type="submit" name="do_report" value="<?php echo $AppUI->_('submit'); ?>" />
        </span>
    </div>
</form>

<table width="100%" class="tbl" cellspacing="1" cellpadding="4" border="0">
    <tr>
        <th colspan="2"><?php echo $AppUI->_('Project'); ?></th>
        <?php foreach ($billingCategory as $id => $category) { ?>
            <th colspan="2"><?php echo $AppUI->_($category); ?></th>
        <?php } ?>
        <th><?php echo $AppUI->_('Unidentified'); ?></th>
        <th colspan="3"><?php echo $AppUI->_('Totals'); ?></th>
    </tr>
	<tr>
        <th width="10px" nowrap="nowrap"><?php echo $AppUI->_('Work'); ?></th>
        <th><?php echo $AppUI->_('Project Name'); ?></th>
        <?php foreach ($billingCategory as $id => $category) { ?>
            <th><?php echo $AppUI->_('Budgetted'); ?></th>
            <th><?php echo $AppUI->_('Used'); ?></th>
        <?php } ?>
        <th><?php echo $AppUI->_('Costs'); ?></th>
        <th width="10px" align="center"><?php echo $AppUI->_('Budgetted'); ?></th>
        <th width="10px" align="center"><?php echo $AppUI->_('Used'); ?></th>
        <th width="10px" align="center"><?php echo $AppUI->_('Remaining'); ?></th>
    </tr>
    <?php
    //TODO: rotate the headers by 90 degrees?
    $activeOnly = ($active_projects) ? true : false;
    $symbol = $w2Pconfig['currency_symbol'];
    $projectList = $company->projects($AppUI, $company_id, $activeOnly);
    $bcode = new CSystem_Bcode();
    $project = new CProject();
    $totalBudget = array();
    $totalConsumed = array('otherCosts' => 0);
    $sumBudget = 0;
    $sumConsumed = 0;

    if (count($projectList)) {
        foreach ($projectList as $projectItem) {
            $project->load($projectItem['project_id']);
            $criticalTasks = $project->getCriticalTasks($projectItem['project_id']);

            $costs = $bcode->calculateProjectCost($projectItem['project_id'],
                    $start_date->format(FMT_DATETIME_MYSQL),
                    $end_date->format(FMT_DATETIME_MYSQL));
            $pstart = new w2p_Utilities_Date($project->project_start_date);
            // A project with no dated tasks has no critical task.
            $lastTaskEnd = isset($criticalTasks[0]['task_end_date']) ? $criticalTasks[0]['task_end_date'] : null;
            $pend = intval($lastTaskEnd) ? new w2p_Utilities_Date($lastTaskEnd) : new w2p_Utilities_Date();
            $filterStart = $start_date;
            $filterEnd = $end_date;
            $workingDaysInSpans = $filterStart->findDaysInRangeOverlap($pstart, $pend, $filterStart, $filterEnd);
            $workingDaysForProj = $pstart->workingDaysInSpan($pend);
            // A project without a start date or with no working days spans
            // nothing: count all of it when it falls in the range.
            $factor = ($workingDaysForProj > 0) ? $workingDaysInSpans / $workingDaysForProj
                : (($workingDaysInSpans > 0) ? 1 : 0);
            $factor = ($factor > 1) ? 1 : $factor;
            ?><tr>
                <td width="10" align="right" style="border: outset #eeeeee 1px;background-color:#<?php echo $project->project_color_identifier; ?>">
                    <span style="color: <?php echo bestColor($project->project_color_identifier); ?>;"><?php echo sprintf('%.1f%%', $project->project_percent_complete); ?></span>
                </td>
                <td>
                    <a href="?m=projects&amp;a=view&amp;project_id=<?php echo $project->project_id; ?>">
                        <?php
                        $projectName = htmlentities($project->project_name);
                        echo $projectName;
                        ?>
                    </a>
                </td>
                <?php
                    $projectBudget = 0;
                    foreach ($billingCategory as $id => $category) {
                        $budget = $project->budget[$id]['budget_amount'] ?? 0;
                        $consumed = (isset($costs[$id])) ? $costs[$id] : 0;

                        echo '<td align="center">'.$symbol.round($budget * $factor, 2).'</td>';
                        echo '<td align="center">'.$symbol.$consumed.'</td>';

                        $projectBudget += $budget;
                        $totalBudget[$id] = ($totalBudget[$id] ?? 0) + $budget * $factor;
                        $totalConsumed[$id] = ($totalConsumed[$id] ?? 0) + $consumed;
                    }
                    $consumed = (isset($costs['otherCosts'])) ? $costs['otherCosts'] : 0;
                    $totalConsumed['otherCosts'] += $consumed;
                    echo '<td align="center">'.$symbol.$consumed.'</td>';
                ?>
                <td align="center">
                    <?php
                    echo $symbol.round($projectBudget*$factor, 2);
                    ?>
                </td>
                <td align="center">
                    <?php
                        $projectCost = $costs['totalCosts'];
                        $actualCost = $symbol.((int) $projectCost);
                        echo $actualCost;
                    ?>
                </td>
                <td align="center">
                    <?php
                    $projectDiff = (int) ($projectBudget*$factor - $projectCost);
                    echo ($projectDiff < 0) ? '<span class="w2p-text-danger">' : '';
                    echo $symbol.$projectDiff;
                    echo ($projectDiff < 0) ? '</span>' : '';
                    ?>
                </td>
            </tr><?php
        }

        echo '<tr>';
        echo '<td colspan="2" align="right">'.$AppUI->_('Totals').'</td>';
        foreach ($billingCategory as $id => $category) {
            $tmpBudget = (isset($totalBudget[$id]) ? $totalBudget[$id] : 0);
            $sumBudget += $tmpBudget;
            $tmpConsumed = (isset($totalConsumed[$id]) ? $totalConsumed[$id] : 0);
            $sumConsumed += $tmpConsumed;
            echo '<td align="center">'.$symbol.round($tmpBudget).'</td>';
            echo '<td align="center">'.$symbol.round($tmpConsumed).'</td>';
        }
        $sumConsumed += $totalConsumed['otherCosts'];
        echo '<td align="center">'.$symbol.$totalConsumed['otherCosts'].'</td>';
        echo '<td align="center">'.$symbol.round($sumBudget).'</td>';
        echo '<td align="center">'.$symbol.round($sumConsumed).'</td>';
        echo '<td align="center">';
        $sumDiff = (int) ($sumBudget - $sumConsumed);
        echo ($sumDiff < 0) ? '<span class="w2p-text-danger">' : '';
        echo $symbol.$sumDiff;
        echo ($sumDiff < 0) ? '</span>' : '';
        echo '</td>';
        echo '</tr>';
    } else {
        echo '<tr><td colspan="20">'.$AppUI->_('There are no projects in this company').'</td></tr>';
    }
    ?>
</table>

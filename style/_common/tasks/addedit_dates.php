<?php
/** @var w2p_Core_CAppUI $AppUI */
if (!defined('W2P_BASE_DIR')) {
    die('You should not access this file directly.');
}
?>
<form name="datesFrm" action="?m=tasks&a=addedit&task_project=<?php echo $task_project; ?>" method="post" accept-charset="utf-8">
    <input name="dosql" type="hidden" value="do_task_aed" />
    <input name="task_id" type="hidden" value="<?php echo (int) $object->getId(); ?>" />
    <input type="hidden" name="datePicker" value="task" />

    <div class="std addedit tasks-dates">
        <div class="column left">
            <?php if ($can_edit_time_information) { ?>
                <p>
                    <?php $form->showLabel('Start Date', 'task_start_date'); ?>
                    <span class="w2p-datetime">
                        <input type='hidden' id='task_start_date' name='task_start_date' value='<?php echo $start_date ? $start_date->format(FMT_TIMESTAMP_DATE) : ''; ?>' />
                        <input type='text' onchange="setDate_new('datesFrm', 'start_date');" class='text' id='start_date' name='start_date' value='<?php echo $start_date ? $start_date->format($df) : ''; ?>' />
                        <a onclick="return showCalendar('start_date', '<?php echo $df ?>', 'datesFrm', null, true, true)" href="javascript: void(0);">
                            <img src="<?php echo w2PfindImage('calendar.gif'); ?>" alt="<?php echo $AppUI->_('Calendar'); ?>" />
                        </a>
                        <?php echo arraySelect($times, 'start_time', 'size="1" class="text"', $selected_times['start']); ?>
                    </span>
                </p>
                <p>
                    <?php $form->showLabel('Finish Date', 'task_end_date'); ?>
                    <span class="w2p-datetime">
                        <input type='hidden' id='task_end_date' name='task_end_date' value='<?php echo $end_date ? $end_date->format(FMT_TIMESTAMP_DATE) : ''; ?>' />
                        <input type='text' onchange="setDate_new('datesFrm', 'end_date');" class='text' id='end_date' name='end_date' value='<?php echo $end_date ? $end_date->format($df) : ''; ?>' />
                        <a onclick="return showCalendar('end_date', '<?php echo $df ?>', 'datesFrm', null, true, true)" href="javascript: void(0);">
                            <img src="<?php echo w2PfindImage('calendar.gif'); ?>" alt="<?php echo $AppUI->_('Calendar'); ?>" />
                        </a>
                        <?php echo arraySelect($times, 'end_time', 'size="1" class="text"', $selected_times['end']); ?>
                    </span>
                </p>
                <p>
                    <?php $form->showLabel('Calculate'); ?>
                    <input type="button" value="<?php echo $AppUI->_('Duration'); ?>" onclick="calcDuration(document.datesFrm)" class="button btn btn-primary btn-mini" />
                    <input type="button" value="<?php echo $AppUI->_('Finish Date'); ?>" onclick="calcFinish(document.datesFrm)" class="button btn btn-primary btn-mini" />
                </p>
            <?php } ?>
        </div>
        <div class="column right">
            <p>
                <?php $form->showLabel('Expected Duration', 'task_duration'); ?>
                <input type="text" class="text" name="task_duration" id="task_duration" maxlength="8" size="6" value="<?php echo htmlspecialchars((string) $object->task_duration, ENT_QUOTES, 'UTF-8'); ?>" />
                <?php
                echo arraySelect($durnTypes, 'task_duration_type', 'class="text"', $object->task_duration_type, true);
                ?>
            </p>
            <p>
                <?php $form->showLabel('Daily Working Hours'); ?>
                <?php echo $w2Pconfig['daily_working_hours']; ?>
            </p>
            <p>
                <?php $form->showLabel('Working Days'); ?>
                <?php echo $cwd_hr; ?>
            </p>
        </div>
    </div>
</form>
<?php
/** @var w2p_Core_CAppUI $AppUI */
if (!defined('W2P_BASE_DIR')) {
    die('You should not access this file directly.');
}

$form = new w2p_Output_HTML_FormHelper($AppUI);
$form->setRequired(array('event_name', 'start_datetime', 'end_datetime'));

?>
<form name="editFrm" action="?m=<?php echo $m; ?>" method="post" accept-charset="utf-8" class="addedit events">
    <input type="hidden" name="dosql" value="do_event_aed" />
    <input type="hidden" name="event_id" value="<?php echo (int) $object->getId(); ?>" />
    <input type="hidden" name="event_assigned" value="" />
    <input type="hidden" name="datePicker" value="event" />
    <?php echo $form->addNonce(); ?>

    <div class="std addedit events">
        <div class="column left">
            <?php $form->showRequiredLegend(); ?>
            <p>
                <?php $form->showLabel('Name', 'event_name'); ?>
                <?php $form->showField('event_name', $object->event_name, array('maxlength' => 255)); ?>
            </p>
            <p>
                <?php $form->showLabel('Type', 'event_type'); ?>
                <?php $form->showField('event_type', $object->event_type, array(), $types); ?>
            </p>
            <p>
                <?php $form->showLabel('Project', 'event_project'); ?>
                <?php $form->showField('event_project', $object->event_project, array(), $projects); ?>
            </p>
            <p>
                <?php $form->showLabel('Event Owner', 'event_owner'); ?>
                <?php
                $owner = ($object->event_owner) ? $object->event_owner : $AppUI->user_id;
                // Only the owner (or a System admin) changes these; a save by
                // anyone else keeps them (CEvent::hook_preStore()).
                $ownerOnly = $object->event_id && (int) $owner != (int) $AppUI->user_id && !canEdit('system');
                if ($ownerOnly) {
                    echo arraySelect($users, 'event_owner', 'id="event_owner" size="1" class="text owner" disabled="disabled"', $owner);
                } else {
                    $form->showField('event_owner', $owner, array(), $users);
                } ?>
            </p>
            <p>
                <?php $form->showLabel('Private Entry', 'event_private'); ?>
                <input type="checkbox" value="1" name="event_private" id="event_private" <?php echo ($object->event_private ? 'checked="checked"' : ''); ?><?php echo ($ownerOnly ? ' disabled="disabled"' : ''); ?> />
            </p>
            <p>
                <?php $form->showLabel('Start Date', 'start_datetime'); ?>
                <span class="w2p-datetime">
                    <input type="hidden" name="event_start_datetime" id="event_start_datetime" value="<?php echo $start_date ? $start_date->format(FMT_TIMESTAMP_DATE) : ''; ?>" />
                    <input type="text" name="start_datetime" id="start_datetime" onchange="setDate_new('editFrm', 'start_datetime');" value="<?php echo $start_date ? $start_date->format($df) : ''; ?>" class="text" />
                    <a href="javascript: void(0);" onclick="return showCalendar('start_datetime', '<?php echo $df ?>', 'editFrm', null, true, true)">
                        <img src="<?php echo w2PfindImage('calendar.gif'); ?>" alt="<?php echo $AppUI->_('Calendar'); ?>" />
                    </a>
                    <?php echo arraySelect($times, 'start_time', 'size="1" class="text" aria-label="' . $AppUI->_('Start Time') . '"', $AppUI->formatTZAwareTime($object->event_start_datetime, '%H%M%S')); ?>
                </span>
            </p>
            <p>
                <?php $form->showLabel('End Date', 'end_datetime'); ?>
                <span class="w2p-datetime">
                    <input type="hidden" name="event_end_datetime" id="event_end_datetime" value="<?php echo $end_date ? $end_date->format(FMT_TIMESTAMP_DATE) : ''; ?>" />
                    <input type="text" name="end_datetime" id="end_datetime" onchange="setDate_new('editFrm', 'end_datetime');" value="<?php echo $end_date ? $end_date->format($df) : ''; ?>" class="text" />
                    <a href="javascript: void(0);" onclick="return showCalendar('end_datetime', '<?php echo $df ?>', 'editFrm', null, true, true)">
                        <img src="<?php echo w2PfindImage('calendar.gif'); ?>" alt="<?php echo $AppUI->_('Calendar'); ?>" />
                    </a>
                    <?php echo arraySelect($times, 'end_time', 'size="1" class="text" aria-label="' . $AppUI->_('End Time') . '"', $AppUI->formatTZAwareTime($object->event_end_datetime, '%H%M%S')); ?>
                </span>
            </p>
            <p>
                <?php $form->showLabel('Recurs', 'event_recurs'); ?>
                <span class="w2p-inline-fields">
                    <?php echo arraySelect($recurs, 'event_recurs', 'size="1" class="text"', $object->event_recurs, true); ?>
                    <input type="text" class="text" name="event_times_recuring" aria-label="<?php echo $AppUI->_('Number of times'); ?>" value="<?php echo ((isset($object->event_times_recuring)) ? ($object->event_times_recuring) : '1'); ?>" maxlength="2" size="3" />
                    <span><?php echo $AppUI->_('times'); ?></span>
                </span>
            </p>
        </div>
        <div class="column right">
            <p>
                <?php $form->showLabel('Description', 'event_description'); ?>
                <?php $form->showField('event_description', $object->event_description); ?>
            </p>
            <p>
                <?php $form->showLabel('Only on Working Days', 'event_cwd'); ?>
                <input type="checkbox" value="1" name="event_cwd" id="event_cwd" <?php echo ($object->event_cwd ? 'checked="checked"' : ''); ?> />
            </p>
            <p>
                <?php $form->showLabel('Mail Attendees', 'mail_invited'); ?>
                <input type="checkbox" name="mail_invited" id="mail_invited" checked="checked" />
            </p>
        </div>
    </div>
    <div class="std addedit events">
        <div class="column left text-md-end">
            <label for="resources" class="d-block mb-1"><?php echo $AppUI->_('People'); ?>:</label>
            <?php echo arraySelect($users, 'resources', 'style="width:220px" size="10" class="text" multiple="multiple" ', null); ?>
            <div class="mt-2">
                <input type="button" class="button btn btn-primary" value="&gt;" onclick="addUser()" />
            </div>
        </div>
        <div class="column right">
            <label for="assigned" class="d-block mb-1"><?php echo $AppUI->_('Invited to Event'); ?>:</label>
            <?php echo arraySelect($assigned, 'assigned', 'style="width:220px" size="10" class="text" multiple="multiple" ', null); ?>
            <div class="mt-2">
                <input type="button" class="button btn btn-primary" value="&lt;" onclick="removeUser()" />
            </div>
        </div>
        <div class="column left">
            <?php
            $custom_fields = new w2p_Core_CustomFields('events', 'addedit', $object->event_id, 'edit');
            $custom_fields->printHTML();
            ?>
        </div>
        <div class="w2p-form-actions">
            <?php $form->showCancelButton(); ?>
            <?php $form->showSaveButton(); ?>
        </div>
    </div>
</form>
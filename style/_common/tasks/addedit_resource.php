<?php
/** @var w2p_Core_CAppUI $AppUI */
if (!defined('W2P_BASE_DIR')) {
    die('You should not access this file directly.');
}
?>
<form action="?m=tasks&a=addedit&task_project=<?php echo $task_project; ?>" method="post" name="resourceFrm" accept-charset="utf-8">
    <input type="hidden" name="task_id" value="<?php echo (int) $object->getId(); ?>" />
    <input type="hidden" name="dosql" value="do_task_aed" />
    <input name="hperc_assign" type="hidden" value="<?php echo $initPercAsignment; ?>"/>
    <input type="hidden" name="hassign" />

    <div class="std addedit tasks-resources">
        <div class="column left">
            <div class="d-flex flex-wrap gap-3 well">
                <div>
                    <label for="resources" class="d-block mb-1"><?php echo $AppUI->_('Human Resources'); ?>:</label>
                    <?php echo arraySelect($users, 'resources', 'style="width:220px" size="10" class="text" multiple="multiple" ', null); ?>
                </div>
                <div>
                    <label for="assigned" class="d-block mb-1"><?php echo $AppUI->_('Assigned to Task'); ?>:</label>
                    <?php echo arraySelect($assigned, 'assigned', 'style="width:220px" size="10" class="text" multiple="multiple" ', null); ?>
                </div>
            </div>
            <div class="d-flex justify-content-center align-items-center gap-2 mt-2">
                <input type="button" class="button btn btn-primary btn-sm" value="&gt;" onclick="addUser(document.resourceFrm)" />
                <select name="percentage_assignment" class="text">
                    <?php
                    for ($i = 5; $i <= 100; $i += 5) {
                        echo '<option ' . (($i == 100) ? 'selected="true"' : '') . ' value="' . $i . '">' . $i . '%</option>';
                    }
                    ?>
                </select>
                <input type="button" class="button btn btn-primary btn-sm" value="&lt;" onclick="removeUser(document.resourceFrm)" />
            </div>
        </div>
        <div class="column right well">
            <p>
                <?php $form->showLabel('Additional Email Comments', 'email_comment'); ?>
                <textarea id="email_comment" name="email_comment" class="textarea" cols="60" rows="10"></textarea>
            </p>
            <p>
                <?php $form->showLabel('notifyChange', 'task_notify'); ?>
                <input type="checkbox" name="task_notify" id="task_notify" value="1" <?php if ($object->task_notify != '0') echo 'checked="checked"' ?> />
            </p>
            <p>
                <?php $form->showLabel('Allow users to add task logs for others', 'task_allow_other_user_tasklogs'); ?>
                <input id="task_allow_other_user_tasklogs" type="checkbox" value="1" name="task_allow_other_user_tasklogs" <?php echo $object->task_allow_other_user_tasklogs ? 'checked="checked"' : ''; ?> />
            </p>
        </div>
    </div>
</form>
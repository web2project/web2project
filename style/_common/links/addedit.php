<?php
/** @var w2p_Core_CAppUI $AppUI */
if (!defined('W2P_BASE_DIR')) {
    die('You should not access this file directly.');
}

$form = new w2p_Output_HTML_FormHelper($AppUI);
$viewHelper = new w2p_Output_HTML_ViewHelper($AppUI);

?>
<form name="editFrm" action="?m=<?php echo $m; ?>" method="post" accept-charset="utf-8" class="addedit links">
    <input type="hidden" name="dosql" value="do_link_aed" />
    <input type="hidden" name="link_id" value="<?php echo (int) $object->getId(); ?>" />
    <?php echo $form->addNonce(); ?>

    <div class="std addedit links">
        <div class="column left">
            <p>
                <?php $form->showLabel('Link Name', 'link_name'); ?>
                <?php $form->showField('link_name', $object->link_name, array('maxlength' => 255)); ?>
                <?php if ($object_id) { ?>
                    <a href="<?php echo htmlspecialchars(w2p_safe_url($object->link_url), ENT_QUOTES, 'UTF-8', false); ?>" target="_blank" rel="noopener"><?php echo $AppUI->_('go'); ?><?php echo w2p_new_window_note(); ?></a>
                <?php } ?>
            </p>
            <p>
                <?php $form->showLabel('Created By', 'link_owner'); ?>
                <?php $viewHelper->showField('link_owner', $object->link_owner); ?>
            </p>
            <p>
                <?php $form->showLabel('Category', 'link_category'); ?>
                <?php $form->showField('link_category', $object->link_category, array(), $types); ?>
            </p>
            <p>
                <?php $form->showLabel('Project', 'link_project'); ?>
                <?php $form->showField('link_project', $object->link_project, array(), $projects); ?>
            </p>
            <p>
                <?php $form->showLabel('Task', 'task_name'); ?>
                <input type="hidden" name="link_task" value="<?php echo (int) $object->link_task; ?>" />
                <input id="task_name" type="text" class="text" name="task_name" value="<?php echo htmlspecialchars(isset($task_name) ? (string) $task_name : '', ENT_QUOTES, 'UTF-8'); ?>" size="40" disabled="disabled" />
                <input type="button" class="button btn btn-primary btn-mini" value="<?php echo $AppUI->_('select task'); ?>..." aria-label="<?php echo $AppUI->_('select task') . '... ' . w2p_new_window_text(); ?>" onclick="popTask()" />
            </p>
            <p>
                <?php $form->showLabel('Description', 'link_description'); ?>
                <?php $form->showField('link_description', $object->link_description); ?>
            </p>
            <p>
                <?php $form->showLabel('URL', 'link_url'); ?>
                <?php $form->showField('link_url', $object->link_url, array()); ?>
            </p>
            <?php $form->showCancelButton(); ?>
            <?php $form->showSaveButton(); ?>
        </div>
    </div>
</form>
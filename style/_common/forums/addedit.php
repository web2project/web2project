<?php
/** @var w2p_Core_CAppUI $AppUI */
if (!defined('W2P_BASE_DIR')) {
    die('You should not access this file directly.');
}

$form = new w2p_Output_HTML_FormHelper($AppUI);
$form->setRequired(array('forum_name', 'forum_owner'));

?>
<form name="editFrm" action="?m=<?php echo $m; ?>" method="post" accept-charset="utf-8" class="addedit forums">
    <input type="hidden" name="dosql" value="do_forum_aed" />
    <input type="hidden" name="forum_unique_update" value="<?php echo uniqid(''); ?>" />
    <input type="hidden" name="forum_id" value="<?php echo (int) $object->getId(); ?>" />
    <?php echo $form->addNonce(); ?>

    <div class="std addedit departments">
        <div class="column left">
            <?php $form->showRequiredLegend(); ?>
            <p>
                <?php $form->showLabel('Name', 'forum_name'); ?>
                <?php $form->showField('forum_name', $object->forum_name, array('maxlength' => 50)); ?>
            </p>
            <p>
                <?php $form->showLabel('Related Project', 'forum_project'); ?>
                <?php $form->showField('forum_project', $object->forum_project, array(), $projects); ?>
            </p>
            <p>
                <?php $form->showLabel('Owner', 'forum_owner'); ?>
                <?php $form->showField('forum_owner', $object->forum_owner, array(), $users); ?>
            </p>
            <p>
                <?php $form->showLabel('Moderator', 'forum_moderated'); ?>
                <?php echo arraySelect($users, 'forum_moderated', 'size="1" class="text"', $object->forum_moderated); ?>
            </p>
            <?php if ($object_id) { ?>
                <p>
                    <?php $form->showLabel('Message Count'); ?>
                    <?php echo (int) $object->forum_message_count; ?>
                </p>
            <?php } ?>
            <p>
                <?php $form->showCancelButton(); ?>
            </p>
        </div>
        <div class="column right">
            <p>
                <?php $form->showLabel('Description', 'forum_description'); ?>
                <?php $form->showField('forum_description', $object->forum_description); ?>
            </p>
            <?php if ($object_id) { ?>
                <p>
                    <?php $form->showLabel('Created On'); ?>
                    <?php echo $AppUI->formatTZAwareTime($object->forum_created); ?>
                </p>
                <p>
                    <?php $form->showLabel('Last Post'); ?>
                    <?php echo $AppUI->formatTZAwareTime($object->forum_updated); ?>
                </p>
            <?php } ?>
            <?php $form->showSaveButton(); ?>
        </div>
    </div>
</form>
<?php
/** @var w2p_Core_CAppUI $AppUI */
if (!defined('W2P_BASE_DIR')) {
    die('You should not access this file directly.');
}

$form = new w2p_Output_HTML_FormHelper($AppUI);
$form->setRequired(array('resource_name'));

?>
<form name="editFrm" action="?m=<?php echo $m; ?>" method="post" accept-charset="utf-8" class="addedit resources">
    <input type="hidden" name="dosql" value="do_resource_aed" />
    <input type="hidden" name="resource_id" value="<?php echo (int) $object->getId(); ?>" />
    <?php echo $form->addNonce(); ?>

    <div class="std addedit resources">
        <div class="column left">
            <?php $form->showRequiredLegend(); ?>
            <p>
                <?php $form->showLabel('Resource Identifier', 'resource_key'); ?>
                <?php $form->showField('resource_key', $object->resource_key, array('maxlength' => 64)); ?>
            </p>
            <p>
                <?php $form->showLabel('Resource Name', 'resource_name'); ?>
                <?php $form->showField('resource_name', $object->resource_name, array('maxlength' => 255)); ?>
            </p>
            <p><?php $form->showLabel('Type', 'resource_type'); ?>
                <?php $form->showField('resource_type', $object->resource_type, array(), $typelist); ?>
            </p>
            <p>
                <?php $form->showLabel('Max Allocation', 'resource_max_allocation'); ?>
                <?php $form->showField('resource_max_allocation', $object->resource_max_allocation, array(), $percent); ?>
            </p>
            <p>
                <?php $form->showLabel('Notes', 'resource_description'); ?>
                <?php $form->showField('resource_description', $object->resource_description); ?>
            </p>
            <?php $form->showCancelButton(); ?>
            <?php $form->showSaveButton(); ?>
        </div>
    </div>
</form>
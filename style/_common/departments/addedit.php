<?php
/** @var w2p_Core_CAppUI $AppUI */
if (!defined('W2P_BASE_DIR')) {
    die('You should not access this file directly.');
}
$form = new w2p_Output_HTML_FormHelper($AppUI);
$form->setRequired(array('dept_name'));
?>
<form name="editFrm" action="?m=<?php echo $m; ?>" method="post" accept-charset="utf-8" class="addedit departments">
    <input type="hidden" name="dosql" value="do_dept_aed" />
    <input type="hidden" name="dept_id" value="<?php echo (int) $object->getId(); ?>" />
    <input type="hidden" name="dept_company" value="<?php echo $company_id; ?>" />
    <?php echo $form->addNonce(); ?>

    <div class="std addedit departments">
        <div class="column left">
            <?php $form->showRequiredLegend(); ?>
            <p>
                <?php $form->showLabel('Company Name'); ?>
                <?php echo $companyName; ?>
            </p>
            <p>
                <?php $form->showLabel('Name', 'dept_name'); ?>
                <?php $form->showField('dept_name', $object->dept_name, array('maxlength' => 255)); ?>
            </p>
            <?php
            if (count($depts) > 0) {
                ?>
                <p>
                    <?php $form->showLabel('Parent', 'dept_parent'); ?>
                    <?php $form->showField('dept_parent', $object->dept_parent, array(), $depts); ?>
                </p>
            <?php
            } else {
                echo '<input type="hidden" name="dept_parent" value="0">';
            }
            ?>
            <p>
                <?php $form->showLabel('Email', 'dept_email'); ?>
                <?php $form->showField('dept_email', $object->dept_email, array('maxlength' => 255)); ?>
            </p>
            <p>
                <?php $form->showLabel('Phone', 'dept_phone'); ?>
                <?php $form->showField('dept_phone', $object->dept_phone, array('maxlength' => 30)); ?>
            </p>
            <p>
                <?php $form->showLabel('URL', 'dept_url'); ?>
                <?php $form->showField('dept_url', $object->dept_url, array('maxlength' => 255)); ?>
            </p>
            <p>
                <?php $form->showLabel('Description', 'dept_desc'); ?>
                <?php $form->showField('dept_desc', $object->dept_desc); ?>
            </p>
            <?php $form->showCancelButton(); ?>
        </div>
        <div class="column right">
            <p>
                <?php $form->showLabel('Address1', 'dept_address1'); ?>
                <?php $form->showField('dept_address1', $object->dept_address1, array('maxlength' => 255)); ?>
            </p>
            <p>
                <?php $form->showLabel('Address2', 'dept_address2'); ?>
                <?php $form->showField('dept_address2', $object->dept_address2, array('maxlength' => 255)); ?>
            </p>
            <p>
                <?php $form->showLabel('City', 'dept_city'); ?>
                <?php $form->showField('dept_city', $object->dept_city, array('maxlength' => 50)); ?>
            </p>
            <p>
                <?php $form->showLabel('State', 'dept_state'); ?>
                <?php $form->showField('dept_state', $object->dept_state, array('maxlength' => 50)); ?>
            </p>
            <p>
                <?php $form->showLabel('Zip', 'dept_zip'); ?>
                <?php $form->showField('dept_zip', $object->dept_zip, array('maxlength' => 15)); ?>
            </p>
            <p>
                <?php $form->showLabel('Country', 'dept_country'); ?>
                <?php $form->showField('dept_country', $object->dept_country, array(), $countries); ?>
            </p>
            <p>
                <?php $form->showLabel('Fax', 'dept_fax'); ?>
                <?php $form->showField('dept_fax', $object->dept_fax, array('maxlength' => 30)); ?>
            </p>
            <p>
                <?php $form->showLabel('Owner', 'dept_owner'); ?>
                <?php
                $perms = &$AppUI->acl();
                $users = $perms->getPermittedUsers('departments');
                ?>
                <?php $form->showField('dept_owner', $object->dept_owner, array(), $users); ?>
            </p>
            <p>
                <?php $form->showLabel('Type', 'dept_type'); ?>
                <?php $form->showField('dept_type', $object->dept_type, array(), $types); ?>
            </p>
            <?php $form->showSaveButton(); ?>
        </div>
    </div>
</form>
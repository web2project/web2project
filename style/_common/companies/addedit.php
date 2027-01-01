<?php
/** @var w2p_Core_CAppUI $AppUI */
if (!defined('W2P_BASE_DIR')) {
    die('You should not access this file directly.');
}

$form = new w2p_Output_HTML_FormHelper($AppUI);
$form->setRequired(array('company_name'));

?>
<form name="editFrm" action="?m=<?php echo $m; ?>" method="post" accept-charset="utf-8" class="form-horizontal addedit companies">
	<input type="hidden" name="dosql" value="do_company_aed" />
	<input type="hidden" name="company_id" value="<?php echo (int) $object->getId(); ?>" />
    <?php echo $form->addNonce(); ?>

    <div class="std addedit companies">
        <div class="column left">
            <?php $form->showRequiredLegend(); ?>
            <p>
                <?php $form->showLabel('Name', 'company_name'); ?>
                <?php $form->showField('company_name', $object->company_name, array('maxlength' => 255)); ?>
            </p>
            <p>
                <?php $form->showLabel('Email', 'company_email'); ?>
                <?php $form->showField('company_email', $object->company_email, array('maxlength' => 255)); ?>
            </p>
            <p>
                <?php $form->showLabel('Phone1', 'company_phone1'); ?>
                <?php $form->showField('company_phone1', $object->company_phone1, array('maxlength' => 30)); ?>
            </p>
            <p>
                <?php $form->showLabel('Phone2', 'company_phone2'); ?>
                <?php $form->showField('company_phone2', $object->company_phone2, array('maxlength' => 50)); ?>
            </p>
            <p>
                <?php $form->showLabel('URL', 'company_primary_url'); ?>
                <?php $form->showField('company_primary_url', $object->company_primary_url, array('maxlength' => 255)); ?>
            </p>
            <p>
                <?php $form->showLabel('Description', 'company_description'); ?>
                <?php $form->showField('company_description', $object->company_description); ?>
            </p>
            <?php
            $custom_fields = new w2p_Core_CustomFields($m, $a, $object->company_id, "edit");
            echo $custom_fields->getHTML();
            $form->showCancelButton();
            ?>
        </div>
        <div class="column right">
            <p>
                <?php $form->showLabel('Address1', 'company_address1'); ?>
                <?php $form->showField('company_address1', $object->company_address1, array('maxlength' => 255)); ?>
            </p>
            <p>
                <?php $form->showLabel('Address2', 'company_address2'); ?>
                <?php $form->showField('company_address2', $object->company_address2, array('maxlength' => 255)); ?>
            </p>
            <p>
                <?php $form->showLabel('City', 'company_city'); ?>
                <?php $form->showField('company_city', $object->company_city, array('maxlength' => 50)); ?>
            </p>
            <p>
                <?php $form->showLabel('State', 'company_state'); ?>
                <?php $form->showField('company_state', $object->company_state, array('maxlength' => 50)); ?>
            </p>
            <p>
                <?php $form->showLabel('Zip', 'company_zip'); ?>
                <?php $form->showField('company_zip', $object->company_zip, array('maxlength' => 15)); ?>
            </p>
            <p>
                <?php $form->showLabel('Country', 'company_country'); ?>
                <?php $form->showField('company_country', $object->company_country, array(), $countries); ?>
            </p>
            <p>
                <?php $form->showLabel('Fax', 'company_fax'); ?>
                <?php $form->showField('company_fax', $object->company_fax, array('maxlength' => 30)); ?>
            </p>
            <?php
            $perms = &$AppUI->acl();
            $users = $perms->getPermittedUsers('companies');
            ?>
            <p>
                <?php $form->showLabel('Owner', 'company_owner'); ?>
                <?php $form->showField('company_owner', $object->company_owner, array(), $users); ?>
            </p>
            <p>
                <?php $form->showLabel('Type', 'company_type'); ?>
                <?php $form->showField('company_type', $object->company_type, array(), $types); ?>
            </p>
            <?php $form->showSaveButton(); ?>
        </div>
    </div>
</form>
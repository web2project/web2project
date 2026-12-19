<?php
/** @var w2p_Core_CAppUI $AppUI */
if (!defined('W2P_BASE_DIR')) {
    die('You should not access this file directly.');
}

$form = new w2p_Output_HTML_FormHelper($AppUI);
// The user's own account: let the browser fill in their details (WCAG 1.3.5)
if ($object_id && $object_id == $AppUI->user_id) {
    $form->setAutocomplete(array('contact_first_name' => 'given-name', 'contact_last_name' => 'family-name', 'contact_email' => 'email'));
}
$form->setRequired(array('user_username', 'user_role', 'user_password', 'password_check', 'contact_first_name', 'contact_last_name', 'contact_email'));

?>
<form name="editFrm" action="?m=<?php echo $m; ?>" method="post" accept-charset="utf-8" class="admin addedit">
    <input type="hidden" name="user_id" value="<?php echo (int) $object->getId(); ?>" />
    <input type="hidden" name="contact_id" value="<?php echo (int) $object->contact_id; ?>" />
    <input type="hidden" name="dosql" value="do_user_aed" />
    <input type="hidden" name="username_min_len" value="<?php echo w2PgetConfig('username_min_len'); ?>)" />
    <input type="hidden" name="password_min_len" value="<?php echo w2PgetConfig('password_min_len'); ?>)" />
    <?php echo $form->addNonce(); ?>

    <div class="std addedit users">
        <div class="column left">
            <?php $form->showRequiredLegend(); ?>
            <p>
                <?php
                if ($object->user_username) {
                    // The name can't be changed here, so the label has no control
                    // to point at (#603).
                    $form->showLabel('Login Name');
                    $safeUsername = htmlspecialchars($object->user_username, ENT_QUOTES, 'UTF-8');
                    echo '<input type="hidden" class="text" name="user_username" value="' . $safeUsername . '" />';
                    echo '<strong>' . $safeUsername . '</strong>';
                } else {
                    $form->showLabel('Login Name', 'user_username');
                    echo '<input type="text" class="text" id="user_username" name="user_username" value="' . $object->user_username . '" maxlength="255" size="40" />';
                }
                ?>
            </p>
            <?php if (!$object_id) { ?>
                <p>
                    <?php $form->showLabel('Password', 'user_password'); ?>
                    <input id="user_password" type="password" autocomplete="new-password" class="text" name="user_password" value="<?php echo $object->user_password; ?>" maxlength="32" size="32" onKeyUp="checkPassword(this.value);" />
                </p>
                <p>
                    <?php $form->showLabel('Confirm Password', 'password_check'); ?>
                    <input id="password_check" type="password" autocomplete="new-password" class="text" name="password_check" value="<?php echo $object->user_password; ?>" maxlength="32" size="32" />
                </p>
            <?php } ?>
            <p>
                <?php $form->showLabel('Name', 'contact_first_name'); ?>
                <?php $form->showField('contact_first_name', $object->contact_first_name, array('maxlength' => 50)); ?>
                <?php $form->showField('contact_last_name', $object->contact_last_name, array('maxlength' => 50, 'aria-label' => $AppUI->_('Last Name'))); ?>
            </p>
            <p>
                <?php $form->showLabel('Company', 'contact_company'); ?>
                <?php
                echo arraySelect($companies, 'contact_company', 'class=text size=1', $object->contact_company);
                ?>
            </p>
            <p>
                <?php $form->showLabel('Department', 'dept_name'); ?>
                <input type="hidden" name="contact_department" value="<?php echo $object->contact_department; ?>" />
                <input id="dept_name" type="text" class="text" name="dept_name" value="<?php echo htmlspecialchars((string) $object->dept_name, ENT_QUOTES, 'UTF-8'); ?>" size="40" disabled="disabled" />
                <input type="button" class="button btn btn-primary btn-mini" value="<?php echo $AppUI->_('select dept'); ?>..." aria-label="<?php echo $AppUI->_('select dept') . '... ' . w2p_new_window_text(); ?>" onclick="popDept()" />
            </p>
            <?php
            $custom_fields = new w2p_Core_CustomFields('users', 'addedit', $object->user_id, 'edit');
            echo $custom_fields->getHTML();
            $form->showCancelButton();
            ?>
        </div>
        <div class="column right">
            <?php if ($canEdit && !$object_id) { ?>
                <p>
                    <?php $form->showLabel('User Role', 'user_role'); ?>
                    <?php echo arraySelect($roles_arr, 'user_role', 'size="1" class="text"', $object->_role, true); ?>
                </p>
            <?php } ?>
            <?php if (!$object_id) { ?>
                <p>
                    <?php $form->showLabel('Password Strength'); ?>
                <div id="password-strength" class="text">
                    <div id="progressBar"></div>
                </div>
                </p>
            <?php } ?>
            <p>
                <?php $form->showLabel('Email', 'contact_email'); ?>
                <?php $form->showField('contact_email', $object->contact_email, array('maxlength' => 255)); ?>
            </p>
            <p>
                <?php $form->showLabel('Email Signature', 'user_signature'); ?>
                <?php $form->showField('user_signature', $object->user_signature); ?>
            </p>
            <p>
                <?php $form->showLabel('Inform new user of account details?', 'send_user_mail'); ?>
                <input type="checkbox" value="1" name="send_user_mail" id="send_user_mail" />
            </p>
            <?php $form->showSaveButton(); ?>
        </div>
    </div>
</form>

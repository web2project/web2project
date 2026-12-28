<?php
/** @var w2p_Core_CAppUI $AppUI */
if (!defined('W2P_BASE_DIR')) {
    die('You should not access this file directly.');
}
$user_id = (int) w2PgetParam($_GET, 'user_id', 0);

$tab = $AppUI->processIntState('UserVwTab', $_GET, 'tab', 0);
$addPwT = $AppUI->processIntState('addProjWithTasks', $_POST, 'add_pwt', 0);

$user = new CUser();

if (!$user->load($user_id)) {
    $AppUI->redirect(ACCESS_DENIED);
}
$user->loadFull($user_id);
$canEdit   = $user->canEdit();
$canDelete = $user->canDelete();
$userStatus = $user->getStatus($user_id);
$canChangeStatus = $canEdit && $user_id !== (int) $AppUI->user_id && null !== $userStatus;

global $addPwT, $company_id, $dept_ids, $department, $min_view, $m, $a;

if ($user_id != $AppUI->user_id && !$perms->checkModuleItem('users', 'view', $user_id)) {
    $AppUI->redirect(ACCESS_DENIED);
}

$company_id = $AppUI->getState('UsrProjIdxCompany') !== null ? $AppUI->getState('UsrProjIdxCompany') : $AppUI->user_company;

$company_prefix = 'company_';

if (isset($_POST['department'])) {
    $AppUI->setState('UsrProjIdxDepartment', $_POST['department']);

    //if department is set, ignore the company_id field
    unset($company_id);
}
$department = $AppUI->getState('UsrProjIdxDepartment') !== null ? $AppUI->getState('UsrProjIdxDepartment') : $company_prefix . $AppUI->user_company;

//if $department contains the $company_prefix string that it's requesting a company and not a department.  So, clear the
// $department variable, and populate the $company_id variable.
if (!(strpos($department, $company_prefix) === false)) {
    $company_id = substr($department, strlen($company_prefix));
    $AppUI->setState('UsrProjIdxCompany', $company_id);
    unset($department);
}

$contact = new CContact();
$contact->contact_id = $user->user_contact;
$methods = $contact->getContactMethods();
$methodLabels = w2PgetSysVal('ContactMethods');

$countries = w2PgetSysVal('GlobalCountries');
// setup the title block
$titleBlock = new w2p_Theme_TitleBlock('View User', 'icon.png', $m);
$titleBlock->setObjectName((string) ($user->contact_display_name ?? ''));
$titleBlock->addCrumb('?m=' . $m, $m . ' list');
if ($canEdit || $user_id == $AppUI->user_id) {
    // A button like the title block's others; it opens the change password
    // window. The translations are lower case: capitalise the first letter.
    $changePassword = $AppUI->_('change password');
    $changePassword = mb_strtoupper(mb_substr($changePassword, 0, 1)) . mb_substr($changePassword, 1);
    $titleBlock->addCell('<button type="button" class="button btn btn-primary btn-sm" onclick="popChgPwd();return false">' . $changePassword . w2p_new_window_note() . '</button>');
    $titleBlock->addCrumb('?m=users&a=addedit&user_id='.$user_id, 'edit this user');
    $titleBlock->addCrumb('?m=contacts&a=addedit&contact_id='.$user->contact_id, 'edit this contact');
    if (w2p_System_Preferences::canEditFor($user_id)) {
        $titleBlock->addCrumb('?m=system&a=addeditpref&user_id='.$user_id, 'edit preferences');
    }
}
if ($canDelete) {
    $titleBlock->addDeleteButton('delete User', $canDelete);
}
$titleBlock->show();
?>
<script language="javascript" type="text/javascript">
    <?php
        // security improvement:
        // some javascript functions may not appear on client side in case of user not having write permissions
        // else users would be able to arbitrarily run 'bad' functions
        if ($canEdit || $user_id == $AppUI->user_id) {
    ?>
    function popChgPwd() {
        window.open( './index.php?m=public&a=chpwd&dialog=1&user_id=<?php echo $user->user_id; ?>', 'chpwd', 'top=250,left=250,width=350, height=220, scrollbars=no' );
    }
    <?php } ?>
    <?php if ($canDelete) { ?>
    // Called by the "delete User" crumb (w2p_Theme_TitleBlock::addCrumbDelete).
    function delIt() {
        if (confirm(<?php echo json_encode($AppUI->_('doDelete', UI_OUTPUT_RAW) . ' ' . $AppUI->_('User', UI_OUTPUT_RAW) . ' ' . $user->user_username . '?', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>)) {
            document.frmDelete.submit();
        }
    }
    <?php } ?>
</script>
<?php if ($canDelete) { ?>
<form name="frmDelete" action="./index.php?m=users" method="post" accept-charset="utf-8">
    <input type="hidden" name="dosql" value="do_user_aed" />
    <input type="hidden" name="del" value="1" />
    <input type="hidden" name="user_id" value="<?php echo (int) $user->user_id; ?>" />
</form>
<?php } ?>
<?php
$utypes = w2PgetSysVal('UserType');

include $AppUI->getTheme()->resolveTemplate('users/view');
if (null !== $userStatus) {
    echo '<div class="std view users"><p><strong>' . $AppUI->_('Status') . ':</strong> '
        . $AppUI->_('disabled' === $userStatus ? 'Disabled' : 'Active') . '</p>';
    if ($canChangeStatus) {
        echo '<form name="userStatus" action="./index.php?m=users" method="post" accept-charset="utf-8">';
        echo '<input type="hidden" name="user_id" value="' . $user_id . '" />';
        echo '<input type="hidden" name="dosql" value="do_user_status" />';
        if ('disabled' === $userStatus) {
            echo '<input type="hidden" name="status_action" value="enable" />';
            echo '<input type="submit" value="' . $AppUI->_('Enable') . '" class="button btn btn-primary btn-mini" />';
        } else {
            echo '<input type="hidden" name="status_action" value="disable" />';
            echo '<input type="submit" value="' . $AppUI->_('Disable') . '" class="button btn btn-primary btn-mini" />';
        }
        echo '</form>';
    }
    echo '</div>';
}
$titleBlock->showDeleteButton();

// tabbed information boxes
$min_view = true;
$tabBox = new CTabBox('?m=users&a=view&user_id='.$user_id, '', $tab);
$tabBox->add(W2P_BASE_DIR . '/modules/users/vw_usr_log', 'User Log');
$tabBox->add(W2P_BASE_DIR . '/modules/users/vw_usr_perms', 'Permissions');
$tabBox->add(W2P_BASE_DIR . '/modules/users/vw_usr_roles', 'Roles');
$tabBox->show();
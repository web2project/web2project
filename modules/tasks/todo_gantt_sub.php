<?php
/** @var w2p_Core_CAppUI $AppUI */
if (!defined('W2P_BASE_DIR')) {
	die('You should not access this file directly.');
}

global $AppUI, $tasks, $priorities;
global $m, $a, $date, $min_view, $other_users, $showPinned, $showArcProjs, $showHoldProjs, $showDynTasks, $showLowTasks, $showEmptyDate, $user_id;
$perms = &$AppUI->acl();
$canDelete = $perms->checkModuleItem($m, 'delete');
?>
<form name="form_buttons" method="post" action="index.php?<?php echo 'm=' . $m . '&a=' . $a . '&date=' . $date; ?>" accept-charset="utf-8">
    <?php // No show_form here: changing the user must not reset the filters (todo.php). ?>
    <div class="mb-2">
        <?php
        if ($other_users) {
            $selectedUser = w2PgetParam($_POST, 'show_user_todo', $AppUI->user_id);
            $users = $perms->getPermittedUsers('tasks');
            echo arraySelect($users, 'show_user_todo', 'class="text" aria-label="' . $AppUI->_('Show the to-do list of') . '" onchange="document.form_buttons.submit()"', $selectedUser);
        }
        ?>
    </div>
</form>
<?php
$min_view = true;
include W2P_BASE_DIR . '/modules/tasks/viewgantt.php';
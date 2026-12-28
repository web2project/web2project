<?php
/** @var w2p_Core_CAppUI $AppUI */
if (!defined('W2P_BASE_DIR')) {
	die('You should not access this file directly.');
}
// @todo    convert to template
// @todo    remove database query

global $AppUI, $m;

$display_last_login = !((int) w2PgetParam($_REQUEST, 'tab', 0));

$fieldList = array();
$fieldNames = array();

$fields = w2p_System_Module::getSettings('users', 'index_table');

if (count($fields) > 0) {
    $fieldList = array_keys($fields);
    $fieldNames = array_values($fields);
} else {
    // TODO: This is only in place to provide an pre-upgrade-safe
    //   state for versions earlier than v3.0
    //   At some point at/after v4.0, this should be deprecated
    $fieldList = array('contact_display_name', 'user_username',
        'company_name', 'dept_name');
    $fieldNames = array('Real Name', 'Login Name', 'Company', 'Department');
//TODO: This doesn't save the columns yet as we can't allow customization yet.
}
if ($display_last_login) {
    array_unshift($fieldList,  '');
    array_unshift($fieldNames, 'Login History');
}
$fields = array_combine($fieldList, $fieldNames);

$listTable = new w2p_Output_ListTable($AppUI);
echo $listTable->startTable('users');
$listTable->addBefore(1);
echo $listTable->buildHeader($fields, false, $m);

$types = w2PgetSysVal('UserType');
$customLookups = array('user_type' => $types);

$perms = &$AppUI->acl();

// Every listed user's latest login, read once for the list.
$lastLogins = (w2PgetParam($_REQUEST, 'tab', 0) == 0)
    ? __extract_from_vw_usr_last_logins(array_map('intval', array_column($users, 'user_id'))) : array();

foreach ($users as $row) {
	if ($perms->isUserPermitted($row['user_id']) != $canLogin) {
		continue;
	}
    $listTable->stageRowData($row);
?>
<tr>
    <td>
        <a href="./index.php?m=users&a=addedit&user_id=<?php echo $row['user_id']; ?>"><img src="<?php echo w2PfindImage('icons/stock_edit-16.png'); ?>" alt="<?php echo $AppUI->_('Edit') . ' ' . w2PformSafe($row['user_username']); ?>" /></a>
        <a href="./index.php?m=users&a=view&tab=1&user_id=<?php echo $row['user_id']; ?>"><img src="<?php echo w2PfindImage('obj/lock.gif'); ?>" alt="<?php echo $AppUI->_('Permissions') . ' ' . w2PformSafe($row['user_username']); ?>" /></a>
    </td>
	<?php if (w2PgetParam($_REQUEST, 'tab', 0) == 0) { ?>
	<td nowrap="nowrap">
	       <?php
           $user_logs = $lastLogins[(int) $row['user_id']] ?? array();

		if ($user_logs) {
			foreach ($user_logs as $row_log) {
				if ($row_log['online'] == '1') {
					// "Online, 4.1 hrs. (4.1 idle)": signed in for, and idle for, in hours.
					echo '<span class="w2p-text-success">' . $AppUI->_('Online') . ', '
						. number_format((float) $row_log['hours'], 1, '.', '') . ' ' . $AppUI->_('hrs.')
						. ' (' . number_format((float) $row_log['idle'], 1, '.', '') . ' ' . $AppUI->_('idle') . ')';
				} else {
					echo '<span class="w2p-text-danger">' . $AppUI->_('Offline');
				}
			}
		} else {
			echo '<span class="w2p-text-muted">' . $AppUI->_('Never Visited');
		}
		echo '</span>';
		?>
	</td>
<?php } ?>
	<td width="20%">
		<a href="mailto:<?php echo htmlspecialchars((string) $row['contact_email'], ENT_QUOTES, 'UTF-8'); ?>"><img src="<?php echo w2PfindImage('obj/email.gif'); ?>" alt="email" /></a>
        <?php echo htmlspecialchars((string) $row['contact_display_name'], ENT_QUOTES, 'UTF-8'); ?>
	</td>
    <?php
        // The login name from the row, as the _user cell would load it.
        echo ('' == $row['user_username']) ? '<td>-</td>'
            : '<td class="_user"><a href="?m=users&a=view&user_id=' . $row['user_id'] . '">' . htmlspecialchars((string) $row['user_username'], ENT_QUOTES, 'UTF-8') . '</a></td>';
        echo $listTable->createCell('contact_company', $row['contact_company']);
        echo $listTable->createCell('dept_name', $row['dept_name']);
    ?>
</tr>
<?php }

echo $listTable->endTable();
<?php
/** @var w2p_Core_CAppUI $AppUI */
if (!defined('W2P_BASE_DIR')) {
	die('You should not access this file directly.');
}

// check permissions
$perms = &$AppUI->acl();
$canEdit = canEdit('system');
if (!$canEdit) {
	$AppUI->redirect(ACCESS_DENIED);
}

$keys = __extract_from_syskeys_syskey();

$syskey_id = (int) w2PgetParam($_GET, 'syskey_id', 0);

$titleBlock = new w2p_Theme_TitleBlock('System Lookup Keys', 'myevo-weather.png', $m);
$titleBlock->addCrumb('?m=system', 'System Admin');
$titleBlock->show();
?>
<script language="javascript" type="text/javascript">
<?php
// security improvement:
// some javascript functions may not appear on client side in case of user not having write permissions
// else users would be able to arbitrarily run 'bad' functions
if ($canEdit) {
?>
function delIt(id) {
	if (confirm( '<?php echo $AppUI->_('doDelete', UI_OUTPUT_JS) . ' ' . $AppUI->_('System Lookup Key', UI_OUTPUT_JS) . '?'; ?>' )) {
		f = document.sysKeyFrm;
		f.del.value = 1;
		f.syskey_id.value = id;
		f.submit();
	}
}
<?php } ?>
</script>

<table class="tbl list syskeys">
<tr>
	<th><span class="visually-hidden"><?php echo $AppUI->_('Actions'); ?></span></th>
	<th><?php echo $AppUI->_('Name'); ?></th>
	<th colspan="2"><?php echo $AppUI->_('Label'); ?></th>
	<th><span class="visually-hidden"><?php echo $AppUI->_('Actions'); ?></span></th>
</tr>

<?php
// do the modules that are installed on the system
$s = '';
foreach ($keys as $row) {
	echo showRow_keys($row['syskey_id'], $row['syskey_name'], $row['syskey_label'], $canEdit);
}
// add in the new key row:
if ($syskey_id == 0) {
	echo showRow_keys();
}
?>
</table>
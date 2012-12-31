<?php /* $Id: index.php 202 2008-08-11 22:35:39Z pedroix $ $URL: https://web2project.svn.sourceforge.net/svnroot/web2project/branches/v1.0-rc1/modules/system/index.php $ */
if (!defined('W2P_BASE_DIR')) {
	die('You should not access this file directly.');
}

if (!canEdit('system')) {
	$AppUI->redirect(ACCESS_DENIED);
}

$titleBlock = new w2p_Theme_TitleBlock($AppUI->_('Upgrade System'), 'control-center.png', $m, $m . '.' . $a);
$titleBlock->addCrumb('?m=system', 'system admin');
$titleBlock->show();
?>

<table class="std update" width="100%" border="0" cellpadding="0" cellspacing="5">
	<tr>
		<td class="title">Step 2: Update Modules</td>
	</tr>
    <tr><td>
        <ul>
        <?php
            $modules = new w2p_Core_Module();
            $upgradedModules = $modules->upgradeModules();

            if (count($upgradedModules) > 0) {
                foreach ($upgradedModules as $module => $version) {
                    echo "<li>The $module module was upgraded to v$version</li>";
                }
            } else {
                echo "<li>No module upgrades were applied</li>";
            }
        ?>
        </ul>
    </td></tr>
</table>
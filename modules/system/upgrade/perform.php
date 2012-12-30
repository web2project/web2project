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
		<td class="title">Step 2: Update Database</td>
	</tr>
    <tr><td>
        <ul>
        <?php
            $system = new CSystem();
            $errorMessages = $system->upgradeSystem();
            $updatesApplied = $system->getUpdatesApplied();

            $modules = new w2p_Core_Module();
            $upgradedModules = $modules->upgradeModules();

            if (count($updatesApplied) > 0) {
                foreach ($updatesApplied as $update) {
                    echo "<li>Database update - $update - was applied</li>";
                }
            } else {
                echo "<li>No core system upgrades were applied</li>";
            }
            if (count($upgradedModules) > 0) {
                foreach ($upgradedModules as $module => $version) {
                    echo "<li>The $module module was upgraded to v$version</li>";
                }
            } else {
                echo "<li>No module upgrades were applied</li>";
            }

            if (count($errorMessages) > 0) {
                echo "<li class=error>There were " . count($errorMessages) . " errors in the system upgrade.</li>";
                foreach ($errorMessages as $message) {
                    echo "<li class=error>$message</li>";
                }
                echo "<li>Note: Errors noting 'Duplicate entry', 'Table already exists', or 'Unknown table' may not be problems.</li>";
            } else {
                echo "<li>Your system upgrade went smoothly without any errors.</li>";
            }
        ?>
        </ul>
    </td></tr>
</table>
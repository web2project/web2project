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

$failedImg = w2PshowImage('log-error.gif', 16, 16, $AppUI->_('Failed'));
$okImg = w2PshowImage('log-notice.gif', 16, 16, $AppUI->_('OK'));

$continue = true;
?>
<style>
.update td {
    font-size: medium;
}
.update img {
    float: left;
}
.title {
    padding-top: 15px;
}
</style>
<table class="tbl list update">
	<tr>
		<td class="title" colspan="2">Step 1: Check Module Requirements</td>
	</tr>
    <tr>
		<td colspan="2">
			There is a check for (minimum) module requirements appended below
            for troubleshooting. Since these are updates to existing modules
            instead of newly installed ones, all requirements should be met, but
            it never hurts checking anyway.
		</td>
	</tr>
    <tr><td class="title" colspan="2">Updating these modules</td></tr>
    <?php
    $module = new w2p_Core_Module();
    $modules = $module->getModules();

    foreach ($modules as $row) {
        $setup_exists = file_exists(W2P_BASE_DIR . '/modules/' . $row['mod_directory'] . '/setup.php');
        if ($setup_exists) {
            include_once (W2P_BASE_DIR . '/modules/' . $row['mod_directory'] . '/setup.php');
            if (version_compare($row['mod_version'], $config['mod_version'], '<') && $canEdit) {
                echo '<tr>';
                echo '<td class="item">' . $row['mod_name'] . '</td>';
                echo '<td>From v' . $row['mod_version'] . ' to v' . $config['mod_version'] . '</td>';
                echo '</tr>';

                $requirements = $config['requirements'];
                if (count($requirements)) {
                    $setupclass = $config['mod_setup_class'];
                    $setup = new $setupclass($AppUI, $config);
                    echo '<tr>';
                    echo '<td>Checking Requirements:</td>';
                    echo '<td>';
                    if ($setup->_checkRequirements()) {
                        echo "<b class='ok'>$okImg</b> <span class='item'>(all requirements met)</span>";
                    } else {
                        $continue = false;
                        echo '<b class="error">'.$failedImg.'&nbsp;';
                        $errors = $setup->getErrors();
                        foreach ($errors as $error) {
                            echo $error . '<br />';
                        }
                        echo '</b>';
                    }
                    echo '</td>';
                    echo '</tr>';
                }
            } else {
                echo '<tr>';
                echo '<td class="item">' . $row['mod_name'] . '</td>';
                echo '<td>No update required</td>';
                echo '</tr>';
            }
        }
    }
    ?>
	<tr>
		<td colspan="2">&nbsp;</td>
	</tr>
	<tr>
        <td colspan="2" align="center">
            <form action="<?php echo $baseUrl; ?>/index.php?m=system&u=upgrade&a=update" method="post" name="form" id="form" accept-charset="utf-8">
                <?php if ($continue) { ?>
                    <input class="button" type="submit" name="next" value="Perform Upgrade &raquo;" />
                <?php } else { ?>
                    <input class="button" type="button" value="Upgrade Stopped" onClick="alert('The above issues must be fixed before continuing.')" />
                <?php } ?>
            </form>
        </td>
    </tr>
</table>
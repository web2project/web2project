<?php
/** @var w2p_Core_CAppUI $AppUI */
if (!defined('W2P_BASE_DIR')) {
	die('You should not access this file directly.');
}
$perms = &$AppUI->acl();
if (!canView('system')) { // let's see if the user has sys access
	$AppUI->redirect(ACCESS_DENIED);
}
//TODO: fix the capitalization of 'system admin' vs 'System Admin' throughout this module

$titleBlock = new w2p_Theme_TitleBlock('System Administration', 'icon.png', $m);
$titleBlock->show();

?>
<div class="std">
    <div class="left main">
        <div class="left icon">
            <?php echo w2PshowImage('control-center.png', 42, 42, ''); ?>
        </div>
        <div class="left">
            <span class="subtitle"><?php echo $AppUI->_('System Status'); ?></span><br />
            <a href="?m=system&a=systemconfig"><?php echo $AppUI->_('System Configuration'); ?></a>
            <?php
            $system = new CSystem();
            if ('admin@web2project.net' == w2PgetConfig('admin_email', 'admin@web2project.net')) {
                ?><br />
                <a href="?m=system&a=systemconfig#admin_email" class="text-decoration-underline"><?php echo $AppUI->_('Set the Admin Email Address'); ?></a> -
                <span class="error"><?php echo $AppUI->_('Please set an email address for your Web2project Administrator.'); ?></span>
                <?php
            }
            echo '<br />';
            if ($system->upgradeRequired()) {
                ?><br />
                <a href="?m=system&u=upgrade"><?php echo $AppUI->_('Apply System Updates'); ?></a> -<br />
                <span class="error"><?php echo $AppUI->_('Your upgrade is not complete. Please apply the updates immediately.'); ?></span>
                <?php
            } else {
                echo $AppUI->_('All installed update scripts have been executed.');
            }
            echo '<br />';
            $tzName = w2PgetConfig('system_timezone');
            if(strlen($tzName) == 0) {
                $tzName = ini_get('date.timezone');
            }
            if (strlen($tzName) > 0) {
                $time = new DateTimeZone($tzName);
                $x = new DateTime();
                $offset = $time->getOffset($x);
                $offset = ($offset >= 0) ? '+'.$offset/3600 : $offset/3600;
                echo $AppUI->_('Your system has a default timezone of GMT'.$offset.'.');
            } else {
              ?>
              <a href="?m=system&a=systemconfig#system_timezone"><?php echo $AppUI->_('Select a Timezone'); ?></a> -
              <span class="error"><?php echo $AppUI->_('You do not have a default server timezone selected. Please select one immediately.'); ?></span>
              <?php
            }
            echo '<br />';
            $availableVersion = w2PgetConfig('available_version', '');
            if (version_compare($AppUI->getVersion(), $availableVersion, '<')) {
                ?>
                <a href="https://github.com/web2project/" target="_new"><?php echo $AppUI->_('Upgrade Available!'); ?></a> -
                <span class="error"><?php echo $AppUI->_('Your system should be upgraded to v'.$availableVersion.'.  Please upgrade at your earliest convenience.'); ?></span>
                <?php
            } else {
                echo $AppUI->_('Your system is the latest version available.');
            }
            ?>
            <div id="w2p-files-exposed" class="error" style="display: none;">
                <br /><?php echo $AppUI->_('Uploaded files can be downloaded directly from the files folder, without logging in. Block the files folder in your web server configuration.'); ?>
                <a href="https://docs.web2project.net/docs/server-configuration.html#files-and-folders" target="_blank" rel="noopener"><?php echo $AppUI->_('How to do this'); ?></a>
            </div>
            <script type="text/javascript">
            // The web server must refuse every direct request to files/ (the
            // .htaccess files do this on Apache; nginx needs its own rule).
            // The check runs from the browser, so it sees what visitors see.
            (function () {
                if (!window.fetch) { return; }
                ['./files/index.html', './files/temp/index.html'].forEach(function (url) {
                    fetch(url, {cache: 'no-store', credentials: 'omit', redirect: 'manual'}).then(function (r) {
                        if (r.ok) { document.getElementById('w2p-files-exposed').style.display = ''; }
                    }).catch(function () {});
                });
            })();
            </script>
        </div>
    </div>
    <div class="right main">
        <div class="left icon">
            <?php echo w2PshowImage('myevo-weather.png', 42, 42, ''); ?>
        </div>
        <div class="left">
            <span class="subtitle"><?php echo $AppUI->_('Preferences'); ?></span><br />
            <a href="?m=system&a=addeditpref"><?php echo $AppUI->_('Default User Preferences'); ?></a><br />
            <a href="?m=system&u=syskeys&a=keys"><?php echo $AppUI->_('System Lookup Keys'); ?></a><br />
            <a href="?m=system&u=syskeys"><?php echo $AppUI->_('System Lookup Values'); ?></a><br />
            <a href="?m=system&u=customfields"><?php echo $AppUI->_('Custom Field Editor'); ?></a><br />
        </div>
    </div>

    <div class="clear"></div>

    <div class="left main">
        <div class="left icon">
            <?php echo w2PshowImage('power-management.png', 42, 42, ''); ?>
        </div>
        <div class="left">
            <span class="subtitle"><?php echo $AppUI->_('Modules'); ?></span><br />
            <a href="?m=system&u=modules"><?php echo $AppUI->_('View Modules'); ?></a>
        </div>
    </div>
    <div class="right main">
        <div class="left icon">
            <?php echo w2PshowImage('rdf2.png', 42, 42, ''); ?>
        </div>
        <div class="left">
            <span class="subtitle"><?php echo $AppUI->_('Language Support'); ?></span><br />
            <a href="?m=system&a=translate"><?php echo $AppUI->_('Translation Management'); ?></a>
        </div>
    </div>

    <div class="clear"></div>

    <div class="left main">
        <div class="left icon">
            <?php echo w2PshowImage('main-settings.png', 42, 42, ''); ?>
        </div>
        <div class="left">
            <span class="subtitle"><?php echo $AppUI->_('Administration'); ?></span><br />
            <a href="?m=system&u=roles"><?php echo $AppUI->_('User Roles'); ?></a><br />
            <a href="?m=system&a=acls_view"><?php echo $AppUI->_('Users Permissions Information'); ?></a><br />
            <a href="?m=system&a=phpinfo&suppressHeaders=1" target="_blank"><?php echo $AppUI->_('PHP Info'); ?></a>
        </div>
    </div>
    <?php if (w2PgetConfig('budget_info_display', false)) { ?>
    <div class="right main">
        <div class="left icon">
            <?php echo w2PshowImage('control-center.png', 42, 42, ''); ?>
        </div>
        <div class="left">
            <span class="subtitle"><?php echo $AppUI->_('Budgeting Setup'); ?></span><br />
            <a href="?m=system&a=billingcode"><?php echo $AppUI->_('Billing Code Table'); ?></a><br />
            <a href="?m=system&a=budgeting"><?php echo $AppUI->_('Setup Budgets'); ?></a>
        </div>
    </div>
    <?php } ?>
</div>

<?php
/** @var w2p_Core_CAppUI $AppUI */
use Web2project\Security\SecretStore;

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
            if (!SecretStore::hasValidKey()) {
                ?>
                <br />
                <span class="error"><?php echo $AppUI->_('W2P_APP_KEY is missing or invalid. Configure a base64-encoded 32-byte key in the process environment or includes/config.php before using stored secrets.'); ?></span>
                <?php
            }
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
            // Entries the event queue gave up on (#645).
            $deadEntries = (new w2p_System_EventQueue())->countDead();
            if ($deadEntries) {
                ?><br />
                <a href="?m=system&a=event_queue" class="text-decoration-underline"><?php echo $AppUI->_('Event Queue'); ?></a> -
                <span class="error"><?php echo $AppUI->_('Dead event queue entries:') . ' ' . $deadEntries . '. ' . $AppUI->_('They no longer run; retry or delete them.'); ?></span>
                <?php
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
            // The update check's results (#576); see CSystem::hook_cron().
            $availableVersion = (string) w2PgetConfig('available_version', '');
            $lastCheck = (string) w2PgetConfig('system_update_last_check', '');
            if (!w2PgetConfig('system_update_check', true)) {
                echo $AppUI->_('Update checks are turned off.');
                ?> <a href="?m=system&a=systemconfig#system_update_check"><?php echo $AppUI->_('Change this'); ?></a><?php
            } else {
                if ('' != $availableVersion && version_compare($AppUI->getVersion(), $availableVersion, '<')) {
                    $releaseUrl = CSystem::releaseUrl(array('url' => (string) w2PgetConfig('available_version_url', '')));
                    if ('' == $releaseUrl) {
                        $releaseUrl = 'https://github.com/web2project/web2project/releases';
                    }
                    $securityRelease = ('1' === (string) w2PgetConfig('available_version_security', '0'));
                    ?>
                    <a href="<?php echo htmlspecialchars($releaseUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener"><?php echo $AppUI->_('Upgrade Available!'); ?><?php echo w2p_new_window_note(); ?></a> -
                    <span class="error"><?php
                        echo $AppUI->_('Your system should be upgraded to version') . ' ' . htmlspecialchars($availableVersion, ENT_QUOTES, 'UTF-8') . '. ';
                        echo $securityRelease ? $AppUI->_('This release fixes security problems. Please upgrade now.')
                            : $AppUI->_('Please upgrade at your earliest convenience.');
                    ?></span>
                    <?php
                } elseif ('' != $availableVersion) {
                    echo $AppUI->_('Your system is the latest version available.');
                }
                // 029 seeds the last check with 2001-01-01: no check has worked yet.
                $checked = strtotime($lastCheck);
                if (false === $checked || $checked < strtotime('2002-01-01')) {
                    echo ' ' . $AppUI->_('No update check has completed yet.');
                } else {
                    echo ' ' . $AppUI->_('Last checked for updates:') . ' ' . htmlspecialchars(date('Y-m-d H:i', $checked), ENT_QUOTES, 'UTF-8');
                }
            }
            ?>
            <div id="w2p-files-exposed" class="error" style="display: none;">
                <br /><?php echo $AppUI->_('Uploaded files can be downloaded directly from the files folder, without logging in. Block the files folder in your web server configuration.'); ?>
                <a href="https://docs.web2project.net/docs/server-configuration.html#files-and-folders" target="_blank" rel="noopener"><?php echo $AppUI->_('How to do this'); ?><?php echo w2p_new_window_note(); ?></a>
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
            <a href="?m=system&a=phpinfo"><?php echo $AppUI->_('PHP Info'); ?></a><br />
            <a href="?m=system&a=event_queue"><?php echo $AppUI->_('Event Queue'); ?></a>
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

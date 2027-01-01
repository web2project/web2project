<?php
// Function to scan the event queue and execute any functions required.
require_once 'base.php';
require_once W2P_BASE_DIR . '/includes/config.php';
require_once W2P_BASE_DIR . '/includes/main_functions.php';
w2PsendSecurityHeaders();
require_once W2P_BASE_DIR . '/includes/db_adodb.php';

$defaultTZ = w2PgetConfig('system_timezone', 'UTC');
date_default_timezone_set($defaultTZ);

$AppUI = new w2p_Core_CAppUI();
$AppUI->setUserLocale();

// One scanner at a time: when cron starts this while the last run is still
// sending mail or running a module's cron hook, the new run stops here.
if (!w2p_System_EventQueue::tryLock('queuescanner')) {
    exit(0);
}

try {
    $queue = new w2p_System_EventQueue();
    $queue->scan();

    /*
     This is the first piece of a simple hook system to allow for regularly
     scheduled maintenance tasks to occur.  This could be data validation and
     cleanup, sending email notifications, or workflow related tasks.
    */

    $hooks = new w2p_System_HookHandler($AppUI);
    $hooks->process('cron');
} finally {
    w2p_System_EventQueue::releaseLock('queuescanner');
}
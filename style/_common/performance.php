<?php
/** @var w2p_Core_CAppUI $AppUI */
if (!defined('W2P_BASE_DIR')) {
    die('You should not access this file directly.');
}

$db_info = $db->ServerInfo();
print ('<div class="container-fluid text-center mb-3 system-info">');
print ('<div class="card">');
print ('    <div class="card-header fw-bold">System Environment</div>');
print ('    <div class="card-body py-2">');
print ('        <p><b>web2Project ' . $AppUI->getVersion() . '</b></p>');
print ('        <p>PHP version nr: ' . PHP_VERSION . '</p>');
print ('        <p>DB provider and version nr: ' . $db->dataProvider . ' ' . $db_info['version']. ' (' . $db_info['description'] . ')</p>');
print ('        <p>DB Table Prefix: "' . w2PgetConfig('dbprefix') . '"</p>');
print ('        <p>Web Server: ' . safe_get_env('SERVER_SOFTWARE') . '</p>');
print ('        <p>Server Protocol | Gateway Interface: ' . safe_get_env('SERVER_PROTOCOL') . ' | ' . safe_get_env('GATEWAY_INTERFACE') . '</p>');
print ('        <p>Client Browser: ' . safe_get_env('HTTP_USER_AGENT') . '</p>');
print ('        <p>URL Query: ' . safe_get_env('QUERY_STRING') . '</p>');

$right_now_is = new w2p_Utilities_Date();
print ('        <p>Server Time | Timezone: ' . $right_now_is->format(FMT_DATERFC822) . ' | ' . date('T') . '</p>');
print ('        <p>PHP Max. Execution Time: ' . ini_get('max_execution_time') . ' seconds</p>');
print ('        <p>Memory Limit: ' . (ini_get('memory_limit') ? str_replace('M', ' Mb', ini_get('memory_limit')) : 'Not Defined') . '</p>');
print ('    </div>');
print ('    <div class="card-header border-top fw-bold">Performance</div>');
print ('    <div class="card-body py-2">');
print ('        <p>Memory Used: ' . sprintf('%01.2f Mb', memory_get_usage() / pow(1024, 2)) . '</p>');
print ('        <p>Memory Unused: ' . sprintf('%01d Kb', (memory_get_usage() - $w2p_performance_memory_marker) / 1024) . '</p>');
print ('        <p>Memory Peak: ' . sprintf('%01d Kb', (memory_get_peak_usage() - $w2p_performance_memory_marker) / 1024) . '</p>');
print ('        <p>Page (Buffer) Size: ' . sprintf('%01.2f kb', ob_get_length() / 1024) . '</p>');
printf('        <p>Setup in %.3f seconds</p>', $w2p_performance_setuptime);
printf('        <p>ACLs checked in %.3f seconds</p>', $w2p_performance_acltime);
print ('        <p>ACLs nr of checks: ' . $w2p_performance_aclchecks . '</p>');
printf('        <p>w2P Data checked in %.3f seconds</p>', $w2p_performance_dbtime);
print ('        <p>w2P DBQueries executed: ' . $w2p_performance_dbqueries . ' queries</p>');
print ('        <p>w2P Old Queries executed: ' . $w2p_performance_old_dbqueries . ' queries</p>');
print ('        <p>w2P Total Queries executed: ' . (int)($w2p_performance_old_dbqueries + $w2p_performance_dbqueries) . ' queries</p>');
printf('        <p><b>Page generated in %.3f seconds</b></p>', (array_sum(explode(' ', microtime())) - $w2p_performance_time));
print ('    </div>');
print ('</div>');
print ('</div>');
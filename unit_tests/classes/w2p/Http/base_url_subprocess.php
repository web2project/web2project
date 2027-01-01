<?php
/**
 * Loads base.php with a given server array and environment, and prints
 *   W2P_BASE_URL and the server values TrustedProxiesTest checks, as JSON.
 *
 *   php base_url_subprocess.php '<json server array>' ['<W2P_TRUSTED_PROXIES>']
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

chdir(dirname(__DIR__, 4));
foreach (array('HTTPS', 'HTTP_HOST', 'SERVER_PORT', 'SERVER_NAME', 'REMOTE_ADDR', 'W2P_TRUSTED_PROXIES') as $name) {
    unset($_SERVER[$name]);
}
foreach (json_decode($argv[1], true) as $name => $value) {
    $_SERVER[$name] = $value;
}
if (isset($argv[2])) {
    putenv('W2P_TRUSTED_PROXIES=' . $argv[2]);
} else {
    putenv('W2P_TRUSTED_PROXIES');
}
require_once './base.php';

$keys = array('HTTPS', 'HTTP_HOST', 'SERVER_PORT', 'REMOTE_ADDR', 'W2P_PROXY_ADDR');
echo json_encode(array('base_url' => W2P_BASE_URL) + array_intersect_key($_SERVER, array_flip($keys)));

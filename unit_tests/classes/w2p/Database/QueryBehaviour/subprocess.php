<?php
/**
 * Runs one w2p_Database_Query call that ends the PHP process, so a probe
 *   can record what it printed and its exit status. Used by probes.php.
 *
 *   php subprocess.php <case>
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

chdir(dirname(__DIR__, 5));
if (0 === strpos($argv[1] ?? '', 'performance')) {
    // base.php defines it as false; defined first, this one stays.
    define('W2P_PERFORMANCE_DEBUG', true);
}
require_once './base.php';
require_once W2P_BASE_DIR . '/includes/main_functions.php';
require_once W2P_BASE_DIR . '/includes/config.php';
require_once W2P_BASE_DIR . '/unit_tests/test-db.php';
$w2Pconfig = w2p_unit_test_db_config($w2Pconfig);
require_once W2P_BASE_DIR . '/includes/db_adodb.php';

class w2p_QueryBehaviour_Sub
{
    public $a = 'a';
}

$q = new w2p_Database_Query();
$o = new w2p_QueryBehaviour_Sub();
switch ($argv[1] ?? '') {
    case 'bindHashToObject: string hash':
        $r = $q->bindHashToObject('nope', $o);
        break;
    case 'bindHashToObject: null hash':
        $r = $q->bindHashToObject(null, $o);
        break;
    case 'bindHashToObject: null object':
        $n = null;
        $r = $q->bindHashToObject(array('a' => 1), $n);
        $o = $n;
        break;
    case 'bindHashToObject: string object':
        $n = 'text';
        $r = $q->bindHashToObject(array('a' => 1), $n);
        $o = $n;
        break;
    case 'performance indirect':
        $q->direct_query = false;
        // no break
    case 'performance':
        global $w2p_performance_dbtime, $w2p_performance_dbqueries, $w2p_performance_old_dbqueries;
        $counts = array();
        $q->addTable('users');
        $q->addQuery('user_id');
        $q->loadList();
        $counts[] = array($w2p_performance_dbqueries, $w2p_performance_old_dbqueries, $w2p_performance_dbtime > 0);
        $q->addTable('users');
        $q->addQuery('count(*)');
        $q->loadResult();
        $q->addTable('no_such_table');
        $q->addQuery('x');
        $q->exec();
        $counts[] = array($w2p_performance_dbqueries, $w2p_performance_old_dbqueries, $w2p_performance_dbtime > 0);
        $q->addTable('users');
        $q->addQuery('user_id');
        $q->loadHashList();
        $q->loadColumn();
        $counts[] = array($w2p_performance_dbqueries, $w2p_performance_old_dbqueries);
        echo json_encode($counts);
        exit(0);
    default:
        echo 'unknown case';
        exit(9);
}
echo "\nreturned: ", var_export($r, true), "\nobject: ", var_export($o, true), "\n";

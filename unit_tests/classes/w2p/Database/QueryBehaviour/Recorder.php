<?php
/**
 * Runs the w2p_Database_Query behaviour probes and records what each one
 *   observes: its result, the public state of the query objects, anything
 *   echoed, PHP notices and warnings, lines written to the error log,
 *   messages set on $AppUI and how many queries were sent to the database.
 *
 * The recording made with the original class is kept in expected.json, and
 *   QueryBehaviourTest compares every run against it, so a replacement class
 *   has to behave the same way from the outside.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

class w2p_QueryBehaviour_Recorder
{
    const TABLE = 'qb_items';
    const OTHER = 'qb_tags';

    /** @var string|null */
    private $logFile = null;

    /**
     * @return array name => callable(w2p_QueryBehaviour_Recorder): mixed
     */
    public static function probes()
    {
        return require __DIR__ . '/probes.php';
    }

    /**
     * A new query object.
     *
     * @param mixed $prefix  passed on to the constructor when given
     *
     * @return w2p_Database_Query
     */
    public function q($prefix = null)
    {
        return (func_num_args()) ? new w2p_Database_Query($prefix) : new w2p_Database_Query();
    }

    /**
     * The SQL a query builds, and its public state afterwards.
     */
    public function sql($q, $clear = false)
    {
        $sql = $q->prepare($clear);

        return array('sql' => $sql, 'state' => $this->state($q));
    }

    /**
     * The public properties of a query object, made comparable.
     */
    public function state($q)
    {
        return get_object_vars($q);
    }

    /**
     * Runs a raw statement on the shared connection, outside the class
     *   being tested.
     */
    public function raw($sql)
    {
        global $db;

        return $db->Execute($sql);
    }

    /**
     * The rows of a table, read outside the class being tested.
     */
    public function rows($table = self::TABLE)
    {
        global $db, $ADODB_FETCH_MODE;

        $mode = $ADODB_FETCH_MODE;
        $ADODB_FETCH_MODE = ADODB_FETCH_ASSOC;
        $rs = $db->Execute('SELECT * FROM `' . $table . '` ORDER BY 1');
        $ADODB_FETCH_MODE = $mode;
        $rows = array();
        while ($rs && !$rs->EOF) {
            $rows[] = $rs->fields;
            $rs->MoveNext();
        }

        return $rows;
    }

    /**
     * A table's definition, read outside the class being tested.
     */
    public function definition($table)
    {
        global $db;

        $rs = $db->Execute('SHOW CREATE TABLE `' . $table . '`');
        if (!$rs || $rs->EOF) {
            return null;
        }
        $row = array_values($rs->fields);

        return preg_replace('/ AUTO_INCREMENT=\d+/', '', $row[1]);
    }

    /**
     * Puts the scratch tables back to a known state.
     */
    public function resetData()
    {
        $this->raw('DROP TABLE IF EXISTS `' . self::TABLE . '`');
        $this->raw('DROP TABLE IF EXISTS `' . self::OTHER . '`');
        $this->raw('DROP TABLE IF EXISTS `qb_made`');
        $this->raw('DROP TABLE IF EXISTS `qb_copy`');
        $this->raw('CREATE TABLE `' . self::TABLE . '` (' .
            '`id` int(11) NOT NULL AUTO_INCREMENT, ' .
            '`name` varchar(50) NOT NULL DEFAULT \'\', ' .
            '`qty` int(11) NOT NULL DEFAULT 0, ' .
            '`price` decimal(10,2) DEFAULT NULL, ' .
            '`note` text DEFAULT NULL, ' .
            '`created` datetime DEFAULT NULL, ' .
            'PRIMARY KEY (`id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $this->raw("INSERT INTO `" . self::TABLE . "` (id, name, qty, price, note, created) VALUES " .
            "(1, 'alpha', 3, 1.50, NULL, '2026-01-02 03:04:05'), " .
            "(2, 'beta', 0, 0.00, 'b note', NULL), " .
            "(3, 'O''Brien', 7, 12.25, 'has \\\\ slash', '2025-12-31 23:59:59'), " .
            "(4, 'delta', 3, NULL, '', '2026-06-30 12:00:00')");
        $this->raw('CREATE TABLE `' . self::OTHER . '` (' .
            '`tag_id` int(11) NOT NULL AUTO_INCREMENT, ' .
            '`tag_item` int(11) NOT NULL DEFAULT 0, ' .
            '`tag_name` varchar(20) NOT NULL DEFAULT \'\', ' .
            'PRIMARY KEY (`tag_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $this->raw("INSERT INTO `" . self::OTHER . "` (tag_id, tag_item, tag_name) VALUES " .
            "(1, 1, 'red'), (2, 1, 'blue'), (3, 3, 'red'), (4, 9, 'orphan')");
    }

    public function dropData()
    {
        foreach (array(self::TABLE, self::OTHER, 'qb_made', 'qb_copy') as $table) {
            $this->raw('DROP TABLE IF EXISTS `' . $table . '`');
        }
    }

    /**
     * Runs one probe and returns everything it observed.
     */
    public function run($name, callable $probe)
    {
        global $AppUI, $ADODB_FETCH_MODE, $w2p_performance_dbqueries;

        $this->resetData();
        $ADODB_FETCH_MODE = ADODB_FETCH_BOTH;

        $this->logFile = tempnam(sys_get_temp_dir(), 'qb');
        $oldLog = ini_set('error_log', $this->logFile);
        $AppUI->msg = '';
        $AppUI->msgNo = 0;
        $queries = (int) $w2p_performance_dbqueries;

        $notices = array();
        set_error_handler(function ($no, $str) use (&$notices) {
            $notices[] = array($no, $str);

            return true;
        });
        ob_start();
        $result = null;
        $exception = null;
        try {
            $result = $probe($this);
        } catch (Throwable $e) {
            $exception = array(get_class($e), $e->getMessage());
        }
        $output = ob_get_clean();
        restore_error_handler();
        ini_set('error_log', $oldLog);

        // A debug backtrace (dprint() at a debug level above 0) lists the
        // calls that led there, which depend on the caller and on how the
        // class is built inside; only that there was one is compared.
        $kept = array();
        foreach ($notices as $notice) {
            if (E_USER_WARNING === $notice[0] && preg_match('/^\d+ \S*:\d+ [\w\\\\]*\(\)$/', $notice[1])) {
                if (!$kept || '<backtrace>' !== end($kept)[1]) {
                    $kept[] = array(E_USER_WARNING, '<backtrace>');
                }
                continue;
            }
            $kept[] = $notice;
        }
        $notices = $kept;

        $log = array();
        foreach (file($this->logFile) as $line) {
            $log[] = rtrim(preg_replace('/^\[[^\]]*\] /', '', $line), "\n");
        }
        unlink($this->logFile);

        $observed = array(
            'result' => $this->normalise($result),
            'output' => $this->text($output),
            'notices' => $this->normalise($notices),
            'log' => $this->normalise($log),
            'appui' => array($this->text((string) $AppUI->msg), $AppUI->msgNo),
            'queries' => (int) $w2p_performance_dbqueries - $queries,
            'fetchMode' => $ADODB_FETCH_MODE,
        );
        if ($exception) {
            $observed['exception'] = $this->normalise($exception);
        }
        $AppUI->msg = '';
        $AppUI->msgNo = 0;

        return $observed;
    }

    /**
     * Makes a value comparable as JSON: objects become their class and
     *   public properties (database handles and result sets their class
     *   only), and times that change from run to run are masked.
     */
    public function normalise($value, $depth = 0)
    {
        if ($depth > 30) {
            return '<deep>';
        }
        if (is_object($value)) {
            $class = get_class($value);
            if ($value instanceof ADOConnection || $value instanceof ADORecordSet || $value instanceof mysqli) {
                return array('__class' => $this->className($class));
            }
            $props = array();
            foreach (get_object_vars($value) as $k => $v) {
                $props[$k] = $this->normalise($v, $depth + 1);
            }

            return array('__class' => $class, 'props' => $props);
        }
        if (is_array($value)) {
            if (array_is_list($value)) {
                $out = array();
                foreach ($value as $v) {
                    $out[] = $this->normalise($v, $depth + 1);
                }

                return $out;
            }
            $pairs = array();
            foreach ($value as $k => $v) {
                $pairs[] = array($k, $this->normalise($v, $depth + 1));
            }

            return array('__map' => $pairs);
        }
        if (is_resource($value)) {
            return '<resource>';
        }
        if (is_string($value)) {
            return $this->text($value);
        }
        if (is_float($value)) {
            return array('__float' => $value);
        }

        return $value;
    }

    private function className($class)
    {
        // The driver classes depend on the ADOdb version, not on Query.
        if (0 === strpos($class, 'ADORecordSet')) {
            return 'ADORecordSet';
        }
        if (0 === strpos($class, 'ADODB_') || 0 === strpos($class, 'ADOConnection')) {
            return 'ADOConnection';
        }

        return $class;
    }

    private function text($s)
    {
        $s = preg_replace('/\d{4}-\d\d-\d\d \d\d:\d\d:\d\d/', '<DATETIME>', $s);
        $s = preg_replace('/\b\d+\.\d{3,}\b/', '<SECONDS>', $s);
        // Where web2project is installed and where in the class a message
        // comes from aren't behaviour, so a recording works in any checkout.
        $s = str_replace(rtrim(W2P_BASE_DIR, '/') . '/', '<W2P_BASE_DIR>/', $s);
        $s = preg_replace('/([A-Za-z_]+\.class\.php)\(\d+\)/', '$1(<LINE>)', $s);
        // PHP 8.4 names closures by file and line ({closure:file.php:12});
        // earlier versions write {closure}.
        $s = preg_replace('/\{closure:[^}]*\}/', '{closure}', $s);

        return $s;
    }
}

<?php

/**
 * A thin wrapper around the ADOdb connection: connecting, the last error, and
 * failure descriptions that never include SQL or the database's own message.
 */
class w2p_Database_Connection
{
    protected $db = null;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function connect($host, $dbname, $user = 'root', $passwd = '', $persist = false)
    {
        global $ADODB_FETCH_MODE;

        switch (strtolower(trim(w2PgetConfig('dbtype')))) {
            default:
                //mySQL
                if ($persist) {
                    $this->db->PConnect($host, $user, $passwd, $dbname) or die('FATAL ERROR: Connection to database server failed');
                } else {
                    $this->db->Connect($host, $user, $passwd, $dbname) or die('FATAL ERROR: Connection to database server failed');
                }
                /*
                 * MySQL 5.7+ enables ONLY_FULL_GROUP_BY by default. Many queries
                 * group by an id and also select other columns of the same row,
                 * which that mode rejects (MySQL 8 returns errors and pages such as
                 * the company list and project view fail). Turn off only that mode
                 * for this connection and keep the server's other settings.
                 */
                $this->db->Execute("SET SESSION sql_mode = TRIM(BOTH ',' FROM REPLACE(CONCAT(',', @@SESSION.sql_mode, ','), ',ONLY_FULL_GROUP_BY,', ','))");
                /*
                 * web2project stores dates and times in UTC (see
                 * w2p_Database_Query::dbfnNowWithTZ()). Run the connection in
                 * UTC too, so NOW(), UNIX_TIMESTAMP() and column defaults agree
                 * with those values whatever the server's own time zone is.
                 */
                $this->db->Execute("SET SESSION time_zone = '+00:00'");
        }

        $ADODB_FETCH_MODE = ADODB_FETCH_BOTH;
    }

    public function error()
    {
        if (!is_object($this->db)) {
            dprint(__file__, __line__, 0, 'Database object does not exist.');
        }

        return $this->db->ErrorMsg();
    }

    public function errno()
    {
        if (!is_object($this->db)) {
            dprint(__file__, __line__, 0, 'Database object does not exist.');
        }

        return $this->db->ErrorNo();
    }

    /**
     * What went wrong with the last statement, in a form that is safe to log
     * or show: the table, the id involved when there is one, and the kind of
     * error with its number, such as "companies, id 12: invalid value (1366)".
     * Never the SQL or the database's own message, which can quote the
     * values. An empty string when the last statement didn't fail.
     *
     * @param string     $table the table the statement was for
     * @param int|string $id    the id the statement was for; anything that
     *                          isn't a whole number is left out
     *
     * @return string
     */
    public function failureDescription($table = '', $id = null)
    {
        $errno = (int) $this->errno();
        if (!$errno) {
            return '';
        }

        $subject = trim((string) $table);
        if (is_int($id) || (is_string($id) && ctype_digit($id))) {
            $subject .= ('' === $subject ? '' : ', ') . 'id ' . (int) $id;
        }

        return ('' === $subject ? '' : $subject . ': ') . self::errorKind($errno) . ' (' . $errno . ')';
    }

    /**
     * The kind of error a MySQL or MariaDB error number stands for.
     *
     * @param int $errno
     *
     * @return string
     */
    public static function errorKind($errno)
    {
        $kinds = array(
            'invalid value' => array(1048, 1264, 1265, 1292, 1364, 1366, 1367, 1406, 1411),
            'duplicate value' => array(1062, 1586),
            'bad syntax' => array(1064, 1149),
            'unknown table' => array(1051, 1109, 1146),
            'unknown column' => array(1054),
            'row still referenced' => array(1217, 1451),
            'referenced row missing' => array(1216, 1452),
            'schema conflict' => array(1050, 1060, 1061, 1068, 1091),
            'permission denied' => array(1044, 1045, 1142, 1143),
            'lock timeout or deadlock' => array(1205, 1213),
            'connection lost' => array(2002, 2003, 2006, 2013),
        );
        foreach ($kinds as $kind => $numbers) {
            if (in_array((int) $errno, $numbers, true)) {
                return $kind;
            }
        }

        return 'database error';
    }

    public function insert_id()
    {
        if (!is_object($this->db)) {
            dprint(__file__, __line__, 0, 'Database object does not exist.');
        }

        return $this->db->Insert_ID();
    }

    public function exec($sql, $w2p_performance_dbtime, $w2p_performance_old_dbqueries)
    {
        if (W2P_PERFORMANCE_DEBUG) {
            $startTime = array_sum(explode(' ', microtime()));
        }

        if (!is_object($this->db)) {
            dprint(__file__, __line__, 0, 'Database object does not exist.');
        }
        $qid = $this->db->Execute($sql);
        if ($this->error()) {
            dprint(__file__, __line__, 0, 'Error executing a statement: ' . $this->failureDescription());
            // Useless statement, but it is being executed only on error,
            // and it stops infinite loop.
            $this->db->Execute($sql);
            if (!$this->error()) {
                echo '<script language="JavaScript"> location.reload(); </script>';
            }
        }

        if (W2P_PERFORMANCE_DEBUG) {
            ++$w2p_performance_old_dbqueries;
            $w2p_performance_dbtime += array_sum(explode(' ', microtime())) - $startTime;
        }

        return $qid;
    }

    public function free_result($cur)
    {
        if (!is_object($cur)) {
            dprint(__file__, __line__, 0, 'Invalid object passed to db_free_result.');
        }
        $cur->Close();
    }

    public function num_rows($qid)
    {
        if (!is_object($qid)) {
            dprint(__file__, __line__, 0, 'Invalid object passed to db_num_rows.');
        }

        return $qid->RecordCount();
    }

    public function fetch_row(&$qid)
    {
        if (!is_object($qid)) {
            dprint(__file__, __line__, 0, 'Invalid object passed to db_fetch_row.');
        }

        return $qid->FetchRow();
    }

    public function fetch_assoc(&$qid)
    {
        if (!is_object($qid)) {
            dprint(__file__, __line__, 0, 'Invalid object passed to db_fetch_assoc.');
        }

        return $qid->FetchRow();
    }

    public function fetch_array(&$qid)
    {
        if (!is_object($qid)) {
            dprint(__file__, __line__, 0, 'Invalid object passed to db_fetch_array.');
        }
        $result = $qid->FetchRow();
        // Ensure there are numerics in the result.
        if ($result && !isset($result[0])) {
            $ak = array_keys($result);
            foreach ($ak as $k => $v) {
                $result[$k] = $result[$v];
            }
        }

        return $result;
    }

    public function fetch_object($qid)
    {
        if (!is_object($qid)) {
            dprint(__file__, __line__, 0, 'Invalid object passed to db_fetch_object.');
        }

        return $qid->FetchNextObject(false);
    }

    public function escape($str)
    {
        return substr($this->db->qstr($str), 1, -1);
    }

    public function version()
    {
        return 'ADODB';
    }

    public function unix2dateTime($time)
    {
        return $this->db->DBDate($time);
    }

    public function dateTime2unix($time)
    {
        return $this->db->UnixDate($time);
    }
}
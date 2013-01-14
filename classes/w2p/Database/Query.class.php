 <?php
 /**
  * @package    web2project
  * @subpackage database
  * @license    Clear BSD
  * @author     D. Keith Casey Jr. <keith@caseysoftware.com>
  * @author     Pedro Azevedo <pedroa@web2project.net>
  * @author     cyberhorse
  *
  * This is a clean rebuild of the original w2p_Database_Query class built by
  *   Adam Donnison. While it currently extends the class, that is simply to
  *   allow us to implement interface-compatible replacements for any necessary
  *   methods.
  */

class w2p_Database_Query
{
    public $query  = '';            /** The completely generated query. */
    public $tables = array();       /** A list of tables for the query. */
    public $fields = array();       /** A list of fields for the query. */
    public $where  = array();       /** A list of criteria for the query. */
    public $joins  = array();       /** A list of joins */
    public $order  = array();       /** How to order the result set */
    public $group  = array();       /** How to group the result set */

    protected $_db = null;          /** The actual database connection. */
    protected $_resource_id = null; /** The result of the database query */
    protected $_type = '';          /** The type of query being built/executed */
    protected $_columns = '';       /** A comma separated list of column names */
    protected $_values = '';        /** A comma separated escaped list of values */

    public function __construct()
    {
        global $db;

        $this->_db = $db;
    }

    public function __call($name, $arguments)
    {
        switch ($name) {
            case 'execXML':
            case 'loadArrayList':
                trigger_error("The $name method has been deprecated in v3.0 to comply with the license change.", E_USER_NOTICE );
                break;
            default:
                trigger_error("The $name method was not found - " . implode(',', $arguments), E_USER_NOTICE);
        }
    }

    public function addTable($table, $alias = '')
    {
        $alias = ('' == $alias) ? $table : $alias;
        $this->tables[$alias] = $table;
    }

    /**
     * Note: This should be deprecated in favor of a better named method like addField() but that is currently used to literally add a Field to the table.
     *
     * @param type $field
     */
    public function addQuery($field)
    {
        $this->_type = 'select';
        $this->fields[] = $field;
    }
    public function addJoin($table, $alias, $join, $type = 'left')
    {
        $alias = ('' == $alias) ? $table : $alias;
        $this->joins[$alias] = array(
            'table' => $table, 'join' => $join, 'type' => strtoupper($type)
        );
    }
    public function leftJoin($table, $alias, $join)
    {
        $this->addJoin($table, $alias, $join, 'left');
    }
    public function innerJoin($table, $alias, $join)
    {
        $this->addJoin($table, $alias, $join, 'inner');
    }

    public function addUpdate($field, $value = null, $set = false, $func = false)
    {
        $this->_type = 'update';
        $this->fields[$field] = $this->_db->qstr($value);
    }
    public function addInsert($field, $value = null, $set = false, $func = false)
    {
        $this->_type = 'insert';
        $this->fields[$field] = $this->_db->qstr($value);
    }
    /**
     * This uses a hard-coded id in the array because we can only ever delete from one table at a time.
     *
     * @param type $table
     */
    public function setDelete($table)
    {
        $this->_type = 'delete';
        $this->tables[0] = $table;
    }
    public function addWhere($criteria)
    {
        $this->where[] = $criteria;
    }
    public function addOrder($order)
    {
        $this->order[] = $order;
    }
    public function addGroup($group)
    {
        $this->group[] = $group;
    }

    public function clear()
    {
        $db = $this->_db;

        $properties = get_class_vars(get_class($this));
        foreach ($properties as $name => $Unused) {
            unset($this->{$name});
        }
        $this->where = array();
        $this->joins = array();
        $this->group = array();
        $this->order = array();

        $this->_db = $db;
    }

    public function exec($style = ADODB_FETCH_BOTH, $debug = false)
    {
        global $ADODB_FETCH_MODE;

        $this->query = $this->prepare();

        $ADODB_FETCH_MODE = $style;
        $this->_resource_id = $this->_db->Execute($this->query);

        if (!$this->_resource_id) {
            //TODO: We should do something with this error..
error_log($this->query);
error_log("======================== ERROR IN THIS QUERY =========================");
error_log($this->_db->ErrorMsg());
error_log($this->_db->ErrorNo());
error_log("======================== ERROR IN THIS QUERY =========================");
        } else {
            return $this->_resource_id;
        }
    }
    public function loadList($maxrows = -1, $index = -1)
    {
        $list = array();

        $result_set = $this->exec(ADODB_FETCH_ASSOC);
        while (!$result_set->EOF) {
            $list[] = $result_set->FetchRow();
            $result_set->MoveNext();
        }

        return $list;
    }
    public function loadHashList($index = null)
    {
        $hashlist = array();

        $result_set = $this->exec();
        while (!$result_set->EOF) {
            $row = $result_set->FetchRow();
            if (!is_null($index)) {
                $hashlist[$row[$index]] = $row;
            } else {
                $hashlist[] = $row;
            }
            $result_set->MoveNext();
        }

        return $hashlist;
    }
    public function loadResult()
    {
        $this->exec();
        $row = $this->fetchRow();

        return $row[0];
    }
    public function loadObject(&$object, $bindAll = false, $strip = true)
    {
        $this->exec();
        $row = $this->fetchRow();

        $properties = get_class_vars(get_class($object));
        foreach ($properties as $name => $Unused) {
            $object->{$name} = $row[$name];
        }
    }
    public function loadColumn()
    {
        $results = array();

        $result_set = $this->exec();
        while (!$result_set->EOF) {
            $row = $result_set->FetchRow();
            $results[] = $row[0];
            $result_set->MoveNext();
        }

        return $results;
    }
    public function fetchRow()
    {
        return $this->_resource_id->FetchRow();
    }

    public function prepare($clear = false)
    {
        $this->fields = is_array($this->fields) ? $this->fields : array();

        $fields = implode(", ",  $this->fields);
        $where  = $this->_processWhere();
        $joins  = $this->_processJoins();
        $order  = $this->_processOrder();
        $group  = $this->_processGroup();

        switch ($this->_type) {
            case 'delete':
                $sql = "DELETE FROM " . array_shift($this->tables) . " $where";
                break;
            case 'update':
                $updates = $this->_processUpdates();
                $sql = "UPDATE " . array_shift($this->tables) . " SET $updates $where";
                break;
            case 'insert':
                $this->_processInserts();
                $sql = "INSERT INTO " . array_shift($this->tables) .
                    " ({$this->_columns}) VALUES ({$this->_values})";
                break;
            case 'select':
            default:
                $tables = $this->_processTables();
                $sql = "SELECT $fields FROM ($tables) $joins $where $group $order";
        }
        $sql = str_replace("\n", " ", $sql);
        if ($clear) {
            $this->clear();
        }
        return $sql;
    }

    protected function _processTables()
    {
        $tableArray = array();
        $tables = '';

        if (count($this->tables)) {
            foreach ($this->tables as $alias => $table) {
                if ('' != trim($table)) {
                    $tableArray[] = "`$table` AS $alias";
                }
            }
            $tables = (count($tableArray)) ? '(' . implode(',', $tableArray) . ')' : '';
        }

        return trim($tables);
    }
    protected function _processJoins()
    {
        $criteria = '';

        if (count($this->joins)) {
            foreach($this->joins as $alias => $join ) {
                $criteria .= " {$join['type']} JOIN ";
                $criteria .= "`{$join['table']}` AS $alias ";
                $criteria .= "ON {$join['join']} ";
            }
        }

        return trim($criteria);
    }
    protected function _processOrder()
    {
        $orderArray = array();
        $order = '';

        if (count($this->order)) {
            foreach ($this->order as $field) {
                if ('' != trim($field)) {
                    $orderArray[] = $field;
                }
            }
            $order = (count($orderArray)) ? " ORDER BY " . implode(', ', $orderArray) : '';
        }

        return trim($order);
    }
    protected function _processGroup()
    {
        $groupArray = array();
        $group = '';

        if (count($this->group)) {
            foreach ($this->group as $field) {
                if ('' != trim($field)) {
                    $groupArray[] = $field;
                }
            }
            $group = (count($groupArray)) ? " GROUP BY " . implode(' AND ', $groupArray) : '';
        }

        return trim($group);
    }
    protected function _processWhere()
    {
        $whereArray = array();
        $where = '';

        $deep = new RecursiveIteratorIterator(new RecursiveArrayIterator($this->where));
        if (count($deep)) {
            foreach($deep as $criteria) {
                $whereArray[] = $criteria;
            }
            $where = (count($whereArray)) ? " WHERE " . implode(' AND ', $whereArray) : '';
        }

        return trim($where);
    }
    protected function _processInserts()
    {
        $columns = array_keys($this->fields);
        $this->_columns = implode(',', $columns);

        $values = array_values($this->fields);
        $this->_values = implode(',', $values);
    }
    protected function _processUpdates()
    {
        foreach ($this->fields as $field => $value) {
            $this->fields[$field] = "$field = $value";
        }
        $updates = implode(',', $this->fields);

        return trim($updates);
    }

    public function dbfnNowWithTZ()
    {
        $df = 'Y-m-d H:i:s';
        $defaultTZ = 'Europe/London';
        $systemTZ = new DateTimeZone($defaultTZ);
        $ts = new DateTime();
        $ts->setTimezone($systemTZ);

        return $ts->format($df);
    }
	/** Adds a given unit interval to a date
	 *
	 * @param	$date			This is the date we want to add to
	 * @param	$interval		This is how much units we will be adding to the date
	 * @param	$unit			This is the type of unit we are adding to the date
	 */
	public function dbfnDateAdd($date, $interval = 0, $unit = 'DAY') {
		$dbType = strtolower(trim(w2PgetConfig('dbtype')));

		$date = ($date == '') ? $this->dbfnNow() : $date;

		switch ($dbType) {
			case 'oci8':
			case 'oracle':
				return '(' . $date . ' + interval \'' . $unit . '\' ' . $interval . ')';
            case 'mysql':
			default:
				return 'DATE_ADD(' . $date . ', INTERVAL ' . $interval . ' ' . $unit . ')';
		}
	}

    public function dbfnNow()
    {
        return ' NOW() ';
    }
}


/*
 * This is a list of all the methods of the original class along with how many
 *   times they appear used throughout the system. I'm using this to prioritize
 *   which methods get handled when.
 *

public function __construct($prefix = null, $query_db = null) {         *
public function clear() {                                               273
134:	public function clearQuery() {                                          1
147:	public function concat() {                                              1
159:	public function ifNull($field, $nullReplacementValue) {                 1
172:	public function addMap($varname, $name, $id) {                          1
public function addTable($name, $id = null) {                           661
207:	public function addClause($clause, $value, $check_array = true) {       1
public function addQuery($query) {                                      516
public function addInsert($field, $value = null, $set = false,          137
268:	public function addInsertSelect($table) {                               3
280:	public function addReplace($field, $value, $set = false,                19
public function addUpdate($field, $value = null, $set = false,          62
325:	public function createTable($table, $def = null) {                      9
333:	public function createDatabase($database) {                             1
338:	public function DDcreateTable($table, $def, $opts) {                    1
345:	public function DDcreateIndex($name, $table, $cols, $opts) {            1
355:	public function createTemp($table) {                                    1
365:	public function dropTable($table) {                                     7
373:	public function dropTemp($table) {                                      1
381:	public function alterTable($table) {                                    1
390:	public function addField($name, $type) {                                14
401:	public function dropField($name) {                                      1
411:	public function addIndex($name, $type) {                                5
421:	public function addPrimary($name) {                                     1
431:	public function dropIndex($name) {                                      1
441:	public function dropPrimary() {                                         1
452:	public function createDefinition($def) {                                6
public function setDelete($table) {                                     61
public function addWhere($query) {                                      836
public function addJoin($table, $alias, $join, $type = 'left') {        200
public function leftJoin($table, $alias, $join) {                       144
515:	public function rightJoin($table, $alias, $join) {                      1
public function innerJoin($table, $alias, $join) {                      20
public function addOrder($order) {                                      148
public function addGroup($group) {                                      45
568:	public function addHaving($query) {                                     1
public function dbfnNowWithTZ() {                                       25
public function dbfnNow() {                                             4
611:	public function dbfnDateDiff($date1 = '', $date2 = '') {                2
public function dbfnDateAdd($date, $interval = 0, $unit = 'DAY') {      3
656:	public function setLimit($limit, $start = -1) {                         11
665:	public function includeCount() {                                        1
673:	public function setPageLimit($page = 0, $pagesize = 0) {                1
690:	public function prepare($clear = false) {                               14
742:	public function prepareSelect() {                                       3
844:	public function prepareUpdate() {                                       3
907:	public function prepareInsert() {                                       1
959:	public function prepareInsertSelect() {                                 1
984:	public function prepareDelete() {                                       1
1025:	public function prepareAlter() {                                        1
public function &exec($style = ADODB_FETCH_BOTH, $debug = false) {      215
public function fetchRow() {                                            27
public function loadList($maxrows = -1, $index = -1) {                  112
public function loadHashList($index = null) {                           85
1177:	public function loadHash() {                                            21
public function loadColumn() {                                          23
public function loadObject(&$object, $bindAll = false, $strip = true) { 15
1210:	public function bindHashToObject($hash, &$obj, $prefix = null,          12
public function loadResult() {                                          78
1257:	public function make_where_clause($where_clause) {                      1
1277:	public function make_order_clause($order_clause) {                      1
1296:	public function make_group_clause($group_clause) {                      1
1315:	public function make_join($join_clause) {                               1
1345:	public function make_having_clause($having_clause) {                    1
1366:	public function make_limit_clause($limit, $offset) {                    1
1382:	public function foundRows() {                                           1
1399:	public function quote($string) {                                        55
1411:	public function quote_db($string) {                                     1
1418:	public function insertArray($table, &$hash) {                           2
1445:	public function updateArray($table, &$hash, $keyName) {                 4
1484:	public function insertObject($table, &$object, $keyName = null,         9
1521:	public function updateObject($table, &$object, $keyName,                8
1558:	public function duplicate() {                                           7
 */
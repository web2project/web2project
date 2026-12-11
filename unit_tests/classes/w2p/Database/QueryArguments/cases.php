<?php
/**
 * Unusual arguments for every public method of w2p_Database_Query, run on a
 *   stand-in connection that records the SQL and the result-set calls
 *   instead of reaching a database. Used by QueryArgumentsTest.
 *
 * Each method is called with ordinary arguments, then with one argument at
 *   a time replaced by a value from a pool of awkward ones (null, booleans,
 *   numbers and numeric strings, quotes and backslashes, arrays, an object).
 *   Some hand-picked hashes and objects exercise the insert and update
 *   helpers. Calls that end the process (bindHashToObject() without a hash
 *   or an object) are left out.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

/**
 * A result set with three rows, shaped by the fetch mode in force when a
 *   row is read, that records which of its methods were called.
 */
class w2p_QueryArguments_Result
{
    public $calls = array();
    public $EOF = false;
    private $position = 0;
    private $rows = array(
        array('id' => 4, 'name' => 'a'),
        array('id' => 5, 'name' => 'b'),
        array('id' => 4, 'name' => 'c'),
    );

    private function shape($row)
    {
        switch ($GLOBALS['ADODB_FETCH_MODE']) {
            case ADODB_FETCH_ASSOC:
                return $row;
            case ADODB_FETCH_NUM:
                return array_values($row);
            default:
                return array_merge(array_values($row), $row);
        }
    }

    public function FetchRow()
    {
        $this->calls[] = 'FetchRow';
        if ($this->position >= count($this->rows)) {
            $this->EOF = true;

            return false;
        }

        return $this->shape($this->rows[$this->position++]);
    }

    /** Counts as ADOdb's GetArray() does: stops when the count equals $nRows. */
    public function GetArray($nRows = -1)
    {
        $this->calls[] = 'GetArray(' . var_export($nRows, true) . ')';
        $out = array();
        $count = 0;
        while ($this->position < count($this->rows) && $nRows != $count) {
            $out[] = $this->shape($this->rows[$this->position++]);
            $count++;
        }
        $this->EOF = true;

        return $out;
    }

    public function FetchNextObject($upper = true)
    {
        $this->calls[] = 'FetchNextObject';
        if ($this->position >= count($this->rows)) {
            return false;
        }
        $object = new stdClass();
        foreach ($this->rows[$this->position++] as $field => $value) {
            $object->{$upper ? strtoupper($field) : $field} = $value;
        }

        return $object;
    }

    public function Close()
    {
        $this->calls[] = 'Close';
    }

    public function __call($name, $arguments)
    {
        $this->calls[] = '?' . $name;

        return null;
    }
}

/**
 * A connection that records statements and hands back result sets; values
 *   are quoted by the real connection.
 */
class w2p_QueryArguments_Connection
{
    public $nameQuote = '`';
    public $sql = array();
    public $results = array();

    public function _Execute($sql)
    {
        $this->sql[] = $sql;
        $result = new w2p_QueryArguments_Result();
        $this->results[] = $result;

        return $result;
    }

    public function Execute($sql)
    {
        return $this->_Execute($sql);
    }

    public function qstr($value, $magic = false)
    {
        return $GLOBALS['db']->qstr($value, $magic);
    }

    public function ErrorMsg()
    {
        return '';
    }

    public function ErrorNo()
    {
        return 0;
    }

    public function insert_id()
    {
        return 0;
    }

    public function MetaColumns($table)
    {
        return array();
    }

    public function Concat()
    {
        return 'CONCAT(' . implode(',', func_get_args()) . ')';
    }

    public function IfNull($field, $replacement)
    {
        return 'IFNULL(' . $field . ',' . $replacement . ')';
    }
}

class w2p_QueryArguments_Cases
{
    /** A fresh object for the methods that take one. */
    public static function object()
    {
        $object = new stdClass();
        $object->id = 3;
        $object->a = 1;
        $object->_p = 'x';

        return $object;
    }

    private static function pool()
    {
        $object = new stdClass();
        $object->a = 1;

        return array(
            'null' => null, 'true' => true, 'false' => false, 'i0' => 0, 'i1' => 1, 'im1' => -1, 'f' => 2.5,
            'e' => '', 's0' => '0', 's7' => '7', 'sp7' => ' 7 ', 'abc' => 'abc', 'q' => "a'b", 'bs' => 'a\\b', 'sci' => '1e3',
            'arr0' => array(), 'arr' => array(1, 2), 'map' => array('k' => 'v', 'j' => 'w'), 'obj' => $object,
        );
    }

    /** Ordinary arguments for each method; 'OBJ' stands for a fresh object(). */
    private static function base()
    {
        return array(
            'addTable' => array('tasks', 't'), 'addQuery' => array('a.b'), 'addWhere' => array('x = 1'),
            'addJoin' => array('users', 'u', 'u.id = t.id', 'left'), 'leftJoin' => array('users', 'u', 'u.id = t.id'),
            'innerJoin' => array('users', 'u', 'u.id = t.id'), 'rightJoin' => array('users', 'u', 'u.id = t.id'),
            'addGroup' => array('g'), 'addHaving' => array('h > 1'), 'addOrder' => array('o'), 'setLimit' => array(10, 5),
            'setPageLimit' => array(2, 10), 'addMap' => array('where', 'x = 2', 'k'), 'addClause' => array('where', 'x = 3', true),
            'addInsert' => array('f', 'v', false, false), 'addReplace' => array('f', 'v', false, false), 'addUpdate' => array('f', 'v', false, false),
            'setDelete' => array('tasks'), 'addInsertSelect' => array('tasks'), 'createTable' => array('tt', 'id INT'),
            'createTableIfNotExists' => array('tt', 'id INT'), 'createDefinition' => array('id INT'), 'createTemp' => array('tt'),
            'dropTable' => array('tt'), 'dropTemp' => array('tt'), 'alterTable' => array('tt'), 'addField' => array('c', 'INT'),
            'alterField' => array('c', 'INT'), 'dropField' => array('c'), 'addIndex' => array('i', 'c'), 'addPrimary' => array('c'),
            'dropIndex' => array('i'),
            'make_join' => array(array(array('table' => 'users', 'alias' => 'u', 'condition' => 'a = b', 'type' => 'left'))),
            'make_where_clause' => array(array('a', 'b')), 'make_having_clause' => array(array('a')), 'make_group_clause' => array(array('a')),
            'make_order_clause' => array(array('a')), 'make_limit_clause' => array(10, 5),
            'quote' => array('v'), 'quoteLike' => array('v', 'contains'), 'quote_db' => array('v'),
            'dbfnDateDiff' => array('a', 'b'), 'dbfnDateAdd' => array('d', 2, 'DAY'),
            'insertArray' => array('tasks', array('a' => 1, 'b' => 'x')), 'insertObject' => array('tasks', 'OBJ', 'id', false),
            'updateArray' => array('tasks', array('id' => 3, 'a' => 1), 'id'), 'updateObject' => array('tasks', 'OBJ', 'id', true),
            'bindHashToObject' => array(array('a' => '&amp;x', 'b' => 2), 'OBJ', null, true, false), 'exec' => array(ADODB_FETCH_ASSOC, false),
            'loadList' => array(-1, -1), 'loadHashList' => array(null), 'loadObject' => array('OBJ', false, true),
            'includeCount' => array(), 'prepare' => array(false), 'clear' => array(), 'clearQuery' => array(), 'duplicate' => array(),
            'fetchRow' => array(), 'foundRows' => array(), 'loadHash' => array(), 'loadColumn' => array(), 'loadResult' => array(),
        );
    }

    /**
     * Every case, as name => array(method, arguments).
     *
     * @return array
     */
    public static function all()
    {
        $cases = array();
        foreach (self::base() as $method => $arguments) {
            $variants = array('base' => $arguments);
            foreach (array_keys($arguments) as $position) {
                foreach (self::pool() as $label => $value) {
                    $changed = $arguments;
                    $changed[$position] = $value;
                    $variants['arg' . $position . '=' . $label] = $changed;
                }
            }
            foreach ($variants as $label => $args) {
                if ('bindHashToObject' === $method && (!is_array($args[0]) || ('OBJ' !== $args[1] && !is_object($args[1])))) {
                    continue;   // ends the process
                }
                if ('loadObject' === $method && 'OBJ' !== $args[0] && null != $args[0] && !is_object($args[0])) {
                    continue;   // ends the process too
                }
                $cases[$method . ' ' . $label] = array($method, $args);
            }
        }

        return $cases + self::writes();
    }

    /** Hand-picked hashes and objects for the insert and update helpers. */
    private static function writes()
    {
        $object = new stdClass();
        $object->a = 1;
        $hashes = array(
            'plain' => array('id' => 3, 'a' => 'x'), 'empty' => array(), 'only key' => array('id' => 3),
            'blank field' => array('' => 1, 'id' => 3), 'int field' => array(0 => 1, 'id' => 3), 'underscore field' => array('_x' => 1, 'id' => 3),
            'array key' => array('id' => array(1), 'a' => 'x'), 'object key' => array('id' => $object, 'a' => 'x'),
            'array value' => array('id' => 3, 'a' => array(1)), 'object value' => array('id' => 3, 'a' => $object),
            'blank field, array value' => array('' => array(1), 'id' => 3, 'a' => 'x'), 'null value' => array('id' => 3, 'a' => null),
            'booleans' => array('id' => 3, 'a' => true, 'b' => false), 'empties' => array('id' => 3, 'a' => '', 'b' => 0, 'c' => '0'),
            'float' => array('id' => 3, 'a' => 2.5), 'key last' => array('a' => 'x', 'id' => 3), 'null key' => array('id' => null, 'a' => 'x'),
            'quoted key' => array('id' => "3' OR '1'='1", 'a' => 'x'), 'negative key' => array('id' => -4, 'a' => 'x'),
            'float key' => array('id' => 4.7, 'a' => 'x'),
        );
        $keys = array('id' => 'id', '_x' => '_x', '0' => 0, "''" => '', 'null' => null, 'missing' => 'nope', 'array' => array('id'));

        $cases = array();
        foreach ($hashes as $hashName => $hash) {
            $properties = array();
            foreach ($hash as $field => $value) {
                if ('' !== $field && !is_int($field)) {
                    $properties[$field] = $value;
                }
            }
            foreach ($keys as $keyName => $key) {
                $cases["updateArray {$hashName}, key {$keyName}"] = array('updateArray', array('tasks', $hash, $key));
                $cases["updateObject {$hashName}, key {$keyName}"] = array('updateObject', array('tasks', (object) $properties, $key, true));
                $cases["updateObject {$hashName}, key {$keyName}, no nulls"] = array('updateObject', array('tasks', (object) $properties, $key, false));
                $cases["insertObject {$hashName}, key {$keyName}"] = array('insertObject', array('tasks', (object) $properties, $key, false));
            }
            $cases["insertArray {$hashName}"] = array('insertArray', array('tasks', $hash));
            $cases["insertObject {$hashName}, verbose"] = array('insertObject', array('tasks', (object) $properties, 'id', true));
        }
        foreach (array('a' => 'x', '' => 'y', 0 => 'z', 'b' => array('n')) as $field => $value) {
            foreach (array('addInsert', 'addUpdate', 'addReplace') as $method) {
                $cases["{$method} set, fields and values {$field}"] = array($method, array(array($field, 'q'), array($value, 'w'), true));
            }
        }
        $cases['addInsert set, fewer values'] = array('addInsert', array(array('a', 'b', 'c'), array('x'), true));
        $cases['addUpdate set, fewer values'] = array('addUpdate', array(array('a', 'b', 'c'), array('x'), true));
        $cases['addInsert set, one value'] = array('addInsert', array(array('a', 'b'), 'x', true));
        $cases['addUpdate set, one value'] = array('addUpdate', array(array('a', 'b'), 'x', true));
        $cases['exec debug'] = array('exec', array(ADODB_FETCH_ASSOC, true));
        $cases['loadList index name'] = array('loadList', array(-1, 'name'));
        $cases['loadList index id, 2 rows'] = array('loadList', array(2, 'id'));
        $cases['loadHashList index name'] = array('loadHashList', array('name'));
        $cases['loadObject bindAll'] = array('loadObject', array('OBJ', true, true));
        $cases['loadObject no strip'] = array('loadObject', array('OBJ', false, false));

        return $cases;
    }

    private static function normal($value, $depth = 0)
    {
        if (is_object($value)) {
            if ($depth > 3) {
                return '<object>';
            }
            if ($value instanceof w2p_QueryArguments_Connection || $value instanceof ADOConnection) {
                return '<connection>';
            }
            $out = array('__class' => get_class($value));
            foreach (get_object_vars($value) as $name => $property) {
                $out[$name] = self::normal($property, $depth + 1);
            }

            return $out;
        }
        if (is_array($value)) {
            $out = array();
            foreach ($value as $key => $item) {
                $out[$key] = self::normal($item, $depth + 1);
            }

            return array('__array' => $out);
        }
        if (is_float($value)) {
            return array('__float' => (string) $value);
        }

        return $value;
    }

    /**
     * Runs one case on a new query object that already has a table and a
     *   WHERE, and returns what it observed: the return value, any exception,
     *   PHP notices, output, the SQL run and the result-set calls, the
     *   object's state, the SQL it builds afterwards, and the arguments as
     *   the call left them.
     *
     * @return array
     */
    public static function run($method, array $args)
    {
        $connection = new w2p_QueryArguments_Connection();
        $q = new w2p_Database_Query('', $connection);
        $q->addTable('tasks');
        $q->addWhere('w = 1');
        foreach ($args as $position => $value) {
            if ('OBJ' === $value) {
                $args[$position] = self::object();
            }
        }

        $notices = array();
        set_error_handler(function ($level, $message) use (&$notices) {
            $notices[] = $level . ': ' . preg_replace('/ in \S+ on line \d+/', '', $message);

            return true;
        });
        $mode = $GLOBALS['ADODB_FETCH_MODE'];
        ob_start();
        $result = null;
        $exception = null;
        try {
            $result = $q->$method(...$args);
        } catch (Throwable $thrown) {
            $exception = get_class($thrown) . ': ' . preg_replace('/\/\S+:\d+/', '', $thrown->getMessage());
        }
        $output = preg_replace('/^\S+Query\.class\.php\(\d+\)/m', 'Query.class.php(<line>)', ob_get_clean());
        restore_error_handler();

        $state = array();
        foreach (get_object_vars($q) as $name => $value) {
            if ('_db' !== $name) {
                $state[$name] = self::normal($value);
            }
        }
        try {
            $sql = @$q->prepare();
        } catch (Throwable $thrown) {
            $sql = get_class($thrown);
        }
        $resultCalls = array();
        foreach ($connection->results as $set) {
            $resultCalls[] = $set->calls;
        }
        $GLOBALS['ADODB_FETCH_MODE'] = $mode;

        return array(
            'result' => self::normal($result), 'exception' => $exception, 'notices' => $notices, 'output' => $output,
            'sql' => $connection->sql, 'resultCalls' => $resultCalls, 'state' => $state, 'prepare' => $sql, 'args' => self::normal($args),
        );
    }
}

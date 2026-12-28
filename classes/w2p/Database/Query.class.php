<?php
/**
 * Builds SQL statements one piece at a time and runs them on the database.
 *
 * A query object collects the parts of a statement (tables, fields, criteria,
 * joins, values to write) through the add*() and set*() methods, turns them
 * into SQL with prepare(), and runs it with exec() or one of the load*()
 * methods, which return the rows in the shape the caller needs and then clear
 * the object for its next use.
 *
 * This is a clean implementation, written in 2026 without the code of the
 * class it replaces. Its interface and its behaviour, down to the exact SQL it
 * builds, are those of the earlier class; QueryBehaviourTest in the unit tests
 * holds the record of that behaviour.
 *
 * @package    web2project
 * @subpackage database
 * @license    Clear BSD
 * @author     D. Keith Casey, Jr. <caseysoftware@users.noreply.github.com>
 */

class w2p_Database_Query
{
    /** The fields to select: a list of SQL expressions. */
    public $query;
    /** The tables, alias => table name (or position => table name). */
    public $table_list;
    /** The WHERE criteria, joined with AND. */
    public $where;
    /** The ORDER BY expressions. */
    public $order_by;
    /** The GROUP BY expressions. */
    public $group_by;
    /** The HAVING criteria, joined with AND. */
    public $having;
    /** The most rows to return. */
    public $limit;
    /** How many rows to skip; -1 for none. */
    public $offset;
    /** The joins: a list of table, alias, condition and type. */
    public $join;
    /** The kind of statement: select, insert, replace, update, delete, insert_select, createPermanent, createTemporary, drop or alter. */
    public $type;
    /** For an UPDATE: field => SQL value. */
    public $update_list;
    /** For an INSERT or REPLACE: field => SQL value. */
    public $value_list;
    /** The table a CREATE, DROP, ALTER or INSERT ... SELECT works on. */
    public $create_table;
    /** A CREATE TABLE's definition, or an ALTER TABLE's list of changes. */
    public $create_definition;
    /** Whether a CREATE TABLE has IF NOT EXISTS. */
    public $create_if_not_exists = false;
    /** Whether a SELECT asks the database to count all the rows it matched. */
    public $include_count = false;
    /** Put in front of every table name. */
    public $_table_prefix;
    /** The result set of the last statement run. */
    public $_query_id = null;
    /** The fetch mode that was in effect before exec() changed it. */
    public $_old_style = null;
    /** The database connection (an ADOdb connection). */
    public $_db = null;
    /** Kept for compatibility: statements run the same way either way. */
    public $direct_query = true;

    /** SQL functions of the database the object was made for. */
    protected $_db_funcs = null;

    /**
     * A new query, for the connection and table prefix given (the global ones
     * by default).
     *
     * @param string $prefix   put in front of every table name; the dbprefix
     *                         setting when not given
     * @param object $query_db the connection to use; the global one when not
     *                         given
     */
    public function __construct($prefix = null, $query_db = null)
    {
        $this->_table_prefix = $prefix ?? w2PgetConfig('dbprefix', '');
        $this->_db = $query_db ?? $GLOBALS['db'];
        $this->_db_funcs = array($this->dbfnNow());

        $this->clear();
    }

    /**
     * Empties the statement so the object can build another one. The table
     * prefix, the connection and includeCount() stay. If exec() changed the
     * fetch mode, it is put back.
     *
     * @return void
     */
    public function clear()
    {
        if (null !== $this->_old_style) {
            $GLOBALS['ADODB_FETCH_MODE'] = $this->_old_style;
            $this->_old_style = null;
        }

        $fresh = array(
            'type' => 'select', 'offset' => -1, 'create_if_not_exists' => false,
            'query' => null, 'table_list' => null, 'join' => null, 'where' => null,
            'group_by' => null, 'having' => null, 'order_by' => null, 'limit' => null,
            'value_list' => null, 'update_list' => null,
            'create_table' => null, 'create_definition' => null,
        );
        foreach ($fresh as $property => $value) {
            $this->$property = $value;
        }

        $this->clearQuery();
    }

    /**
     * Closes and lets go of the last result set; the statement itself stays.
     *
     * @return void
     */
    public function clearQuery()
    {
        if (is_object($this->_query_id)) {
            $this->_query_id->Close();
        }
        $this->_query_id = null;
    }

    /**
     * A copy of this query, which can be changed without changing this one.
     *
     * @return w2p_Database_Query
     */
    public function duplicate()
    {
        return clone $this;
    }

    /**
     * Adds a table to the statement, under an alias when one is given.
     *
     * @return void
     */
    public function addTable($name, $id = null)
    {
        $this->addMap('table_list', $name, $id ? $id : $name);
    }

    /**
     * Adds fields to select: one expression, a list of them, or an array.
     *
     * @return void
     */
    public function addQuery($query)
    {
        $this->addClause('query', $query);
    }

    /**
     * Adds WHERE criteria, joined to the others with AND.
     *
     * @return void
     */
    public function addWhere($query)
    {
        if (isset($query)) {
            $this->addClause('where', $query);
        }
    }

    /**
     * Adds `$column = $value`, quoting a string and writing NULL as IS NULL.
     *   An invalid column name adds nothing.
     *
     * @param string          $column
     * @param int|string|null $value
     *
     * @return void
     */
    public function addWhereEquals($column, $value)
    {
        $column = w2PsafeIdentifier((string) $column);
        if ('' === $column) {
            return;
        }
        if (null === $value) {
            $this->addWhere($column . ' IS NULL');

            return;
        }
        if (is_int($value)) {
            $this->addWhere($column . ' = ' . $value);

            return;
        }
        $this->addWhere($column . ' = ' . $this->quote((string) $value));
    }

    /**
     * Adds `$column IN (...)` with each id cast to an integer. An empty list
     *   becomes IN (0). An invalid column name adds nothing.
     *
     * @param string     $column
     * @param array<int|string> $ids
     *
     * @return void
     */
    public function addWhereIn($column, array $ids)
    {
        $column = w2PsafeIdentifier((string) $column);
        if ('' === $column) {
            return;
        }
        $ints = array_map('intval', $ids);
        if (!$ints) {
            $ints = array(0);
        }
        $this->addWhere($column . ' IN (' . implode(',', $ints) . ')');
    }

    /**
     * Adds a join: $join is the ON condition, or a list of fields for USING.
     *
     * @param string $type
     * @return void
     */
    public function addJoin($table, $alias, $join, $type = 'left')
    {
        $this->addClause('join', array('table' => $table, 'alias' => $alias, 'condition' => $join, 'type' => $type), false);
    }

    /**
     * Adds a LEFT JOIN.
     *
     * @return void
     */
    public function leftJoin($table, $alias, $join)
    {
        $this->addJoin($table, $alias, $join, 'left');
    }

    /**
     * Adds an INNER JOIN.
     *
     * @return void
     */
    public function innerJoin($table, $alias, $join)
    {
        $this->addJoin($table, $alias, $join, 'inner');
    }

    /**
     * Adds a RIGHT JOIN.
     *
     * @return void
     */
    public function rightJoin($table, $alias, $join)
    {
        $this->addJoin($table, $alias, $join, 'right');
    }

    /**
     * Adds GROUP BY expressions.
     *
     * @return void
     */
    public function addGroup($group)
    {
        $this->addClause('group_by', $group);
    }

    /**
     * Adds HAVING criteria, joined to the others with AND.
     *
     * @return void
     */
    public function addHaving($query)
    {
        $this->addClause('having', $query);
    }

    /**
     * Adds ORDER BY expressions.
     *
     * @return void
     */
    public function addOrder($order)
    {
        if (isset($order)) {
            $this->addClause('order_by', $order);
        }
    }

    /**
     * Returns at most $limit rows, after skipping $start of them.
     *
     * @param int $start
     * @return void
     */
    public function setLimit($limit, $start = -1)
    {
        $this->limit = $limit;
        $this->offset = $start;
    }

    /**
     * Limits the rows to one page of $pagesize. Page 0 means the page in the
     * template's $tpl->page; size 0 means the page_size setting.
     *
     * @param int $page
     * @param int $pagesize
     * @return void
     */
    public function setPageLimit($page = 0, $pagesize = 0)
    {
        global $tpl;

        if ($page == 0) {
            $page = $tpl->page;
        }
        if ($pagesize == 0) {
            $pagesize = w2PgetConfig('page_size');
        }
        $this->setLimit($pagesize, ($page - 1) * $pagesize);
    }

    /**
     * Asks a SELECT to count every row it matches; foundRows() reads it.
     *
     * Nothing in core calls this. A later SELECT can count with COUNT(*).
     *
     * @deprecated since v5.1, to be removed in v6.0
     *
     * @return void
     */
    public function includeCount()
    {
        trigger_error('w2p_Database_Query->includeCount() has been deprecated in v5.1 and will be removed in v6.0. Count the rows with COUNT(*) instead.', E_USER_NOTICE);
        $this->include_count = true;
    }

    /**
     * Adds $name to the list property $varname: under the key $id, or at the
     * end when $id is null. The list is created when it doesn't exist.
     *
     * @return void
     */
    public function addMap($varname, $name, $id)
    {
        if (!isset($this->$varname)) {
            $this->$varname = array();
        }
        if (isset($id)) {
            $this->{$varname}[$id] = $name;
        } else {
            $this->{$varname}[] = $name;
        }
    }

    /**
     * Adds a value to the list held in the property $clause. An array adds
     * each of its values, unless $check_array is false.
     *
     * @param bool $check_array
     * @return void
     */
    public function addClause($clause, $value, $check_array = true)
    {
        if (!isset($this->$clause)) {
            $this->$clause = array();
        }
        if ($check_array && is_array($value)) {
            foreach ($value as $item) {
                array_push($this->$clause, $item);
            }
        } else {
            array_push($this->$clause, $value);
        }
    }

    /**
     * Adds a value to an INSERT. With $set, $field and $value can be arrays
     * of the same length. With $func, the value is SQL and isn't quoted.
     *
     * @param bool $set
     * @param bool $func
     * @return void
     */
    public function addInsert($field, $value = null, $set = false, $func = false)
    {
        $this->addValues('value_list', $field, $value, $set, $func);
        $this->type = 'insert';
    }

    /**
     * Adds a value to a REPLACE; the arguments work as for addInsert().
     *
     * @param bool $set
     * @param bool $func
     * @return void
     */
    public function addReplace($field, $value, $set = false, $func = false)
    {
        $this->addValues('value_list', $field, $value, $set, $func);
        $this->type = 'replace';
    }

    /**
     * Fills value_list for addInsert() and addReplace(): with $set every
     * value is quoted; otherwise $func leaves it as SQL.
     *
     * @return void
     */
    private function addValues($list, $field, $value, $set, $func)
    {
        if ($set) {
            if (is_array($field)) {
                $values = is_array($value) ? $value : array($value);
                foreach ($field as $position => $name) {
                    $this->addMap($list, $this->quote($values[$position]), $name);
                }
            } else {
                $this->addMap($list, $this->quote($value), $field);
            }
        } else {
            $this->addMap($list, $func ? $value : $this->quote($value), $field);
        }
    }

    /**
     * Adds a value to an UPDATE. With $set, $field and $value can be arrays
     * of the same length and the values are SQL, as they are with $func.
     *
     * @param bool $set
     * @param bool $func
     * @return void
     */
    public function addUpdate($field, $value = null, $set = false, $func = false)
    {
        if ($set) {
            if (is_array($field)) {
                $values = is_array($value) ? $value : array($value);
                foreach ($field as $position => $name) {
                    $this->addMap('update_list', $values[$position], $name);
                }
            } else {
                $this->addMap('update_list', $value, $field);
            }
        } else {
            $this->addMap('update_list', $func ? $value : $this->quote($value), $field);
        }
        $this->type = 'update';
    }

    /**
     * Starts a DELETE FROM $table.
     *
     * @return void
     */
    public function setDelete($table)
    {
        $this->type = 'delete';
        $this->addMap('table_list', $table, null);
    }

    /**
     * Turns the SELECT being built into INSERT INTO $table SELECT ...
     *
     * @return void
     */
    public function addInsertSelect($table)
    {
        $this->create_table = $table;
        $this->type = 'insert_select';
    }

    /**
     * Starts a CREATE TABLE.
     *
     * @return void
     */
    public function createTable($table, $def = null)
    {
        $this->type = 'createPermanent';
        $this->create_table = $table;
        if ($def) {
            $this->create_definition = $def;
        }
    }

    /**
     * Starts a CREATE TABLE IF NOT EXISTS.
     *
     * @return void
     */
    public function createTableIfNotExists($table, $def = null)
    {
        $this->createTable($table, $def);
        $this->create_if_not_exists = true;
    }

    /**
     * Sets a CREATE TABLE's definition, the part in brackets.
     *
     * @return void
     */
    public function createDefinition($def)
    {
        $this->create_definition = $def;
    }

    /**
     * Starts a CREATE TEMPORARY TABLE, filled from the SELECT being built.
     *
     * @return void
     */
    public function createTemp($table)
    {
        $this->type = 'createTemporary';
        $this->create_table = $table;
    }

    /**
     * Starts a DROP TABLE IF EXISTS.
     *
     * @return void
     */
    public function dropTable($table)
    {
        $this->type = 'drop';
        $this->create_table = $table;
    }

    /**
     * Starts a DROP TABLE IF EXISTS for a temporary table.
     *
     * @return void
     */
    public function dropTemp($table)
    {
        $this->dropTable($table);
    }

    /**
     * Starts an ALTER TABLE; addField() and the rest add the changes.
     *
     * @return void
     */
    public function alterTable($table)
    {
        $this->type = 'alter';
        $this->create_table = $table;
        $this->create_definition = null;
    }

    /**
     * Adds a column to the ALTER TABLE started by alterTable():
     *   ADD <name> <definition>.
     *
     * @param string $name       the column name
     * @param string $definition its SQL definition, such as 'text NOT NULL'
     *
     * @return void
     */
    public function addField($name, $definition)
    {
        $this->startAlterations();
        $this->addAlteration('ADD', '', $name . ' ' . $definition);
    }

    /**
     * Changes a column's definition in the ALTER TABLE started by
     *   alterTable(), keeping its name: CHANGE <name> <name> <definition>.
     *
     * @param string $name       the column name
     * @param string $definition its new SQL definition, such as 'text default null'
     *
     * @return void
     */
    public function alterField($name, $definition)
    {
        $this->startAlterations();
        $this->addAlteration('CHANGE', '', $name . ' ' . $name . ' ' . $definition);
    }

    /**
     * Adds DROP <column> to an ALTER TABLE. Deprecated.
     *
     * @deprecated since v3.0
     * @return void
     */
    public function dropField($name)
    {
        $spec = $name;
        $this->deprecatedAlter('dropField');
        $this->addAlteration('DROP', '', $spec);
    }

    /**
     * Adds ADD INDEX (<columns>) to an ALTER TABLE. Deprecated.
     *
     * @deprecated since v3.0
     * @return void
     */
    public function addIndex($name, $type)
    {
        $this->startAlterations();
        $spec = '(' . $name . ') ' . $type;
        $this->deprecatedAlter('addIndex');
        $this->addAlteration('ADD', 'INDEX', $spec);
    }

    /**
     * Adds ADD PRIMARY KEY (<columns>) to an ALTER TABLE. Deprecated.
     *
     * @deprecated since v3.0
     * @return void
     */
    public function addPrimary($name)
    {
        $this->startAlterations();
        $spec = '(' . $name . ')';
        $this->deprecatedAlter('addPrimary');
        $this->addAlteration('ADD', 'PRIMARY KEY', $spec);
    }

    /**
     * Adds DROP INDEX <name> to an ALTER TABLE. Deprecated.
     *
     * @deprecated since v3.0
     * @return void
     */
    public function dropIndex($name)
    {
        $spec = $name;
        $this->deprecatedAlter('dropIndex');
        $this->addAlteration('DROP', 'INDEX', $spec);
    }

    /**
     * Adds DROP PRIMARY KEY to an ALTER TABLE. Deprecated.
     *
     * @deprecated since v3.0
     * @return void
     */
    public function dropPrimary()
    {
        $spec = '';
        $this->deprecatedAlter('dropPrimary');
        $this->addAlteration('DROP', 'PRIMARY KEY', $spec);
    }

    /**
     * Starts an ALTER TABLE change list; a text definition from
     * createDefinition() is replaced by it.
     *
     * @return void
     */
    private function startAlterations()
    {
        // A text definition from createDefinition() is replaced, not added to.
        if (!is_array($this->create_definition)) {
            $this->create_definition = array();
        }
    }

    /**
     * Logs that an ALTER TABLE helper is deprecated.
     *
     * @return void
     */
    private function deprecatedAlter($method)
    {
        trigger_error('w2p_Database_Query->' . $method . '() has been deprecated in v3.0 and will be removed in v6.0.', E_USER_NOTICE);
    }

    /**
     * Adds one change to the ALTER TABLE list.
     *
     * @return void
     */
    private function addAlteration($action, $type, $spec)
    {
        $this->startAlterations();
        $this->addClause('create_definition', array('action' => $action, 'type' => $type, 'spec' => $spec), false);
    }

    /**
     * No longer available: ADOdb has no data dictionary for the mysqli
     * driver, so this always failed.
     *
     * @deprecated since v5.1, to be removed in v6.0
     *
     * @return false
     */
    public function createDatabase($database)
    {
        return $this->dataDictionaryGone(__FUNCTION__);
    }

    /**
     * No longer available; use createTable() or alterTable().
     *
     * @deprecated since v5.1, to be removed in v6.0
     *
     * @return false
     */
    public function DDcreateTable($table, $def, $opts)
    {
        return $this->dataDictionaryGone(__FUNCTION__);
    }

    /**
     * No longer available; use alterTable() with addIndex().
     *
     * @deprecated since v5.1, to be removed in v6.0
     *
     * @return false
     */
    public function DDcreateIndex($name, $table, $cols, $opts)
    {
        return $this->dataDictionaryGone(__FUNCTION__);
    }

    /**
     * Logs that a data-dictionary method is deprecated and does nothing;
     * returns false.
     *
     * @return false
     */
    private function dataDictionaryGone($method)
    {
        trigger_error('w2p_Database_Query->' . $method . '() has been deprecated in v5.1 and will be removed in v6.0. ' .
            'It needs an ADOdb data dictionary, which the mysqli driver does not have.', E_USER_NOTICE);

        return false;
    }

    /**
     * The SQL for the statement built so far.
     *
     * @param bool $clear clear the object afterwards
     *
     * @return string|false|null false when there is nothing to build from
     */
    public function prepare($clear = false)
    {
        $sql = null;

        switch ($this->type) {
            case 'select':
                $sql = $this->prepareSelect();
                break;
            case 'update':
                $sql = $this->prepareUpdate();
                break;
            case 'insert':
                $sql = $this->prepareInsert();
                break;
            case 'replace':
                $sql = $this->prepareReplace();
                break;
            case 'insert_select':
                $sql = 'INSERT INTO ' . $this->_table_prefix . $this->create_table . ' ' . $this->prepareSelect();
                break;
            case 'delete':
                $sql = $this->prepareDelete();
                break;
            case 'createPermanent':
                $sql = 'CREATE TABLE ' . ($this->create_if_not_exists ? 'IF NOT EXISTS ' : '') .
                    $this->_table_prefix . $this->create_table;
                if (isset($this->create_definition)) {
                    $sql .= ' ' . $this->create_definition;
                }
                break;
            case 'createTemporary':
                $sql = 'CREATE TEMPORARY TABLE ' . $this->_table_prefix . $this->create_table . ' ';
                if (isset($this->create_definition)) {
                    $sql .= $this->create_definition . ' ';
                }
                $sql .= $this->prepareSelect();
                break;
            case 'drop':
                $sql = 'DROP TABLE IF EXISTS ' . $this->_table_prefix . $this->create_table;
                break;
            case 'alter':
                $sql = $this->prepareAlter();
                break;
        }

        if ($clear) {
            $this->clear();
        }

        return $sql;
    }

    /**
     * The SQL for a SELECT, or false when it has no table.
     *
     * @return string|false
     */
    public function prepareSelect()
    {
        if (!$this->table_list) {
            return false;
        }

        $sql = 'SELECT ';
        if ($this->include_count) {
            $sql .= 'SQL_CALC_FOUND_ROWS ';
        }
        if (isset($this->query)) {
            $sql .= is_array($this->query) ? implode(',', $this->query) : $this->query;
        } else {
            $sql .= '*';
        }
        $sql .= ' FROM ' . $this->fromClause();
        $sql .= $this->make_join($this->join);
        $sql .= $this->make_where_clause($this->where);
        $sql .= $this->make_group_clause($this->group_by);
        $sql .= $this->make_having_clause($this->having);
        $sql .= $this->make_order_clause($this->order_by);
        $sql .= $this->make_limit_clause($this->limit, $this->offset);

        return $sql;
    }

    /**
     * The SQL for an INSERT into the first table, or false when there is none.
     */
    public function prepareInsert()
    {
        return $this->valuesStatement('INSERT');
    }

    /**
     * The SQL for a REPLACE into the first table, or false when there is none.
     */
    public function prepareReplace()
    {
        return $this->valuesStatement('REPLACE');
    }

    /**
     * Builds the same statement as prepareInsert().
     */
    public function prepareInsertSelect()
    {
        return $this->valuesStatement('INSERT');
    }

    /**
     * The INSERT or REPLACE statement for the values added; false without a
     * table.
     *
     * @return string|false
     */
    private function valuesStatement($verb)
    {
        if (!$this->table_list) {
            return false;
        }

        $columns = array();
        foreach (array_keys($this->value_list) as $field) {
            $columns[] = $this->nameQuoted($field);
        }

        return $verb . ' INTO ' . $this->targetTable() . '(' . implode(',', $columns) . ')' .
            ' VALUES (' . implode(',', $this->value_list) . ')';
    }

    /**
     * The SQL for an UPDATE of the first table.
     *
     * @return string
     */
    public function prepareUpdate()
    {
        $sets = array();
        foreach ($this->update_list as $field => $value) {
            $sets[] = $this->nameQuoted($field) . ' = ' . $value;
        }

        return 'UPDATE ' . $this->targetTable() . ' SET ' . implode(', ', $sets) .
            $this->make_where_clause($this->where);
    }

    /**
     * The SQL for a DELETE from the first table.
     *
     * @return string
     */
    public function prepareDelete()
    {
        return 'DELETE FROM ' . $this->targetTable() . $this->make_where_clause($this->where);
    }

    /**
     * The SQL for an ALTER TABLE with the changes added so far.
     *
     * @return string
     */
    public function prepareAlter()
    {
        $alter = 'ALTER TABLE ' . $this->nameQuoted($this->_table_prefix . $this->create_table) . ' ';
        if (!isset($this->create_definition)) {
            return $alter;
        }
        // A definition given to createDefinition() as text is one column or
        //   index to add, as in 5.0: alterTable('t'), createDefinition('c int').
        if (!is_array($this->create_definition)) {
            return $alter . 'ADD ' . $this->create_definition;
        }

        $changes = array();
        foreach ($this->create_definition as $change) {
            $changes[] = $change['action'] . ' ' . $change['type'] . ' ' . $change['spec'];
        }

        return $alter . implode(', ', $changes);
    }

    /**
     * The tables of a SELECT, for its FROM clause.
     *
     * @return string
     */
    private function fromClause()
    {
        if (!is_array($this->table_list)) {
            return '(' . $this->_table_prefix . $this->table_list . ')';
        }

        $tables = array();
        foreach ($this->table_list as $alias => $table) {
            $tables[] = $this->nameQuoted($this->_table_prefix . $table) . (is_numeric($alias) ? '' : ' AS ' . $alias);
        }

        return '((' . implode(',', $tables) . '))';
    }

    /**
     * The first table of the statement, with the prefix.
     *
     * @return string
     */
    private function mainTable()
    {
        $tables = $this->table_list;

        return $this->_table_prefix . (is_array($tables) ? reset($tables) : $tables);
    }

    /**
     * The table of an INSERT, UPDATE or DELETE, quoted for the database.
     */
    private function targetTable()
    {
        return $this->nameQuoted($this->mainTable());
    }

    /**
     * An identifier (table or field name) in the connection's quotes.
     *
     * @return string
     */
    private function nameQuoted($name)
    {
        return $this->_db->nameQuote . $name . $this->_db->nameQuote;
    }

    /**
     * The JOIN clauses for a list of joins (see addJoin()); a string is the
     * name of a table to LEFT JOIN.
     *
     * @return string
     */
    public function make_join($join_clause)
    {
        if (!isset($join_clause)) {
            return '';
        }
        if (!is_array($join_clause)) {
            return ' LEFT JOIN ' . $this->nameQuoted($this->_table_prefix . $join_clause);
        }

        $sql = '';
        foreach ($join_clause as $join) {
            $sql .= ' ' . strtoupper($join['type']) . ' JOIN ' . $this->nameQuoted($this->_table_prefix . $join['table']) .
                ' AS ' . ($join['alias'] ? $join['alias'] : $join['table']);
            if (is_array($join['condition'])) {
                $sql .= ' USING (' . implode(',', $join['condition']) . ')';
            } else {
                $sql .= ' ON ' . $join['condition'];
            }
        }

        return $sql;
    }

    /**
     * A WHERE clause from criteria (a string or a list), with a leading space.
     */
    public function make_where_clause($where_clause)
    {
        return $this->criteriaClause(' WHERE ', $where_clause);
    }

    /**
     * A HAVING clause from criteria (a string or a list).
     */
    public function make_having_clause($having_clause)
    {
        return $this->criteriaClause(' HAVING ', $having_clause);
    }

    /**
     * Criteria joined with AND; nothing for an empty list or string.
     */
    private function criteriaClause($keyword, $criteria)
    {
        if (!isset($criteria)) {
            return '';
        }
        if (is_array($criteria)) {
            return count($criteria) ? $keyword . implode(' AND ', $criteria) : '';
        }

        return strlen($criteria) ? $keyword . $criteria : '';
    }

    /**
     * A GROUP BY clause from expressions (a string or a list).
     */
    public function make_group_clause($group_clause)
    {
        return $this->listClause(' GROUP BY ', $group_clause);
    }

    /**
     * An ORDER BY clause from expressions (a string or a list).
     */
    public function make_order_clause($order_clause)
    {
        return $this->listClause(' ORDER BY ', $order_clause);
    }

    /**
     * Expressions separated by commas; nothing for an empty string.
     */
    private function listClause($keyword, $items)
    {
        if (!isset($items)) {
            return '';
        }
        if (is_array($items)) {
            return $keyword . implode(',', $items);
        }

        return strlen($items) ? $keyword . $items : '';
    }

    /**
     * The LIMIT clause: nothing without a limit; with an offset above zero,
     * "offset, limit". Both are written as integers. A non-empty array is
     * written as it is, comma-separated, without the offset.
     *
     * @return string
     */
    public function make_limit_clause($limit, $offset)
    {
        if (!isset($limit)) {
            return '';
        }
        if (is_array($limit) && $limit) {
            return ' LIMIT ' . implode(',', $limit);
        }

        $sql = ' LIMIT ';
        if ($offset != 0 && $offset > 0) {
            $sql .= (int) $offset . ', ';
        }

        return $sql . (int) $limit;
    }

    /**
     * After a change to the database: forget what is kept from reads of the
     *   tables it changed, so the next read sees the change. w2PgetSysVal()
     *   keeps the lookup lists (sysvals), w2p_Extensions_Permissions the
     *   answers from the permissions and modules tables, and
     *   w2p_Core_BaseObject the records each user may see.
     */
    protected function forgetCachedReads(): void
    {
        $tables = is_array($this->table_list) ? array_values($this->table_list) : array();
        foreach ($tables as $table) {
            if (!is_string($table)) {
                continue;
            }
            if ('sysvals' === $table && function_exists('w2PclearSysValCache')) {
                w2PclearSysValCache();
            }
            if ((str_ends_with($table, 'permissions') || 'modules' === $table)
                && class_exists('w2p_Extensions_Permissions', false)) {
                w2p_Extensions_Permissions::forgetAnswers();
            }
            if ('modules' === $table && class_exists('w2p_Core_CAppUI', false)) {
                w2p_Core_CAppUI::clearActiveModules();
            }
        }
        // The records a user may see can change with any table, and so can
        // the recurring events (they are read with the projects and
        // departments the user may see).
        if (class_exists('w2p_Core_BaseObject', false)) {
            w2p_Core_BaseObject::forgetAllowedRecords();
        }
        if (class_exists('CEvent', false)) {
            CEvent::forgetRecurringEvents();
        }
    }

    /**
     * Runs the statement.
     *
     * @param int  $style the ADOdb fetch mode for the rows; the one in effect
     *                    before is put back by clear()
     * @param bool $debug check the statement with EXPLAIN first, and log it
     *
     * @return ADORecordSet|false|null the result set (by reference, as callers
     *                                 such as w2p_System_Session expect),
     *                                 false when the database refused the
     *                                 statement, null when there was nothing
     *                                 to run
     */
    public function &exec($style = ADODB_FETCH_BOTH, $debug = false)
    {
        global $ADODB_FETCH_MODE, $w2p_performance_dbtime, $w2p_performance_dbqueries;

        if (W2P_PERFORMANCE_DEBUG) {
            $started = microtime(true);
        }

        if (!isset($this->_old_style)) {
            $this->_old_style = $ADODB_FETCH_MODE;
        }
        $ADODB_FETCH_MODE = $style;
        $this->clearQuery();

        $sql = $this->prepare();
        if (!$sql) {
            return $this->_query_id;
        }

        // No values are bound separately: they are in the SQL. The debug log
        // lists the (empty) set of bound values once EXPLAIN accepts the SQL.
        $parameters = array();
        if ($debug) {
            $explained = $this->_db->Execute('EXPLAIN ' . $sql);
            if ($explained) {
                $explained->Close();
                dprint(__FILE__, __LINE__, 0, 'QUERY DEBUG: ' . var_export($parameters, true));
            }
        }

        $this->_query_id = $this->_db->_Execute($sql);
        if (!$this->_query_id) {
            dprint(__FILE__, __LINE__, 0, 'query failed: ' . $this->failureDescription());

            return $this->_query_id;
        }

        if ('select' !== $this->type) {
            $this->forgetCachedReads();
        }

        if (W2P_PERFORMANCE_DEBUG) {
            ++$w2p_performance_dbqueries;
            $w2p_performance_dbtime += microtime(true) - $started;
        }

        return $this->_query_id;
    }

    /**
     * The next row of the last result, or false when there are no more.
     */
    public function fetchRow()
    {
        if (!$this->_query_id) {
            return false;
        }

        return $this->_query_id->FetchRow();
    }

    /**
     * How many rows the last SELECT matched, without its LIMIT, when
     * includeCount() was called; false otherwise.
     *
     * Nothing in core calls this. A later SELECT can count with COUNT(*).
     *
     * @deprecated since v5.1, to be removed in v6.0
     */
    public function foundRows()
    {
        global $db;
        trigger_error('w2p_Database_Query->foundRows() has been deprecated in v5.1 and will be removed in v6.0. Count the rows with COUNT(*) instead.', E_USER_NOTICE);

        if (!$this->include_count) {
            return false;
        }

        $result = $db->Execute('SELECT FOUND_ROWS() as rc');
        $row = $result->FetchRow();

        return reset($row);
    }

    /**
     * Logs a statement that couldn't be run (see failureDescription()) and
     * tells the user.
     *
     * @return void
     */
    protected function reportFailure()
    {
        global $AppUI;

        error_log('w2p_Database_Query failed: ' . ($this->prepare() ? $this->failureDescription() : 'nothing to run'));
        if (is_object($AppUI)) {
            $AppUI->setMsg('Some information could not be loaded. Please try again or contact your administrator.', UI_MSG_ERROR);
        }
    }

    /**
     * What may be logged about the last failed statement: its table, the id
     * its WHERE clause names (a "..._id = 12" or "id = 12" condition), and
     * the kind of error, never the SQL or the database's own message, which
     * can quote the values (see w2p_Database_Connection::failureDescription()).
     */
    private function failureDescription()
    {
        $table = in_array($this->type, array('createPermanent', 'createTemporary', 'drop', 'alter', 'insert_select'), true)
            ? $this->_table_prefix . $this->create_table : $this->mainTable();
        $id = null;
        foreach ((array) $this->where as $condition) {
            if (is_string($condition)
                    && preg_match("/^\\s*(?:\\w+\\.)?(?:\\w+_)?id\\s*=\\s*'?(\\d+)'?\\s*$/i", $condition, $match)) {
                $id = $match[1];
                break;
            }
        }
        $text = (new w2p_Database_Connection($this->_db))->failureDescription($table, $id);

        return ('' === $text) ? 'database error (0)' : $text;
    }

    /**
     * Runs the statement and returns its rows as associative arrays: at most
     * $maxrows of them (negative for all), as the result set's GetArray()
     * counts them, keyed by the field $index unless it is -1.
     *
     * @return array
     *
     * @param int        $maxrows
     * @param int|string $index   the column to key the rows by; -1 for none
     */
    public function loadList($maxrows = -1, $index = -1)
    {
        if (!$this->exec(ADODB_FETCH_ASSOC)) {
            $this->reportFailure();
            $this->clear();

            return array();
        }

        $rows = $this->_query_id->GetArray($maxrows);
        if (-1 == $index) {
            $list = $rows;
        } else {
            $list = array();
            foreach ($rows as $row) {
                $list[$row[$index]] = $row;
            }
        }
        $this->clear();

        return $list;
    }

    /**
     * Runs the statement and returns its rows keyed by their first field:
     * the second field as the value (the first, when there is only one), or
     * with $index, each whole row keyed by that field.
     *
     * @return array
     */
    public function loadHashList($index = null)
    {
        if (!$this->exec(ADODB_FETCH_ASSOC)) {
            $this->reportFailure();
            $this->clear();

            return array();
        }

        $hash = array();
        while ($row = $this->fetchRow()) {
            if ($index) {
                $hash[$row[$index]] = $row;
            } else {
                $fields = array_values($row);
                $hash[$fields[0]] = (count($fields) > 1) ? $fields[1] : $fields[0];
            }
        }
        $this->clear();

        return $hash;
    }

    /**
     * Runs the statement and returns its first row as an associative array,
     * or false when there is none.
     */
    public function loadHash()
    {
        if (!$this->exec(ADODB_FETCH_ASSOC)) {
            $this->reportFailure();
            $this->clear();

            return array();
        }

        $row = $this->fetchRow();
        $this->clear();

        return $row;
    }

    /**
     * Runs the statement and returns the first field of every row.
     *
     * @return array
     */
    public function loadColumn()
    {
        if (!$this->exec(ADODB_FETCH_NUM)) {
            $this->reportFailure();
            $this->clear();

            return array();
        }

        $column = array();
        while ($row = $this->fetchRow()) {
            $column[] = $row[0];
        }
        $this->clear();

        return $column;
    }

    /**
     * Runs the statement and returns the first field of the first row, or
     * false when there is none.
     */
    public function loadResult()
    {
        if (!$this->exec(ADODB_FETCH_NUM)) {
            $this->reportFailure();
            $this->clear();

            return false;
        }

        $row = $this->fetchRow();
        $this->clear();

        return $row ? $row[0] : false;
    }

    /**
     * Runs the statement and fills $object from the first row: its existing
     * properties, or with $bindAll every field. Given null, $object becomes
     * a new object holding the row. When the statement fails, $object is
     * set to null.
     *
     * @return bool whether there was a row
     *
     * @param bool $bindAll
     * @param bool $strip
     */
    public function loadObject(&$object, $bindAll = false, $strip = true)
    {
        if ($object != null) {
            if (!$this->exec(ADODB_FETCH_ASSOC)) {
                return $this->loadObjectFailed($object);
            }
            $row = $this->fetchRow();
            $this->clear();
            if (!$row) {
                return false;
            }
            $this->bindHashToObject($row, $object, null, $strip, $bindAll);

            return true;
        }

        if (!$this->exec(ADODB_FETCH_NUM)) {
            return $this->loadObjectFailed($object);
        }
        $object = $this->_query_id->FetchNextObject(false);
        if (!$object) {
            $object = null;

            return false;
        }
        $this->clear();

        return true;
    }

    /**
     * Reports a failed loadObject(), clears the query and empties $object.
     *
     * @return bool
     */
    private function loadObjectFailed(&$object)
    {
        $this->reportFailure();
        $this->clear();
        $object = null;

        return false;
    }

    /**
     * Copies the values of $hash to $obj, decoding HTML entities: to the
     * object's existing properties (those whose $prefix-named key is set),
     * or with $bindAll to a property for every key.
     *
     * @param bool $notUsed
     * @param bool $bindAll
     * @return void
     */
    public function bindHashToObject($hash, &$obj, $prefix = null, $notUsed = true, $bindAll = false)
    {
        if (!is_array($hash)) {
            die('bindHashToObject : hash expected');
        }
        if (!is_object($obj)) {
            die('bindHashToObject : object expected');
        }

        if ($bindAll) {
            foreach ($hash as $key => $value) {
                $obj->$key = w2PHTMLDecode($value);
            }

            return;
        }

        foreach (get_object_vars($obj) as $property => $unused) {
            if (isset($hash[$prefix ? $prefix . $property : $property])) {
                $obj->$property = w2PHTMLDecode($hash[$property]);
            }
        }
    }

    /**
     * A value as SQL: an integer as it is, anything else through the
     * connection's quoting (which gives NULL for null).
     *
     * @param mixed $string
     *
     * @return int|string
     */
    public function quote($string)
    {
        if (is_int($string)) {
            return $string;
        }

        return $this->_db->qstr($string, false);
    }

    /**
     * A quoted LIKE pattern that matches $string literally: anywhere in the
     * value, or with $match 'starts' at its start.
     *
     * @param mixed  $string
     * @param string $match
     *
     * @return int|string
     */
    public function quoteLike($string, $match = 'contains')
    {
        $text = is_scalar($string) ? (string) $string : '';
        $text = strtr($text, array('\\' => '\\\\', '%' => '\\%', '_' => '\\_'));

        return $this->quote(('starts' === $match) ? $text . '%' : '%' . $text . '%');
    }

    /**
     * A name (table or field) quoted for the database.
     */
    public function quote_db($string)
    {
        return $this->nameQuoted($string);
    }

    /**
     * SQL for the database's current date and time.
     *
     * @return string
     */
    public function dbfnNow()
    {
        return 'NOW()';
    }

    /**
     * The current date and time in UTC, as 'Y-m-d H:i:s'.
     */
    public function dbfnNowWithTZ()
    {
        return gmdate('Y-m-d H:i:s');
    }

    /**
     * SQL for the number of days from $date2 to $date1; either defaults to
     * now.
     *
     * @param string $date1
     * @param string $date2
     * @return string
     */
    public function dbfnDateDiff($date1 = '', $date2 = '')
    {
        $first = ('' == $date1) ? $this->dbfnNow() : $date1;
        $second = ('' == $date2) ? $this->dbfnNow() : $date2;

        return 'DATEDIFF(' . $first . ', ' . $second . ')';
    }

    /**
     * SQL for $date plus $interval of $unit; the date defaults to now.
     *
     * @param int|float $interval
     * @param string $unit
     * @return string
     */
    public function dbfnDateAdd($date, $interval = 0, $unit = 'DAY')
    {
        $start = ('' == $date) ? $this->dbfnNow() : $date;

        return 'DATE_ADD(' . $start . ', INTERVAL ' . $interval . ' ' . $unit . ')';
    }

    /**
     * Inserts $hash (field => value) into $table; see insertableValue() for
     * the values left out. Builds on this object without clearing it.
     *
     * @return int|false the new row's id
     */
    public function insertArray($table, &$hash)
    {
        $this->addTable($table);
        $noEmpty = $this->_columnsWithoutEmptyValue($table);
        foreach ($hash as $field => $value) {
            $value = $this->insertableValue($field, $value, $noEmpty);
            if (null !== $value) {
                $this->addInsert($field, $value);
            }
        }
        if (!$this->exec()) {
            return false;
        }

        return $this->_db->insert_id();
    }

    /**
     * Inserts the public properties of $object into $table, leaving out
     * those whose name starts with _ (and see insertableValue()). With
     * $keyName, the new row's id is put into the object. Builds on this
     * object without clearing it.
     *
     * @return bool
     *
     * @param bool $verbose
     */
    public function insertObject($table, &$object, $keyName = null, $verbose = false)
    {
        $this->addTable($table);
        $noEmpty = $this->_columnsWithoutEmptyValue($table);
        foreach (get_object_vars($object) as $field => $value) {
            if ('_' == substr($field, 0, 1)) {
                continue;
            }
            $value = $this->insertableValue($field, $value, $noEmpty);
            if (null !== $value) {
                $this->addInsert($field, $value);
            }
        }
        if (!$this->exec()) {
            return false;
        }

        $id = $this->_db->insert_id();
        if ($verbose) {
            echo 'id=[' . $id . '] ';
        }
        if ($keyName && $id) {
            $object->$keyName = $id;
        }

        return true;
    }

    /**
     * The value to write for an insertArray() or insertObject() field, or
     * null to leave the field out: nulls, arrays and objects are left out,
     * and so is an empty string for a column that can't hold one.
     */
    private function insertableValue($field, $value, $noEmpty)
    {
        if (null === $value || is_array($value) || is_object($value)) {
            return null;
        }
        if ('' === $value && in_array(strtolower($field), $noEmpty, true)) {
            return null;
        }

        return is_bool($value) ? (int) $value : $value;
    }

    /**
     * The columns of $table (lower case) where an empty string isn't a value:
     * numbers, dates and times. Read once per table.
     */
    protected function _columnsWithoutEmptyValue($table)
    {
        static $known = array();

        $table = $this->_table_prefix . $table;
        if (isset($known[$table])) {
            return $known[$table];
        }
        if (!method_exists($this->_db, 'MetaColumns')) {
            return array();
        }

        $kinds = array('int', 'tinyint', 'smallint', 'mediumint', 'bigint', 'integer', 'decimal', 'numeric',
            'float', 'double', 'real', 'bit', 'date', 'datetime', 'timestamp', 'time', 'year');
        $columns = array();
        $found = $this->_db->MetaColumns($table);
        foreach (is_array($found) ? $found : array() as $column) {
            if (in_array(strtolower($column->type), $kinds, true)) {
                $columns[] = strtolower($column->name);
            }
        }
        $known[$table] = $columns;

        return $columns;
    }

    /**
     * Updates $table from $hash (field => value), on the row whose $keyName
     * is $hash[$keyName]; fields whose name starts with _, arrays and objects
     * are left out. Empty values (null, '' and false) are written as SQL
     * NULL. Nothing is run, and false returned, when the key isn't among the
     * fields written or there is nothing else to change. Builds on this
     * object without clearing it.
     *
     * @return ADORecordSet|false
     */
    public function updateArray($table, &$hash, $keyName)
    {
        $this->addTable($table);
        $values = array();
        $keyFound = false;
        foreach ($hash as $field => $value) {
            if (is_array($value) || is_object($value) || '_' == $field[0]) {
                continue;
            }
            if ($field == $keyName) {
                // escaped as a string, inside quotes of its own
                $this->addWhere($keyName . " = '" . substr($this->_db->qstr($value, false), 1, -1) . "'");
                $keyFound = true;
                continue;
            }
            if (null === $value || '' === $value || false === $value) {
                $value = null;
            }
            $values[] = $field;
            $this->addUpdate($field, $value);
        }
        if (!$keyFound || !$values) {
            return false;
        }

        return $this->exec();
    }

    /**
     * Updates $table from the public properties of $object, on the row whose
     * $keyName is the object's (as an integer); properties whose name starts
     * with _, arrays and objects are left out, and so are nulls when
     * $updateNulls is false. Nothing is run, and false returned, when the key
     * isn't among the properties written or there is nothing else to change.
     * Builds on this object without clearing it.
     *
     * @return bool
     *
     * @param bool $updateNulls
     */
    public function updateObject($table, &$object, $keyName, $updateNulls = true)
    {
        $this->addTable($table);
        $values = array();
        $keyFound = false;
        foreach (get_object_vars($object) as $field => $value) {
            if (is_array($value) || is_object($value) || '_' == substr($field, 0, 1)) {
                continue;
            }
            if ($field == $keyName) {
                $this->addWhere($keyName . " = '" . (int) $value . "'");
                $keyFound = true;
                continue;
            }
            if (null === $value && !$updateNulls) {
                continue;
            }
            $values[] = $field;
            $this->addUpdate($field, $value);
        }
        if (!$keyFound || !$values) {
            return false;
        }

        return (bool) $this->exec();
    }

    /**
     * SQL that joins its arguments into one string.
     *
     * @deprecated since v3.0
     */
    public function concat()
    {
        trigger_error('concat() has been deprecated in v3.0 and will be removed in v6.0. Please concatenate in PHP instead.', E_USER_NOTICE);

        return call_user_func_array(array($this->_db, 'Concat'), func_get_args());
    }

    /**
     * SQL for a field, or the value given when the field is NULL.
     *
     * @deprecated since v3.0
     */
    public function ifNull($field, $nullReplacementValue)
    {
        trigger_error('ifNull() has been deprecated in v3.0 and will be removed in v6.0. There is no replacement.', E_USER_NOTICE);

        return $this->_db->IfNull($field, $nullReplacementValue);
    }

    /**
     * No longer available.
     *
     * @deprecated since v3.0
     *
     * @return void
     */
    public function loadArrayList()
    {
        trigger_error('loadArrayList has been deprecated in v3.0 to comply with the license change.', E_USER_NOTICE);
    }

    /**
     * No longer available.
     *
     * @deprecated since v3.0
     *
     * @return void
     */
    public function execXML()
    {
        trigger_error('execXML has been deprecated in v3.0 to comply with the license change.', E_USER_NOTICE);
    }
}

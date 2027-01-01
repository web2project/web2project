<?php
/**
 * Parent class to all database table derived objects
 *
 * @package web2project\core
 * @author  Andrew Eddie <eddieajau@users.sourceforge.net>
 *
 * @abstract
 */

abstract class w2p_Core_BaseObject extends w2p_System_Event implements w2p_Interfaces_Listener
{

    /**
     *     @var string Name of the table prefix in the db schema
     */
    protected $_tbl_prefix = '';

    /**
     *     @var string Name of the table in the db schema relating to child class
     */
    protected $_tbl = '';

    /**
     *     @var string Name of the primary key field in the table
     */
    protected $_tbl_key = '';

    /**
     *     @var array<int|string, string> Error messages keyed by field or check name
     */
    protected $_error = array();

    /**
     * Why the last load(), store() or delete() failed (#478), so callers
     * can tell "no such record" from "not allowed" without parsing
     * messages. The 6.0 *OrFail() methods (#488) turn it into an exception
     * and the API into an HTTP status.
     */
    const FAILURE_NOT_FOUND = 'not_found';   // load: no such row
    const FAILURE_FORBIDDEN = 'forbidden';   // no view, edit, add or delete right
    const FAILURE_INVALID   = 'invalid';     // isValid()/check() failed
    const FAILURE_CONFLICT  = 'conflict';    // canDelete(): dependent records
    const FAILURE_DATABASE  = 'database';    // the query failed

    /**
     * @var string|null one of the FAILURE_* codes, or null
     */
    protected $_failure = null;

    /**
     * @var w2p_Database_Query Query Handler
     */
    protected $_query;

    /**
     * The records each getAllowedRecords() question has given in this
     *   request. A page asks for the same allowed companies, departments,
     *   projects and tasks many times (once for each permission check of a
     *   project or task); any change to the database through
     *   w2p_Database_Query empties this.
     *
     * @var array<string, mixed>
     */
    private static array $allowedRecords = array();
    // 'Create' or 'Update' during store(); subclasses read it (CEvent).
    protected $_event;

    /**
     * @var w2p_Core_CAppUI permissions/preference/translation object
     */
    protected $_AppUI;
    /**
     * @var w2p_Extensions_Permissions the permission checks, from $_AppUI->acl()
     */
    protected $_perms;
    protected $_w2Pconfig;

    /**
     * @var string Internal name of the module as stored in the 'mod_directory' of the 'modules' table, and the 'value' field of the 'gacl_axo' table
     */
    protected $_tbl_module;
    /**
     * The id of the object being deleted, set by hook_preDelete() for
     * hook_postDelete().
     *
     * @var int|null
     */
    protected $_old_key = null;

    /**
     * The project of a record that is being deleted, read before the row is
     * gone so the delete's history entry can carry it.
     */
    protected int $_old_project = 0;
    /**
     * The project being deleted while deleteWithProject() runs. Protected, so
     * bind() can't set it from a request.
     */
    protected int $_projectDelete = 0;
    protected $_dispatcher;
    protected $_locale_char_set;

    /**
     * Custom field values for the next store(), from setCustomFields().
     * When null, store() takes them from $_POST.
     *
     * @var array<string, mixed>|null
     */
    protected $_customFieldValues = null;

    /**
     * Public properties a class works out itself (a budget, a contact's login
     * name) instead of reading them from its table. They are declared, as PHP
     * 8.2 expects, but bind() never fills them from a posted form, so store()
     * can't be made to write them as columns.
     *
     * @var string[]
     */
    protected $_derivedProperties = array();

    /**
     *     Object constructor to set table and key field. This should be overridden by all submodules
     *
     * @param string $table     name of the table in the db schema relating to child class
     * @param string $key       name of the primary key field in the table
     * @param string $module    name as stored in the 'mod_directory' of the 'modules' table, and the 'value' field of the 'gacl_axo' table. It is used for permission checking in situations where the table name is different from the module folder name. For compatibility sake this variable is set equal to the $table if not set as failsafe.
     */
    public function __construct($table, $key, $module = '')
    {
        $this->_error = array();
        $this->_tbl = $table;
        $this->_tbl_key = $key;
        $this->_tbl_module = ('' == $module) ? $table : $module;

        $this->_tbl_prefix = w2PgetConfig('dbprefix', '');
        $this->_query = new w2p_Database_Query;

        /**
         * I hate this global but this will allow us to get rid of all the
         *   others, so I think it's the best approach for now.
         *                                           ~ caseydk 27 Dec 2011
         */
        /** @var w2p_Core_CAppUI|null $AppUI */
        global $AppUI;
        $this->_AppUI = is_null($AppUI) ? new w2p_Core_CAppUI() : $AppUI;
        $this->_perms = $this->_AppUI->acl();
        global $locale_char_set;
        $this->_locale_char_set = $locale_char_set;

        /**
         * This block does a lot and may need to be simplified.. but the point
         *   is that it sets up all of our base Events for later notifications,
         *   logging, etc. We also need a way to enable Core Modules (CProject,
         *   CTask, etc) and Add On Modules to add their own hooks.
         */
        $this->_subscribeToEvents();
        parent::__construct($this->_tbl_module, get_class($this), array());
    }

    /**
     * Creates this object's dispatcher and subscribes the object to its own
     *   store/create/update/delete/load events, which run the hook_* methods.
     *
     * @return void
     */
    private function _subscribeToEvents()
    {
        $this->_dispatcher = new w2p_System_Dispatcher();
        $events = array('preStoreEvent', 'postStoreEvent', 'preCreateEvent', 'postCreateEvent',
            'preUpdateEvent', 'postUpdateEvent', 'preDeleteEvent', 'postDeleteEvent',
            'preLoadEvent', 'postLoadEvent');
        foreach ($events as $event) {
            $this->_dispatcher->subscribe($this, get_class($this), $event);
        }
    }

    /**
     * A clone (see duplicate()) gets its own query and dispatcher. With the
     *   shallow copy, the clone's events went to the original object, so
     *   storing a copied task ran the hooks on the source task: the target
     *   project's task count, the copy's parent and its path were never set.
     *   Reported by Klaus Buecher (opto), b32f3f28.
     *
     * @return void
     */
    public function __clone()
    {
        $this->_query = new w2p_Database_Query;
        $this->_subscribeToEvents();
    }

    /**
     * An object held in the session (CAppUI::holdObject() after a failed
     *   save) comes back with the query of the request that stored it, whose
     *   database connection is closed, so every query it ran was a fatal
     *   "mysqli object is already closed" Error.
     *
     * @return void
     */
    public function __wakeup()
    {
        $this->_query = new w2p_Database_Query;
    }

    /**
     * Since Dependency injection isn't feasible due to the sheer number of
     *   calls to the above constructor, this is a way to hijack the current
     *   $this->_query and manipulate it however we want.
     *
     *   @param w2p_Database_Query|null $override A database connection (real or mocked)
     *
     * @return void
     */
    public function overrideDatabase($override)
    {
        if (!is_null($override)) {
            $this->_query = $override;
        }
    }

    /**
     * Since Dependency injection isn't feasible due to the sheer number of
     *   calls to the above constructor, this is a way to hijack the current
     *   $this->_AppUI and manipulate it however we want.
     *
     *   @param w2p_Core_CAppUI $override A permissions/preferences object (real or mocked)
     *
     * @return void
     */
    public function overrideAppUI($override)
    {
        $this->_AppUI = $override;
        $this->_perms = $this->_AppUI->acl();
    }

    /**
     * The error messages from the last load(), store() or delete(), keyed by
     * field or check name.
     *
     *     @return array<int|string, string> Returns the error messages
     */
    public function getError()
    {
        return $this->_error;
    }

    /**
     * Why the last load(), store() or delete() failed: one of the FAILURE_*
     * codes, or null when nothing has failed since the errors were cleared.
     *
     * @return string|null
     */
    public function getFailure()
    {
        return $this->_failure;
    }

    /**
     * Records why an operation failed and, when a key is given, its
     * message for getError(): the given message, or the key translated.
     *
     * @param string      $failure one of the FAILURE_* codes
     * @param string|null $key     the getError() key
     * @param string|null $message
     *
     * @return false so callers can return $this->fail(...)
     */
    protected function fail($failure, $key = null, $message = null)
    {
        $this->_failure = $failure;
        if (null !== $key) {
            $this->_error[$key] = (null === $message) ? $this->_AppUI->_($key) : $message;
        }

        return false;
    }

    /**
     * Converts a failed legacy operation into a typed exception.
     *
     * @param string $operation
     *
     * @return never
     */
    private function throwFailure($operation)
    {
        switch ($this->_failure) {
            case self::FAILURE_NOT_FOUND:
                throw new \Web2project\Exceptions\NotFound('The requested record was not found.');
            case self::FAILURE_FORBIDDEN:
                throw new \Web2project\Exceptions\Forbidden('You are not allowed to perform this operation.');
            case self::FAILURE_INVALID:
                throw new \Web2project\Exceptions\Validation($this->_error);
            case self::FAILURE_CONFLICT:
                throw new \Web2project\Exceptions\Conflict('The operation conflicts with the current state.');
            default:
                $failure = null === $this->_failure ? 'unclassified' : $this->_failure;
                throw new \RuntimeException(sprintf('%s failed (%s).', ucfirst($operation), $failure));
        }
    }

    /**
     * Records why a field failed isValid(), for the user. The error is keyed
     *   by the field's name (the column), so a form can find the field to
     *   highlight it or show a hint; the message is translated.
     *
     * @param string $field   the column, e.g. 'company_name'
     * @param string $message a locale key, with %s for the label: 'fieldRequired',
     *                        'fieldInvalid', 'fieldInUse', ...
     * @param string $label   a locale key for the field, usually the form's
     *                        label, e.g. 'Name'
     *
     * @return void
     */
    protected function fieldError($field, $message = 'fieldRequired', $label = '')
    {
        $label = ('' === $label) ? '' : $this->_AppUI->_($label);
        $this->_error[$field] = str_replace('%s', $label, $this->_AppUI->_($message));
    }

    /**
     * Sets the custom field values the next store() saves, by field name,
     * instead of taking them from $_POST (for imports, cron jobs, the API).
     * Fields not given keep their values.
     *
     * @param array<string, mixed> $values
     *
     * @return $this
     */
    public function setCustomFields(array $values)
    {
        $this->_customFieldValues = $values;

        return $this;
    }

    /**
     * Forgets the errors and the failure code of the last load(), store() or
     * delete().
     *
     * @return void
     */
    public function clearErrors()
    {
        $this->_error = array();
        $this->_failure = null;
    }

    /**
     *     Binds a named array/hash to this object
     *
     * @param mixed $hash
     * @param string|null $prefix          Defaults to null, prefix to use with hash keys
     * @param bool $checkSlashes    Defaults to true, strip any slashes from the hash values
     * @param bool $bindAll
     *
     * @return bool
     */
    public function bind($hash, $prefix = null, $checkSlashes = true, $bindAll = false)
    {
        if (!is_array($hash)) {
            $this->_error[] = get_class($this) . '::bind failed.';
            return false;
        } else {
            foreach ($this->_derivedProperties as $field) {
                unset($hash[$field], $hash[$prefix . $field]);
            }
            /**
             * We need to filter out any object values from the array/hash so the bindHashToObject()
             * doesn't die. We also avoid issues such as passing objects to non-object functions
             * and copying object references instead of cloning objects. Object cloning (if needed)
             * should be handled seperatly anyway.
             */
            $filtered_hash = array();
            
            foreach ($hash as $k => $v) {
                if (!(is_object($hash[$k]))) {
                    $filtered_hash[$k] = (is_string($v)) ? htmlentities($v, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401, 'UTF-8') : $v;
                }
            }
            $q = $this->_getQuery();
            $q->bindHashToObject($filtered_hash, $this, $prefix, $checkSlashes, $bindAll);

            return true;
        }
    }

    /**
     * Loads this object or throws a typed exception on failure.
     *
     * @param int|string|null $oid
     * @param bool            $strip
     *
     * @return bool
     */
    public function loadOrFail($oid = null, $strip = true)
    {
        if (false === $this->load($oid, $strip)) {
            $this->throwFailure('load');
        }

        return true;
    }

    /**
     * Loads this object from the database.
     *
     * @param int|string|null $oid the id to load. Leave it out (or pass null)
     *                              to reload the object's own id; any other
     *                              value that isn't a positive integer is not
     *                              found.
     * @param bool $strip
     *
     * @return bool
     */
    public function load($oid = null, $strip = true)
    {
        return $this->loadStored($oid, $strip, true);
    }

    /**
     * load() without its preLoad and postLoad hooks: the row, bound as
     *   load() binds it, and the same canView() check, for code that only
     *   reads the row's own fields (a list cell that shows a name). The
     *   hooks of CTask and CProject read their budgets, which such code
     *   doesn't use.
     *
     * @param int|string|null $oid as for load()
     * @param bool $strip as for load(); a class whose load() has another
     *                    default overrides this to keep it (CTask)
     *
     * @return bool as load() returns
     */
    public function loadWithoutHooks($oid = null, $strip = true)
    {
        return $this->loadStored($oid, $strip, false);
    }

    /**
     * What load() does, with or without its preLoad and postLoad hooks.
     *
     * @param int|string|null $oid
     * @param bool $strip
     */
    private function loadStored($oid, $strip, bool $hooks): bool
    {
        // A failed load records not_found or forbidden (getFailure()) but no
        // message: pages treat both alike, so they don't reveal whether a
        // record they won't show exists.
        $this->_failure = null;
        if ($hooks) {
            $this->_dispatcher->publish(new w2p_System_Event(get_class($this), 'preLoadEvent'));
        }

        $k = $this->_tbl_key;
        // No id given: reload the object's own (CProject::company() and
        // CFile::canAdmin() set the id, then call load()). An id that was
        // given is never swapped for the object's own: load(0) on a loaded
        // object used to reload that row and return true (#607).
        $fromObject = (null === $oid);
        $id = $this->validId($fromObject ? $this->$k : $oid);
        if (!$id) {
            // The object is left as it was. Its own id may be '' after
            // bind(), which used to build "WHERE x_id = " and an SQL error.
            return $this->fail(self::FAILURE_NOT_FOUND);
        }
        $this->$k = $id;
        $oid = $id;
        $q = $this->_getQuery();
        $q->addTable($this->_tbl);
        $q->addWhereEquals($this->_tbl_key, $oid);
        $hash = $q->loadHash();
        //If no record was found send false because there is no data
        if (!$hash) {
            $this->$k = null;
            return $this->fail(self::FAILURE_NOT_FOUND);
        }
        // canView() runs on the stored row. Run before it, it saw only the id,
        // so checks on other fields (a private event's owner, a file's or
        // link's project and task) always passed (GHSA-67h6-cg3r-w65f). When
        // the check fails, the object is left as it was, so a caller that
        // ignores the result shows nothing of the row.
        $before = array();
        foreach (array_keys($hash) as $field) {
            if (property_exists($this, $field)) {
                $before[$field] = $this->$field;
            }
        }
        $q->bindHashToObject($hash, $this, null, $strip);
        if (!$this->canView()) {
            foreach ($before as $field => $value) {
                $this->$field = $value;
            }
            $this->$k = $oid;
            return $this->fail(self::FAILURE_FORBIDDEN);
        }
        if ($hooks) {
            $this->_dispatcher->publish(new w2p_System_Event(get_class($this), 'postLoadEvent'));
        }

        return true;
    }

    /**
     * The id load() should look up: a positive integer, or a string or float
     *   holding one. Anything else (0, '', '0', 'abc', '5abc', negatives,
     *   arrays) gives 0.
     *
     * @param mixed $value
     *
     * @return int
     */
    private function validId($value)
    {
        if (is_int($value)) {
            return ($value > 0) ? $value : 0;
        }
        if ((is_string($value) || is_float($value)) && is_numeric($value)
                && (float) $value == (int) $value && (int) $value > 0) {
            return (int) $value;
        }

        return 0;
    }

    /**
     * Although this is a new method in this class, it is deprecated because it is replacing all the subclass
     *   implementations.
     *
     * @deprecated
     */
    public function loadFull($notUsed, $object_id) {     $this->load($object_id);        }

    /**
     *     Returns an array, keyed by the key field, of all elements that meet
     *     the where clause provided. Ordered by $order key.
     *
     * @param string|null $order
     * @param string|null $where
     *
     * @return array<mixed>
     */
    public function loadAll($order = null, $where = null)
    {
        $q = $this->_getQuery();
        $q->addTable($this->_tbl);
        if ($order && property_exists($this, $order)) {
            $q->addOrder($order);
        }
        if ($where) {
            $q->addWhere($where);
        }
        $result = $q->loadHashList($this->_tbl_key);

        return $result;
    }

    /**
     *     Return a w2p_Database_Query object seeded with the table name.
     *
     *     @param string $alias optional alias for table queries.
     *
     *     @return w2p_Database_Query object
     */
    public function &getQuery($alias = null)
    {
        $q = $this->_getQuery();
        $q->addTable($this->_tbl, $alias);
        return $q;
    }

    /**
     *     Generic check method, overload as needed
     *
     *     @return array<int|string, string> Empty if the object is ok
     */
    public function check()
    {
        $this->isValid();

        return $this->getError();
    }

    /**
     * This function does just what you think it does. The nice thing is that
     *    since it always returns a boolean (storing the errors in the
     *    $this->_errors, we can make decisions based on it even if we don't
     *    care about the errors.
     *
     * @return bool
     */
    public function isValid()
    {
        return true;
    }
    /**
     *     Clone the current record
     *
     *     @author handco <handco@users.sourceforge.net>
     *     @return object    The new record object or null if error
     * */
    public function duplicate()
    {
        /**
         *  PHP4 is no longer supported or allowed. The
         *    installer/upgrader/converter simply stops executing.
         *  This method also appears (modified) in the w2p_Utilities_Date and w2p_Database_Query class.
         */

        $_key = $this->_tbl_key;

        $newObj = clone ($this);
        $newObj->$_key = '';

        return $newObj;
    }

    /**
     *     Default trimming method for class variables of type string
     *
     *     @return void
     */
    public function w2PTrimAll()
    {
        $trim_arr = get_object_vars($this);
        foreach ($trim_arr as $trim_key => $trim_val) {
            if (!(strcasecmp(gettype($trim_val), 'string'))) {
                $this->{$trim_key} = trim($trim_val, " \t\r\n\0\x0B");
            }
        }
    }

    /**
     * Inserts a new row or updates an existing row, throwing on failure.
     *
     * @param bool $updateNulls
     *
     * @return bool
     */
    public function storeOrFail($updateNulls = false)
    {
        if (false === $this->store($updateNulls)) {
            $this->throwFailure('store');
        }

        return true;
    }

    /**
     * Inserts a new row if id is zero or updates an existing row in the database table.
     *
     * @param bool $updateNulls
     *
     * @return bool
     */
    public function store($updateNulls = false)
    {
        $result = false;
        $this->clearErrors();

        // The id must be a single value. bind() copies posted arrays as they
        // are, so a form that posts "project_id[]" would otherwise reach
        // updateObject(), which leaves a key that isn't a value out of the
        // WHERE clause and so updates every row of the table.
        $k = $this->_tbl_key;
        if (null !== $this->$k && !is_scalar($this->$k)) {
            $this->fieldError($k, 'fieldInvalid', 'ID');

            return $this->fail(self::FAILURE_INVALID);
        }

        // The right is checked first, before any event or hook runs, so a
        // refused save changes nothing (#478).
        $update = (0 != (int) $this->$k);
        if (!$this->checkStoreRight($update)) {
            return false;
        }

        $this->_dispatcher->publish(new w2p_System_Event(get_class($this), 'preStoreEvent'));

        $this->w2PTrimAll();

        if (!$this->isValid()) {
            return $this->fail(self::FAILURE_INVALID);
        }

        // NOTE: I don't particularly like this but it wires things properly.
        $this->_event = $update ? 'Update' : 'Create';
        $this->_dispatcher->publish(new w2p_System_Event(get_class($this), 'pre' . $this->_event . 'Event'));

        // A pre-hook can turn an update into a create (a file's new version
        // clears file_id) or a create into an update (Project Designer's
        // options find the user's row). Check the right for what will
        // actually be written.
        if ((0 != (int) $this->$k) !== $update) {
            $update = !$update;
            if (!$this->checkStoreRight($update)) {
                return false;
            }
        }

        $q = $this->_getQuery();
        if ($update) {
            $result = $q->updateObject($this->_tbl, $this, $this->_tbl_key, $updateNulls);
        } else {
            // A new record's key arrives as '' or 0 from forms; leave it out
            // so the database assigns it (insertObject() only skips null).
            $this->$k = null;
            $result = $q->insertObject($this->_tbl, $this, $this->_tbl_key);
        }

        if (!$result) {
            return $this->failDatabase('store');
        }

        // NOTE: I don't particularly like how the name is generated but it wires things properly.
        $this->_dispatcher->publish(new w2p_System_Event(get_class($this), 'post' . $this->_event . 'Event'));
        $this->_dispatcher->publish(new w2p_System_Event(get_class($this), 'postStoreEvent'));

        return $result;
    }

    /**
     * Checks the right to save: edit for an update, add for a create. A
     * refusal records forbidden; canEdit()/canCreate() may have said why
     * themselves (a duplicate email is a conflict), and otherwise the
     * generic permission message is added.
     *
     * @param bool $update
     *
     * @return bool
     */
    protected function checkStoreRight($update)
    {
        if ($update ? $this->canEdit() : $this->canCreate()) {
            return true;
        }
        if (null === $this->_failure) {
            if (empty($this->_error)) {
                $this->fail(self::FAILURE_FORBIDDEN, $update ? 'noEditPermission' : 'noCreatePermission');
            } else {
                $this->_failure = self::FAILURE_FORBIDDEN;
            }
        }

        return false;
    }

    /**
     * Records a failed query. The error log gets the table, the id and the
     * kind of error only (w2p_Database_Connection::failureDescription()),
     * never the SQL or the database's own text, which can quote values. The user gets "could not be
     * saved" or "could not be deleted", plus a message for each field the
     * database named, keyed by the field as isValid() does. A duplicate
     * entry is a conflict, not a database failure.
     *
     * @param string $action store or delete
     *
     * @return false
     */
    protected function failDatabase($action)
    {
        $connection = new w2p_Database_Connection($GLOBALS['db']);
        $errno = (int) $connection->errno();
        $text = (string) $connection->error();
        error_log(get_class($this) . '::' . $action . ' failed: '
            . $connection->failureDescription($this->_tbl, $this->{$this->_tbl_key}));

        foreach ($this->databaseFieldErrors($errno, $text) as $field => $message) {
            $this->_error[$field] = $message;
        }

        return $this->fail((1062 == $errno) ? self::FAILURE_CONFLICT : self::FAILURE_DATABASE,
                ('delete' == $action) ? 'deleteFailed' : 'saveFailed');
    }

    /**
     * The fields a MySQL error names, as field => readable message. Only
     *   this object's own properties are named.
     *
     * @param int    $errno
     * @param string $text
     *
     * @return array
     */
    protected function databaseFieldErrors($errno, $text)
    {
        $messages = array(
            1406 => 'fieldTooLong',     // Data too long for column 'x'
            1048 => 'fieldRequired',    // Column 'x' cannot be null
            1364 => 'fieldRequired',    // Field 'x' doesn't have a default value
            1366 => 'fieldInvalid',     // Incorrect integer value: ... for column 'x'
            1292 => 'fieldInvalid',     // Incorrect datetime value: ... for column 'x'
            1265 => 'fieldInvalid',     // Data truncated for column 'x'
            1264 => 'fieldInvalid',     // Out of range value for column 'x'
            1062 => 'fieldInUse',       // Duplicate entry 'v' for key 'x' (or 'table.x')
        );
        if (!isset($messages[$errno])
                || !preg_match("/(?:column|Field|key) '(?:[A-Za-z0-9_]+\.)?([A-Za-z0-9_]+)'/", $text, $match)) {
            return array();
        }
        $field = $match[1];
        if ('_' == substr($field, 0, 1) || !property_exists($this, $field)) {
            return array();
        }
        $label = $this->_AppUI->_(ucwords(str_replace('_', ' ', $field)));

        return array($field => str_replace('%s', $label, $this->_AppUI->_($messages[$errno])));
    }

    /**
     * Whether the user may save this record: edit it when it has an id,
     * create it when it hasn't.
     *
     * @return bool
     */
    public function canAddEdit()
    {
        if ($this->{$this->_tbl_key}) {
            return $this->canEdit();
        } else {
            return $this->canCreate();
        }
    }

    /**
     * Whether the user may use this record's module at all.
     *
     * @return bool
     */
    public function canAccess() {
        return $this->_perms->checkModuleItem($this->_tbl_module, 'access');
    }
    /**
     * Whether the user may create records in this module.
     *
     * @return bool
     */
    public function canCreate() {
        return $this->_perms->checkModuleItem($this->_tbl_module, 'add');
    }
    /**
     * Whether the user may edit this record.
     *
     * @return bool
     */
    public function canEdit() {
        return $this->_perms->checkModuleItem($this->_tbl_module, 'edit', $this->{$this->_tbl_key});
    }
    /**
     * Whether the user may view this record.
     *
     * @return bool
     */
    public function canView() {
        return $this->_perms->checkModuleItem($this->_tbl_module, 'view', $this->{$this->_tbl_key});
    }

    /**
     * Whether the current user may see the project and the task an object
     * is attached to. 0 (or empty) means none, which needs no check. This
     * is the rule the module lists apply (they leave out rows whose project
     * or task the user may not see), for pages that load one row by id.
     *
     * @param int|string|null $project_id
     * @param int|string|null $task_id
     *
     * @return bool
     */
    protected function canSeeProjectAndTask($project_id, $task_id = 0)
    {
        $project_id = is_numeric($project_id) ? (int) $project_id : 0;
        $task_id = is_numeric($task_id) ? (int) $task_id : 0;
        if (0 == $project_id && 0 == $task_id) {
            return true;
        }
        $perms = $this->_perms;
        if ($project_id < 0 || $task_id < 0 || !is_object($perms) || !method_exists($perms, 'checkModuleItem')) {
            return false;
        }
        if ($project_id && !$perms->checkModuleItem('projects', 'view', $project_id)) {
            return false;
        }

        if (0 == $task_id) {
            return true;
        }
        if (!$perms->checkModuleItem('tasks', 'view', $task_id)) {
            return false;
        }
        // The task's own access setting (private, participant, protected)
        // applies as well.
        $task = new CTask();
        $task->overrideDatabase($this->_query);

        return $task->canAccessStored($task_id);
    }

    /**
     * Whether the current user may attach an object to the project and task
     * given: the task must exist and belong to that project (or the project
     * is left at 0), and the user must be able to see both. bind() takes the
     * project and task from the request, so classes whose rows carry them
     * call this when one is added or moved (GHSA-5748-w3cw-m24j; the tasks
     * equivalent is GHSA-48ww-5h48-vwx9).
     *
     * @param int|string|null $project_id
     * @param int|string|null $task_id
     *
     * @return bool
     */
    protected function canUseProjectAndTask($project_id, $task_id = 0)
    {
        $project_id = is_numeric($project_id) ? (int) $project_id : 0;
        $task_id = is_numeric($task_id) ? (int) $task_id : 0;
        if ($task_id > 0) {
            $q = $this->_getQuery();
            $q->addTable('tasks');
            $q->addQuery('task_project');
            $q->addWhere('task_id = ' . $task_id);
            $task_project = $q->loadResult();
            $q->clear();
            if (!is_numeric($task_project) || ($project_id && (int) $task_project != $project_id)) {
                return false;
            }
            $project_id = (int) $task_project;
        }

        return $this->canSeeProjectAndTask($project_id, $task_id);
    }

    /**
     * The values the given columns hold in this object's stored row, or null
     * for a new object (or a row that is gone).
     *
     * @param array<string> $fields
     *
     * @return array<string, mixed>|null
     */
    protected function storedValues(array $fields)
    {
        $id = (int) $this->{$this->_tbl_key};
        if ($id <= 0) {
            return null;
        }
        $q = $this->_getQuery();
        $q->addTable($this->_tbl);
        $q->addQuery(implode(', ', $fields));
        $q->addWhereEquals($this->_tbl_key, $id);
        $row = $q->loadHash();
        $q->clear();

        return (is_array($row) && count($row)) ? $row : null;
    }

    /**
     * Deletes a record of a project that is being deleted. The project's
     * delete was already allowed, so canViewStored() accepts the record by its
     * <prefix>_project column, even when the user could not view it alone
     * (another user's private event, a file on one of the project's tasks,
     * which are deleted first). The delete right is still checked.
     *
     * @param int $oid
     * @param int $project_id
     *
     * @return bool
     */
    public function deleteWithProject($oid, $project_id)
    {
        $this->_projectDelete = (int) $project_id;
        $this->{$this->_tbl_key} = (int) $oid;
        try {
            $result = $this->delete();
        } finally {
            $this->_projectDelete = 0;
        }

        return (bool) $result;
    }

    /**
     * Whether the user may view this object's stored row, by the class's own
     * canView(). Edit and delete checks use it: bind() fills the object from
     * the request, so checking the object itself checks what the request
     * says, not the record it changes (GHSA-63pq-jm27-h4jf,
     * GHSA-67h6-cg3r-w65f). True for a new object.
     *
     * @return bool
     */
    protected function canViewStored()
    {
        $id = (int) $this->{$this->_tbl_key};
        if ($id <= 0) {
            return true;
        }
        if ($this->_projectDelete > 0) {
            // A record of the project being deleted (see deleteWithProject()).
            $column = preg_replace('/_id$/', '_project', $this->_tbl_key);
            $stored = property_exists($this, $column) ? $this->storedValues(array($column)) : null;

            return is_array($stored) && (int) $stored[$column] === $this->_projectDelete;
        }
        $class = get_class($this);
        $stored = new $class();
        $stored->overrideDatabase($this->_query);
        // The same user and permissions as this object.
        $stored->_AppUI = $this->_AppUI;
        $stored->_perms = $this->_perms;

        return (bool) $stored->load($id);
    }

    /**
     *     Generic check for whether dependencies exist for this object in the db schema, overload as needed
     *
     * @param string $notUsed
     * @param int|null $oid
     * @param array<mixed>|null $joins
     *
     * @return bool
     */
    public function canDelete($notUsed = '', $oid = null, $joins = null)
    {
        $k = $this->_tbl_key;
        if ($oid) {
            $this->$k = (int) $oid;
        }

        // First things first.  Are we allowed to delete?
        if (!$this->_perms->checkModuleItem($this->_tbl_module, 'delete', $this->$k)) {
            return $this->fail(self::FAILURE_FORBIDDEN, 'noDeletePermission');
        }

        /**
        * @todo This should confirm that the module is actually active and available before executing the query below
        */
        if (is_array($joins)) {
            foreach ($joins as $table) {
                $q = $this->_getQuery();
                $q->addQuery('COUNT(*)');
                $q->addTable($table['name']);
                $q->addWhereEquals((string) $table['joinfield'], (string) $this->$k);
                $records = (int) $q->loadResult();
                if ($records) {
                    $this->fail(self::FAILURE_CONFLICT, 'noDeleteRecord-' . $table['label'],
                            $this->_AppUI->_('You cannot delete this item. It is currently considered a ' . $table['label']));
                }
            }
        }

        return (count($this->_error)) ? false : true;
    }

    /**
     * Deletes this object or throws a typed exception on failure.
     *
     * @param int|null $oid
     *
     * @return bool
     */
    public function deleteOrFail($oid = null)
    {
        if (false === $this->delete($oid)) {
            $this->throwFailure('delete');
        }

        return true;
    }

    /**
     * Default delete method.
     *
     * @param int|null $oid
     *
     * @return bool
     */
    public function delete($oid = null)
    {
        $result = false;
        $this->clearErrors();

        $k = $this->_tbl_key;
        if ($oid) {
            $this->$k = (int) $oid;
        }

        // Check first: several hook_preDelete() implementations delete related
        // rows (a user's login and preferences, event attendees, forum visits),
        // which must not happen when the delete is refused.
        if (!$this->canDelete()) {
            //TODO: no clue why this is required..
            unset($this->_error['store']);
            // canDelete() said why: no right, or dependent records. An
            // override that refused without a message or a code gets the
            // generic permission message.
            if (empty($this->_error)) {
                return $this->fail(self::FAILURE_FORBIDDEN, 'noDeletePermission');
            }
            if (null === $this->_failure) {
                $this->_failure = self::FAILURE_FORBIDDEN;
                foreach (array_keys($this->_error) as $key) {
                    if (0 === strpos((string) $key, 'noDeleteRecord-')) {
                        $this->_failure = self::FAILURE_CONFLICT;
                    }
                }
            }
            return false;
        }

        $this->_dispatcher->publish(new w2p_System_Event(get_class($this), 'preDeleteEvent'));

        $q = $this->_getQuery();
        $q->setDelete($this->_tbl);
        $q->addWhereEquals($this->_tbl_key, (string) $this->$k);
        $result = $q->exec();

        if ($result) {
            $this->_dispatcher->publish(new w2p_System_Event(get_class($this), 'postDeleteEvent'));
        } else {
            $this->failDatabase('delete');
        }

        return $result;
    }

    /**
     *     Get specifically denied records from a table/module based on a user
     *
     *     @param int $uid User id number
     *
     *     @return array
     */
    public function getDeniedRecords($uid)
    {
        $uid = intval($uid);
        $uid || exit('FATAL ERROR ' . get_class($this) . '::getDeniedRecords failed, user id = 0');

        return $this->_perms->getDeniedItems($this->_tbl_module, $uid);
    }

    /**
     *     Returns a list of records visible to the user
     *
     * @param mixed $uid
     * @param string $fields        fields to be returned by the query, default is all
     * @param string $orderby       sort order for the query
     * @param string|null $index         name of field to index the returned array
     * @param array<mixed>|null $extra         array of additional sql parameters (from and where supported)
     * @param string $table_alias
     *
     * @return array<mixed>
     */
    public function getAllowedRecords($uid, $fields = '*', $orderby = '', $index = null, $extra = null, $table_alias = '')
    {
        $uid = (int) $uid;
        if (!$uid) {
            return array();
        }
        $question = array($this->_tbl, $uid, $fields, $orderby, $index, $extra, $table_alias);

        return $this->allowedRecordsOnce($question, function () use ($uid, $fields, $orderby, $index, $extra, $table_alias) {
            return $this->readAllowedRecords($uid, $fields, $orderby, $index, $extra, $table_alias);
        });
    }

    /**
     * Forgets the records getAllowedRecords() has given, so the next call
     *   reads them again.
     */
    public static function forgetAllowedRecords(): void
    {
        self::$allowedRecords = array();
    }

    /**
     * The answer to a getAllowedRecords() question, read with $read the first
     *   time it is asked in this request. With a stand-in query or
     *   permissions object (a test's w2p_Mocks_Query or
     *   w2p_Mocks_Permissions), it is read every time.
     *
     * @param array<mixed> $question the arguments, which decide the answer
     * @param callable(): array<mixed> $read
     *
     * @return array<mixed>
     */
    protected function allowedRecordsOnce(array $question, callable $read): array
    {
        if (w2p_Database_Query::class !== get_class($this->_query)
            || w2p_Extensions_Permissions::class !== get_class($this->_perms)) {
            return $read();
        }
        $key = static::class . '|' . serialize($question);
        if (!array_key_exists($key, self::$allowedRecords)) {
            self::$allowedRecords[$key] = $read();
        }
        /** @var array<mixed> $records */
        $records = self::$allowedRecords[$key];

        return $records;
    }

    /**
     * The records visible to the user, as getAllowedRecords() gives them,
     *   read from the database.
     *
     * @param mixed $fields
     * @param mixed $orderby
     * @param mixed $index
     * @param array<mixed>|null $extra
     * @param mixed $table_alias
     *
     * @return array<mixed>
     */
    protected function readAllowedRecords(int $uid, $fields, $orderby, $index, $extra, $table_alias)
    {
        $deny = $this->_perms->getDeniedItems($this->_tbl_module, $uid);
        $allow = $this->_perms->getAllowedItems($this->_tbl_module, $uid);

        $q = $this->_getQuery();
        $q->addQuery($fields);
        $q->addTable($this->_tbl);

        if (isset($extra['from'])) {
            $q->addTable($extra['from']);
        }

        if (isset($extra['join']) && isset($extra['on'])) {
            $q->addJoin($extra['join'], $extra['join'], $extra['on']);
        }

        if (count($allow)) {
            if ((array_search('0', $allow)) === false) {
                //If 0 (All Items of a module) are not permited then just add the allowed items only
                $q->addWhereIn(($table_alias ? $table_alias . '.' : '') . $this->_tbl_key, array_map('intval', $allow));
            }
            //Denials are only required if we were able to see anything in the first place so now we handle the denials
            if (count($deny)) {
                if ((array_search('0', $deny)) === false) {
                    //If 0 (All Items of a module) are not on the denial array then just deny the denied items
                    $q->addWhere(($table_alias ? $table_alias . '.' : '') . $this->_tbl_key . ' NOT IN (' . implode(',', array_map('intval', $deny)) . ')');
                } elseif ((array_search('0', $allow)) === false) {
                    //If 0 (All Items of a module) are denied and we have granted some then implicit denial to everything else is already in place
                } else {
                    //if we allow everything and deny everything then denials have higher priority... Deny Everything!
                    $q->addWhere('0=1');
                }
            }
        } else {
            //if there are no allowances, deny!
            $q->addWhere('0=1');
        }

        if (isset($extra['where'])) {
            $q->addWhere($extra['where']);
        }

        if ($orderby) {
            $q->addOrder($orderby);
        }
        return $q->loadHashList($index);
    }

    /**
     * SQL conditions that limit a query on this module's table to the records
     * user $uid may see: an IN list of allowed ids and a NOT IN list of denied
     * ones. Empty for no user or no restriction.
     *
     * @return array<int, string>
     */
    public function getAllowedSQL($uid, $index = null)
    {
        $uid = (int) $uid;
        if (!$uid) {
            return array();
        }
        $deny = $this->_perms->getDeniedItems($this->_tbl_module, $uid);
        $allow = $this->_perms->getAllowedItems($this->_tbl_module, $uid);

        if (!isset($index)) {
            $index = $this->_tbl_key;
        }
        $where = array();
        if (count($allow)) {
            if ((array_search('0', $allow)) === false) {
                //If 0 (All Items of a module) are not permited then just add the allowed items only
                $where[] = $index . ' IN (' . implode(',', $allow) . ')';
            }
            //Denials are only required if we were able to see anything in the first place so now we handle the denials
            if (count($deny)) {
                if ((array_search('0', $deny)) === false) {
                    //If 0 (All Items of a module) are not on the denial array then just deny the denied items
                    // TODO: The following line needs to be reworked/removed at some point.
                    $index = ('project_id' == $index) ? 'pr.project_id' : $index;
                    $where[] = $index . ' NOT IN (' . implode(',', $deny) . ')';
                } elseif ((array_search('0', $allow)) === false) {
                    //If 0 (All Items of a module) are denied and we have granted some then implicit denial to everything else is already in place
                } else {
                    //if we allow everything and deny everything then denials have higher priority... Deny Everything!
                    $where[] = '0=1';
                }
            }
        } else {
            //if there are no allowances, deny!
            $where[] = '0=1';
        }
        return $where;
    }

    /**
     * This method applies permissions to the SQL statement on the fly
     *   respecting the object hierarchy.
     *
     * Currently this handles the $query with a pass by reference and so you
     *   didn't need to pass the object back. I've added a return so we can
     *   get rid of the pbr at some point.
     *
     * @param int                   $uid
     * @param w2p_Database_Query    $query
     * @param string                $index
     *
     * @return w2p_Database_Query
     */
    public function setAllowedSQL($uid, $query, $index = null)
    {
        $where = $this->getAllowedSQL($uid, $index);
        foreach($where as $criteria) {
            $query->addWhere($criteria);
        }

        return $query;
    }

    /**
     * API filter and sort names mapped to database columns. Subclasses should
     * expose only fields that are safe and useful to query.
     *
     * @return array<string, string>
     */
    protected function getListAllowedFieldMap(): array
    {
        return array();
    }

    /**
     * Lists ACL-visible records using allow-listed filters and a stable cursor.
     *
     * @param array<array-key, mixed> $filters
     * @param string|null          $sort API field, prefixed with "-" for descending
     * @param int                  $limit
     * @param string|null          $cursor
     *
     * @return array{items: list<array<string, mixed>>, nextCursor: string|null}
     */
    public function listAllowed(array $filters, ?string $sort, int $limit, ?string $cursor): array
    {
        if ($limit < 1 || $limit > 200) {
            throw new \Web2project\Exceptions\Validation(array('limit' => 'Must be between 1 and 200.'));
        }

        $fields = array('id' => $this->_tbl_key) + $this->getListAllowedFieldMap();
        foreach ($fields as $name => $column) {
            if (!preg_match('/\A[a-zA-Z_][a-zA-Z0-9_]*\z/', $name)
                    || !preg_match('/\A[a-zA-Z_][a-zA-Z0-9_]*\z/', $column)) {
                throw new \LogicException('The list field map contains an invalid identifier.');
            }
        }

        $normalizedFilters = array();
        foreach ($filters as $field => $value) {
            if (!is_string($field) || !array_key_exists($field, $fields)) {
                throw new \Web2project\Exceptions\Validation(array('filters' => 'A filter field is not allowed.'));
            }
            if (null !== $value && !is_scalar($value)) {
                throw new \Web2project\Exceptions\Validation(array($field => 'A filter value must be scalar or null.'));
            }
            $normalizedFilters[$field] = $value;
        }
        ksort($normalizedFilters, SORT_STRING);

        $sortField = 'id';
        $direction = 'ASC';
        if (null !== $sort) {
            $descending = '' !== $sort && '-' === $sort[0];
            $sortField = $descending ? substr($sort, 1) : $sort;
            if ('' === $sortField || !array_key_exists($sortField, $fields)) {
                throw new \Web2project\Exceptions\Validation(array('sort' => 'A sort field is not allowed.'));
            }
            $direction = $descending ? 'DESC' : 'ASC';
        }

        $sortColumn = $fields[$sortField];
        $filterHash = hash('sha256', serialize($normalizedFilters));
        $cursorState = null === $cursor ? null
            : $this->decodeListAllowedCursor($cursor, $sortField, $direction, $filterHash);
        /** @var w2p_Core_CAppUI $appUI */
        $appUI = $this->_AppUI;
        $userId = (int) $appUI->user_id;
        if ($userId < 1) {
            return array('items' => array(), 'nextCursor' => null);
        }

        $query = $this->_getQuery();
        $query->addQuery('DISTINCT pr.*');
        $query->addTable($this->_tbl, 'pr');
        $this->setAllowedSQL($userId, $query);

        foreach ($normalizedFilters as $field => $value) {
            $column = 'pr.' . $fields[$field];
            $query->addWhere(null === $value ? $column . ' IS NULL'
                : $column . ' = ' . $this->quoteListAllowedValue($query, $value));
        }

        $idColumn = 'pr.' . $this->_tbl_key;
        $sortExpression = 'pr.' . $sortColumn;
        if (null !== $cursorState) {
            $idOperator = 'ASC' === $direction ? '>' : '<';
            $cursorId = $this->quoteListAllowedValue($query, $cursorState['id']);
            if ($sortColumn === $this->_tbl_key) {
                $query->addWhere($idColumn . ' ' . $idOperator . ' ' . $cursorId);
            } elseif (null === $cursorState['value']) {
                $query->addWhere('(' . $sortExpression . ' IS NULL AND ' . $idColumn . ' '
                    . $idOperator . ' ' . $cursorId . ')');
            } else {
                $value = $this->quoteListAllowedValue($query, $cursorState['value']);
                $query->addWhere('(' . $sortExpression . ' IS NULL OR ' . $sortExpression . ' '
                    . $idOperator . ' ' . $value . ' OR (' . $sortExpression . ' = ' . $value . ' AND '
                    . $idColumn . ' ' . $idOperator . ' ' . $cursorId . '))');
            }
        }

        if ($sortColumn !== $this->_tbl_key) {
            $query->addOrder('(' . $sortExpression . ' IS NULL) ASC');
        }
        $query->addOrder($sortExpression . ' ' . $direction);
        if ($sortColumn !== $this->_tbl_key) {
            $query->addOrder($idColumn . ' ' . $direction);
        }
        $query->setLimit($limit + 1);

        /** @var list<array<string, mixed>> $items */
        $items = array();
        try {
            if (!$query->exec(ADODB_FETCH_ASSOC)) {
                error_log(get_class($this) . '::listAllowed failed.');
                throw new \RuntimeException('The list query failed.');
            }
            while (false !== ($row = $query->fetchRow())) {
                if (!is_array($row)) {
                    throw new \RuntimeException('The list query returned an invalid row.');
                }
                $associativeRow = array();
                foreach ($row as $column => $value) {
                    if (!is_string($column)) {
                        throw new \RuntimeException('The list query returned a non-associative row.');
                    }
                    $associativeRow[$column] = $value;
                }
                $items[] = $associativeRow;
            }
        } finally {
            $query->clear();
        }

        $hasMore = count($items) > $limit;
        if ($hasMore) {
            array_pop($items);
        }
        $nextCursor = null;
        if ($hasMore) {
            $last = $items[count($items) - 1];
            $nextCursor = $this->encodeListAllowedCursor(
                $sortField,
                $direction,
                $filterHash,
                $last[$sortColumn],
                $last[$this->_tbl_key]
            );
        }

        return array('items' => $items, 'nextCursor' => $nextCursor);
    }

    /**
     * A list value quoted for SQL; throws when the query can't quote it.
     *
     * @param w2p_Database_Query $query
     * @param mixed              $value
     *
     * @return string
     */
    private function quoteListAllowedValue(w2p_Database_Query $query, $value): string
    {
        $quoted = $query->quote($value);
        if (!is_string($quoted) && !is_int($quoted)) {
            throw new \RuntimeException('The query could not quote a list value.');
        }

        return (string) $quoted;
    }

    /**
     * The opaque cursor listAllowed() hands back for the next page: the sort,
     * the filters and the last row's sort value and id, as URL-safe base64
     * JSON.
     *
     * @param string $sortField
     * @param string $direction
     * @param string $filterHash
     * @param mixed  $value
     * @param mixed  $id
     *
     * @return string
     */
    private function encodeListAllowedCursor($sortField, $direction, $filterHash, $value, $id): string
    {
        $json = json_encode(array(
            'sort' => $sortField,
            'direction' => $direction,
            'filters' => $filterHash,
            'value' => $value,
            'id' => $id,
        ), JSON_THROW_ON_ERROR);

        return rtrim(strtr(base64_encode($json), '+/', '-_'), '=');
    }

    /**
     * Reads a cursor made by encodeListAllowedCursor(), checking that it
     * belongs to the same sort and filters; throws a Validation exception
     * otherwise.
     *
     * @param string $cursor
     * @param string $sortField
     * @param string $direction
     * @param string $filterHash
     *
     * @return array{value: mixed, id: int|string}
     */
    private function decodeListAllowedCursor($cursor, $sortField, $direction, $filterHash): array
    {
        $invalid = static function () {
            throw new \Web2project\Exceptions\Validation(array('cursor' => 'The cursor is invalid.'));
        };
        if ('' === $cursor || strlen($cursor) > 4096) {
            $invalid();
        }

        $encoded = strtr($cursor, '-_', '+/');
        $encoded .= str_repeat('=', (4 - strlen($encoded) % 4) % 4);
        $json = base64_decode($encoded, true);
        if (false === $json) {
            $invalid();
        }

        try {
            $state = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            $invalid();
        }
        if (!is_array($state)
                || ($state['sort'] ?? null) !== $sortField
                || ($state['direction'] ?? null) !== $direction
                || ($state['filters'] ?? null) !== $filterHash
                || !array_key_exists('value', $state)
                || (null !== $state['value'] && !is_scalar($state['value']))
                || !isset($state['id'])
                || !(is_int($state['id']) || (is_string($state['id']) && ctype_digit($state['id'])))
                || (int) $state['id'] < 1) {
            $invalid();
        }

        return array('value' => $state['value'], 'id' => $state['id']);
    }

    /**
     * Decode HTML entities in object vars
     *
     * @return void
     */
    public function htmlDecode()
    {
        foreach (get_object_vars($this) as $k => $v) {
            if (is_array($v) or is_object($v) or $v == null) {
                continue;
            }
            if ($k[0] == '_') { // internal field
                continue;
            }
            $this->$k = htmlspecialchars_decode($v);
        }
    }

    /**
     *  This pre/post functions are only here for completeness. They are meant to
     *    be overridden by subclasses as needed.
     *
     *  It is important to remember the hook_pre* methods are called:
     *    -  before the object validation occurs. If you need to do something to
     *       make the object valid, this is where you do it.
     *    -  before the permissions check. So don't do anything dependent on specific
     *       access rights unless you check them yourself.
     *
     *  It is important to remember the hook_post* methods are called:
     *    -  if and only if the corresponding method executed successfully.
     *    -  For example, hook_postDelete() will execute only after the object is
     *       deleted as expected. In this case, don't count on using object properties.
     */

    /**
     * This method is called within $this->store() but before we attempt to
     *   store it. It is called regardless of whether or not the object is
     *   valid or the user has permissions. You might use this to make an
     *   object valid.
     *
     * @return \w2p_Core_BaseObject
     */
    protected function hook_preStore()      {   return $this;   }
    /**
     * This method is called after hook_preStore() but before we attempt to
     *   store it. It is called regardless of whether or not the object is
     *   valid or the user has permissions to create it. You might use this to
     *   make an object valid or set a create date.
     *
     * @return \w2p_Core_BaseObject
     */
    protected function hook_preCreate()     {   return $this;   }
    /**
     * This method is called after hook_preStore() but before we attempt to
     *   store it. It is called regardless of whether or not the object is
     *   valid or the user has permissions to update it. You might use this to
     *   make an object valid when it is being updated.
     *
     * @return \w2p_Core_BaseObject
     */
    protected function hook_preUpdate()     {   return $this;   }
    /**
     * This method is called within $this->delete() after canDelete() has
     *   allowed the delete and before the row is deleted, so it may clean up
     *   related data.
     *
     * We're grabbing the id here before we delete the object because we might
     *   need it later.
     *
     * @return \w2p_Core_BaseObject
     */
    protected function hook_preDelete()
    {
        $this->_old_key = (int) $this->{$this->_tbl_key};
        $this->_old_project = $this->getProjectId();

        return $this;

    }
    /**
     * Runs before load() reads the record; subclasses can prepare the object
     * here.
     *
     * @return $this
     */
    protected function hook_preLoad()       {   return $this;   }

    /**
     * This method is called within $this->store() but only after the object
     *   was stored properly. You might use this to send notifications or
     *   update other objects.
     *
     * @todo TODO: I REALLY hate this $_POST here.. it's just asking for trouble.
     *
     * @return \w2p_Core_BaseObject
     */
    protected function hook_postStore()
    {
        // Only the custom fields given a value (by the add/edit form, or by
        // setCustomFields()) are written; a store() from anywhere else
        // leaves them as they are.
        $values = (null !== $this->_customFieldValues) ? $this->_customFieldValues : $_POST;
        $custom_fields = new w2p_Core_CustomFields($this->_tbl_module, 'addedit', $this->{$this->_tbl_key}, 'edit');
        $custom_fields->bind($values);
        if ($custom_fields->hasBoundValues()) {
            $custom_fields->store($this->{$this->_tbl_key}, true);
        }

        // The history entry is labelled with the object's <prefix>_name. Not
        // every class has one (CUser has no user_name), so only read it when
        // the property exists or the class provides it through __get(): a
        // class with __isset() says whether it does (CUser keeps loadFull()'s
        // columns that way), one without (CContact's contact_name) is read.
        $prefix = $this->_getColumnPrefixFromTableName($this->_tbl);
        $nameProperty = $prefix . '_name';
        $hasName = property_exists($this, $nameProperty)
            || (method_exists($this, '__isset') ? isset($this->$nameProperty) : method_exists($this, '__get'));
        $name = $hasName ? (string) $this->$nameProperty : '';
        addHistory($this->_tbl, $this->{$this->_tbl_key}, $this->_event, $name, $this->getProjectId());

        return $this;
    }
    /**
     * This method is called within $this->store() but only after the object
     *   was created properly. You might use this to send notifications or
     *   update other objects.
     *
     * @return \w2p_Core_BaseObject
     */
    protected function hook_postCreate()    {   return $this;   }
    /**
     * This method is called within $this->store() but only after the object
     *   was updated properly. You might use this to send notifications or
     *   update other objects.
     *
     * @return \w2p_Core_BaseObject
     */
    protected function hook_postUpdate()    {   return $this;   }
    /**
     * This method is called only if $this->delete() was successful. It is
     *   often used for cleaning up other things like custom fields or related
     *   objects.
     *
     * @return \w2p_Core_BaseObject
     */
    protected function hook_postDelete()
    {
        /**
         * @todo I don't like that we have to initialize this null but it's
         *   needed to delete the custom field values from the object we just
         *   deleted.
         */
        // Custom fields belong to a module's own records (a task, a project).
        // A class with another table in the module (task logs, forum
        // messages, file folders) shares ids with nothing there, so it has
        // no values to remove: removing them by id would hit the module
        // record with the same number.
        if ($this->_tbl === $this->_tbl_module) {
            $custom_field = new w2p_Core_CustomField('notUsed', 'notUsed2',
                'notUsed3', 'notUsed4', 'notUsed5', 'notUsed6');
            $custom_field->deleteByObject($this->_old_key, $this->_tbl_module);
        }

        addHistory($this->_tbl, $this->{$this->_tbl_key}, 'delete', '', $this->_old_project);
        return $this;
    }
    /**
     * This method is called within $this->load() but only after the object
     *   was loaded properly.
     *
     * @return \w2p_Core_BaseObject
     */
    protected function hook_postLoad()      {   return $this;   }


    /** {@inheritDoc} */
    public function publish(w2p_System_Event $event)
    {
        $hook = substr($event->getEventName(), 0, -5);

        switch ($hook) {
            case 'preStore':
            case 'postStore':
            case 'preCreate':
            case 'postCreate':
            case 'preUpdate':
            case 'postCreate':
            case 'preUpdate':
            case 'postUpdate':
            case 'preLoad':
            case 'postLoad':
            case 'preDelete':
            case 'postDelete':
                $this->{'hook_' . $hook}();
                break;
            default:
            //do nothing
        }
    }

    /**
     * Returns a clean query object
     *
     * Clears out the query and then returns it for use
     *
     * @return w2p_Database_Query Clean query object
     */
    protected function _getQuery()
    {
        $this->_query->clear();
        $this->_query->direct_query = false;
        return $this->_query;
    }

    /**
     * The project this record belongs to, written to history.history_project
     * so a project's History tab can list the changes to its tasks, files,
     * links and so on. Records that keep it in a <prefix>_project column
     * (task_project, file_project, link_project, ...) are handled here; when
     * the object was not loaded (e.g. delete($id) on a new object) the value
     * is read from the table. Classes that keep the project elsewhere
     * override this. Returns 0 for records without a project.
     *
     * @return int
     */
    protected function getProjectId()
    {
        $column = $this->_getColumnPrefixFromTableName($this->_tbl) . '_project';
        if (!property_exists($this, $column)) {
            return 0;
        }
        if ((int) $this->$column > 0) {
            return (int) $this->$column;
        }

        $id = (int) $this->{$this->_tbl_key};
        if ($id < 1) {
            return 0;
        }
        $q = new w2p_Database_Query();
        $q->addTable($this->_tbl);
        $q->addQuery($column);
        $q->addWhereEquals($this->_tbl_key, $id);

        return (int) $q->loadResult();
    }

    // TODO: create a proper "unpluralize" from this?
    /**
     * The column prefix for a table name: "projects" gives "project",
     * "companies" "company".
     *
     * @return string
     */
    protected function _getColumnPrefixFromTableName($tableName)
    {
        $prefix = substr($tableName, 0, -1);
        // companies -> company
        if (substr($prefix, -2) === 'ie') {
            $prefix = substr($prefix, 0, -2) . 'y';
        }
        
        return $prefix;
    }

    /**
     * Sets the record's id (its primary key property).
     *
     * @return void
     */
    public function setId($key)
    {
        $this->{$this->_tbl_key} = $key;
    }

    /**
     * The record's id (its primary key property).
     */
    public function getId()
    {
        return $this->{$this->_tbl_key};
    }
}

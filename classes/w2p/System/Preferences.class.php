<?php
/**
 * This is the core preferences object that runs both the default and User-based preferences.
 *
 * @package web2project\system
 *
 * @todo couldn't this just extend the BaseObject?
 */
class w2p_System_Preferences {
    /** This is the user_id */
    public $pref_user = null;
    /** There is no defined list of preferences, so we can add as needed */
    public $pref_name = null;
    /** This is the value itself */
    public $pref_value = null;

    protected $_query = null;

    /**
     * One user preference row (user_preferences).
     *
     * @todo refactor
     */
    public function __construct()
    {
        // empty constructor
        $this->_query = new w2p_Database_Query;
    }

    /**
     * Whether the signed-in user may edit the preferences of $user_id (0 for
     * the defaults). Your own: always. Anyone else's are on a System page,
     * so they also need access to the System module; then the defaults need
     * System edit, and another user's need edit on that user. The form, the
     * save and the "edit preferences" links all use this.
     *
     * @param int $user_id
     *
     * @return bool
     */
    public static function canEditFor($user_id)
    {
        global $AppUI;
        $user_id = (int) $user_id;
        if ($user_id && $user_id === (int) $AppUI->user_id) {
            return true;
        }
        if (!($AppUI->isActiveModule('system') && canAccess('system'))) {
            return false;
        }

        return $user_id ? (bool) canEdit('users', $user_id) : (bool) canEdit('system');
    }

    /**
     * Fills the preference from an array; returns an error message when it
     * isn't one.
     *
     * @todo refactor
     *
     * @return string|null
     */
    public function bind($hash)
    {
        if (!is_array($hash)) {
            return 'w2p_System_Preferences::bind failed';
        } else {
            $q = new w2p_Database_Query;
            $q->bindHashToObject($hash, $this);
            return null;
        }
    }

    /**
     * Preferences need no checks: always true.
     *
     * @todo refactor
     *
     * @return bool
     */
    public function isValid()
    {
        return true;
    }

    /**
     * Preferences need no checks: no errors.
     *
     * @todo refactor
     *
     * @return array
     */
    public function check()
    {
        return array();
    }

    /**
     * Saves the preference, replacing the user's earlier value; returns an
     * error message when it fails.
     *
     * @todo refactor
     */
    public function store()
    {
        $q = $this->_getQuery();

        if (($msg = $this->delete())) {
            return $msg;
        }
        $q = new w2p_Database_Query;
        if (!$q->insertObject('user_preferences', $this)) {
            return $this->databaseFailure('store', 'saveFailed');
        } else {
            return null;
        }
    }

    /**
     * Deletes the user's value for this preference; returns an error message
     * when it fails.
     *
     * @todo refactor
     */
    public function delete()
    {
        $q = $this->_getQuery();

        $q->setDelete('user_preferences');
        $q->addWhere('pref_user = ' . (int)$this->pref_user);
        $q->addWhere('pref_name = ' . $q->quote((string) $this->pref_name));
        if (!$q->exec()) {
            return $this->databaseFailure('delete', 'saveFailed');
        } else {
            return null;
        }
    }

    /**
     * Logs what failed (the table, the user and the kind of error, see
     * w2p_Database_Connection::failureDescription()) and returns the message for users,
     *   which doesn't show it (#478).
     *
     * @param string $action
     * @param string $messageKey
     *
     * @return string
     */
    protected function databaseFailure($action, $messageKey)
    {
        /** @var w2p_Core_CAppUI $AppUI */
        global $AppUI;
        $connection = new w2p_Database_Connection($GLOBALS['db']);
        error_log('w2p_System_Preferences::' . $action . ' failed: '
            . $connection->failureDescription('user_preferences', (int) $this->pref_user));

        return $AppUI->_($messageKey);
    }

    /**
     * Returns a clean query object
     *
     * Clears out the query and then returns it for use
     *
     * @todo refactor
     *
     * @return w2p_Database_Query Clean query object
     */
    protected function _getQuery()
    {
        $this->_query->clear();
        return $this->_query;
    }
}
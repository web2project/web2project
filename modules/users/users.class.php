<?php
/**
 * @package web2project\modules\core
 *
 * @todo refactor modules/admin to modules/users
 * @todo new query object
 * @todo refactor static methods
 */

class CUser extends w2p_Core_BaseObject
{

    public $user_id = null;
    public $user_username = null;
    public $user_password = null;
    public $user_parent = null;
    public $user_type = null;
    public $user_contact = null;
    public $user_signature = null;

    /** @var bool */
    protected $externally_created_user = false;
    /**
     * Set only while storeFromDirectory() runs.
     */
    protected $directory_user = false;
    protected $authenticator = null;

    private $perm_func = null;    
    private ?bool $authenticationStateSchemaAvailable = null;

    /**
     * Values that aren't columns of the users table: the contact, company,
     * department and feed token columns loadFull() reads with the user, and
     * what the user pages add for the form (the contact's fields for a new
     * user, the first role). PHP 8.2 deprecates creating them as properties,
     * and as properties store() would try to write them to the users table.
     * They are kept here, and $user->contact_email and the like read them
     * through __get().
     *
     * @var array
     */
    protected $_extra = array();

    /** {@inheritDoc} */
    public function __construct()
    {
        parent::__construct('users', 'user_id');
        
        $this->authenticator = new w2p_Authenticators_SQL();
    }

    /**
     * An extra property set on the user (such as one a query bound);
     * non-public properties can't be read.
     */
    public function __get($name)
    {
        if (array_key_exists($name, $this->_extra)) {
            return $this->_extra[$name];
        }
        if (property_exists($this, $name)) {
            throw new Error('Cannot access non-public property ' . static::class . '::$' . $name);
        }
        trigger_error('Undefined property: ' . static::class . '::$' . $name, E_USER_WARNING);

        return null;
    }

    /**
     * Keeps a property the class doesn't declare as an extra; non-public
     * properties can't be set.
     *
     * @return void
     */
    public function __set($name, $value)
    {
        if (property_exists($this, $name)) {
            throw new Error('Cannot access non-public property ' . static::class . '::$' . $name);
        }
        $this->_extra[$name] = $value;
    }

    /**
     * Whether an extra property is set.
     *
     * @return bool
     */
    public function __isset($name)
    {
        return isset($this->_extra[$name]);
    }

    /**
     * Removes an extra property.
     *
     * @return void
     */
    public function __unset($name)
    {
        unset($this->_extra[$name]);
    }

    /** {@inheritDoc} */
    public function isValid()
    {
        if ('' == trim((string) $this->user_username)) {
            $this->fieldError('user_username', 'fieldRequired', 'Login Name');
        }
        if (!$this->user_id && '' == trim((string) $this->user_password)) {
            $this->fieldError('user_password', 'fieldRequired', 'Password');
        }
        if (!$this->user_id && $this->user_exists($this->user_username)) {
            $this->fieldError('user_username', 'A user with this username already exists');
        }

        return (count($this->_error)) ? false : true;
    }

    /** {@inheritDoc} */
    protected function  hook_preCreate() {
        $this->perm_func = 'addLogin';
        $this->user_password = $this->authenticator->hashPassword($this->user_password);

        return parent::hook_preCreate();
    }

    /** {@inheritDoc} */
    protected function  hook_preUpdate() {
        $this->perm_func = 'updateLogin';
        $tmpUser = new CUser();
        $tmpUser->overrideDatabase($this->_query);
        $storedUserLoaded = $tmpUser->load($this->user_id);
        if (!$storedUserLoaded) {
            throw new \RuntimeException('The existing user password could not be verified.');
        }

        // An empty password, or the stored hash itself (the object was loaded
        // and stored again), keeps the existing hash. Anything else is a new
        // plain-text password. Comparing against a fresh hash would always
        // differ because password_hash() salts randomly.
        $password = (string) $this->user_password;
        if ('' == trim($password) || $password === (string) $tmpUser->user_password) {
            $this->user_password = $tmpUser->user_password;
        } else {
            $this->incrementAuthEpoch((int) $this->user_id);
            $this->user_password = $this->authenticator->hashPassword($password);
        }

        return parent::hook_preUpdate();
    }

    /**
     * Creates a user for someone a directory (LDAP, PostNuke) has just
     * authenticated. Unlike public sign-up (store(null, true)), this doesn't
     * depend on activate_external_user_creation, so turning sign-up off
     * doesn't also turn off directory provisioning (#437). Only call it after
     * the directory has verified the user.
     *
     * @return bool
     */
    public function storeFromDirectory()
    {
        $this->directory_user = true;
        try {
            return $this->store();
        } finally {
            $this->directory_user = false;
        }
    }

    /** {@inheritDoc} */
    public function store($notUsed = null, $externally_created_user = false)
    {
        $this->externally_created_user = $externally_created_user;

        // parent::store() checks the right first, then isValid().
        $result = parent::store();
        // users.user_username is unique (migration 077). Another request can
        // add the same username between isValid() and the insert; say so in
        // the same words as canCreate() and isValid() do.
        if (!$result && self::FAILURE_CONFLICT == $this->getFailure() && isset($this->_error['user_username'])) {
            $this->_error['user_username'] = $this->_AppUI->_('A user with this username already exists');
        }

        return $result;
    }

    /** {@inheritDoc} */
    protected function hook_postStore()
    {
        $this->_perms->{$this->perm_func}($this->user_id, $this->user_username);

        $q = $this->_getQuery();
        //Lets check if the user has allready default users preferences set, if not insert the default ones
        $q->addTable('user_preferences', 'upr');
        $q->addWhere('upr.pref_user = ' . (int) $this->user_id);
        $uprefs = $q->loadList();
        $q->clear();

        if (!count($uprefs) && $this->user_id > 0) {
            //Lets get the default users preferences
            $q->addTable('user_preferences', 'dup');
            $q->addWhere('dup.pref_user = 0');
            $w2prefs = $q->loadList();
            $q->clear();

            foreach ($w2prefs as $notUsed => $w2prefsvalue) {
                $q->addTable('user_preferences', 'up');
                $q->addInsert('pref_user', $this->user_id);
                $q->addInsert('pref_name', $w2prefsvalue['pref_name']);
                $q->addInsert('pref_value', $w2prefsvalue['pref_value']);
                $q->exec();
                $q->clear();
            }
        }

        return parent::hook_postStore();
    }

    /**
     * A user can always view their own information.
     *
     * @return bool
     */
    public function canView()
    {
        return (parent::canView() || $this->user_id == $this->_AppUI->user_id);
    }

    /**
     * A user can always edit their own information.
     *
     * @return bool
     */
    public function canEdit()
    {
        $result = false;
        if (parent::canEdit() || $this->user_id == $this->_AppUI->user_id) {
            $result = true;
        }
        return $result;
    }

    /** {@inheritDoc} */
    public function canCreate()
    {
        if ($this->user_exists($this->user_username)) {
            return $this->fail(self::FAILURE_CONFLICT, 'user_username', $this->_AppUI->_('A user with this username already exists'));
        }

        if (parent::canCreate() || $this->directory_user
            || ($this->externally_created_user && 'true' == w2PgetConfig('activate_external_user_creation', 'false'))) {
            return true;
        }

        return false;
    }

    /** {@inheritDoc} */
    public function canDelete($notUsed = null, $notUsed2 = null, $notUsed3 = null)
    {
        $tables[] = array('label' => 'Company Owner', 'name' => 'companies', 'idfield' => 'company_id', 'joinfield' => 'company_owner');
        $tables[] = array('label' => 'Department Owner', 'name' => 'departments', 'idfield' => 'dept_id', 'joinfield' => 'dept_owner');
        $tables[] = array('label' => 'Project Owner', 'name' => 'projects', 'idfield' => 'project_id', 'joinfield' => 'project_owner');
        $tables[] = array('label' => 'Project Creator', 'name' => 'projects', 'idfield' => 'project_id', 'joinfield' => 'project_creator');
        $tables[] = array('label' => 'Project Updator', 'name' => 'projects', 'idfield' => 'project_id', 'joinfield' => 'project_updator');
        $tables[] = array('label' => 'Task Owner', 'name' => 'tasks', 'idfield' => 'task_id', 'joinfield' => 'task_owner');
        $tables[] = array('label' => 'Task Creator', 'name' => 'tasks', 'idfield' => 'task_id', 'joinfield' => 'task_creator');
        $tables[] = array('label' => 'Task Updator', 'name' => 'tasks', 'idfield' => 'task_id', 'joinfield' => 'task_updator');
        $tables[] = array('label' => 'Task Assignee', 'name' => 'user_tasks', 'idfield' => 'task_id', 'joinfield' => 'user_id');
        $tables[] = array('label' => 'Event Owner', 'name' => 'events', 'idfield' => 'event_id', 'joinfield' => 'event_owner');
        $tables[] = array('label' => 'Event Attendee', 'name' => 'user_events', 'idfield' => 'event_id', 'joinfield' => 'user_id');
        $tables[] = array('label' => 'File Owner', 'name' => 'files', 'idfield' => 'file_id', 'joinfield' => 'file_owner');
        $tables[] = array('label' => 'Forum Owner', 'name' => 'forums', 'idfield' => 'forum_id', 'joinfield' => 'forum_owner');
        $tables[] = array('label' => 'Forum Moderator', 'name' => 'forums', 'idfield' => 'forum_id', 'joinfield' => 'forum_moderated');
        $tables[] = array('label' => 'Forum Message Author', 'name' => 'forum_messages', 'idfield' => 'message_id', 'joinfield' => 'message_author');
        $tables[] = array('label' => 'Forum Message Editor', 'name' => 'forum_messages', 'idfield' => 'message_id', 'joinfield' => 'message_editor');
        $tables[] = array('label' => 'Link Owner', 'name' => 'links', 'idfield' => 'link_id', 'joinfield' => 'link_owner');

        return parent::canDelete('', null, $tables);
    }

    /** {@inheritDoc} */
    protected function hook_preDelete()
    {
        // Records the id that hook_postDelete() uses to remove custom field values.
        parent::hook_preDelete();

        $this->_perms->deleteLogin($this->user_id);

        $q = $this->_getQuery();
        $q->setDelete('user_preferences');
        $q->addWhere('pref_user = ' . (int) $this->user_id);
        $q->exec();

        return $this;
    }

    /**
     * How Smart Search searches users.
     *
     * @return array
     */
    public function hook_search()
    {
        $search['table'] = 'users';
        $search['table_module'] = 'users';
        $search['table_key'] = 'user_id'; // primary key in searched table
        $search['table_link'] = 'index.php?m=users&a=view&user_id='; // first part of link
        $search['table_title'] = 'Users';
        $search['table_orderby'] = 'user_username';
        $search['search_fields'] = array('user_username', 'user_signature');
        $search['display_fields'] = $search['search_fields'];

        return $search;
    }

    /** {@inheritDoc} */
    public function getAllowedRecords($uid, $fields = '*', $orderby = '', $index = null, $extra = null, $unused = null)
    {
        return w2PgetUsers();
    }

    /** {@inheritDoc} */
    public function loadFull($userId, $notUsed = null)
    {
        $q = $this->_getQuery();
        $q->addTable('users', 'u');
        $q->addQuery('u.*');
        $q->addQuery('uf.feed_token');
        $q->addQuery('con.*, company_id, company_name, dept_name, dept_id');
        $q->addJoin('contacts', 'con', 'user_contact = contact_id', 'inner');
        $q->addJoin('companies', 'com', 'contact_company = company_id');
        $q->addJoin('departments', 'dep', 'dept_id = contact_department');
        $q->addJoin('user_feeds', 'uf', 'feed_user = u.user_id');
        $q->addWhere('u.user_id = ' . (int) $userId);

        $q->loadObject($this, true, false);
    }

    /**
     * Deletes sessions with no user that have been idle for an hour.
     *
     * @return bool
     */
    public function hook_cron()
    {
        // Remove sessions that never logged in (session_user is the access
        // log id, 0 until login), once they are an hour old, so a session
        // in the middle of logging in is left alone. Times are stored in
        // UTC (dbfnNowWithTZ()). Expired sessions are w2p_System_Session::gc()'s job.
        $q = $this->_getQuery();
        $q->setDelete('sessions');
        $q->addWhere('session_user = 0');
        $q->addWhere("session_updated < '" . gmdate('Y-m-d H:i:s', time() - 3600) . "'");
        $q->exec();
        $q->clear();

        return true;
    }

    /**
     * Checks a plain-text password against the user's stored hash.
     *
     * The stored value is a salted password_hash() result, so it has to be
     * verified with password_verify(); hashing the input again never matches.
     *
     * @param int    $userId
     * @param string $password
     *
     * @return bool
     */
    public function validatePassword($userId, $password)
    {
        $users = $this->loadAll('user_id', 'user_id = ' . (int) $userId);
        $hash = (string) ($users[$userId]['user_password'] ?? '');

        return '' !== $hash && password_verify((string) $password, $hash);
    }

    /**
     * Finds the user a calendar feed token belongs to.
     *
     * Returns 0 for an unknown token, and for a user who can no longer log
     * in, so a feed stops working once its owner loses access.
     *
     * @param string $token
     *
     * @return int
     */
    public function getIdByToken($token)
    {
        $token = preg_replace('/[^A-Za-z0-9]/', '', (string) $token);
        if ('' === $token) {
            return 0;
        }

        $q = $this->_getQuery();
        $q->addQuery('feed_user');
        $q->addTable('user_feeds');
        $q->addWhere('feed_token = ' . $q->quote($token));
        $userId = (int) $q->loadResult();

        if ($userId && !$this->isActive($userId)) {
            return 0;
        }
        if ($userId && !$this->isLoginEnabled($userId)) {
            return 0;
        }

        return $userId;
    }

    /**
     * Whether an account is enabled for authentication.
     *
     * @param int $userId
     */
    public function isLoginEnabled(int $userId): bool
    {
        $state = $this->loadAuthenticationState($userId);

        return null !== $state && 'active' === $state['user_status'];
    }

    /**
     * The user's sign-in status, or null when there is no such user.
     *
     * @return string|null
     */
    public function getStatus(int $userId): ?string
    {
        $state = $this->loadAuthenticationState($userId);

        return null === $state ? null : $state['user_status'];
    }

    /**
     * Disables sign-in and ends the user's current sessions. Roles stay as
     * they are, so enabling the account later restores the same access.
     */
    public function disable(int $userId): bool
    {
        return $this->setStatus($userId, 'disabled');
    }

    /**
     * Re-enables sign-in for a disabled account. Existing roles are unchanged.
     */
    public function enable(int $userId): bool
    {
        return $this->setStatus($userId, 'active');
    }

    /**
     * Sets user_status. Disabling also increments the authentication epoch
     * so open sessions fail the next request.
     */
    private function setStatus(int $userId, string $status): bool
    {
        if ($userId < 1 || !in_array($status, array('active', 'disabled'), true)) {
            return false;
        }
        if (!$this->isAuthenticationStateSchemaAvailable()) {
            return false;
        }
        if (null === $this->loadAuthenticationState($userId, true)) {
            return false;
        }

        $query = $this->_getQuery();
        $query->addTable('users');
        $query->addUpdate('user_status', $status);
        $query->addWhere('user_id = ' . (int) $userId);
        if (!$query->exec()) {
            $query->clear();
            return false;
        }
        $query->clear();

        if ('disabled' === $status) {
            $this->incrementAuthEpoch($userId);
        }

        return true;
    }

    /**
     * Whether the user may sign in with a web2project password: active, and
     * allowed to.
     *
     * @param int $userId
     */
    public function isLocalLoginAllowed(int $userId): bool
    {
        $state = $this->loadAuthenticationState($userId);

        return null !== $state
            && 'active' === $state['user_status']
            && 1 === (int) $state['user_allow_local_login'];
    }

    /**
     * Whether a session's saved account status and authentication epoch are current.
     *
     * @param int $userId
     * @param string $status
     * @param int $authEpoch
     * @param bool $authenticationStateAvailable
     */
    public function isSessionCurrent(
        int $userId,
        string $status,
        int $authEpoch,
        bool $authenticationStateAvailable = true
    ): bool
    {
        $state = $this->loadAuthenticationState(
            $userId,
            $authenticationStateAvailable ? true : null
        );
        if (!$authenticationStateAvailable) {
            $status = 'active';
            $authEpoch = 0;
        }

        return null !== $state
            && 'active' === $state['user_status']
            && $status === $state['user_status']
            && $authEpoch === (int) $state['user_auth_epoch'];
    }

    /**
     * Invalidates every session for a user after a password change.
     *
     * @param int $userId
     */
    protected function incrementAuthEpoch(int $userId): void
    {
        if ($userId < 1) {
            throw new \InvalidArgumentException('A user id is required to invalidate sessions.');
        }
        if (!$this->isAuthenticationStateSchemaAvailable()) {
            return;
        }

        $query = $this->_getQuery();
        $query->addTable('users');
        $query->addUpdate('user_auth_epoch', 'user_auth_epoch + 1', false, true);
        $query->addWhere('user_id = ' . (int) $userId);
        if (!$query->exec()) {
            $query->clear();
            throw new \RuntimeException('The user authentication epoch could not be updated.');
        }
        $query->clear();
    }

    /**
     * The user's status, sign-in epoch and whether they may sign in locally;
     * null for no user, or when the table doesn't have the columns yet (an
     * upgrade is pending).
     *
     * @return array{user_status: string, user_auth_epoch: int, user_allow_local_login: int}|null
     *
     * @param int $userId
     * @param ?bool $authenticationStateAvailable
     */
    private function loadAuthenticationState(
        int $userId,
        ?bool $authenticationStateAvailable = null
    ): ?array
    {
        if ($userId < 1) {
            return null;
        }

        if (null === $authenticationStateAvailable) {
            $authenticationStateAvailable = $this->isAuthenticationStateSchemaAvailable();
        }

        $query = new w2p_Database_Query();
        $query->addTable('users');
        if ($authenticationStateAvailable) {
            $query->addQuery('user_status, user_auth_epoch, user_allow_local_login');
        } else {
            $query->addQuery('user_id');
        }
        $query->addWhere('user_id = ' . (int) $userId);
        $result = $query->exec(ADODB_FETCH_ASSOC);
        if (!$result) {
            $query->clear();
            throw new \RuntimeException('The user authentication state could not be read.');
        }

        $row = $query->fetchRow();
        $query->clear();

        if (!$row) {
            return null;
        }
        if (!$authenticationStateAvailable) {
            return array(
                'user_status' => 'active',
                'user_auth_epoch' => 0,
                'user_allow_local_login' => 1,
            );
        }

        return array(
            'user_status' => (string) $row['user_status'],
            'user_auth_epoch' => (int) $row['user_auth_epoch'],
            'user_allow_local_login' => (int) $row['user_allow_local_login'],
        );
    }

    /**
     * Whether the users table has the sign-in state columns (checked once).
     */
    public function isAuthenticationStateSchemaAvailable(): bool
    {
        if (null !== $this->authenticationStateSchemaAvailable) {
            return $this->authenticationStateSchemaAvailable;
        }

        $query = new w2p_Database_Query();
        $query->addTable('w2pversion');
        $query->addQuery('MAX(db_version)');
        $version = $query->loadResult();
        if (false === $version) {
            throw new \RuntimeException('The database version could not be read.');
        }

        $this->authenticationStateSchemaAvailable = (int) $version >= 81;

        return $this->authenticationStateSchemaAvailable;
    }

    /**
     * The id of the user who has the contact, or an empty string.
     *
     * @param int $contactId
     *
     * @return string the id of the user with this contact, or ''
     */
    public function getIdByContactId($contactId)
    {
        // loadAll() keys the list by user_id, not by contact id.
        $users = $this->loadAll('user_id', 'user_contact = ' . (int) $contactId);

        return $users ? (string) key($users) : '';
    }

    /**
     * Sets the user's calendar feed token (letters and digits only); false
     * without a user.
     *
     * @return bool
     */
    public function generateToken($userId, $token = '')
    {
        if (!$userId) {
            return false;
        }
        $userId = (int) $userId;
        $token = preg_replace('/[^A-Za-z0-9]/', '', (string) $token);

        $q = $this->_getQuery();
        $q->setDelete('user_feeds');
        $q->addWhere('feed_user = ' . $userId);
        $q->addWhere('feed_token = ' . $q->quote($token));
        $q->exec();

        $token = bin2hex(random_bytes(20));
        $q = $this->_getQuery();
        $q->addTable('user_feeds');
        $q->addInsert('feed_user', $userId);
        $q->addInsert('feed_token', $token);
        $q->exec();

        return true;
    }

    /**
     * The first letters of the usernames, in capitals.
     *
     * @return string
     */
    public function getLetters()
    {
        $q = $this->_getQuery();
        $q->addTable('users', 'u');
        $q->addQuery('DISTINCT SUBSTRING(user_username, 1, 1) as L');
        $arr = $q->loadColumn();

        $letters = implode('', $arr);
        return strtoupper($letters);
    }

    /**
     * Whether a user has this username.
     */
    public function user_exists($username)
    {
        $users = $this->loadAll('user_id', 'user_username = ' . $this->_getQuery()->quote((string) $username));

        return (count($users) > 0) ? true : false;
    }

    /**
     * The user's department id.
     */
    public function getDeptId($userId)
    {
        $this->loadFull($userId);

        return $this->contact_department;
    }

    /**
     * The sign-ins of a user (or all users) in the period.
     */
    public function getLogList($userId, $startDate, $endDate)
    {
        $q = $this->_getQuery();
        $q->addTable('user_access_log', 'ual');
        $q->addTable('users', 'u');
        $q->addTable('contacts', 'c');
        $q->addQuery('contact_first_name, contact_last_name');
        $q->addQuery('ual.user_ip, ual.date_time_in, ual.date_time_out');
        $q->addWhere('ual.user_id = u.user_id');
        $q->addWhere('user_contact = contact_id ');
        if ($userId > 0) {
            $q->addWhere('ual.user_id = ' . (int) $userId);
        }
        $q->addWhere('ual.date_time_in >= ' . $q->quote((string) $startDate));
        // logins that are still open have no date_time_out
        $q->addWhere('(ual.date_time_out IS NULL OR ual.date_time_out <= ' . $q->quote((string) $endDate) . ')');
        $q->addOrder('ual.date_time_last_action DESC');

        return $q->loadList();
    }

    /**
     * The user's display name, or their username when their contact has none.
     */
    public function getFullUserName()
    {
        $q = $this->_getQuery();
        $q->addTable('contacts', 'c');
        $q->addQuery('c.*');
        $q->addWhere('contact_id = ' . (int) $this->user_contact);
        $res = $q->loadList();

        if (count($res) == 1) {
            return $res[0]['contact_display_name'];
        }

        return $this->user_username;
    }

    /**
     * * Function that checks if a user is active or not (i.e. are they able to login to the system)
     *
     * @param mixed $userId
     *
     * @return mixed
     */
    public function isActive($userId)
    {
        return $this->_perms->isUserPermitted($userId);
    }

    /**
     * The users with their contacts' names.
     *
     * It lists the users whose contact id equals the signed-in user's user
     * id, which is rarely what anyone wants; only getUserList() calls it.
     *
     * @deprecated 5.1 use w2PgetUsers() or loadAll(); removed in 6.0
     *
     * @return array
     */
    public function getList()
    {
        trigger_error("CUser->getList() has been deprecated in v5.1 and will be removed in v6.0. Please use w2PgetUsers() or CUser->loadAll() instead.", E_USER_NOTICE);
        $q = $this->_getQuery();
        $q->addQuery('users.user_contact,users.user_id,co.contact_first_name,co.contact_last_name,co.contact_id');
        $q->addTable('users');
        $q->addJoin('contacts', 'co', 'co.contact_id = users.user_contact', 'inner');
        $q->addWhere('users.user_contact = ' . (int) $this->_AppUI->user_id);
        $q->addOrder('contact_first_name, contact_last_name');
        $result = $q->loadList();
        $retres = array();

        foreach ($result as $user) {
            if ($this->isActive($user["user_id"])) {
                $retres[] = $user;
            }
        }
        return $retres;
    }

    /**
     * Use getList().
     *
     * @deprecated
     */
    public static function getUserList()
    {
        trigger_error("The CUser::getUserList static method has been deprecated in 3.1 and will be removed in v6.0. Please use w2PgetUsers() or CUser->loadAll() instead.", E_USER_NOTICE );
        $user = new CUser();
        return $user->getList();
    }

    /**
     * Use loadFull().
     *
     * @deprecated
     *
     * @return void
     */
    public function fullLoad($userId)
    {
        trigger_error("The fullLoad method has been deprecated and will be removed in v6.0.", E_USER_NOTICE);

        $this->loadFull($userId);
    }

    /**
     * Use getIdByToken().
     *
     * @deprecated
     */
    public static function getUserIdByToken($token)
    {
        trigger_error("CUser::getUserIdByToken has been deprecated in v3.0 and will be removed in v6.0. Please use CUser->getIdByToken() instead.", E_USER_NOTICE);
        $user = new CUser();

        return $user->getIdByToken($token);
    }

    /**
     * Use getIdByContactId().
     *
     * @deprecated
     */
    public static function getUserIdByContactID($contactId)
    {
        trigger_error("CUser::getUserIdByContactID has been deprecated in v3.0 and will be removed in v6.0. Please use CUser->getIdByContactId() instead.", E_USER_NOTICE);
        $user = new CUser();

        return $user->getIdByContactId($contactId);
    }

    /**
     * Use getDeptId().
     *
     * @deprecated
     */
    public static function getUserDeptId($user_id)
    {
        trigger_error("CUser::getUserDeptId has been deprecated in v3.0 and will be removed in v6.0. Please use CUser->getDeptId() instead.", E_USER_NOTICE);
        $user = new CUser();

        return $user->getDeptId($user_id);
    }
    /**
     * Use user_exists().
     */
    public static function exists($username)
    {
        trigger_error("CUser::exists has been deprecated in v3.0 and will be removed in v6.0. Please use CUser->user_exists() instead.", E_USER_NOTICE);

        $user = new CUser();
        return $user->user_exists($username);
    }
    /**
     * Use getLetters().
     *
     * @deprecated
     */
    public static function getFirstLetters()
    {
        trigger_error("CUser::getFirstLetters has been deprecated in v3.1 and will be removed in v6.0. Please use CUser->getLetters() instead.", E_USER_NOTICE);
        $user = new CUser();
        return $user->getLetters();
    }

    /**
     * Use generateToken().
     *
     * @deprecated
     *
     * @param string $token
     */
    public static function generateUserToken($userId, $token = '')
    {
        trigger_error("CUser::generateUserToken has been deprecated in v3.0 and will be removed in v6.0. Please use CUser->generateToken() instead.", E_USER_NOTICE);
        $user = new CUser();

        return $user->generateToken($userId, $token);
    }

    /**
     * Use getLogList().
     *
     * @deprecated
     */
    public static function getLogs($userId, $startDate, $endDate)
    {
        trigger_error("CUser::getLogs has been deprecated in v3.0 and will be removed in v6.0. Please use CUser->getLogList() instead.", E_USER_NOTICE);
        $user = new CUser();

        return $user->getLogList($userId, $startDate, $endDate);
    }

    /**
     * Use isActive().
     *
     * @deprecated
     */
    public static function isUserActive($user_id)
    {
        trigger_error("CUser::isUserActive has been deprecated in v3.0 and will be removed in v6.0. Please use CUser->isActive() instead.", E_USER_NOTICE);
        $user = new CUser();

        return $user->isActive($user_id);
    }
}
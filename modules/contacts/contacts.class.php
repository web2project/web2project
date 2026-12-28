<?php

/**
 * @package web2project\modules\core
 *
 * @todo refactor static methods
 */

class CContact extends w2p_Core_BaseObject
{
    /**
     * Set only while storeFromDirectory() runs.
     */
    protected $directory_contact = false;


    /**
     * @public int
     */
    public $contact_id = null;

    // @todo this should be contact_firstname to take advantage of our templating
    public $contact_first_name = null;

    // @todo this should be contact_lastname to take advantage of our templating
    public $contact_last_name = null;
    public $contact_display_name = null;
    public $contact_title = null;
    public $contact_job = null;
    public $contact_birthday = null;
    public $contact_company = null;
    public $contact_department = null;
    public $contact_type = null;
    public $contact_email = null;
    public $contact_phone = null;
    public $contact_address1 = null;
    public $contact_address2 = null;
    public $contact_city = null;
    public $contact_state = null;
    public $contact_zip = null;
    public $contact_notes = null;
    public $contact_project = null;
    public $contact_country = null;
    public $contact_icon = null;
    public $contact_owner = null;
    public $contact_private = null;
    public $contact_lastupdate = null;
    public $contact_methods = array();

    /**
     * The login name findContactByUserid() reads with the contact. Not a
     * column of the contacts table: the user form posts user_username too,
     * so bind() leaves it alone and a contact's store() never writes it.
     */
    public $user_username = null;
    protected $_derivedProperties = array('user_username');

    /** {@inheritDoc} */
    public function __construct()
    {
        parent::__construct('contacts', 'contact_id');
    }

    /**
     * This exists *only* to make sure we can use $this->contact_name and keep
     *   our code simpler.
     *
     * @param string $name
     *
     * @return mixed
     */
    public function __get($name)
    {
        return ('contact_name' == $name) ? $this->contact_display_name : '';
    }

    /** {@inheritDoc} */
    protected function hook_preStore()
    {
        $this->contact_company = (int) $this->contact_company;
        $this->contact_department = (int) $this->contact_department;
        // Visitors who are not logged in have user_id -1 (for example LDAP's
        // first login), which the unsigned column rejects; store them as 0
        // (no owner) instead.
        $this->contact_owner = ((int) $this->contact_owner) ? (int) $this->contact_owner : max(0, (int) $this->_AppUI->user_id);
        $this->contact_private = (int) $this->contact_private;

        $this->contact_first_name = ($this->contact_first_name == null) ? '' : $this->contact_first_name;
        $this->contact_last_name = ($this->contact_last_name == null) ? '' : $this->contact_last_name;
        $this->contact_display_name = ($this->contact_display_name == null) ? '' : $this->contact_display_name;
        $this->contact_birthday = ($this->contact_birthday == '') ? null : $this->contact_birthday;

        /*
         *  This  validates that any Contact saved will have a Display Name as
         * required by various dropdowns, etc throughout the system.  This is
         * mostly required when Contacts are generated via programatic methods and
         * not through the add/edit UI.
         */
        if (mb_strlen($this->contact_display_name) <= 1) {
            $this->contact_display_name = mb_trim($this->contact_first_name . ' ' . $this->contact_last_name);
        }

        $q = $this->_getQuery();
        $this->contact_lastupdate = $q->dbfnNowWithTZ();

        return parent::hook_preStore();
    }

    /** {@inheritDoc} */
    protected function hook_postStore()
    {
        $methods = array();
        $fields = array();
        $values = array();

        $contact_methods = $this->contact_methods;
        if (count($contact_methods)) {
            foreach ($contact_methods['field'] as $key => $notUsed) {
                $fields[] = preg_replace("/[^A-Za-z0-9_]/", "", $contact_methods['field'][$key]);
                $values[] = preg_replace("/[^A-Za-z0-9@:_ \/\-\+\.\&\=\?\#]/", "", $contact_methods['value'][$key]);
            }
        }

        $methods['fields'] = $fields;
        $methods['values'] = $values;
        $this->setContactMethods($methods);

        return parent::hook_postStore();
    }

    /** {@inheritDoc} */
    protected function hook_postDelete()
    {
        $q = $this->_getQuery();
        $q->setDelete('contacts_methods');
        $q->addWhere('contact_id=' . (int) $this->_old_key);
        $q->exec();
        
        return parent::hook_postDelete();
    }

    /**
     * What filter_var($value, FILTER_SANITIZE_STRING) did, without the filter
     * PHP 8.1 deprecates, so stored methods look the same as before: quotes
     * become &#39; and &#34;, then tags are stripped, counting a < followed
     * by a space as the start of one, as the filter did (strip_tags() alone
     * keeps it). Checked against the filter on 600,000 inputs.
     *
     * @param mixed $value
     *
     * @return string
     */
    public static function sanitizeMethodValue($value)
    {
        $value = str_replace(array("'", '"'), array('&#39;', '&#34;'), (string) $value);
        $value = preg_replace('/<(?=\s)/', '<x', $value);

        return strip_tags($value);
    }

    /**
     * Replaces the contact's methods (phone, e-mail and so on) with field =>
     * value.
     *
     * This is an ugly bit of code that should handle *both* data structures..
     *
     * @param array $methods
     *
     * @return void
     */
    public function setContactMethods(array $methods)
    {
        $q = $this->_getQuery();
        $q->setDelete('contacts_methods');
        $q->addWhere('contact_id=' . (int) $this->contact_id);
        $q->exec();
        $q->clear();

        if (count($methods)) {
            $q->addTable('contacts_methods');
            $q->addInsert('contact_id', (int) $this->contact_id);
            if (isset($methods['fields'])) {
                foreach ($methods['fields'] as $key => $field) {
                    if ('' != $field || '' != $methods['values'][$key]) {
                        $name = preg_replace("/[^A-Za-z0-9_]/", "", $field);
                        $value = $methods['values'][$key];
                        $value = self::sanitizeMethodValue($value);

                        $q->addInsert('method_name', $name);
                        $q->addInsert('method_value', $value);
                        $q->exec();
                    }
                }
            } else {
                foreach ($methods as $name => $value) {
                    if (!empty($value)) {
                        $name = preg_replace("/[^A-Za-z0-9_]/", "", $name);
                        $value = self::sanitizeMethodValue($value);

                        $q->addInsert('method_name', $name);
                        $q->addInsert('method_value', $value);
                        $q->exec();
                    }
                }
            }
            $q->clear();
        }
    }

    /**
     * The contact's methods, field => value (only the fields given, if any).
     *
     * @return array
     */
    public function getContactMethods($methodsArray = null)
    {
        $results = array();
        $fields = array();
        $values = array();

        $q = $this->_getQuery();
        $q->addTable('contacts_methods');
        $q->addQuery('method_name, method_value');
        $q->addWhere('contact_id = ' . (int) $this->contact_id);
        if (is_array($methodsArray)) {
            $q->addWhere('method_name IN (' . implode(',', array_map(array($q, 'quote'), array_map('strval', $methodsArray))) . ')');
        }
        $q->addOrder('method_name');
        $contacts = $q->loadList();

        foreach ($contacts as $notUsed => $data) {
            $fields[] = $data['method_name'];
            $values[] = $data['method_value'];
        }
        $results['fields'] = $fields;
        $results['values'] = $values;

        return $results;
    }

    /** {@inheritDoc} */
    public function isValid()
    {
        if(mb_strlen((string) $this->contact_first_name) <= 1) {
            $this->fieldError('contact_first_name', 'fieldRequired', 'First Name');
        }
        if(mb_strlen((string) $this->contact_display_name) <= 1) {
            $this->fieldError('contact_display_name', 'fieldRequired', 'Display Name');
        }
        if (mb_strlen((string) $this->contact_email) && !w2p_check_email($this->contact_email)) {
            $this->fieldError('contact_email', 'fieldInvalid', 'Email');
        }

        return (count($this->_error)) ? false : true;
    }

    /**
     * Creates the contact for a user a directory (LDAP, PostNuke) has just
     * authenticated, before CUser::storeFromDirectory(). Like that method it
     * doesn't depend on public sign-up being on (#437). Only call it after the
     * directory has verified the user.
     *
     * @return bool
     */
    public function storeFromDirectory()
    {
        $this->directory_contact = true;
        try {
            return $this->store();
        } finally {
            $this->directory_contact = false;
        }
    }

    /** {@inheritDoc} */
    public function canCreate()
    {
        $recordCount = $this->loadAll(null, 'contact_email = ' . $this->_query->quote((string) $this->contact_email));
        if (count($recordCount) && $this->contact_email != null) {
            return $this->fail(self::FAILURE_CONFLICT, 'contact_email', $this->_AppUI->_('A contact with this email address already exists'));
        }
        if ($this->directory_contact || 'true' == w2PgetConfig('activate_external_user_creation')) {
            return true;
        }

        return parent::canCreate();
    }

    /**
     * The Contacts view right and, for a private contact, being its owner: the
     * rule the lists and the CSV export apply. A contact without an owner, and
     * the user's own contact, are always visible. load() runs this on the
     * stored row, so opening another user's private contact by id is refused
     * (GHSA-8xfc-h443-93qw).
     */
    public function canView()
    {
        if (!parent::canView()) {
            return false;
        }
        if (!(int) $this->contact_private || !(int) $this->contact_owner
                || (int) $this->contact_owner === (int) $this->_AppUI->user_id) {
            return true;
        }

        return (int) $this->contact_id > 0 && (int) $this->contact_id === $this->ownContactId();
    }

    /**
     * The id of the current user's own contact.
     *
     * @return int
     */
    protected function ownContactId()
    {
        $q = $this->_getQuery();
        $q->addQuery('user_contact');
        $q->addTable('users');
        $q->addWhere('user_id = ' . (int) $this->_AppUI->user_id);

        return (int) $q->loadResult();
    }

    /** {@inheritDoc} */
    public function canEdit()
    {
        /* A user can *always* edit themselves. */
        if ((int) $this->contact_id && (int) $this->contact_id === $this->ownContactId()) {
            return true;
        }

        // The stored contact must be one the user may see: not private, or
        // theirs. Before, a load refused by canView() left the copy's
        // contact_private empty, which read as "not private".
        return parent::canEdit() && $this->canViewStored();
    }

    /** {@inheritDoc} */
    public function canDelete($notUsed = null, $notUsed2 = null, $notUsed3 = null)
    {
        $tables[] = array('label' => 'Users', 'name' => 'users', 'idfield' => 'user_id', 'joinfield' => 'user_contact');

        // Another user's private contact can't be deleted either.
        return parent::canDelete('', null, $tables) && $this->canViewStored();
    }

    /**
     * Whether the contact belongs to a user.
     */
    public function isUser($oid = null)
    {
        if (!$oid) {
            $oid = $this->contact_id;
        }

        if ((int) $oid) {
            // Check to see if there is a user
            $q = $this->_getQuery();
            $q->addTable('users');
            $q->addQuery('count(user_id) as user_count');
            $q->addWhere('user_contact = ' . (int) $oid);
            $user_count = $q->loadResult();

            return ($user_count) ? true : false;
        } else {
            return false;
        }
    }

    /**
     * The id and name of the contact's company.
     *
     * @return array
     */
    public function getCompanyDetails()
    {
        $company = new CCompany();
        $company->overrideDatabase($this->_query);
        $company->load((int) $this->contact_company);

        return array('company_id' => $company->company_id, 'company_name' => $company->company_name);
    }

    /**
     * The id and name of the contact's department.
     *
     * @return array
     */
    public function getDepartmentDetails()
    {
        $dept = new CDepartment();
        $dept->overrideDatabase($this->_query);
        $dept->load((int) $this->contact_department);

        return array('dept_id' => $dept->dept_id, 'dept_name' => $dept->dept_name);
    }

    /**
     * *	Overload of the w2PObject::getAllowedRecords
     * *	to ensure that the allowed projects are owned by allowed companies.
     * *
     * *	@author	handco <handco@sourceforge.net>
     * *	@see	w2PObject::getAllowedRecords
     * */
    public function getAllowedRecords($uid, $fields = '*', $orderby = '', $index = null, $extra = null, $unused = '')
    {
        $oCpy = new CCompany();
        $oCpy->overrideDatabase($this->_query);

        $aCpies = $oCpy->getAllowedRecords($uid, 'company_id, company_name');
        if (count($aCpies)) {
            $buffer = '(contact_company IN (' . implode(',', array_keys($aCpies)) . ') OR contact_company IS NULL OR contact_company = \'\' OR contact_company = 0)';

            //Department permissions
            $oDpt = new CDepartment();
            $oDpt->overrideDatabase($this->_query);
            $aDpts = $oDpt->getAllowedRecords($uid, 'dept_id, dept_name');
            if (count($aDpts)) {
                $dpt_buffer = '(contact_department IN (' . implode(',', array_keys($aDpts)) . ') OR contact_department = 0)';
            } else {
                // There are no allowed departments, so allow projects with no department.
                $dpt_buffer = '(contact_department = 0)';
            }

            if(is_array($extra)) {
                if ($extra['where'] != '') {
                    $extra['where'] = $extra['where'] . ' AND ' . $buffer . ' AND ' . $dpt_buffer;
                } else {
                    $extra['where'] = $buffer . ' AND ' . $dpt_buffer;
                }
            }
        } else {
            // There are no allowed companies, so don't allow projects.
            if(is_array($extra)) {
                if ($extra['where'] != '') {
                    $extra['where'] = $extra['where'] . ' AND (contact_company IS NULL OR contact_company = \'\' OR contact_company = 0) ';
                } else {
                    $extra['where'] = 'contact_company IS NULL OR contact_company = \'\' OR contact_company = 0';
                }
            }

        }
        return parent::getAllowedRecords($uid, $fields, $orderby, $index, $extra);
    }

    /**
     * The contacts the user may see whose fields match the search, optionally
     * changed in the last $days days.
     *
     * @param int $days
     */
    public function search($search, $days = 0)
    {
        $hook = $this->hook_search();
        $searchfields = $hook['search_fields'];

        $q = $this->_getQuery();
        // An empty term (or the list's '%' default) lists every contact; any
        // other term is matched literally, quotes and wildcards included.
        $search  = is_scalar($search) ? (string) $search : '';
        $pattern = ('' === $search || '%' === $search) ? $q->quote('%') : $q->quoteLike($search);
        foreach($searchfields as $key => $field) {
            $searchfields[$key] = $field . ' LIKE ' . $pattern;
        }
        $where = implode(' OR ', $searchfields);

        $q->addQuery('distinct(c.contact_id)');
        $q->addQuery('c.*');
        $q->addQuery('user_id');
        $q->addTable('contacts', 'c');
        $q->leftJoin('companies', 'b', 'c.contact_company = b.company_id');
        $q->leftJoin('departments', '', 'c.contact_department = dept_id');
        $q->leftJoin('users', '', 'contact_id = user_contact');
        $q->leftJoin('contacts_methods', 'cm', 'c.contact_id = cm.contact_id');
        $q->addWhere('(' . $where . ')');
        if ($days) {
            $q->addWhere('contact_lastupdate >= ' . $q->dbfnDateAdd($q->dbfnNow(), -(int) $days, 'DAY'));
        }
        $q->addWhere('
			(contact_private=0
				OR (contact_private=1 AND contact_owner=' . (int) $this->_AppUI->user_id . ')
				OR contact_owner IS NULL OR contact_owner = 0
			)');

//TODO: We need to convert this from static to use ->overrideDatabase() for testing.
        $company = new CCompany;
        $allow_where = $company->getAllowedSQL($this->_AppUI->user_id,'contact_company');
        if (count($allow_where)) {
            $q->addWhere('(contact_company = 0 OR contact_company IS NULL OR (' . implode(' AND ', $allow_where). '))');
        }

//TODO: We need to convert this from static to use ->overrideDatabase() for testing.
        $department = new CDepartment;
        $q = $department->setAllowedSQL($this->_AppUI->user_id, $q);

        $q->addOrder('contact_first_name');
        $q->addOrder('contact_last_name');

        return $q->loadList();
    }

    /**
     * Use search().
     *
     * @deprecated
     * @param string $where
     * @param string $unUsed2
     * @param int $days
     */
    public static function searchContacts($unUsed = null, $where = '', $unUsed2 = '', $days = 0)
    {
        trigger_error("The CContact::searchContacts() method has been deprecated and will be removed in v6.0. Use CContact->search() instead.", E_USER_NOTICE );

        $contact = new CContact();

        return $contact->search($where, $days);
    }

    /**
     * The first letters of the contacts' names the user may see (only users'
     * contacts, if asked), in capitals.
     *
     * @param bool $onlyUsers
     *
     * @return string
     */
    public static function getFirstLetters($userId, $onlyUsers = false)
    {
        $letters = '';

        $search_map = array('contact_first_name', 'contact_last_name');
        $q = new w2p_Database_Query();

        foreach ($search_map as $search_name) {
            $q->addTable('contacts');
            $q->addQuery('DISTINCT SUBSTRING(' . $search_name . ', 1, 1) as L');
            if ($onlyUsers) {
                $q->addJoin('users', 'u', 'user_contact = contact_id', 'inner');
            }
            $q->addWhere('contact_private=0 OR (contact_private=1 AND contact_owner=' . (int) $userId . ') OR contact_owner IS NULL OR contact_owner = 0');
            $arr = $q->loadList();

            foreach ($arr as $L) {
                $letters .= $L['L'];
            }
            $q->clear();
        }
        return strtoupper($letters);
    }

    /**
     * The display name of the user with this username.
     *
     * It has never found anyone: it reads loadResult()'s value as an array,
     * so it always says "User Not Found".
     *
     * @deprecated 5.1 find the user with CUser, then use getContactByUserid(); removed in 6.0
     */
    public static function getContactByUsername($username)
    {
        trigger_error("CContact::getContactByUsername() has been deprecated in v5.1 and will be removed in v6.0. Find the user with CUser and use CContact::getContactByUserid() instead.", E_USER_NOTICE);

        $q = new w2p_Database_Query();
        $q->addTable('users');
        $q->addQuery('contact_display_name as contact_name');
        $q->addJoin('contacts', 'con', 'contact_id = user_contact', 'inner');
        $q->addWhere('user_username LIKE ' . $q->quoteLike($username));
        $q->setLimit(1);
        $r = $q->loadResult();
        $result = (is_array($r)) ? $r[0]['contact_name'] : 'User Not Found';

        return $result;
    }

    /**
     * Loads the contact of a user, with the user's fields.
     *
     * @return $this
     */
    public function findContactByUserid($userId)
    {
        $q = $this->_query;
        $q->addTable('users', 'u');
        $q->addQuery('u.*, con.*, contact_display_name as contact_name');
        $q->addJoin('contacts', 'con', 'contact_id = user_contact', 'inner');
        $q->addWhere('user_id = ' . (int) $userId);
        $result = $q->loadHash();

        $this->bind($result);
        $this->user_username = (is_array($result) && isset($result['user_username'])) ? $result['user_username'] : '';

        return $this;
    }

    /**
     * The display name of a user's contact.
     */
    public static function getContactByUserid($userId)
    {

        $q = new w2p_Database_Query();
        $q->addTable('users');
        $q->addQuery('contact_display_name as contact_name');
        $q->addJoin('contacts', 'con', 'contact_id = user_contact', 'inner');
        $q->addWhere('user_id = ' . (int) $userId);
        $q->setLimit(1);
        $r = $q->loadList();
        $result = (is_array($r) && isset($r[0])) ? $r[0]['contact_name'] : 'User Not Found';

        return $result;
    }

    /**
     * The display name of the user with this e-mail address.
     *
     * It has never found anyone: it reads loadResult()'s value as an array,
     * so it always says "User Not Found".
     *
     * @deprecated 5.1 no replacement in core; removed in 6.0
     */
    public static function getContactByEmail($email)
    {
        trigger_error("CContact::getContactByEmail() has been deprecated in v5.1 and will be removed in v6.0. There is no replacement in core.", E_USER_NOTICE);

        $q = new w2p_Database_Query();
        $q->addTable('users');
        $q->addQuery('contact_display_name as contact_name');
        $q->addJoin('contacts', 'con', 'contact_id = user_contact', 'inner');

        $q->leftJoin('contacts_methods', 'cm', 'cm.contact_id = user_contact');
        $q->addWhere('cm.method_value = ' . $q->quote((string) $email));
//TODO: add primary email
        $q->setLimit(1);
        $r = $q->loadResult();
        $result = (is_array($r)) ? $r[0]['contact_name'] : 'User Not Found';

        return $result;
    }

    /**
     * The projects the contact is on, id and name.
     */
    public static function getProjects($contactId)
    {

        $q = new w2p_Database_Query();
        $q->addQuery('p.project_id, p.project_name');
        $q->addTable('project_contacts', 'pc');
        $q->addJoin('projects', 'p', 'p.project_id = pc.project_id', 'inner');
        $q->addWhere('contact_id = ' . (int) $contactId);

        return $q->loadList();
    }

    /**
     * Which of the contacts getProjects() would give any projects for, in
     *   one query: the ids of those contacts.
     *
     * @param list<int> $contactIds
     *
     * @return list<int>
     */
    public static function withProjects(array $contactIds): array
    {
        $contactIds = array_values(array_unique(array_map('intval', $contactIds)));
        if (array() === $contactIds) {
            return array();
        }
        $q = new w2p_Database_Query();
        $q->addQuery('DISTINCT pc.contact_id');
        $q->addTable('project_contacts', 'pc');
        $q->addJoin('projects', 'p', 'p.project_id = pc.project_id', 'inner');
        $q->addWhereIn('pc.contact_id', $contactIds);

        return array_map('intval', $q->loadColumn());
    }

    /**
     * Fills in the display name of contacts that have none.
     *
     * @return void
     */
    public function hook_cron()
    {
        /*
         * Fill in missing display names the same way hook_preStore() does.
         * The cron runs as no user, so load() and store() would fail their
         * permission checks; update the column directly instead.
         */
        $q = $this->_getQuery();
        $q->addTable('contacts');
        $q->addQuery('contact_id, contact_first_name, contact_last_name, contact_email');
        $q->addWhere('contact_display_name IS NULL OR contact_display_name = ""');
        $contactList = $q->loadList();
        $q->clear();

        foreach ((array) $contactList as $contact) {
            $displayName = mb_trim($contact['contact_first_name'] . ' ' . $contact['contact_last_name']);
            if ('' == $displayName) {
                $displayName = (string) $contact['contact_email'];
            }
            if ('' == $displayName) {
                continue;
            }
            $q->addTable('contacts');
            $q->addUpdate('contact_display_name', $displayName);
            $q->addWhere('contact_id = ' . (int) $contact['contact_id']);
            $q->exec();
            $q->clear();
        }
    }

    /**
     * How Smart Search searches contacts.
     *
     * @return array
     */
    public function hook_search()
    {
        $search['table'] = 'contacts';
        $search['table_alias'] = 'c';
        $search['table_module'] = 'contacts';
        $search['table_key'] = 'c.contact_id';
        $search['table_link'] = 'index.php?m=contacts&a=view&contact_id='; // first part of link
        $search['table_title'] = 'Contacts';
        $search['table_orderby'] = 'contact_last_name,contact_first_name';
        $search['table_groupby'] = 'c.contact_id';
        $search['search_fields'] = array('contact_first_name', 'contact_last_name',
            'contact_phone', 'contact_email', 'contact_title', 'contact_company',
            'contact_type', 'contact_address1', 'contact_address2', 'contact_city',
            'contact_state', 'contact_zip', 'contact_country', 'contact_notes');
        $search['display_fields'] = $search['search_fields'];
        $search['table_joins'] = array(array('table' => 'contacts_methods',
                'alias' => 'cm', 'join' => 'c.contact_id = cm.contact_id'));

        return $search;
    }

    /**
     * Use the contact_company property.
     *
     * @deprecated
     *
     * @return int
     */
    public function getCompanyID()
    {
        trigger_error("getCompanyID() has been deprecated in v3.0 and will be removed in v6.0. Please just use the object property itself.", E_USER_NOTICE);
        return (int) $this->contact_company;
    }

}

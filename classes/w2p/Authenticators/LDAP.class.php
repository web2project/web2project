<?php
/**
 * In addition to regular LDAP, this handles Active Directory.
 *
 * @package web2project\authenticators
 */

use Web2project\Security\SecretScope;
use Web2project\Security\SecretStore;

/**
 * Signs users in against an LDAP directory (System Configuration's LDAP
 * settings). A directory user's first sign-in creates the web2project user
 * and contact, with the "Role for New LDAP Users" when one is set.
 */
class w2p_Authenticators_LDAP extends w2p_Authenticators_Base
{
    public $ldap_host;
    public $ldap_port;
    public $ldap_version;
    public $base_dn;
    public $ldap_search_user;
    public $ldap_search_pass;
    public $filter;
    public $fallback;

    public $user_id;
    public $username;

    /**
     * Reads the LDAP settings, and whether to fall back to the database when
     * LDAP fails.
     */
    public function __construct()
    {
        parent::__construct();

        $this->fallback = isset($this->w2Pconfig['ldap_allow_login']) ?
            $this->w2Pconfig['ldap_allow_login'] : false;

        $this->ldap_host = $this->w2Pconfig['ldap_host'];
        $this->ldap_port = $this->w2Pconfig['ldap_port'];
        $this->ldap_version = $this->w2Pconfig['ldap_version'];
        $this->base_dn = $this->w2Pconfig['ldap_base_dn'];
        $this->ldap_search_user = $this->w2Pconfig['ldap_search_user'];
        $this->ldap_search_pass = '';
        $this->filter = $this->w2Pconfig['ldap_user_filter'];
    }

    /**
     * The LDAP search password, from the secret store; a plain one still in
     * the configuration is moved there.
     */
    protected function loadLdapSearchPassword()
    {
        $store = new SecretStore();
        $scope = SecretScope::application();
        $name = 'auth.ldap.search_password';
        $configured = (string) ($this->w2Pconfig['ldap_search_pass'] ?? '');

        if (0 === strpos($configured, 'secret:')) {
            $secret = $store->get($scope, substr($configured, strlen('secret:')));
            if (null === $secret) {
                throw new RuntimeException('The configured LDAP secret reference does not exist.');
            }

            return $secret;
        }

        if (0 === strpos($configured, 'env:')) {
            return $store->resolve($configured);
        }

        if ('' === $configured) {
            return '';
        }

        if (!(new CUser())->isAuthenticationStateSchemaAvailable()) {
            return $configured;
        }

        $secret = $store->get($scope, $name);
        if (null === $secret) {
            $secret = $configured;
            $store->put($scope, $name, $secret, 'ldap_bind');
        }

        $this->replaceLegacyLdapPassword();

        return $secret;
    }

    /**
     * Replaces the plain LDAP search password in the configuration with a
     * reference to the secret store.
     *
     * @return void
     */
    private function replaceLegacyLdapPassword()
    {
        $query = new w2p_Database_Query();
        $query->addTable('config');
        $query->addUpdate('config_value', 'secret:auth.ldap.search_password');
        $query->addWhere("config_name = 'ldap_search_pass'");
        if (!$query->exec()) {
            $query->clear();
            throw new RuntimeException('The legacy LDAP password setting could not be migrated.');
        }
        $query->clear();

        $this->w2Pconfig['ldap_search_pass'] = 'secret:auth.ldap.search_password';
        $GLOBALS['w2Pconfig']['ldap_search_pass'] = 'secret:auth.ldap.search_password';
    }

    /**
     * The LDAP URI for ldap_connect(), which since PHP 8.3 takes the server
     * as one URI instead of a host and a port. LDAP Host may already be a
     * URI (ldap://, ldaps://, ldapi://) or a list of them, which is used as
     * given; otherwise each host it names (separated by spaces) gets
     * ldap:// and the LDAP Port.
     *
     * @return string
     */
    protected function connectionUri()
    {
        $hosts = preg_split('/\s+/', trim((string) $this->ldap_host), -1, PREG_SPLIT_NO_EMPTY);
        $port = (int) $this->ldap_port;
        $uris = array();
        foreach ($hosts as $host) {
            if (preg_match('#^ldap[si]?://#i', $host)) {
                $uris[] = $host;
                continue;
            }
            // A bare IPv6 address needs brackets in a URI.
            if (false !== strpos($host, ':') && '[' !== $host[0]) {
                $host = '[' . $host . ']';
            }
            $uris[] = 'ldap://' . $host . ($port > 0 ? ':' . $port : '');
        }

        return implode(' ', $uris);
    }

    /**
     * Whether the user signs in with these credentials: against LDAP, or the
     * database when falling back. A new LDAP user gets a web2project account.
     */
    public function authenticate($username, $password)
    {
        $this->username = $username;

        if (strlen($password) == 0) {
            // LDAP will succeed binding with no password on AD
            // (defaults to anon bind)
            return false;
        }

        $this->ldap_search_pass = $this->loadLdapSearchPassword();
        $rs = ldap_connect($this->connectionUri());
        if ($rs) {
            ldap_set_option($rs, LDAP_OPT_PROTOCOL_VERSION, $this->ldap_version);
            ldap_set_option($rs, LDAP_OPT_REFERRALS, 0);

            $ldap_bind_pw = empty($this->ldap_search_pass) ? null :
                $this->ldap_search_pass;
            $ldap_bind_dn = $this->ldap_search_user;

            if (ldap_bind($rs, $ldap_bind_dn, $ldap_bind_pw)) {
                // The configured filter is stored HTML-encoded; decode it first,
                // then put in the username escaped for an LDAP filter, so
                // characters such as * ( ) \ can't change the filter.
                $filter_r = str_replace('%USERNAME%', ldap_escape((string) $username, '', LDAP_ESCAPE_FILTER),
                    html_entity_decode((string) $this->filter, ENT_COMPAT, 'UTF-8'));
                $result = ldap_search($rs, $this->base_dn, $filter_r);

                if ($result) {
                    $result_user = ldap_get_entries($rs, $result);

                    if ($result_user['count'] != 0) {
                        $first_user = $result_user[0];
                        $ldap_user_dn = $first_user['dn'];

                        // Bind with the dn of the user that matched our filter
                        // (only one user should match sAMAccountName or uid etc..)
                        if (ldap_bind($rs, $ldap_user_dn, $password)) {
                            if ($this->userExists($username)) {
                                $this->updateSqlPassword($username, $password);
                                return true;
                            }

                            // A first-time LDAP user needs a local account;
                            // without one the login can't continue.
                            return $this->createsqluser($username, $password,
                                                        $first_user);
                        }
                    }
                }
            }
        }

        if ($this->fallback == true) {
            $sqlAuth = new w2p_Authenticators_SQL();
            return $sqlAuth->authenticate($username, $password);
        }

        return false;
    }

    /**
     * Whether there is a web2project user with this name.
     */
    public function userExists($username)
    {
        $user = new CUser();
        return $user->user_exists($username);
    }

    /** {@inheritDoc} */
    public function userId($username = null)
    {
        $q = $this->query;
        $q->addTable('users');
        $q->addWhere('user_username = ' . $q->quote((string) $username));
        $rs = $q->exec();
        $row = $rs->FetchRow();

        return $row['user_id'];
    }

    /**
     * The contact id of the user's own contact.
     */
    public function contactId($user_id)
    {
        $q = $this->query;
        $q->addTable('contacts');
        $q->addWhere('contact_owner = ' . (int) $user_id);
        $rs = $q->exec();
        $row = $rs->FetchRow();

        return $row['contact_id'];
    }

    /**
     * Keeps the local copy of an LDAP user's password current, so the SQL
     * fallback (ldap_allow_login) accepts the same password. Stored hashes are
     * salted, so the password is checked with password_verify() and the row is
     * only written when it no longer matches. The update goes straight to the
     * table because nobody is logged in yet, so CUser::store() would be refused.
     *
     * @param string $username
     * @param string $password
     *
     * @return void
     */
    protected function updateSqlPassword($username, $password)
    {
        $q = new w2p_Database_Query();
        $q->addTable('users');
        $q->addQuery('user_password');
        $q->addWhere('user_username = ' . $q->quote($username));
        $hash = (string) $q->loadResult();

        $matchesLegacyHash = 32 === strlen($hash) && hash_equals($hash, md5($password));
        if (!$matchesLegacyHash && !password_verify($password, $hash)) {
            $q->clear();
            $q->addTable('users');
            $q->addUpdate('user_password', $this->hashPassword($password));
            if ((new CUser())->isAuthenticationStateSchemaAvailable()) {
                $q->addUpdate('user_auth_epoch', 'user_auth_epoch + 1', false, true);
            }
            $q->addWhere('user_username = ' . $q->quote($username));
            $q->exec();
        }
    }

    /**
     * Returns the first value of an LDAP attribute, or '' when the directory
     * does not provide it (not every schema has every inetOrgPerson field).
     *
     * @param array<string, mixed> $ldap_attribs
     * @param string               $name
     *
     * @return string
     */
    protected function ldapAttribute(array $ldap_attribs, $name)
    {
        return isset($ldap_attribs[$name][0]) ? (string) $ldap_attribs[$name][0] : '';
    }

    /**
     * Creates the local user (and its contact) for a first-time LDAP user.
     *
     * @param string               $username
     * @param string               $password
     * @param array<string, mixed> $ldap_attribs
     *
     * @return bool false if the user could not be stored; the contact made
     *              for it is removed again, so failed attempts leave nothing
     *              behind
     */
    public function createsqluser($username, $password, $ldap_attribs = array())
    {
        // Every user needs a contact: the user lists and the per-user
        // permission checks join on it, so a user without one cannot be
        // found or given a role.
        $c = new CContact();
        if (count($ldap_attribs)) {
            // Contact information based on the inetOrgPerson class schema
            $c->contact_first_name = $this->ldapAttribute($ldap_attribs, 'givenname');
            $c->contact_last_name = $this->ldapAttribute($ldap_attribs, 'sn');
            $c->contact_city = $this->ldapAttribute($ldap_attribs, 'l');
            $c->contact_country = $this->ldapAttribute($ldap_attribs, 'country');
            $c->contact_state = $this->ldapAttribute($ldap_attribs, 'st');
            $c->contact_zip = $this->ldapAttribute($ldap_attribs, 'postalcode');
            $c->contact_job = $this->ldapAttribute($ldap_attribs, 'title');
            $c->contact_email = $this->ldapAttribute($ldap_attribs, 'mail');
            $c->contact_phone = $this->ldapAttribute($ldap_attribs, 'telephonenumber');
        }
        if (mb_strlen((string) $c->contact_first_name) <= 1) {
            // CContact requires a first name; use the login name when the
            // directory has none.
            $c->contact_first_name = $username;
        }
        // The directory has just verified this user, so these don't depend on
        // public sign-up being on (#437).
        $c->storeFromDirectory();
        if (!$c->contact_id && '' != (string) $c->contact_email) {
            // Most likely another contact already uses this e-mail address.
            $c->contact_email = '';
            $c->clearErrors();
            $c->storeFromDirectory();
        }
        if ($c->contact_id && count($ldap_attribs)) {
            $c->setContactMethods(array('phone_mobile' => $this->ldapAttribute($ldap_attribs, 'mobile')));
        }

        $u = new CUser();
        $u->user_username = $username;
        // Plain text: CUser hashes it when the user is created.
        $u->user_password = $password;
        $u->user_type = 0;   // Changed from 1 (administrator) to 0 (Default user)
        $u->user_contact = (int) $c->contact_id;
        $result = $u->storeFromDirectory();

        if (!$result || !$u->user_id) {
            if ($c->contact_id) {
                // Nobody is logged in yet, so CContact::delete() would be
                // refused; remove the contact directly.
                $q = new w2p_Database_Query();
                $q->setDelete('contacts_methods');
                $q->addWhere('contact_id = ' . (int) $c->contact_id);
                $q->exec();
                $q->clear();
                $q->setDelete('contacts');
                $q->addWhere('contact_id = ' . (int) $c->contact_id);
                $q->exec();
            }
            // A login for the same new user running at the same time may have
            // created it first (users.user_username is unique): use that one.
            // CUser reports it under user_username, from canCreate(), isValid()
            // or the unique index; userId() confirms the user is there.
            $errors = $u->getError();
            if (is_array($errors) && isset($errors['user_username']) && ($existing = (int) $this->userId($username))) {
                $this->user_id = $existing;
                return true;
            }
            return false;
        }

        $this->user_id = $u->user_id;
        if ((new CUser())->isAuthenticationStateSchemaAvailable()) {
            $query = new w2p_Database_Query();
            $query->addTable('users');
            $query->addUpdate('user_source', 'ldap');
            $query->addUpdate('user_allow_local_login', 0);
            $query->addWhere('user_id = ' . (int) $this->user_id);
            if (!$query->exec()) {
                $query->clear();
                throw new RuntimeException('The directory account settings could not be saved.');
            }
            $query->clear();
        }

        // Without a role the user can't sign in until an administrator adds
        // one, unless System Configuration names a role for directory users.
        $this->addDefaultRole((int) $this->user_id);

        return true;
    }

    /**
     * Gives a user that LDAP sign-in has just created the role set in System
     * Configuration (ldap_default_role, a role's id name). Nothing happens
     * when it is empty, isn't a role, or is the Administrator role. It is a
     * setting the administrator chose, so it isn't checked against the
     * rights of the (not yet signed in) user.
     *
     * @param int $user_id
     *
     * @return bool whether a role was added
     */
    protected function addDefaultRole($user_id)
    {
        $value = trim((string) ($this->w2Pconfig['ldap_default_role'] ?? ''));
        if ('' === $value || 'admin' === $value || $user_id < 1) {
            return false;
        }

        $acl = new w2p_Extensions_Permissions();
        $role_id = (int) $acl->get_group_id($value);
        $role = $role_id ? $acl->getRole($role_id) : false;
        if (!$role || (int) $role['parent_id'] !== (int) $acl->get_group_id('role')) {
            return false;
        }

        return (bool) $acl->insertUserRole($role_id, $user_id);
    }
}

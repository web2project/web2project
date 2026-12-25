<?php
/**
 * Authentication against the database is the default
 *
 * @package web2project\authenticators
 */

class w2p_Authenticators_SQL extends w2p_Authenticators_Base
{
    public $user_id;
    public $username;

    /**
     * Whether the username and password match a web2project user.
     */
    public function authenticate($username, $password)
    {
        $this->username = $username;
        $this->user_id = null;

        $q = $this->query;
        $q->addTable('users');
        $q->addQuery('user_id, user_password');
        $q->addWhere('user_username = ' . $q->quote((string) $username));
        $result = $q->loadHash();
        if (!$result || !(new CUser())->isLocalLoginAllowed((int) $result['user_id'])) {
            return false;
        }

        // This detects and updates legacy passwords automatically
        if (32 == strlen((string) $result['user_password'])) {
            if (hash_equals($result['user_password'], md5($password))) {
                $q->clear();
                $q->addTable('users');
                $q->addUpdate('user_password', $this->hashPassword($password));
                $q->addWhere('user_username = ' . $q->quote((string) $username));
                $q->exec();
                $this->user_id = $result['user_id'];
            }
        } else {
            if (password_verify($password, $result['user_password'])) {
                $this->user_id = $result['user_id'];
            }
        }

        return ($this->user_id) ? true : false;
    }
}
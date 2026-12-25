<?php
/**
 * Lost password: single-use, expiring links to choose a new password (#443).
 *
 * A request creates a random token, e-mails it as part of a link, and stores
 * only the token's SHA-256 hash in password_resets. Opening the link and
 * choosing a password checks the hash and the expiry, sets the password,
 * removes every token of that user and ends the user's other sessions.
 *
 * @package web2project\authenticators
 */

class w2p_Authenticators_PasswordReset
{
    /** Seconds a link stays valid. */
    const LIFETIME = 3600;

    /** Seconds before another link may be sent for the same user. */
    const THROTTLE = 300;

    /** @var w2p_Database_Query */
    protected $query;

    /**
     * Issues and checks lost-password links.
     *
     * @param w2p_Database_Query|null $query
     */
    public function __construct($query = null)
    {
        $this->query = $query ? $query : new w2p_Database_Query();
    }

    /**
     * The SHA-256 hash stored for a token.
     *
     * @param string $token
     *
     * @return string
     */
    public static function hash($token)
    {
        return hash('sha256', (string) $token);
    }

    /**
     * The user whose login and e-mail address match, or 0. Users who aren't
     * allowed to log in are treated as unknown.
     *
     * @param string $username
     * @param string $email
     *
     * @return int
     */
    public function findUser($username, $email)
    {
        $username = trim((string) $username);
        $email = strtolower(trim((string) $email));
        if ('' == $username || '' == $email) {
            return 0;
        }

        $q = $this->query;
        $q->clear();
        $q->addTable('users');
        $q->addJoin('contacts', 'con', 'user_contact = contact_id', 'inner');
        $q->addQuery('user_id');
        $q->addWhere('user_username = ' . $q->quote($username));
        $q->addWhere('LOWER(con.contact_email) = ' . $q->quote($email));
        $userId = (int) $q->loadResult();
        $q->clear();

        if ($userId && !$this->canLogIn($userId)) {
            return 0;
        }

        return $userId;
    }

    /**
     * Whether the user may log in at all.
     *
     * @param int $userId
     *
     * @return bool
     */
    protected function canLogIn($userId)
    {
        $perms = new w2p_Extensions_Permissions();

        return (new CUser())->isLocalLoginAllowed((int) $userId)
            && (bool) $perms->isUserPermitted((int) $userId);
    }

    /**
     * Creates a token for the user and returns it, or returns '' when a link
     * was sent for this user less than THROTTLE seconds ago. Older tokens of
     * the user are removed, so only the newest link works.
     *
     * @param int $userId
     * @param int $now    timestamp, for tests
     *
     * @return string
     */
    public function createToken($userId, $now = 0)
    {
        $userId = (int) $userId;
        $now = $now ? (int) $now : time();
        if (!$userId) {
            return '';
        }

        $q = $this->query;
        $q->clear();
        $q->addTable('password_resets');
        $q->addQuery('COUNT(*)');
        $q->addWhere('reset_user = ' . (int) $userId);
        $q->addWhere('reset_created > ' . $q->quote(gmdate('Y-m-d H:i:s', $now - self::THROTTLE)));
        $recent = (int) $q->loadResult();
        $q->clear();
        if ($recent) {
            return '';
        }

        $this->removeTokens($userId);

        $token = bin2hex(random_bytes(32));
        $q->addTable('password_resets');
        $q->addInsert('reset_user', $userId);
        $q->addInsert('reset_token_hash', self::hash($token));
        $q->addInsert('reset_created', gmdate('Y-m-d H:i:s', $now));
        $q->addInsert('reset_expires', gmdate('Y-m-d H:i:s', $now + self::LIFETIME));
        $ok = $q->exec();
        $q->clear();

        return $ok ? $token : '';
    }

    /**
     * The user a token belongs to, or 0 when the token is unknown, used or
     * expired.
     *
     * @param string $token
     * @param int    $now   timestamp, for tests
     *
     * @return int
     */
    public function userForToken($token, $now = 0)
    {
        $token = (string) $token;
        $now = $now ? (int) $now : time();
        if (!preg_match('/^[0-9a-f]{64}$/', $token)) {
            return 0;
        }

        $q = $this->query;
        $q->clear();
        $q->addTable('password_resets');
        $q->addQuery('reset_user');
        $q->addWhere('reset_token_hash = ' . $q->quote(self::hash($token)));
        $q->addWhere('reset_expires > ' . $q->quote(gmdate('Y-m-d H:i:s', $now)));
        $userId = (int) $q->loadResult();
        $q->clear();

        return $userId;
    }

    /**
     * Sets a new password with a token. Returns '' on success, otherwise the
     * reason, as a translatable string.
     *
     * @param string $token
     * @param string $password
     * @param string $confirm
     *
     * @return string
     */
    public function resetPassword($token, $password, $confirm)
    {
        $userId = $this->userForToken($token);
        if (!$userId) {
            return 'This link is invalid or has expired. Please ask for a new one.';
        }
        $password = (string) $password;
        if ($password !== (string) $confirm) {
            return 'The passwords do not match.';
        }
        $minLength = (int) w2PgetConfig('password_min_len', 4);
        if (strlen($password) < $minLength) {
            return 'The password is too short.';
        }

        $auth = new w2p_Authenticators_SQL();
        $q = $this->query;
        $q->clear();
        $q->addTable('users');
        $q->addUpdate('user_password', $auth->hashPassword($password));
        if ((new CUser())->isAuthenticationStateSchemaAvailable()) {
            $q->addUpdate('user_auth_epoch', 'user_auth_epoch + 1', false, true);
        }
        $q->addWhere('user_id = ' . (int) $userId);
        $ok = $q->exec();
        $q->clear();
        if (!$ok) {
            return 'The password could not be saved.';
        }

        $this->removeTokens($userId);

        // Whoever is signed in as this user now has to sign in again.
        // sessions.session_user holds the user_access_log id of the login.
        $logins = 'SELECT user_access_log_id FROM user_access_log WHERE user_id = ' . (int) $userId;
        $q->setDelete('sessions');
        $q->addWhere('session_user IN (' . $logins . ')');
        $q->exec();
        $q->clear();
        $q->addTable('user_access_log');
        $q->addUpdate('date_time_out', "'" . $q->dbfnNowWithTZ() . "'", false, true);
        $q->addWhere('user_id = ' . (int) $userId);
        $q->addWhere('date_time_out IS NULL');
        $q->exec();
        $q->clear();

        return '';
    }

    /**
     * Removes every token of a user.
     *
     * @param int $userId
     *
     * @return void
     */
    public function removeTokens($userId)
    {
        $q = $this->query;
        $q->clear();
        $q->setDelete('password_resets');
        $q->addWhere('reset_user = ' . (int) $userId);
        $q->exec();
        $q->clear();
    }
}

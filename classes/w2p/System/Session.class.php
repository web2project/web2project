<?php
/**
 * Session Handling Functions
 *
 * Please note that these functions assume that the database is accessible and that a table called 'sessions' (with a
 *   prefix if necessary) exists.  It also assumes MySQL date and time functions, which may make it less than easy to
 *   port to other databases.  You may need to use less efficient techniques to make it more generic.
 *
 * NOTE: index.php and fileviewer.php MUST call w2PsessionStart instead of trying to set their own sessions.
 */

class w2p_System_Session
{
    protected $q = null;

    /**
     * Session handler: nothing to open.
     *
     * @return bool
     */
    public function open()
    {
        return true;
    }

    /**
     * Session handler: nothing to close.
     *
     * @return bool
     */
    public function close()
    {
        return true;
    }

    /**
     * Session handler: the session's data, or an empty string when it doesn't
     * exist or has expired.
     */
    public function read($id)
    {
        $q = new w2p_Database_Query;
        $q->addTable('sessions');
        $q->addQuery('session_data');
        $q->addQuery('UNIX_TIMESTAMP() - UNIX_TIMESTAMP(session_created) as session_lifespan');
        $q->addQuery('UNIX_TIMESTAMP() - UNIX_TIMESTAMP(session_updated) as session_idle');
        $q->addWhere('session_id = ' . $q->quote((string) $id));
        $qid = &$q->exec();
        if (!$qid || $qid->EOF) {
            dprint(__file__, __line__, 11, 'Failed to retrieve session ' . $id);
            $data = '';
        } else {
            $max = $this->convertTime('max_lifetime');
            $idle = $this->convertTime('idle_time');
            // If the idle time or the max lifetime is exceeded, trash the
            // session.
            if ($max < $qid->fields['session_lifespan'] || $idle < $qid->fields['session_idle']) {
                dprint(__file__, __line__, 11, "session $id expired");
                $this->destroy($id);
                $data = '';
            } else {
                $data = $qid->fields['session_data'];
            }
        }
        $q->clear();

        return $data;
    }

    /**
     * Session handler: saves the session's data, creating the row on the first
     * write.
     *
     * @return bool
     */
    public function write($id, $data)
    {
        /** @var w2p_Core_CAppUI|null $AppUI */
        global $AppUI;

        $q = new w2p_Database_Query;
        $q->addQuery('count(session_id) as row_count');
        $q->addTable('sessions');
        $q->addWhere('session_id = ' . $q->quote((string) $id));
        $row_count = (int) $q->loadResult();
        $q->clear();

        if ($row_count) {
            $q->addTable('sessions');
            $q->addWhere('session_id = ' . $q->quote((string) $id));
            $q->addUpdate('session_data', $data);
            // idle time and the idle expiry in read()/gc() are measured from here
            $q->addUpdate('session_updated', $q->dbfnNowWithTZ());
            if (isset($AppUI)) {
                $q->addUpdate('session_user', (int) $AppUI->last_insert_id);
            }
        } else {
            $q->addTable('sessions');
            $q->addInsert('session_id', $id);
            $q->addInsert('session_data', $data);
            $q->addInsert('session_created', $q->dbfnNowWithTZ());
            $q->addInsert('session_updated', $q->dbfnNowWithTZ());
            // Set on insert too: a session created by the login request
            // would otherwise stay at 0 until the user's next request, and
            // CUser::hook_cron() removes sessions still at 0.
            if (isset($AppUI)) {
                $q->addInsert('session_user', (int) $AppUI->last_insert_id);
            }
        }
        $q->exec();
        $q->clear();

        return true;
    }

    /**
     * Session handler: ends the session and records the sign-out in
     * user_access_log.
     *
     * @return bool
     */
    public function destroy($id)
    {
        $q = new w2p_Database_Query;
        $q2 = new w2p_Database_Query;

        $q->addTable('user_access_log');
        $q->addUpdate('date_time_out', $q->dbfnNowWithTZ());

        $q2->addTable('sessions');
        $q2->addQuery('session_user');
        $q2->addWhere('session_id = ' . $q2->quote((string) $id));

        $q->addWhere('user_access_log_id = ( ' . $q2->prepare() . ' )');
        $q->exec();
        $q->clear();
        $q2->clear();

        $q->setDelete('sessions');
        $q->addWhere('session_id = ' . $q->quote((string) $id));
        $q->exec();
        $q->clear();

        return true;
    }

    /**
     * Session handler: deletes sessions past their idle time or maximum
     * lifetime and records their sign-outs; with session_gc_scan_queue on,
     * also runs the event queue.
     *
     * @return bool
     */
    public function gc()
    {
        /** @var w2p_Core_CAppUI|null $AppUI */
        global $AppUI;

        $max = $this->convertTime('max_lifetime');
        $idle = $this->convertTime('idle_time');
        // First pass is to kill any users that are logged in at the time of the session.
        $where = 'UNIX_TIMESTAMP() - UNIX_TIMESTAMP(session_updated) > ' . $idle . ' OR UNIX_TIMESTAMP() - UNIX_TIMESTAMP(session_created) > ' . $max;
        $q = new w2p_Database_Query;
        $q->addTable('user_access_log');
        $q->addUpdate('date_time_out', $q->dbfnNowWithTZ());
        $q2 = new w2p_Database_Query;
        $q2->addTable('sessions');
        $q2->addQuery('session_user');
        $q2->addWhere($where);
        $q->addWhere('user_access_log_id IN ( ' . $q2->prepare() . ' )');
        $q->exec();
        $q->clear();
        $q2->clear();

        // Now we simply delete the expired sessions.
        $q->setDelete('sessions');
        $q->addWhere($where);
        $q->exec();
        $q->clear();
        if (w2PgetConfig('session_gc_scan_queue')) {
            // We need to scan the event queue.  If $AppUI isn't created yet
            // And it isn't likely that it will be, we create it and run the
            // queue scanner.
            if (!isset($AppUI)) {
                $AppUI = new w2p_Core_CAppUI();
                $queue = new w2p_System_EventQueue();
                $queue->scan();
            }
        }

        return true;
    }

    /**
     * A session_* setting in seconds; a value may end in h, d, m (30 days) or
     * y. A day when unset.
     */
    public function convertTime($key)
    {
        $key = 'session_' . $key;

        // If the value isn't set, then default to 1 day.
        if (!w2PgetConfig($key, 0)) {
            return 86400;
        }

        $numpart = (int) w2PgetConfig($key);
        $modifier = substr(w2PgetConfig($key), -1);
        if (!is_numeric($modifier)) {
            switch ($modifier) {
                case 'h':
                    $numpart *= 3600;
                    break;
                case 'd':
                    $numpart *= 86400;
                    break;
                case 'm':
                    $numpart *= (86400 * 30);
                    break;
                case 'y':
                    $numpart *= (86400 * 365);
                    break;
            }
        }

        return $numpart;
    }

    /**
     * Starts the session with web2project's handler, name and cookie settings
     * (strict mode on).
     *
     * @return void
     */
    public function start()
    {
        session_name('web2project');
        if (ini_get('session.auto_start') > 0) {
            session_write_close();
        }
        if (false === ini_set('session.use_strict_mode', '1') || '1' !== ini_get('session.use_strict_mode')) {
            throw new RuntimeException('The session strict mode setting could not be enabled.');
        }
        if (w2PgetConfig('session_handling') == 'app') {
            register_shutdown_function('session_write_close');
            session_set_save_handler(
                array($this, 'open'),     array($this, 'close'),
                array($this, 'read'),     array($this, 'write'),
                array($this, 'destroy'),  array($this, 'gc'));
            $max_time = $this->convertTime('max_lifetime');
        } else {
            $max_time = 0; // Browser session only.
        }

        $url_parts = array();
        $cookie_dir = '';

        // Try and get the correct path to the base URL.
        preg_match('_^(https?://)([^/]+)(:0-9]+)?(/.*)?$_i', W2P_BASE_URL, $url_parts);

        if (isset($url_parts[4])) {
            $cookie_dir = $url_parts[4];
        }

        if (substr($cookie_dir, 0, 1) != '/') {
            $cookie_dir = '/' . $cookie_dir;
        }
        if (substr($cookie_dir, -1) != '/') {
            $cookie_dir .= '/';
        }

        // HttpOnly keeps the cookie away from scripts, SameSite=Lax keeps it
        // off cross-site POSTs and embeds, and Secure keeps it off plain HTTP
        // whenever web2project is served over HTTPS.
        $https = (isset($_SERVER['HTTPS']) && 'off' != strtolower((string) $_SERVER['HTTPS']))
            || 0 === stripos(W2P_BASE_URL, 'https://');
        session_set_cookie_params(array(
            'lifetime' => $max_time,
            'path'     => $cookie_dir,
            'secure'   => $https,
            'httponly' => true,
            'samesite' => 'Lax',
        ));
        session_start();
    }
}
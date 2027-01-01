<?php
/**
 * The event queue uses the table event_queue to manage
 * event notifications and other timed events, as well as
 * outgoing emails.
 *
 * @package web2project\system
 *
 * @todo This can probably be converted to extend the w2p_Core_BaseObject and just get rid of a bunch of this code. ~ dkc 28 Oct 2012
 */

class w2p_System_EventQueue {

    /** Runs of an entry that may fail before it is marked dead. */
    const MAX_ATTEMPTS = 8;

    /** An entry that has failed MAX_ATTEMPTS times, or can never run. */
    const STATUS_DEAD = 'dead';

    /**
     * Seconds to wait before the next run, by the number of failed runs so
     * far: 5 minutes, 15 minutes, 1, 3, 6 and 12 hours, then a day.
     */
    const RETRY_DELAYS = array(1 => 300, 2 => 900, 3 => 3600, 4 => 10800, 5 => 21600, 6 => 43200, 7 => 86400);

    /** Migration 082 adds the columns that count failed runs. */
    const RETRY_DB_VERSION = 82;

    /** @var string */
    public $table = 'event_queue';
    /** @var array */
    public $update_list = array();
    /** @var array */
    public $delete_list = array();
    /** @var array */
    public $failure_list = array();
    /** @var int */
    public $event_count = 0;

    /**
     * Why the last execute() failed: 'reason' (short, without the
     * exception's message, so it is safe to store) and 'permanent' (the
     * callback doesn't exist, so running it again can't help).
     *
     * @var array{reason: string, permanent: bool}|null
     */
    public $last_failure = null;

    private static $retriesAvailable = null;

    /**
     * Add an event to the queue.
     *
     * The callback can either be the name of a global function or the
     * name of a class
     *
     * @param mixed $callback function to call when this event is due.
     * @param mixed $args Arguments to pass to the callback: plain data only.
     *                    Objects are not restored when the entry runs.
     * @param string $module module, or originator of the event
     * @param bool $sysmodule whether $module is a system module (its class is loaded from classes/)
     * @param int $id id of originating event.
     * @param string $type type of event (to allow searching)
     * @param int $date Seconds since 1970 to trigger event.
     * @param int $repeat_interval seconds to repeat
     * @param int $repeat_count number of times to repeat
     *
     * @return bool True if the event was queued
     */
    public function add($callback, &$args, $module, $sysmodule = false, $id = 0, $type = '', $date = 0, $repeat_interval = 0, $repeat_count = 1) {
        /** @var w2p_Core_CAppUI|null $AppUI */
        global $AppUI;

        if (!isset($AppUI)) {
            $user_id = 0;
        } else {
            $user_id = $AppUI->user_id;
        }

        if (is_array($callback)) {
            list($class, $method) = $callback;
            if (is_object($class)) {
                $class = get_class($class);
            }
            $caller = $class . '::' . $method;
        } else {
            $caller = $callback;
        }

        $q = new w2p_Database_Query;
        $q->addTable($this->table);
        $q->addInsert('queue_owner', $user_id);
        $q->addInsert('queue_start', $date);
        $q->addInsert('queue_callback', $caller);
        $q->addInsert('queue_data', serialize($args));
        $q->addInsert('queue_repeat_interval', $repeat_interval);
        $q->addInsert('queue_repeat_count', $repeat_count);
        $q->addInsert('queue_module', $module);
        $q->addInsert('queue_type', $type);
        $q->addInsert('queue_origin_id', $id);
        if ($sysmodule) {
            $q->addInsert('queue_module_type', 'system');
        } else {
            $q->addInsert('queue_module_type', 'module');
        }
        if ($q->exec()) {
            $return = true;
        } else {
            $return = false;
        }
        $q->clear();
        return $return;
    }

    /**
     * Remove the event from the queue.
     *
     * @param int $id the entry's queue_id
     *
     * @return void
     */
    public function remove($id) {
        $q = new w2p_Database_Query;
        $q->setDelete($this->table);
        $q->addWhere('queue_id = ' . (int) $id);
        $q->exec();
        $q->clear();
    }

    /**
     * Find the queue entries for a module and type, and optionally for one
     * originating record.
     *
     * @param string $module the module, or originator, the entries were queued for
     * @param string $type   the entries' type
     * @param int    $id     the originating record's id; 0 for any
     *
     * @return array the entries, keyed by queue_id
     */
    public function find($module, $type, $id = 0) {
        $q = new w2p_Database_Query;
        $q->addTable($this->table);
        $q->addWhere('queue_module = ' . $q->quote((string) $module));
        $q->addWhere('queue_type = ' . $q->quote((string) $type));
        if ((int) $id) {
            $q->addWhere('queue_origin_id = ' . (int) $id);
        }
        return $q->loadHashList('queue_id');
    }

    /**
     * The dead entries, oldest due first, for System Admin's Event Queue
     * page. Their queued data is never read: deferred mail holds message
     * bodies and addresses.
     *
     * @return array the entries, keyed by queue_id; none before migration 082
     */
    public function deadEntries() {
        if (!$this->retriesAvailable()) {
            return array();
        }
        $q = new w2p_Database_Query;
        $q->addTable($this->table);
        $q->addQuery('queue_id, queue_start, queue_module, queue_module_type, queue_type, queue_callback,'
            . ' queue_origin_id, queue_owner, queue_attempts, queue_last_error');
        $q->addWhere("queue_status = '" . self::STATUS_DEAD . "'");
        $q->addOrder('queue_start, queue_id');

        return $q->loadHashList('queue_id');
    }

    /**
     * How many entries are dead; 0 before migration 082.
     *
     * @return int
     */
    public function countDead() {
        if (!$this->retriesAvailable()) {
            return 0;
        }
        $q = new w2p_Database_Query;
        $q->addTable($this->table);
        $q->addQuery('COUNT(*)');
        $q->addWhere("queue_status = '" . self::STATUS_DEAD . "'");

        return (int) $q->loadResult();
    }

    /**
     * Puts a dead entry back in the queue: pending, no failed runs, due now,
     * so the next scan runs it.
     *
     * @param int $id the entry's queue_id
     *
     * @return bool false when no dead entry has that id
     */
    public function retry($id) {
        if (!$this->isDead($id)) {
            return false;
        }
        $q = new w2p_Database_Query;
        $q->addTable($this->table);
        $q->addUpdate('queue_status', 'pending');
        $q->addUpdate('queue_attempts', 0);
        $q->addUpdate('queue_last_error', '');
        // scan() runs entries whose start is before now.
        $q->addUpdate('queue_start', time() - 1);
        $q->addWhere('queue_id = ' . (int) $id);
        $q->addWhere("queue_status = '" . self::STATUS_DEAD . "'");

        return (bool) $q->exec();
    }

    /**
     * Deletes a dead entry. Entries that are still pending can't be deleted
     * this way.
     *
     * @param int $id the entry's queue_id
     *
     * @return bool false when no dead entry has that id
     */
    public function removeDead($id) {
        if (!$this->isDead($id)) {
            return false;
        }
        $q = new w2p_Database_Query;
        $q->setDelete($this->table);
        $q->addWhere('queue_id = ' . (int) $id);
        $q->addWhere("queue_status = '" . self::STATUS_DEAD . "'");

        return (bool) $q->exec();
    }

    /**
     * Whether the entry has been marked dead (only with the retry columns of
     * migration 082).
     *
     * @return bool
     */
    private function isDead($id) {
        if ((int) $id < 1 || !$this->retriesAvailable()) {
            return false;
        }
        $q = new w2p_Database_Query;
        $q->addTable($this->table);
        $q->addQuery('COUNT(*)');
        $q->addWhere('queue_id = ' . (int) $id);
        $q->addWhere("queue_status = '" . self::STATUS_DEAD . "'");

        return 1 === (int) $q->loadResult();
    }

    /**
     * Execute a queue entry.  This involves resolving the
     * method to execute and passing the arguments to it.
     *
     * A callback that no longer exists (a removed module, a renamed method)
     * and a callback that throws anything, Error included, count as a failed
     * run: the failure is logged and the scan goes on to the next entry.
     *
     * @return mixed the callback's result; false when it could not run
     */
    public function execute(&$fields) {
        $this->last_failure = null;
        $callback = (string) $fields['queue_callback'];
        $args = self::unserializeArgs((string) $fields['queue_data']);
        if (false === $args && serialize(false) !== $fields['queue_data']) {
            return $this->fail($fields, 'its queued data could not be read', true);
        }

        if (strpos($callback, '::') !== false) {
            list($class, $method) = explode('::', $callback, 2);
            if (!class_exists($class) || !method_exists($class, $method)) {
                return $this->fail($fields, 'the callback ' . $callback . ' does not exist', true);
            }
        } elseif (!function_exists($callback)) {
            return $this->fail($fields, 'the callback ' . $callback . ' does not exist', true);
        }

        try {
            if (isset($class)) {
                $object = new $class;
                return $object->$method($fields['queue_module'], $fields['queue_type'], $fields['queue_origin_id'], $fields['queue_owner'], $args);
            }

            return $callback($fields['queue_module'], $fields['queue_type'], $fields['queue_origin_id'], $fields['queue_owner'], $args);
        } catch (Throwable $exc) {
            return $this->fail($fields, get_class($exc) . ' in ' . $callback, false, $exc->getMessage());
        }
    }

    /**
     * Reads an entry's arguments. Queued arguments are plain data (arrays,
     * strings, numbers), so objects are never rebuilt from the table: one
     * that was stored anyway comes back as __PHP_Incomplete_Class and its
     * methods can't run.
     *
     * @return mixed the arguments; false when the data can't be read
     */
    public static function unserializeArgs($data) {
        return @unserialize($data, array('allowed_classes' => false));
    }

    /**
     * Records why execute() failed and logs it; returns false for execute().
     *
     * @param array $fields
     * @return false
     */
    private function fail(array $fields, $reason, $permanent, $detail = '') {
        $this->last_failure = array('reason' => $reason, 'permanent' => $permanent);
        $this->logFailure($fields, ('' === $detail) ? $reason : $reason . ': ' . $detail);

        return false;
    }

    /**
     * Writes one line about a failed entry to the error log.
     *
     * @param array  $fields the queue row
     * @param string $reason what happened
     *
     * @return void
     */
    protected function logFailure(array $fields, $reason) {
        error_log('Event queue: entry ' . (int) $fields['queue_id'] . ' failed: ' . $reason);
    }

    /**
     * Scans the queue for entries that are older than current date.
     * If it finds one it tries to execute the attached function.
     * If successful, the entry is removed from the queue, or if
     * it is a repeatable event the repeat time is added to the
     * start time and the repeat count (if set) is decremented.
     * If it fails, the entry waits longer before each new try and is
     * marked dead after MAX_ATTEMPTS failures (see record_failure()).
     * Dead entries stay in the table and are skipped.
     *
     * Only one scan runs at a time for a database; a scan that starts while
     * another is running returns at once and runs nothing.
     *
     * @return void
     */
    public function scan() {
        // Two scans at once (cron starting while a slow run still sends
        // mail, or a session clean-up scan) would run the same entries.
        if (!self::tryLock('event_queue')) {
            $this->event_count = 0;
            return;
        }
        try {
            $this->scanUnlocked();
        } finally {
            self::releaseLock('event_queue');
        }
    }

    /**
     * Takes a named lock for this database without waiting, so only one
     * process runs the work it guards. Locks are per database, so installs
     * that share a database server don't block each other, and the server
     * frees a lock if its process dies.
     *
     * @param string $name lowercase letters and underscores
     *
     * @return bool true when this process now holds the lock
     */
    public static function tryLock($name) {
        return '1' === (string) $GLOBALS['db']->GetOne('SELECT GET_LOCK(' . self::lockName($name) . ', 0)');
    }

    /**
     * Releases a lock taken with tryLock().
     *
     * @return void
     */
    public static function releaseLock($name) {
        $GLOBALS['db']->GetOne('SELECT RELEASE_LOCK(' . self::lockName($name) . ')');
    }

    /**
     * The SQL expression for a lock's name: w2p_<name>_ and the MD5 of the
     * database's name, which keeps it under MySQL's 64 characters.
     *
     * @return string
     */
    private static function lockName($name) {
        if (!preg_match('/^[a-z_]{1,24}$/', $name)) {
            throw new InvalidArgumentException('Lock names are lowercase letters and underscores.');
        }

        return "CONCAT('w2p_" . $name . "_', MD5(DATABASE()))";
    }

    /**
     * Runs the due entries; scan() calls it while it holds the queue's lock.
     *
     * @return void
     */
    private function scanUnlocked() {
        $q = new w2p_Database_Query;
        $q->addTable($this->table);
        $now = time();
        $q->addWhere('queue_start < ' . $now);
        $retries = $this->retriesAvailable();
        if ($retries) {
            $q->addWhere("queue_status <> '" . self::STATUS_DEAD . "'");
        }
        $rid = $q->exec();

        $this->event_count = 0;
        for ($rid; !$rid->EOF; $rid->moveNext()) {
            if ($this->execute($rid->fields)) {
                $this->update_event($rid->fields);
                $this->event_count++;
            } elseif ($retries) {
                $this->record_failure($rid->fields, $now);
            }
        }
        $q->clear();

        $this->commit_updates();
    }

    /**
     * Reschedules a repeating event after it has run, or marks a one-off
     * event for deletion.
     *
     * A repeating event moves to its next start time that is still in the
     * future. If the scanner fell behind (cron stopped, server down), the
     * missed runs are skipped rather than replayed: otherwise every scan would
     * run the event again, one interval at a time, until it caught up with
     * the clock, and each of those runs would use up one of its repeats. The
     * event keeps its original time of day.
     *
     * @param array    $fields the queue row; updated in place
     * @param int|null $now    the current time, defaults to time()
     *
     * @return void
     */
    public function update_event(&$fields, $now = null) {
        if ($fields['queue_repeat_interval'] && $fields['queue_repeat_count']) {
            $now = (null === $now) ? time() : (int) $now;
            $interval = (int) $fields['queue_repeat_interval'];
            $next = (int) $fields['queue_start'] + $interval;
            if ($interval > 0 && $next <= $now) {
                $next += (intdiv($now - $next, $interval) + 1) * $interval;
            }
            $fields['queue_start'] = $next;
            $fields['queue_repeat_count']--;
            $this->update_list[] = $fields;
        } else {
            $this->delete_list[] = $fields['queue_id'];
        }
    }

    /**
     * Schedules the next try of an entry whose run failed, or marks it dead.
     *
     * The entry's failure count goes up by one and its start time moves to
     * now plus RETRY_DELAYS for that count. After MAX_ATTEMPTS failures, or
     * at once when its callback doesn't exist, it is marked dead: it stays
     * in the table with its last error, and scan() skips it.
     *
     * @param array    $fields the queue row; updated in place
     * @param int|null $now    the current time, defaults to time()
     *
     * @return void
     */
    public function record_failure(&$fields, $now = null) {
        $now = (null === $now) ? time() : (int) $now;
        $failure = $this->last_failure ?? array('reason' => 'the callback reported a failure', 'permanent' => false);

        $attempts = (int) ($fields['queue_attempts'] ?? 0) + 1;
        $fields['queue_attempts'] = $attempts;
        $fields['queue_last_error'] = substr($failure['reason'], 0, 255);
        if ($failure['permanent'] || $attempts >= self::MAX_ATTEMPTS) {
            $fields['queue_status'] = self::STATUS_DEAD;
            $this->logFailure($fields, 'marked dead after ' . $attempts . ' failed run' . (1 == $attempts ? '' : 's'));
        } else {
            $fields['queue_start'] = $now + self::RETRY_DELAYS[min($attempts, count(self::RETRY_DELAYS))];
        }
        $this->failure_list[] = $fields;
    }

    /**
     * Whether the database has the columns that count failed runs. Until
     * migration 082 runs, a failed entry is left as it is and tried again on
     * the next scan, as before.
     */
    protected function retriesAvailable() {
        if (null === self::$retriesAvailable) {
            $q = new w2p_Database_Query;
            $q->addTable('w2pversion');
            $q->addQuery('MAX(db_version)');
            self::$retriesAvailable = ((int) $q->loadResult() >= self::RETRY_DB_VERSION);
        }

        return self::$retriesAvailable;
    }

    /**
     * Deletes the entries in delete_list and saves the ones in update_list.
     *
     * @return void
     */
    public function commit_updates() {
        $q = new w2p_Database_Query;
        if (count($this->delete_list)) {
            $q->setDelete($this->table);
            $q->addWhere('queue_id IN (' . implode(',', array_map('intval', $this->delete_list)) . ')');
            $q->exec();
            $q->clear();
        }
        $this->delete_list = array();

        $retries = (count($this->update_list) || count($this->failure_list)) && $this->retriesAvailable();
        foreach ($this->update_list as $fields) {
            $q->addTable($this->table);
            $q->addUpdate('queue_repeat_count', (int) $fields['queue_repeat_count']);
            $q->addUpdate('queue_start', (int) $fields['queue_start']);
            if ($retries) {
                // A run that worked starts the failure count again.
                $q->addUpdate('queue_attempts', 0);
                $q->addUpdate('queue_last_error', '');
            }
            $q->addWhere('queue_id = ' . (int) $fields['queue_id']);
            $q->exec();
            $q->clear();
        }
        $this->update_list = array();

        foreach ($this->failure_list as $fields) {
            if (!$retries) {
                break;
            }
            $q->addTable($this->table);
            $q->addUpdate('queue_attempts', (int) $fields['queue_attempts']);
            $q->addUpdate('queue_last_error', $fields['queue_last_error']);
            $q->addUpdate('queue_start', (int) $fields['queue_start']);
            if (isset($fields['queue_status'])) {
                $q->addUpdate('queue_status', $fields['queue_status']);
            }
            $q->addWhere('queue_id = ' . (int) $fields['queue_id']);
            $q->exec();
            $q->clear();
        }
        $this->failure_list = array();
    }
}
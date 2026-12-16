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

    public $table = 'event_queue';
    public $update_list = array();
    public $delete_list = array();
    public $event_count = 0;

    /**
     * Add an event to the queue.
     *
     * The callback can either be the name of a global function or the
     * name of a class
     *
     * @param mixed $callback function to call when this event is due.
     * @param mixed $args Arguments to pass to the callback
     * @param string $module module, or originator of the event
     * @param string $type type of event (to allow searching)
     * @param int $id id of originating event.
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
     */
    public function remove($id) {
        $q = new w2p_Database_Query;
        $q->setDelete($this->table);
        $q->addWhere("queue_id = $id");
        $q->exec();
        $q->clear();
    }

    /**
     * Find a queue record (or records) based upon the
     */
    public function find($module, $type, $id = 0) {
        $q = new w2p_Database_Query;
        $q->addTable($this->table);
        $q->addWhere("queue_module = '$module'");
        $q->addWhere("queue_type = '$type'");
        if ($id) {
            $q->addWhere("queue_origin_id = $id");
        }
        return $q->loadHashList('queue_id');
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
        $callback = (string) $fields['queue_callback'];
        $args = unserialize($fields['queue_data']);

        if (strpos($callback, '::') !== false) {
            list($class, $method) = explode('::', $callback, 2);
            if (!class_exists($class) || !method_exists($class, $method)) {
                $this->logFailure($fields, 'the callback ' . $callback . ' does not exist');
                return false;
            }
        } elseif (!function_exists($callback)) {
            $this->logFailure($fields, 'the callback ' . $callback . ' does not exist');
            return false;
        }

        try {
            if (isset($class)) {
                $object = new $class;
                return $object->$method($fields['queue_module'], $fields['queue_type'], $fields['queue_origin_id'], $fields['queue_owner'], $args);
            }

            return $callback($fields['queue_module'], $fields['queue_type'], $fields['queue_origin_id'], $fields['queue_owner'], $args);
        } catch (Throwable $exc) {
            $this->logFailure($fields, get_class($exc) . ' in ' . $callback . ': ' . $exc->getMessage());
            return false;
        }
    }

    /**
     * Writes one line about a failed entry to the error log.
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
     */
    public function scan() {
        $q = new w2p_Database_Query;
        $q->addTable($this->table);
        $now = time();
        $q->addWhere('queue_start < ' . $now);
        $rid = $q->exec();

        $this->event_count = 0;
        for ($rid; !$rid->EOF; $rid->moveNext()) {
            if ($this->execute($rid->fields)) {
                $this->update_event($rid->fields);
                $this->event_count++;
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

    public function commit_updates() {
        $q = new w2p_Database_Query;
        if (count($this->delete_list)) {
            $q->setDelete($this->table);
            $q->addWhere('queue_id IN (' . implode(',', $this->delete_list) . ')');
            $q->exec();
            $q->clear();
        }
        $this->delete_list = array();

        foreach ($this->update_list as $fields) {
            $q->addTable($this->table);
            $q->addUpdate('queue_repeat_count', $fields['queue_repeat_count']);
            $q->addUpdate('queue_start', $fields['queue_start']);
            $q->addWhere('queue_id = ' . $fields['queue_id']);
            $q->exec();
            $q->clear();
        }
        $this->update_list = array();
    }
}
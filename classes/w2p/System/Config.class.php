<?php
/**
 * @package web2project\system
 */

class w2p_System_Config extends w2p_Core_BaseObject
{
    public $config_id;
    public $config_name;
    public $config_value;
    public $config_group;
    public $config_type;

    /** @var bool */
    protected $keepReminders = false;
    
    /** {@inheritDoc} */
    public function __construct() {
        parent::__construct('config', 'config_id', 'system');
    }

    /**
     * The options of a select setting, by config_list_id.
     */
    public function getChildren($id) {
        $q = $this->_getQuery();
        $q->addTable('config_list');
        $q->addOrder('config_list_id');
        $q->addWhere('config_id = ' . (int)$id);
        $result = $q->loadHashList('config_list_id');

        return $result;
    }

    /**
     * Checks the working-calendar settings in a System Configuration save
     * (the posted w2Pcfg values; a setting that isn't posted isn't checked):
     * - cal_working_days: one or more days from 0 (Sunday) to 6 (Saturday),
     *   separated by commas, each once;
     * - cal_day_start and cal_day_end: whole hours from 0 to 24, the start
     *   before the end;
     * - daily_working_hours: a number from 1 to 24 (it is put into queries
     *   and scripts as a number);
     * - cal_day_increment: whole minutes from 1 to 60.
     * The date code loops over working days, so a value without one made
     * every task save hang (#648); it divides by the whole daily working
     * hours and the minute increment, so 0 (or less than one hour) failed
     * with a division by zero.
     *
     * @param array $values the posted settings, by name
     *
     * @return string[] what is wrong, as untranslated messages; empty when all is well
     */
    public static function calendarSettingErrors(array $values)
    {
        $errors = array();

        if (array_key_exists('cal_working_days', $values)) {
            $parts = array_map('trim', explode(',', (string) $values['cal_working_days']));
            $valid = array() !== array_filter($parts, 'strlen');
            foreach ($parts as $part) {
                if (1 !== preg_match('/^[0-6]$/D', $part)) {
                    $valid = false;
                }
            }
            if (!$valid || count($parts) !== count(array_unique($parts))) {
                $errors[] = 'Calendar Working Days must list one or more days from 0 (Sunday) to 6 (Saturday), each once, separated by commas, for example 1,2,3,4,5.';
            }
        }

        $hours = array();
        foreach (array('cal_day_start', 'cal_day_end') as $name) {
            if (array_key_exists($name, $values)) {
                $value = trim((string) $values[$name]);
                $hours[$name] = (ctype_digit($value) && (int) $value <= 24) ? (int) $value : null;
            }
        }
        if ($hours && (in_array(null, $hours, true)
                || (isset($hours['cal_day_start'], $hours['cal_day_end']) && $hours['cal_day_start'] >= $hours['cal_day_end']))) {
            $errors[] = 'Calendar Start Hour and Calendar End Hour must be whole hours from 0 to 24, and the start must be before the end.';
        }

        if (array_key_exists('daily_working_hours', $values)) {
            $value = trim((string) $values['daily_working_hours']);
            if (1 !== preg_match('/^\d{1,2}(\.\d+)?$/D', $value) || (float) $value < 1 || (float) $value > 24) {
                $errors[] = 'Daily Working Hours must be a number from 1 to 24, for example 8 or 7.5.';
            }
        }

        if (array_key_exists('cal_day_increment', $values)) {
            $value = trim((string) $values['cal_day_increment']);
            if (!ctype_digit($value) || (int) $value < 1 || (int) $value > 60) {
                $errors[] = 'Calendar Minute Increment must be a whole number of minutes from 1 to 60, for example 15.';
            }
        }

        return $errors;
    }

    /** {@inheritDoc} */
    public function canCreate() {
        return $this->_perms->checkModule($this->_tbl_module, 'add');
    }
    /** {@inheritDoc} */
    public function canEdit() {
        return $this->_perms->checkModule($this->_tbl_module, 'edit');
    }

    /** {@inheritDoc} */
    public function hook_postStore()
    {
        if ('task_reminder_control' == $this->config_name) {
            $this->keepReminders = true;
        }

        return $this;
    }

    /**
     * After System Configuration is saved: removes the queued task reminders
     * unless task reminders are still on.
     *
     * @return void
     */
    public function cleanUp()
    {
        if (!$this->keepReminders) {
            $queue = new w2p_System_EventQueue();
            $reminders = $queue->find('tasks', 'remind');
            $queue->delete_list = array_keys($reminders);
            $queue->commit_updates();
        }
    }
}
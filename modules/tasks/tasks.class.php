<?php
/**
 * @package web2project\modules\core
 *
 * @todo new query object
 * @todo refactor static methods
 */

class CTask extends w2p_Core_BaseObject
{

    /**
     * @var int
     */
    public $task_id = null;

    /**
     * @var string
     */
    public $task_name = null;

    /**
     * @var int
     */
    public $task_parent = 0;
    public $task_milestone = null;
    public $task_project = null;
    public $task_owner = null;
    // @todo this should be task_start_datetime to take advantage of our templating
    public $task_start_date = null;
    public $task_duration = null;
    public $task_duration_type = null;

    /**
     * @var bool
     */
    protected $importing_tasks = false; // Introduced this to address bug #1064. Used to keep var between store and postStore.

    /**
     * @deprecated
     */
    public $task_hours_worked = null;
    // @todo this should be task_end_datetime to take advantage of our templating
    public $task_end_date = null;
    public $task_status = null;
    public $task_priority = null;
    public $task_percent_complete = null;
    public $task_description = null;
    public $task_target_budget = null;
    public $task_related_url = null;
    public $task_creator = null;
    public $task_access = null;
    public $task_order = null;
    public $task_client_publish = null;
    public $task_dynamic = null;
    public $task_notify = null;
    public $task_departments = null;
    public $task_contacts = null;
    public $task_custom = null;
    public $task_type = null;
    public $task_created = null;
    public $task_updated = null;
    public $task_updator = null;
    public $task_allow_other_user_tasklogs;
    public $task_path_enumeration = null;
    public $task_represents_project = null;

    /**
     * The task's assignees, filled by the Tasks per User views; not a column.
     *
     * @var array|null
     */
    public $task_assigned_users = null;

    /**
     * The viewing user's priority for the task, filled by Tasks per User;
     * not a column.
     *
     * @var int|null
     */
    public $userPriority = null;

    /*
     * TASK DYNAMIC VALUE:
     * 0  = default(OFF), no dep tracking of others, others do track
     * 1  = dynamic, umbrella task, no dep tracking, others do track
     * 11 = OFF, no dep tracking, others do not track
     * 21 = FEATURE, dep tracking, others do not track
     * 31 = ON, dep tracking, others do track
     */

    /** @var int */
    protected $_depth = 0;

    /**
     * The project of a task being deleted: hook_preDelete() keeps it for
     * hook_postDelete(), which recalculates that project.
     */
    protected $_project_id = null;
    /**
     * When calculating a task's start date only consider
     * end dates of tasks with these dynamic values.
     *
     * @static
     */
    public static $tracked_dynamics = array('0' => '0', '1' => '1', '2' => '31');

    /**
     * Tasks with these dynamics have their dates updated when
     * one of their dependencies changes. (They track dependencies)
     *
     * @static
     */
    public static $tracking_dynamics = array('0' => '21', '1' => '31');

    /**
     * The budget per category, read by load(). Not a column of the tasks
     * table: an array, which store() never writes, and bind() leaves it alone.
     */
    public $budget = array();
    protected $_derivedProperties = array('budget');

    /**
     * Class constants for task access
     */

    const ACCESS_PUBLIC = 0;
    const ACCESS_PROTECTED = 1;
    const ACCESS_PARTICIPANT = 2;
    const ACCESS_PRIVATE = 3;
    const DURATION_TYPE_HOURS = 1;
    const DURATION_TYPE_DAYS = 24;

    /** {@inheritDoc} */
    public function __construct()
    {
        parent::__construct('tasks', 'task_id');
    }

    /**
     * The task's name, for anything that prints a task.
     *
     * @return string
     */
    public function __toString()
    {
        return (string) $this->task_name;
    }

    
/**
 * TODO: The check() this is based on is a ridiculous hairy mess that has numerous
 *   levels of nesting, data modification, and various other things.
 *
 * In short, Here Be Dragons.
 *
 * {@inheritDoc}
 */
    public function isValid()
    {
        if ($this->task_name == '') {
            $this->fieldError('task_name', 'fieldRequired', 'Name');
        }
        if (is_null($this->task_project) || 0 == (int) $this->task_project) {
            $this->fieldError('task_project', 'fieldRequired', 'Project');
        }
        //Only check the task dates if the config option "check_task_dates" is on
        if (w2PgetConfig('check_task_dates')) {
            if ($this->task_start_date == '' || $this->task_start_date == '0000-00-00 00:00:00') {
                $this->fieldError('task_start_date', 'fieldRequired', 'Start Date');
            }
            if ($this->task_end_date == '' || $this->task_end_date == '0000-00-00 00:00:00') {
                $this->fieldError('task_end_date', 'fieldRequired', 'Finish Date');
            }
            if (!isset($this->_error['task_start_date']) && !isset($this->_error['task_end_date'])) {
                $startTimestamp = strtotime($this->task_start_date);
                $endTimestamp = strtotime($this->task_end_date);

                if (60 > abs($endTimestamp - $startTimestamp)) {
                    $endTimestamp = $startTimestamp;
                }
                if ($startTimestamp > $endTimestamp) {
                    // Keyed by the finish date, the field to change.
                    $this->fieldError('task_end_date', 'startAfterEnd');
                }
            }
        }

        if ($this->task_milestone) {
            if ($this->task_start_date && $this->task_start_date != '0000-00-00 00:00:00') {
                $this->task_end_date = $this->task_start_date;
            } else {
                $this->task_start_date = $this->task_end_date;
            }
        }

        /*
         * Check for bad or circular task relationships (dep or child-parent).
         * These checks are definately not exhaustive it is still quite possible
         * to get things in a knot.
         * Note: some of these checks may be problematic and might have to be removed
         */
        static $addedit;
        if (!isset($addedit)) {
            $addedit = w2PgetParam($_POST, 'dosql', '') == 'do_task_aed' ? true : false;
        }
        $this_dependencies = array();

        /*
         * If we are called from addedit then we want to use the incoming
         * list of dependencies and attempt to stop bad deps from being created
         */
        if ($addedit) {
            $hdependencies = w2PgetParam($_POST, 'hdependencies', '0');
            if ($hdependencies) {
                $this_dependencies = explode(',', $hdependencies);
            }
        } else {
            $this_dependencies = explode(',', $this->getDependencies());
        }

        // Have deps
        // the id lists come from explode() and may hold '' (array_sum() warns
        // on strings in PHP 8); any non-zero id counts
        if (count(array_filter(array_map('intval', $this_dependencies)))) {
            if ($this->task_dynamic == 1) {
                $this->_error['BadDep_DynNoDep'] = 'BadDep_DynNoDep';
                return false;
            }

            $this_dependents = $this->task_id ? explode(',', $this->dependentTasks()) : array();
            $more_dependents = array();
            // If the dependents' have parents add them to list of dependents
            foreach ($this_dependents as $dependent) {
                $dependent_task = new CTask();
                $dependent_task->overrideDatabase($this->_query);
                $dependent_task->load($dependent);
                if ($dependent_task->task_id != $dependent_task->task_parent) {
                    $more_dependents = explode(',', $this->dependentTasks($dependent_task->task_parent));
                }
            }
            $this_dependents = array_merge($this_dependents, $more_dependents);

            // Task dependencies can not be dependent on this task
            $intersect = array_intersect($this_dependencies, $this_dependents);
            if (count(array_filter(array_map('intval', $intersect)))) {
                $ids = '(' . implode(',', $intersect) . ')';
                $this->_error['BadDep_CircularDep'] = 'BadDep_CircularDep';
                return false;
            }
        }

        // Has a parent
        if ($this->task_id && $this->task_parent && $this->task_id != $this->task_parent) {
            $this_children = $this->getChildren();
            $this_parent = new CTask();
            $this_parent->overrideDatabase($this->_query);
            $this_parent->load($this->task_parent);
            $parents_dependents = explode(',', $this_parent->dependentTasks());

            // Task parent cannot be child of this task
            if (in_array($this_parent->task_id, $this_children)) {
                $this->_error['BadParent_CircularParent'] = 'BadParent_CircularParent';
                return false;
            }

            if ($this_parent->task_parent != $this_parent->task_id) {
                // ... or parent's parent, cannot be child of this task. Could go on ...
                if (in_array($this_parent->task_parent, $this_children)) {
                    $this->_error['BadParent_CircularGrandParent'] = 'BadParent_CircularGrandParent';
                    return false;
                }
                // parent's parent cannot be one of this task's dependencies
                if (in_array($this_parent->task_parent, $this_dependencies)) {
                    $this->_error['BadParent_CircularGrandParent'] = 'BadParent_CircularGrandParent';
                    return false;
                }
            } // grand parent

            if ($this_parent->task_dynamic == 1) {
                $intersect = array_intersect($this_dependencies, $parents_dependents);
                if (count(array_filter(array_map('intval', $intersect)))) {
                    $ids = '(' . implode(',', $intersect) . ')';
                    $this->_error['BadDep_CircularDepOnParentDependent'] = 'BadDep_CircularDepOnParentDependent';
                    return false;
                }
            }
            if ($this->task_dynamic == 1) {
                // then task's children can not be dependent on parent
                $intersect = array_intersect($this_children, $parents_dependents);
                if (count(array_filter(array_map('intval', $intersect)))) {
                    $this->_error['BadParent_ChildDepOnParent'] = 'BadParent_ChildDepOnParent';
                    return false;
                }
            }
        } // parent

        return (count($this->_error)) ? false : true;
    }

    /*
     * This should be deprecated in favor of load() on the parent
     *   w2p_Core_BaseObject once we're sure no one is using the $skipUpdate
     *   parameter any more.
     */

    /** {@inheritDoc} */
    public function load($oid = null, $strip = false, $skipUpdate = false)
    {
        if ($skipUpdate) {
            trigger_error("The 'skipUpdate' parameter of load() has been deprecated in v3.0 and will be removed in v6.0. Please use load() without it instead.", E_USER_NOTICE);
        }
        return parent::load($oid, $strip);
    }

    /**
     * loadWithoutHooks() with this class's load() default: not stripped.
     */
    public function loadWithoutHooks($oid = null, $strip = false)
    {
        return parent::loadWithoutHooks($oid, $strip);
    }

    /** {@inheritDoc} */
    protected function hook_postLoad()
    {
        $this->budget = $this->getBudget();

        return $this;
    }

    /**
     * Use load().
     *
     * @deprecated
     *
     * @param bool $strip
     */
    public function peek($oid = null, $strip = false)
    {
        trigger_error("peek() has been deprecated in v3.0 and will be removed in v6.0. Please use load() instead.", E_USER_NOTICE);
        return $this->load($oid, $strip);
    }

    /**
     * The hours the project's non-dynamic tasks are scheduled for (day-long
     * tasks at the working day's length).
     */
    public function getHoursScheduled($project_id)
    {
        $q = $this->_getQuery();
        $q->addTable('tasks');
        $q->addQuery('SUM(task_duration * task_duration_type)');
        $q->addWhere('task_project = ' . (int) $project_id . " AND task_duration_type = 1 AND task_dynamic <> 1");
        $children_allocated_hours = (float) $q->loadResult();
        //Collect allocated hours based on children with duration type of 'days'
        $q->clear();
        $q->addTable('tasks');
        $q->addQuery(' SUM(task_duration * ' . w2PgetConfig('daily_working_hours') . ')');
        $q->addWhere('task_project = ' . (int) $project_id . " AND task_duration_type <> 1 AND task_dynamic <> 1");
        $children_allocated_days = (float) $q->loadResult();

        /**
         * Sum up the two distinct duration values for the children with
         *   duration type 'hrs' and for those with the duration type 'day'
         */
        return $children_allocated_hours + $children_allocated_days;
    }
    /**
     * Recalculates the project's dynamic tasks from their subtasks, deepest
     * first.
     *
     * @return void
     */
    public function updateDynamics()
    {
        $q = $this->_getQuery();
        $q->addTable('tasks');
        $q->addQuery('task_id, task_path_enumeration, task_duration_type');
        $q->addWhere('task_dynamic = 1');
        $q->addWhere('task_project = ' . (int) $this->task_project);
        $q->addOrder('length(task_path_enumeration) DESC');
        $dynamics = $q->loadList(-1, 'task_id');

        foreach($dynamics as $key => $data) {
            // Paths hold only ids and slashes; keep it that way in the SQL.
            $subtree = $q->quote(preg_replace('#[^0-9/]#', '', (string) $data['task_path_enumeration']) . '/%');

            $q->clear();
            $q->addTable('tasks');
            $q->addQuery('MIN(task_start_date) as min_date');
            $q->addQuery('MAX(task_end_date) as max_date');
            $q->addWhere('task_path_enumeration LIKE ' . $subtree);
            $q->addWhere("task_start_date IS NOT NULL");
            $q->addWhere("task_end_date IS NOT NULL");
            $dates = $q->loadHash();

            $min_date = $dates['min_date'];
            $max_date = $dates['max_date'];

            //Collect allocated hours based on children with duration type of 'hours'
            $q->clear();
            $q->addTable('tasks');
            $q->addQuery('SUM(task_duration * task_duration_type)');
            $q->addWhere('task_path_enumeration LIKE ' . $subtree . " AND task_duration_type = 1 AND task_dynamic <> 1");
            $children_allocated_hours = (float) $q->loadResult();
            //Collect allocated hours based on children with duration type of 'days'
            $q->clear();
            $q->addTable('tasks');
            $q->addQuery(' SUM(task_duration * ' . w2PgetConfig('daily_working_hours') . ')');
            $q->addWhere('task_path_enumeration LIKE ' . $subtree . " AND task_duration_type <> 1 AND task_dynamic <> 1");
            $children_allocated_days = (float) $q->loadResult();

            /**
             * Sum up the two distinct duration values for the children with
             *   duration type 'hrs' and for those with the duration type 'day'
             */
            $children_allocated_total = $children_allocated_hours + $children_allocated_days;
            // kept in hours for the progress below; the total itself is
            // converted to the parent's own unit next
            $children_allocated_in_hours = $children_allocated_total;
            if (1 == $data['task_duration_type']) {
                $children_allocated_total = round($children_allocated_total, 2);
                $duration_type = 1;
            } else {
                $children_allocated_total = round($children_allocated_total / w2PgetConfig('daily_working_hours'), 2);
                $duration_type = 24;
            }

            //Collect the hours worked for non-dynamic tasks
            $q->clear();
            $q->addTable('tasks', 't');
            $q->innerJoin('task_log', 'tl', 't.task_id = tl.task_log_task');
            $q->addQuery('SUM(task_log_hours)');
            $q->addWhere('task_path_enumeration LIKE ' . $subtree . " AND task_dynamic <> 1");
            $children_hours_worked = (float) $q->loadResult();

            //Collect percent complete based on tasks with duration type of 'hours'
            $q->clear();
            $q->addTable('tasks');
            $q->addQuery('SUM(task_percent_complete * task_duration)');
            $q->addWhere('task_path_enumeration LIKE ' . $subtree . " AND task_duration_type = 1 AND task_dynamic <> 1");
            $weighted_hours_worked = (float) $q->loadResult();
            //Collect percent complete based on tasks with duration type of 'days'
            $q->clear();
            $q->addTable('tasks');
            $q->addQuery('SUM(task_percent_complete * task_duration * ' . w2PgetConfig('daily_working_hours') . ')');
            $q->addWhere('task_path_enumeration LIKE ' . $subtree . " AND task_duration_type <> 1 AND task_dynamic <> 1");
            $weighted_hours_worked += (float) $q->loadResult();

            // Both sides in hours: progress weighted by each child's duration
            // in hours, over the children's total hours. (Dividing by the
            // total after it was converted to days made the result
            // daily_working_hours times too large; strict MySQL then refused
            // the whole UPDATE, so the parent's dates and duration never
            // followed its children either.)
            if ($children_allocated_in_hours <= 0) {
                $percent_complete = 0;
            } else {
                $percent_complete = (int) ceil($weighted_hours_worked / $children_allocated_in_hours);
                $percent_complete = max(0, min(100, $percent_complete));
            }

            $q->clear();
            $q->addTable('tasks');
            $q->addUpdate('task_start_date',        $min_date);
            $q->addUpdate('task_end_date',          $max_date);
            $q->addUpdate('task_duration',          $children_allocated_total);
            $q->addUpdate('task_duration_type',     $duration_type);
            $q->addUpdate('task_hours_worked',      $children_hours_worked);
            $q->addUpdate('task_percent_complete',  $percent_complete);
            // TODO: the task_sequence should increment on this update
            $q->addWhere('task_id = ' . (int) $key);
            $q->exec();
        }
        CProject::updateHoursWorked((int) $this->task_project);
    }

    /**
     * Copy the current task
     *
     * @param int $destProject_id ID of the destination project
     * @param int $destTask_id    ID of the destination parent task (-1 keeps the parent)
     *
     * @author handco <handco@users.sourceforge.net>
     *
     * @return object The new record object or null if error
     */
    public function copy($destProject_id = 0, $destTask_id = -1)
    {
        $newObj = $this->duplicate();

        // Copy this task to another project if it's specified
        if ($destProject_id != 0) {
            $newObj->task_project = $destProject_id;
        }

        if ($destTask_id == 0) {
            $newObj->task_parent = $newObj->task_id;
        } else
        if ($destTask_id > 0) {
            $newObj->task_parent = $destTask_id;
        }

        if ($newObj->task_parent == $this->task_id) {
            $newObj->task_parent = '';
        }
        $newObj->store($this->_AppUI);
        $this->copyAssignedUsers($newObj->task_id);

        return $newObj;
    }

// end of copy()

    /**
     * Copies the task's assignees to another task.
     *
     * @return void
     */
    public function copyAssignedUsers($destTask_id)
    {

        $q = $this->_getQuery();
        $q->addQuery('user_id, user_type, task_id, perc_assignment, user_task_priority');
        $q->addTable('user_tasks', 'ut');
        $q->addWhere('ut.task_id = ' . (int) $this->task_id);
        $user_tasks = $q->loadList();
        $q->clear();
        foreach ($user_tasks as $user_task) {
            $q->addReplace('user_id', $user_task['user_id']);
            $q->addReplace('user_type', $user_task['user_type']);
            $q->addReplace('task_id', $destTask_id);
            $q->addReplace('perc_assignment', $user_task['perc_assignment']);
            $q->addReplace('user_task_priority', $user_task['user_task_priority']);
            $q->addTable('user_tasks', 'ut');
            $q->exec();
        }
    }

    /**
     * Copies the task and its subtasks, all the way down; returns the copy.
     *
     * @param int $destProject_id
     * @param int $destTask_id
     */
    public function deepCopy($destProject_id = 0, $destTask_id = 0)
    {
        $children = $this->getChildren();
        $newObj = $this->copy($destProject_id, $destTask_id);
        $new_id = $newObj->task_id;
        if (!empty($children)) {
            $tempTask = new CTask();
            $tempTask->overrideDatabase($this->_query);
            foreach ($children as $child) {
                $tempTask->load($child);
                $tempTask->htmlDecode();
                $newChild = $tempTask->deepCopy($destProject_id, $new_id);
                $newChild->store();
            }
        }

        return $newObj;
    }

    /** {@inheritDoc} */
    public function bind($hash, $prefix = null, $checkSlashes = true, $bindAll = false)
    {
        parent::bind($hash, $prefix, $checkSlashes, $bindAll);

        if ($this->task_start_date != '' && $this->task_start_date != '0000-00-00 00:00:00') {
            $this->task_start_date = $this->_AppUI->convertToSystemTZ($this->task_start_date);
        }
        if ($this->task_end_date != '' && $this->task_end_date != '0000-00-00 00:00:00') {
            $this->task_end_date = $this->_AppUI->convertToSystemTZ($this->task_end_date);
        }

        return true;
    }

    /**
     * The task's budget, category => amount.
     */
    public function getBudget()
    {
        $q = $this->_getQuery();
        $q->addQuery('budget_category, budget_amount');
        $q->addTable('budgets_assigned');
        $q->addWhere('budget_task =' . (int) $this->task_id);

        return $q->loadHashList('budget_category');
    }

    /**
     * Replaces the task's budget with category => amount.
     *
     * @param array $budgets
     *
     * @return bool
     */
    public function storeBudget(array $budgets)
    {
        $q = $this->_getQuery();
        $q->setDelete('budgets_assigned');
        $q->addWhere('budget_task =' . (int) $this->task_id);
        $q->exec();

        $q->clear();
        foreach ($budgets as $category => $amount) {
            $q->addTable('budgets_assigned');
            $q->addInsert('budget_task', $this->task_id);
            $q->addInsert('budget_category', $category);
            $q->addInsert('budget_amount', $amount);
            $q->exec();
            $q->clear();
        }

        return true;
    }

    /**
     * Saves the task, filling in missing dates; returns whether it saved.
     *
     * @todo Parent store could be partially used
     */
    public function store($unused = null)
    {
        $stored = false;

        if ($this->task_start_date == '') {
            $this->task_start_date = date('Y-m-d H:i:s');
        }
        if ($this->task_end_date == '') {
            $this->task_end_date = date('Y-m-d H:i:s');
        }

        // Creates, and edits the user may not make, go straight to
        // parent::store(): it checks the right first and says why it refused,
        // and its error and failure code are kept as they are (#478).
        if (0 == (int) $this->{$this->_tbl_key} || !$this->canEdit()) {
            return parent::store();
        }

        // Load and globalize the old, not yet updated task object
        // e.g. we need some info later to calculate the shifting time for depending tasks
        // see function update_dep_dates
        global $oTsk;
        $oTsk = new CTask();
        $oTsk->overrideDatabase($this->_query);
        $oTsk->load($this->task_id);

        if (!parent::store()) {
            return false;
        }
        $stored = true;

        // if task_status changed, then update subtasks (written directly,
        // so the task itself does not need saving again)
        if ($this->task_status != $oTsk->task_status) {
            $this->updateSubTasksStatus($this->task_status);
        }

        return $stored;
    }

    /** {@inheritDoc} */
    protected function hook_preCreate()
    {
        $q = $this->_getQuery();
        $this->task_created = $q->dbfnNowWithTZ();
        $this->task_path_enumeration = -1;

        return parent::hook_preCreate();
    }

    /** {@inheritDoc} */
    protected function hook_preDelete()
    {
        $this->_project_id = $this->task_project;

        return parent::hook_preDelete();
    }

    /** {@inheritDoc} */
    protected function hook_postCreate()
    {
        if ($this->task_parent) {
            // importing tasks do not update dynamics
            $this->importing_tasks = true;
        }
        
        return parent::hook_postCreate();
    }
    /** {@inheritDoc} */
    protected function hook_preStore()
    {
        $this->importing_tasks = false;

        $this->w2PTrimAll();

        $q = $this->_getQuery();
        $this->task_updated = $q->dbfnNowWithTZ();
        $this->task_percent_complete = (int) $this->task_percent_complete;

        $this->task_owner = (int) $this->task_owner ? $this->task_owner : $this->_AppUI->user_id;
        $this->task_creator = (int) $this->task_creator ? $this->task_creator : $this->_AppUI->user_id;

        $this->task_contacts = is_array($this->task_contacts) ? $this->task_contacts : explode(',', (string) $this->task_contacts);

        // ensure changes to checkboxes are honoured
        $this->task_milestone = (int) $this->task_milestone;
        $this->task_dynamic = (int) $this->task_dynamic;
        $this->task_notify = (int) $this->task_notify;

        $this->task_duration = ($this->task_milestone) ? 0 : $this->task_duration;
        $this->task_duration_type = (int) $this->task_duration_type ? $this->task_duration_type : 1;
        $this->task_priority = (int) $this->task_priority ? $this->task_priority : 0;

        return parent::hook_preStore();
    }

    /** {@inheritDoc} */
    protected function hook_postStore()
    {
         // TODO $oTsk is a global set by store() and is the task before update.
         // Using it here as a global is probably a bad idea, but the only way until the old task is stored somewhere
         // else than a global variable...
        global $oTsk;
        $q = $this->_query;
        /*
         * TODO: I don't like that we have to run an update immediately after the store
         *   but I don't have a better solution at the moment.
         *                                      ~ caseydk 2012 Aug 04
         */
        if (!$this->task_parent) {
            $q->addTable('tasks');
            $q->addUpdate('task_parent', $this->task_id);
            $q->addUpdate('task_updated', "'" . $q->dbfnNowWithTZ() . "'", false, true);
            $q->addWhere('task_id = ' . (int) $this->task_id);
            $q->exec();
            $q->clear();
        }

        // update dependencies
        if (!empty($this->task_id)) {
            $this->updateDependencies($this->getDependencies(), $this->task_parent);
        }
        $this->pushDependencies($this->task_id, $this->task_end_date);

        //split out related departments and store them seperatly.
        $q->setDelete('task_departments');
        $q->addWhere('task_id=' . (int) $this->task_id);
        $q->exec();
        $q->clear();
        if (!empty($this->task_departments)) {
            $departments = explode(',', $this->task_departments);
            foreach ($departments as $department) {
                $q->addTable('task_departments');
                $q->addInsert('task_id', $this->task_id);
                $q->addInsert('department_id', $department);
                $q->exec();
                $q->clear();
            }
        }

        //split out related contacts and store them seperatly.
        $q->setDelete('task_contacts');
        $q->addWhere('task_id=' . (int) $this->task_id);

        $q->exec();
        $q->clear();
        if ($this->task_contacts && is_array($this->task_contacts)) {
            foreach ($this->task_contacts as $contact) {
                if ($contact) {
                    $q->addTable('task_contacts');
                    $q->addInsert('task_id', $this->task_id);
                    $q->addInsert('contact_id', $contact);
                    $q->exec();
                    $q->clear();
                }
            }
        }

        // if is child update parent task
        if ($this->task_parent != $this->task_id) {
            if (!$this->importing_tasks) {
                $this->updateDynamics();
            }

            if (!is_null($oTsk)) {
                if ($oTsk->task_parent != $this->task_parent) {
                    $old_parent = new CTask();
                    $old_parent->overrideDatabase($this->_query);
                    $old_parent->load($oTsk->task_parent);
                    $old_parent->updateDynamics();
                }
            }
        }

        $this->_updatePathEnumeration();
        $this->updateDynamics();

        $last_task_data = $this->getLastTaskData($this->task_project);
        CProject::updateTaskCache(
            $this->task_project,
            $this->task_id,
            $last_task_data['last_date'],
            $this->getTaskCount($this->task_project)
        );
		$this->addReminder();

        return parent::hook_postStore();
    }

    /** {@inheritDoc} */
    protected function hook_postDelete()
    {
        $this->task_id = $this->_old_key;
        $this->task_project = $this->_project_id;
        $this->updateDynamics();

        $last_task_data = $this->getLastTaskData($this->_project_id);
        CProject::updateTaskCache(
            $this->_project_id, $last_task_data['task_id'], $last_task_data['last_date'], $this->getTaskCount($this->_project_id));

        return parent::hook_postDelete();
    }

    /**
     * Sets the task's path (its ancestors' ids) and moves its subtasks' paths
     * with it.
     *
     * @return void
     */
    protected function _updatePathEnumeration()
    {
        $q = $this->_getQuery();

        // The current path, so the subtree can be moved along with this task.
        $q->addQuery('task_path_enumeration');
        $q->addTable('tasks');
        $q->addWhere('task_id = ' . (int) $this->task_id);
        $old_path = (string) $q->loadResult();
        $q->clear();

        if (0 == (int) $this->task_parent || $this->task_id == $this->task_parent) {
            $path = $this->task_id;
        } else {
            $q->addQuery('task_path_enumeration');
            $q->addTable('tasks');
            $q->addWhere('task_id = ' . (int) $this->task_parent);
            $parent = $q->loadResult();
            $path = $parent . '/' . $this->task_id;
        }
        $q->clear();

        $q->addTable('tasks');
        $q->addUpdate('task_path_enumeration', $path);
        $q->addUpdate('task_updated', "'" . $q->dbfnNowWithTZ() . "'", false, true);
        $q->addWhere('task_id = ' . (int) $this->task_id);
        $q->exec();
        $q->clear();

        // When the task moved to another parent, its subtasks keep the old
        // path prefix, so updateDynamics() (which finds subtasks by path)
        // rolled them up into the old parent instead of the new one. Replace
        // the prefix for the whole subtree. Paths contain only ids and slashes.
        // Fix from Klaus Buecher (opto), 50794bd5, done here in one query.
        $path = (string) $path;
        if ('' != $old_path && $old_path !== $path
                && preg_match('#^[0-9/]+$#', $old_path) && preg_match('#^[0-9/]+$#', $path)) {
            $q->addTable('tasks');
            $q->addUpdate('task_path_enumeration',
                'CONCAT(' . $q->quote($path) . ', SUBSTRING(task_path_enumeration, ' . (strlen($old_path) + 1) . '))', false, true);
            $q->addWhere('task_path_enumeration LIKE ' . $q->quote($old_path . '/%'));
            $q->exec();
            $q->clear();
        }
    }

    /** {@inheritDoc} */
    protected function hook_postUpdate()
    {
        $q = $this->_query;
        /*
         * TODO: I don't like that we have to run an update immediately after the store
         *   but I don't have a better solution at the moment.
         *                                      ~ caseydk 2012 Aug 04
         */
        $q->addTable('tasks');
        $q->addUpdate('task_sequence', "task_sequence+1", false, true);
        $q->addUpdate('task_updated', "'" . $q->dbfnNowWithTZ() . "'", false, true);
        $q->addWhere('task_id = ' . (int) $this->task_id);
        $q->exec();

        return parent::hook_postUpdate();
    }

    /**
     * Creates or updates the task that stands for a subproject in its parent
     * project.
     *
     * @param w2p_Core_CAppUI $AppUI
     * @param CProject $project_id
     *
     * The point of this function is to create/update a task to represent a
     *   subproject.
     *
     * @return void
     */
    public static function storeTokenTask(w2p_Core_CAppUI $AppUI, $project_id)
    {
        $subProject = new CProject();
//TODO: We need to convert this from static to use ->overrideDatabase() for testing.
        $subProject->load($project_id);

        if ($subProject->project_parent > 0 && ($subProject->project_id != $subProject->project_parent)) {
            $q = new w2p_Database_Query();
            $q->addTable('tasks');
            $q->addQuery('MIN(task_start_date) AS min_task_start_date');
            $q->addQuery('MAX(task_end_date) AS max_task_end_date');
            $q->addWhere('task_project = ' . (int) $subProject->project_id);
            $q->addWhere('task_status <> -1');
            $projectDates = $q->loadList();

            $q->clear();
            $q->addTable('tasks');
            $q->addQuery('task_id');
            $q->addWhere('task_represents_project = ' . (int) $subProject->project_id);
            $task_id = (int) $q->loadResult();

            $task = new CTask();
//TODO: We need to convert this from static to use ->overrideDatabase() for testing.
            if ($task_id) {
                $task->load($task_id);
            } else {
                $task->task_description = $task->task_name;
                $task->task_priority = $subProject->project_priority;
                $task->task_project = $subProject->project_parent;
                $task->task_represents_project = $subProject->project_id;
                $task->task_owner = $AppUI->user_id;
            }
            $task->task_name = $AppUI->_('Subproject') . ': ' . $subProject->project_name;
            $task->task_duration_type = 1;
            $task->task_duration = $subProject->project_scheduled_hours;
            // A subproject with no tasks yet has no task dates: use its own
            // start and end dates (the start date when it has no end date).
            $start = $projectDates[0]['min_task_start_date'] ?? null;
            $end = $projectDates[0]['max_task_end_date'] ?? null;
            if (empty($start)) {
                $start = $subProject->project_start_date;
            }
            if (empty($end)) {
                $end = !empty($subProject->project_end_date) ? $subProject->project_end_date : $start;
            }
            $task->task_start_date = $start;
            $task->task_end_date = $end;
            $task->task_percent_complete = $subProject->project_percent_complete;
            $task->store();
            //TODO: we should do something with this store result?
        }
    }

    /**
     * Deletes the task and its subtasks, with their assignments,
     * dependencies, contacts and resources.
     *
     * @todo Parent store could be partially used
     * @todo Can't delete a task with children
     */
    public function delete($unused = null)
    {
        $result = false;
        $this->clearErrors();

        $taskclass = get_class($this);

        if ($this->canDelete()) {
            //load it before deleting it because we need info on it to update the parents later on
            $this->load($this->task_id);

            $task = new $taskclass();
            $task->overrideDatabase($this->_query);

            // delete children
            $childrenlist = $this->getChildren();
            foreach ($childrenlist as $child) {
                $task->task_id = $child;
                $task->delete($this->_AppUI);
            }

            // array_merge, not +: with numeric keys + kept the first child in
            // place of this task, so a parent's own rows were never deleted
            $taskList = array_map('intval', array_merge($childrenlist, array($this->task_id)));
            $implodedTaskList = implode(',', $taskList);

            $q = $this->_getQuery();
            // delete linked user tasks
            $q->setDelete('user_tasks');
            $q->addWhereIn('task_id', $taskList);
            if (!($q->exec())) {
                $this->_error['delete-user-assignments'] = (new w2p_Database_Connection($GLOBALS['db']))->failureDescription('user_tasks', (int) $this->task_id);
                return false;
            }
            $q->clear();

            // delete affiliated task_dependencies
            $q->setDelete('task_dependencies');
            $q->addWhere('dependencies_task_id IN (' . $implodedTaskList . ') OR
                dependencies_req_task_id IN (' . $implodedTaskList . ')');
            if (!$q->exec()) {
                $this->_error['delete-dependencies'] = (new w2p_Database_Connection($GLOBALS['db']))->failureDescription('task_dependencies', (int) $this->task_id);
                return false;
            }
            $q->clear();

            // delete affiliated contacts
            $q->setDelete('task_contacts');
            $q->addWhere('task_id = ' . (int) $this->task_id);
            if (!$q->exec()) {
                $this->_error['delete-contacts'] = (new w2p_Database_Connection($GLOBALS['db']))->failureDescription('task_contacts', (int) $this->task_id);
                return false;
            }
            $q->clear();

            // delete the task's resource assignments (Other resources tab);
            // the table only exists while the resources module is installed
            if (array_key_exists('resources', $this->_AppUI->getInstalledModules())) {
                $q->setDelete('resource_tasks');
                $q->addWhereIn('task_id', $taskList);
                if (!$q->exec()) {
                    $this->_error['delete-resources'] = (new w2p_Database_Connection($GLOBALS['db']))->failureDescription('resource_tasks', (int) $this->task_id);
                    return false;
                }
                $q->clear();
            }

            $result = parent::delete();
        }

        return $result;
    }

    /**
     * Retrieve tasks with latest task_end_dates within given project
     *
     * @param int $project_id
     *
     * @return array<mixed>|false List of criticalTasks
     */
    public function getLastTaskData($project_id)
    {

        $q = $this->_getQuery();
        $q->clear();
        $q->addQuery('task_id, task_end_date as last_date');
        $q->addTable('tasks');
        $q->addWhere('task_dynamic <> 1');
        $q->addWhere('task_project = ' . (int) $project_id);
        $q->setLimit(1);

        return $q->loadHash();
    }

    /**
     * Removes the tasks this task depends on.
     *
     * @return void
     */
    public function removeDependencies()
    {

        $q = $this->_getQuery();
        // delete all current entries
        $q->setDelete('task_dependencies');
        $q->addWhere('dependencies_task_id=' . (int) $this->task_id);
        $q->exec();
        $q->clear();
	}

    /**
     * Replaces the tasks this task depends on with the comma-separated ids
     * (leaving out its parent).
     *
     * @param int $parent_id
     *
     * @return void
     */
    public function updateDependencies($cslist, $parent_id = 0)
    {

        $this->removeDependencies();

        // process dependencies
        $tarr = explode(',', $cslist);
        $tarr = array_flip($tarr);
        unset($tarr[$parent_id]);

        $q = $this->_getQuery();
        foreach ($tarr as $task_id => $notUsed) {
            if ((int) $task_id) {
                $q->addTable('task_dependencies');
                $q->addReplace('dependencies_task_id', $this->task_id);
                $q->addReplace('dependencies_req_task_id', $task_id);
                $q->exec();
                $q->clear();
            }
        }
    }

    /**
     * This function is run immediately after a Task is stored. It uses that Task's
     *    end date and checks for dependent tasks beginning before that date.
     * If there are any dependencies that match those criteria, it updates those
     *    and recurses.
     * If not, it returns.
     *
     * @param int $task_id
     * @param mixed $lastEndDate
     *
     * @return void
     */
    public function pushDependencies($task_id, $lastEndDate)
    {
        $task_end_int = strtotime($lastEndDate);

        $dependent_tasks = $this->getDependentTaskList($task_id);

        foreach($dependent_tasks as $_task_id => $_task_data) {
            $task_start_int = strtotime($_task_data['task_start_date']);

            if ($task_start_int >= $task_end_int) {
                /**
                 * Remember, this continue just means 'skip this iteration and
                 *   go to the next one.' In this case, we're skipping the
                 *   iteration because either the dependent task's start date is
                 *   already at or after the end date we have.
                 */
                continue;
            }

            $nsd = new w2p_Utilities_Date($lastEndDate);

            $osd = new w2p_Utilities_Date($_task_data['task_start_date']);

            $ned = new w2p_Utilities_Date($_task_data['task_end_date']);
            $dur=-$ned->calcDuration($osd);
            $ned->copy($nsd);
            $ned->addDuration($dur,1);

            $new_start_date = $nsd->format(FMT_DATETIME_MYSQL);
            $new_end_date = $ned->format(FMT_DATETIME_MYSQL);

            $q = $this->_getQuery();
            $q->addTable('tasks');
            $q->addUpdate('task_start_date', $new_start_date);
            $q->addUpdate('task_end_date', $new_end_date);
            $q->addUpdate('task_updated', "'" . $q->dbfnNowWithTZ() . "'", false, true);
            $q->addWhere('task_dynamic > 1 AND task_id = ' . (int) $_task_id);
            $q->exec();
            
            $this->pushDependencies($_task_id, $new_end_date);
        }
    }

    /**
     * 		  Retrieve the tasks dependencies
     *
     * 		  @author handco		   <handco@users.sourceforge.net>
     * 		  @return string		   comma delimited list of tasks id's
     * */
    public function getDependencies()
    {
        // Call the static method for this object
        $result = $this->staticGetDependencies($this->task_id);
        return $result;
    }

// end of getDependencies ()

    /**
     * 		  Retrieve the tasks dependencies
     *
     * 		  @param int $taskId		   ID of the task we want dependencies
     *
     * 		  @author handco		   <handco@users.sourceforge.net>
     *
     * 		  @return string		   comma delimited list of tasks id's
     * */
    public function staticGetDependencies($taskId)
    {

        $q = $this->_getQuery();
        if (empty($taskId)) {
            return '';
        }
        $q->clear();
        $q->addTable('task_dependencies', 'td');
        $q->addQuery('dependencies_req_task_id');
        $q->addWhere('td.dependencies_task_id = ' . (int) $taskId);
        $list = $q->loadColumn();
        $q->clear();
        $result = $list ? implode(',', $list) : '';

        return $result;
    }

// end of staticGetDependencies ()

    /**
     * E-mails the task's owner that it was added or updated; returns an empty
     * string.
     *
     * @return string
     */
    public function notifyOwner()
    {
        $project = new CProject();
        $projname = $project->load($this->task_project) ? $project->project_name : '';

        // c = creator
        // a = assignee
        // o = owner
        $q = $this->_getQuery();
        $q->addTable('tasks', 't');
        $q->leftJoin('user_tasks', 'u', 'u.task_id = t.task_id');

        $q->leftJoin('users', 'o', 'o.user_id = t.task_owner');
        $q->leftJoin('contacts', 'oc', 'oc.contact_id = o.user_contact');
        $q->addQuery('oc.contact_id as owner_contact_id');

        $q->leftJoin('users', 'c', 'c.user_id = t.task_creator');
        $q->leftJoin('contacts', 'cc', 'cc.contact_id = c.user_contact');
        $q->addQuery('cc.contact_id as creator_contact_id');

        $q->leftJoin('users', 'a', 'a.user_id = u.user_id');
        $q->leftJoin('contacts', 'ac', 'ac.contact_id = a.user_contact');
        $q->addQuery('ac.contact_id as assignee_contact_id');

        $q->addQuery('t.task_id, oc.contact_email as owner_email');
        $q->addWhere(' t.task_id = ' . (int) $this->task_id);
        $users = $q->loadList();
        $q->clear();

        if (count($users)) {
            $emailManager = new w2p_Output_EmailManager($this->_AppUI);
            $body = $emailManager->getTaskNotifyOwner($this);

            $mail = new w2p_Utilities_Mail();
            $mail->To($users[0]['owner_email'], true);
            $mail->Subject($projname . '::' . $this->task_name . ' ' . $this->_AppUI->_($this->notifyAction(), UI_OUTPUT_RAW));
            $mail->Body($body, isset($GLOBALS['locale_char_set']) ? $GLOBALS['locale_char_set'] : '');
            $mail->Send();
        }

        return '';
    }

    /**
     * The word for what happened to the task in a notice's subject: "added"
     * right after store() created it, "updated" otherwise.
     *
     * @return string
     */
    protected function notifyAction()
    {
        return ('Create' === $this->_event) ? 'added' : 'updated';
    }

    /**
     * E-mails the task's assignees; $comment is added to the message.
     *
     * @param string $comment
     *
     * @return string
     */
    public function notify($comment = '')
    {
		$project = new CProject();
		$project->load($this->task_project);
        $projname = $project->project_name;

        // c = creator
        // a = assignee
        // o = owner
        $q = $this->_getQuery();
        $q->addTable('tasks', 't');
        $q->leftJoin('user_tasks', 'u', 'u.task_id = t.task_id');

        $q->leftJoin('users', 'o', 'o.user_id = t.task_owner');
        $q->leftJoin('contacts', 'oc', 'oc.contact_id = o.user_contact');
        $q->addQuery('oc.contact_id as owner_contact_id');

        $q->leftJoin('users', 'c', 'c.user_id = t.task_creator');
        $q->leftJoin('contacts', 'cc', 'cc.contact_id = c.user_contact');
        $q->addQuery('cc.contact_id as creator_contact_id');

        $q->leftJoin('users', 'a', 'a.user_id = u.user_id');
        $q->leftJoin('contacts', 'ac', 'ac.contact_id = a.user_contact');
        $q->addQuery('ac.contact_id as assignee_contact_id');

        $q->addQuery('t.task_id, cc.contact_email as creator_email, cc.contact_display_name as creator_name,
            cc.contact_first_name as creator_first_name, cc.contact_last_name as creator_last_name,
            oc.contact_email as owner_email, oc.contact_display_name as owner_name,
            oc.contact_first_name as owner_first_name, oc.contact_last_name as owner_last_name,
            a.user_id as assignee_id, ac.contact_email as assignee_email');
        $q->addWhere(' t.task_id = ' . (int) $this->task_id);
        $users = $q->loadList();
        $q->clear();

        $mail_owner = $this->_AppUI->getPref('MAILALL');

        foreach ($users as $row) {
            if ($mail_owner || $row['assignee_id'] != $this->_AppUI->user_id) {
                $emailManager = new w2p_Output_EmailManager($this->_AppUI);
                $body = $emailManager->getTaskNotify($this, $row, $projname, $comment);

                $mail = new w2p_Utilities_Mail();
                $mail->To($row['assignee_email'], true);
                $mail->Subject($projname . '::' . $this->task_name . ' ' . $this->_AppUI->_($this->notifyAction(), UI_OUTPUT_RAW));
                $mail->Body($body, (isset($GLOBALS['locale_char_set']) ? $GLOBALS['locale_char_set'] : ''));
                $mail->Send();
            }
        }
        return '';
    }

    /**
     * The contact ids in a comma-separated list, such as the task log form's
     * email_others: positive integers only, each once. Anything else in the
     * list is dropped, so the result is safe to put in an SQL IN ().
     *
     * @param mixed $list
     *
     * @return int[]
     */
    public static function contactIdList($list)
    {
        $ids = array();
        foreach (explode(',', (string) $list) as $piece) {
            $piece = trim($piece);
            if (ctype_digit($piece) && (int) $piece > 0) {
                $ids[(int) $piece] = (int) $piece;
            }
        }

        return array_values($ids);
    }

    /**
     * Email the task log to assignees, task contacts, project contacts, and others
     * based upon the information supplied by the user.
     *
     * @return bool
     */
    public function email_log(&$log, $assignees, $task_contacts, $project_contacts, $others, $extras, $specific_user = 0)
    {
        $mail_recipients = array();
        $q = $this->_getQuery();
        if ((int) $this->task_id > 0 && (int) $this->task_project > 0) {
            if ('on' == $assignees) {
                $q->addTable('user_tasks', 'ut');
                $q->leftJoin('users', 'ua', 'ua.user_id = ut.user_id');
                $q->leftJoin('contacts', 'c', 'c.contact_id = ua.user_contact');
                $q->addQuery('c.contact_email, c.contact_display_name as contact_name');
                $q->addWhere('ut.task_id = ' . (int) $this->task_id);
                if (!$this->_AppUI->getPref('MAILALL')) {
                    $q->addWhere('ua.user_id <>' . (int) $this->_AppUI->user_id);
                }
                $mail_recipients += $q->loadHashList();
                $q->clear();
            }
            if ('on' == $task_contacts) {
                $q->addTable('task_contacts', 'tc');
                $q->leftJoin('contacts', 'c', 'c.contact_id = tc.contact_id');
                $q->addQuery('c.contact_email, c.contact_display_name as contact_name');
                $q->addWhere('tc.task_id = ' . (int) $this->task_id);
                $mail_recipients += $q->loadHashList();
                $q->clear();


            }
            if ('on' == $project_contacts) {
                $q->addTable('project_contacts', 'pc');
                $q->leftJoin('contacts', 'c', 'c.contact_id = pc.contact_id');
                $q->addQuery('c.contact_email, c.contact_display_name as contact_name');
                $q->addWhere('pc.project_id = ' . (int) $this->task_project);

                $mail_recipients += $q->loadHashList();
                $q->clear();
            }
            // Contact ids only: the posted list went into the SQL as typed.
            $otherIds = self::contactIdList($others);
            if (count($otherIds)) {
                $q->addTable('contacts', 'c');
                $q->addQuery('c.contact_email, c.contact_display_name as contact_name');
                $q->addWhere('c.contact_id IN (' . implode(',', array_map('intval', $otherIds)) . ')');
                $otherContacts = $q->loadList();
                $q->clear();

                foreach ($otherContacts as $myContact) {
                    $mail_recipients[$myContact['contact_email']] = $myContact['contact_name'];
                }
            }
            if (isset($extras) && $extras) {
                // Search for semi-colons, commas or spaces and allow any to be separators
                $extra_list = preg_split('/[\s,;]+/', $extras) ?: array();
                foreach ($extra_list as $email) {
                    if ($email && !isset($mail_recipients[$email])) {
                        $mail_recipients[$email] = trim($email);
                    }
                }
            }
            $q->clear(); // Reset to the default state.
            // If this should be sent to a specific user, add their contact details here
            if ((int) $specific_user) {
                $q->addTable('users', 'u');
                $q->leftJoin('contacts', 'c', 'c.contact_id = u.user_contact');
                $q->addQuery('c.contact_email, c.contact_display_name as contact_name');
                $q->addWhere('u.user_id = ' . (int) $specific_user);
                $su_list = $q->loadList();

                foreach ($su_list as $su_contact) {
                    $mail_recipients[$su_contact['contact_email']] = $su_contact['contact_name'];
                }
            }

            if (count($mail_recipients) == 0) {
                return false;
            }

            // Build the email and send it out.
            $char_set = isset($this->_locale_char_set) ? $this->_locale_char_set : '';

            // Grab the subject from user preferences
            $prefix = $this->_AppUI->getPref('TASKLOGSUBJ');

            $emailManager = new w2p_Output_EmailManager($this->_AppUI);
            $body = $emailManager->getTaskEmailLog($this, $log);

            $mail = new w2p_Utilities_Mail();
            $mail->Subject($prefix . ' ' . $log->task_log_name);
            $mail->Body($body, $char_set);

            $recipient_list = '';
            $toList = array();

            foreach ($mail_recipients as $email => $name) {
                $toList[$email] = $email;
                $recipient_list .= $email . ' (' . $name . ")\n";
            }

            $sendToList = array_keys($mail_recipients);
            $mail->SendSeparatelyTo($sendToList);

            // Now update the log
            $save_email = $this->_AppUI->getPref('TASKLOGNOTE');
            if ($save_email) {
//TODO: This is where #38 - http://bugs.web2project.net/view.php?id=38 - should be applied if a change is necessary.
                $log->task_log_description .= "\n" . 'Emailed ' . date('l F j, Y H:i:s') . ' GMT to:' . "\n" . $recipient_list;
                return true;
            }
        }

        return false; // No update needed.
    }

    /**
     * The tasks that run during a period, for the calendars.
     *
     * @param Date     $start_date Start date of the period
     * @param Date     $end_date   End date of the period
     * @param int      $company_id The target company
     * @param int|null $user_id    Only tasks this user is assigned to
     *
     * WARNING: This is actually called staticly so $this is not available.
     *
     * @return array
     */
    public static function getTasksForPeriod($start_date, $end_date, $company_id = 0, $user_id = null)
    {
        /** @var w2p_Core_CAppUI $AppUI */
        global $AppUI;
        $q = new w2p_Database_Query();

        // convert to default db time stamp
        $db_start = $start_date->format(FMT_DATETIME_MYSQL);
        $db_end = $end_date->format(FMT_DATETIME_MYSQL);

        // Allow for possible passing of user_id 0 to stop user filtering
        if (!isset($user_id)) {
            $user_id = $AppUI->user_id;
        }

        // check permissions on projects
        $proj = new CProject();
        $task_filter_where = $proj->getAllowedSQL($AppUI->user_id, 't.task_project');
        // exclude read denied projects
        $deny = $proj->getDeniedRecords($AppUI->user_id);
        // check permissions on tasks
        $obj = new CTask();
        $allow = $obj->getAllowedSQL($AppUI->user_id, 't.task_id');

        $q->addTable('tasks', 't');
        if ($user_id) {
            $q->innerJoin('user_tasks', 'ut', 't.task_id=ut.task_id');
            $q->addWhere('ut.user_id = ' . (int) $user_id);
        }
        $q->innerJoin('projects', 'projects', 't.task_project = projects.project_id');
        $q->innerJoin('companies', 'companies', 'projects.project_company = companies.company_id');
        $q->leftJoin('project_departments', '', 'projects.project_id = project_departments.project_id');
        $q->leftJoin('departments', '', 'departments.dept_id = project_departments.department_id');

        $q->addQuery('DISTINCT t.task_id, t.task_name, t.task_start_date, t.task_end_date, t.task_duration' . ', t.task_duration_type, projects.project_color_identifier AS color, projects.project_name, t.task_milestone, task_description, task_type, company_name, task_access, task_owner');
        $q->addWhere('task_status > -1' . ' AND (task_start_date <= ' . $q->quote($db_end) . ' AND (task_end_date >= ' . $q->quote($db_start) . ' OR task_end_date IS NULL))');
        $q->addWhere('project_active = 1');
        if (($template_status = w2PgetConfig('template_projects_status_id')) != '') {
            $q->addWhere('project_status <> ' . (int) $template_status);
        }
        if ($company_id) {
            $q->addWhere('projects.project_company = ' . (int) $company_id);
        }
        if (count($task_filter_where) > 0) {
            $q->addWhere('(' . implode(' AND ', $task_filter_where) . ')');
        }
        if (count($deny) > 0) {
            $q->addWhere('(t.task_project NOT IN (' . implode(', ', array_map('intval', $deny)) . '))');
        }
        if (count($allow) > 0) {
            $q->addWhere('(' . implode(' AND ', $allow) . ')');
        }
        $q->addOrder('t.task_start_date');

        // assemble query
        $tasks = $q->loadList(-1, 'task_id');

        // check tasks access
        $result = array();
        foreach ($tasks as $key => $row) {
//we have everything already loaded in $row.
//we only need to populate those fields of $obj that are used in canAccess
			$obj->task_id=$row['task_id'];
			$obj->task_access=$row['task_access'];
			$obj->task_owner=$row['task_owner'];
            $canAccess = $obj->canAccess(0,false);
            if (!$canAccess) {
                continue;
            }
            $result[$key] = $row;
        }
        // execute and return
        return $result;
    }

    /**
     * A task can be added to a project by a user who may add tasks and may
     * see that project: the rule the task add/edit page applies. Every
     * handler that stores a new task goes through this, not only that page
     * (GHSA-48ww-5h48-vwx9). Before a project is chosen (the blank add page)
     * only the Tasks permission applies; isValid() refuses a task without one.
     *
     * @return bool
     */
    public function canCreate()
    {
        $project_id = is_numeric($this->task_project) ? (int) $this->task_project : 0;

        return parent::canCreate() && (0 == $project_id || $this->canUseProject($project_id));
    }

    /**
     * Edit permission on this task (which covers its project), and, when a
     * save moves it to another project, the right to add a task there.
     * bind() takes task_project from the request, so the project is compared
     * with the stored one.
     *
     * @return bool
     */
    public function canEdit()
    {
        if (!parent::canEdit()) {
            return false;
        }

        $task_id = (int) $this->task_id;
        $project_id = is_numeric($this->task_project) ? (int) $this->task_project : 0;
        if ($task_id && $project_id) {
            $q = $this->_getQuery();
            $q->addTable('tasks');
            $q->addQuery('task_project');
            $q->addWhere('task_id = ' . (int) $task_id);
            $stored = $q->loadResult();
            $q->clear();
            $stored_project = is_numeric($stored) ? (int) $stored : 0;
            if ($stored_project && $stored_project != $project_id) {
                return parent::canCreate() && $this->canUseProject($project_id);
            }
        }

        return true;
    }

    /**
     * Whether the current user may see the project, which the task pages
     * require before a task is added to it or moved into it.
     *
     * @param int $project_id
     *
     * @return bool
     */
    protected function canUseProject($project_id)
    {
        $perms = $this->_perms;
        if ($project_id <= 0 || !is_object($perms) || !method_exists($perms, 'checkModuleItem')) {
            return false;
        }

        return (bool) $perms->checkModuleItem('projects', 'view', $project_id);
    }

    /** {@inheritDoc} */
    public function canAccess($user_id = 0, $task_data_not_loaded=true)
    {
        // Let's see if this user has admin privileges
        if (canView('system')) {
            return true;
        }

        if ($task_data_not_loaded) { $this->load($this->task_id); }
        $user_id = ($user_id) ? $user_id : $this->_AppUI->user_id;
        // If the user is the task owner, they can always see it.
        if ($this->task_owner == $user_id) { return true; }

        $access = false;

        switch ($this->task_access) {
            case self::ACCESS_PUBLIC:
                $access = true;
                break;
            case self::ACCESS_PROTECTED:
                $q = $this->_getQuery();
                $q->addTable('users');
                $q->addQuery('user_company');
                $q->addWhere('user_id=' . (int) $user_id . ' OR user_id=' . (int) $this->task_owner);
                $user_owner_companies = $q->loadColumn();
                $q->clear();
                $company_match = true;
                foreach ($user_owner_companies as $current_company) {
                    $company_match = $company_match && ((!(isset($last_company))) || $last_company == $current_company);
                    $last_company = $current_company;
                }
                // This drops through on purpose.
            case self::ACCESS_PARTICIPANT:
                $company_match = ((isset($company_match)) ? $company_match : true);
                $q = $this->_getQuery();
                $q->addTable('user_tasks');
                $q->addQuery('COUNT(task_id)');
                $q->addWhere('user_id=' . (int) $user_id . ' AND task_id=' . (int) $this->task_id);
                $count = $q->loadResult();
                $q->clear();
                $access = (($company_match && $count > 0) );
                break;
            default:
                $access = false;
                break;
        }

        return $access;
    }

    /**
     * Whether the current user may see a task, given its access setting
     * (public, protected, participant or private), as canAccess() decides.
     * The access setting, owner and id are read from the stored row, so
     * posted values never count. 0 (no task) is always allowed; for anyone
     * but System viewers, a task that does not exist is not.
     *
     * @param int $task_id the task to check; defaults to this object's id
     *
     * @return bool
     */
    public function canAccessStored($task_id = 0)
    {
        $task_id = (int) ($task_id ? $task_id : $this->task_id);
        if ($task_id <= 0) {
            return true;
        }
        // System viewers see every task (as in canAccess()); no need to look.
        if (canView('system')) {
            return true;
        }
        $q = $this->_getQuery();
        $q->addTable('tasks');
        $q->addQuery('task_id, task_access, task_owner');
        $q->addWhere('task_id = ' . (int) $task_id);
        $row = $q->loadHash();
        $q->clear();
        if (!is_array($row) || !count($row)) {
            return false;
        }

        $task = new CTask();
        $task->overrideDatabase($this->_query);
        $task->task_id = (int) $row['task_id'];
        $task->task_access = (int) $row['task_access'];
        $task->task_owner = (int) $row['task_owner'];

        return $task->canAccess((int) $this->_AppUI->user_id, false);
    }

    /**
     * SQL condition that keeps only the tasks the user may see under their
     * access setting: the same rule as canAccess(), for lists. '' when the
     * user may see every task (System viewers).
     *
     * @param int    $user_id defaults to the current user
     * @param string $alias   table name or alias of the tasks table
     *
     * @return string
     */
    public function getAccessSQL($user_id = 0, $alias = 'tasks')
    {
        if (canView('system')) {
            return '';
        }
        $uid = (int) ($user_id ? $user_id : $this->_AppUI->user_id);
        $a = preg_replace('/[^A-Za-z0-9_]/', '', (string) $alias);

        $q = $this->_getQuery();
        $q->addTable('users');
        $q->addQuery('user_company');
        $q->addWhere('user_id = ' . $uid);
        $company = (int) $q->loadResult();
        $q->clear();

        $assigned = 'EXISTS (SELECT 1 FROM user_tasks ua WHERE ua.task_id = ' . $a . '.task_id AND ua.user_id = ' . $uid . ')';
        $sameCompany = 'NOT EXISTS (SELECT 1 FROM users uo WHERE uo.user_id = ' . $a . '.task_owner AND COALESCE(uo.user_company, 0) <> ' . $company . ')';
        $access = 'COALESCE(' . $a . '.task_access, 0)';

        return '(' . $a . '.task_owner = ' . $uid
            . ' OR ' . $access . ' = ' . self::ACCESS_PUBLIC
            . ' OR (' . $access . ' = ' . self::ACCESS_PARTICIPANT . ' AND ' . $assigned . ')'
            . ' OR (' . $access . ' = ' . self::ACCESS_PROTECTED . ' AND ' . $assigned . ' AND ' . $sameCompany . '))';
    }

    /**
     * Ids of the tasks in a project that the user may not see under their
     * access setting (see getAccessSQL()).
     *
     * @param int $project_id
     *
     * @return array<int>
     */
    public function getInaccessibleTaskIds($project_id)
    {
        $accessSQL = $this->getAccessSQL(0, 't');
        if ('' == $accessSQL) {
            return array();
        }
        $q = $this->_getQuery();
        $q->addTable('tasks', 't');
        $q->addQuery('t.task_id');
        $q->addWhere('t.task_project = ' . (int) $project_id);
        $q->addWhere('NOT ' . $accessSQL);
        $ids = $q->loadColumn();
        $q->clear();

        return is_array($ids) ? array_map('intval', $ids) : array();
    }

    /**
     * Replaces the names of tasks the user may not see with "Private Task".
     * For the task pickers (parent, dependencies), which must keep every task
     * of the project so that saving a form doesn't drop a parent or a
     * dependency the user can't see. Takes a list keyed by task id whose
     * values are either rows with a task_name or the names themselves.
     *
     * @param array<int, mixed> $tasks
     * @param int               $project_id
     *
     * @return array<int, mixed>
     */
    public function maskInaccessibleNames(array $tasks, $project_id)
    {
        $hidden = array_flip($this->getInaccessibleTaskIds($project_id));
        if (!count($hidden)) {
            return $tasks;
        }
        $label = $this->_AppUI->_('Private Task');
        foreach ($tasks as $id => $task) {
            if (isset($hidden[(int) $id])) {
                if (is_array($task)) {
                    $tasks[$id]['task_name'] = $label;
                } else {
                    $tasks[$id] = $label;
                }
            }
        }

        return $tasks;
    }

    /**
     * 		 Retrieve tasks are dependent of another.
     *
     * 		 @param int|false $taskId		 ID of the master task
     * 		 @param bool $isDep		 true if is a dep call (recurse call)
     * 		 @param bool $recurse		 false for no recursion (needed for calc_end_date)
     * */
    public function dependentTasks($taskId = false, $isDep = false, $recurse = true)
    {

        $q = $this->_getQuery();
        static $aDeps = false;
        // Initialize the dependencies array
        if (($taskId == false) && ($isDep == false)) {
            $aDeps = array();
        }
        // retrieve dependents tasks
        if (!$taskId) {
            $taskId = $this->task_id;
        }
        if (empty($taskId)) {
            return '';
        }
        $q->clear();
        $q->addTable('task_dependencies', 'td');
        $q->innerJoin('tasks', 't', 'td.dependencies_task_id = t.task_id');
        $q->addQuery('dependencies_task_id');
        $q->addWhere('td.dependencies_req_task_id = ' . (int) $taskId);
        $aBuf = $q->loadColumn();
        $q->clear();
        $aBuf = !empty($aBuf) ? $aBuf : array();

        if ($recurse) {
            // recurse to find sub dependents
            foreach ($aBuf as $depId) {
                // work around for infinite loop
                if (!in_array($depId, $aDeps)) {
                    $aDeps[] = $depId;
                    $this->dependentTasks($depId, true);
                }
            }
        } else {
            $aDeps = $aBuf;
        }

        // return if we are in a dependency call
        if ($isDep) {
            return;
        }

        return implode(',', $aDeps);
    }

// end of dependentTasks()

    /**
     * Use pushDependencies().
     *
     * @deprecated since version 3.0
     *
     * @return void
     */
    public function shiftDependentTasks()
    {
        trigger_error("The CTask->shiftDependentTasks method has been deprecated in v3.0 and will be removed in v6.0. Please use CTask->pushDependencies instead", E_USER_NOTICE );

        $this->pushDependencies($this->task_id, $this->task_end_date);
    }

    /**
     * Use pushDependencies().
     *
     * @deprecated since version 3.0
     *
     * @return void
     */
    public function update_dep_dates($task_id)
    {

        $newTask = new CTask();
        $newTask->overrideDatabase($this->_query);
        $newTask->load($task_id);

        trigger_error("The CTask->update_dep_dates method has been deprecated in v3.0 and will be removed in v6.0. Please use CTask->pushDependencies instead", E_USER_NOTICE );

        $this->pushDependencies($task_id, $newTask->task_end_date);
    }

    /*
     * * Time related calculations have been moved to /classes/date.class.php
     * * some have been replaced with more _robust_ functions
     * *
     * * Affected functions:
     * * prev_working_day()
     * * next_working_day()
     * * calc_task_end_date()	renamed to addDuration()
     * * calc_end_date()	renamed to calcDuration()
     * *
     * * @date	20050525
     * * @responsible gregorerhardt
     * * @purpose	reusability, consistence
     */

    /**
     * Get the last end date of all of this task's dependencies
     *
     * @param CTask $taskObj
     *
     * @return string|false FMT_DATETIME_MYSQL date, or false if there are no dependencies
     */
    public function get_deps_max_end_date($taskObj)
    {

        $deps = $taskObj->getDependencies();
        $obj = new CTask();
        $obj->overrideDatabase($this->_query);

        $last_end_date = false;
        $q = $this->_getQuery();
        // Don't respect end dates of excluded tasks
        if (self::$tracked_dynamics && !empty($deps)) {
            $q->addTable('tasks');
            $q->addQuery('MAX(task_end_date)');
            $q->addWhere('task_id IN (' . implode(',', array_map('intval', explode(',', (string) $deps))) . ') AND task_dynamic IN (' . implode(',', array_map('intval', self::$tracked_dynamics)) . ')');
            $last_end_date = $q->loadResult();
            $q->clear();
        }

        if (!$last_end_date) {
            // Set to project start date
            $id = $taskObj->task_project;
            $q->addTable('projects');
            $q->addQuery('project_start_date');
            $q->addWhere('project_id = ' . (int) $id);
            $last_end_date = $q->loadResult();
            $q->clear();
        }

        return $last_end_date;
    }

    /**
     * Function that returns the amount of hours this
     * task consumes per user each day
     *
     * @param bool $use_percent_assigned
     */
    public function getTaskDurationPerDay($use_percent_assigned = false)
    {
        $duration = $this->task_duration * ($this->task_duration_type == 24 ? w2PgetConfig('daily_working_hours') : $this->task_duration_type);
        $task_start_date = new w2p_Utilities_Date($this->task_start_date);
        $task_finish_date = new w2p_Utilities_Date($this->task_end_date);
        $assigned_users = $this->assignees($this->task_id);
        if ($use_percent_assigned) {
            $number_assigned_users = 0;
            foreach ($assigned_users as $u) {
                $number_assigned_users += ($u['perc_assignment'] / 100);
            }
        } else {
            $number_assigned_users = count($assigned_users);
        }

        $day_diff = $task_finish_date->dateDiff($task_start_date);
        $number_of_days_worked = 0;
        $actual_date = $task_start_date;

        for ($i = 0; $i <= $day_diff; $i++) {
            if ($actual_date->isWorkingDay()) {
                $number_of_days_worked++;
            }
            $actual_date->addDays(1);
        }
        // May be it was a Sunday task
        if ($number_of_days_worked == 0) {
            $number_of_days_worked = 1;
        }
        if ($number_assigned_users == 0) {
            $number_assigned_users = 1;
        }
        return ($duration / $number_assigned_users) / $number_of_days_worked;
    }

    /**
     * Function that returns the amount of hours this task consumes per user each week
     *
     * @todo wtf - dkc 25 Nov 2012
     *
     * @param bool $use_percent_assigned
     */
    public function getTaskDurationPerWeek($use_percent_assigned = false)
    {
        $duration = $this->task_duration * ($this->task_duration_type == 24 ? w2PgetConfig('daily_working_hours') : $this->task_duration_type);
        $task_start_date = new w2p_Utilities_Date($this->task_start_date);
        $task_finish_date = new w2p_Utilities_Date($this->task_end_date);
        $assigned_users = $this->assignees($this->task_id);
        if ($use_percent_assigned) {
            $number_assigned_users = 0;
            foreach ($assigned_users as $u) {
                $number_assigned_users += ($u['perc_assignment'] / 100);
            }
        } else {
            $number_assigned_users = count($assigned_users);
        }

        $number_of_weeks_worked = $task_finish_date->workingDaysInSpan($task_start_date) / count(w2p_Utilities_Date::workingDaysOfWeek());
        $number_of_weeks_worked = (($number_of_weeks_worked < 1) ? ceil($number_of_weeks_worked) : $number_of_weeks_worked);

        // zero adjustment
        if ($number_of_weeks_worked == 0) {
            $number_of_weeks_worked = 1;
        }
        if ($number_assigned_users == 0) {
            $number_assigned_users = 1;
        }
        return ($duration / $number_assigned_users) / $number_of_weeks_worked;
    }

    // unassign a user from task
    /**
     * Unassigns the user from the task.
     *
     * @return bool whether the delete ran (true also when the user wasn't assigned)
     */
    public function removeAssigned($user_id)
    {
        $q = $this->_getQuery();
        $q->setDelete('user_tasks');
        $q->addWhere('task_id = ' . (int) $this->task_id . ' AND user_id = ' . (int) $user_id);

        return false !== $q->exec();
    }

    /**
     * Using user allocation percentage ($perc_assign)
     *
     * @return string|false the Names of the over-assigned users (if any), otherwise false
     *
     * @todo - a given function/method should return one data type consistently - dkc 25 Nov 2012
     *
     * @param bool $del
     * @param bool $rmUsers
     */
    public function updateAssigned($cslist, $perc_assign, $del = true, $rmUsers = false)
    {
        $q = $this->_getQuery();
        // process assignees
        $tarr = explode(',', $cslist);

        // delete all current entries from $cslist
        if ($del == true && $rmUsers == true) {
            foreach ($tarr as $user_id) {
                $user_id = (int) $user_id;
                if (!empty($user_id)) {
                    $this->removeAssigned($user_id);
                }
            }
            return false;
        } elseif ($del == true) { // delete all users assigned to this task (to properly update)
            $q->setDelete('user_tasks');
            $q->addWhere('task_id = ' . (int) $this->task_id);
            $q->exec();
            $q->clear();
        }

        // get Allocation info in order to check if overAssignment occurs
        $alloc = $this->getAllocation('user_id');
        $overAssignment = false;
        foreach ($tarr as $user_id) {
            if ((int) $user_id) {
                $perc = $perc_assign[$user_id];
                if (w2PgetConfig('check_overallocation') && $perc > $alloc[$user_id]['freeCapacity']) {
                    // add Username of the overAssigned User
                    $overAssignment .= ' ' . $alloc[$user_id]['userFC'];
                } else {
                    $q->addTable('user_tasks');
                    $q->addReplace('user_id', $user_id);
                    $q->addReplace('task_id', $this->task_id);
                    $q->addReplace('perc_assignment', $perc);
                    $q->exec();
                    $q->clear();
                }
            }
        }
        return $overAssignment;
    }

    /**
     * The users assigned to each of the tasks, task id => user id => true:
     *   the same users as assignees() gives for each task, in one query.
     *
     * @param list<int> $taskIds
     *
     * @return array<int, array<int, true>>
     */
    public function assigneeIdsOf(array $taskIds): array
    {
        $assigned = array_fill_keys(array_map('intval', $taskIds), array());
        if (array() === $assigned) {
            return $assigned;
        }
        $q = $this->_getQuery();
        $q->addTable('users', 'u');
        $q->addQuery('ut.task_id, u.user_id');
        $q->innerJoin('user_tasks', 'ut', 'ut.user_id = u.user_id');
        $q->addWhereIn('ut.task_id', array_keys($assigned));
        foreach ($q->loadList() as $row) {
            $assigned[(int) $row['task_id']][(int) $row['user_id']] = true;
        }

        return $assigned;
    }

    /**
     * The users assigned to each of the tasks, for the task lists' Assignees
     *   column: task id => list of user_id and contact_name, by name (then
     *   user id), in one query for all the tasks. The users are those
     *   assignees() gives.
     *
     * @param list<int> $taskIds
     *
     * @return array<int, list<array{user_id: int, contact_name: mixed}>>
     */
    public function assigneeNamesOf(array $taskIds): array
    {
        $assigned = array_fill_keys(array_map('intval', $taskIds), array());
        if (array() === $assigned) {
            return $assigned;
        }
        // The tables and joins of assignees(), for all the tasks.
        $q = $this->_getQuery();
        $q->addTable('users', 'u');
        $q->addQuery('ut.task_id, u.user_id, contact_display_name AS contact_name');
        $q->innerJoin('user_tasks', 'ut', 'ut.user_id = u.user_id');
        $q->leftJoin('contacts', 'co', ' co.contact_id = u.user_contact');
        $q->addWhereIn('ut.task_id', array_keys($assigned));
        foreach ($q->loadList() as $row) {
            $assigned[(int) $row['task_id']][] = array('user_id' => (int) $row['user_id'],
                'contact_name' => $row['contact_name']);
        }
        foreach ($assigned as $taskId => $users) {
            $assigned[$taskId] = self::byAssigneeName($users);
        }

        return $assigned;
    }

    /**
     * Assignees (rows with user_id and contact_name) by name, then user id:
     *   the order of the task lists' Assignees column.
     *
     * @param array<array-key, array<string, mixed>> $users
     *
     * @return list<array{user_id: int, contact_name: mixed}>
     */
    public static function byAssigneeName(array $users): array
    {
        $sorted = array();
        foreach ($users as $user) {
            $sorted[] = array('user_id' => (int) $user['user_id'], 'contact_name' => $user['contact_name']);
        }
        usort($sorted, function ($a, $b) {
            return strnatcasecmp((string) $a['contact_name'], (string) $b['contact_name'])
                ?: ($a['user_id'] <=> $b['user_id']);
        });

        return $sorted;
    }

    /**
     * The task's assignees, with their share of it.
     */
    public function assignees($taskId)
    {
        $q = $this->_getQuery();
        $q->addTable('users', 'u');
        $q->addQuery('u.*, perc_assignment');

        $q->innerJoin('user_tasks', 'ut', 'ut.user_id = u.user_id');
        $q->leftJoin('contacts', 'co', ' co.contact_id = u.user_contact');
        $q->addQuery('u.*, ut.perc_assignment, ut.user_task_priority, contact_display_name,
            co.contact_last_name, co.contact_first_name, contact_display_name as contact_name,
			co.contact_email as user_email');
        $q->addQuery('co.contact_phone AS user_phone');

        $q->addWhere('ut.task_id = ' . (int) $taskId);

        return $q->loadHashList('user_id');
    }
    /**
     * Use assignees().
     */
    public function getAssignedUsers($taskId)
    {
        trigger_error("The CTask->getAssignedUsers method has been deprecated in v3.2 and will be removed in v5.0. Please use CTask->assignees instead.", E_USER_NOTICE );
        return $this->assignees($taskId);
    }

    /**
     * Use assignees().
     */
    public function getAssigned()
    {
        trigger_error("The CTask->getAssigned method has been deprecated in v3.2 and will be removed in v5.0. Please use CTask->assignees instead.", E_USER_NOTICE );
        return $this->assignees($this->task_id);
    }

    /*
     * This looks quite similar to getDependentTaskList below but this gets a
     *   list of the dependencies for $taskId (aka tasks leading into $taskId).
     */

    /**
     * The tasks this task depends on.
     */
    public function getDependencyList($taskId)
    {
        $q = $this->_getQuery();
        $q->addQuery('td.dependencies_req_task_id, t.task_name, t.task_percent_complete');
        $q->addQuery('t.task_id, t.task_start_date, t.task_end_date');
        $q->addTable('tasks', 't');
        $q->addTable('task_dependencies', 'td');
        $q->addWhere('td.dependencies_req_task_id = t.task_id');
        $q->addWhere('td.dependencies_task_id = ' . (int) $taskId);

        return $q->loadHashList('dependencies_req_task_id');
    }

    /*
     * This looks quite similar to getDependencyList above but this gets a list
     *   of tasks that are dependent on $taskId (aka coming after $taskId).
     */

    /**
     * The tasks that depend on this task.
     */
    public function getDependentTaskList($taskId)
    {
        $q = $this->_getQuery();
        $q->addQuery('td.dependencies_task_id, t.task_name, t.task_percent_complete');
        $q->addQuery('t.task_id, t.task_start_date, t.task_end_date');
        $q->addQuery('task_start_date, task_end_date, task_dynamic');
        $q->addQuery('task_duration, task_duration_type');
        $q->addTable('tasks', 't');
        $q->addTable('task_dependencies', 'td');
        $q->addWhere('td.dependencies_task_id = t.task_id');
        $q->addWhere('td.dependencies_req_task_id = ' . (int) $taskId);

        return $q->loadHashList('dependencies_task_id');
    }

    /**
     * The task's departments, when Departments is active.
     */
    public function getTaskDepartments($notUsed, $taskId)
    {
        if ($this->_AppUI->isActiveModule('departments')) {
            $q = $this->_getQuery();
            $q->addTable('departments', 'd');
            $q->addTable('task_departments', 't');
            $q->addWhere('t.department_id = d.dept_id');
            $q->addWhere('t.task_id = ' . (int) $taskId);
            $q->addQuery('dept_id, dept_name, dept_phone');

            $department = new CDepartment;
            $department->overrideDatabase($this->_query);
            $q = $department->setAllowedSQL($this->_AppUI->user_id, $q);

            return $q->loadHashList('dept_id');
        } else {
            return [];
        }
    }

    /**
     * The task's contacts, when the user can view contacts.
     */
    public function getContacts($notUsed, $task_id)
    {
        if (canView('contacts')) {
            $q = $this->_getQuery();
            $q->addTable('contacts', 'c');
            $q->addQuery('c.*, dept_id');
            $q->addQuery('contact_display_name as contact_name');

            $q->leftJoin('departments', 'd', 'dept_id = contact_department');
            $q->addQuery('dept_name');

            $q->addJoin('task_contacts', 'tc', 'tc.contact_id = c.contact_id', 'inner');
            $q->addWhere('tc.task_id = ' . (int) $task_id);

            $q->addWhere('(contact_owner = ' . (int) $this->_AppUI->user_id . ' OR contact_private = 0)');

            $department = new CDepartment;
            $department->overrideDatabase($this->_query);
            $q = $department->setAllowedSQL($this->_AppUI->user_id, $q);

            return $q->loadHashList('contact_id');
        } else {
            return [];
        }
    }

    /**
     * The task's contacts: the same as getContacts().
     */
    public function getTaskContacts($notUsed, $task_id)
    {
        return $this->getContacts($this->_AppUI, $task_id);
    }

    /**
     * 	Calculate the extent of utilization of user assignments
     *
     * 	@param string $hash	 a hash for the returned hashList
     * 	@param array $users	 an array of user_ids calculating their assignment capacity
     * 	@param bool $get_user_list also return the users' names and contact details
     *
     * 	@return array		 returns hashList of extent of utilization for assignment of the users
     */
    public function getAllocation($hash = null, $users = null, $get_user_list = false)
    {
        /*
         * TODO: The core of this function has been simplified to always return 100%
         * free capacity available.  The allocation checking (aka resource
         * management) is a complex subject which is currently not even close to be
         * handled properly.
         */

        if (!w2PgetConfig('check_overallocation', false)) {
            if ($get_user_list) {
                $users_list = w2PgetUsersHashList();
                foreach ($users_list as $key => $user) {
                    $users_list[$key]['userFC'] = $user['contact_name'];
                }
                $hash = $users_list;
            } else {
                $hash = array();
            }
        } else {
            $q = $this->_getQuery();
            // retrieve the systemwide default preference for the assignment maximum
            $q->addTable('user_preferences');
            $q->addQuery('pref_value');
            $q->addWhere("pref_user = 0 AND pref_name = 'TASKASSIGNMAX'");
            $sysChargeMax = $q->loadHash();
            $q->clear();
            if (!$sysChargeMax) {
                $scm = 0;
            } else {
                $scm = $sysChargeMax['pref_value'];
            }

            /*
             * provide actual assignment charge, individual chargeMax
             * and freeCapacity of users' assignments to tasks
             */
            $q->addTable('users', 'u');
            $q->addJoin('contacts', 'c', 'c.contact_id = u.user_contact', 'inner');
            $q->leftJoin('user_tasks', 'ut', 'ut.user_id = u.user_id');
            $q->leftJoin('user_preferences', 'up', 'up.pref_user = u.user_id');
            $q->addWhere("up.pref_name = 'TASKASSIGNMAX'");
            $q->addQuery('u.user_id, CONCAT(CONCAT_WS(\' [\', contact_display_name, IF(IFNULL((IFNULL(up.pref_value, ' . $scm . ') - SUM(ut.perc_assignment)), up.pref_value) > 0, IFNULL((IFNULL(up.pref_value, ' . $scm . ') - SUM(ut.perc_assignment)), up.pref_value), 0)), \'%]\') AS userFC, IFNULL(SUM(ut.perc_assignment), 0) AS charge');
            $q->addQuery('u.user_username, IFNULL(up.pref_value,' . $scm . ') AS chargeMax');
            $q->addQuery('IFNULL(up.pref_value, ' . $scm . ') AS freeCapacity');

            if (!empty($users)) { // use userlist if available otherwise pull data for all users
                $q->addWhere('u.user_id IN (' . implode(',', array_map('intval', $users)) . ')');
            }
            $q->addGroup('u.user_id');
            $q->addOrder('contact_first_name, contact_last_name');
            // get CCompany() to filter by company
            $obj = new CCompany();
            $obj->overrideDatabase($this->_query);
            $companies = $obj->getAllowedSQL($this->_AppUI->user_id, 'company_id');
            $q->addJoin('companies', 'com', 'company_id = contact_company');
            if ($companies) {
                $q->addWhere('(' . implode(' OR ', $companies) . ' OR contact_company=\'\' OR contact_company IS NULL OR contact_company = 0)');
            }
            $dpt = new CDepartment();
            $dpt->overrideDatabase($this->_query);
            $depts = $dpt->getAllowedSQL($this->_AppUI->user_id, 'dept_id');
            $q->addJoin('departments', 'dep', 'dept_id = contact_department');
            if ($depts) {
                $q->addWhere('(' . implode(' OR ', $depts) . ' OR contact_department=0)');
            }

            $hash = $q->loadHashList($hash);
            $q->clear();
        }
        return $hash;
    }

    /**
     * The user's own priority for the task, or null.
     */
    public function getUserSpecificTaskPriority($user_id = 0, $task_id = null)
    {
        // use task_id of given object if the optional parameter task_id is empty
        $task_id = empty($task_id) ? $this->task_id : $task_id;

        $q = $this->_getQuery();
        $q->addTable('user_tasks');
        $q->addQuery('user_task_priority');
        $q->addWhere('user_id = ' . (int) $user_id . ' AND task_id = ' . (int) $task_id);
        $priority = $q->loadHash();

        return ($priority) ? $priority['user_task_priority'] : null;
    }

    /**
     * Sets the user's own priority for the task.
     *
     * @param int $user_task_priority
     * @param int $user_id
     *
     * @return void
     */
    public function updateUserSpecificTaskPriority($user_task_priority = 0, $user_id = 0, $task_id = null)
    {
        // use task_id of given object if the optional parameter task_id is empty
        $task_id = empty($task_id) ? $this->task_id : $task_id;

        $q = $this->_getQuery();
        $q->addTable('user_tasks');
        $q->addReplace('user_id', $user_id);
        $q->addReplace('task_id', $task_id);
        $q->addReplace('user_task_priority', $user_task_priority);
        $q->exec();
        $q->clear();
    }

    /**
     * The name, short name and colour of the task's project.
     */
    public function getProject()
    {
        $q = $this->_getQuery();
        $q->addTable('projects');
        $q->addQuery('project_name, project_short_name, project_color_identifier');
        $q->addWhere('project_id = ' . (int) $this->task_project);
        $projects = $q->loadHash();
        $q->clear();
        return $projects;
    }

    /**
     * Returns task children IDs
     */
    public function getChildren($task_id = 0)
    {
        if (!$task_id) {
            $task_id = $this->task_id;
        }

        $q = $this->_getQuery();
        $q->addTable('tasks');
        $q->addQuery('task_id');
        $q->addWhere('task_id <> ' . (int) $task_id . ' AND task_parent = ' . (int) $task_id);
        $result = $q->loadColumn();

        return $result;
    }

    /**
     * The project's top-level tasks.
     */
    public function getRootTasks($project_id)
    {
        $q = $this->_getQuery();
        $q->addTable('tasks');
        $q->addQuery('task_id, task_name, task_end_date, task_start_date, task_milestone, task_parent, task_dynamic');
        $q->addWhere('task_project = ' . (int) $project_id);
        $q->addWhere('task_id = task_parent');
        $q->addOrder('task_start_date');

        return $q->loadHashList('task_id');
    }

    /**
     * The project's subtasks.
     */
    public function getNonRootTasks($project_id)
    {
        $q = $this->_getQuery();
        $q->addQuery('task_id, task_name, task_end_date, task_start_date, task_milestone, task_parent, task_dynamic');
        $q->addTable('tasks');
        $q->addWhere('task_project = ' . (int) $project_id);
        $q->addWhere('task_id <> task_parent');
        $q->addOrder('task_start_date');

        return $q->loadHashList('task_id');
    }

    /**
     * Returns task deep children IDs
     *
     * @return array
     */
    public function getDeepChildren()
    {
        $children = $this->getChildren();

        if ($children) {
            $deep_children = array();
            $tempTask = new CTask();
            $tempTask->overrideDatabase($this->_query);
            foreach ($children as $child) {
                $tempTask->load($child);
                $deep_children = array_merge($deep_children, $tempTask->getDeepChildren());
            }

            return array_merge($children, $deep_children);
        }
        return array();
    }

    /**
     * The tasks of a project (or the subtasks of $task_id) in tree order.
     *
     * @param int      $project_id
     * @param int      $task_id     0 for the whole project
     * @param int|null $task_status only tasks with this status; null for all statuses
     *
     * The status argument is from Klaus Buecher (opto), 170b1d05.
     */
    public function getTaskTree($project_id, $task_id = 0, $task_status = 0)
    {
        // One query for all of the project's tasks (with the status asked
        // for), in the order each level is listed in: start, end, name, and
        // then id, so tasks that tie on the rest always come out the same
        // way. The tree is built from their parents below. Each task's row is
        // the last one the joins give it, as loadHashList() keeps.
        $q = $this->_getQuery();
        $q->addTable('tasks');
        $q->addQuery('tasks.*, p.project_name, p.project_owner, p.project_company, task_pinned');
        $q->addWhere('task_project = ' . (int) $project_id);
        if (null !== $task_status) {
            $q->addWhere('task_status = ' . (int) $task_status);
        }
        $q->addJoin('projects', 'p', 'p.project_id = task_project');
        $q->addQuery('user_task_priority');
        $q->addJoin('user_tasks', 'ut', 'ut.task_id = tasks.task_id');
        $q->addJoin('user_task_pin', 'utp', 'tasks.task_id = utp.task_id');
        $q->addOrder('task_start_date, task_end_date, task_name, tasks.task_id');
        $tasks = $q->loadHashList('task_id');

        // The top of the tree: the subtasks of $task_id, or the project's
        // top-level tasks (their own parent, or none).
        $top = array();
        $childrenOf = array();
        foreach ($tasks as $id => $task) {
            $parent = (int) $task['task_parent'];
            if ($parent !== (int) $id) {
                $childrenOf[$parent][] = $id;
            }
            if ($task_id ? ($parent === (int) $task_id && (int) $id !== (int) $task_id)
                : ((int) $id === $parent || 0 === $parent)) {
                $top[] = $id;
            }
        }

        return $this->taskSubtree($tasks, $childrenOf, $top);
    }

    /**
     * The tasks $ids and, after each, its subtasks, in tree order: each task
     *   with its depth and the number of tasks below it.
     *
     * @param array<int|string, array<string, mixed>> $tasks the tasks, by id
     * @param array<int, list<int|string>> $childrenOf each task's subtasks
     * @param list<int|string> $ids
     *
     * @return array<int|string, array<string, mixed>>
     */
    private function taskSubtree(array $tasks, array $childrenOf, array $ids): array
    {
        $taskTree = [];
        $this->_depth++;
        foreach ($ids as $id) {
            $task = $tasks[$id];
            $children = $this->taskSubtree($tasks, $childrenOf, $childrenOf[(int) $id] ?? array());

            $task['depth'] = $this->_depth;
            $task['children'] = count($children);
            $taskTree[$task['task_id']] = $task;
            $taskTree = arrayMerge($taskTree, $children);
        }
        $this->_depth--;

        return $taskTree;
    }

    /**
     * This function, recursively, updates all tasks status
     * to the one passed as parameter
     */
    public function updateSubTasksStatus($new_status, $task_id = null)
    {

        if (is_null($task_id)) {
            $task_id = $this->task_id;
        }

        $q = $this->_getQuery();
        // get children
        $q->addTable('tasks');
        $q->addQuery('task_id');
        $q->addWhere('task_parent = ' . (int) $task_id);
        $tasks_id = $q->loadColumn();
        $q->clear();
        if (count($tasks_id) == 0) {
            return true;
        }

        // update status of children
        $q->addTable('tasks');
        $q->addUpdate('task_status', $new_status);
        $q->addWhere('task_parent = ' . (int) $task_id);
        $q->exec();
        $q->clear();

        // update status of children's children
        foreach ($tasks_id as $id) {
            if ($id != $task_id) {
                $this->updateSubTasksStatus($new_status, $id);
            }
        }
    }

    /**
     * Moves the task and its subtasks to another project.
     *
     * The task must be loaded. The user needs edit rights on the task, and
     * the rights to add a task to the target project (add on Tasks, view on
     * the project), as on the task add/edit page. Nothing is changed when a
     * check fails.
     *
     * @param int $task_id
     * @param int $project_old
     * @param int $project_new
     *
     * @return bool false (with getError() set) if the move was refused
     *
     * @todo Get the start/end dates for the cache.. - updateTaskCache
     */
    public function moveTaskBetweenProjects($task_id, $project_old, $project_new)
    {
        $task_id = (int) $task_id;
        $project_new = (int) $project_new;

        if (!$task_id || $task_id != (int) $this->task_id || !$project_new) {
            $this->_error['moveTask'] = 'invalidID';
            return false;
        }
        if (!$this->canEdit() || !$this->canCreate()
            || !$this->_perms->checkModuleItem('projects', 'view', $project_new)) {
            $this->_error['moveTask'] = 'You are not allowed to move this task to that project.';
            return false;
        }

        $this->updateSubTasksProject($project_new, $task_id);
		$this->removeDependencies();
		$this->task_project=$project_new;
		$this->task_parent=$this->task_id;
		$this->store();

        // store() recalculates the dynamic tasks of the new project only; the
        // old project's dynamic parents still included the moved task's dates.
        // Fix from Klaus Buecher (opto), face287d.
        $oldProject = new CTask();
        $oldProject->overrideDatabase($this->_query);
        $oldProject->task_project = (int) $project_old;
        $oldProject->updateDynamics();

        // store() already refreshed the new project's task count and last
        // task. Refresh the old project's here, directly: the deprecated
        // CProject::updateTaskCount() logged a notice and re-stored the
        // whole project, and updateTaskCache() skips projects left empty.
        $project_old = (int) $project_old;
        // both helpers reset the shared query object, so call them first
        $last_task_data = $this->getLastTaskData($project_old);
        $task_count = $this->getTaskCount($project_old);
        $q = $this->_getQuery();
        $q->addTable('projects');
        $q->addUpdate('project_task_count', $task_count);
        if (!empty($last_task_data['task_id'])) {
            $q->addUpdate('project_last_task', $last_task_data['task_id']);
            $q->addUpdate('project_actual_end_date', $last_task_data['last_date']);
        }
        $q->addWhere('project_id = ' . (int) $project_old);
        $q->exec();
        $q->clear();
        CProject::updatePercentComplete($project_old);

        return true;
    }

    /**
     * This function recursively updates all tasks project
     * to the one passed as parameter
     *
     * @return void
     */
    protected function updateSubTasksProject($new_project, $task_id = 0)
    {
        if (!$task_id) {
            $task_id = $this->task_id;
        }

        $q = $this->_getQuery();
        $q->addTable('tasks');
        $q->addUpdate('task_project', $new_project);
        $q->addWhere('task_id = ' . (int) $task_id);
        $q->exec();

        // the task's logs carry its project too
        $q = $this->_getQuery();
        $q->addTable('task_log');
        $q->addUpdate('task_log_project', (int) $new_project);
        $q->addWhere('task_log_task = ' . (int) $task_id);
        $q->exec();

        $task_ids = $this->getChildren($task_id);
        foreach ($task_ids as $id) {
            $this->updateSubTasksProject($new_project, $id);
        }
    }

    /**
     * Whether the user may change the task's dates and duration: anyone,
     * unless restrict_task_time_editing limits it to the task's owner, the
     * project's owner and administrators.
     *
     * @param int $project_owner
     * @param int $user_id
     */
    public function canUserEditTimeInformation($project_owner = 0, $user_id = 0)
    {
        if (!$project_owner) {
            $project = new CProject();
            $project->overrideDatabase($this->_query);
            $project->load($this->task_project);
            $project_owner = $project->project_owner;
        }
        $user_id = ($user_id) ? $user_id : $this->_AppUI->user_id;

        // Code to see if the current user is
        // enabled to change time information related to task
        $can_edit_time_information = false;
        // Let's see if all users are able to edit task time information
        if (w2PgetConfig('restrict_task_time_editing') == true && $this->task_id > 0) {

            // Am I the task owner?
            if ($this->task_owner == $user_id) {
                $can_edit_time_information = true;
            }

            // Am I the project owner?
            if ($project_owner == $user_id) {
                $can_edit_time_information = true;
            }

            // Am I sys admin?
            if (canEdit('system')) {
                $can_edit_time_information = true;
            }
        } else {
            if (w2PgetConfig('restrict_task_time_editing') == false || $this->task_id == 0) {
                // If all users are able, then don't check anything
                $can_edit_time_information = true;
            }
        }

        return $can_edit_time_information;
    }

    /**
     * Injects a reminder event into the event queue.
     * Repeat interval is one day, repeat count
     * and days to trigger before event overdue is
     * set in the system config.
     */
    public function addReminder()
    {
        $day = 86400;

        if (!w2PgetConfig('task_reminder_control')) {
            return;
        }

        // No end date (or it was changed to none), or the task is done:
        // there is nothing to remind about, so drop any reminder queued.
        if (!$this->task_end_date || $this->task_percent_complete >= 100) {
            $this->clearReminder(true);

            return;
        }

        $eq = new w2p_System_EventQueue();
        $pre_charge = w2PgetConfig('task_reminder_days_before', 1);
        $repeat = w2PgetConfig('task_reminder_repeat', 100);

        /*
         * If we don't need any arguments (and we don't) then we set this to null.
         * We can't just put null in the call to add as it is passed by reference.
         */
        $args = null;

        // Find if we have a reminder on this task already
        $old_reminders = $eq->find('tasks', 'remind', $this->task_id);
        if (count($old_reminders)) {
            /*
             * It shouldn't be possible to have more than one reminder,
             * but if we do, we may as well clean them up now.
             */
            foreach ($old_reminders as $old_id => $notUsed) {
                $eq->remove($old_id);
            }
        }

        // Find the end date of this task, then subtract the required number of days.
        $date = new w2p_Utilities_Date($this->task_end_date);
        $today = new w2p_Utilities_Date(date('Y-m-d'));
        if ($date->compare($date, $today) < 0) {
            $start_day = time();
        } else {
            $start_day = $date->getDate(DATE_FORMAT_UNIXTIME);
            $start_day -= ($day * $pre_charge);
        }

        $eq->add(array($this, 'remind'), $args, 'tasks', false, $this->task_id, 'remind', $start_day, $day, $repeat);
    }

    /**
     * Called by the Event Queue processor to process a reminder
     * on a task.
     *
     * @param string  $notUsed    Module name (not used)
     * @param string  $notUsed2   Type of event (not used)
     * @param int $id         ID of task being reminded
     * @param int $owner      Originator of event
     * @param mixed   $notUsed3   event-specific arguments (not used)
     *
     * @return mixed   true, dequeue event, false, event stays in queue.
     * -1, event is destroyed.
     */
    public function remind($notUsed, $notUsed2, $id, $owner, $notUsed3 = null)
    {
        // Reminders run from queuescanner.php, where nobody is logged in
        // (user_id -1), so load() and its per-user permission check always
        // failed and every reminder was dropped. The mail only goes to the
        // task's owner and assignees, so read the task directly.
        $q = $this->_getQuery();
        $q->addTable('tasks');
        $q->addWhere('task_id = ' . (int) $id);
        $hash = $q->loadHash();
        $q->clear();
        if (!$hash) {
            return - 1; // No point it trying again later.
        }
        $q->bindHashToObject($hash, $this, null, false);
        $this->htmlDecode();

        // Only remind on working days.
        $today = new w2p_Utilities_Date();
        if (!$today->isWorkingDay()) {
            return true;
        }

        // Check if the task is completed
        if ($this->task_percent_complete == 100) {
            return - 1;
        }

        // Recipients keyed by user id: the assignees plus the task owner.
        $contacts = array();
        foreach ($this->assignees($this->task_id) as $assignee) {
            $contacts[$assignee['user_id']] = array(
                                    'user_id' => $assignee['user_id'],
                                    'contact_id' => $assignee['user_contact'],
                                    'contact_name' => $assignee['contact_name'],
                                    'contact_email' => $assignee['user_email']);
        }

        $contact = new CContact();
        $owner = $contact->findContactByUserId($this->task_owner);
        $contacts[$this->task_owner] = array(
                                    'user_id' => $this->task_owner,
                                    'contact_id' => $owner->contact_id,
                                    'contact_name' => $owner->contact_display_name,
                                    'contact_email' => $owner->contact_email);

        // build the subject line, based on how soon the
        // task will be overdue.
        $starts = new w2p_Utilities_Date($this->task_start_date);
        $expires = new w2p_Utilities_Date($this->task_end_date);
        $now = new w2p_Utilities_Date();
        $diff = $expires->dateDiff($now);
        $diff *= $expires->compare($expires, $now);
        $prefix = $this->_AppUI->_('Task Due', UI_OUTPUT_RAW);
        if ($diff == 0) {
            $msg = $this->_AppUI->_('TODAY', UI_OUTPUT_RAW);
        } elseif ($diff == 1) {
            $msg = $this->_AppUI->_('TOMORROW', UI_OUTPUT_RAW);
        } elseif ($diff < 0) {
            $msg = $this->_AppUI->_(array('OVERDUE', abs($diff), 'DAYS'));
            $prefix = $this->_AppUI->_('Task', UI_OUTPUT_RAW);
        } else {
            $msg = $this->_AppUI->_(array($diff, 'DAYS'));
        }

        // Read the project directly for the same reason as the task (and
        // load() returns a bool, so ->project_name on it was always null).
        $q->addTable('projects');
        $q->addQuery('project_name, project_active, project_status');
        $q->addWhere('project_id = ' . (int) $this->task_project);
        $project = $q->loadHash();
        $q->clear();

        // Check to see that the project is both active and not a template
        if (!$project || !$project['project_active'] || $project['project_status'] == w2PgetConfig('template_projects_status_id', 0)) {
            return -1;
        }
        $project_name = $project['project_name'];

        $subject = $prefix . ' ' . $msg . ' ' . $this->task_name . '::' . $project_name;

        $emailManager = new w2p_Output_EmailManager($this->_AppUI);
        $body = $emailManager->getTaskRemind($this, $msg, $project_name, $contacts);

        $mail = new w2p_Utilities_Mail();
        $mail->Subject($subject);

        foreach ($contacts as $contact) {
            $user_id = $contact['user_id'];
            $this->_AppUI->loadPrefs($user_id);

            $df = $this->_AppUI->getPref('SHDATEFORMAT');
            $tz = $this->_AppUI->getPref('TIMEZONE');

            $body = str_replace('START-TIME', $starts->convertTZ($tz)->format($df), $body);
            $body = str_replace('END-TIME', $expires->convertTZ($tz)->format($df), $body);
            $mail->Body($body, $this->_locale_char_set);

            $mail->To($contact['contact_email'], true);
            $mail->Send();
        }
        return true;
    }

    /**
     * Removes the task's reminders once it is complete (or anyway, with
     * $dont_check).
     *
     * @param bool $dont_check
     *
     * @return void
     */
    public function clearReminder($dont_check = false)
    {
        $ev = new w2p_System_EventQueue();

        $event_list = $ev->find('tasks', 'remind', $this->task_id);
        if (count($event_list)) {
            foreach ($event_list as $id => $notUsed) {
                if ($dont_check || $this->task_percent_complete >= 100) {
                    $ev->remove($id);
                }
            }
        }
    }

    /** {@inheritDoc} */
    public function getAllowedRecords($uid, $fields = '*', $orderby = '', $index = null, $extra = null, $unused = '')
    {
        $oPrj = new CProject();
        $oPrj->overrideDatabase($this->_query);

        $aPrjs = $oPrj->getAllowedRecords($uid, 'projects.project_id, project_name', '', null, null, 'projects');
        if (count($aPrjs)) {
            $buffer = '(task_project IN (' . implode(',', array_keys($aPrjs)) . '))';

            if (isset($extra['where']) && $extra['where'] != '') {
                $extra['where'] = $extra['where'] . ' AND ' . $buffer;
            } else {
                $extra['where'] = $buffer;
            }
        } else {
            // There are no allowed projects, so don't allow tasks.
            if (isset($extra['where']) && $extra['where'] != '') {
                $extra['where'] = $extra['where'] . ' AND 1 = 0 ';
            } else {
                $extra['where'] = '1 = 0';
            }
        }
        return parent::getAllowedRecords($uid, $fields, $orderby, $index, $extra);
    }

//TODO: this method should be moved to CTaskLog
    /**
     * The task's logs, or only those that report a problem.
     *
     * @param bool|int $problem
     */
    public function getTaskLogs($taskId, $problem = false)
    {
        $q = $this->_getQuery();
        $q->addTable('task_log');
        $q->addQuery('task_log.*, task_log_task as task_id, user_username');
        $q->addQuery('billingcode_name as task_log_costcode, billingcode_category');
        $q->addQuery('contact_display_name AS real_name');
        $q->addQuery('contact_display_name AS task_log_creator');
        $q->addWhere('task_log_task = ' . (int) $taskId . ($problem ? ' AND task_log_problem > 0' : ''));
        $q->addOrder('task_log_date');
        $q->addOrder('task_log_created');
        $q->leftJoin('billingcode', '', 'task_log.task_log_costcode = billingcode_id');
        $q->addJoin('users', '', 'task_log_creator = user_id', 'inner');
        $q->addJoin('contacts', 'ct', 'contact_id = user_contact', 'inner');

        return $q->loadList();
    }

    /**
     * The user's open tasks for the calendar.
     *
     * @return array
     */
    public function hook_calendar($userId)
    {
        /*
         * This list of fields - id, name, description, startDate, endDate,
         * updatedDate - are named specifically for the iCal creation.
         * If you change them, it's probably going to break.  So don't do that.
         */
        $taskArray = array();
        $taskList = $this->getTaskList($userId);

        //TODO: A user should be able to select if they get distinct start/end dates or two tasks for each task.
        foreach ($taskList as $taskItem) {
            $taskArray[] = array_merge($taskItem, array('sequence' => $taskItem['sequence'],
                'endDate' => $taskItem['startDate'], 'name' => 'Start: ' . $taskItem['name'],
                'UID' => 'tasks_' . $taskItem['id'] . 'S'));
            $taskArray[] = array_merge($taskItem, array('sequence' => $taskItem['sequence'],
                'startDate' => $taskItem['endDate'], 'name' => 'End: ' . $taskItem['name'],
                'UID' => 'tasks_' . $taskItem['id'] . 'E'));
        }

        return $taskArray;
    }

    /**
     * How Smart Search searches tasks.
     *
     * @return array
     */
    public function hook_search()
    {
        $search['table'] = 'tasks';
        $search['table_alias'] = 't';
        $search['table_module'] = 'tasks';
        $search['table_key'] = 't.task_id'; // primary key in searched table
        $search['table_link'] = 'index.php?m=tasks&a=view&task_id='; // first part of link
        $search['table_key2'] = 'tl.task_log_id';
        $search['table_link2'] = '&task_log_id='; // second part of link

        $search['table_title'] = 'Tasks';
        $search['table_orderby'] = 'task_name';
        $search['search_fields'] = array('task_name', 'task_description',
            'task_related_url', 'task_log_name', 'task_log_description');
        $search['display_fields'] = $search['search_fields'];
        $search['table_joins'] = array(array('table' => 'task_log',
                'alias' => 'tl', 'join' => 't.task_id = tl.task_log_task'));

        return $search;
    }

    /**
     * The user's unfinished tasks that start or end within $days days, in
     * active projects.
     *
     * @param int $days
     */
    public function getTaskList($userId, $days = 30)
    {
        /*
         * This list of fields - id, name, description, startDate, endDate,
         * updatedDate - are named specifically for the iCal creation.
         * If you change them, it's probably going to break.  So don't do that.
         */

        $q = $this->_getQuery();
        $q->addQuery('t.task_id as id');
        $q->addQuery('task_name as name, task_sequence as sequence');
        $q->addQuery('task_description as description');
        $q->addQuery('task_start_date as startDate');
        $q->addQuery('task_end_date as endDate');
        $q->addQuery('task_updated as updatedDate');
        $q->addQuery('CONCAT(\'' . W2P_BASE_URL . '/index.php?m=tasks&a=view&task_id=' . '\', t.task_id) as url');
        $q->addQuery('p.project_id, p.project_name');
        $q->addTable('tasks', 't');

        $q->addWhere('(task_start_date < ' . $q->dbfnDateAdd($q->dbfnNow(), (int) $days, 'DAY') . ' OR task_end_date < ' . $q->dbfnDateAdd($q->dbfnNow(), (int) $days, 'DAY') . ')');
        $q->addWhere('task_percent_complete < 100');
        $q->addWhere('task_dynamic <> 1');

        $q->innerJoin('user_tasks', 'ut', 'ut.task_id = t.task_id');
        $q->addWhere('ut.user_id = ' . (int) $userId);

        $q->innerJoin('projects', 'p', 'p.project_id = t.task_project');
        $q->addWhere('project_active > 0');
        if (($template_status = w2PgetConfig('template_projects_status_id')) != '') {
            $q->addWhere('project_status <> ' . (int) $template_status);
        }

        $q->addOrder('task_start_date, task_end_date');

        return $q->loadList();
    }

    /**
     * The tasks the user may access, of one project or all.
     *
     * @param string $orderby
     *
     * @return array
     */
    public function getAllowedTaskList($notUsed = null, $task_project = 0, $orderby='')
    {
        $results = array();
        
        $q = $this->_getQuery();
        $q->addQuery('task_id, task_name, task_parent, task_access, task_owner');
        $q->addQuery('task_start_date, task_end_date, task_percent_complete');
        $q->addQuery('task_duration, task_duration_type');
        $q->addQuery('task_milestone, task_dynamic');
        $q->addOrder('task_parent, task_parent = task_id desc');
        $q->addTable('tasks', 't');
        if ($task_project) {
            $q->addWhere('task_project = ' . (int) $task_project);
        }
        $orderby = (property_exists($this, $orderby)) ? $orderby : 'task_parent, task_id desc';
        $q->addOrder($orderby);

        $task_list = $q->loadList();

        $obj = new CTask();
        foreach ($task_list as $task) {
            $obj->load($task['task_id']);
            $canAccess = $obj->canAccess();
            if ($canAccess) {
                $results[] = $task;
            }
        }

        return $results;
    }

    /**
     * The number of tasks in the project.
     */
    public function getTaskCount($projectId)
    {
        $q = $this->_getQuery();
        $q->addTable('tasks');
        $q->addQuery('COUNT(distinct tasks.task_id) AS total_tasks');
        $q->addWhere('task_project = ' . (int) $projectId);
        return $q->loadResult();
    }

    /**
     * Use pinTask().
     *
     * @deprecated
     */
    public static function pinUserTask($userId, $taskId)
    {
        trigger_error("CTask::pinUserTask() has been deprecated in v3.1 and will be removed in v6.0. Please use CTask->pinTask() instead.", E_USER_NOTICE);

        $task = new CTask();
        return $task->pinTask($userId, $taskId);
    }
    /**
     * Pins the task for the user; returns whether it worked.
     */
    public function pinTask($userId, $taskId)
    {
        $q = $this->_getQuery();
        $q->addTable('user_task_pin');
        $q->addInsert('user_id', (int) $userId);
        $q->addInsert('task_id', (int) $taskId);

        return (!$q->exec()) ? false : true;
    }

    /**
     * Use unpinTask().
     *
     * @deprecated
     */
    public static function unpinUserTask($userId, $taskId)
    {
        trigger_error("CTask::unpinUserTask() has been deprecated in v3.1 and will be removed in v6.0. Please use CTask->unpinTask() instead.", E_USER_NOTICE);

        $task = new CTask();
        return $task->unpinTask($userId, $taskId);
    }
    /**
     * Unpins the task for the user; returns whether it worked.
     */
    public function unpinTask($userId, $taskId)
    {
        $q = $this->_getQuery();
        $q->setDelete('user_task_pin');
        $q->addWhere('user_id = ' . (int) $userId);
        $q->addWhere('task_id = ' . (int) $taskId);

        return (!$q->exec()) ? false : true;
    }

    /**
     * Use updateHoursWorked2().
     *
     * @deprecated
     *
     * @return void
     */
    public static function updateHoursWorked($taskId, $totalHours)
    {
        trigger_error("CTask::updateHoursWorked() has been deprecated in v3.1 and will be removed in v6.0. Please use CTask->updateHoursWorked2() instead.", E_USER_NOTICE);

        $task = new CTask();
        $task->updateHoursWorked2($taskId, $totalHours);
    }
    /**
     * Sets the hours worked on the task and updates its project's.
     *
     * @return void
     */
    public function updateHoursWorked2($taskId, $totalHours)
    {
        $q = $this->_getQuery();
        $q->addTable('tasks');
        $q->addUpdate('task_hours_worked', (float) $totalHours);
        $q->addWhere('task_id = ' . (int) $taskId);
        $q->exec();
        $q->clear();

        $q->addTable('tasks');
        $q->addQuery('task_project');
        $q->addWhere('task_id = ' . (int) $taskId);
        $project_id = $q->loadResult();

        CProject::updateHoursWorked($project_id);
    }
}

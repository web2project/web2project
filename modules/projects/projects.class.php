<?php
/**
 * @package web2project\modules\core
 * @todo    refactor static methods
 */

class CProject extends w2p_Core_BaseObject
{
    public $project_id = null;
    public $project_company = null;
    public $project_name = null;
    // @todo convert this to project_shortname for v4.0
    public $project_short_name = null;
    public $project_owner = null;
    public $project_url = null;
    public $project_demo_url = null;
    public $project_start_date = null;
    public $project_end_date = null;
    public $project_actual_end_date = null;
    public $project_status = null;
    public $project_percent_complete = null;
    public $project_color_identifier = null;
    public $project_description = null;
    public $project_target_budget = null;
    public $project_actual_budget = null;
    public $project_scheduled_hours = null;
    public $project_worked_hours = null;
    public $project_task_count = null;
    public $project_creator = null;
    public $project_active = null;
    public $project_private = null;
    public $project_priority = null;
    public $project_type = null;
    public $project_parent = null;
    public $project_location = null;
    public $project_original_parent = null;
    public $project_created = null;
    public $project_updated = null;

    /** @var array */
    protected $st_projects_arr = array();
    /*
     * @deprecated fields, kept to make sure the bind() works properly
     */
    public $project_departments = null;
    public $project_contacts = null;

    /*
     * Worked out by the object, not columns of the projects table: the budget
     * per category (by load()) and the departments and contacts written by
     * the last store(). They are arrays, which store() never writes, and
     * bind() leaves them alone.
     */
    public $budget = array();
    public $stored_departments = array();
    public $stored_contacts = array();
    protected $_derivedProperties = array('budget', 'stored_departments', 'stored_contacts');

    /** {@inheritDoc} */
    public function __construct()
    {
        parent::__construct('projects', 'project_id');
    }

    /**
     * Public filter and sort names supported by listAllowed().
     *
     * @return array<string, string>
     */
    protected function getListAllowedFieldMap(): array
    {
        return array(
            'name' => 'project_name',
            'company' => 'project_company',
            'active' => 'project_active',
            'status' => 'project_status',
        );
    }

    /** {@inheritDoc} */
    public function bind($hash, $prefix = null, $checkSlashes = true, $bindAll = false)
    {
        $result = parent::bind($hash, $prefix, $checkSlashes, $bindAll);
        $this->project_contacts = is_array($this->project_contacts) ? $this->project_contacts : explode(',', (string) $this->project_contacts);

        return $result;
    }

    /** {@inheritDoc} */
    public function isValid()
    {
        if ('' == $this->project_name) {
            $this->fieldError('project_name', 'fieldRequired', 'Name');
        }
        if (0 == (int) $this->project_company) {
            $this->fieldError('project_company', 'fieldRequired', 'Company');
        }
        // The colour is printed into style attributes and CSS all over the
        // app, so only six hex digits are accepted ("#" is dropped).
        $this->project_color_identifier = ltrim(trim((string) $this->project_color_identifier), '#');
        if ('' == $this->project_color_identifier) {
            $this->fieldError('project_color_identifier', 'fieldRequired', 'Color Identifier');
        } elseif (!preg_match('/^[0-9A-Fa-f]{6}$/', $this->project_color_identifier)) {
            $this->fieldError('project_color_identifier', 'fieldHexColour', 'Color Identifier');
        }
        return (count($this->_error)) ? false : true;
    }

    /** {@inheritDoc} */
    protected function hook_postLoad() {
        $this->budget = $this->getBudget();

        return $this;
    }

    /**
     * 	Returns an array, keyed by the key field, of all elements that meet
     * 	the where clause provided. Ordered by $order key.
     *
     * @param string|null $order
     * @param string|null $where
     *
     * @return array<mixed>
     */
    public function loadAll($order = null, $where = null)
    {
        $q = $this->_getQuery();
        $q->addTable($this->_tbl);
        if ($order) {
            $q->addOrder($order);
        }
        $q->addOrder('project_name');
        if ($where) {
            $q->addWhere($where);
        }
        // setAllowedSQL() joins project_departments for the department rule.
        // getAllowedSQL() only returned the conditions, including one on
        // dept_id that this query never joined, so for any user without full
        // department rights the query failed and the project list was empty.
        $q->addQuery('projects.*, c.*');
        $q = $this->setAllowedSQL($this->_AppUI->user_id, $q, 'projects.project_id', 'projects');
        $q->addJoin('companies', 'c', 'c.company_id = project_company');

        return $q->loadHashList($this->_tbl_key);
    }

    /** {@inheritDoc} */
    protected function hook_postDelete()
    {
        $q = $this->_getQuery();
        $q->addTable('tasks');
        $q->addQuery('task_id');
        $q->addWhere('task_project = ' . (int) $this->_old_key);
        $tasks_to_delete = $q->loadColumn();

        $q->clear();
        $task = new w2p_Actions_BulkTasks();
        $task->overrideDatabase($this->_query);
        foreach ($tasks_to_delete as $task_id) {
            $task->task_id = $task_id;
            $task->delete();
        }

        $q->clear();
        $q->addTable('files');
        $q->addQuery('file_id');
        $q->addWhere('file_project = ' . (int) $this->_old_key);
        $files_to_delete = $q->loadColumn();

        $q->clear();
        $file = new CFile();
        $file->overrideDatabase($this->_query);
        foreach ($files_to_delete as $file_id) {
            $file->deleteWithProject($file_id, $this->_old_key);
        }

        $q->clear();
        $q->addTable('events');
        $q->addQuery('event_id');
        $q->addWhere('event_project = ' . (int) $this->_old_key);
        $events_to_delete = $q->loadColumn();

        $q->clear();
        $event = new CEvent();
        $event->overrideDatabase($this->_query);
        foreach ($events_to_delete as $event_id) {
            $event->deleteWithProject($event_id, $this->_old_key);
        }

        // The project's links went nowhere: their rows stayed, pointing at
        // the deleted project. Links is optional (a converted dotProject site
        // may not have installed it, #535), so only when it is installed.
        if (false !== $this->_AppUI->isActiveModule('links')) {
            $q->clear();
            $q->addTable('links');
            $q->addQuery('link_id');
            $q->addWhere('link_project = ' . (int) $this->_old_key);
            $links_to_delete = $q->loadColumn();

            $q->clear();
            $link = new CLink();
            $link->overrideDatabase($this->_query);
            foreach ((array) $links_to_delete as $link_id) {
                $link->deleteWithProject($link_id, $this->_old_key);
            }
        }

        $q->clear();
        // remove the project-contacts and project-departments map
        $q->setDelete('project_contacts');
        $q->addWhere('project_id =' . (int) $this->_old_key);
        $q->exec();

        $q->clear();
        $q->setDelete('project_departments');
        $q->addWhere('project_id =' . (int) $this->_old_key);
        $q->exec();

        // Remove the task that stood for this project inside its parent
        // project (the statement used to be built but never executed), and
        // refresh the parent project's cached task count and last date.
        $q->clear();
        $q->addTable('tasks');
        $q->addQuery('DISTINCT task_project');
        $q->addWhere('task_represents_project = ' . (int) $this->_old_key);
        $parent_projects = $q->loadColumn();

        $q->clear();
        $q->setDelete('tasks');
        $q->addWhere('task_represents_project = ' . (int) $this->_old_key);
        $q->exec();

        $task = new CTask();
        $task->overrideDatabase($this->_query);
        foreach ($parent_projects as $parent_project_id) {
            $last_task_data = (array) $task->getLastTaskData($parent_project_id) + array('task_id' => 0, 'last_date' => null);
            CProject::updateTaskCache($parent_project_id, $last_task_data['task_id'],
                $last_task_data['last_date'], $task->getTaskCount($parent_project_id));
        }

        // hook_postDelete, not hook_preDelete: the base class removes the
        // project's custom field values and records the delete in history.
        return parent::hook_postDelete();
    }

    /**
     * Whether the user may copy the tasks of that project: it must exist and
     * be visible to them. The form offers only template projects, but the
     * handler took any project id (GHSA-fwr6-hjff-cvfp).
     *
     * @param int $from_project_id
     *
     * @return bool
     */
    public function canImportTasksFrom($from_project_id)
    {
        $from_project_id = (int) $from_project_id;
        if ($from_project_id <= 0) {
            return false;
        }
        $q = $this->_getQuery();
        $q->addTable('projects');
        $q->addQuery('project_id');
        $q->addWhere('project_id = ' . $from_project_id);
        $exists = (int) $q->loadResult();
        $q->clear();

        return $exists === $from_project_id
            && $this->_perms->checkModuleItem('projects', 'view', $from_project_id);
    }

    /**
     * Copies another project's tasks into this one, moved to this project's
     * start; returns the errors, if any.
     *
     * @param ?\CTask $newTask
     */
    public function importTasks($from_project_id, ?CTask $newTask = null)
    {
        if (!$this->canImportTasksFrom($from_project_id)) {
            return array('importTasks' => 'You may not import the tasks of that project');
        }
        $newTask = new w2p_Actions_BulkTasks();
        $newTask->overrideDatabase($this->_query);

        return $newTask->importTasks($from_project_id, $this->project_id, $this->project_start_date);
    }

    // end of importTasks

    /**
     * *	Overload of the w2PObject::getAllowedRecords
     * *	to ensure that the allowed projects are owned by allowed companies.
     * *
     * *	@author	handco <handco@sourceforge.net>
     * *	@see	w2PObject::getAllowedRecords
     * */
    public function getAllowedRecords($uid, $fields = '*', $orderby = '', $index = null, $extra = array(), $table_alias = '')
    {
        $oCpy = new CCompany();
        $oCpy->overrideDatabase($this->_query);

        $aCpies = $oCpy->getAllowedRecords($uid, 'company_id, company_name');
        if (count($aCpies)) {
            $buffer = '(project_company IN (' . implode(',', array_keys($aCpies)) . '))';

            if (!isset($extra['from']) && !isset($extra['join'])) {
                $extra['join'] = 'project_departments';
                $extra['on'] = 'projects.project_id = project_departments.project_id';
            } elseif ((isset($extra['from']) && $extra['from'] != 'project_departments') && !isset($extra['join'])) {
                $extra['join'] = 'project_departments';
                $extra['on'] = 'projects.project_id = project_departments.project_id';
            }
            //Department permissions
            $oDpt = new CDepartment();
            $oDpt->overrideDatabase($this->_query);
            $aDpts = $oDpt->getAllowedRecords($uid, 'dept_id, dept_name');
            if (count($aDpts)) {
                $dpt_buffer = '(department_id IN (' . implode(',', array_keys($aDpts)) . ') OR department_id IS NULL)';
            } else {
                // There are no allowed departments, so allow projects with no department.
                $dpt_buffer = '(department_id IS NULL)';
            }

            if (isset($extra['where']) && $extra['where'] != '') {
                $extra['where'] = $extra['where'] . ' AND ' . $buffer . ' AND ' . $dpt_buffer;
            } else {
                $extra['where'] = $buffer . ' AND ' . $dpt_buffer;
            }
        } else {
            // There are no allowed companies, so don't allow projects.
            $extra['where'] = '1 = 0';
        }
        // project_departments (joined above) has a project_id column too, so
        // the allowed and denied project ids name the projects table.
        return parent::getAllowedRecords($uid, $fields, $orderby, $index, $extra, $table_alias ?: 'projects');
    }

    /** {@inheritDoc} */
    public function getAllowedSQL($uid, $index = null)
    {
        $oCpy = new CCompany();
        $oCpy->overrideDatabase($this->_query);
        $where = $oCpy->getAllowedSQL($uid, 'project_company');

        $oDpt = new CDepartment();
        $oDpt->overrideDatabase($this->_query);
        $where = array_merge($where, $oDpt->getAllowedSQL($uid, 'dept_id'));

        $project_where = parent::getAllowedSQL($uid, $index);
        return array_merge($where, $project_where);
    }

    /** {@inheritDoc} */
    public function setAllowedSQL($uid, $query, $index = null, $key = 'pr')
    {
        $oCpy = new CCompany;
        $oCpy->overrideDatabase($this->_query);
        // project_departments (joined below) also has a project_id column,
        // so the project rule must name the projects table explicitly.
        if (null === $index) {
            $index = ($key ? $key . '.' : '') . 'project_id';
        }
        $query = parent::setAllowedSQL($uid, $query, $index);
        $query = $oCpy->setAllowedSQL($uid, $query, ($key ? $key . '.' : '') . 'project_company');
        //Department permissions
        $oDpt = new CDepartment();
        $oDpt->overrideDatabase($this->_query);
        $query->leftJoin('project_departments', '', $key . '.project_id = project_departments.project_id');
        $query = $oDpt->setAllowedSQL($uid, $query, 'project_departments.department_id');

        return $query;
    }

    /**
     * The projects the user may not see: those the projects permissions deny
     * and every other project getAllowedRecords() leaves out, so the two
     * apply the same company and department rules.
     *
     * A project is allowed when its company is allowed and it has an allowed
     * department or none; until 5.1 this denied a project only when its
     * company and its department were both denied.
     *
     * @param int $uid
     *
     * @return list<int>
     */
    public function getDeniedRecords($uid)
    {
        // Read once per request for each user, as the allowed records are
        // (and forgotten with them on any write): the calendar pages ask
        // several times.
        /** @var list<int> $denied */
        $denied = $this->allowedRecordsOnce(array('denied projects', $uid), function () use ($uid) {
            $denied = array_map('intval', parent::getDeniedRecords($uid));

            $allowed = array_map('intval', array_keys($this->getAllowedRecords($uid, 'projects.project_id', '', 'project_id')));

            $q = $this->_getQuery();
            $q->addTable('projects');
            $q->addQuery('project_id');
            $all = array_map('intval', $q->loadColumn());
            $q->clear();

            return array_values(array_unique(array_merge($denied, array_diff($all, $allowed))));
        });

        return $denied;
    }

    /**
     * Retrieve tasks with latest task_end_dates within given project
     *
     * @param int $project_id Project_id
     * @param int $limit SQL-limit to limit the number of returned tasks
     *
     * @return array List of criticalTasks
     */
    public function getCriticalTasks($project_id = 0, $limit = 1)
    {
        $project_id = ($project_id) ? $project_id : $this->project_id;

        $q = $this->_getQuery();
        $q->addTable('tasks');
        $q->addWhere('task_project = ' . (int) $project_id . ' AND task_end_date IS NOT NULL');
        $q->addOrder('task_end_date DESC');
        $q->setLimit($limit);

        return $q->loadList();
    }

    /**
     * What the project view shows as the actual finish: the critical task (the
     * one that ends last), its end date, and the class that marks it late
     * when it is after the project's planned end. The project view, Project
     * Designer and the project report all use it.
     *
     * @return array{criticalTasks: array, actual_end_date: ?w2p_Utilities_Date, style: string}
     */
    public function getActualFinish()
    {
        $criticalTasks = $this->project_id ? $this->getCriticalTasks($this->project_id) : array();
        $actual_end_date = null;
        if (!empty($criticalTasks[0]['task_end_date']) && intval($criticalTasks[0]['task_end_date'])) {
            $actual_end_date = new w2p_Utilities_Date($criticalTasks[0]['task_end_date']);
        }
        $end_date = intval($this->project_end_date) ? new w2p_Utilities_Date($this->project_end_date) : null;
        $style = (($actual_end_date > $end_date) && !empty($end_date)) ? 'class="w2p-late"' : '';

        return array('criticalTasks' => $criticalTasks, 'actual_end_date' => $actual_end_date, 'style' => $style);
    }

    /**
     * The project's budget, category => amount.
     */
    public function getBudget()
    {
        $q = $this->_getQuery();
        $q->addQuery('budget_category, budget_amount');
        $q->addTable('budgets_assigned');
        $q->addWhere('budget_project =' . (int) $this->project_id);

        return $q->loadHashList('budget_category');
    }

    /**
     * Replaces the project's budget with category => amount.
     *
     * @param array $budgets
     *
     * @return bool
     */
    public function storeBudget(array $budgets)
    {
        $q = $this->_getQuery();
        $q->setDelete('budgets_assigned');
        $q->addWhere('budget_project =' . (int) $this->project_id);
        $q->exec();

        $q->clear();
        foreach ($budgets as $category => $amount) {
            $q->addTable('budgets_assigned');
            $q->addInsert('budget_project', $this->project_id);
            $q->addInsert('budget_category', $category);
            $q->addInsert('budget_amount', $amount);
            $q->exec();
            $q->clear();
        }

        // Only the total changes, so write it directly: a store() here was a
        // second full save of the project, with its own history entry and
        // a second pass of every hook_postStore() step.
        $this->project_target_budget = self::cleanBudget(array_sum($budgets));
        $q->addTable('projects');
        $q->addUpdate('project_target_budget', $this->project_target_budget);
        $q->addWhere('project_id = ' . (int) $this->project_id);
        $q->exec();
        $q->clear();

        return true;
    }

    /**
     * The target budget as it is stored: currency formatting removed, and 0
     * for anything else that isn't a whole number (unchanged from what
     * hook_preStore() always did).
     *
     * @param mixed $budget
     *
     * @return mixed
     */
    protected static function cleanBudget($budget)
    {
        $budget = filterCurrency($budget);
        if (!ctype_digit($budget) && !is_float($budget)) {
            $budget = 0.0;
        }

        return $budget;
    }

    /** {@inheritDoc} */
    protected function hook_preCreate()
    {
        $q = $this->_getQuery();
        $this->project_created = $q->dbfnNowWithTZ();

        return parent::hook_preCreate();
    }
    /** {@inheritDoc} */
    protected function hook_preStore()
    {
        $q = $this->_getQuery();
        $this->project_updated = $q->dbfnNowWithTZ();

        // ensure changes of state in checkboxes is captured
        $this->project_active = (int) $this->project_active;
        $this->project_private = (int) $this->project_private;

        $this->project_target_budget = self::cleanBudget($this->project_target_budget);
        $this->project_url = str_replace(array('"', '"', '<', '>'), '', $this->project_url);
        $this->project_demo_url = str_replace(array('"', '"', '<', '>'), '', $this->project_demo_url);
        $this->project_owner = (int) $this->project_owner ? $this->project_owner : $this->_AppUI->user_id;
        $this->project_creator = (int) $this->project_creator ? $this->project_creator : $this->_AppUI->user_id;

        $this->project_priority = (int) $this->project_priority;
        $this->project_type = (int) $this->project_type;
        $this->project_status = (int) $this->project_status;

        // Make sure project_short_name is the right size (issue for languages with encoded characters)
        if ('' == $this->project_short_name) {
            $this->project_short_name = mb_substr($this->project_name, 0, 10);
        }
        $this->project_short_name = mb_substr($this->project_short_name, 0, 10);
        if (empty($this->project_end_date)) {
            $this->project_end_date = null;
        }

        $this->project_id = (int) $this->project_id;
        // convert dates to SQL format first
        if ('' == $this->project_start_date) {
            $this->project_start_date = $q->dbfnNowWithTZ();
        }
        if ($this->project_start_date) {
            $date = new w2p_Utilities_Date($this->project_start_date);
            $this->project_start_date = $date->format(FMT_DATETIME_MYSQL);
        }

        if ('' == $this->project_end_date) {
            $this->project_end_date = $q->dbfnNowWithTZ();
        }
        if ($this->project_end_date) {
            $date = new w2p_Utilities_Date($this->project_end_date);
            $this->project_end_date = $date->format(FMT_DATETIME_MYSQL);
        }

        // check project parents and reset them to self if they do not exist
        if (!$this->project_parent) {
            $this->project_parent = $this->project_id;
            $this->project_original_parent = $this->project_id;
        } else {
            $parent_project = new CProject();
            $parent_project->overrideDatabase($this->_query);
            $parent_project->load($this->project_parent);
            $this->project_original_parent = $parent_project->project_original_parent;
        }
        if (!$this->project_original_parent) {
            $this->project_original_parent = $this->project_id;
        }

        return parent::hook_preStore();
    }

    /**
     * A root project is its own parent and original parent, which needs its
     * new id. Those two columns are written directly: a nested store() here
     * was a second full save that logged an extra history entry and turned
     * the creation's own entry into an "Update".
     */
    protected function hook_postCreate()
    {
        if (0 == $this->project_parent || 0 == $this->project_original_parent) {
            $this->project_parent = $this->project_id;
            $this->project_original_parent = $this->project_id;

            $q = $this->_getQuery();
            $q->addTable('projects');
            $q->addUpdate('project_parent', (int) $this->project_parent);
            $q->addUpdate('project_original_parent', (int) $this->project_original_parent);
            $q->addWhere('project_id = ' . (int) $this->project_id);
            $q->exec();
            $q->clear();
        }

        return parent::hook_postCreate();
    }

    /** {@inheritDoc} */
    protected function hook_postStore()
    {
        $q = $this->_getQuery();
        //split out related departments and store them seperatly.
        $q->setDelete('project_departments');
        $q->addWhere('project_id=' . (int) $this->project_id);
        $q->exec();
        $q->clear();
        $stored_departments = array();
        if ($this->project_departments) {
            foreach ($this->project_departments as $department) {
                if ($department) {
                    $q->addTable('project_departments');
                    $q->addInsert('project_id', $this->project_id);
                    $q->addInsert('department_id', $department);
                    $stored_departments[$department] = $this->project_id;
                    $q->exec();
                    $q->clear();
                }
            }
        }
        $this->stored_departments = $stored_departments;

        //split out related contacts and store them seperatly.
        $q->setDelete('project_contacts');
        $q->addWhere('project_id=' . (int) $this->project_id);
        $q->exec();
        $q->clear();
        $stored_contacts = array();
        if ($this->project_contacts) {
            foreach ($this->project_contacts as $contact) {
                if ($contact) {
                    $q->addTable('project_contacts');
                    $q->addInsert('project_id', $this->project_id);
                    $q->addInsert('contact_id', $contact);
                    $stored_contacts[$contact] = $this->project_id;
                    $q->exec();
                    $q->clear();
                }
            }
        }
        $this->stored_contacts = $stored_contacts;

        CTask::storeTokenTask($this->_AppUI, $this->project_id);

        return parent::hook_postStore();
    }
    /**
     * E-mails the project's owner that it was submitted or updated.
     *
     * @return void
     */
    public function notifyOwner($isNotNew)
    {
        $user = new CUser();
        $user->overrideDatabase($this->_query);
        $user->loadFull($this->project_owner);

        $subject = (intval($isNotNew)) ? $this->_AppUI->_('Project updated') . ': ' . $this->project_name : $this->_AppUI->_('Project submitted') . ': ' . $this->project_name;
        $emailManager = new w2p_Output_EmailManager($this->_AppUI);
        $body = $emailManager->getProjectNotify($this, $isNotNew);

        $mail = new w2p_Utilities_Mail;
        $mail->To($user->contact_email, true);
        $mail->Subject($subject);
        $mail->Body($body, isset($GLOBALS['locale_char_set']) ? $GLOBALS['locale_char_set'] : '');

        $mail->Send();
    }

    /**
     * E-mails the project's contacts that it was submitted or updated; returns
     * an empty string.
     *
     * @return string
     */
    public function notifyContacts($isNotNew)
    {
        $subject = (intval($isNotNew)) ? "Project Updated: $this->project_name " : "Project Submitted: $this->project_name ";

        $users = (array) $this->getContactList();
        if (count($users)) {
            $emailManager = new w2p_Output_EmailManager($this->_AppUI);
            $body = $emailManager->getProjectNotify($this, $isNotNew);

            foreach ($users as $row) {
                $mail = new w2p_Utilities_Mail;
                $mail->To($row['contact_email'], true);
                $mail->Subject($subject);
                $mail->Body($body, isset($GLOBALS['locale_char_set']) ? $GLOBALS['locale_char_set'] : '');
                $mail->Send();
            }
        }
        return '';
    }

    /**
     * The projects the user may see (only active ones by default).
     *
     * @param bool $activeOnly
     */
    public function getAllowedProjects($userId, $activeOnly = true)
    {

        $q = $this->_getQuery();
        $q->addTable('projects', 'pr');
        $q->addQuery('pr.project_id, project_color_identifier, project_name, project_start_date, project_end_date, project_company, project_parent');
        if ($activeOnly) {
            $q->addWhere('project_active = 1');
        }
        $q->addGroup('pr.project_id');
        $q->addOrder('project_name');
        $q = $this->setAllowedSQL($userId, $q, null, 'pr');

        return $q->loadHashList('project_id');
    }

    /**
     * The project's contacts the user may see, by contact id; when Contacts is
     * active.
     */
    public function getContactList()
    {
        if ($this->_AppUI->isActiveModule('contacts') && canView('contacts')) {
            $q = $this->getQuery();
            $q->addTable('contacts', 'c');
            $q->addQuery('c.*, d.dept_id');
            $q->addQuery('contact_display_name as contact_name');

            $q->leftJoin('departments', 'd', 'd.dept_id = c.contact_department');
            $q->addQuery('dept_name');

            $q->addJoin('project_contacts', 'pc', 'pc.contact_id = c.contact_id', 'inner');
            $q->addWhere('pc.project_id = ' . (int) $this->project_id);

            $q->addWhere('
				(contact_private=0
					OR (contact_private=1 AND contact_owner=' . (int) $this->_AppUI->user_id . ')
					OR contact_owner IS NULL OR contact_owner = 0
				)');

            $department = new CDepartment;
            $department->overrideDatabase($this->_query);
            //TODO: We need to convert this from static to use ->overrideDatabase() for testing.
            $q = $department->setAllowedSQL($this->_AppUI->user_id, $q);

            return $q->loadHashList('contact_id');
        }
    }

    /**
     * Use getContactList().
     *
     * @deprecated
     */
    public static function getContacts($notUsed, $projectId)
    {
        trigger_error("CProject::getContacts has been deprecated in v3.0 and will be removed in v6.0. Please use CProject->getContactList() instead.", E_USER_NOTICE);

        $project = new CProject();
        //TODO: We need to convert this from static to use ->overrideDatabase() for testing.
        $project->project_id = $projectId;

        return $project->getContactList();
    }

    /**
     * The project's departments, when Departments is active and the user can
     * view it.
     */
    public function getDepartmentList()
    {
        if ($this->_AppUI->isActiveModule('departments') && canView('departments')) {
            $q = $this->_getQuery();
            $q->addTable('departments', 'a');
            $q->addTable('project_departments', 'b');
            $q->addQuery('a.dept_id, a.dept_name, a.dept_phone');
            $q->addWhere('a.dept_id = b.department_id and b.project_id = ' . (int) $this->project_id);

            $department = new CDepartment();
            $department->overrideDatabase($this->_query);
            $q = $department->setAllowedSQL($this->_AppUI->user_id, $q);

            return $q->loadHashList('dept_id');
        }
    }

    /**
     * getDepartmentList() for each of the projects, in one query: project id
     *   => dept id => dept_id, dept_name and dept_phone, by department id.
     *   null when getDepartmentList() would give nothing (Departments
     *   inactive, or the user may not view it).
     *
     * @param list<int> $projectIds
     *
     * @return array<int, array<int|string, array<string, mixed>>>|null
     */
    public function departmentListsOf(array $projectIds): ?array
    {
        if (!($this->_AppUI->isActiveModule('departments') && canView('departments'))) {
            return null;
        }
        $lists = array_fill_keys(array_map('intval', $projectIds), array());
        if (array() === $lists) {
            return $lists;
        }
        // getDepartmentList()'s query and permissions, for all the projects.
        $q = $this->_getQuery();
        $q->addTable('departments', 'a');
        $q->addTable('project_departments', 'b');
        $q->addQuery('b.project_id, a.dept_id, a.dept_name, a.dept_phone');
        $q->addWhere('a.dept_id = b.department_id');
        $q->addWhereIn('b.project_id', array_keys($lists));
        $q->addOrder('b.project_id, a.dept_id');

        $department = new CDepartment();
        $department->overrideDatabase($this->_query);
        $q = $department->setAllowedSQL($this->_AppUI->user_id, $q);

        foreach ($q->loadList() as $row) {
            $projectId = (int) $row['project_id'];
            unset($row['project_id']);
            $lists[$projectId][$row['dept_id']] = $row;
        }

        return $lists;
    }

    /**
     * The project's forums, when Forums is active and the user can view it.
     */
    public function getForumList()
    {
		if ($this->_AppUI->isActiveModule('forums') && canView('forums')) {
			$q = $this->_getQuery();
			$q->addTable('forums');
			$q->addQuery('forum_id, forum_project, forum_description, forum_owner,
                forum_name, forum_message_count, forum_created, forum_updated,
				project_name, project_color_identifier, project_id, user_id');
            $q->addJoin('projects', 'p', 'project_id = forum_project', 'inner');
            $q->addWhere('forum_project = ' . (int) $this->project_id);
            $q->addJoin('users', 'u', 'u.user_id = forum_owner');
            $q->addOrder('forum_project, forum_name');

            return $q->loadHashList('forum_id');
        }
    }

    /**
     * Use getForumList().
     *
     * @deprecated
     */
    public static function getForums($notUsed, $projectId)
    {
        trigger_error("CProject::getForums has been deprecated in v3.0 and will be removed in v6.0. Please use CProject->getForumList() instead.", E_USER_NOTICE);

        $project = new CProject();
        //TODO: We need to convert this from static to use ->overrideDatabase() for testing.
        $project->project_id = $projectId;

        return $project->getForumList();
    }

    /**
     * The project's company id.
     */
    public function company()
    {
        $this->load();
        return $this->project_company;
    }

    /**
     * Use company().
     *
     * @deprecated
     */
    public static function getCompany($projectId)
    {
        trigger_error("CProject::getCompany has been deprecated in v3.1 and will be removed in v6.0. Please use CProject->company() instead.", E_USER_NOTICE);

        $project = new CProject();
        $project->project_id = $projectId;

        return $project->company();
    }

    /**
     * The billing codes of a company and those for all companies, id => name,
     * active and deleted.
     */
    public static function getBillingCodes($companyId)
    {
        $q = new w2p_Database_Query();
        $q->addTable('billingcode');
        $q->addQuery('billingcode_id, billingcode_name');
        $q->addOrder('billingcode_name');
        $q->addWhere('(billingcode_company = 0 OR billingcode_company = ' . (int) $companyId . ')');

        return $q->loadHashList();
    }

    /**
     * The users who own a project, user id => name.
     */
    public static function getOwners()
    {

        $q = new w2p_Database_Query();
        $q->addTable('projects', 'p');
        $q->addQuery('user_id, contact_display_name');
        $q->leftJoin('users', 'u', 'u.user_id = p.project_owner');
        $q->leftJoin('contacts', 'c', 'c.contact_id = u.user_contact');
        $q->addOrder('contact_first_name, contact_last_name');
        $q->addWhere('user_id > 0');
        $q->addWhere('p.project_owner IS NOT NULL');

        return $q->loadHashList();
    }

    /**
     * Stores the project's last task, actual end date and task count.
     *
     * @return void
     */
    public static function updateTaskCache($project_id, $task_id, $project_actual_end_date, $project_task_count)
    {
        $project_id = (int) $project_id;
        if ($project_id && $task_id) {
            $q = new w2p_Database_Query();
            $q->addTable('projects');
            $q->addUpdate('project_last_task', $task_id);
            $q->addUpdate('project_actual_end_date', $project_actual_end_date);
            $q->addUpdate('project_task_count', $project_task_count);
            $q->addWhere('project_id = ' . (int) $project_id);
            $q->exec();

            self::updatePercentComplete($project_id);
        }
    }

    /**
     * Use updateTaskCache().
     *
     * @deprecated
     *
     * @return void
     */
    public static function updateTaskCount($projectId, $taskCount)
    {
        trigger_error("CProject::updateTaskCount has been deprecated in v2.3 and will be removed in v6.0. Please use CProject::updateTaskCache instead.", E_USER_NOTICE);

        if ((int) $projectId) {
            $project = new CProject();
            $project->load($projectId);
            $project->project_task_count = $taskCount;
            $project->store();

            self::updatePercentComplete($projectId);
        }
    }

    /**
     * Note that this returns the *count* of projects.  If this is zero, it is
     *   evaluated as false, otherwise it is considered true.
     *
     * @param int $projectId
     *
     * @return mixed
     */
    public function hasChildProjects($projectId = 0)
    {
        $project_id = ($projectId) ? ($this->project_original_parent ? $this->project_original_parent : $this->project_id) : $projectId;

        $q = $this->_getQuery();
        $q->addTable('projects');
        $q->addQuery('COUNT(project_id)');
        $q->addWhere('project_original_parent = ' . (int) $project_id);
        $q->addWhere('project_id <> ' . (int) $project_id);

        return $q->loadResult();
    }

    /**
     * Use CTask::getTaskCount().
     *
     * @deprecated
     */
    public static function hasTasks($projectId, $override = null)
    {
        trigger_error("CProject::hasTasks() has been deprecated in v3.0 and will be removed in v6.0. Please use CTask->getTaskCount() instead.", E_USER_NOTICE);

        $task = new CTask();
        $task->overrideDatabase($override);
        return $task->getTaskCount($projectId);
    }

    /**
     * Stores the hours logged on the project's tasks.
     *
     * @return void
     */
    public static function updateHoursWorked($project_id)
    {
        $project_id = (int) $project_id;

        $q = new w2p_Database_Query();
        $q->addTable('task_log');
        $q->addTable('tasks');
        $q->addQuery('ROUND(SUM(task_log_hours),2)');
        $q->addWhere('task_log_task = task_id AND task_project = ' . $project_id);
        $worked_hours =  floatval($q->loadResult());
        $worked_hours = rtrim($worked_hours, '.');
        $q->clear();

        $q->addTable('projects');
        $q->addUpdate('project_worked_hours', $worked_hours);
        $q->addWhere('project_id = ' . $project_id);
        $q->exec();

        self::updatePercentComplete($project_id);
    }

    /**
     * Stores the project's percent complete, from its top-level tasks weighted
     * by duration.
     *
     * @return void
     */
    public static function updatePercentComplete($project_id)
    {
        if (!$project_id) {
            return;
        }
        $working_hours = (w2PgetConfig('daily_working_hours') ? w2PgetConfig('daily_working_hours') : 8);

        $q = new w2p_Database_Query();
        $q->addTable('projects');
        $q->addQuery('SUM(t1.task_duration * t1.task_percent_complete * IF(t1.task_duration_type = 24, ' . $working_hours . ', t1.task_duration_type)) / SUM(t1.task_duration * IF(t1.task_duration_type = 24, ' . $working_hours . ', t1.task_duration_type)) AS project_percent_complete');
        $q->addJoin('tasks', 't1', 'projects.project_id = t1.task_project', 'inner');
        $q->addWhere('project_id = ' . (int) $project_id . ' AND t1.task_id = t1.task_parent');
        $q->addWhere('task_status <> -1');
        $project_percent_complete = $q->loadResult();
        $q->clear();

        $task = new CTask();
        $project_scheduled_hours = $task->getHoursScheduled($project_id);

        $q->addTable('projects');
        $q->addUpdate('project_percent_complete', $project_percent_complete);
        $q->addUpdate('project_scheduled_hours', $project_scheduled_hours);
        $q->addWhere('project_id = ' . (int) $project_id);
        $q->exec();

        /** @var w2p_Core_CAppUI $AppUI */
        global $AppUI;
        CTask::storeTokenTask($AppUI, $project_id);
    }

    /**
     * This is an unnecessary function as of v2.x. Instead of calculating this on
     *   demand every single time, we calculate it when a Task is created or deleted
     *   and then store it on the projects table. Then we can just return that column.
     *
     * Also, we have to do the check below just in case the object hasn't been
     *   loaded.
     *
     * @deprecated
     */
    public function getTotalProjectHours()
    {
        trigger_error("CProject->getTotalProjectHours() has been deprecated in v3.0 and will be removed in v6.0. Please use the project_scheduled_hours column instead.", E_USER_NOTICE);

        if ('' == $this->project_name)
        {
            $this->load($this->project_id);
        }

        return $this->project_scheduled_hours;
    }

    //TODO: this method should be moved to CTaskLog
    /**
     * The project's task logs, with the filters chosen.
     *
     * @param int|string $user_id       only this user's logs; 0 for everyone's
     * @param bool       $hide_inactive
     * @param bool       $hide_complete
     * @param int|string $cost_code     only this billing code's logs; 0 for all
     */
    public function getTaskLogs($notUsed, $projectId, $user_id = 0, $hide_inactive = false, $hide_complete = false, $cost_code = 0)
    {
        $q = $this->_getQuery();
		$q->addTable('task_log');
        $q->addTable('projects', 'pr');
		$q->addQuery('DISTINCT task_log.*, user_username, t.*');
//BEGIN: We can probably drop these lines, the fields are unneeded
		$q->addQuery("contact_display_name AS real_name");
        $q->addJoin('users', 'u', 'user_id = task_log_creator');
        $q->addJoin('contacts', 'ct', 'contact_id = user_contact');
//END: We can probably drop these lines, the fields are unneeded
        $q->addQuery('contact_display_name as contact_name');
        $q->addQuery('contact_display_name as task_log_creator');
		$q->addQuery('billingcode_name as task_log_costcode, billingcode_category');
		$q->addJoin('tasks', 't', 'task_log_task = t.task_id');
		
		$q->addJoin('billingcode', 'b', 'task_log.task_log_costcode = billingcode_id');

		$q->addWhere('task_project = ' . (int) $projectId);
		// The user and billing code come from the Task Logs tab's filters
		// (the request and the session): only their ids go into the SQL.
		$user_id = (int) $user_id;
		$cost_code = (int) $cost_code;
		if ($user_id > 0) {
			$q->addWhere('task_log_creator = ' . $user_id);
		}
		if ($hide_inactive) {
			$q->addWhere('task_status>=0');
		}
		if ($hide_complete) {
			$q->addWhere('task_percent_complete < 100');
		}
		if ($cost_code > 0) {
			$q->addWhere('billingcode_id = ' . $cost_code);
		}
		$q->addOrder('task_log_date');
		$q->addOrder('task_log_created');
		$q = $this->setAllowedSQL($this->_AppUI->user_id, $q, 'task_project');

		return $q->loadList();
	}

    /**
     * How Smart Search searches projects.
     *
     * @return array
     */
    public function hook_search() {
        $search['table'] = 'projects';
        $search['table_alias'] = 'p';
        $search['table_module'] = 'projects';
        $search['table_key'] = 'p.project_id'; // primary key in searched table
        $search['table_link'] = 'index.php?m=projects&a=view&project_id='; // first part of link
        $search['table_title'] = 'Projects';
        $search['table_orderby'] = 'project_name';
        $search['search_fields'] = array(
            'p.project_id', 'p.project_name',
            'p.project_short_name', 'p.project_location', 'p.project_description',
            'p.project_url', 'p.project_demo_url'
        );
        $search['display_fields'] = $search['search_fields'];
        $search['table_joins'] = array(
            array(
                'table' => 'project_contacts',
                'alias' => 'pc',
                'join' => 'p.project_id = pc.project_id'
            )
        );

        return $search;
    }

    /**
     * TODO: Everything below this is UGLY and needs cleanup.
     *
     * @param bool $active_only
     */
    public function getStructuredProjects($active_only = false)
    {
        $st_projects = array(0 => '');

        $q = $this->getQuery();
        $q->addTable('projects');
        $q->addJoin('companies', '', 'projects.project_company = company_id', 'inner');
        $q->addQuery('DISTINCT(projects.project_id), project_name, project_parent, project_company, project_start_date, project_end_date');
        if ($this->project_original_parent) {
            $q->addWhere('project_original_parent = ' . (int) $this->project_original_parent);
        }
        if ($this->project_status >= 0) {
            $q->addWhere('project_status = ' . (int) $this->project_status);
        }
        if ($active_only) {
            $q->addWhere('project_active = 1');
        }
        $q->addOrder('project_start_date, project_end_date');

        $obj = new CCompany();
        $obj->overrideDatabase($this->_query);
        $q = $obj->setAllowedSQL($this->_AppUI->user_id, $q);

        $dpt = new CDepartment();
        $dpt->overrideDatabase($this->_query);
        $q = $dpt->setAllowedSQL($this->_AppUI->user_id, $q);

        $q->leftJoin('project_departments', 'pd', 'pd.project_id = projects.project_id' );
        $q->leftJoin('departments', 'd', 'd.dept_id = pd.department_id' );

        $st_projects = $q->loadList();
        $tnums = count($st_projects);
        for ($i = 0; $i < $tnums; $i++) {
            $st_project = $st_projects[$i];
            if (($st_project['project_parent'] == $st_project['project_id'])) {
                $this->show_st_project($st_project);
                $this->find_proj_child($st_projects, $st_project['project_id']);
            }
        }

        return $this->st_projects_arr;
    }

    /**
     * Adds a project's subprojects to the list, all the way down.
     *
     * @param int $level
     *
     * @return void
     */
    public function find_proj_child(&$tarr, $parent, $level = 0) {
        $level++;
        $n = count($tarr);
        for ($x = 0; $x < $n; $x++) {
            if ($tarr[$x]['project_parent'] == $parent && $tarr[$x]['project_parent'] != $tarr[$x]['project_id']) {
                $this->show_st_project($tarr[$x], $level);
                $this->find_proj_child($tarr, $tarr[$x]['project_id'], $level);
            }
        }
    }

    /**
     * Adds a project to the list, at its level.
     *
     * @param int $level
     *
     * @return void
     */
    protected function show_st_project(&$a, $level = 0) {
        $this->st_projects_arr[] = array($a, $level);
    }

    /**
     * Every project, by id, with its parent left empty when it is its own.
     */
    public function getProjects()
    {
        $st_projects = array(0 => '');

        $q = $this->_getQuery();
        $q->addTable('projects');
        $q->addQuery('project_id, project_name, project_parent');
        $q->addOrder('project_name');
        $st_projects = $q->loadHashList('project_id');

        $this->reset_project_parents($st_projects);
        return $st_projects;
    }

    /**
     * Empties the parent of each project that is its own parent.
     *
     * @return void
     */
    protected function reset_project_parents(&$projects)
    {
        foreach ($projects as $key => $project) {
            if ($project['project_id'] == $project['project_parent'])
                $projects[$key][2] = '';
        }
    }

    /**
     * The number of projects in each status (of a company, or all).
     */
    public function getProjectsByStatus($company_id = 0)
    {
        $q = $this->_getQuery();
        $q->addTable('projects', 'pr');
        // DISTINCT: setAllowedSQL() joins project_departments, which repeats a
        // project that belongs to several departments.
        $q->addQuery('project_status, count(DISTINCT pr.project_id) as count');
        $q->addWhere('project_active = 1');
        if ($company_id > 0) {
            $q->addWhere('project_company = ' . (int) $company_id);
        }
        $q->addGroup('project_status');
        // The index is the project id: passing 'project_company' applied the
        // user's project allow/deny lists to company ids, so denied projects
        // were still counted on the status tabs.
        $q = $this->setAllowedSQL($this->_AppUI->user_id, $q, 'pr.project_id', 'pr');

        $statuses = $q->loadList(-1, 'project_status');
        foreach ($statuses as $key => $array) {
            $statuses[$key] = $array['count'];
        }

        return $statuses;
    }

    /**
     * A project's own history entries carry its id, so they appear on its
     * History tab next to the changes to its tasks, files and so on.
     *
     * @return int
     */
    protected function getProjectId()
    {
        return (int) $this->project_id;
    }
}

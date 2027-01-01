<?php
/**
 * @package web2project\modules\core
 *
 * @todo refactor static methods
 */

class CEvent extends w2p_Core_BaseObject
{
    public $event_id = null;
    public $event_name = null;
    // @todo this should be event_start_datetime to take advantage of our templating
    public $event_start_datetime = null;
    // @todo this should be event_end_datetime to take advantage of our templating
    public $event_end_datetime = null;
    public $event_parent = null;
    public $event_description = null;
    public $event_times_recuring = null;
    public $event_recurs = null;
    public $event_remind = null;
    public $event_icon = null;
    public $event_owner = null;
    public $event_project = null;
    public $event_private = null;
    public $event_type = null;
    public $event_notify = null;
    public $event_cwd = null;
    public $event_created = null;
    public $event_updated = null;
    public $event_creator = null;

    /** {@inheritDoc} */
    public function __construct()
    {
        parent::__construct('events', 'event_id', 'events');
    }

    /**
     * Loads the event.
     *
     * @deprecated - this has a different method signature than the others
     */
    public function loadFull($event_id, $notUsed = null) {
        return $this->load($event_id);
    }

    /** {@inheritDoc} */
    public function canView()
    {
        if (!parent::canView()) {
            return false;
        }
        // @todo This should eventually check to see if the user is *any* of the invitees instead of just the owner
        if ($this->event_private && ($this->event_owner != $this->_AppUI->user_id)) {
            return false;
        }
        if ($this->event_project && !$this->_perms->checkModuleItem('projects', 'view', $this->event_project)) {
            return false;
        }
        return true;
    }

    /**
     * Edit permission, the right to see the stored event (its owner when it
     * is private, its project), and, when the event is saved as private, being
     * its owner. bind() fills the object from the request, so the stored
     * event is checked separately (GHSA-67h6-cg3r-w65f).
     */
    public function canEdit()
    {
        if (!parent::canEdit() || !$this->canViewStored()) {
            return false;
        }

        if ($this->event_private && ($this->event_owner != $this->_AppUI->user_id)) {
            return false;
        }

        return true;
    }

    /**
     * Delete permission and the right to see the stored event
     * (GHSA-67h6-cg3r-w65f). Deleting a project deletes all of its events,
     * other users' private ones included (BaseObject::deleteWithProject()).
     */
    public function canDelete($notUsed = '', $oid = null, $joins = null)
    {
        return parent::canDelete($notUsed, $oid, $joins) && $this->canViewStored();
    }

    /** {@inheritDoc} */
    public function isValid()
    {
        if ($this->event_start_datetime > $this->event_end_datetime) {
            $this->fieldError('event_end_datetime', 'startAfterEnd');
        }

        return (count($this->_error)) ? false : true;
    }

    /** {@inheritDoc} */
    protected function hook_preDelete()
    {
        // Records the id that hook_postDelete() uses to remove custom field values.
        parent::hook_preDelete();

        $q = $this->_getQuery();
        $q->setDelete('user_events');
        $q->addWhere('event_id = ' . (int) $this->event_id);
        $q->exec();

        return $this;
    }

    /**
     * How Smart Search searches events.
     *
     * @return array
     */
    public function hook_search()
    {
        $search['table'] = 'events';
        $search['table_alias'] = '';
        $search['table_module'] = 'events';
        $search['table_key'] = 'event_id'; // primary key in searched table
        $search['table_link'] = 'index.php?m=events&a=view&event_id='; // first part of link
        $search['table_title'] = 'Events';
        $search['table_orderby'] = 'event_start_datetime';
        $search['search_fields'] = array(
            'event_name', 'event_description',
            'event_start_datetime', 'event_end_datetime'
        );
        $search['display_fields'] = $search['search_fields'];

        return $search;
    }

    /**
     * Calculating if an recurrent date is in the given period
     *
     * @param Date $start_date Start date of the period
     * @param Date $end_date End date of the period
     * @param Date $event_start_datetime Start date of the Date Object
     * @param Date $event_end_datetime End date of the Date Object
     * @param int $event_recurs Type of Recurrence
     * @param int $event_times_recuring Times of Recurrence
     * @param int $j Time of Recurrence
     *
     * @return array Calculated Start and End Dates for the recurrent Event for the given Period
     */
    public static function getRecurrentEventforPeriod($start_date, $end_date, $event_start_datetime, $event_end_datetime, $event_recurs, $event_times_recuring, $j)
    {

        //this array will be returned
        $transferredEvent = array();

        //create Date Objects for Event Start and Event End
        $eventStart = new w2p_Utilities_Date($event_start_datetime);
        $eventEnd = new w2p_Utilities_Date($event_end_datetime);

        //Time of Recurence = 0 (first occurence of event) has to be checked, too.
        if ($j > 0) {
            switch ($event_recurs) {
                case 1:
                    $eventStart->addSeconds(3600 * $j);
                    $eventEnd->addSeconds(3600 * $j);
                    break;
                case 2:
                    $eventStart->addDays($j);
                    $eventEnd->addDays($j);
                    break;
                case 3:
                    $eventStart->addDays(7 * $j);
                    $eventEnd->addDays(7 * $j);
                    break;
                case 4:
                    $eventStart->addDays(14 * $j);
                    $eventEnd->addDays(14 * $j);
                    break;
                case 5:
                    $eventStart->addMonths($j);
                    $eventEnd->addMonths($j);
                    break;
                case 6:
                    $eventStart->addMonths(3 * $j);
                    $eventEnd->addMonths(3 * $j);
                    break;
                case 7:
                    $eventStart->addMonths(6 * $j);
                    $eventEnd->addMonths(6 * $j);
                    break;
                case 8:
                    $eventStart->addMonths(12 * $j);
                    $eventEnd->addMonths(12 * $j);
                    break;
                default:
                    break;
            }
        }

        if ($start_date->compare($start_date, $eventStart) <= 0 && $end_date->compare($end_date, $eventEnd) >= 0) {
            // add temporarily moved Event Start and End dates to returnArray
            $transferredEvent = array($eventStart, $eventEnd);
        }

        // return array with event start and end dates for given period (positive case)
        // or an empty array (negative case)
        return $transferredEvent;
    }

    /**
     * The recurring events getEventsForPeriod() has read in this request, by
     *   query. Any write through w2p_Database_Query forgets them
     *   (forgetRecurringEvents()).
     *
     * @var array<string, array<int, array<string, mixed>>>
     */
    private static array $recurringEvents = array();

    /**
     * Forgets the recurring events read in this request, so the next
     *   getEventsForPeriod() reads them again.
     */
    public static function forgetRecurringEvents(): void
    {
        self::$recurringEvents = array();
    }

    /**
     * Utility function to return an array of events with a period
     *
     * @param Date            $start_date Start date of the period
     * @param Date            $end_date   End date of the period
     * @param string          $filter     'all', 'my' (invited to) or 'own' (owned), as the calendar's event filter
     * @param int|string|null $user_id    The user whose events these are (an id); the signed-in user when empty
     * @param int             $project_id Only events on this project
     * @param int             $company_id Only events on this company's projects
     *
     * @return array A list of events
     */
    public static function getEventsForPeriod($start_date, $end_date, $filter = 'all', $user_id = null, $project_id = 0, $company_id = 0)
    {
        /** @var w2p_Core_CAppUI $AppUI */
        global $AppUI;

        // convert to default db time stamp
		$raw_db_start = $start_date->format(FMT_DATETIME_MYSQL);
		$db_start = $AppUI->convertToSystemTZ($raw_db_start);
		$raw_db_end = $end_date->format(FMT_DATETIME_MYSQL);
		$db_end = $AppUI->convertToSystemTZ($raw_db_end);

        // The day view passes the user picked in its "Show Events for" list.
        $user_id = (int) $user_id ?: (int) $AppUI->user_id;

		$project = new CProject();
		if ($project_id) {
			$p = &$AppUI->acl();

			if ($p->checkModuleItem('projects', 'view', $project_id, $user_id)) {
				$allowedProjects = array('p.project_id = ' . (int)$project_id);
			} else {
				$allowedProjects = array('1=0');
			}
		} else {
			$allowedProjects = $project->getAllowedSQL($user_id, 'event_project');
		}

		//do similiar actions for recurring and non-recurring events
		$queries = array('q' => 'q', 'r' => 'r');

		foreach ($queries as $query_set) {
			$$query_set = new w2p_Database_Query();
			$$query_set->addTable('events', 'e');
			$$query_set->addQuery('distinct(e.event_id), e.*');
			$$query_set->addOrder('e.event_start_datetime, e.event_end_datetime ASC');

			$$query_set->leftJoin('projects', 'p', 'p.project_id =  e.event_project');
			$$query_set->leftJoin('project_departments', 'project_departments', 'p.project_id = project_departments.project_id OR project_departments.project_id IS NULL');
			$$query_set->leftJoin('departments', 'departments', 'departments.dept_id = project_departments.department_id OR dept_id IS NULL');
			// A company's Events tab ($company_id) shows only that company's
			// project events. The calendar's company filter (CalIdxCompany,
			// which the day, week and year views default to the user's
			// company) also keeps the events that have no project: personal
			// and private events belong to no company, and were hidden.
			$calendarCompany = (int) $AppUI->getState('CalIdxCompany');
			if ($company_id) {
				$$query_set->addWhere('project_company = ' . (int)$company_id);
			} elseif ($calendarCompany) {
				$$query_set->addWhere('(project_company = ' . $calendarCompany . ' OR e.event_project = 0)');
			}

			if (count($allowedProjects)) {
				$$query_set->addWhere('( ( ' . implode(' AND ', $allowedProjects) . ' ) ' . (($project_id || $company_id) ? '' : ' OR event_project = 0 ') . ')');
			}

			switch ($filter) {
				case 'my':
					$$query_set->addJoin('user_events', 'ue', 'ue.event_id = e.event_id AND ue.user_id = ' . (int) $user_id);
					$$query_set->addWhere('(ue.user_id = ' . (int)$user_id . ') AND (event_private = 0 OR event_owner=' . (int)$user_id . ')');
					break;
				case 'own':
					$$query_set->addWhere('event_owner =' . (int)$user_id);
					break;
				case 'all':     // this falls through on purpose
				default:
					$$query_set->addWhere('(event_private = 0 OR event_owner=' . (int)$user_id . ')');
			}

			if ($query_set == 'q') { // assemble query for non-recurring events
				$$query_set->addWhere('(event_recurs <= 0)');
				// following line is only good for *non-recurring* events
				$start = $$query_set->quote((string) $db_start);
				$end = $$query_set->quote((string) $db_end);
				$$query_set->addWhere('(event_start_datetime <= ' . $end . ' AND event_end_datetime >= ' . $start . ' OR event_start_datetime BETWEEN ' . $start . ' AND ' . $end . ')');
				$eventList = $$query_set->loadList();
			} elseif ($query_set == 'r') { // assemble query for recurring events
				$$query_set->addWhere('(event_recurs > 0)');
				// This query has no dates: a page with several calendars (the
				// day view and its three small months) asks it once.
				$recurringSql = (string) $$query_set->prepare();
				if (!array_key_exists($recurringSql, self::$recurringEvents)) {
					self::$recurringEvents[$recurringSql] = $$query_set->loadList();
				}
				$eventListRec = self::$recurringEvents[$recurringSql];
			}
		}

		//Calculate the Length of Period (Daily, Weekly, Monthly View)
		setlocale(LC_TIME, 'en');
		$periodLength = Date_Calc::dateDiff($start_date->getDay(), $start_date->getMonth(), $start_date->getYear(), $end_date->getDay(), $end_date->getMonth(), $end_date->getYear());
		setlocale(LC_ALL, $AppUI->user_lang);

		// AJD: Should this be going off the end of the array?  I don't think so.
		// If it should then a comment to that effect would be nice.
		for ($i = 0, $i_cmp = sizeof($eventListRec); $i < $i_cmp; $i++) {
			//note from merlinyoda: j=0 is the original event according to getRecurrentEventforPeriod
			// So, since the event is *recurring* x times, the loop condition should be j <= x, not j < x.
			// This way the original and all recurrances are covered.
			for ($j = 0, $j_cmp = intval($eventListRec[$i]['event_times_recuring']); $j <= $j_cmp; $j++) {
				// A day view shows every occurrence. A week or month view shows an
				// hourly event once, marked "(Hourly)", and every occurrence of
				// the others.
				$showsHourlyOnce = $periodLength > 1 && 1 == $eventListRec[$i]['event_recurs'];
				if ($showsHourlyOnce && $j > 0) {
					break;
				}

				$recEventDate = self::getRecurrentEventforPeriod($start_date, $end_date, $eventListRec[$i]['event_start_datetime'], $eventListRec[$i]['event_end_datetime'], $eventListRec[$i]['event_recurs'], $eventListRec[$i]['event_times_recuring'], $j);
				if ($showsHourlyOnce) {
					$eventListRec[$i]['event_name'] = $eventListRec[$i]['event_name'] . ' (' . $AppUI->_('Hourly') . ')';
				}

				// getRecurrentEventforPeriod() returns nothing for an occurrence
				// outside the period.
				if (sizeof($recEventDate) > 0) {
					$eList[0] = $eventListRec[$i];
					$eList[0]['event_start_datetime'] = $recEventDate[0]->format(FMT_DATETIME_MYSQL);
					$eList[0]['event_end_datetime'] = $recEventDate[1]->format(FMT_DATETIME_MYSQL);
					$eventList = array_merge($eventList, $eList);
				}
			}

		}

		$i = 0;
		foreach($eventList as $event) {
			$eventList[$i]['event_start_datetime'] = $AppUI->formatTZAwareTime($event['event_start_datetime'], '%Y-%m-%d %H:%M:%S');
			$eventList[$i]['event_end_datetime'] = $AppUI->formatTZAwareTime($event['event_end_datetime'], '%Y-%m-%d %H:%M:%S');
			$i++;
		}
		//return a list of non-recurrent and recurrent events
		return $eventList;
	}

	/**
	 * The event's attendees, user id => name.
	 */
	public function getAssigned() {
		$q = $this->_getQuery();
		$q->addTable('users', 'u');
		$q->addTable('user_events', 'ue');
		$q->addTable('contacts', 'con');
		$q->addQuery('u.user_id, contact_display_name');
		$q->addWhere('ue.event_id = ' . (int)$this->event_id);
		$q->addWhere('user_contact = contact_id');
		$q->addWhere('ue.user_id = u.user_id');

		return $q->loadHashList();
	}

	/**
	 *  I'm  not sure of the logic behind this method.  It was implemented in
	 * addedit.php but what it actually does is kind of a mess...
	 */
	public function getAssigneeList($assignee_list) {
		$q = $this->_getQuery();
		$q->addTable('users', 'u');
		$q->addTable('contacts', 'con');
		$q->addQuery('user_id, contact_display_name');
		$q->addWhere('user_id IN (' . implode(',', array_map('intval', explode(',', (string) $assignee_list))) . ')');
		$q->addWhere('user_contact = contact_id');

		return $q->loadHashList();
	}

	/**
	 * Replaces the event's attendees with these user ids.
	 *
	 * @return void
	 */
	public function updateAssigned($assigned) {
		// First remove the assigned from the user_events table
		$q = $this->_getQuery();
		$q->setDelete('user_events');
		$q->addWhere('event_id = ' . (int)$this->event_id);
		$q->exec();
		$q->clear();

		if (is_array($assigned) && count($assigned)) {

			foreach ($assigned as $uid) {
				if ($uid) {
					$q->addTable('user_events', 'ue');
					$q->addInsert('event_id', $this->event_id);
					$q->addInsert('user_id', (int) $uid);
					$q->exec();
					$q->clear();
				}
			}

			if ($msg = (new w2p_Database_Connection($GLOBALS['db']))->failureDescription('user_events', (int) $this->event_id)) {
				$this->_AppUI->setMsg($msg, UI_MSG_ERROR);
			}
		}
	}

	/**
	 * E-mails the attendees (and the owner, if they ask for it) about the new or
	 * changed event, and its clashes.
	 *
	 * @param bool $update
	 * @param bool $clash
	 *
	 * @return void
	 */
	public function notify($assignees, $update = false, $clash = false) {
		$mail_owner = $this->_AppUI->getPref('MAILALL');
		$assignee_list = explode(',', $assignees);
		$owner_is_assigned = in_array($this->event_owner, $assignee_list);
		if ($mail_owner && !$owner_is_assigned && $this->event_owner) {
			array_push($assignee_list, $this->event_owner);
		}
		// Remove any empty elements otherwise implode has a problem
		foreach ($assignee_list as $key => $x) {
			if (!$x) {
				unset($assignee_list[$key]);
			}
		}
		if (!count($assignee_list)) {
			return;
		}

		$q = $this->_getQuery();
		$q->addTable('users', 'u');
		$q->addTable('contacts', 'con');
		$q->addQuery('user_id, con.contact_id, contact_email');
        $q->addQuery('contact_display_name, contact_display_name as contact_name');
        $q->addWhere('u.user_contact = con.contact_id');
        $q->addWhere('user_id in (' . implode(',', array_map('intval', $assignee_list)) . ')');
        $users = $q->loadHashList('user_id');

        $mail = new w2p_Utilities_Mail();
        $type = $update ? $this->_AppUI->_('Event updated') : $this->_AppUI->_('New event');
        $mail->Subject($type . ': ' . $this->event_name);

        $emailManager = new w2p_Output_EmailManager($this->_AppUI);
        $body = $emailManager->getEventNotify($this, false, $users);

        $mail->Body($body, $this->_locale_char_set);
        foreach ($users as $user) {
            if (!$mail_owner && $user['user_id'] == $this->event_owner) {
                continue;
            }
            $mail->To($user['contact_email'], true);
            $mail->Send();
        }
    }

    /**
     * The users' events between the dates and times; false without users.
     */
    public function getEventsInWindow($start_date, $end_date, $start_time, $end_time, $users = null)
    {
        if (!isset($users)) {
            return false;
        }
        if (!count($users)) {
            return false;
        }

        // Now build a query to find matching events.
        $q = $this->_getQuery();
        $q->addTable('events', 'e');
        $q->addQuery("e.event_id, event_name, event_sequence, event_owner, event_description, " .
            "ue.user_id, event_cwd, event_start_datetime, event_end_datetime, event_updated, event_recurs, event_times_recuring");
        $q->addQuery('projects.project_id, projects.project_name');
        $q->addTable('events', 'e');
        $q->leftJoin('projects', 'projects', 'e.event_project = projects.project_id');
        $q->addJoin('user_events', 'ue', 'ue.event_id = e.event_id');
        $userList = implode(',', array_map('intval', $users));
        $q->addWhere('event_start_datetime >= ' . $q->quote((string) $start_date) .
            ' AND event_end_datetime <= ' . $q->quote((string) $end_date) .
            ' AND EXTRACT(HOUR_MINUTE FROM e.event_end_datetime) >= ' . $q->quote((string) $start_time) .
            ' AND EXTRACT(HOUR_MINUTE FROM e.event_start_datetime) <= ' . $q->quote((string) $end_time) .
            ' AND ( e.event_owner in (' . $userList . ') OR ue.user_id in (' . $userList . '))');

        return $q->loadList();
    }

    /** {@inheritDoc} */
    public function getAllowedRecords($uid, $fields = '*', $orderby = '', $index = null, $extra = null, $unused = '')
    {
        $oPrj = new CProject();
        $oPrj->overrideDatabase($this->_query);

        $aPrjs = $oPrj->getAllowedRecords($uid, 'projects.project_id, project_name', '', null, null, 'projects');

        if(is_array($extra)) {
	        if (count($aPrjs)) {
	            $buffer = '(event_project IN (' . implode(',', array_keys($aPrjs)) . ') OR event_project IS NULL OR event_project = \'\' OR event_project = 0)';

	            if ($extra['where'] != '') {
	                $extra['where'] = $extra['where'] . ' AND ' . $buffer;
	            } else {
	                $extra['where'] = $buffer;
	            }
	        } else {
	            // There are no allowed projects, so only allow events with no project.
	            if ($extra['where'] != '') {
	                $extra['where'] = $extra['where'] . ' AND (event_project IS NULL OR event_project = \'\' OR event_project = 0) ';
	            } else {
	                $extra['where'] = '(event_project IS NULL OR event_project = \'\' OR event_project = 0)';
	            }
	        }
    	}
        return parent::getAllowedRecords($uid, $fields, $orderby, $index, $extra);
    }

    /** {@inheritDoc} */
    public function bind($hash, $prefix = null, $checkSlashes = true, $bindAll = false)
    {
        $result = parent::bind($hash, $prefix, $checkSlashes, $bindAll);

        $this->event_start_datetime = $this->_AppUI->convertToSystemTZ($this->event_start_datetime);
        $this->event_end_datetime = $this->_AppUI->convertToSystemTZ($this->event_end_datetime);

        return $result;
    }

    /** {@inheritDoc} */
    protected function hook_preStore()
    {
        parent::hook_preStore();

        if (!$this->event_recurs) {
            $this->event_times_recuring = 0;
        } else {
            //If the event recurs then set the end date day to be equal to the start date day and keep the hour:minute of the end date
            //so that the event starts recurring from the start day onwards n times after the start date for the period given
            //Meaning: The event end date day is useless as far as recurring events are concerned.

            $start_date = new w2p_Utilities_Date($this->event_start_datetime);
            $end_date = new w2p_Utilities_Date($this->event_end_datetime);
            $hour = $end_date->getHour();
            $minute = $end_date->getMinute();
            $end_date->setDate($start_date->getDate());
            $end_date->setHour($hour);
            $end_date->setMinute($minute);
            $this->event_end_datetime = $end_date->format(FMT_DATETIME_MYSQL);
        }

        // ensure changes to check boxes and select lists are honoured
        $this->event_private = (int) $this->event_private;
        $this->event_type = (int) $this->event_type;
        $this->event_cwd = (int) $this->event_cwd;
        $stored = $this->storedValues(array('event_creator', 'event_owner', 'event_private'));
        if (is_array($stored)) {
            // An update keeps the creator. Only the owner (or a System admin)
            // hands the event to someone else or changes whether it is
            // private: anyone with Events edit could reassign a public event
            // to themselves and make it private, hiding it from its owner.
            $this->event_creator = (int) $stored['event_creator'];
            if ((int) $stored['event_owner'] != (int) $this->_AppUI->user_id && !$this->_perms->checkModule('system', 'edit')) {
                $this->event_owner = (int) $stored['event_owner'];
                $this->event_private = (int) $stored['event_private'];
            } else {
                $this->event_owner = (int) $this->event_owner ? $this->event_owner : (int) $stored['event_owner'];
            }
        } else {
            $this->event_creator = (int) $this->event_creator ? $this->event_creator : $this->_AppUI->user_id;
            $this->event_owner = (int) $this->event_owner ? $this->event_owner : $this->_AppUI->user_id;
        }

        $q = $this->_getQuery();
        $this->event_updated = $q->dbfnNowWithTZ();

        return $this;
    }

    /** {@inheritDoc} */
    protected function hook_preCreate()
    {
        parent::hook_preCreate();

        $q = $this->_getQuery();
        $this->event_created = $q->dbfnNowWithTZ();

        return $this;
    }

    /** {@inheritDoc} */
    protected function hook_postStore()
    {
        // The attendees come from the form; a save without them (from code)
        // keeps the current ones.
        if (isset($_POST['event_assigned'])) {
            $this->updateAssigned(explode(',', $_POST['event_assigned']));
        }

        if (isset($_POST['mail_invited']) && isset($_POST['event_assigned'])) {
            $this->notify($_POST['event_assigned'], ($this->_event=='Update' ? true : false));
        }

        return parent::hook_postStore();
    }

    /** {@inheritDoc} */
    protected function  hook_postUpdate()
    {
        parent::hook_postUpdate();

        $q = $this->_query;
        /*
         * TODO: I don't like that we have to run an update immediately after the store
         *   but I don't have a better solution at the moment.
         *                                      ~ caseydk 2012 Aug 04
         */
        $q->addTable('events');
        $q->addUpdate('event_sequence', "event_sequence+1", false, true);
        $q->addUpdate('event_updated', "'" . $q->dbfnNowWithTZ() . "'", false, true);
        $q->addWhere('event_id = ' . (int) $this->event_id);
        $q->exec();

        return $this;
    }

    /**
     * The user's events for the calendar.
     */
    public function hook_calendar($userId)
    {
        return $this->getCalendarEvents($userId);
    }

    /**
     * The user's events in the next $days days, with each repeat of a
     * recurring one.
     *
     * @param int $days
     *
     * @return array
     */
    public function getCalendarEvents($userId, $days = 30)
    {
        $eventList = array();

        $now   = time();
        $nowFormatted = date('Y-m-d H:i:s', $now);
        $Ndays = $now + $days * 24 * 60 * 60;
        $NdaysFormatted = date('Y-m-d H:i:s', $Ndays);

        $events = $this->getEventsInWindow($nowFormatted, $NdaysFormatted, '0000', '2359', array($userId));

        $start = new w2p_Utilities_Date($nowFormatted);
        $end   = new w2p_Utilities_Date($NdaysFormatted);

        foreach($events as $event) {
            for ($j = 0 ; $j <= $event['event_recurs']; $j++) {
                $myDates = self::getRecurrentEventforPeriod($start, $end, $event['event_start_datetime'], $event['event_end_datetime'],
                                $event['event_recurs'], $event['event_times_recuring'], $j);
                /*
                 * This list of fields - id, name, description, startDate, endDate,
                 * updatedDate - are named specifically for the iCal creation.
                 * If you change them, it's probably going to break.  So don't do that.
                 */
                $url = W2P_BASE_URL . '/index.php?m=events&a=view&event_id=' . $event['event_id'];
                $eventList[] = array('id' => $event['event_id'], 'name' => $event['event_name'],
                            'sequence' => $event['event_sequence'], 'description' => $event['event_description'],
                            'startDate' => $myDates[0]->format(FMT_DATETIME_MYSQL), 'endDate' => $myDates[1]->format(FMT_DATETIME_MYSQL),
                            'updatedDate' => $event['event_updated'], 'url' => $url,
                            'project_id' => $event['project_id'], 'project_name' => $event['project_name']);
            }
        }

        return $eventList;
    }

    /**
     * This is used in the day event page to make sure we're marking the right hours.
     *
     * @param w2p_Utilities_Date $this_date
     * @param w2p_Utilities_Date $end_date
     * @param int $increment
     *
     * @return int
     */
    public function calculateRows($this_date, $end_date, $increment)
    {
        $start_hour = w2PgetConfig('cal_day_start');
        $end_hour = w2PgetConfig('cal_day_end');

        $calendar_end = clone $this_date;
        $calendar_end->hour = $end_hour;

        $ends_later = $calendar_end->compare($end_date, $calendar_end);

        if (1 == $ends_later) {
            $count = ($end_hour - $start_hour) * 60 / $increment;
        } else {
            $count = (($end_date->getHour() * 60 + $end_date->getMinute()) -
                    ($this_date->getHour() * 60 + $this_date->getMinute())) / $increment;
        }

        return $count;
    }

    /**
     * Does nothing any more: returns false.
     *
     * @deprecated
     * @return false
     */
    public function checkClash()
    {
        return false;
    }
}

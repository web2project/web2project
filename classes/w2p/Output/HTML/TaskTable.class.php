<?php
/**
 * This class helps us build simple task table for the various modules. Using this ensures we have similar layouts and
 *   styles across the board. You can always hardcode your own.
 *
 * @package web2project\output\html
 * @author  D. Keith Casey, Jr. <contrib@caseysoftware.com>
 */

class w2p_Output_HTML_TaskTable extends w2p_Output_ListTable
{
    protected $task = null;
    /** @var string */
    protected $filter = 'all';
    protected $user_id = null;
    /**
     * The user ids assigned to each task of the rows being built, read once
     *   for the list by buildRows() when the filter needs them.
     *
     * @var array<int, array<int, true>>|null
     */
    private ?array $assigneeIds = null;
    /**
     * The assignees of each task of the rows being built, for the Assignees
     *   column, read once for the list by buildRows().
     *
     * @var array<int, list<array{user_id: int, contact_name: mixed}>>|null
     */
    private ?array $assigneeNames = null;

    /**
     * A task list for a task (its subtasks) or for all tasks.
     */
    public function __construct($AppUI, $task = null)
    {
        $this->task = (is_null($task)) ? new CTask() : $task;

        parent::__construct($AppUI);
    }

    /**
     * Sets which tasks the list shows ("deepchildren" by default) and whose
     * they are.
     *
     * @return void
     */
    public function setFilters($filters, $user_id)
    {
        $this->filter = ('' == $filters) ? 'deepchildren' : $filters;
        $this->user_id = $user_id;
    }

    /**
     * The header row; in the project designer it starts with a select-all box.
     */
    public function buildHeader($fields = array(), $sortable = false, $m = '')
    {
        $header = parent::buildHeader($fields, $sortable, $m);

        if ('projectdesigner' == $m) {
            $checkAll = '<th width="1"><input type="checkbox" onclick="select_all_rows(this, \'selected_task[]\')" name="multi_check" aria-label="' . $this->_AppUI->_('Select all') . '"/></th></tr>';
            $header = str_replace('</tr>', $checkAll, $header);
        }

        return $header;
    }

    /**
     * Whether the task passes the list's filter (mine, unfinished, unassigned
     * and so on).
     */
    protected function showRow($rowData)
    {
        switch($this->filter) {
            case 'all':
            case 'deepchildren':
                return true;
            case 'myproj':
                return ($rowData['project_owner'] == $this->user_id);
            case 'mycomp':
                return ($rowData['project_company'] == $this->_AppUI->user_company);
            case 'allunfinished':
                return ($rowData['task_percent_complete'] < 100);
            case 'taskcreated':
                return ($rowData['task_creator'] == $this->user_id);
            case 'taskowned':
                return ($rowData['task_owner'] == $this->user_id);
            case 'my':
                $assignees = $this->assigneeIdsOf($rowData['task_id']);
                return (array_key_exists($this->user_id, $assignees));
            case 'myunfinished':
                $assignees = $this->assigneeIdsOf($rowData['task_id']);
                return (array_key_exists($this->user_id, $assignees) && $rowData['task_percent_complete'] < 100);
            case 'unassigned':
                $assignees = $this->assigneeIdsOf($rowData['task_id']);
                return (count($assignees)) ? false : true;
        }

        return false;
    }

    /**
     * The rows, as ListTable builds them. For the filters that look at who a
     *   task is assigned to, and for the Assignees column, the assignees of
     *   all the rows' tasks are read in one query first, not one for each
     *   row.
     */
    public function buildRows($allRows, $customLookups = array())
    {
        $this->assigneeIds = null;
        $this->assigneeNames = null;
        if (is_array($allRows) && count($allRows) > 0) {
            $taskIds = array();
            foreach ($allRows as $row) {
                $taskIds[] = (int) $row['task_id'];
            }
            if (in_array($this->filter, array('my', 'myunfinished', 'unassigned'), true)) {
                $this->assigneeIds = $this->task->assigneeIdsOf($taskIds);
            }
            if (in_array('task_assignees', $this->_fieldKeys, true)) {
                $this->assigneeNames = $this->task->assigneeNamesOf($taskIds);
            }
        }
        try {
            return parent::buildRows($allRows, $customLookups);
        } finally {
            $this->assigneeIds = null;
            $this->assigneeNames = null;
        }
    }

    /**
     * The users assigned to the task, as the keys of an array, as assignees()
     *   gives them; from the list read by buildRows() when there is one.
     *
     * @return array<int|string, mixed>
     */
    protected function assigneeIdsOf($taskId): array
    {
        if (null !== $this->assigneeIds) {
            return $this->assigneeIds[(int) $taskId] ?? array();
        }

        return $this->task->assignees($taskId);
    }

    /**
     * The row colour's meaning as a visible badge, so it doesn't rest on
     * colour alone. Forced colours drop the row fill; the badge still names
     * the state.
     *
     * @param string $class the row class from w2pFindTaskComplete()
     *
     * @return string
     */
    protected function statusText($class)
    {
        $states = array(
            ''           => 'Future Task',
            'active'     => 'Started and on time',
            'done'       => 'Done',
            'notstarted' => 'Should have started',
            'late'       => 'Overdue',
            'inactive'   => 'Inactive',
        );
        $label = $states[(string) $class] ?? $states[''];

        return ' <span class="badge rounded-pill text-bg-light border ms-1 w2p-task-status">' . $this->_AppUI->_($label) . '</span>';
    }

    /**
     * A task's row, or an empty string when the filter or the user's
     * permissions leave it out.
     */
    public function buildRow($rowData, $customLookups = array())
    {
        if (!$this->showRow($rowData)) {
            return '';
        }

        $_obj = new CTask();
        $_obj->task_id = $rowData['task_id'];
        if (!$_obj->canView() || !$_obj->canAccessStored()) {
            return '';
        }

        $this->stageRowData($rowData);
        // Inactive tasks get their own colour (from Klaus Buecher (opto), 8db88ce5).
        if (isset($rowData['task_status']) && -1 == $rowData['task_status']) {
            $class = 'inactive';
        } else {
            $class = w2pFindTaskComplete($rowData['task_start_date'], $rowData['task_end_date'], $rowData['task_percent_complete']);
        }

        $row = '<tr class="'.$class.'">';
        $row .= $this->_buildCells(array('edit' => 'task_id', 'pin' => 'task_id', 'log' => 'task_id'));
        foreach ($this->_fieldKeys as $column) {
            if ('task_name' == $column ) {
                $prefix = $suffix = '';

                $_depth = isset($rowData['depth']) ? $rowData['depth'] : 0;
                $_children = isset($rowData['children']) ? $rowData['children'] : 0;

                if ($_depth > 1) {
                    $prefix .= str_repeat('&nbsp;', ($_depth - 1) * 4) . '<img src="' . w2PfindImage('corner-dots.gif') . '" alt="" />';
                }
                if ($_children > 0) {
                    $prefix .= '<img src="' . w2PfindImage('icons/collapse.gif') . '" alt="" />&nbsp;';
                }
                if ('' != $rowData['task_description'] ) {
                    // raw: keep the description's own capitalisation
                    $prefix .= w2PtoolTip($this->_AppUI->_('Task Description'), $rowData['task_description'], true);
                    $suffix .= w2PendTip();
                }
                if ($rowData['task_milestone']) {
                    $suffix .= '&nbsp;' . '<img src="' . w2PfindImage('icons/milestone.gif') . '" alt="' . $this->_AppUI->_('Milestone') . '" />';
                }
                // The name is escaped here and the cell built here, because
                // createCell() escapes _name values (#546) and this one
                // carries markup (indent, tooltip, milestone icon).
                $name = $this->escape($rowData[$column]);
                if (1 == $rowData['task_dynamic'] || $rowData['task_milestone']) {
                    $name = '<b>' . $name . '</b>';
                }

                $row .= '<td class="_name"><a href="?m=tasks&a=view&task_id=' . (int) $rowData['task_id'] . '">' . $prefix . $name . $suffix . '</a>' . $this->statusText($class) . '</td>';
                continue;
            }
            if ('task_assignees' == $column) {
                $parsed = array();
                $assignees = (null !== $this->assigneeNames)
                    ? ($this->assigneeNames[(int) $rowData['task_id']] ?? array())
                    : CTask::byAssigneeName($this->task->assignees($rowData['task_id']));
                foreach ($assignees as $assignee) {
                    $parsed[] = '<a href="?m=users&a=view&user_id=' . (int) $assignee['user_id'] . '">' . $this->escape($assignee['contact_name']) . '</a>';
                }
                $rowData[$column] = implode(', ', $parsed);
            }
            // the Tasks (Inactive) tab's rows (loadAll) have no user_task_priority
            $row .= $this->createCell($column, $rowData[$column] ?? '', $customLookups);
        }
        if ('projectdesigner' == $this->module) {
            $row .= '<td class="data"><input type="checkbox" name="selected_task[]" value="' . $rowData['task_id'] . '" aria-label="' . $this->_AppUI->_('Select') . ' ' . $this->escape($rowData['task_name']) . '"/></td>';
        }
        $row .= '</tr>';

        return $row;
    }
}
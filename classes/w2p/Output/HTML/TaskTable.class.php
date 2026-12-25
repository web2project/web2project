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
                $assignees = $this->task->assignees($rowData['task_id']);
                return (array_key_exists($this->user_id, $assignees));
            case 'myunfinished':
                $assignees = $this->task->assignees($rowData['task_id']);
                return (array_key_exists($this->user_id, $assignees) && $rowData['task_percent_complete'] < 100);
            case 'unassigned':
                $assignees = $this->task->assignees($rowData['task_id']);
                return (count($assignees)) ? false : true;
        }

        return false;
    }

    /**
     * The row colour's meaning as text, so it doesn't rest on colour alone.
     * The states that need attention are shown; the rest are for screen
     * readers only, since the dates and % complete already show them.
     *
     * @param string $class the row class from w2pFindTaskComplete()
     *
     * @return string
     */
    protected function statusText($class)
    {
        $states = array(
            ''           => array('Future Task', false),
            'active'     => array('Started and on time', false),
            'done'       => array('Done', false),
            'notstarted' => array('Should have started', true),
            'late'       => array('Overdue', true),
            'inactive'   => array('Inactive', true),
        );
        list($label, $visible) = $states[(string) $class] ?? $states[''];
        $cssClass = $visible ? 'badge rounded-pill text-bg-light border ms-1 w2p-task-status' : 'visually-hidden';

        return ' <span class="' . $cssClass . '">' . $this->_AppUI->_($label) . '</span>';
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
                $assignees = $this->task->assignees($rowData['task_id']);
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
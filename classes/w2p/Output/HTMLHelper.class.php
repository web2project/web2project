<?php

/**
 * @package web2project\output
 * @author  D. Keith Casey, Jr. <caseydk@users.sourceforge.net>
 */

class w2p_Output_HTMLHelper extends w2p_Output_HTML_Base
{
    /** @var array */
    protected $tableRowData = array();

    /**
     * The objects this helper has loaded for its cells, keyed by class and id:
     *   each with whether load() accepted it. A list shows the same company,
     *   task or owner on many rows, and they don't change while a page is
     *   built, so each is loaded once.
     *
     * @var array<string, array{0: bool, 1: w2p_Core_BaseObject}>
     */
    private array $loaded = array();

    /** @var array<int, CContact> each user's contact, by user id */
    private array $contactsByUser = array();

    /** @var array<mixed>|null the TaskDurationType list, read on first use */
    private ?array $durationTypes = null;

    /**
     * Does nothing any more.
     *
     * @deprecated
     * @param \w2p_Core_CAppUI $AppUI
     * @param array $contactList
     * @return string
     */
    public static function renderContactList(w2p_Core_CAppUI $AppUI, array $contactList)
    {
        return '';
    }

    /**
     * A module's table of contacts, with the columns its contacts view is set
     * to show.
     *
     * @param array $contactList
     */
    public function renderContactTable($moduleName, array $contactList)
    {
        $module = new w2p_System_Module();
        $fields = $module->loadSettings('contacts', $moduleName.'_view');

        if (0 == count($fields)) {
            $fieldList = array('contact_name', 'contact_email', 'contact_phone', 'dept_name');
            $fieldNames = array('Name', 'Email', 'Phone', 'Department');

            $module->storeSettings('contacts', $moduleName.'_view', $fieldList, $fieldNames);
            $fields = array_combine($fieldList, $fieldNames);
        }

        $listTable = new w2p_Output_ListTable($this->AppUI);

        $output  = $listTable->startTable('contacts-' . $moduleName . '_view');
        $output .= $listTable->buildHeader($fields);
        $output .= $listTable->buildRows($contactList);
        $output .= $listTable->endTable();

        return $output;
    }

    /**
     * Sets the row the next cells are built from.
     *
     * @return void
     */
    public function stageRowData($myArray) {
        $this->tableRowData = $myArray;
    }

    /**
     * createColumn is handy because it can take any input $fieldName and use
     *   its suffix to determine how the field should be displayed.
     *
     * This allows us to treat project_description, task_description,
     *   company_description, or even some_other_crazy_wacky_description in
     *   exactly the same way without additional lines of code or configuration.
     *   If you want to do your own, feel free... but this is probably easier.
     *
     * Examples: _budget, _date, _name, _owner
     *
     * This may not work for things like company_type or project_type which are
     *   actually just references to look up tables, ... but should work on
     *   fields like project_company, dept_company because we still have a 
     *   common suffix.
     *
     * @note I'm kind of annoyed about the complexity and sheer number of
     *   paths of this method but overall I think it's laid out reasonably
     *   well. I think the more important part is that I've been able to
     *   encapsulate it all here instead of spreading it all over the modules
     *   and views.
     *
     * @param array $custom
     * @return string
     */
    public function createCell($fieldName, $value, $custom = array()) {
        if ('' == $value) {
            return '<td>-</td>';
        }

        list($cell, $suffix, $additional) = $this->buildCellContent($fieldName, $value, $custom);

        $begin = '<td '.$additional.'class="'.$suffix.'">';
        $end = '</td>';
        // Long text wraps at a readable width, however wide the table is.
        if ('_description' == $suffix) {
            $cell = '<div class="w2p-prose">' . $cell . '</div>';
        }

        return $begin . $cell . $end;
    }

    /**
     * Formats a value exactly like createCell() but wrapped in a <span> so it
     * can be used outside of a table, for example in a definition list.
     *
     * @param string $fieldName
     * @param mixed  $value
     * @param array  $custom
     *
     * @return string
     */
    public function createValue($fieldName, $value, $custom = array()) {
        if ('' == $value) {
            return '<span>-</span>';
        }

        list($cell, $suffix, $additional) = $this->buildCellContent($fieldName, $value, $custom);

        return '<span '.$additional.'class="'.$suffix.'">' . $cell . '</span>';
    }

    /**
     * A cell's content, chosen by the field name's suffix.
     *
     * @param string $fieldName
     * @param mixed  $value
     * @param array  $custom
     *
     * @return array the formatted content, the class names and any additional attributes
     */
    protected function buildCellContent($fieldName, $value, $custom = array()) {
        $additional = '';

        $pieces = explode('_', $fieldName);
        $prefix = $pieces[0];
        $suffix = '_'.end($pieces);

        if ($fieldName == 'project_actual_end_date') {
            $suffix='_actual';
        }

        switch ($suffix) {
//BEGIN: object-based linkings
/*
 * TODO: The following cases are likely to change once we have an approach to 
 *   handle module-level objects and their proper mapping/linkings.
*/
            case '_company':
            case '_contact':
            case '_task':
                $module = substr($suffix, 1);
                $class  = 'C'.ucfirst($module);

                if (!(int) $value) {
                    $cell = '-';
                    break;
                }
                list($found, $obj) = $this->loadOnce($class, $value);
                if (!$found) {
                    $cell = '-';
                    break;
                }
                $link = '?m='. w2p_pluralize($module) .'&a=view&'.$module.'_id='.(int) $value;
                $cell = '<a href="'.$link.'">'.$this->escape($obj->{"$module".'_name'}).'</a>';
                $suffix .= ' _name';
                break;
            case '_department':
                $module = substr($suffix, 1);
                $class  = 'C'.ucfirst($module);

                if (!(int) $value) {
                    $cell = '-';
                    break;
                }
                list($found, $obj) = $this->loadOnce($class, $value);
                if (!$found) {
                    $cell = '-';
                    break;
                }
                /**
                 * This is a branch separate from _company, _contact, etc above because although the module is called
                 *   departments, the fields are dept_id and dept_name. :(
                 *                                                              ~ caseydk, Dec 11 2013
                 */
                $link = '?m='. w2p_pluralize($module) .'&a=view&dept_id='.(int) $value;
                $cell = '<a href="'.$link.'">'.$this->escape($obj->dept_name).'</a>';
                $suffix .= ' _name';
                break;
            case '_folder':
                list(, $obj) = $this->loadOnce('CFile_Folder', $value);
                $foldername = ($value) ? $obj->file_folder_name : 'Root';
                $image = '<img src="'.w2PfindImage('folder5_small.png', 'files').'" alt="" />';
                $link = '?m=files&tab=4&folder=' . (int) $value;
                $cell = '<a href="'.$link.'">' . $image . ' ' . $this->escape($foldername) . '</a>';
                $suffix .= ' _name';
                break;
            case '_user':
            case '_username':
                $obj = $this->contactOfUser($this->tableRowData['user_id']);
                $link = '?m=users&a=view&user_id='.$this->tableRowData['user_id'];
                $cell = '<a href="'.$link.'">'.$this->escape($obj->user_username).'</a>';
                break;
//END: object-based linkings

/*
 * TODO: These two prefix adjustments are an ugly hack because our departments 
 *   table doesn't follow the same convention as every other table we have. 
 *   This needs to be fixed in v4.0 - caseydk 13 Feb 2012
 */
            case '_name':
                $prefix = ($prefix == 'project_short')  ? 'project' : $prefix;
                $prefix = ($prefix == 'dept')  ? 'department' : $prefix;
                $page   = 'view';
                $link   = '?m='. w2p_pluralize($prefix) .'&a='.$page.'&';
                $link   = ($prefix == 'message') ? '?m=forums&a='.$page . '&' : $link;
                $prefix = ($prefix == 'department') ? 'dept' : $prefix;
                $link  .= $prefix.'_id='.$this->tableRowData[$prefix.'_id'];
                $link  .= ($prefix == 'task_log') ? '&tab=1&task_id='.$this->tableRowData['task_id'] : '';
                $icon   = ($fieldName == 'file_name') ? '<img src="' . 
                    w2PfindImage(getIcon($this->tableRowData['file_type']), 'files') . '" alt="" />&nbsp;' : '';
                $cell   = '<a href="'.$link.'">'.$icon.$this->escape($value).'</a>';
//TODO: task_logs are another oddball..
                $cell = ($prefix == 'task_log') ? str_replace('task_logs', 'tasks', $cell) : $cell;
                break;
            case '_author':
            case '_creator':
            case '_owner':
            case '_updator':
                if ((int) $value) {
                    $obj = $this->contactOfUser($value);
                    $suffix .= ' nowrap';
                    $link = '?m=users&a=view&user_id='.$value;
                    $cell = '<a href="'.$link.'">'.$this->escape($obj->contact_display_name).'</a>';
                } else {
                    $cell = $this->escape($value);
                }
                break;
                // The above are all contact/user display names, the below are numbers.
            case '_count':
            case '_hours':
                $cell = $value;
                break;
            case '_duration':
                // The unit comes from the row (a caller without row data
                // passes it in the value).
                if (null === $this->durationTypes) {
                    $this->durationTypes = w2PgetSysVal('TaskDurationType');
                }
                $durnTypes = $this->durationTypes;
                $type = $this->tableRowData['task_duration_type'] ?? null;
                $cell = $value . ' ' . $this->AppUI->_((null !== $type && isset($durnTypes[$type])) ? $durnTypes[$type] : '');
                break;
            case '_size':
                $cell = file_size($value);
                break;
            case '_budget':
                $cell = w2PgetConfig('currency_symbol');
                $cell .= formatCurrency($value, $this->AppUI->getPref('CURRENCYFORM'));
                break;
            case '_url':
                $value = str_replace(array('"', '"', '<', '>'), '', $value);
                $cell = w2p_url($value);
                break;
            case '_email':
                $cell = w2p_email($value);
                break;
            case '_birthday':
            case '_date':
                if (!intval($value)) {
                    $myDate = null;
                } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', trim((string) $value))) {
                    // A date without a time (a birthday, a DATE column) is a
                    // calendar day, not a UTC instant: shifting it into the
                    // user's zone showed 04/Jul as 03/Jul west of UTC.
                    $myDate = new w2p_Utilities_Date(trim((string) $value));
                } else {
                    $myDate = new w2p_Utilities_Date($this->AppUI->formatTZAwareTime($value, '%Y-%m-%d %T'));
                }
                $cell = $myDate ? $myDate->format($this->df) : '-';
                break;
            case '_actual':
                $end_date = intval($this->tableRowData['project_end_date']) ? new w2p_Utilities_Date($this->tableRowData['project_end_date']) : null;
                $actual_end_date = intval($this->tableRowData['project_actual_end_date']) ? new w2p_Utilities_Date($this->tableRowData['project_actual_end_date']) : null;

                $style = '';
                if (!empty($end_date)) {
                    if (($actual_end_date > $end_date)) {
                        // overdue
                        $style = 'class="w2p-late"';
                    } else {
                        // on time
                        $style = 'class="w2p-on-time"';
                    }
                }

                if ($actual_end_date) {
                    $cell = '<a href="?m=tasks&a=view&task_id=' . $this->tableRowData['project_last_task'] . '" ' . $style . '>' . $actual_end_date->format($this->df) . '</a>';
                } else {
                    $cell = '-';
                }
                break;
            case '_created':
            case '_datetime':
            case '_update':
            case '_updated':
                if ('1000-01-01 00:00:00' == $value) {
                    $cell = '-';
                } else {
                    $value = $this->AppUI->formatTZAwareTime($value, '%Y-%m-%d %T');
                    $myDate = new w2p_Utilities_Date($value);
                    $cell = $myDate->format($this->dtf);
                }
                break;
            case '_description':
                $cell = w2p_textarea($value);
                break;
            case '_priority':
                $cell = w2PpriorityIcon($value, ('project' == $prefix) ? 'ProjectPriority' : 'TaskPriority');
                break;
            case '_complete':
            case '_assignment':
            case '_allocated':
            case '_allocation':
                $cell = round((float) $value).'%';
                break;
            case '_password':
                $cell = '('.$this->AppUI->_('hidden').')';
                break;
            case '_version':
                // non-numeric versions show 0.00 (100 * 'abc' is a TypeError)
                $cell = number_format(round((float) $value, 2), 2);
                break;
            case '_identifier':
                $additional = 'style="background-color:#'.$this->escape($value).'; color:'.bestColor($value).'" ';
                $cell = $this->tableRowData['project_percent_complete'].'%';
                break;
            case '_project':
                $module = substr($suffix, 1);
                $class  = 'C'.ucfirst($module);

                if (!(int) $value) {
                    $cell = '-';
                    break;
                }
                list($found, $obj) = $this->loadOnce($class, $value);
                if (!$found) {
                    $cell = '-';
                    break;
                }
                $color = $obj->project_color_identifier;
                $link = '?m='. w2p_pluralize($module) .'&a=view&'.$module.'_id='.(int) $value;
                $cell = '<span style="background-color:#'.$this->escape($color).'; padding: 3px"><a href="'.$link.'" style="color:'.bestColor($color) .'">'.$this->escape($obj->{"$module".'_name'}).'</a></span>';
                $suffix .= ' _name';
                break;
            case '_assignees':
                $cell = $value;
                break;
            case '_problem':
                if ($value) {
                    $cell  = '<a href="?m=tasks&a=index&f=all&project_id=' . $this->tableRowData['project_id'] . '">';
                    $cell .= w2PshowImage('icons/dialog-warning5.png', 16, 16, 'Problem', 'Problem');
                    $cell .= '</a>';
                } else {
                    $cell = '-';
                }
                break;
            default:
                // A value that isn't in the field's list (old data, or a list that
                // changed) shows empty, without a warning.
                $value = (isset($custom[$fieldName])) ? ($custom[$fieldName][$value] ?? '') : $value;
                $cell = htmlspecialchars((string) $value, ENT_QUOTES);
        }

        return array($cell, $suffix, $additional);
    }

    /**
     * The object of $class with id $id, as a new object's load($id) leaves it
     *   (without the hooks: see loadWithoutHooks()), and whether it was
     *   accepted (a row that isn't there or that the user may not see is
     *   refused). Each class and id is loaded once.
     *
     * @template T of w2p_Core_BaseObject
     * @param class-string<T> $class
     * @param mixed $id
     *
     * @return array{0: bool, 1: T}
     */
    private function loadOnce(string $class, $id): array
    {
        $key = $class . ':' . (is_scalar($id) ? (string) $id : '');
        if (!isset($this->loaded[$key])) {
            $obj = new $class();
            // The cells show the row's own fields (a name, a colour), not
            // what load()'s hooks add (a task's or project's budget).
            $found = (bool) $obj->loadWithoutHooks($id);
            $this->loaded[$key] = array($found, $obj);
        }
        /** @var array{0: bool, 1: T} $loaded */
        $loaded = $this->loaded[$key];

        return $loaded;
    }

    /**
     * The contact of a user, as findContactByUserid() leaves a new CContact;
     *   each user is looked up once.
     *
     * @param mixed $userId
     */
    private function contactOfUser($userId): CContact
    {
        $key = is_scalar($userId) ? (int) $userId : 0;
        if (!isset($this->contactsByUser[$key])) {
            $contact = new CContact();
            $contact->findContactByUserid($userId);
            $this->contactsByUser[$key] = $contact;
        }

        return $this->contactsByUser[$key];
    }

    /**
     * Use createCell().
     *
     * @deprecated
     */
    public function createColumn($fieldName, $value) {
        trigger_error("The method createColumn has been deprecated in v3.0 and will be removed in v6.0. Please use createCell instead.", E_USER_NOTICE );

        return $this->createCell($fieldName, $value[$fieldName]);
    }

    /**
     * Formats a field of a row by its name's suffix.
     *
     * @deprecated
     *
     * @param \w2p_Core_CAppUI $AppUI
     * @return string
     */
    public static function renderColumn(w2p_Core_CAppUI $AppUI, $fieldName, $row)
    {
        global $w2Pconfig;
        trigger_error("The static method renderColumn has been deprecated and will be removed in v6.0.", E_USER_NOTICE);

        $last_underscore = strrpos($fieldName, '_');
        $suffix = ($last_underscore !== false) ? substr($fieldName, $last_underscore) : $fieldName;
        $s = '';

        switch ($suffix) {
            case '_creator':
            case '_owner':
                $s = CContact::getContactByUserid($row[$fieldName]);
                break;
            case '_budget':
                $s = $w2Pconfig['currency_symbol'];
                $s .= formatCurrency($row[$fieldName], $AppUI->getPref('CURRENCYFORM'));
                break;
            case '_url':
                $s = w2p_url($row[$fieldName]);
                break;
            case '_date':
                $df = $AppUI->getPref('SHDATEFORMAT');
                $myDate = intval($row[$fieldName]) ? new w2p_Utilities_Date($row[$fieldName]) : null;
                $s = ($myDate ? $myDate->format($df) : '-');
                break;
            default:
                $s = htmlspecialchars($row[$fieldName], ENT_QUOTES);
        }

        return '<td nowrap="nowrap">' . (string) $s . '</td>';
    }
}
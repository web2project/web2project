<?php
/**
 * This class helps us build simple list table for the various modules. Using
 *   this ensures we have similar layouts and styles across the board. You can
 *   always hardcode your own.
 *
 * @package web2project\output
 * @author  D. Keith Casey, Jr. <contrib@caseysoftware.com>
 */

class w2p_Output_ListTable extends w2p_Output_HTMLHelper
{
    protected $_AppUI = null;
    /** @var string */
    protected $module = '';

    /** @var array */
    protected $_fieldKeys = array();
    /** @var array */
    protected $_fieldNames = array();

    /** @var int */
    public $cellCount = 0;
    /** @var array */
    protected $_before = array();
    /** @var array */
    protected $_after  = array();
    /** @var string */
    protected $_divider = '';

    /**
     * A list table, built in pieces: header, rows, then end.
     */
    public function __construct($AppUI)
    {
        $this->_AppUI = $AppUI;

        parent::__construct($AppUI);
    }

    /**
     * The table's opening tag, in a .table-responsive wrapper.
     *
     * @param string $id
     * @param string $classes
     *
     * @return string
     */
    public function startTable(string $id = '', string $classes = 'tbl list')
    {
        $_id = ('' == $id) ? '' : 'id="' . $id . '"';
        $_classes = 'class="' . $classes . '"';

        // A list wider than its card scrolls inside it (.table-responsive)
        // instead of pushing the whole page sideways. endTable() closes it.
        return "<div class=\"table-responsive\"><table {$_id} {$_classes}>";
    }

    /**
     * The header row for the fields (column => heading), sortable if asked.
     *
     * @param array  $fields
     * @param bool   $sortable
     * @param string $m
     *
     * @return string
     */
    public function buildHeader($fields = array(), $sortable = false, $m = '')
    {
        $this->_fieldKeys = array_keys($fields);
        $this->_fieldNames = array_values($fields);
        $this->module = $m;

        $cells = '';
        foreach ($this->_fieldNames as $index => $name) {
            $link = ($sortable) ? '<a href="?m=' . $this->module . '&orderby=' . $this->_fieldKeys[$index] . '" class="hdr">' : '';
            // A column configured with no title (the to-do list's percent
            // column) still gets a name, for screen readers only.
            if ('' === trim((string) $name)) {
                $link .= $this->hiddenColumnName($this->_fieldKeys[$index]);
            } else {
                $link .= w2p_column_title($name, $this->_AppUI);
            }
            $link .= ($sortable) ? '</a>' : '';
            $cells .= '<th>' . $link . '</th>';
        }

        $this->cellCount = count($this->_before) + count($fields) + count($this->_after);

        return '<thead><tr>' . $this->_buildIconHeaders($this->_before) .
                $cells . $this->_buildIconHeaders($this->_after) . '</tr></thead>';
    }

    /**
     * A visually hidden name for a column with no title, from its field:
     * task_percent_complete becomes "Percent Complete".
     *
     * @param string $field
     *
     * @return string
     */
    protected function hiddenColumnName($field)
    {
        $pieces = explode('_', (string) $field);
        if (count($pieces) > 1) {
            array_shift($pieces);
        }

        return '<span class="visually-hidden">' . $this->_AppUI->_(ucwords(implode(' ', $pieces))) . '</span>';
    }

    /**
     * Headers for the icon columns (edit, pin, add log...): their name is
     * visually hidden, so the column isn't an empty header for screen
     * readers.
     *
     * @param array $columns type => field, as given to addBefore()/addAfter()
     *
     * @return string
     */
    protected function _buildIconHeaders($columns)
    {
        $names = array('edit' => 'Edit', 'pin' => 'Pin', 'log' => 'Add Log', 'select' => 'Select',
            'url' => 'Link', 'watch' => 'Watch');
        $headers = '';
        foreach (array_keys($columns) as $type) {
            $name = isset($names[$type]) ? $names[$type] : 'Actions';
            $headers .= '<th><span class="visually-hidden">' . $this->_AppUI->_($name) . '</span></th>';
        }

        return $headers;
    }

    /**
     * The rows, with a heading row before each group when addDividers() is on;
     * an empty-list row when there are none.
     *
     * @param array $customLookups
     *
     * @return string
     */
    public function buildRows($allRows, $customLookups = array())
    {
        $body = '';

        if (count($allRows) > 0) {
            $_init = '';
            foreach ($allRows as $row) {
                // group rows under a heading only when addDividers() was called
                if ('' != $this->_divider) {
                    if ($_init != $row[$this->_divider]) {
                        $body .= $this->_addDivider($row);
                    }
                    $_init = $row[$this->_divider];
                }
                $body .= $this->buildRow($row, $customLookups);
            }
        } else {
            $body .= $this->buildEmptyRow();
        }

        return '<tbody>' . $body . '</tbody>';
    }

    /**
     * One row: the before cells, a cell per field, then the after cells.
     *
     * @param array $customLookups
     *
     * @return string
     */
    public function buildRow($rowData, $customLookups = array())
    {
        $this->stageRowData($rowData);

        $row = '<tr>';
        $row .= $this->_buildCells($this->_before);
        foreach ($this->_fieldKeys as $column) {
            $row .= $this->createCell($column, $rowData[$column] ?? '', $customLookups);
        }
        $row .= $this->_buildCells($this->_after);
        $row .= '</tr>';

        return $row;
    }

    /**
     * Groups the rows by this field, with a heading row before each group.
     *
     * @param string $key
     *
     * @return void
     */
    public function addDividers($key = '')
    {
        $this->_divider = $key;
    }
    /**
     * The heading row printed above each group of rows by addDividers().
     * Any key ending in _project (file_project, link_project, risk_project,
     * ...) groups by project: the heading is the project's name in its
     * colour, from the row's project_name and project_color_identifier.
     *
     * @return string
     */
    protected function _addDivider($row)
    {
        $key = (string) $this->_divider;
        if ('_project' !== substr($key, -strlen('_project'))) {
            return '';
        }

        $style = 'text-align: left; border: outset 2px #eeeeee;';
        $project_id = (int) ($row[$key] ?? 0);
        if ($project_id) {
            $color = (string) ($row['project_color_identifier'] ?? '');
            $style .= 'background-color:#' . htmlspecialchars($color, ENT_QUOTES, 'UTF-8') . ';color:' . bestColor($color);
            $link = './index.php?m=projects&a=view&project_id=' . $project_id;
            $name = $row['project_name'] ?? '';
        } else {
            $link = './index.php?m=projects';
            $name = $this->_AppUI->_('Not attached to a project');
        }
        // The link takes the cell's text colour, which bestColor() chose for the
        // project colour; the theme's link blue can be 2.5:1 on it.
        $content = '<a href="' . $link . '" class="w2p-divider-link">' . htmlspecialchars((string) $name, ENT_QUOTES, 'UTF-8', false) . '</a>';

        return '<tr><td colspan="' . $this->cellCount . '" style="' . $style . '">' . $content . '</td></tr>';
    }

    /**
     * Adds a cell before each row's fields, such as "edit" or "select".
     *
     * @param string $value
     *
     * @return void
     */
    public function addBefore($type, $value = '')
    {
        $this->_before[$type] = $value;
    }

    /**
     * Adds a cell after each row's fields, such as "edit" or "select".
     *
     * @param string $value
     *
     * @return void
     */
    public function addAfter($type, $value = '')
    {
        $this->_after[$type] = $value;
    }

    /**
     * The record's name for a row action's accessible name, so that "Edit"
     * says which record (WCAG 2.4.9): the row's <object>_name, where the
     * key field is <object>_id. Empty when the row has no such field.
     *
     * @param string $keyField
     *
     * @return string
     */
    protected function _rowName($keyField)
    {
        $pieces = explode('_', (string) $keyField);
        $name = $this->tableRowData[$pieces[0] . '_name'] ?? '';

        return is_scalar($name) ? trim((string) $name) : '';
    }

    /**
     * An action's accessible name: the action, then the record's name.
     *
     * @param string $action
     * @param string $keyField
     *
     * @return string
     */
    protected function _actionLabel($action, $keyField)
    {
        $label = trim($this->_AppUI->_($action) . ' ' . $this->_rowName($keyField));

        return htmlspecialchars($label, ENT_QUOTES, 'UTF-8', false);
    }

    /**
     * The extra cells (edit link, checkbox, radio, URL and so on) for the
     * current row.
     *
     * @param array $array
     *
     * @return string
     */
    protected function _buildCells($array = array())
    {
        $cells = '';

        /**
         * Note: We can't refactor the actual td/class stuff out to the return statement because we may have multiple
         *   inserted cells processed together.. and we need them to remain separate cells.
         */
        foreach ($array as $type => $value) {
            switch($type) {
                case 'edit':
                    // @note This module determination *only* works if you've followed our naming conventions.
                    $pieces = explode('_', $value);
                    $module    = w2p_pluralize($pieces[0]);
                    $contents  = '<td class="_'.$type.'">';
                    $contents .= '<a href="./index.php?m='.$module.'&a=addedit&' . $value . '=' . $this->tableRowData[$value] .'" aria-label="' . $this->_actionLabel('Edit', $value) . '">' .
                        w2PshowImage('icons/stock_edit-16.png', '16', '16') . '</a>';
                    $contents .= '</td>';
                    break;
                case 'select':
                    $contents  = '<td class="_'.$type.'">';
                    $contents .= '<input type="checkbox" value="' . $this->tableRowData[$value] . '" name="' . $value . '[]" aria-label="' . $this->_actionLabel('Select', $value) . '" />';
                    $contents .= '</td>';
                    break;
                case 'log':
                    $pieces = explode('_', $value);
                    $module    = w2p_pluralize($pieces[0]);
                    $contents  = '<td class="_'.$type.'">';
                    $contents .= '<a href="./index.php?m='.$module.'&a=view&tab=1&' . $value . '=' . $this->tableRowData[$value] .'" aria-label="' . $this->_actionLabel('Add Log', $value) . '">' .
                        w2PshowImage('icons/edit_add.png', '16', '16') . '</a>';
                    $contents .= '</td>';
                    break;
                case 'pin':
                    $pinned = !empty($this->tableRowData['task_pinned']);
                    $image = $pinned ? 'pin.gif' : 'unpin.gif';
                    $pin  = $pinned ? -1 : 1;
                    $pieces = explode('_', $value);
                    $module    = w2p_pluralize($pieces[0]);
                    $contents  = '<td class="_'.$type.'">';
                    $contents .= '<a href="./index.php?m='.$module.'&pin=' . $pin . '&' . $value . '=' . $this->tableRowData[$value] .'" aria-label="' . $this->_actionLabel($pinned ? 'Unpin' : 'Pin', $value) . '">' .
                        w2PshowImage('icons/' . $image, '16', '16') . '</a>';
                    $contents .= '</td>';
                    break;
                case 'url':
                    // The linked site opens without a handle on this tab
                    // (no reverse tabnabbing), as the other new-window links do.
                    $contents  = '<td class="_'.$type.'">';
                    $url = w2p_safe_url($this->tableRowData[$value]);
                    if ('' != $url) {
                        $contents .= '<a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8', false) . '" target="_blank" rel="noopener" aria-label="' . $this->_AppUI->_('Open link in a new window') . '">' .
                            w2PshowImage('forward.png', '16', '16') . '</a>';
                    }
                    $contents .= '</td>';
                    break;
                case 'watch':
                    $contents  = '<td class="_'.$type.'">';
                    $watchName = trim($this->_AppUI->_('Watch') . ' ' . ($this->tableRowData['forum_name'] ?? ''));
                    $contents .= '<input type="checkbox" name="forum_' .
                        $this->tableRowData[$value] . '"' .
                        ' aria-label="' . htmlspecialchars($watchName, ENT_QUOTES, 'UTF-8', false) . '" ' .
                        ($this->tableRowData['watch_user'] ? 'checked="checked"' : '') . ' />';
                    $contents .= '</td>';
                    break;
                default:
                    $contents = '<td></td>';
            }
            $cells .= $contents;
        }

        return $cells;
    }

    /**
     * The row that says there is nothing to list.
     *
     * @return string
     */
    public function buildEmptyRow()
    {
        $row = '<tr><td colspan="'.$this->cellCount.'">' .
                $this->_AppUI->_('No data available') . '</td></tr>';

        return $row;
    }

    /**
     * The table's closing tag.
     *
     * @return string
     */
    public function endTable()
    {
        return '</table></div>';
    }
}
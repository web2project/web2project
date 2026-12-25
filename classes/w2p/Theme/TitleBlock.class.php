<?php

/**
 * @package web2project\theme
 */

class w2p_Theme_TitleBlock {
    /**
     * @var string The main title of the page
     */
    public $title = '';
    /**
     * @var string The name of the icon used to the left of the title
     */
    public $icon = '';
    /**
     * @var string The name of the module that this title block is displaying in
     */
    public $module = '';
    /**
     * @var array An array of the table 'cells' to the right of the title block and for bread-crumbs
     */
    public $cells = null;
    /** @var array The cells beside the title, see addCell() */
    public $cells1 = array();
    /** @var array The cells beside the bread-crumbs, see addCrumbRight() */
    public $cells2 = array();
    /** @var array The bread-crumbs, link => array(label, icon) */
    public $crumbs = array();
    /** @var bool Whether the help link is shown */
    public $showhelp = false;
    /** @var int The number of filter forms so far, for their names */
    public $count = 0;
    /** @var string The delete button from addDeleteButton() */
    public $deleteButton = '';

    protected $_AppUI = null;
    protected $_w2Pconfig = null;
    /**
     * The constructor
     *
     * Assigns the title, icon, module and help reference.  If the user does not
     * have permission to view the help module, then the context help icon is
     * not displayed.
     *
     * @param string $icon
     * @param string $module
     */
    public function __construct($title, $icon = '', $module = '') {
        /** @var w2p_Core_CAppUI $AppUI */
        global $AppUI;
        $this->_AppUI = $AppUI;
        global $w2Pconfig;
        $this->_w2Pconfig = $w2Pconfig;

        $this->title = $title;
        $this->icon = $icon;
        $this->module = $module;
        $this->cells1 = array();
        $this->cells2 = array();
        $this->crumbs = array();
        $this->showhelp = canView('help');
        $this->count = 0;
    }
    /**
     * Adds a table 'cell' beside the Title string
     *
     * Cells are drawn from the right edge leftwards: the first cell added is
     * the rightmost one.
     *
     * @param string $data
     * @param string $attribs
     * @param string $prefix
     * @param string $suffix
     * @return void
     */
    public function addCell($data = '', $attribs = '', $prefix = '', $suffix = '') {
        $this->cells1[] = array($attribs, $data, $prefix, $suffix);
    }

    /**
     * The search box. $search is the term as the user typed it: it is
     * escaped here, so pass it unescaped (and to the query unescaped too,
     * through w2p_Database_Query::quoteLike()).
     *
     * @return void
     */
    public function addSearchCell($search)
    {
        $search = is_scalar($search) ? htmlspecialchars((string) $search, ENT_QUOTES) : '';
        // The label wraps the field: one cell, so the row can't wrap between
        // them, and the field is named by its label.
        $this->addCell('<form name="searchform" action="?m=' . $this->module . '" method="post" accept-charset="utf-8">' .
            '<label>' . $this->_AppUI->_('Search') . ': ' .
            '<input type="text" class="text" name="search_string" value="' . $search . '" /></label></form>');
    }

    /**
     * Adds a select that filters the page, submitted when it changes.
     *
     * @return void
     */
    public function addFilterCell($label, $field, $values, $value)
    {
        $form = 'filter' . $this->count;

        $this->addCell('<form action="?m=' . $this->module . '" method="post" name="'.$form.'" accept-charset="utf-8">' .
            '<label>' . $this->_AppUI->_($label) . ': ' .
            arraySelect($values, $field, 'size="1" class="text" data-w2p-autosubmit', $value, false) .
            '</label></form>');

        $this->count++;
    }

    /**
     * Adds a button that posts to $url.
     *
     * @return void
     */
    public function addButton($label, $url)
    {
        $button = '<input type="submit" class="button btn btn-primary btn-sm" value="' . $this->_AppUI->_($label) . '">';
        $form = '<form action="' . $url . '" method="post" accept-charset="utf-8">' . $button . '</form>';

        $this->addCell($form);
    }

    /**
     * Adds a table 'cell' to left-aligned bread-crumbs
     *
     * Cells are added from left to right.
     *
     * @param string $icon
     * @return void
     */
    public function addCrumb($link, $label, $icon = '') {
        $this->crumbs[$link] = array($label, $icon);
    }

    /**
     * Adds a crumb to view the record (no crumb without an id).
     *
     * @param mixed $module
     * @param mixed $key
     * @param string $a
     *
     * @return void
     */
    public function addViewLink($module, $key, $a = 'view')
    {
        // The key is a record id. After a failed save it can come from the
        // posted form, so only a number goes into the link.
        $key = (int) $key;
        if ($key) {
            $this->addCrumb('?m=' . w2p_pluralize($module) . '&a=' . $a .
                    '&' . $module . '_id=' . $key, 'view this ' . $module);
        }
    }

    /**
     * Adds a table 'cell' to the right-aligned bread-crumbs
     *
     * Cells are added from left to right.
     *
     * @param string $data
     * @param string $attribs
     * @param string $prefix
     * @param string $suffix
     * @return void
     */
    public function addCrumbRight($data = '', $attribs = '', $prefix = '', $suffix = '') {
        $this->cells2[] = array($attribs, $data, $prefix, $suffix);
    }
    /**
     * Creates a standarised, right-aligned delete bread-crumb and icon, in
     * the bar under the title.
     *
     * Core pages use addDeleteButton() and showDeleteButton() instead, which
     * put it at the bottom right of the record. This stays for add-ons.
     *
     * @param bool|string $canDelete whether the user may delete the record
     * @param string      $msg       why they may not
     * @return void
     */
    public function addCrumbDelete($title, $canDelete = '', $msg = '') {
        $this->addCrumbRight($this->_deleteLink($title, $canDelete, $msg));
    }

    /**
     * Adds the record's delete button. Unlike addCrumbDelete(), show() leaves
     * it out: the page calls showDeleteButton() after the record's details,
     * so it sits at their bottom right, away from the other buttons.
     *
     * @param bool|string $canDelete whether the user may delete the record
     * @param string      $msg       why they may not
     * @return void
     */
    public function addDeleteButton($title, $canDelete = '', $msg = '') {
        $this->deleteButton = $this->_deleteLink($title, $canDelete, $msg);
    }

    /**
     * Writes the button from addDeleteButton(), if there is one.
     *
     * @return void
     */
    public function showDeleteButton() {
        if ('' == $this->deleteButton) {
            return;
        }
        echo '<div class="w2p-record-actions">' . $this->deleteButton . '</div>';
        $this->deleteButton = '';
    }

    /**
     * The delete link; when the user can't delete, its title says why.
     *
     * @return string
     */
    protected function _deleteLink($title, $canDelete, $msg) {
        return '<a class="delete" href="javascript:delIt()" title="' . ($canDelete ? '' : $msg) . '"><div>' . $this->_AppUI->_($title) . '</div></a>';
    }
    /**
     * The drawing function
     */
    /**
     * Names the record the page shows or edits, for the page's <title>.
     *
     * @param string $name plain text
     *
     * @return w2p_Theme_TitleBlock
     */
    public function setObjectName($name)
    {
        w2p_Output_PageTitle::setObjectName($name);

        return $this;
    }

    /**
     * Prints the title block: the icon, title, cells and crumbs.
     *
     * @return void
     */
    public function show() {
        global $a;
        $m = $this->module;
        w2p_Output_PageTitle::setHeading($this->_AppUI->_($this->title, UI_OUTPUT_RAW));
        $this->loadExtraCrumbs($m, $a);

        $s = '';

        $s .= '<div class="module-title">';
        if ($this->icon) {
            $s .= '<div class="icon">';
            $s .= w2PshowImage($this->icon, '', '', '', '', $this->module);
            $s .= '</div>';
        }
        $s .= '<h1>' . $this->_AppUI->_($this->title) . '</h1>';

        // Cells are added right to left (the first one added is drawn at the
        // right edge, so a label added after its field shows before it).
        // Write them in the order they are seen, left to right, so the
        // reading and Tab order matches the screen.
        $s .= '<ul class="crumb-right">';
        foreach (array_reverse($this->cells1) as $c) {
            if ('' == $c[1]) {
                continue;
            }
            // A cell's prefix and suffix (usually a <form>) go inside its
            // <li>: a <ul> may only hold list items.
            $s .= '<li class="right"' . ($c[0] ? (' ' . $c[0]) : '') . '>';
            $s .= $c[2] ? $c[2] : '';
            $s .= $c[1] ? $c[1] : '&nbsp;';
            $s .= $c[3] ? $c[3] : '';
            $s .= '</li>';
        }
        $s .= '</ul>';
        $s .= '</div>';

        if (count($this->crumbs) || count($this->cells2)) {
            $crumbs = array();

            $s .= '<div class="module-nav">';
            foreach ($this->crumbs as $k => $v) {
                $t = $v[1] ? '<img src="' . w2PfindImage($v[1], $this->module) . '" alt="" />&nbsp;' : '';
                $t .= $this->_AppUI->_($v[0]);
                $crumbs[] = '<li><a href="'.$k.'"><div>'.$t.'</div></a></li>';
            }

            $s .= '<div class="crumb"><ul>' . implode('', $crumbs) . '</ul></div>';
            if (count($this->cells2)) {
                $s .= '<ul class="crumb-right">';
                foreach ($this->cells2 as $c) {
                    $s .= '<li' . ($c[0] ? " $c[0]" : '') . '>';
                    $s .= $c[2] ? $c[2] : '';
                    $s .= $c[1] ? $c[1] : '&nbsp;';
                    $s .= $c[3] ? $c[3] : '';
                    $s .= '</li>';
                }
                $s .= '</ul>';
            }
            $s .= '</div>';
        }


        echo '' . $s;
        if (($a != 'index' || $m == 'system' || $m == 'events' || $m == 'smartsearch') && !$this->_AppUI->boxTopRendered) {
            echo $this->_AppUI->getTheme()->styleRenderBoxTop();
            $this->_AppUI->boxTopRendered = true;
        }
    }

    /**
     * Adds the other modules' crumbs for this module (and file); returns how
     * many, or false when there are none.
     */
    public function loadExtraCrumbs($module, $file = null) {
        if (!isset($_SESSION['all_crumbs']) || !isset($_SESSION['all_crumbs'][$module])) {
            return false;
        }

        if ($file) {
            if (isset($_SESSION['all_crumbs'][$module][$file]) && is_array($_SESSION['all_crumbs'][$module][$file])) {
                $crumb_array = &$_SESSION['all_crumbs'][$module][$file];
            } else {
                return false;
            }
        } else {
            $crumb_array = &$_SESSION['all_crumbs'][$module];
        }
        $crumb_count = 0;
        foreach ($crumb_array as $crumb_elem) {
            if (isset($crumb_elem['module']) && $this->_AppUI->isActiveModule($crumb_elem['module'])) {
                $crumb_count++;
                include $crumb_elem['file'] . '.php';
            }
        }
        return $crumb_count;
    }

    /**
     * The module an added crumb comes from, or false.
     */
    public function findCrumbModule($crumb) {
        global $m, $a;

        if (!isset($_SESSION['all_crumbs']) || !isset($_SESSION['all_crumbs'][$m])) {
            return false;
        }

        if (isset($a)) {
            if (isset($_SESSION['all_crumbs'][$m][$a]) && is_array($_SESSION['all_crumbs'][$m][$a])) {
                $crumb_array = &$_SESSION['all_crumbs'][$m][$a];
            } else {
                $crumb_array = &$_SESSION['all_crumbs'][$m];
            }
        } else {
            $crumb_array = &$_SESSION['all_crumbs'][$m];
        }

        list($file, $name) = $this->crumbs[$crumb];
        foreach ($crumb_array as $crumb_elem) {
            if (isset($crumb_elem['name']) && $crumb_elem['name'] == $name && $crumb_elem['file'] == $file) {
                return $crumb_elem['module'];
            }
        }
        return false;
    }
}
<?php

/**
 * @package web2project\theme
 */

abstract class w2p_Theme_Base
{
    protected $_AppUI = null;
    protected $_m     = null;
    protected $_uistyle = W2P_UISTYLE;
    /**
     * Scripts queued for the page footer. CAppUI::getTheme() builds a new theme
     * object on every call, so the queue is shared by all instances for the
     * request; an instance property would be lost before footer.php runs.
     *
     * @var array<int, string>
     */
    protected static $footerJavascriptFiles = array();

    /**
     * The page's style, for the current user and module.
     *
     * @param string $m
     */
    public function __construct($AppUI, $m = '') {
        $this->_AppUI = $AppUI;
        $this->_m = $m;
    }

    /**
     * The style's name.
     */
    public function __toString()
    {
        return $this->_uistyle;
    }

    /**
     * The file to include for a template such as 'companies/view'. The theme's
     *   copy comes first, then the module's own templates/ folder (so an add-on
     *   can ship its templates inside modules/<module>/ and a theme can still
     *   override them), then style/_common/:
     *
     *      style/<theme>/notebook/view.php
     *      modules/notebook/templates/view.php
     *      style/_common/notebook/view.php
     *
     * A name with no folder, such as 'list' or 'header', skips the module step.
     *
     * @throws InvalidArgumentException for a name that isn't letters, digits,
     *   underscores and dashes in folders separated by '/' (no '..', no
     *   leading '/', no extension)
     *
     * @return string
     */
    public function resolveTemplate($template)
    {
        $template = (string) $template;
        if (!preg_match('#^[A-Za-z0-9_-]+(/[A-Za-z0-9_-]+)*$#', $template)) {
            throw new InvalidArgumentException('Invalid template name: ' . $template);
        }

        $filepath = W2P_BASE_DIR . '/style/' . $this->_uistyle . '/' . $template . '.php';
        if (file_exists($filepath)) {
            return $filepath;
        }

        $parts = explode('/', $template, 2);
        if (2 === count($parts)) {
            $filepath = W2P_BASE_DIR . '/modules/' . $parts[0] . '/templates/' . $parts[1] . '.php';
            if (file_exists($filepath)) {
                return $filepath;
            }
        }

        return W2P_BASE_DIR . '/style/_common/' . $template . '.php';
    }

    /**
     * The menu of modules, each wrapped in $innerTag, the lot in $rootTag.
     *
     * @param string $rootTag
     * @param string $innerTag
     * @param string $dividingToken
     *
     * @return string
     */
    public function buildHeaderNavigation($rootTag = '', $innerTag = '', $dividingToken = '') {
        $s = '';
        $nav = $this->_AppUI->getMenuModules();

        $s .= ($rootTag != '') ? "<$rootTag id=\"headerNav\">" : '';
        $links = array();
        foreach ($nav as $module) {
            if (canAccess($module['mod_directory'])) {
                $link = ($innerTag != '') ? "<$innerTag>" : '';
                $class = ($this->_m == $module['mod_directory']) ? ' class="module"' : '';
                $link .= '<a href="?m=' . $module['mod_directory'] . '"'.$class.'>' .
                        $this->_AppUI->_($module['mod_ui_name']) . '</a>';
                $link .= ($innerTag != '') ? "</$innerTag>" : '';
                $links[] = $link;
            }
        }
        $s .= implode($dividingToken, $links);
        $s .= ($rootTag != '') ? "</$rootTag>" : '';

        return $s;
    }

    /**
     * The page's message (an error, warning or confirmation), cleared unless
     * $reset is false.
     *
     * @param bool $reset
     */
    public function messageHandler($reset = true)
    {
        return $this->_AppUI->getMsg($reset);
    }

    /**
     * Opens the decorated box around the page content.
     *
     * The content area is laid out with CSS so there is nothing to render by
     * default. Themes which draw a frame around the content override this.
     *
     * @return string
     */
    public function styleRenderBoxTop() {
        return '';
    }

    /**
     * Closes the decorated box around the page content.
     *
     * @param int $tab The current tab, -1 for the flat view
     *
     * @return string
     */
    public function styleRenderBoxBottom($tab = 0) {
        return '';
    }

    /**
     * Find and add to output the file tags required to load module-specific
     * javascript.
     *
     * @return void
     */
    public function loadHeaderJS()
    {
        global $m, $a;

        // Search for the javascript files to load.
        if (!isset($m)) {
            return;
        }
        $root = W2P_BASE_DIR;
        if (substr($root, -1) != '/') {
            $root .= '/';
        }

        $base = W2P_BASE_URL;
        if (substr($base, -1) != '/') {
            $base .= '/';
        }
        // Load the basic javascript used by all modules.
        echo '<script type="text/javascript" src="' . w2PassetUrl($base . 'js/base.js') . '"></script>';

        // additionally load jquery
        echo '<script type="text/javascript" src="' . w2PassetUrl($base . 'lib/jquery/jquery.js') . '"></script>';

        $this->getModuleJS($m, $a, true);
    }

    /**
     * Prints the script tags for a module's <module>.module.js and its
     * <file>.js, where they exist.
     *
     * @param bool $load_all
     *
     * @return void
     */
    public function getModuleJS($module, $file = null, $load_all = false)
    {
        $root = W2P_BASE_DIR;
        if (substr($root, -1) != '/') {
            $root .= '/';
        }
        $base = W2P_BASE_URL;
        if (substr($base, -1) != '/') {
            $base .= '/';
        }
        if ($load_all || !$file) {
            if (file_exists($root . 'modules/' . $module . '/' . $module . '.module.js')) {
                echo '<script type="text/javascript" src="' . w2PassetUrl($base . 'modules/' . $module . '/' . $module . '.module.js') . '"></script>';
            }
        }
        if (isset($file) && file_exists($root . 'modules/' . $module . '/' . $file . '.js')) {
            echo '<script type="text/javascript" src="' . w2PassetUrl($base . 'modules/' . $module . '/' . $file . '.js') . '"></script>';
        }
    }

    /**
     * Adds a script to load at the bottom of the page, once; a relative path
     * is read from the site's URL.
     *
     * @return void
     */
    public function addFooterJavascriptFile($pathTo)
    {
        $base = W2P_BASE_URL;
        if (substr($base, -1) != '/') {
            $base .= '/';
        }
        if (strpos($pathTo, $base) === false) {
            $pathTo = $base . $pathTo;
        }
        // Compare the full URL, which is what the queue holds.
        if (!in_array($pathTo, static::$footerJavascriptFiles)) {
            static::$footerJavascriptFiles[] = $pathTo;
        }
    }

    /**
     * The scripts for the bottom of the page: the tooltips and the added
     * script files.
     *
     * @return string
     */
    public function loadFooterJS()
    {
        global $a;

        $s = '<script type="text/javascript">';
        // Tooltips of span[title] are set up by the theme (w2pTooltips() in
        // style/bootstrap/js/theme.js), which loads after this. Pages that
        // add rows later call w2pTipTip() for the new spans; it is kept for
        // them and for add-ons.
        $s .= 'function w2pTipTip(selector) {';
        $s .= '    if (window.w2pTooltips) { window.w2pTooltips(selector); }';
        $s .= '}';
        $s .= '$(document).ready(function() {';
        // Add/edit pages put the cursor in their first field, skipping the
        // header's "Global Search..." box (#keyword): typing is what those
        // pages are for. Other pages leave the focus alone. Moving it to a
        // list's filter or a log form on every page skipped the page title
        // and scrolled the page.
        if (0 === strpos((string) $a, 'addedit')) {
            $s .= '    $("input[type=\'text\']:not(#keyword):visible:first").focus();';
        }
        $s .= '});';
        $s .= '</script>';

        if (!empty(static::$footerJavascriptFiles)) {
            while ($jsFile = array_shift(static::$footerJavascriptFiles)) {
                $s .= "<script type='text/javascript' src='" . w2PassetUrl($jsFile) . "'></script>";
            }
        }

        return $s;
    }

    /**
     * Prints the date picker's style and scripts, in the user's language when
     * there is one.
     *
     * @return void
     */
    public function loadCalendarJS()
    {
        /** @var w2p_Core_CAppUI $AppUI */
        global $AppUI;

        // A <link>, so the browser fetches the style sheet as soon as it
        // reads the tag (an @import in a <style> waits for that block).
        $s = '<link rel="stylesheet" type="text/css" href="' . w2PassetUrl(W2P_BASE_URL . '/lib/jscalendar/skins/aqua/theme.css') . '" />';
        $s .= '<script type="text/javascript" src="' . w2PassetUrl(W2P_BASE_URL . '/js/calendar.js') . '"></script>';
        $s .= '<script type="text/javascript" src="' . w2PassetUrl(W2P_BASE_URL . '/lib/jscalendar/calendar.js') . '"></script>';
        if (file_exists(w2PgetConfig('root_dir') . '/lib/jscalendar/lang/calendar-' . $AppUI->user_locale . '.js')) {
            $s .= '<script type="text/javascript" src="' . w2PassetUrl(W2P_BASE_URL . '/lib/jscalendar/lang/calendar-' . $AppUI->user_locale . '.js') . '"></script>';
        } else {
            $s .= '<script type="text/javascript" src="' . w2PassetUrl(W2P_BASE_URL . '/lib/jscalendar/lang/calendar-en.js') . '"></script>';
        }
        $s .= '<script type="text/javascript" src="' . w2PassetUrl(W2P_BASE_URL . '/lib/jscalendar/calendar-setup.js') . '"></script>';
        echo $s;
        include w2PgetConfig('root_dir') . '/js/calendar.php';
    }
}
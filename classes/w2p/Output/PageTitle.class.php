<?php
/**
 * The page's <title>: the title block's heading, the object being shown
 * and the active tab, then the site name, e.g.
 * "View Project: Website Redesign - Tasks - web2Project" (WCAG 2.4.2).
 *
 * The header is sent before the module runs, so the title block and tab
 * box record their parts here and filter() puts them into the <title>
 * once the page is complete. The first heading, object and tab win, so a
 * title block or tab box inside a tab doesn't replace the page's own.
 *
 * @package web2project\output
 */
class w2p_Output_PageTitle
{
    protected static $heading = '';
    protected static $objectName = '';
    protected static $tab = '';

    /**
     * @param string $heading plain text, already translated
     */
    public static function setHeading($heading)
    {
        if ('' === self::$heading) {
            self::$heading = trim((string) $heading);
        }
    }

    /**
     * @param string $name plain text: the record's own name
     */
    public static function setObjectName($name)
    {
        if ('' === self::$objectName) {
            self::$objectName = trim((string) $name);
        }
    }

    /**
     * @param string $tab plain text, already translated
     */
    public static function setTab($tab)
    {
        if ('' === self::$tab) {
            self::$tab = trim((string) $tab);
        }
    }

    public static function reset()
    {
        self::$heading = self::$objectName = self::$tab = '';
    }

    /**
     * The full title as plain text, or '' if nothing was recorded.
     *
     * @param string $siteName
     *
     * @return string
     */
    public static function build($siteName)
    {
        if ('' === self::$heading) {
            return '';
        }
        $title = self::$heading;
        if ('' !== self::$objectName) {
            $title .= ': ' . self::$objectName;
        }
        if ('' !== self::$tab) {
            $title .= ' - ' . self::$tab;
        }
        if ('' !== trim((string) $siteName)) {
            $title .= ' - ' . trim((string) $siteName);
        }

        return $title;
    }

    /**
     * Output buffer callback: replaces the page's first <title> with the
     * built one. Pages that recorded nothing keep the header's title.
     *
     * @param string $buffer
     *
     * @return string
     */
    public static function filter($buffer)
    {
        $title = self::build(w2PgetConfig('page_title'));
        if ('' === $title || false === stripos($buffer, '<title>')) {
            return $buffer;
        }
        $title = htmlspecialchars(html_entity_decode($title, ENT_QUOTES, 'UTF-8'), ENT_QUOTES, 'UTF-8');

        return preg_replace('#<title>.*?</title>#is', '<title>' . str_replace(array('\\', '$'), array('\\\\', '\\$'), $title) . '</title>', $buffer, 1);
    }
}

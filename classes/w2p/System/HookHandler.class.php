<?php
/**
 * This class processes all of the hooks in a consistent and error-resistant
 * manner. The original model for this functionality was based on Drupal's
 * methods for laying out and interacting with hooks.  It should not be
 * considered complete at this time.
 *
 * @package web2project\system
 * @author  Keith Casey <caseydk@sourceforge.net>
 */

class w2p_System_HookHandler
{

    protected $AppUI = null;

    /**
     * The calendar links, by date, that calendar_links() adds the modules'
     * hook_calendar_links() items to.
     *
     * @var array
     */
    public $links = array();

    /**
     * Runs the modules' hook_* functions (cron, search, calendar) for the user
     * given.
     *
     * @param \w2p_Core_CAppUI $AppUI
     */
    public function __construct(w2p_Core_CAppUI $AppUI)
    {
        $this->AppUI = $AppUI;
    }

    /**
     * This is the generic hook handler that counts on no result, feedback, etc.
     *   In general, this may be enough, but the additional methods may be
     *   useful too.
     *
     * @param string $name 
     *
     * @return void
     */
    public function process($name)
    {
        $hookname = 'hook_' . $name;
        $moduleList = $this->AppUI->getLoadableModuleList();

        foreach ($moduleList as $module) {
            if (class_exists($module['mod_main_class'])) {
                $object = new $module['mod_main_class']();
                if (is_callable(array($object, $hookname))) {
                    try {
                        $object->{$hookname}();
                    } catch (Throwable $exc) {
                        error_log('Error in ' . __FUNCTION__ . ' -- ' . $exc->getMessage());
                    }
                }
            }
        }
    }

    /**
     * This is a handler that creates an array of calendar items and then
     *  combines them together to make a string that is used in the iCalendar
     *  functionality.
     *
     * @return mixed 
     */
    public function calendar()
    {
        $hookname = 'hook_calendar';
        $moduleList = $this->AppUI->getLoadableModuleList();
        $buffer = '';

        foreach ($moduleList as $module) {
            if (class_exists($module['mod_main_class'])) {
                $object = new $module['mod_main_class']();
                if (is_callable(array($object, $hookname))) {
                    try {
                        $itemList = $object->{$hookname}($this->AppUI->user_id);
                        if (is_array($itemList) && count($itemList)) {
                            foreach ($itemList as $calendarItem) {
                                $buffer .= w2p_Output_iCalendar::formatCalendarItem($calendarItem, $module['mod_directory']);
                            }
                        }
                    } catch (Throwable $exc) {
                        error_log('Error in ' . __FUNCTION__ . ' -- ' . $exc->getMessage());
                    }
                }
            }
        }

        return $buffer;
    }

    /**
     * This gets a list of calendar items.
     *
     * @return mixed 
     */
    public function calendar_links()
    {
        $hookname = 'hook_calendar_links';
        $moduleList = $this->AppUI->getLoadableModuleList();

        foreach ($moduleList as $module) {
            if (class_exists($module['mod_main_class'])) {
                $object = new $module['mod_main_class']();
                if (is_callable(array($object, $hookname)) && is_callable(array($object, 'getCalendarLink'))) {
                    try {
                        $itemList = $object->{$hookname}($this->AppUI->user_id);
                        foreach ($itemList as $item) {
                            $dateIndex = str_replace('/', '', $item['startDate']);
                            $this->links[$dateIndex][] = $object->getCalendarLink(null, $item);
                        }
                    } catch (Throwable $exc) {
                        error_log('Error in ' . __FUNCTION__ . ' -- ' . $exc->getMessage());
                    }
                }
            }
        }

        return $this->links;
    }

}
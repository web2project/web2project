<?php
/**
 * Displays a configuration month calendar
 * All Date objects are based on the PEAR Date package
 *
 * @since 3.0, this class has moved from the Calendar module to its own structure.
 *
 * @package web2project\output
 * @author  D. Keith Casey, Jr. <caseydk@users.sourceforge.net>
 */

class w2p_Output_MonthCalendar {
    /**
     * @var w2p_Utilities_Date
     */
    public $this_month;

    /**
     * @var w2p_Utilities_Date
     */
    public $prev_month;

    /**
     * @var w2p_Utilities_Date
     */
    public $next_month;

    /**
     * @var w2p_Utilities_Date
     */
    public $prev_year;

    /**
     * @var w2p_Utilities_Date
     */
    public $next_year;

    /**
     * @var string The css style name of the Title
     */
    public $styleTitle;

    /**
     * @var string The css style name of the main calendar
     */
    public $styleMain;

    /**
     * @var string The name of the javascript function that a 'day' link should call when clicked
     */
    public $callback;

    /**
     * @var bool Show the previous/next month arrows
     */
    public $showArrows;

    /**
     * @var bool Show the day name column headings
     */
    public $showDays;

    /**
     * @var bool Show the week link (no pun intended) in the first column
     */
    public $showWeek;

    /**
     * @var bool Show the month name as link
     */
    public $clickMonth;

    /**
     * @var bool Show events in the calendar boxes
     */
    public $showEvents;

    /**
     * @var string
     */
    public $dayFunc;

    /**
     * @var string
     */
    public $weekFunc;

    /**
     * @var bool Show highlighting in the calendar boxes
     */
    public $showHighlightedDays;

    /**
     * @var array CSS classes for the calendar parts
     */
    public $classes;

    /**
     * @var bool Show the month title
     */
    public $showTitle;

    /**
     * @var array Event links by date
     */
    public $events;

    /**
     * @var array Highlighted days, by date
     */
    public $highlightedDays;

    protected $_AppUI = null;

    /**
     * A month calendar for the month of $date (this month when null).
     *
     * @param Date $date
     */
    public function __construct($date = null) {
        /** @var w2p_Core_CAppUI $AppUI */
        global $AppUI;
        $this->_AppUI = $AppUI;
        
        $this->setDate($date);

        $this->classes = array();
        $this->callback = '';
        $this->showTitle = true;
        $this->showArrows = true;
        $this->showDays = true;
        $this->showWeek = true;
        $this->showEvents = true;
        $this->showHighlightedDays = true;

        $this->styleTitle = '';
        $this->styleMain = '';

        $this->dayFunc = '';
        $this->weekFunc = '';

        $this->events = array();
        $this->highlightedDays = array();
    }

    /**
     * w2p_Output_MonthCalendar::setDate()
     *
     * { Description }
     *
     * @param mixed $date
     *
     * @return void
     */
    public function setDate($date = null) {
        $this->this_month = new w2p_Utilities_Date($date);

        $d = $this->this_month->getDay();
        $m = $this->this_month->getMonth();
        $y = $this->this_month->getYear();

        $this->prev_year = new w2p_Utilities_Date($date);
        $this->prev_year->setYear($this->prev_year->getYear() - 1);

        $this->next_year = new w2p_Utilities_Date($date);
        $this->next_year->setYear($this->next_year->getYear() + 1);

        setlocale(LC_TIME, 'en');
        $date = Date_Calc::beginOfPrevMonth($d, $m, $y, FMT_TIMESTAMP_DATE);
        setlocale(LC_ALL, $this->_AppUI->user_lang);

        $this->prev_month = new w2p_Utilities_Date($date);

        setlocale(LC_TIME, 'en');
        $date = Date_Calc::beginOfNextMonth($d, $m, $y, FMT_TIMESTAMP_DATE);
        setlocale(LC_ALL, $this->_AppUI->user_lang);
        $this->next_month = new w2p_Utilities_Date($date);

    }

    /**
     * w2p_Output_MonthCalendar::setStyles()
     *
     * { Description }
     *
     * @return void
     */
    public function setStyles($title, $main) {
        $this->styleTitle = $title;
        $this->styleMain = $main;
    }

    /**
     * w2p_Output_MonthCalendar::setLinkFunctions()
     *
     * { Description }
     *
     * @param string $day
     * @param string $week
     *
     * @return void
     */
    public function setLinkFunctions($day = '', $week = '') {
        $this->dayFunc = $day;
        $this->weekFunc = $week;
    }

    /**
     * w2p_Output_MonthCalendar::setCallback()
     *
     * { Description }
     *
     * @return void
     */
    public function setCallback($function) {
        $this->callback = $function;
    }

    /**
     * w2p_Output_MonthCalendar::setEvents()
     *
     * { Description }
     *
     * @return void
     */
    public function setEvents($e) {
        $this->events = $e;
    }

    /**
     * w2p_Output_MonthCalendar::setHighlightedDays()
     * ie     ['20040517'] => '#ff0000',
     *
     * { Description }
     *
     * @return void
     */
    public function setHighlightedDays($hd) {
        $this->highlightedDays = $hd;
    }

    // drawing functions
    /**
     * w2p_Output_MonthCalendar::show()
     *
     * { Description }
     *
     * @return string
     */
    public function show() {
        $s = '';
        if ($this->showTitle) {
            $s .= $this->_drawTitle();
        }
        $s .= '<table border="0" cellspacing="1" cellpadding="2" width="100%" class="' . $this->styleMain . '">';

        if ($this->showDays) {
            $s .= $this->_drawDays();
        }

        $s .= $this->_drawMain();

        $s .= '</table>';

        return $s;
    }

    /**
     * w2p_Output_MonthCalendar::_drawTitle()
     *
     * { Description }
     *
     * @return string
     */
    private function _drawTitle() {
        global $m, $a;
        $url = 'index.php?m=' . $m;
        $url .= $a ? '&amp;a=' . $a : '';
        $url .= isset($_GET['dialog']) ? '&amp;dialog=1' : '';

        $s = '<div class="d-flex align-items-center gap-2 ' . $this->styleTitle . '">';

        if ($this->showArrows) {
            $href = $url . '&amp;date=' . $this->prev_month->format(FMT_TIMESTAMP_DATE) . ($this->callback ? '&amp;callback=' . $this->callback : '') . ((count($this->highlightedDays) > 0) ? '&uts=' . key($this->highlightedDays) : '');
            $s .= '<a href="' . $href . '">' . w2PshowImage('prev.gif', 16, 16, $this->_AppUI->_('previous month')) . '</a>';
        }

        $s .= '<div class="flex-grow-1 text-center fw-bold w2p-cal-month">';
        if ($this->clickMonth) {
            $s .= '<a href="index.php?m=' . $m . '&amp;date=' . $this->this_month->format(FMT_TIMESTAMP_DATE) . '">';
        }
        setlocale(LC_TIME, 'C');
        $s .= $this->_AppUI->_($this->this_month->format('%B')) . ' ' . $this->this_month->format('%Y') . (($this->clickMonth) ? '</a>' : '');
        setlocale(LC_ALL, $this->_AppUI->user_lang);
        $s .= '</div>';

        if ($this->showArrows) {
            $href = ($url . '&amp;date=' . $this->next_month->format(FMT_TIMESTAMP_DATE) . (($this->callback) ? ('&amp;callback=' . $this->callback) : '') . ((count($this->highlightedDays) > 0) ? ('&amp;uts=' . key($this->highlightedDays)) : ''));
            $s .= ('<a href="' . $href . '">' . w2PshowImage('next.gif', 16, 16, $this->_AppUI->_('next month')) . '</a>');
        }

        $s .= '</div>';

        return $s;
    }
    /**
     * w2p_Output_MonthCalendar::_drawDays()
     *
     * { Description }
     *
     * @return string Returns table a row with the day names
     */
    private function _drawDays() {
        setlocale(LC_TIME, 'en');
        $wk = Date_Calc::getCalendarWeek(null, null, null, '%a', LOCALE_FIRST_DAY);
        setlocale(LC_ALL, $this->_AppUI->user_lang);

        $s = (($this->showWeek) ? ('<th><span class="visually-hidden">' . $this->_AppUI->_('Week') . '</span></th>') : '');
        foreach ($wk as $day) {
            $s .= ('<th width="14%">' . $this->_AppUI->_($day) . '</th>');
        }

        return ('<tr>' . $s . '</tr>');
    }

    /**
     * w2p_Output_MonthCalendar::_drawMain()
     *
     * { Description }
     *
     * @return string
     */
    private function _drawMain() {
        $today = new w2p_Utilities_Date();
        $today->convertTZ($this->_AppUI->getPref('TIMEZONE'));
        // w2p_Utilities_Date::format() has no %w, so compare the date part only
        $today = $today->format(FMT_TIMESTAMP_DATE);

        $date = $this->this_month;
        $this_day = (int) $date->getDay();
        $this_month = (int) $date->getMonth();
        $this_year = (int) $date->getYear();
        setlocale(LC_TIME, 'en');
        $cal = Date_Calc::getCalendarMonth($this_month, $this_year, '%Y%m%d%w', LOCALE_FIRST_DAY);
        setlocale(LC_ALL, $this->_AppUI->user_lang);

        $df = $this->_AppUI->getPref('SHDATEFORMAT');

        $html = '';
        foreach ($cal as $week) {
            $html .= '<tr>';
            if ($this->showWeek) {
                $html .= '<td class="week">';
                $html .= $this->weekFunc ? "<a href=\"javascript:$this->weekFunc('$week[0]')\">" : '';
                $weekStart = new w2p_Utilities_Date(substr($week[0], 0, 8));
                $html .= '<img src="' . w2PfindImage('view.week.gif') . '" alt="' . $this->_AppUI->_('Week View') . ': ' . $weekStart->format($df) . '" />';
                $html .= $this->weekFunc ? '</a>' : '';
                $html .= '</td>';
            }

            foreach ($week as $day) {
                $this_day = new w2p_Utilities_Date($day);
                $m = (int) substr($day, 4, 2);
                $d = (int) substr($day, 6, 2);
                $ymd = substr($day, 0, 8);
                $cday = (int) $ymd;
                $isWorkingDay = $this_day->isWorkingDay();

                if ($m != $this_month) {
                    // days from the previous/next month are always drawn as empty
                    $class = 'empty';
                } elseif (array_key_exists($cday, $this->events) && $this->styleMain == 'minical') {
                    //If we are on minical mode and we find tasks or events for this day then lets color code the cell depending on that
                    $nr_tasks = 0;
                    $nr_events = 0;
                    //lets count tasks and events
                    foreach ($this->events[$cday] as $record) {
                        if (isset($record['task']) && $record['task']) {
                            ++$nr_tasks;
                        } else {
                            ++$nr_events;
                        }
                    }
                    if ($nr_events && $nr_tasks) {
                        //if we find both
                        $class = 'eventtask';
                    } elseif ($nr_events) {
                        //if we just find events
                        $class = 'event';
                    } elseif ($nr_tasks) {
                        //if we just find tasks
                        $class = 'task';
                    }
                    if ($ymd == $today) {
                        $class .= 'today';
                    }
                    if (!$isWorkingDay) {
                        // keep the non-working day marker alongside the task/event colour
                        $class .= ' weekend';
                    }
                } elseif ($ymd == $today) {
                    $class = 'today';
                } elseif (!$isWorkingDay) {
                    $class = 'weekend';
                } else {
                    $class = 'day';
                }
                $day = substr($day, 0, 8);
                $html .= '<td class="' . $class . '"';
                if ($this->showHighlightedDays && isset($this->highlightedDays[$day])) {
                    $html .= ' style="border: 1px solid ' . $this->highlightedDays[$day] . '"';
                }
                $html .= ' onclick="' . $this->dayFunc . '(\'' . $day . '\',\'' . $this_day->format($df) . '\')' . '">';

                if ($this->dayFunc) {
                    // The day number alone says nothing out of context (WCAG 2.4.9):
                    // screen readers also hear the month and year.
                    $dayName = ' ' . $this->_AppUI->_(date('F', mktime(0, 0, 0, (int) $this_day->format('%m'), 1))) . ' ' . $this_day->format('%Y') .
                        (($ymd == $today) ? ' (' . $this->_AppUI->_('Today') . ')' : '');
                    $html .= "<a href=\"javascript:$this->dayFunc('$day','" . $this_day->format($df) . "')\" class=\"$class\">";
                    $html .= $d . '<span class="visually-hidden">' . htmlspecialchars($dayName, ENT_QUOTES, 'UTF-8') . '</span>';
                    $html .= '</a>';
                } else {
                    $html .= $d;
                }
                if ($this->showEvents) {
                    $html .= $this->_drawEvents(substr($day, 0, 8));
                }

                $html .= '</td>';
            }
            $html .= '</tr>';
        }
        return $html;
    }

    /**
     * w2p_Output_MonthCalendar::_drawEvents()
     *
     * { Description }
     *
     * @return string
     */
    private function _drawEvents($day) {
        $s = '';
        if (!isset($this->events[$day]) || $this->styleMain == 'minical') {
            return '';
        }
        $events = $this->events[$day];
        foreach ($events as $e) {
            $href = isset($e['href']) ? $e['href'] : null;
            $alt = isset($e['alt']) ? mb_str_replace("\n", ' ', $e['alt']) : null;

            $s .= '<br />';
            $s .= $href ? '<a href="'.$href.'" class="event" title="'.$alt.'">' : '';
            $s .= $e['text'];
            $s .= $href ? '</a>' : '';
        }
        return $s;
    }
}
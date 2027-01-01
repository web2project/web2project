<?php
/**
 * @package web2project\utilities
 */

use Carbon\Carbon;
use Carbon\CarbonTimeZone;

/**
 * web2Project implementation of the Pear Date class
 *
 * This provides customised extensions to the Date class to leave the
 * Date package as 'pure' as possible
 *
 * @package web2project\utilities
 */
class w2p_Utilities_Date extends Date {

    /**
     * How many days the methods that look for a working day step through
     * before they give up: with no working day in a year (every weekday off,
     * or the Holiday module marking every day), they stop and log instead of
     * running until PHP's time limit.
     */
    const WORKING_DAY_SEARCH_LIMIT = 366;

    /**
     * The working days of the week from cal_working_days, 0 (Sunday) to 6
     * (Saturday), sorted and without repeats. An empty setting, or one that
     * names no day from 0 to 6, gives Monday to Friday; the second case is
     * logged once per request, since System Configuration refuses it.
     *
     * Use this instead of reading cal_working_days directly.
     *
     * @return int[]
     */
    public static function workingDaysOfWeek()
    {
        static $warned = false;

        $setting = (string) w2PgetConfig('cal_working_days');
        $days = self::parseWorkingDays($setting);
        if (null === $days) {
            if ('' !== trim($setting) && !$warned) {
                $warned = true;
                error_log('web2project: cal_working_days "' . $setting . '" names no day from 0 to 6; using Monday to Friday.');
            }
            $days = array(1, 2, 3, 4, 5);
        }

        return $days;
    }

    /**
     * The days 0 to 6 in a cal_working_days value, sorted and without
     * repeats, or null when it names none. Other entries are ignored.
     *
     * @param string $setting
     *
     * @return int[]|null
     */
    public static function parseWorkingDays($setting)
    {
        $days = array();
        foreach (explode(',', (string) $setting) as $part) {
            $part = trim($part);
            if (1 === strlen($part) && ctype_digit($part) && (int) $part <= 6) {
                $days[(int) $part] = (int) $part;
            }
        }
        ksort($days);

        return $days ? array_values($days) : null;
    }

    /**
     * Logs that a search for a working day gave up.
     *
     * @param string             $method
     * @param w2p_Utilities_Date $from
     *
     * @return void
     */
    protected static function logNoWorkingDay($method, $from)
    {
        error_log('web2project: w2p_Utilities_Date::' . $method . '() found no working day within '
            . self::WORKING_DAY_SEARCH_LIMIT . ' days of ' . $from->format(FMT_DATETIME_MYSQL)
            . '. Check the working days in System Configuration and the Holiday module.');
    }

    /**
     * A date in the time zone given (the system's by default): now, or from a
     * date string, timestamp or Date.
     *
     * @param string $tz
     */
    public function __construct($datetime = null, $tz = '') {

        if ($tz == '')
        {
            $this->setTZ(w2PgetConfig('system_timezone', 'UTC'));
        } else
        {
            $this->setTZ($tz);
        }

        if (is_null($datetime)) {
            $this->setDate(date('Y-m-d H:i:s'));
        } elseif (is_object($datetime) && (get_class($datetime) == get_class($this))) {
            $this->copy($datetime);
        } elseif (preg_match('/\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}/', $datetime)) {
            $this->setDate($datetime);
        } elseif (preg_match('/\d{14}/',$datetime)) {
            $this->setDate($datetime,DATE_FORMAT_TIMESTAMP);
        } elseif (preg_match('/\d{4}-\d{2}-\d{2}/', $datetime)) {
            $this->setDate($datetime.' 00:00:00');
        } elseif (preg_match('/\d{8}/',$datetime)) {
            $this->setDate($datetime.'000000',DATE_FORMAT_TIMESTAMP);
        } else {
            $this->setDate($datetime,DATE_FORMAT_UNIXTIME);
        }
    }

    /**
     * This method simply compares the two dates input. Basically it works by
     *  trying $d1 - $d2. If the result is negative (aka $d2 is after $d1),
     *  this function returns -1. If the result is positive (aka $d1 is after
     *  $d2), this function returns 1.
     *
     * If you're sure the two dates are in different timezones, you can use
     *  the third parameter to convert them both to UTC prior to performing the
     *  check.
     *
     * @param mixed $d1
     * @param mixed $d2
     * @param bool $convertTZ
     *
     * @return int
     */
    public function compare($d1, $d2, $convertTZ = false) {
        if ($convertTZ) {
            $d1->convertTZ('UTC');
            $d2->convertTZ('UTC');
        }

        $date_calc = new Date_Calc();
        $days1 = $date_calc->dateToDays($d1->day, $d1->month, $d1->year);
        $days2 = $date_calc->dateToDays($d2->day, $d2->month, $d2->year);

        $comp_value = 0;
        if ($days1 - $days2) {
            $comp_value = $days1 - $days2;
        } else {
            if ($d1->hour - $d2->hour) {
                $comp_value = w2Psgn($d1->hour - $d2->hour);
            } else {
                if ($d1->minute - $d2->minute) {
                    $comp_value = w2Psgn($d1->minute - $d2->minute);
                } else {
                    if ($d1->second - $d2->second) {
                        $comp_value = w2Psgn($d1->second - $d2->second);
                    }
                }
            }
        }
        return w2Psgn($comp_value);
    }

    /**
     * Adds (+/-) a number of days to the current date.
     *
     * Whole days move the calendar date and keep the clock time, so a loop
     * from midnight stays on midnight across a daylight saving change
     * (adding 86,400 seconds to midnight on the day DST ends gives 23:00
     * the same day). A fractional part is still added as seconds.
     *
     * @param int|float $n Positive or negative number of days
     *
     * @author J. Christopher Pereira <kripper@users.sf.net>
     *
     * @return void
     */
    public function addDays($n) {
        $whole = (int) $n;      // truncates towards zero: -2.5 gives -2
        if (0 != $whole) {
            // wall-clock arithmetic: UTC has no DST to skip or repeat an hour
            $date = new DateTime(sprintf('%04d-%02d-%02d %02d:%02d:%02d',
                $this->year, $this->month, $this->day, $this->hour, $this->minute, $this->second),
                new DateTimeZone('UTC'));
            $date->modify(sprintf('%+d days', $whole));
            $this->setDate($date->format('Y-m-d H:i:s'));
        }
        $fraction = $n - $whole;
        if (0 != $fraction) {
            $this->addSeconds((int) round($fraction * 24 * 60 * 60));
        }
    }

    /**
     * Adds (+/-) a number of months to the current date.
     *
     * @param int $n Positive or negative number of months
     *
     * @author Andrew Eddie <eddieajau@users.sourceforge.net>
     *
     * @return void
     */
    public function addMonths($n) {
        $an = abs($n);
        $years = floor($an / 12);
        $months = (int) $an % 12;

        if ($n < 0) {
            $this->year -= $years;
            $this->month -= $months;
            if ($this->month < 1) {
                $this->year--;
                $this->month = 12 + $this->month;
            }
        } else {
            $this->year += $years;
            $this->month += $months;
            if ($this->month > 12) {
                $this->year++;
                $this->month -= 12;
            }
        }
    }

    /**
     * New method to get the difference in days the stored date
     *
     * @param mixed $when
     *
     * @author Andrew Eddie <eddieajau@users.sourceforge.net>
     *
     * @return bool|int
     */
    public function dateDiff($when) {
        if (!is_object($when)) {
            return false;
        }

        $date_calc = new Date_Calc();
        return $date_calc->dateDiff($this->getDay(), $this->getMonth(), $this->getYear(), $when->getDay(), $when->getMonth(), $when->getYear());
    }

    /**
     * New method that sets hour, minute and second in a single call
     *
     * @param int $h hour
     * @param int $m minute
     * @param int $s second
     *
     * @author Andrew Eddie <eddieajau@users.sourceforge.net>
     *
     * @return void
     */
    public function setTime($h = 0, $m = 0, $s = 0) {
        $this->setHour($h);
        $this->setMinute($m);
        $this->setSecond($s);
    }

    /**
     * Whether the date is a working day: one of the working days of the week,
     * and not a holiday (with the Holiday add-on).
     *
     * @return bool
     */
    public function isWorkingDay() {
        /** @var w2p_Core_CAppUI $AppUI */
        global $AppUI;

        // Calendars call this once per cell, so decide once per request
        // whether the Holiday add-on can be used. It counts only when it is
        // active *and* its files are there: a module row left active after
        // the folder was removed must not make every calendar fatal.
        static $holidayModuleActive = null;
        if (is_null($holidayModuleActive)) {
            $holidayModuleActive = false;
            $holidayFile = W2P_BASE_DIR . '/modules/holiday/holiday_functions.class.php';
            if ($AppUI->isActiveModule('holiday') && is_file($holidayFile)) {
                require_once $holidayFile;
                $holidayModuleActive = class_exists('HolidayFunctions', false)
                    && method_exists('HolidayFunctions', 'isHoliday');
            }
        }

        if ($holidayModuleActive && HolidayFunctions::isHoliday($this)) {
            return false;
        }

        return in_array((int) $this->getDayOfWeek(), self::workingDaysOfWeek(), true);
    }

    /**
     * The working days two ranges share; 0 when they don't overlap.
     */
    public function findDaysInRangeOverlap($rangeA_start, $rangeA_end, $rangeB_start, $rangeB_end) {
        $newStart = null;
        $newEnd   = null;

        if (0 <= $this->compare($rangeA_start, $rangeB_end)) {
            return 0;
        }
        if (0 <= $this->compare($rangeB_start, $rangeA_end)) {
            return 0;
        }

        if (0 >= $this->compare($rangeA_start, $rangeB_start)) {
            $newStart = $rangeB_start;
        } else {
            $newStart = $rangeA_start;
        }
        if (0 >= $this->compare($rangeB_end, $rangeA_end)) {
            $newEnd = $rangeB_end;
        } else {
            $newEnd = $rangeA_end;
        }

        return $newStart->workingDaysInSpan($newEnd);
    }

    /**
     * "am" or "pm".
     */
    public function getAMPM() {
        return (($this->getHour() > 11) ? 'pm' : 'am');
    }

    /**
     * Check if two dates belong to the same day
     *
     * @return bool
     */
    public function isSameDay($otherDay) {
        return ($this->getDay() == $otherDay->getDay() &&
            $this->getMonth() == $otherDay->getMonth() &&
            $this->getYear() == $otherDay->getYear());
    }

    /**
     *  Return date diff in minutes
     */
    public function diff($otherDate) {
        return abs($otherDate->getTime() - $this->getTime())/60.0;
    }

    /**
     * Return date obj for the end of the next working day
     *
     * @param bool    $preserveHours  Determine whether to set time to start of day or preserve the time of the given object
     *
     * @return $this
    */
    public function next_working_day($preserveHours = false) {
        $do = clone $this;
        $end = (int) w2PgetConfig('cal_day_end');
        $start = (int) w2PgetConfig('cal_day_start');
        $days = 0;
        while (!$this->isWorkingDay() || $this->getHour() > $end || ($preserveHours == false && $this->getHour() == $end && $this->getMinute() == '0')) {
            if (++$days > self::WORKING_DAY_SEARCH_LIMIT) {
                self::logNoWorkingDay('next_working_day', $do);
                $this->copy($do);
                return $this;
            }
            $this->addDays(1);
            $this->setTime($start, 0, 0);
        }

        if ($preserveHours) {
            $this->setTime($do->getHour(), 0, 0);
        }

        return $this;
    }

    /**
     * Return date obj for the end of the previous working day
     *
     * @param bool    $preserveHours  Determine whether to set time to end of day or preserve the time of the given object
     *
     * @return $this
     */
    public function prev_working_day($preserveHours = false) {
        $do = clone $this;
        $end = (int) w2PgetConfig('cal_day_end');
        $start = (int) w2PgetConfig('cal_day_start');
        $days = 0;
        while (!$this->isWorkingDay() || ($this->getHour() < $start) || ($this->getHour() == $start && $this->getMinute() == '0')) {
            if (++$days > self::WORKING_DAY_SEARCH_LIMIT) {
                self::logNoWorkingDay('prev_working_day', $do);
                $this->copy($do);
                return $this;
            }
            $this->addDays(-1);
            $this->setTime($end, 0, 0);
        }
        if ($preserveHours) {
            $this->setTime($do->getHour(), 0, 0);
        }

        return $this;
    }

    /**
     *  Calculating _robustly_ a date from a given date and duration
     *
     * Works in both directions: forwards/prospective and backwards/retrospective
     *   Respects non-working days
     *
     * @param int|float|string $duration     hours or days (positive = forward, negative = backward)
     * @param int|string       $durationType 1 = hours, 24 = days
     *
     * @return $this                   Shifted DateObj
     */
    public function addDuration($duration = '8', $durationType = '1') {
        // using a sgn function lets us easily cover
        // prospective and retrospective calcs at the same time

        // get signum of the duration
        $sgn = w2Psgn($duration);

        // make duration positive
        $duration = abs($duration);

        // only the days and hours branches set this; any other type adds nothing
        $full_working_days = 0;

        switch ($durationType) {
            case '24':
                $full_working_days = $duration;
                break;
            case '1':
                // get w2P time constants
                $cal_day_start = (int) w2PgetConfig('cal_day_start');
                $cal_day_end = (int) w2PgetConfig('cal_day_end');
                $dwh = (int) w2PgetConfig('daily_working_hours');

                // move to the next working day if the first day is a non-working day
                ($sgn > 0) ? $this->next_working_day() : $this->prev_working_day();

                // calculate the hours spent on the first day
                $firstDay = ($sgn > 0) ? min($cal_day_end - $this->hour, $dwh) : min($this->hour - $cal_day_start, $dwh);

                /*
                ** Catch some possible inconsistencies:
                ** If we're later than cal_end_day or sooner than cal_start_day then we don't need to
                ** subtract any time from duration. The difference is greater than the # of daily working hours
                */
                if ($firstDay < 0) {
                    $firstDay = 0;
                }
                // Intraday additions are handled easily by just changing the hour value
                if ($duration <= $firstDay) {
                    ($sgn > 0) ? $this->setHour($this->hour + $duration) : $this->setHour($this->hour - $duration);
                    return $this;
                }

                // the effective first day hours value
                $firstAdj = min($dwh, $firstDay);

                // subtract the first day hours from the total duration
                $duration -= $firstAdj;

                // we've already processed the first day; move by one day!
                $this->addDays($sgn);

                // make sure that we didn't move to a non-working day
                ($sgn > 0) ? $this->next_working_day() : $this->prev_working_day();

                // end of proceeding the first day

                // calc the remaining time and the full working days part of this residual
                $hoursRemaining = ($duration > $dwh) ? ($duration % $dwh) : $duration;
                $full_working_days = round(($duration - $hoursRemaining) / $dwh);

                // (proceed the full days later)

                // proceed the last day now

                // we prefer wed 16:00 over thu 08:00 as end date :)
                // (the next_working_day() at the end still moves a day-end time
                // to the next morning, so results don't change yet: #673, #674)
                if ($hoursRemaining == 0 && $full_working_days > 0) {
                    $full_working_days--;
                    ($sgn > 0) ? $this->setHour($cal_day_start + $dwh) : $this->setHour($cal_day_end - $dwh);
                } else {
                    ($sgn > 0) ? $this->setHour($cal_day_start + $hoursRemaining) : $this->setHour($cal_day_end - $hoursRemaining);
                }
                //end of proceeding the last day
                break;
            default:
                //do nothing
        }

        // proceeding the full days finally which is easy
        // Full days
        $skipped = 0;
        for ($i = 0; $i < $full_working_days; $i++) {
            $this->addDays($sgn);
            if (!$this->isWorkingDay()) {
                // just 'ignore' this non-working day
                $full_working_days++;
                if (++$skipped > self::WORKING_DAY_SEARCH_LIMIT) {
                    self::logNoWorkingDay('addDuration', $this);
                    break;
                }
            } else {
                $skipped = 0;
            }
        }
        //end of proceeding the fulldays

        return $this->next_working_day();
    }

    /**
     * Calculating _robustly_ the working duration between two dates
     *
     * Works in both directions: forwards/prospective and backwards/retrospective
     * Respects non-working days
     * SantosDiez - Credit for better variable names
     *
     * @param w2p_Utilities_Date $endDate    may be viewed as end date
     *
     * @return float                working duration in hours
     */
    public function calcDuration($endDate) {

        // since one will alter the date ($this) one better copies it to a new instance
        $startDate = new static();
        $startDate->copy($this);

        // get w2P time constants
        $day_start_hour = (int) w2PgetConfig('cal_day_start');
        $day_end_hour = (int) w2PgetConfig('cal_day_end');
        $work_hours = (int) w2PgetConfig('daily_working_hours');

        // It will change the resulting duration sign (backward/forward durations)
        $sign = 1;

        // If end date is earlier than start date
        if($endDate->before($startDate)) {
            // Change sign and switch dates
            $sign = -1;
            $tmp = $endDate;
            $endDate = $startDate;
            $startDate = $tmp;
        }

        $duration = 0.0;

        if($startDate->isWorkingDay()) {
            // Start date time in minutes
            $dateDiff = $startDate->diff($endDate);
            $start_date_minutes = $startDate->getHour()*60 + $startDate->getMinute();

            // Calculate the time worked the first day
            $duration += min($work_hours*60, $day_end_hour*60 - $start_date_minutes, $dateDiff);

            // Jump to the second day
            $startDate->addDays(1);
        } else {
            // Jump to the first working day
            $days = 0;
            while(!$startDate->isWorkingDay()) {
                if (++$days > self::WORKING_DAY_SEARCH_LIMIT) {
                    self::logNoWorkingDay('calcDuration', $this);
                    return 0.0;
                }
                $startDate->addDays(1);
            }
        }

        // Reset time to the beginning of the working day (just for safety)
        $startDate->setTime($day_start_hour);

        // While we don't reach the end date
        while($startDate->before($endDate)) {

            // Just do things when the day is a working day
            if($startDate->isWorkingDay()) {
                // Check if we're at the last day. If that's the case, just calculate hour differences
                if($startDate->isSameDay($endDate)) {
                    $duration += min($endDate->getHour()*60 + $endDate->getMinute() - $day_start_hour*60, $work_hours*60);
                } else {    // Else, add a whole working day
                    $duration += $work_hours*60;
                }
            }

            // Increment a day
            $startDate->addDays(1);
        }

        return $sign * $duration / 60.0;
    }

    /**
     * The working days from this date to $e, counting both ends.
     */
    public function workingDaysInSpan($e) {
        // assume start is before end and set a default signum for the duration
        $sgn = 1;

        // check whether start before end, interchange otherwise
        if ($e->before($this)) {
            // duration is negative, set signum appropriately
            $sgn = -1;
        }

        $wd = 0;
        $days = $e->dateDiff($this);
        // Step through a copy: stepping $this moved the caller's date to the
        // end of the span (the cost reports passed their own period start).
        $start = clone $this;

        for ($i = 0; $i <= $days; $i++) {
            if ($start->isWorkingDay()) {
                $wd++;
            }
            $start->addDays($sgn);
        }

        return $wd;
    }

    /**
     *    Clone the current w2p_Utilities_Date object
     *
     *    @return object    The new record object or null if error
     **/
    public function duplicate() {

        /*
        *  PHP4 is no longer supported or allowed. The
        *    installer/upgrader/converter simply stops executing.
        *  This method also appears in the w2p_Database_Query and w2p_Core_BaseObject (modified) class.
        */
        return clone ($this);
    }

    /**
     * Calculating a future date considering a given duration
     *
     * Respects non-working days and the working hours and the begining and end of days
     * SantosDiez - Credit for better variable names
     *
     * @param mixed $duration           Duration to be added to the date
     * @param mixed $durationType       Duration Type: 1=hours, 24=days
     *
     * @return w2p_Utilities_Date  The w2p_Utilities_Date object of the finish date
     */
    public function calcFinish($duration, $durationType) {

        // since one will alter the date ($this) one better copies it to a new instance
        $finishDate = new static();
        $finishDate->copy($this);

        // get w2P time constants
        $day_start_hour = (int) w2PgetConfig('cal_day_start');
        $day_end_hour   = (int) w2PgetConfig('cal_day_end');
        $work_hours     = (int) w2PgetConfig('daily_working_hours');
        $min_increment  = (int) w2PgetConfig('cal_day_increment');

        $duration_in_minutes = ($durationType == 24) ? $duration*$work_hours*60 : $duration*60;

        // Jump to the first working day
        $days = 0;
        while(!$finishDate->isWorkingDay()) {
            if (++$days > self::WORKING_DAY_SEARCH_LIMIT) {
                self::logNoWorkingDay('calcFinish', $this);
                $finishDate->copy($this);
                return $finishDate;
            }
            $finishDate->addDays(1);
        }

        $first_day_minutes = min($day_end_hour*60 - $finishDate->getHour()*60 - $finishDate->getMinute(), $work_hours*60, $duration_in_minutes);
        $finishDate->addSeconds($first_day_minutes*60);
        $duration_in_minutes -= $first_day_minutes;

        $minutes = $finishDate->getMinute();
        $mod = $minutes % $min_increment;

        if ($mod > $min_increment/2) {
            $multiplier = (int) (1 + $minutes / $min_increment);
        } else {
            $multiplier = (int) ($minutes / $min_increment);
        }
        $finishDate->setMinute($multiplier * $min_increment);

        while($duration_in_minutes != 0) {
            // Jump to the next day
            $finishDate->addDays(1);
            // Reset date's time to the first hour in the morning
            $finishDate->setTime($day_start_hour);
            
            // Jump all non-working days
            $days = 0;
            while(!$finishDate->isWorkingDay()) {
                if (++$days > self::WORKING_DAY_SEARCH_LIMIT) {
                    self::logNoWorkingDay('calcFinish', $this);
                    return $finishDate;
                }
                $finishDate->addDays(1);
            }
            
            $day_work_minutes = min($work_hours*60, $duration_in_minutes);

            $finishDate->addSeconds($day_work_minutes*60);
            $duration_in_minutes -= $day_work_minutes;
        }

        return $finishDate;
    }

    /**
     * Converts this date to a new time zone
     *
     * Converts this date to a new time zone.
     * WARNING: This may not work correctly if your system does not allow
     * putenv() or if localtime() does not work in your environment.
     *
     * @param mixed $tz
     *
     * @return $this|void   the time zone ID - index in $GLOBALS['_DATE_TIMEZONE_DATA']
     */
    public function convertTZ($tz)
    {
        if(is_a($tz, 'Date_TimeZone')) {
            $tz = $tz->getID();
        }
        $tz = w2PvalidTimezone($tz, date_default_timezone_get());
        $newTZ = new DateTimeZone($tz);

        $tzId = $this->tz['id'] ?? date_default_timezone_get();
        // '%D %H%M%S' (m/d/y and a bare HHMMSS) does not round-trip through
        // DateTime: dates moved by hours or fell back to today
        $dt = new DateTime($this->format('%Y-%m-%d %H:%M:%S'), new DateTimeZone($tzId));
        $dt->setTimezone($newTZ);
        $this->setDate($dt->format('Y-m-d H:i:s'));
        $this->setTZ($tz);

        return $this;
    }

    /**
     * The week of the year, as PEAR Date computes it (not the ISO week; see
     * format('%V') for that). PEAR's getWeekOfYear() calls Date_Calc's
     * weekOfYear() and julianDate() statically, which is an Error on PHP 8,
     * so the same formula is done here.
     *
     * @return int
     */
    public function getWeekOfYear()
    {
        $day = (int) $this->day;
        $month = (int) $this->month;
        $year = (int) $this->year;

        $cumulative = array(0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334);
        $julian = ($cumulative[$month - 1] ?? 0) + $day;
        $leap = (0 == $year % 4 && 0 != $year % 100) || 0 == $year % 400;
        if ($month > 2 && $leap) {
            $julian++;
        }

        $weekYear = $year - 1501;
        $weekDay = $weekYear * 365 + floor($weekYear / 4) - 29872 + 1
            - floor($weekYear / 100) + floor(($weekYear - 300) / 400);

        return (int) ceil(($julian + floor(($weekDay + 4) % 7)) / 7);
    }

    /** {@inheritDoc} */
    public function setTZ($tz)
    {
        $tz_array = [];
        // An empty zone means PHP's default; an unknown one ("Halifax") falls
        // back to it too instead of throwing from CarbonTimeZone::create().
        $tz = w2PvalidTimezone($tz, date_default_timezone_get());

        $timezone_info = CarbonTimeZone::create($tz);

        $_offset = explode(':', $timezone_info->toOffsetName());
        $offset = $_offset[0] + $_offset[1]/60;

        $winter = Carbon::parse('2024-01-01');
        $summer = Carbon::parse('2024-06-01');
        if ($timezone_info->toOffsetName($winter) == $timezone_info->toOffsetName($summer)) {
            $hasDST = false;
        } else {
            $hasDST = true;
        }

        $tz_array['id']             = $tz;
        $tz_array['offset']         = $offset * 60 * 60 * 1000;
        $tz_array['longname']       = $timezone_info->toRegionName();
        $tz_array['shortname']      = strtoupper($timezone_info->getAbbreviatedName());
        $tz_array['hasdst']         = $hasDST;
        $tz_array['dstlongname']    = $timezone_info->toRegionName();
        $tz_array['dstshortname']   = strtoupper($timezone_info->getAbbreviatedName(true));

        $this->tz = $tz_array;
    }
    /** {@inheritDoc} */
    public function addSeconds( $n )
    {
        $this->setDate( $this->getTime() + $n, DATE_FORMAT_UNIXTIME);
    }

    /**
     * Moves the date back by $n seconds (forward for a negative $n).
     *
     * PEAR Date's version builds a Date_Span, whose PHP 4 style constructor
     * never runs on PHP 8, so the span was always zero and the date never
     * moved.
     *
     * @param int $n
     */
    public function subtractSeconds( $n )
    {
        $this->addSeconds(-(int) $n);
    }

    /**
     * The day before, at the same time. PEAR Date's version returns a plain
     * Date, whose addSeconds()/subtractSeconds() don't work on PHP 8.
     *
     * @return w2p_Utilities_Date
     */
    public function getPrevDay()
    {
        return $this->dayFromHere(-1);
    }

    /**
     * The day after, at the same time (see getPrevDay()).
     *
     * @return w2p_Utilities_Date
     */
    public function getNextDay()
    {
        return $this->dayFromHere(1);
    }

    /**
     * The date $days days away, at the same time of day.
     *
     * @param int $days
     *
     * @return w2p_Utilities_Date
     */
    protected function dayFromHere($days)
    {
        $day = mktime(12, 0, 0, $this->month, $this->day + $days, $this->year);

        return new w2p_Utilities_Date(sprintf('%s %02d:%02d:%02d', date('Y-m-d', $day), $this->hour, $this->minute, $this->second),
            $this->tz['id'] ?? '');
    }


    /**
     * Formats the date with the strftime-style codes of PEAR Date::format().
     *
     * Only "%" followed by a code is replaced; everything else, including
     * letters, is copied through, and an unknown code is output as written
     * (e.g. "%q"). Names are English.
     *
     *   %a  abbreviated weekday (Wed)      %n  newline
     *   %A  full weekday (Wednesday)       %p  am/pm
     *   %b  abbreviated month (Oct)        %P  AM/PM
     *   %B  full month (October)           %r  time, 12h: %I:%M:%S %p
     *   %C  century (20)                   %R  time, 24h: %H:%M
     *   %d  day of month (01-31)           %S  seconds (00-59)
     *   %D  same as %m/%d/%y               %t  tab
     *   %e  day of month, space padded     %T  same as %H:%M:%S
     *   %H  hour, 24h (00-23)              %U  ISO-8601 week number (01-53)
     *   %I  hour, 12h (01-12)              %w  weekday (0 = Sunday)
     *   %j  day of year (001-366)          %y  year, two digits
     *   %m  month (01-12)                  %Y  year, four digits
     *   %M  minutes (00-59)                %Z  time zone abbreviation
     *   %%  a literal "%"
     *
     * %U has always been the ISO week (Monday-start) in web2project, unlike
     * strftime's Sunday-start week; it is kept that way.
     *
     * @param string $format
     *
     * @return string
     */
    public function format($format)
    {
        $myTime = mktime($this->hour, $this->minute, $this->second, $this->month, $this->day, $this->year);

        $format = (string) $format;
        $length = strlen($format);
        $output = '';
        for ($i = 0; $i < $length; $i++) {
            if ('%' != $format[$i] || $i + 1 == $length) {
                $output .= $format[$i];
                continue;
            }
            $code = $format[++$i];
            switch ($code) {
                case 'a':   $output .= date('D', $myTime);                         break;
                case 'A':   $output .= date('l', $myTime);                         break;
                case 'b':   $output .= date('M', $myTime);                         break;
                case 'B':   $output .= date('F', $myTime);                         break;
                case 'C':   $output .= sprintf('%02d', intdiv((int) date('Y', $myTime), 100)); break;
                case 'd':   $output .= date('d', $myTime);                         break;
                case 'D':   $output .= date('m/d/y', $myTime);                     break;
                case 'e':   $output .= sprintf('%2d', (int) date('j', $myTime));   break;
                case 'H':   $output .= date('H', $myTime);                         break;
                case 'I':   $output .= date('h', $myTime);                         break;
                case 'j':   $output .= sprintf('%03d', (int) date('z', $myTime) + 1); break;
                case 'm':   $output .= date('m', $myTime);                         break;
                case 'M':   $output .= date('i', $myTime);                         break;
                case 'n':   $output .= "\n";                                       break;
                case 'p':   $output .= date('a', $myTime);                         break;
                case 'P':   $output .= date('A', $myTime);                         break;
                case 'r':   $output .= date('h:i:s a', $myTime);                   break;
                case 'R':   $output .= date('H:i', $myTime);                       break;
                case 'S':   $output .= date('s', $myTime);                         break;
                case 't':   $output .= "\t";                                       break;
                case 'T':   $output .= date('H:i:s', $myTime);                     break;
                case 'U':   $output .= date('W', $myTime);                         break;
                case 'w':   $output .= date('w', $myTime);                         break;
                case 'y':   $output .= date('y', $myTime);                         break;
                case 'Y':   $output .= date('Y', $myTime);                         break;
                case 'Z':   $output .= date('T', $myTime);                         break;
                case '%':   $output .= '%';                                        break;
                default:    $output .= '%' . $code;
            }
        }

        return $output;
    }

}
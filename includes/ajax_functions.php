<?php
$xajax = new xajax();
$xajax->configure('javascript URI', W2P_BASE_URL.'/lib/xajax/');

/**
 * Task form (xajax): fills in the finish date and time from the start and the
 * duration.
 */
function calcFinish($start_date, $start_hour, $start_minute, $duration_type, $task_duration)
{
    /** @var w2p_Core_CAppUI $AppUI */
    global $AppUI;

    $df = $AppUI->getPref('SHDATEFORMAT');

    $year = substr($start_date,0,4);
    $month = substr($start_date,4,2);
    $day = substr($start_date,6,2);

    $date = new w2p_Utilities_Date($year.'-'.$month.'-'.$day);
    $date->setTime($start_hour, $start_minute);
    $finish = $date->calcFinish($task_duration, $duration_type);

    $response = new xajaxResponse();
    $response->assign('end_date','value',$finish->format($df));
    $response->assign('task_end_date','value',$finish->format(FMT_TIMESTAMP_DATE));
    $response->assign('end_hour','value',$finish->getHour());
    $minute = ('0' == $finish->getMinute()) ? '00' : $finish->getMinute();
    $response->assign('end_minute','value', $minute);

    if ($finish->getHour()>11) {
        $response->assign('end_hour_ampm','value','pm');
    } else {
        $response->assign('end_hour_ampm','value','am');
    }

    return $response;
}

/**
 * Task form (xajax): fills in the duration (hours, or days for type 24) from
 * the start and finish.
 *
 * @param string $duration_output_field
 */
function calcDuration($start_date, $start_hour, $start_minute,
        $end_date, $end_hour, $end_minute, $duration_type,
        $duration_output_field = 'task_duration') {

    $year = substr($start_date,0,4);
    $month = substr($start_date,4,2);
    $day = substr($start_date,6,2);

    $startDate = new w2p_Utilities_Date($year.'-'.$month.'-'.$day);
    $startDate->setTime($start_hour, $start_minute);

    $year = substr($end_date,0,4);
    $month = substr($end_date,4,2);
    $day = substr($end_date,6,2);

    $endDate = new w2p_Utilities_Date($year.'-'.$month.'-'.$day);
    $endDate->setTime($end_hour, $end_minute);

    $duration = $startDate->calcDuration($endDate);

    if (intval($duration_type) == 24) {
        $workHours = intval(w2PgetConfig('daily_working_hours'));
        $duration = $duration / $workHours;
    }

    $response = new xajaxResponse();
    $response->assign($duration_output_field, 'value', $duration);

    return $response;
}

/**
 * Form (xajax): fills in the department's name.
 */
function getDepartment($department_id, $fieldname)
{
    $department = new CDepartment();
    $department->load((int) $department_id);

    $response = new xajaxResponse();
    $response->assign($fieldname,'value',$department->dept_name);

    return $response;
}

$xajax->register(XAJAX_FUNCTION,'calcDuration');
$xajax->register(XAJAX_FUNCTION,'calcFinish');
$xajax->register(XAJAX_FUNCTION,'getDepartment');
$xajax->processRequest();

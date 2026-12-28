<?php
if (!defined('W2P_BASE_DIR')) {
	die('You should not access this file directly.');
}
// @todo    convert to template

global $AppUI, $this_day, $first_time, $last_time, $company_id, $m, $a;

$links = array();

// assemble the links for the tasks
$links = getTaskLinks($first_time, $last_time, $links, 100, $company_id);

// and the modules' calendar items (hook_calendar_links), as on the month
// and week views
$hooks = new w2p_System_HookHandler($AppUI);
$hooks->links = $links;
$links = $hooks->calendar_links();

$s = '';
$dayStamp = $this_day->format(FMT_TIMESTAMP_DATE);

if (isset($links[$dayStamp])) {
	$s .= '<ul class="list-unstyled mb-2">';
	foreach ($links[$dayStamp] as $e) {
		$href = isset($e['href']) ? $e['href'] : null;
		$alt = isset($e['alt']) ? $e['alt'] : null;

		$s .= '<li>';
		$s .= $href ? '<a href="' . $href . '" class="event" title="' . $alt . '">' : '';
		$s .= $e['text'];
		$s .= $href ? '</a>' : '';
		$s .= '</li>';
	}
	$s .= '</ul>';
}
echo $s;

$min_view = 1;
include W2P_BASE_DIR . '/modules/tasks/todo.php';
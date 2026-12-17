<?php
/** @var w2p_Core_CAppUI $AppUI */
if (!defined('W2P_BASE_DIR')) {
	die('You should not access this file directly.');
}

$project_id = (int) w2PgetParam($_REQUEST, 'project_id', 0);
$report_type = w2PgetParam($_REQUEST, 'report_type', '');
// A report's file name (tasklogs, overall...): it is also written into the
// form's action, so nothing else is accepted.
$report_type = (is_string($report_type) && preg_match('/^[A-Za-z0-9_ -]+$/', $report_type)) ? $report_type : '';

$canReport = canView('reports');
$canRead = canView('projects', $project_id);
if (!$canReport && !$canRead) {
	$AppUI->redirect(ACCESS_DENIED);
}

$project_list = array('0' => $AppUI->_('All', UI_OUTPUT_RAW));

$projectObj = new CProject();
$projectList = $projectObj->getAllowedProjects($AppUI->user_id, false);

$company = new CCompany();
$companyList = $company->loadAll();

foreach ($projectList as $pr) {
    if ($pr['project_id'] == $project_id) {
        $display_project_name = htmlspecialchars((string) ('(' . $companyList[$pr['project_company']]['company_name'] . ') ' . $pr['project_name']), ENT_QUOTES, 'UTF-8');
    }
    $project_list[$pr['project_id']] = '(' . $companyList[$pr['project_company']]['company_name'] . ') ' . $pr['project_name'];
}

// get the prefered date format
$df = $AppUI->getPref('SHDATEFORMAT');

$loader = new w2p_FileSystem_Loader();
$reports = $loader->readFiles(W2P_BASE_DIR . '/modules/reports/reports', '\.php$');
asort($reports);

// setup the title block
if (!$suppressHeaders) {
	$titleBlock = new w2p_Theme_TitleBlock('Reports', 'icon.png', $m);
	$titleBlock->addCrumb('?m=projects', 'projects list');
	if ($project_id) {
		$titleBlock->addCrumb('?m=projects&amp;a=view&amp;project_id=' . $project_id, 'view this project');
	}
	if ($report_type) {
		$titleBlock->addCrumb('?m=reports&amp;project_id=' . $project_id, 'reports index');
	}
	$titleBlock->show();
}

$report_type_var = w2PgetParam($_GET, 'report_type', '');
if (!empty($report_type_var)) {
	$report_type_var = '&amp;report_type=' . htmlspecialchars(rawurlencode($report_type), ENT_QUOTES, 'UTF-8');
}
if (!$suppressHeaders) {
	if (!isset($display_project_name)) {
		$display_project_name = $AppUI->_('All');
	}
?>
<div class="d-flex flex-wrap align-items-center gap-3 mb-3 w2p-report-project">
	<span><?php echo $AppUI->_('Selected Project') . ': <b>' . $display_project_name . '</b>'; ?></span>
	<form name="changeMe" action="./index.php?m=reports<?php echo $report_type_var; ?>" method="post" accept-charset="utf-8">
	<label><?php echo $AppUI->_('Projects') . ': ' . arraySelect($project_list, 'project_id', 'size="1" class="text" data-w2p-autosubmit', $project_id, false); ?></label>
	</form>
</div>

<?php
}
if ($report_type) {
	$report_type = $loader->checkFileName($report_type);
	$report_type = str_replace(' ', '_', $report_type);
	require W2P_BASE_DIR . '/modules/reports/reports/' . $report_type . '.php';
} else {
    echo $AppUI->getTheme()->styleRenderBoxTop();
	$s = '';
	$s .= '<div class="std">';
	$s .= '<h2 class="h5">' . $AppUI->_('Reports Available') . '</h2>';
	$s .= '<dl class="row w2p-details">';

	foreach ($reports as $key => $v) {
		$type = str_replace('.php', '', $v);
        $link = 'index.php?m=reports&project_id=' . $project_id . '&report_type=' . $type;

        /*
         * TODO: There needs to be a better approach to adding the suppressHeaders
         *   part but I can't come up with anything better at the moment..
         *
         *   ~ caseydk, 08 May 2011
         */
        $suppressHeaderReports = array('completed', 'upcoming', 'overdue');
        if (in_array($type, $suppressHeaderReports)) {
            $link .= '&suppressHeaders=1';
        }

		$s .= '<dt class="col-sm-4 col-lg-3"><a href="'.$link.'">'.$AppUI->_($type.'_name') . '</a></dt>';
		$s .= '<dd class="col-sm-8 col-lg-9"><div class="w2p-prose">' . $AppUI->_($type.'_desc') . '</div></dd>';
	}
	$s .= '</dl></div>';
	echo $s;
}


<?php
/** @var w2p_Core_CAppUI $AppUI */
if (!defined('W2P_BASE_DIR')) {
	die('You should not access this file directly.');
}

global $AppUI, $company, $tab, $customLookups;

$sort = w2PsafeOrderBy(w2PgetParam($_GET, 'sort', 'project_name'), 'project_name');
if ($sort == 'project_priority') {
	$sort .= ' DESC';
}

$items = $company->projects($AppUI, $company->company_id, !$tab, $sort);

$module = new w2p_System_Module();
$fields = $module->loadSettings('projects', 'company_view');

if (0 == count($fields)) {
    $fieldList = array('project_priority', 'project_name', 'project_owner',
        'project_start_date', 'project_end_date', 'project_status');
    $fieldNames = array('P', 'Name', 'Owner', 'Started', 'End', 'Status',);

    $module->storeSettings('projects', 'company_view', $fieldList, $fieldNames);

    $fields = array_combine($fieldList, $fieldNames);
}
// Installs set up before 5.1 stored the Owner column as user_username, which
// prints the owner's login name; project_owner prints their name, as the
// other lists do.
if (array_key_exists('user_username', $fields) && !array_key_exists('project_owner', $fields)) {
    $renamed = array();
    foreach ($fields as $field => $name) {
        $renamed[('user_username' === $field) ? 'project_owner' : $field] = $name;
    }
    $fields = $renamed;
}
?>
<a name="projects-company_view"> </a>
<?php

$pstatus = w2PgetSysVal('ProjectStatus');
$countries = w2PgetSysVal('GlobalCountries');
$company_types = w2PgetSysVal('CompanyType');
$customLookups = array('project_status' => $pstatus,
    'company_type' => $company_types, 'company_country' => $countries);

include $AppUI->getTheme()->resolveTemplate('companies/vw_projects');
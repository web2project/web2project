<?php
/** @var w2p_Core_CAppUI $AppUI */
if (!defined('W2P_BASE_DIR')) {
    die('You should not access this file directly.');
}

$form = new w2p_Output_HTML_FormHelper($AppUI);
$form->setRequired(w2PrequiredFieldNames(w2PgetSysVal('ProjectRequiredFields')));

?>
<form name="editFrm" action="?m=<?php echo $m; ?>" method="post" accept-charset="utf-8" class="addedit projects">
    <input type="hidden" name="dosql" value="do_project_aed" />
    <input type="hidden" name="project_id" value="<?php echo (int) $object->getId(); ?>" />
    <input type="hidden" name="project_creator" value="<?php echo is_null($object->project_creator) ? $AppUI->user_id : $object->project_creator; ?>" />
    <input type="hidden" name="project_contacts" id="project_contacts" value="<?php echo implode(',', $selected_contacts); ?>" />
    <input type="hidden" name="datePicker" value="project" />
    <?php echo $form->addNonce(); ?>

    <div class="std addedit projects">
        <div class="column left">
            <?php $form->showRequiredLegend(); ?>
            <p>
                <?php $form->showLabel('Name', 'project_name'); ?>
                <?php
                $options = array();
                $options['maxlength'] = 255;
                $options['onBlur'] = 'setShort()';
                $form->showField('project_name', $object->project_name, $options); ?>
            </p>
            <p>
                <?php $form->showLabel('Parent Project', 'project_parent'); ?>
                <?php echo arraySelect($structprojects, 'project_parent', 'size="1" style="width:250px;" class="text"', $object->project_parent ? $object->project_parent : 0) ?>
            </p>
            <p>
                <?php $form->showLabel('Company', 'project_company'); ?>
                <?php echo arraySelect($companies, 'project_company', 'class="text" size="1"', $object->project_company); ?>
            </p>
            <?php
            if ($AppUI->isActiveModule('departments') && canAccess('departments')) {
                //Build display list for departments
                $company_id = $object->project_company;
                $selected_departments = array();
                if ($object_id) {
                    $myDepartments = $object->getDepartmentList();
                    $selected_departments = (count($myDepartments) > 0) ? array_keys($myDepartments) : array();
                }
                $departments_count = 0;
                $department_selection_list = getDepartmentSelectionList($company_id, $selected_departments);
                if ($department_selection_list != '' || $object_id) {
                    $department_selection_list = '<p>' . $form->addLabel('Departments', 'project_departments') . '<select name="project_departments[]" id="project_departments" multiple="multiple" class="text"><option value="0"></option>' . $department_selection_list . '</select></p>';
                } else {
                    $department_selection_list = '<input type="button" class="button" value="' . $AppUI->_('Select department...') . '" aria-label="' . $AppUI->_('Select department...') . ' ' . w2p_new_window_text() . '" onclick="javascript:popDepartment();" /><input type="hidden" name="project_departments"';
                }
                // Let's check if the actual company has departments registered
                if ($department_selection_list != '') {
                    echo $department_selection_list;
                }
            }
            ?>
            <p>
                <?php $form->showLabel('Project Owner', 'project_owner'); ?>
                <?php
                // pull users
                $perms = &$AppUI->acl();
                $users = $perms->getPermittedUsers('projects');
                ?>
                <?php $form->showField('project_owner', $object->project_owner, array(), $users); ?>
            </p>
            <p>
                <?php $form->showLabel('Contacts'); ?>
                <input type="button" class="button btn btn-primary btn-mini" value="<?php echo $AppUI->_('Select contacts...'); ?>" aria-label="<?php echo $AppUI->_('Select contacts...') . ' ' . w2p_new_window_text(); ?>" onclick="javascript:popContacts();" />
            </p>
            <p>
                <?php $form->showLabel('Start Date', 'project_start_date'); ?>
                <?php $form->showField('project_start_date', $object->project_start_date); ?>
            </p>
            <p>
                <?php $form->showLabel('Target Finish Date', 'project_end_date'); ?>
                <?php $form->showField('project_end_date', $object->project_end_date); ?>
            </p>
            <p>
                <?php $form->showLabel('Actual Finish Date'); ?>
                <?php
                if ($object_id) {
                    echo $actual_end_date ? '<a href="?m=tasks&amp;a=view&amp;task_id=' . $criticalTasks[0]['task_id'] . '">' : '';
                    echo $actual_end_date ? '<span ' . $style . '>' . $actual_end_date->format($df) . '</span>' : '-';
                    echo $actual_end_date ? '</a>' : '';
                } else {
                    echo $AppUI->_('Dynamically calculated');
                }
                ?>
            </p>
            <p>
                <?php $form->showLabel('Project Location', 'project_location'); ?>
                <?php $form->showField('project_location', $object->project_location, array('maxlength' => 50)); ?>
            </p>
            <?php if (w2PgetConfig('budget_info_display', false)) { ?>
                <p>
                    <?php $form->showLabel('Target Budgets'); ?>
                    &nbsp;
                </p>
                <?php
                $billingCategory = w2PgetSysVal('BudgetCategory');
                $totalBudget = 0;
                foreach ($billingCategory as $id => $category) {
                    $amount = 0;
                    if (isset($object->budget[$id])) {
                        $amount = $object->budget[$id]['budget_amount'];
                    }
                    $totalBudget += $amount;
                    ?>
                    <p>
                        <?php $form->showLabel($AppUI->_($category)); ?>
                        <?php echo $w2Pconfig['currency_symbol']; ?> <?php $form->showField("budget_$id", $amount, array('maxlength' => 15)); ?>
                    </p>
                <?php
                }
                ?>
                <p>
                    <?php $form->showLabel('Total Target Budget'); ?>
                    <?php echo $w2Pconfig['currency_symbol'] ?> <?php echo formatCurrency($totalBudget, $AppUI->getPref('CURRENCYFORM')); ?>
                </p>
                <p>
                    <?php $form->showLabel('Actual Budget'); ?>
                    <?php
                    if ($object_id > 0) {
                        echo $w2Pconfig['currency_symbol'] . '&nbsp;' . formatCurrency($object->project_actual_budget, $AppUI->getPref('CURRENCYFORM'));
                    } else {
                        echo $AppUI->_('Dynamically calculated');
                    }
                    ?>
                </p>
            <?php } ?>
            <?php $form->showCancelButton(); ?>
        </div>
        <div class="column right">
            <p>
                <?php $form->showLabel('Priority', 'project_priority'); ?>
                <?php $form->showField('project_priority', (int) $object->project_priority, array(), $projectPriority); ?>
            </p>
            <p>
                <?php $form->showLabel('Short Name', 'project_short_name'); ?>
                <?php $form->showField('project_short_name', $object->project_short_name, array('maxlength' => 10)); ?>
            </p>
            <p>
                <?php $form->showLabel('Color Identifier', 'project_color_identifier'); ?>
                <input id="project_color_identifier" type="text" name="project_color_identifier" value="<?php echo htmlspecialchars(($object->project_color_identifier) ? (string) $object->project_color_identifier : 'FFFFFF', ENT_QUOTES, 'UTF-8'); ?>" size="10" maxlength="6" onblur="setColor();" class="text" />
                <a href="javascript: void(0);" onclick="newwin=window.open('./index.php?m=public&a=color_selector&dialog=1&callback=setColor', 'calwin', 'width=320, height=300, scrollbars=no');"><?php echo $AppUI->_('change color'); ?><?php echo w2p_new_window_note(); ?></a>
                <a href="javascript: void(0);" aria-hidden="true" tabindex="-1" onclick="newwin=window.open('./index.php?m=public&a=color_selector&dialog=1&callback=setColor', 'calwin', 'width=320, height=300, scrollbars=no');"><span id="test" style="border:solid;border-width:1;border-right-width:0;background:#<?php echo htmlspecialchars(($object->project_color_identifier) ? (string) $object->project_color_identifier : 'FFFFFF', ENT_QUOTES, 'UTF-8'); ?>;">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span><span style="border:solid;border-width:1;border-left-width:0;background:#FFFFFF">&nbsp;&nbsp;</span></a>
            </p>
            <p>
                <?php $form->showLabel('Project Type', 'project_type'); ?>
                <?php $form->showField('project_type', (int) $object->project_type, array(), $ptype); ?>
            </p>
            <p>
                <?php $form->showLabel('Status', 'project_status'); ?>
                <?php $form->showField('project_status', $object->project_status, array(), $pstatus); ?>
            </p>
            <p>
                <label><?php echo $AppUI->_('Progress'); ?>:</label>
                <strong><?php echo sprintf("%.1f%%", $object->project_percent_complete); ?></strong>
            </p>
            <p>
                <label for="project_active"><?php echo $AppUI->_('Active'); ?>?</label>
                <input type="checkbox" value="1" name="project_active" id="project_active" <?php echo $object->project_active || $object_id == 0 ? 'checked="checked"' : ''; ?> />
            </p>
            <p>
                <?php $form->showLabel('Import tasks from', 'import_tasks_from'); ?>
                <?php
                $templates = $object->loadAll('project_name', 'project_status = ' . w2PgetConfig('template_projects_status_id'));
                $templateProjects[] = '';
                foreach($templates as $key => $data) {
                    $templateProjects[$key] = $data['project_name'];
                }
                echo arraySelect($templateProjects, 'import_tasks_from', 'size="1" class="text"', -1, false);
                ?>
            </p>
            <p>
                <?php $form->showLabel('Description', 'project_description'); ?>
                <?php $form->showField('project_description', $object->project_description); ?>
            </p>
            <p>
                <?php $form->showLabel('Notify by Email', 'email_project_owner_box'); ?>
                <input type="checkbox" name="email_project_owner_box" id="email_project_owner_box" <?php echo ($tl_task ? 'checked="checked"' : '');?> />
                <?php echo $AppUI->_('Project Owner'); ?>
                <input type="hidden" name="email_project_owner" id="email_project_owner" value="<?php echo ($object->project_owner ? $object->project_owner : '0');?>" />
                <label class="form-check-label"><input type='checkbox' name='email_project_contacts_box' id='email_project_contacts_box' <?php echo ($tl_proj ? 'checked="checked"' : ''); ?> />
                <?php echo $AppUI->_('Project Contacts'); ?></label>
            </p>
            <p>
                <?php $form->showLabel('URL', 'project_url'); ?>
                <?php $form->showField('project_url', $object->project_url, array('maxlength' => 255)); ?>
            </p>
            <p>
                <?php $form->showLabel('Staging URL', 'project_demo_url'); ?>
                <?php $form->showField('project_demo_url', $object->project_demo_url, array('maxlength' => 255)); ?>
            </p>
            <?php
            $custom_fields = new w2p_Core_CustomFields($m, $a, $object->project_id, 'edit');
            echo $custom_fields->getHTML();
            ?>
            <?php $form->showSaveButton(); ?>
        </div>
    </div>
</form>
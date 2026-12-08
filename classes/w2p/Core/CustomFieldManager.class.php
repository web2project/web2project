<?php

/**
 * @package web2project\core
 */

class w2p_Core_CustomFieldManager extends w2p_Core_BaseObject {

    public $field_id = 0;
    public $field_module = '';
    public $field_page = 'addedit';
    public $field_htmltype = '';
    public $field_datatype = 'alpha';
    public $field_order = 0;
    public $field_name = '';
    public $field_extratags = '';
    public $field_description = '';
    public $field_published = 1;

    protected $html_types = array();

    public function __construct() {
        parent::__construct('custom_fields_struct', 'field_id', 'system');

        $this->html_types = array('textinput' => 'Text Input', 'textarea' => 'Text Area',
                    'checkbox' => 'Checkbox', 'select' => 'Select List', 'label' => 'Label',
                    'separator' => 'Separator', 'href' => 'Weblink', 'email' => 'Email');
    }

    public function getType($name) {
        return $this->html_types[$name];
    }

    public function getTypes() {
        return $this->html_types;
    }

    public function getModuleList() {
        $q = $this->_getQuery();
        $q->addTable('modules');
        $q->addOrder('mod_ui_order');
        // The Calendar module's directory has been 'events' since migration 049.
        $q->addWhere("mod_directory IN ('companies', 'projects', 'tasks', 'events', 'contacts', 'users')");

        return $q->loadList();
    }

    public function getStructure($moduleName) {
        $q = $this->_getQuery();
        $q->addTable('custom_fields_struct');
        $q->addWhere("field_module = '$moduleName'");
        $q->addOrder('field_order ASC');

        return $q->loadList();
    }

    /**
     * A deleted field takes its saved values and its select options with it.
     */
    protected function hook_postDelete() {
        $field_id = (int) ($this->_old_key ?: $this->field_id);
        if ($field_id) {
            $q = $this->_getQuery();
            $q->setDelete('custom_fields_values');
            $q->addWhere('value_field_id = ' . $field_id);
            $q->exec();
            $q->clear();

            $q->setDelete('custom_fields_lists');
            $q->addWhere('field_id = ' . $field_id);
            $q->exec();
        }

        parent::hook_postDelete();
    }
}

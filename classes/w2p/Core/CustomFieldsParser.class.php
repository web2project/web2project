<?php

/**
 * @package web2project\core
 */
class w2p_Core_CustomFieldsParser {
    /** @var array */
    public $fields_array = array();
    public $custom_record_type;
    /** @var array */
    public $previous_data = array();
    /** @var int */
    public $row_id = 0;
    /** @var array */
    public $custom_record_types = array();

    /** @var string */
    public $table_name = 'tasks';
    /** @var string */
    public $field_name = 'task_custom';
    /** @var string */
    public $id_field_name = 'task_id';
    // The visible field keys per record type, filled by _getVisibleKeysForType().
    /** @var array */
    protected $visible_keys = array();

    /**
     * Reads the custom fields of one record type.
     *
     * @param string $custom_record_type Field type: TaskCustomFields, CompanyCustomFields
     * @param int    $row_id             The record the values belong to
     */
    public function __construct($custom_record_type, $row_id = 0) {
        $this->custom_record_type = $custom_record_type;

        $this->_fetchFields();
        $this->_fetchCustomRecordTypes();

        switch ($this->custom_record_type) {
            case 'TaskCustomFields':
                $this->table_name = 'tasks';
                $this->field_name = 'task_custom';
                $this->id_field_name = 'task_id';
                break;
            case 'CompanyCustomFields':
                $this->table_name = 'companies';
                $this->field_name = 'company_custom';
                $this->id_field_name = 'company_id';
                break;
            default:
                break;
        }

        $this->row_id = $row_id;
        if ($this->row_id != 0) {
            $this->_fetchPreviousData();
        }
    }

    /**
     * Reads the field definitions from the record type's system value list.
     *
     * @return void
     */
    public function _fetchFields() {
        $this->fields_array = w2PgetSysVal($this->custom_record_type);
    }

    /**
     * Reads the record types (task or company types) the fields can be limited
     * to.
     *
     * @return void
     */
    public function _fetchCustomRecordTypes() {
        switch ($this->custom_record_type) {
            case 'TaskCustomFields':
                $field_types = 'TaskType';
                break;
            case 'CompanyCustomFields':
                $field_types = 'CompanyType';
                break;
        }
        $this->custom_record_types = w2PgetSysVal($field_types);
    }

    /**
     * Reads the record's stored values from its custom column.
     *
     * @return void
     */
    public function _fetchPreviousData() {
        $q = new w2p_Database_Query;
        $q->addTable($this->table_name);
        $q->addQuery($this->field_name);
        $q->addWhereEquals($this->id_field_name, (int) $this->row_id);
        $previous_data = $q->loadResult();

        if ($previous_data != '') {
            // Custom field values and settings are arrays and strings: an
            // object in them can only be an attack, so none is created here
            // or below.
            $previous_data = unserialize($previous_data, array('allowed_classes' => false));
            $previous_data = !is_array($previous_data) ? array() : $previous_data;
        } else {
            $previous_data = array();
        }
        $this->previous_data = $previous_data;
    }

    /**
     * A field's label: bold text for a label field, a label element otherwise.
     *
     * @return string
     */
    public function _getLabelHTML($field_config) {
        if ($field_config['type'] == 'label') {
            return '<strong>' . $field_config['name'] . '</strong>';
        }

        return '<label>' . $field_config['name'] . ':</label>';
    }

    /**
     * A field's control for the edit form, with its stored value.
     *
     * @return string
     */
    public function parseEditField($key) {
        $field_config = unserialize($this->fields_array[$key], array('allowed_classes' => false));
        $parsed = '<p id="custom_tr_' . $key . '">';

        $parsed .= $this->_getLabelHTML($field_config);
        switch ($field_config['type']) {
            case 'select':
                $selectOptions = explode(',', $field_config['selects']);
                $parsed .= arraySelect($selectOptions, 'custom_' . $key, 'size="1" class="text" ' . $field_config['options'], (isset($this->previous_data[$key]) ? $this->previous_data[$key] : ''));
                break;
            case 'textarea':
                $parsed .= '<textarea name="custom_' . $key . '" class="textarea" ' . $field_config['options'] . '>' . (isset($this->previous_data[$key]) ? $this->previous_data[$key] : '') . '</textarea>';
                break;
            case 'checkbox':
                $options_array = explode(',', $field_config['selects']);
                $parsed .= '<span>';
                foreach ($options_array as $option) {
                    $checked = '';
                    if (isset($this->previous_data[$key]) && array_key_exists($option, array_flip($this->previous_data[$key]))) {
                        $checked = 'checked';
                    }
                    $parsed .= '<input type="checkbox" value="' . $option . '" name="custom_' . $key . '[]" class="text" style="border:0" ' . $checked . ' ' . $field_config['options'] . ' />' . $option . '<br />';
                    $checked = '';
                }
                $parsed .= '</span>';
                break;
            default:
                $parsed .= '<input type="text" name="custom_' . $key . '" class="text" ' . $field_config['options'] . ' value="' . (isset($this->previous_data[$key]) ? $this->previous_data[$key] : '') . '" />';
        }
        $parsed .= '</p>';
        return $parsed;
    }

    /**
     * A field's stored value for the view page.
     *
     * @return string
     */
    public function parseViewField($key) {
        $field_config = unserialize($this->fields_array[$key], array('allowed_classes' => false));
        $parsed = '<p id="custom_tr_' . $key . '">';
        $parsed .= $this->_getLabelHTML($field_config);
        switch ($field_config['type']) {
            case 'text':
                $parsed .= '<span class="hilite">' . w2PformSafe((isset($this->previous_data[$key]) ? $this->previous_data[$key] : '')) . '</span>';
                break;
            case 'href':
                $parsed .= '<span class="hilite"><a href="' . w2PformSafe((isset($this->previous_data[$key]) ? $this->previous_data[$key] : '')) . '">' . w2PformSafe((isset($this->previous_data[$key]) ? $this->previous_data[$key] : '')) . '</a></span>';
                break;
            case 'select':
                $optionarray = explode(',', $field_config['selects']);
                $parsed .= '<span class="hilite">' . w2PformSafe((isset($this->previous_data[$key]) ? $optionarray[$this->previous_data[$key]] : '')) . '</span>';
                break;
            case 'textarea':
                $parsed .= '<span class="hilite">' . w2PformSafe((isset($this->previous_data[$key]) ? $this->previous_data[$key] : '')) . '</span>';
                break;
            case 'checkbox':
                $optionarray = explode(',', $field_config['selects']);
                $parsed .= '<span>';
                foreach ($optionarray as $option) {
                    $checked = '';
                    if (isset($this->previous_data[$key]) && array_key_exists($option, array_flip($this->previous_data[$key]))) {
                        $checked = 'checked';
                    }
                    $parsed .= '<input type="checkbox" value="' . $option . '" name="custom_' . $key . '[]" class="text" locked style="border:0" ' . $checked . ' ' . $field_config['options'] . ' disabled />' . $option . '<br />';
                }
                $parsed .= '</span>';
                break;
        }
        $parsed .= '</p>';
        return $parsed;
    }

    /**
     * Every field for the edit form or the view page, limited to one record
     * type when given.
     *
     * @param bool $edit
     *
     * @return string
     */
    public function parseTableForm($edit = false, $record_type = null) {
        $parsed = '<div class="w2p-custom-fields">';

        $visible_keys = array();
        if (!is_null($record_type)) {
            $visible_keys = $this->_getVisibleKeysForType($record_type);
        }

        foreach ($this->fields_array as $key => $notUsed) {
            if ($edit) {
                $fnc_name = 'parseEditField';
            } else {
                $fnc_name = 'parseViewField';
            }

            if (in_array($key, $visible_keys)) {
                $parsed .= $this->$fnc_name($key);
            } else
                if (is_null($record_type)) {
                    $parsed .= $this->$fnc_name($key);
                }
        }
        $parsed .= '</div>';
        return $parsed;
    }

    /**
     * The keys of the fields shown for a record type (fields for every type
     * included).
     */
    public function _getVisibleKeysForType($record_type) {

        if (isset($this->visible_keys[$record_type])) {
            return $this->visible_keys[$record_type];
        } else {
            $this->visible_keys[$record_type] = array();
        }

        foreach ($this->fields_array as $key => $field) {
            $field_config = unserialize($field, array('allowed_classes' => false));
            if ($field_config['record_type'] == $record_type || $field_config['record_type'] == '') {
                $this->visible_keys[$record_type][] = $key;
            }
        }
        return $this->visible_keys[$record_type];
    }

    /**
     * A JavaScript function that shows the fields of one record type.
     *
     * @return string
     */
    public function _parseShowFunction($key) {
        $parsed = '';
        $record_type = $this->custom_record_types[$key];

        $record_type = str_replace(' ', '_', $record_type);
        $parsed .= 'function show' . $record_type . "(){\n";

        foreach ($this->_getVisibleKeysForType($record_type) as $visible_key) {
            $parsed .= "document.getElementById('custom_tr_$visible_key').style.display='';\n";
        }
        $parsed .= "}\n";

        return $parsed;
    }

    /**
     * The JavaScript show functions for every record type.
     *
     * @return string
     */
    public function parseShowFunctions() {
        $parsed = '';

        foreach ($this->custom_record_types as $key => $notUsed) {
            $parsed .= $this->_parseShowFunction($key);
        }
        return $parsed;
    }

    /**
     * A JavaScript function that hides every field limited to a record type.
     *
     * @return string
     */
    public function showHideAllRowsFunction() {
        $parsed = "function hideAllRows(){\n";
        foreach ($this->fields_array as $key => $field_config) {
            $field_config = unserialize($field_config, array('allowed_classes' => false));
            if ($field_config['record_type'] != '') {
                $parsed .= "document.getElementById('custom_tr_$key').style.display='none';\n";
            }
        }
        $parsed .= "}\n";
        return $parsed;
    }
}
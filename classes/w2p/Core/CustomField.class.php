<?php

/**
 * @package web2project\core
 *
 * @abstract
 */

class w2p_Core_CustomField {
    // An id attribute in the field's extra tags, not one inside another
    // attribute's name (data-id=, valid=).
    const EXTRA_TAGS_ID = '/(?<![\w-])id\s*=\s*["\']?([^"\'\s>]+)/i';

    public $field_id;
    public $field_order;
    public $field_name;
    public $field_description;
    /** @var string */
    public $field_htmltype = 'textinput';
    public $field_published;
    // TODO - data type, meant for validation if you just want numeric data in a text input
    // but not yet implemented
    public $field_datatype;

    public $field_extratags;

    public $object_id = null;

    /** @var int */
    public $value_id = 0;

    public $value_charvalue;
    public $value_intvalue;

    /**
     * A custom field from its definition in custom_fields_struct.
     */
    public function __construct($field_id, $field_name, $field_order, $field_description, $field_extratags, $field_published) {
        $this->field_id = $field_id;
        $this->field_name = $field_name;
        $this->field_order = $field_order;
        $this->field_description = $field_description;
        $this->field_extratags = $field_extratags;
        $this->field_published = $field_published;
    }

    /**
     * Loads this field's value for one record.
     *
     * @return void
     */
    public function load($object_id) {
        // Override Load Method for List type Classes

        $q = new w2p_Database_Query;
        $q->addTable('custom_fields_values');
        $q->addWhere('value_field_id = ' . (int) $this->field_id);
        $q->addWhere('value_object_id = ' . (int) $object_id);
        $q->exec();
        $row = $q->fetchRow();

        if ($row) {
            $value_id = $row['value_id'];
            $value_charvalue = $row['value_charvalue']; 
            $value_intvalue = $row['value_intvalue'];

            if ($value_id != null) {
                $this->value_id = $value_id;
                $this->value_charvalue = $value_charvalue;
                $this->value_intvalue = $value_intvalue;
            }        
        }

    }

    /**
     * Saves this field's value for one record; returns an error message when
     * it can't (nothing on success).
     */
    public function store($object_id) {
        global $db;

        $object_id = (int) $object_id;

        if ($object_id) {
            $this->value_intvalue = (int) $this->value_intvalue;

            $q = new w2p_Database_Query;
            $q->addTable('custom_fields_values');

            if ($this->value_id) {
                $q->addUpdate('value_charvalue', $this->value_charvalue);
                $q->addUpdate('value_intvalue', $this->value_intvalue);
                $q->addWhere('value_id = ' . (int) $this->value_id);
            } else {
                $q->addInsert('value_module', '');
                $q->addInsert('value_field_id', $this->field_id);
                $q->addInsert('value_object_id', $object_id);
                $q->addInsert('value_charvalue', $this->value_charvalue);
                $q->addInsert('value_intvalue', $this->value_intvalue);
            }
            $rs = $q->exec();

            $q->clear();
            if (!$rs) {
                return (new w2p_Database_Connection($GLOBALS['db']))->failureDescription('custom_fields_values', $object_id);
            }
        } else {
            return 'Error: Cannot store field (' . $this->field_name . '), associated id not supplied.';
        }
    }

    /**
     * Deletes the custom field values of one object.
     *
     * Object ids are only unique within a module (task 1 and company 1 both
     * exist) and value_module is not filled in, so the values are matched to
     * the module through their field definition. Without a module, values of
     * every module with that id are deleted (the old behaviour).
     *
     * @param int         $object_id
     * @param string|null $module    the module the object belongs to, e.g. 'tasks'
     *
     * @return void
     */
    public function deleteByObject($object_id, $module = null)
    {
        $q = new w2p_Database_Query;
        $q->setDelete('custom_fields_values');
        $q->addWhere('value_object_id=' . (int) $object_id);
        if (null !== $module) {
            $q->addWhere('value_field_id IN (SELECT field_id FROM ' . w2PgetConfig('dbprefix', '') . 'custom_fields_struct WHERE field_module = ' . $q->quote($module) . ')');
        }
        $q->exec();
    }
    /**
     * Sets the field's number value (checkboxes and lists).
     *
     * @return void
     */
    public function setIntValue($v) {
        $this->value_intvalue = $v;
    }

    /**
     * The field's number value (checkboxes and lists).
     */
    public function intValue() {
        return $this->value_intvalue;
    }

    /**
     * Sets the field's value.
     *
     * @return void
     */
    public function setValue($v) {
        $this->value_charvalue = $v;
    }

    /**
     * The field's value.
     */
    public function value() {
        return $this->value_charvalue;
    }

    /**
     * The field's text value.
     */
    public function charValue() {
        return $this->value_charvalue;
    }

    /**
     * The value as HTML text, for a form field's value or a view page. Values
     * are saved as typed, so they are escaped where they are printed. Entities
     * already in a value are left alone, as w2p_url() and w2p_email() do.
     *
     * @return string
     */
    protected function escapedValue() {
        return htmlspecialchars((string) $this->charValue(), ENT_QUOTES, 'UTF-8', false);
    }

    /**
     * Sets the id of the stored value (custom_fields_values).
     *
     * @return void
     */
    public function setValueId($v) {
        $this->value_id = $v;
    }

    /**
     * The id of the stored value (custom_fields_values).
     */
    public function valueId() {
        return $this->value_id;
    }

    /**
     * The field's name, used as its form field name.
     */
    public function fieldName() {
        return $this->field_name;
    }

    /**
     * The field's label.
     */
    public function fieldDescription() {
        return $this->field_description;
    }

    /**
     * The field's id.
     */
    public function fieldId() {
        return $this->field_id;
    }

    /**
     * The field's HTML type, such as "textinput" or "select".
     */
    public function fieldHtmlType() {
        return $this->field_htmltype;
    }

    /**
     * The field's extra HTML attributes, with an id attribute unless they set
     * one.
     *
     * @return string
     */
    public function fieldExtraTags() {
        return $this->field_extratags . $this->showId();
    }

    /**
     * The id of the field's control: the one showId() adds, or the one the
     *   field's extra tags already set.
     */
    public function controlId() {
        if (preg_match(self::EXTRA_TAGS_ID, $this->field_extratags, $match)) {
            return $match[1];
        }
        return $this->field_name . '_' . $this->field_id;
    }

    /**
     * The field's label. In edit mode it names its control (WCAG 1.3.1, 4.1.2).
     *
     * @return string
     */
    protected function labelHTML($mode) {
        $for = ('edit' == $mode) ? ' for="' . w2PformSafe($this->controlId()) . '"' : '';
        return '<label' . $for . '>' . $this->field_description . ':</label>';
    }

    /**
     * The field's position in the form.
     */
    public function fieldOrder() {
        return $this->field_order;
    }

    /**
     * Whether the field is shown.
     */
    public function fieldPublished() {
        return $this->field_published;
    }

    /**
     * By default, the html elements for the Custom Fields don't have an id.
     *   This adds one automagically using the field name and id. Of course,
     *   using the fieldExtraTags, it's possible that someone already included
     *   one.. so we check for that before adding our own.
     *
     * @return string
     */
    protected function showId() {
        if (!preg_match(self::EXTRA_TAGS_ID, $this->field_extratags)) {
            return ' id="' . w2PformSafe($this->controlId()) . '" ';
        } else {
            return '';
        }
    }
}
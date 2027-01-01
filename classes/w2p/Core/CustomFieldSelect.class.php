<?php

/**
 * Produces a SELECT list, extends the load method so that the option list
 *    can be loaded from a seperate table
 *
 * @package web2project\core
 */

class w2p_Core_CustomFieldSelect extends w2p_Core_CustomField
{
    public $options;
    /** @var string */
    public $field_htmltype = 'select';

    /**
     * A drop-down custom field, with its options loaded.
     */
    public function __construct($field_id, $field_name, $field_order, $field_description, $field_extratags, $field_published)
    {
        parent::__construct($field_id, $field_name, $field_order, $field_description, $field_extratags, $field_published);

        $this->options = new w2p_Core_CustomOptionList($field_id);
        $this->options->load();
    }

    /**
     * The field as a drop-down on the edit form, or the chosen option on the
     * view page.
     */
    public function getHTML($mode) {
        $html = $this->labelHTML($mode);

        switch ($mode) {
            case 'edit':
                $html .= $this->options->getHTML($this->fieldName(), $this->intValue(), $this->controlId());
                break;
            case 'view':
                $html .= htmlspecialchars($this->options->itemAtIndex($this->intValue()), ENT_QUOTES, 'UTF-8', false);
                break;
        }
        return $html;
    }

    /**
     * Sets the chosen option's id.
     */
    public function setValue($v) {
        $this->value_intvalue = $v;
    }

    /**
     * The chosen option's id.
     */
    public function value() {
        return $this->value_intvalue;
    }
}
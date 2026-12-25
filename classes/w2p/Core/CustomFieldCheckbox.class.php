<?php

/**
 * Produces an INPUT Element of the CheckBox type in edit mode, view mode
 *   indicates 'Yes' or 'No'
 *
 * @package web2project\core
 */

class w2p_Core_CustomFieldCheckbox extends w2p_Core_CustomField
{
    /** @var string */
    public $field_htmltype = 'checkbox';

    /**
     * The field as a checkbox on the edit form, or Yes/No on the view page.
     */
    public function getHTML($mode) {
        $html = $this->labelHTML($mode);
        switch ($mode) {
            case 'edit':
                $bool_tag = ($this->intValue()) ? 'checked="checked"': '';
                $html .= '<input type="checkbox" name="' . $this->fieldName() . '" value="1" ' . $bool_tag . $this->fieldExtraTags() . '/>';
                break;
            case 'view':
                $bool_text = ($this->intValue()) ? 'Yes': 'No';
                $html .= $bool_text;
                break;
        }
        return $html;
    }

    /**
     * Sets whether the box is ticked.
     */
    public function setValue($v) {
        $this->value_intvalue = $v;
    }
}
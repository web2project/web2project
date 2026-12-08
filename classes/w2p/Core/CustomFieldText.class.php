<?php

/**
 * Produces an INPUT Element of the TEXT type in edit mode
 *
 * @package web2project\core
 */

class w2p_Core_CustomFieldText extends w2p_Core_CustomField
{
    public $field_htmltype = 'textinput';

    public function getHTML($mode)
    {
        $html = $this->labelHTML($mode);
        switch ($mode) {
            case 'edit':
                $html .= '<input type="text" class="text" name="' . $this->fieldName() . '" value="' . $this->escapedValue() . '" ' . $this->fieldExtraTags() . ' />';
                break;
            case 'view':
                $html .= '&nbsp;' . $this->escapedValue();
                break;
        }
        return $html;
    }
}
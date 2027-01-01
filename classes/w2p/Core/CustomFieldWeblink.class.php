<?php

/**
 * Produces an INPUT Element of the TEXT type in edit mode and a <a href> </a>
 * weblink in display mode
 *
 * @package web2project\core
 */

class w2p_Core_CustomFieldWeblink extends w2p_Core_CustomField
{
    /** @var string */
    public $field_htmltype = 'href';

    /**
     * The field as a text box on the edit form, or a link on the view page.
     */
    public function getHTML($mode) {
        $html = $this->labelHTML($mode);
        switch ($mode) {
            case 'edit':
                $html .= '<input type="text" class="text" name="' . $this->fieldName() . '" value="' . $this->escapedValue() . '" ' . $this->fieldExtraTags() . ' />';
                break;
            case 'view':
                // w2p_url() links only http, https, ftp and mailto addresses;
                // anything else is shown as text.
                $link = w2p_url($this->charValue());
                $html .= ('' != $link) ? $link : $this->escapedValue();
                break;
        }
        return $html;
    }
}
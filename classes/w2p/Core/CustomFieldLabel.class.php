<?php

/**
 * Produces just a non editable label
 *
 * @package web2project\core
 */

class w2p_Core_CustomFieldLabel extends w2p_Core_CustomField
{
    /** @var string */
    public $field_htmltype = 'label';

    /**
     * The label's text, the same on the edit form and the view page.
     *
     * @return string
     */
    public function getHTML($mode)
    {
        // We don't really care about its mode
        return '<span ' . $this->fieldExtraTags() . '>' . $this->field_description . '</span>';
    }
}
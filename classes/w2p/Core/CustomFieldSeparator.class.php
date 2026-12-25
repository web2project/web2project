<?php

/**
 * Produces just an horizontal line
 *
 * @package web2project\core
 */

class w2p_Core_CustomFieldSeparator extends w2p_Core_CustomField
{
    /** @var string */
    public $field_htmltype = 'separator';

    /**
     * A horizontal rule, the same on the edit form and the view page.
     *
     * @return string
     */
    public function getHTML($mode) {
        // We don't really care about its mode
        return '<hr ' . $this->fieldExtraTags() . ' />';
    }
}
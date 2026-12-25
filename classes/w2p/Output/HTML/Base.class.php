<?php
/**
 * Class w2p_Output_HTML_Base
 *
 * @package web2project\output\html
 * @author  D. Keith Casey, Jr. <contrib@caseysoftware.com>
 */
abstract class w2p_Output_HTML_Base
{
    protected $AppUI = null;
    public $df = null;
    protected $dtf = null;

    /**
     * Reads the user's date and time formats for the helpers.
     */
    public function __construct($AppUI)
    {
        $this->AppUI = $AppUI;
        $this->df     = $AppUI->getPref('SHDATEFORMAT');
        $this->dtf    = $this->df . ' ' . $AppUI->getPref('TIMEFORMAT');
    }

    /**
     * Escapes text for use in HTML content or a quoted attribute.
     *
     * @param mixed $text
     *
     * @return string
     */
    protected function escape($text)
    {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }

    /**
     * A field label. Pass the name of the field it labels (as given to
     * FormHelper::addField()) to link the two with for="...": clicking the
     * label then focuses the field, and screen readers read the label as the
     * field's name. Without it the label is only text next to the field.
     *
     * @param string $label     text to translate; a colon is added
     * @param string $fieldName the field's name, optional
     *
     * @return string
     */
    public function addLabel($label, $fieldName = '')
    {
        $for = ('' === (string) $fieldName) ? '' : ' for="' . $this->escape($this->fieldId($fieldName)) . '"';

        return '<label' . $for . '>' . $this->AppUI->_($label) . ':</label>';
    }

    /**
     * Prints addLabel().
     *
     * @param string $fieldName
     *
     * @return void
     */
    public function showLabel($label, $fieldName = '')
    {
        echo $this->addLabel($label, $fieldName);
    }

    /**
     * The id of the control that a field name is rendered as, for a label's
     * for="...".
     *
     * @param string $fieldName
     *
     * @return string
     */
    protected function fieldId($fieldName)
    {
        return (string) $fieldName;
    }
}
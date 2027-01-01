<?php
/**
 * Class w2p_Output_HTML_FormHelper
 *
 * @package web2project\output\html
 * @author  D. Keith Casey, Jr. <contrib@caseysoftware.com>
 */
class w2p_Output_HTML_FormHelper extends w2p_Output_HTML_Base
{
    /** @var array field names (keys) the form won't save without */
    protected $requiredFields = array();

    /** @var array field name => autocomplete token */
    protected $autocomplete = array();

    /**
     * Sets autocomplete tokens (given-name, email, ...) for fields. Only use
     * it on forms about the logged-in user: on anyone else's record the
     * browser would fill in the user's own details.
     *
     * @param array $tokens field name => token
     *
     * @return w2p_Output_HTML_FormHelper
     */
    public function setAutocomplete(array $tokens)
    {
        foreach ($tokens as $fieldName => $token) {
            $this->autocomplete[(string) $fieldName] = (string) $token;
        }

        return $this;
    }

    /**
     * Marks fields as required: their labels get an asterisk and the
     * controls aria-required="true". It doesn't validate anything; the
     * form's own checks and the object's isValid() still do that.
     *
     * @param array $fieldNames
     *
     * @return w2p_Output_HTML_FormHelper
     */
    public function setRequired(array $fieldNames)
    {
        foreach ($fieldNames as $fieldName) {
            $this->requiredFields[(string) $fieldName] = true;
        }

        return $this;
    }

    /**
     * Whether the field is marked required on this form.
     *
     * @param string $fieldName
     *
     * @return bool
     */
    public function isRequired($fieldName)
    {
        return isset($this->requiredFields[(string) $fieldName]);
    }

    /** {@inheritDoc} */
    public function addLabel($label, $fieldName = '')
    {
        $output = parent::addLabel($label, $fieldName);
        if ('' !== (string) $fieldName && $this->isRequired($fieldName)) {
            // The asterisk is for the eye; screen readers hear aria-required.
            $output = substr($output, 0, -strlen(':</label>')) . ' <span class="w2p-required" aria-hidden="true">*</span>:</label>';
        }

        return $output;
    }

    /**
     * The line explaining the asterisk, if the form has required fields.
     *
     * @return string
     */
    public function addRequiredLegend()
    {
        if (empty($this->requiredFields)) {
            return '';
        }

        return '<p class="w2p-required-legend"><span class="w2p-required">*</span> ' . $this->AppUI->_('Required field') . '</p>';
    }

    /**
     * Prints addRequiredLegend().
     *
     * @return void
     */
    public function showRequiredLegend()
    {
        echo $this->addRequiredLegend();
    }

    /**
     * The form control for a field, chosen by its name's suffix (_date,
     * _description, _company and so on).
     *
     * @param array $options
     * @param array $values
     */
    public function addField($fieldName, $fieldValue, $options = array(), $values = array())
    {
        $pieces = explode('_', $fieldName);
        $suffix = end($pieces);

        if ($this->isRequired($fieldName)) {
            $options['aria-required'] = 'true';
        }
        if (isset($this->autocomplete[$fieldName])) {
            $options['autocomplete'] = $this->escape($this->autocomplete[$fieldName]);
        }
        // A caller's class is added to the field's own, so the field has
        // one class attribute.
        $extraClass = isset($options['class']) ? ' ' . $options['class'] : '';
        $params = '';
        foreach ($options as $key => $value) {
            if ('class' === $key) {
                continue;
            }
            $params .= $key . '="' . $value .'" ';
        }
        $required = $this->isRequired($fieldName) ? 'aria-required="true" ' : '';
        // Every control gets an id (its name) so addLabel() can point at it,
        // unless the caller gave one.
        $id = isset($options['id']) ? '' : 'id="' . $this->escape($fieldName) . '" ';

        switch ($suffix) {
            case 'company':
                $class  = 'C'.ucfirst($suffix);

                $obj = new $class();
                $obj->load($fieldValue);
                $link = '?m='. w2p_pluralize($suffix) .'&a=view&'.$suffix.'_id='.$fieldValue;
                $output = '<a href="'.$link.'">'.htmlspecialchars((string) $obj->{"$suffix".'_name'}, ENT_QUOTES, 'UTF-8').'</a>';
                break;
            case 'desc':            // @todo This is a special case because department->dept_notes should be renamed department->dept_description
            case 'note':            // @todo This is a special case because resource->resource_note should be renamed resource->resource_description
            case 'notes':           // @todo This is a special case because contact->contact_notes should be renamed contact->contact_description
            case 'signature':       // @todo This is a special case because user->user_signature should be renamed to something else..?
            case 'description':
                $output  = '<textarea ' . $id . $required . 'name="' . $fieldName . '" class="'.$suffix.'">' . w2PformSafe($fieldValue) . '</textarea>';
                break;
            case 'birthday':        // @todo This is a special case because contact->contact_birthday should be renamed contact->contact_birth_date
                $myDate = intval($fieldValue) ? new w2p_Utilities_Date($fieldValue) : null;
                $date = $myDate ? $myDate->format('%Y-%m-%d') : '';
                $output  = '<input type="text" class="text '. $suffix . $extraClass . '" ' . $id;
                $output .= 'name="' . $fieldName. '" value="' . w2PformSafe($date) . '" ' .$params .' />';
                break;
            case 'date':
                $date = ($fieldValue) ? new w2p_Utilities_Date($fieldValue) : null;
                unset($pieces[0]);
                $datename = implode('_', $pieces);

                // One .w2p-datetime group, so the calendar button stays on the
                // field's line, as on the task and event forms.
                $output = '<span class="w2p-datetime">';
                $output .= '<input type="hidden" name="'.$fieldName.'" id="'.$fieldName.'" value="' . ($date ? $date->format(FMT_TIMESTAMP_DATE) : '') .'" />';
                $output .= '<input type="text" name="'.$datename.'" id="'.$datename.'" ' . $required . 'onchange="setDate_new(\'editFrm\', \''.$datename.'\');" value="' . ($date ? $date->format($this->df) : '') . '" class="text" />';
                $output .= '<a href="javascript: void(0);" onclick="return showCalendar(\''.$datename.'\', \'' . $this->df . '\', \'editFrm\', null, true, true)">';
                $output .= '<img src="' . w2PfindImage('calendar.gif') . '" alt="' . $this->AppUI->_('Calendar') . '" />';
                $output .= '</a></span>';
                break;
            case 'private':
                $output  = '<input type="checkbox" value="1" class="text '. $suffix . $extraClass . '" ' . $id;
                $output .= 'name="' . $fieldName. '" ' .$params .' />';
                break;
            case 'parent':          // @note This drops through on purpose
                $suffix = 'department';
            case 'allocation':
            case 'category':
            case 'country':
            case 'owner':
            case 'priority':
            case 'project':
            case 'status':
            case 'type':
                // Pass the caller's options on, as the other fields do: class
                // is added to ours, and id replaces the one arraySelect()
                // gives (the field's name).
                $selectOptions = $options;
                $class = trim('text ' . $suffix . ' ' . ($selectOptions['class'] ?? ''));
                $selectId = $selectOptions['id'] ?? null;
                unset($selectOptions['class'], $selectOptions['id']);
                if (!isset($selectOptions['size'])) {
                    $selectOptions['size'] = '1';
                }
                $attribs = '';
                foreach ($selectOptions as $key => $value) {
                    $attribs .= $key . '="' . $value . '" ';
                }
                $output  = arraySelect($values, $fieldName, $attribs . 'class="' . $class . '"', $fieldValue);
                if (null !== $selectId) {
                    $output = preg_replace('/^<select id="[^"]*"/', '<select id="' . $this->escape($selectId) . '"', $output, 1);
                }
                break;
            case 'url':
                $output  = 'http://<input type="text" class="text '. $suffix . $extraClass . '" ' . $id;
                $output .= 'name="' . $fieldName. '" value="' . w2PformSafe($fieldValue) . '" ' .$params .' />';
                // theme.js opens the address typed in the field before it.
                $output .= '<a href="javascript: void(0);" data-w2p-test-url>[' . $this->AppUI->_('test') . ']' .
                    w2p_new_window_note($this->AppUI) . '</a>';
                break;
            /**
             * This handles the default input text input box. It currently covers these fields:
             *   all names, email, phone1, phone2, url, address1, address2, city, state, zip, fax, title, job
             */
            default:
                $output  = '<input type="text" class="text '. $suffix . $extraClass . '" ' . $id;
                $output .= 'name="' . $fieldName. '" value="' . w2PformSafe($fieldValue) . '" ' .$params .' />';
        }

        return $output;
    }

    /**
     * Date fields are a hidden <name> plus a visible text field named after
     * it without its first part (task_start_date -> start_date); the label
     * belongs to the visible one. Selects get their name as id from
     * arraySelect(), the rest from addField().
     *
     * @param string $fieldName
     *
     * @return string
     */
    protected function fieldId($fieldName)
    {
        $pieces = explode('_', (string) $fieldName);
        if (count($pieces) > 1 && 'date' === end($pieces)) {
            array_shift($pieces);

            return implode('_', $pieces);
        }

        return (string) $fieldName;
    }

    /**
     * Prints addField().
     *
     * @param array $options
     * @param array $values
     *
     * @return void
     */
    public function showField($fieldName, $fieldValue, $options = array(), $values = array())
    {
        echo $this->addField($fieldName, $fieldValue, $options, $values);
    }

    /**
     * The form's Cancel button: it leaves the form without saving, back to
     *   the page before. It is grey, not red, as red is for deleting.
     *
     * @return string
     */
    public function addCancelButton()
    {
        $output = '<input type="button" value="' . $this->AppUI->_('Cancel') . '" class="cancel button btn btn-outline-secondary" onclick="history.back();" />';

        return $output;
    }
    /**
     * Prints addCancelButton().
     *
     * @return void
     */
    public function showCancelButton()
    {
        echo $this->addCancelButton();
    }
    /**
     * The form's "save" button, which calls submitIt().
     *
     * @return string
     */
    public function addSaveButton()
    {
        $output = '<input type="button" value="' . $this->AppUI->_('save') . '" class="save button btn btn-primary" onclick="submitIt()" />';

        return $output;
    }
    /**
     * Prints addSaveButton().
     *
     * @return void
     */
    public function showSaveButton()
    {
        echo $this->addSaveButton();
    }

    /**
     * The hidden field with the form's token.
     *
     * @return string
     */
    public function addNonce()
    {
        $output = '<input type="hidden" name="__nonce" value="' . $this->AppUI->getFormToken() . '" />';

        return $output;
    }
}
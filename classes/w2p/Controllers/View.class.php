<?php

/**
 * Writes the hidden delete form, and its delIt() confirmation, for a record's
 * view or edit page.
 */
class w2p_Controllers_View
{
    protected $AppUI  = null;
    protected $object = null;
    /** @var string */
    protected $noun   = '';
    /** @var string */
    protected $action = '';
    /** @var string */
    protected $dosql  = '';
    /** @var string */
    protected $key    = '';
    /** @var string */
    protected $fields = '';

    /**
     * The parts a record's view page shares, such as its delete form.
     *
     * @param \w2p_Core_CAppUI     $AppUI
     * @param \w2p_Core_BaseObject $object
     */
    public function __construct(w2p_Core_CAppUI $AppUI, w2p_Core_BaseObject $object, $noun)
    {
        $this->AppUI = $AppUI;
        $this->object = $object;
        $this->noun = $noun;

        $this->action = '?m=' . w2p_pluralize(strtolower($noun));
        $this->dosql  = 'do_' . strtolower($noun) . '_aed';
        $this->key    = strtolower($noun) . '_id';
    }

    /**
     * The hidden delete form and its delIt() script, when the user may delete
     * the record.
     *
     * @return string
     */
    public function renderDelete()
    {
        $output = '';

        if ($this->object->canDelete()) {
            $output = "<script language=\"javascript\" type=\"text/javascript\">function delIt()";
            $output .= "{if (confirm('" . $this->AppUI->_('doDelete') . ' ' . $this->noun . "?')){";
            $output .= 'document.frmDelete.submit();';
            $output .= '}}</script>';
            $output .= '<form name="frmDelete" action="' . $this->action . '" method="post" accept-charset="utf-8">';
            $output .= '<input type="hidden" name="dosql" value="' . $this->dosql . '" />';
            $output .= '<input type="hidden" name="del" value="1" />';
            $output .= $this->fields;
            $output .= '<input type="hidden" name="' . $this->key . '" value="' . $this->object->getId() . '" />';
            $output .= '</form>';
        }

        return $output;
    }

    /**
     * Sets the dosql the delete form posts.
     *
     * @return void
     */
    public function setDoSQL($dosql)
    {
        $this->dosql = $dosql;
    }
    /**
     * Sets the name of the record's id field.
     *
     * @return void
     */
    public function setKey($key)
    {
        $this->key = $key;
    }

    /**
     * Adds a hidden field to the delete form.
     *
     * @return void
     */
    public function addField($name, $value)
    {
        $this->fields .= '<input type="hidden" name="' . $name . '" value="' . $value . '" />';
    }
}
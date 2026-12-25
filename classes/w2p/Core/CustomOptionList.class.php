<?php

/**
 * @package web2project\core
 */

class w2p_Core_CustomOptionList {
    public $field_id;
    /** @var array option id => text */
    public $options = array();
    public $list_option_id;

    /**
     * The options of a drop-down custom field.
     */
    public function __construct($field_id) {
        $this->field_id = $field_id;
    }

    /**
     * Loads the field's options, by name; returns an error description when
     * the query fails.
     */
    public function load() {
        global $db;

        $q = new w2p_Database_Query;
        $q->addTable('custom_fields_lists');
        $q->addWhere('field_id = ' . $this->field_id);
        $q->addOrder('list_value');
        if (!$q->exec()) {
            return (new w2p_Database_Connection($GLOBALS['db']))->failureDescription('custom_fields_lists', (int) $this->field_id);
        }

        while ($opt_row = $q->fetchRow()) {
            $this->options[$opt_row['list_option_id']] = $opt_row['list_value'];
        }
    }

    /**
     * Adds every option in the list as a new row of custom_fields_lists.
     *
     * @return void
     */
    public function store() {
        if (!is_array($this->options)) {
            $this->options = array();
        }

        $newoptions = $this->options;

        //insert the new option
        foreach ($newoptions as $opt) {
            $q = new w2p_Database_Query;
            $q->addTable('custom_fields_lists');
            $q->addQuery('MAX(list_option_id)');
            $max_id = $q->loadResult();
            $optid = $max_id ? $max_id + 1 : 1;

            $q = new w2p_Database_Query;
            $q->addTable('custom_fields_lists');
            $q->addInsert('field_id', $this->field_id);
            $q->addInsert('list_option_id', $optid);
            $q->addInsert('list_value', $opt);
            $q->exec();
        }
    }

    /**
     * Deletes the option in list_option_id.
     */
    public function delete() {
        $q = new w2p_Database_Query;
        $q->setDelete('custom_fields_lists');
        $q->addWhere('field_id = ' . (int) $this->field_id);
        $q->addWhere('list_option_id = ' . (int) $this->list_option_id);

        return $q->exec();
    }

    /**
     * Sets the options, option id => text.
     *
     * @return void
     */
    public function setOptions($option_array) {
        $this->options = $option_array;
    }

    /**
     * The options, option id => text.
     */
    public function getOptions() {
        return $this->options;
    }

    /**
     * The text of an option, or '' when there is none: a record with no
     * value saved for the field yet, or whose option has been deleted.
     */
    public function itemAtIndex($i) {
        return isset($this->options[$i]) ? $this->options[$i] : '';
    }

    /**
     * The options as a select element, with $selected chosen.
     *
     * @param string $field_id
     *
     * @return string
     */
    public function getHTML($field_name, $selected, $field_id = '') {
        $id = ('' == $field_id) ? '' : ' id="' . w2PformSafe($field_id) . '"';
        $html = '<select name="' . $field_name . '"' . $id . ' class="text">';
        foreach ($this->options as $i => $opt) {
            $html .= "\t" . '<option value="' . (int) $i . '"';
            if ($i == $selected) {
                $html .= ' selected="selected" ';
            }
            $html .= '>' . htmlspecialchars((string) $opt, ENT_QUOTES, 'UTF-8', false) . '</option>';
        }
        $html .= '</select>';
        return $html;
    }
}
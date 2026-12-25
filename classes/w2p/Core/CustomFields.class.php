<?php

/**
 * Loads all custom fields related to a module, produces a html table of all
 * custom fields. Also loads values automatically if the obj_id parameter is
 * supplied. The obj_id parameter is the ID of the module object
 * eg. company_id for companies module
 *
 * @package web2project\core
 */

class w2p_Core_CustomFields {
    public $m;
    public $a;
    public $mode;
    public $obj_id;
    public $order;
    public $published;

    /** @var array by field name */
    public $fields = array();

    /**
     * Name of the hidden list an edit form posts to say which custom fields
     * it showed (see getHTML() and bind()).
     */
    const SHOWN_FIELDS = 'w2p_custom_fields';

    /**
     * Names of the fields the last bind() gave a value.
     *
     * @var string[]
     */
    protected $bound = array();

    /**
     * The custom fields of module $m, with their values for record $obj_id;
     * $mode is "edit" or "view".
     *
     * @param string $mode
     * @param int    $published
     */
    public function __construct($m, $notUsed, $obj_id = null, $mode = 'edit', $published = 0) {
        $this->m = $m;
        $this->a = 'addedit'; // only addedit pages can carry the custom field for now
        $this->obj_id = $obj_id;
        $this->mode = $mode;
        $this->published = $published;

        // Get Custom Fields for this Module
        $q = new w2p_Database_Query;
        $q->addTable('custom_fields_struct');
        $q->addWhere('field_module = ' . $q->quote((string) $this->m) . ' AND field_page = ' . $q->quote((string) $this->a));
        if ($published) {
            $q->addWhere('field_published = 1');
        }
        $q->addOrder('field_order ASC');
        $rows = $q->loadList();
        if (count($rows)) {
            foreach ($rows as $row) {
                switch ($row['field_htmltype']) {
                    case 'checkbox':
                        $this->fields[$row['field_name']] = new w2p_Core_CustomFieldCheckbox( $row['field_id'], $row['field_name'], $row['field_order'], stripslashes($row['field_description']), stripslashes($row['field_extratags']), $row['field_published']);
                        break;
                    case 'href':
                        $this->fields[$row['field_name']] = new w2p_Core_CustomFieldWeblink(  $row['field_id'], $row['field_name'], $row['field_order'], stripslashes($row['field_description']), stripslashes($row['field_extratags']), $row['field_published']);
                        break;
                    case 'textarea':
                        $this->fields[$row['field_name']] = new w2p_Core_CustomFieldTextArea( $row['field_id'], $row['field_name'], $row['field_order'], stripslashes($row['field_description']), stripslashes($row['field_extratags']), $row['field_published']);
                        break;
                    case 'select':
                        $this->fields[$row['field_name']] = new w2p_Core_CustomFieldSelect(   $row['field_id'], $row['field_name'], $row['field_order'], stripslashes($row['field_description']), stripslashes($row['field_extratags']), $row['field_published']);
                        break;
                    case 'label':
                        $this->fields[$row['field_name']] = new w2p_Core_CustomFieldLabel(    $row['field_id'], $row['field_name'], $row['field_order'], stripslashes($row['field_description']), stripslashes($row['field_extratags']), $row['field_published']);
                        break;
                    case 'separator':
                        $this->fields[$row['field_name']] = new w2p_Core_CustomFieldSeparator($row['field_id'], $row['field_name'], $row['field_order'], stripslashes($row['field_description']), stripslashes($row['field_extratags']), $row['field_published']);
                        break;
                    case 'email':
                        $this->fields[$row['field_name']] = new w2p_Core_CustomFieldEmail(    $row['field_id'], $row['field_name'], $row['field_order'], stripslashes($row['field_description']), stripslashes($row['field_extratags']), $row['field_published']);
                        break;
                    default:
                        $this->fields[$row['field_name']] = new w2p_Core_CustomFieldText(     $row['field_id'], $row['field_name'], $row['field_order'], stripslashes($row['field_description']), stripslashes($row['field_extratags']), $row['field_published']);
                        break;
                }
            }

            if ($obj_id > 0) {
                //Load Values
                foreach ($this->fields as $key => $notUsed) {
                    $this->fields[$key]->load($this->obj_id);
                }
            }
        }

    }

    /**
     * Adds a custom field to the module; returns its id, or 0 with $error_msg
     * set.
     */
    public function add($field_name, $field_description, $field_htmltype, $field_datatype, $field_extratags, $field_order, $field_published, &$error_msg) {
        global $db;

        $q = new w2p_Database_Query;
        $q->addTable('custom_fields_struct');
        $q->addQuery('MAX(field_id)');
        $max_id = $q->loadResult();
        $next_id = $max_id ? $max_id + 1 : 1;

        $field_order = $field_order ? $field_order : 1;
        $field_published = $field_published ? 1 : 0;

        $field_a = 'addedit';

        // TODO - module pages other than addedit
        // TODO - validation that field_name doesnt already exist
        $q = new w2p_Database_Query;
        $q->addTable('custom_fields_struct');
        $q->addInsert('field_id', $next_id);
        $q->addInsert('field_module', $this->m);
        $q->addInsert('field_page', $field_a);
        $q->addInsert('field_htmltype', $field_htmltype);
        $q->addInsert('field_datatype', $field_datatype);
        $q->addInsert('field_order', $field_order);
        $q->addInsert('field_name', $field_name);
        $q->addInsert('field_description', $field_description);
        $q->addInsert('field_extratags', $field_extratags);
        $q->addInsert('field_order', $field_order);
        $q->addInsert('field_published', $field_published);

        if (!$q->exec()) {
            $error_msg = (new w2p_Database_Connection($GLOBALS['db']))->failureDescription('custom_fields_struct', (int) $next_id);
            $q->clear();
            return 0;
        } else {
            $q->clear();
            return $next_id;
        }
    }

    /**
     * Changes a custom field's definition; on failure $error_msg says why.
     */
    public function update($field_id, $field_name, $field_description, $field_htmltype, $field_datatype, $field_extratags, $field_order, $field_published, &$error_msg) {
        global $db;

        $q = new w2p_Database_Query;
        $q->addTable('custom_fields_struct');
        $q->addUpdate('field_name', $field_name);
        $q->addUpdate('field_description', $field_description);
        $q->addUpdate('field_htmltype', $field_htmltype);
        $q->addUpdate('field_datatype', $field_datatype);
        $q->addUpdate('field_extratags', $field_extratags);
        $q->addUpdate('field_order', $field_order);
        $q->addUpdate('field_published', $field_published);
        $q->addWhere('field_id = ' . (int) $field_id);
        if (!$q->exec()) {
            $error_msg = (new w2p_Database_Connection($GLOBALS['db']))->failureDescription('custom_fields_struct', (int) $field_id);
            $q->clear();
            return 0;
        } else {
            $q->clear();
            return $field_id;
        }
    }

    /**
     * The field with this id, if the module has it.
     */
    public function fieldWithId($field_id) {
        if (count($this->fields)) {
            foreach ($this->fields as $k => $notUsed) {
                if ($this->fields[$k]->field_id == $field_id) {
                    return $this->fields[$k];
                }
            }
        }
    }

    /**
     * Takes the custom field values from a hash (usually $_POST).
     *
     * A field in the hash gets its value. A field the edit form showed (it
     * lists them in SHOWN_FIELDS) but didn't post is an unticked checkbox,
     * so it becomes 0. Every other field keeps the value it was loaded with:
     * a save from anywhere else (a bulk update, an import, a cron job or API
     * call with no custom fields in it) must not wipe them.
     *
     * @param array<string, mixed> $hash
     *
     * @return void
     */
    public function bind($hash) {
        $this->bound = array();
        $hash = is_array($hash) ? $hash : array();
        $shown = (isset($hash[self::SHOWN_FIELDS]) && is_array($hash[self::SHOWN_FIELDS])) ? $hash[self::SHOWN_FIELDS] : array();

        foreach ($this->fields as $k => $notUsed) {
            if (isset($hash[$k])) {
                $this->fields[$k]->setValue($hash[$k]);
                $this->bound[] = $k;
            } elseif (in_array($k, $shown, true)) {
                $this->fields[$k]->setValue(0);
                $this->bound[] = $k;
            }
        }
    }

    /**
     * Whether the last bind() gave any field a value.
     *
     * @return bool
     */
    public function hasBoundValues() {
        return count($this->bound) > 0;
    }

    /**
     * Saves the fields' values for one record; with $boundOnly, only the
     * fields bind() filled from the form.
     *
     * @param int  $object_id
     * @param bool $boundOnly store only the fields the last bind() set
     *
     * @return void
     */
    public function store($object_id, $boundOnly = false) {
        if (!count($this->fields) == 0) {
            $store_errors = '';
            foreach ($this->fields as $k => $notUsed) {
                if ($boundOnly && !in_array($k, $this->bound, true)) {
                    continue;
                }
                $result = $this->fields[$k]->store($object_id);
                if ($result) {
                    $store_errors .= 'Error storing custom field ' . $k . ':' . $result;
                }
            }

            if ($store_errors) {
                echo $store_errors;
            }
        }
    }

    /**
     * This deletes the field itself, *not* just the data for a given object's
     *  entry. Be *very* careful with it.
     *
     * @param int $field_id
     *
     * @global ADOConnection $db
     *
     * @return mixed
     */
    public function deleteField($field_id) {
        global $db;
        $q = new w2p_Database_Query;
        $q->setDelete('custom_fields_struct');
        $q->addWhere('field_id = ' . (int) $field_id);
        if (!$q->exec()) {
            $q->clear();
            return (new w2p_Database_Connection($GLOBALS['db']))->failureDescription('custom_fields_struct', (int) $field_id);
        }
    }

    /**
     * How many custom fields the module has.
     *
     * @return int
     */
    public function count() {
        return count($this->fields);
    }

    /**
     * Every published field's HTML, plus the hidden list of fields the form
     * shows.
     *
     * @return string
     */
    public function getHTML() {
        $html = '';
        $shown = '';
        foreach ($this->fields as $cfield) {
            if ($cfield->field_published) {
                $html .= '<p>' . $cfield->getHTML($this->mode) . '</p>';
                $shown .= '<input type="hidden" name="' . self::SHOWN_FIELDS . '[]" value="' . w2PformSafe($cfield->field_name) . '" />';
            }
        }
        // In an edit form, say which fields were shown, so bind() can tell
        // an unticked checkbox from a field the form didn't have.
        if ('edit' == $this->mode) {
            $html .= $shown;
        }
        return $html;
    }

    /**
     * Prints getHTML().
     *
     * @return void
     */
    public function printHTML() {
        echo $this->getHTML();
    }

    /**
     * The records of a module whose custom field values match $keyword, for
     * SmartSearch.
     */
    public function search($moduleTable, $moduleTableId, $moduleTableName, $keyword) {
        $moduleTable = w2PsafeIdentifier($moduleTable);
        $moduleTableId = w2PsafeIdentifier($moduleTableId);
        $moduleTableName = w2PsafeIdentifier($moduleTableName);
        if ('' === $moduleTable || '' === $moduleTableId || '' === $moduleTableName) {
            return array();
        }
        $q = new w2p_Database_Query;
        $q->addTable('custom_fields_values', 'cfv');
        $q->addQuery('m.' . $moduleTableId);
        $q->addQuery('m.' . $moduleTableName);
        $q->addQuery('cfv.value_charvalue');
        $q->addJoin('custom_fields_struct', 'cfs', 'cfs.field_id = cfv.value_field_id');
        $q->addJoin($moduleTable, 'm', 'm.' . $moduleTableId . ' = cfv. value_object_id');
        $q->addWhere('cfs.field_module = ' . $q->quote(is_string($this->m) ? $this->m : ''));
        $q->addWhere('cfv.value_charvalue LIKE ' . $q->quoteLike($keyword));
        return $q->loadList();
    }
    /**
     * The custom field definitions of a module, in form order.
     */
    public static function getCustomFieldList($module) {
        $q = new w2p_Database_Query;
        $q->addTable('custom_fields_struct', 'cfs');
        $q->addWhere('cfs.field_module = ' . $q->quote((string) $module));
        $q->addOrder('cfs.field_order');

        return $q->loadList();
    }
    /**
     * The custom field values of one record, when the user may view it.
     */
    public static function getCustomFieldByModule($notUsed, $module, $objectId) {
        $canRead = canView($module, $objectId);

        if ($canRead) {
            $q = new w2p_Database_Query;
            $q->addTable('custom_fields_struct', 'cfs');
            $q->addQuery('cfv.value_charvalue, cfl.list_value');
            $q->leftJoin('custom_fields_values', 'cfv', 'cfv.value_field_id = cfs.field_id');
            $q->leftJoin('custom_fields_lists', 'cfl', 'cfl.list_option_id = cfv.value_intvalue');
            $q->addWhere('cfs.field_module = ' . $q->quote((string) $module));
            $q->addWhere('cfv.value_object_id = ' . (int) $objectId);
            return $q->loadList();
        }
    }
}
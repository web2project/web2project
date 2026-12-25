<?php
/**
 * @package web2project\modules\misc
 */

class CHistory extends w2p_Core_BaseObject
{
    public $history_id = null;
    public $history_datetime = null;
    public $history_user = null;
    public $history_action = null;
    public $history_item = null;
    public $history_table = null;
    public $history_project = null;
    public $history_name = null;
    public $history_changes = null;
    public $history_description = null;

    /** {@inheritDoc} */
    public function __construct() {
        parent::__construct('history', 'history_id');
    }

    /**
     * The history entries are creatable by everyone but not editable or
     *    deletable by anyone. This is to protect its integrity as an audit log.
     *
     * @return bool
     */
    public function delete($oid = null)    {   return false;   }
    /** {@inheritDoc} */
    public function canDelete($notUsed = null, $notUsed2 = null, $notUsed3 = null) {   return false;   }
    /** {@inheritDoc} */
    public function canCreate() {   return true;    }
    /** {@inheritDoc} */
    public function canEdit()   {   return false;   }
    /** {@inheritDoc} */
    public function store($updateNulls = false)     {   return true;    }

    /**
     * Anyone may view the history.
     *
     * @todo TODO: This should validate that we can actually view this specific
     *    (module-aware) log entry instead of the log entry itself.
     */
    public function canView()   {   return true;    }

    /**
     * Does nothing any more: returns an empty string.
     *
     * @deprecated
     *
     * @return string
     */
    public function show_history()
    {
        return '';
    }
}
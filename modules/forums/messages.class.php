<?php
/**
 * @package web2project\modules\misc
 */

class CForum_Message extends w2p_Core_BaseObject
{

    public $message_id = null;
    public $message_forum = null;
    public $message_parent = null;
    public $message_author = null;
    public $message_editor = null;
    public $message_title = null;
    public $message_datetime = null;
    public $message_body = null;
    public $message_published = null;

    /** {@inheritDoc} */
    public function __construct()
    {
        parent::__construct('forum_messages', 'message_id', 'forums');
    }

    /** {@inheritDoc} */
    public function isValid()
    {
        if (0 == (int) $this->message_forum) {
            $this->fieldError('message_forum', 'fieldRequired', 'Forum');
        }
        if ('' == trim($this->message_title)) {
            $this->fieldError('message_title', 'fieldRequired', 'Subject');
        }
        if ('' == trim($this->message_body)) {
            $this->fieldError('message_body', 'fieldRequired', 'Message');
        }

        return (count($this->_error)) ? false : true;
    }

    /**
     * Reading a message needs view on Forums and read access to its forum.
     * (The generic check looked the message id up as a forum id.) load()
     * calls this before it reads the row, so the forum comes from the table.
     *
     * @return bool
     */
    public function canView()
    {
        $forumId = 0;
        if ((int) $this->message_id) {
            $q = $this->_getQuery();
            $q->addTable('forum_messages');
            $q->addQuery('message_forum');
            $q->addWhere('message_id = ' . (int) $this->message_id);
            $forumId = (int) $q->loadResult();
            $q->clear();
        }
        $forum = new CForum();

        return $this->_perms->checkModuleItem('forums', 'view')
            && count($forum->filterViewable($this->_AppUI->user_id, array($forumId)));
    }

    /**
     * Posting needs "add" on Forums, read access to the message's forum, and
     * a parent (for a reply) in the same forum.
     *
     * @return bool
     */
    public function canCreate()
    {
        return parent::canCreate() && $this->inReadableForum();
    }

    /**
     * Editing a message needs its owner (the author) or an admin (System
     * edit rights). The user must also be able to read the forum the message
     * is in, and the one it is saved to. (The generic check looked the message
     * id up as a forum id, so anyone with edit on every forum could edit any
     * message, and nobody else could edit their own.)
     *
     * @return bool
     */
    public function canEdit()
    {
        $stored = $this->storedMessage();
        if (!$stored) {
            return false;
        }
        $userId = (int) $this->_AppUI->user_id;
        $isOwner = $userId > 0 && (int) $stored['message_author'] == $userId;
        $isAdmin = $this->_perms->checkModuleItem('system', 'edit');
        if (!$isOwner && !$isAdmin) {
            return false;
        }

        $forum = new CForum();

        return count($forum->filterViewable($userId, array($stored['message_forum'])))
            && $this->inReadableForum();
    }

    /**
     * Deleting a message follows the same rule as editing it: its owner (the
     * author) or an admin (System edit rights), who can also read the
     * message's forum. (The generic check looked the message id up as a forum
     * id.)
     *
     * @param string $notUsed
     * @param int    $oid
     * @param array  $joins
     *
     * @return bool
     */
    public function canDelete($notUsed = '', $oid = null, $joins = null)
    {
        if ($oid) {
            $this->message_id = (int) $oid;
        }
        $stored = $this->storedMessage();
        $userId = (int) $this->_AppUI->user_id;
        $forum = new CForum();
        $allowed = $stored
            && (($userId > 0 && (int) $stored['message_author'] == $userId)
                || $this->_perms->checkModuleItem('system', 'edit'))
            && count($forum->filterViewable($userId, array($stored['message_forum'])));
        if (!$allowed) {
            $this->_error['noDeletePermission'] = $this->_AppUI->_('noDeletePermission');
        }

        return (bool) $allowed;
    }

    /**
     * The saved row for this message.
     *
     * @return array|null message_author, message_forum
     */
    protected function storedMessage()
    {
        if (!(int) $this->message_id) {
            return null;
        }
        $q = $this->_getQuery();
        $q->addTable('forum_messages');
        $q->addQuery('message_author, message_forum');
        $q->addWhere('message_id = ' . (int) $this->message_id);
        $row = $q->loadHash();
        $q->clear();

        return $row ? $row : null;
    }

    /**
     * Whether the current user may see the message's forum.
     *
     * @return bool
     */
    protected function inReadableForum()
    {
        $forum = new CForum();
        if (!count($forum->filterViewable($this->_AppUI->user_id, array($this->message_forum)))) {
            return false;
        }
        if ((int) $this->message_parent > 0) {
            $q = $this->_getQuery();
            $q->addTable('forum_messages');
            $q->addQuery('message_forum');
            $q->addWhere('message_id = ' . (int) $this->message_parent);
            $parentForum = $q->loadResult();
            $q->clear();
            if ((int) $parentForum != (int) $this->message_forum) {
                return false;
            }
        }
        return true;
    }

    /** {@inheritDoc} */
    public function hook_preStore()
    {
        // The author is whoever wrote the message: the current user for a new
        // one, the saved author for an edit (the form posts it, so it could be
        // changed to make someone else the "owner"). The editor is the
        // current user.
        $stored = $this->storedMessage();
        if ($stored) {
            $this->message_author = (int) $stored['message_author'];
            $this->message_editor = (int) $this->_AppUI->user_id;
        } else {
            $this->message_author = (int) $this->_AppUI->user_id;
        }

        return $this;
    }

    /** {@inheritDoc} */
    public function store($unused = null)
    {
        $stored = false;

        // Check the right before touching forum_visits, so a refused save
        // changes nothing and says why (#478).
        $this->clearErrors();
        if (!$this->checkStoreRight(0 != (int) $this->{$this->_tbl_key})) {
            return false;
        }

        $q = $this->_getQuery();

        if ($this->{$this->_tbl_key} && $this->canEdit()) {
            $q->setDelete('forum_visits');
            $q->addWhere('visit_message = ' . (int) $this->message_id);
            $q->exec();

            $stored = parent::store();
        }

        if (0 == $this->{$this->_tbl_key} && $this->canCreate()) {
            $this->message_datetime = $q->dbfnNowWithTZ();
            
            $stored = parent::store();

            if ($stored) {
                // fetchRow() only reads a query that has already run, so it
                // returned false here and the forum's count was set to null.
                $q = $this->_getQuery();
                $q->addTable('forum_messages');
                $q->addQuery('count(message_id)');
                $q->addWhere('message_forum = ' . (int) $this->message_forum);
                $reply = array((int) $q->loadResult());
                $q->clear();

                //update forum descriptor
                $forum = new CForum();
                $forum->overrideDatabase($this->_query);
                $forum->load($this->message_forum);
                $forum->forum_message_count = $reply[0];
                /*
                 * Note: the message_date here has already been adjusted for the
                 *    timezone above, so don't do it again!
                 */
                $forum->forum_updated = $this->message_datetime;
                $forum->forum_last_id = $this->message_id;
                $forum->store();

                $this->sendWatchMail(false);
            }
        }
        return $stored;
    }

    /** {@inheritDoc} */
    public function delete($unused = null)
    {
        $result = false;

        if ($this->canDelete()) {
            $q = $this->_getQuery();
            $q->addTable('forum_messages');
            $q->addQuery('message_forum');
            $q->addWhere('message_id = ' . (int) $this->message_id);
            $forumId = $q->loadResult();
            $q->clear();

            $q->setDelete('forum_messages');
            $q->addWhere('message_id = ' . (int) $this->message_id);
            
            $result = parent::delete();

            $q->addTable('forum_messages');
            $q->addQuery('COUNT(message_id)');
            $q->addWhere('message_forum = ' . (int) $forumId);
            $messageCount = $q->loadResult();
            $q->clear();

            $q->addTable('forums');
            $q->addUpdate('forum_message_count', $messageCount);
            $q->addWhere('forum_id = ' . (int) $forumId);
            $q->exec();
        }
        return $result;
    }

    /** {@inheritDoc} */
    protected function hook_preDelete()
    {
        // Records the id that hook_postDelete() uses to remove custom field values.
        parent::hook_preDelete();

        $q = $this->_getQuery();
        $q->setDelete('forum_visits');
        $q->addWhere('visit_message = ' . (int) $this->message_id);
        $q->exec(); // No error if this fails, it is not important.
        $q->clear();

        return $this;
    }

    /**
     * Loads the messages that reply to $parent_id.
     *
     * @param int $parent_id
     *
     * @return void
     */
    public function loadByParent($parent_id = 0)
    {

        $q = $this->_getQuery();
        $q->addTable('forum_messages');
        $q->addWhere('message_parent = ' . (int) $parent_id);
        $q->addOrder('message_id DESC'); // fetch last message first

        $q->loadObject($this, true, false);
    }

    /**
     * E-mails the users watching the forum (or every forum) about the new
     * message.
     *
     * @param bool $debug
     *
     * @return void
     */
    public function sendWatchMail($debug = false)
    {
        // Get the message from details.
        $q = $this->_getQuery();
        $q->clear();
        $q->addTable('users', 'u');
        $q->addQuery('contact_first_name, contact_last_name, contact_email');
        $q->addJoin('contacts', 'con', 'contact_id = user_contact', 'inner');
        $q->addWhere('user_id = ' . (int) $this->message_author);
        $q->exec();
        if ($row = $q->fetchRow()) {
            $message_from = $row['contact_first_name'] . ' ' . $row['contact_last_name'] . '<' . $row['contact_email'] . '>';
        } else {
            $message_from = 'Unknown user';
        }
        // Get the forum name;
        $q->clear();
        $q->addTable('forums');
        $q->addQuery('forum_name');
        $q->addWhere('forum_id = ' . (int) $this->message_forum);
        $res = $q->exec();
        if ($row = $q->fetchRow()) {
            $forum_name = $row['forum_name'];
        } else {
            $forum_name = 'Unknown';
        }

        // SQL-Query to check if the message should be delivered to all users (forced)
        // In positive case there will be a (0,0,0) row in the forum_watch table
        $q->clear();
        $q->addTable('forum_watch');
        $q->addQuery('*');
        $q->addWhere('watch_user = 0 AND watch_forum = 0 AND watch_topic = 0');
        $resAll = $q->exec();
        $AllCount = (new w2p_Database_Connection($GLOBALS['db']))->num_rows($resAll);

        $q->clear();
        $q->addTable('users');
        $q->addQuery('DISTINCT user_id, contact_first_name, contact_last_name, contact_email');
        $q->leftJoin('contacts', 'con', 'con.contact_id = user_contact');

        if ($AllCount < 1) {
            //message is only delivered to users that checked the forum watch
            $q->addTable('forum_watch');
            $q->addWhere('user_id = watch_user AND (watch_forum = ' . (int) $this->message_forum . ' OR watch_topic = ' . (int) $this->message_parent . ')');
        }

        $recipients = $q->loadList();
        $q->clear();

        // Mail only the users who may read this forum: a watch (or "watch
        // all") is no permission to read it. (GHSA-qp43-fcwc-p3j3)
        $forum = new CForum();
        $readers = array();
        foreach ($recipients as $row) {
            if (count($forum->filterViewable($row['user_id'], array($this->message_forum)))) {
                $readers[] = $row;
            }
        }
        if (!count($readers)) {
            return;
        }

        $mail = new w2p_Utilities_Mail();
        $subj_prefix = $this->_AppUI->_('forumEmailSubj', UI_OUTPUT_RAW);
        $mail->Subject($subj_prefix . ' ' . $this->message_title);

        $emailManager = new w2p_Output_EmailManager($this->_AppUI);
        $body = $emailManager->getForumWatchEmail($this, $forum_name, $message_from);
        $mail->Body($body, isset($GLOBALS['locale_char_set']) ? $GLOBALS['locale_char_set'] : '');

        foreach ($readers as $row) {
            $mail->To($row['contact_email'], true);
            $mail->Send();
        }
    }

    /**
     * A forum message belongs to its forum's project.
     *
     * @return int
     */
    protected function getProjectId()
    {
        $q = new w2p_Database_Query();
        $q->addTable('forums');
        $q->addQuery('forum_project');
        if ((int) $this->message_forum > 0) {
            $q->addWhere('forum_id = ' . (int) $this->message_forum);
        } elseif ((int) $this->message_id > 0) {
            $q->addJoin('forum_messages', 'fm', 'fm.message_forum = forum_id', 'inner');
            $q->addWhere('fm.message_id = ' . (int) $this->message_id);
        } else {
            return 0;
        }

        return (int) $q->loadResult();
    }
}

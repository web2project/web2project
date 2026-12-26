<?php
/**
 * @package web2project\modules\misc
 */

class CForum extends w2p_Core_BaseObject
{

    public $forum_id = null;
    public $forum_project = null;
    public $forum_status = null;
    public $forum_owner = null;
    public $forum_name = null;
    public $forum_created = null;
    public $forum_updated = null;
    public $forum_last_id = null;
    public $forum_message_count = null;
    public $forum_description = null;
    public $forum_moderated = null;

    /** {@inheritDoc} */
    public function __construct()
    {
        parent::__construct('forums', 'forum_id');
    }

    /**
     * A forum is added only to a project the user may see
     * (GHSA-5748-w3cw-m24j). bind() takes forum_project from the request.
     */
    public function canCreate()
    {
        return parent::canCreate() && $this->canUseProjectAndTask($this->forum_project);
    }

    /**
     * Edit permission on this forum and, when a save moves it to another
     * project, the right to add a forum there (GHSA-5748-w3cw-m24j).
     */
    public function canEdit()
    {
        if (!parent::canEdit()) {
            return false;
        }
        $stored = $this->storedValues(array('forum_project'));
        if (is_null($stored) || (int) $stored['forum_project'] != (int) $this->forum_project) {
            return $this->canUseProjectAndTask($this->forum_project);
        }

        return true;
    }

    /** {@inheritDoc} */
    public function isValid()
    {
        if ('' == trim($this->forum_name)) {
            $this->fieldError('forum_name', 'fieldRequired', 'Name');
        }

        return (count($this->_error)) ? false : true;
    }

    /**
     * A message and its replies in the forum, oldest or newest first.
     *
     * @param string $sortDir
     */
    public function getMessages($notUsed = null, $forum_id = 0, $message_id = 0, $sortDir = 'asc')
    {
        $q = $this->_getQuery();
        $q->addTable('forums');
        $q->addTable('forum_messages');
        $q->addQuery('forum_messages.*,	contact_first_name, contact_last_name, contact_email,
            contact_display_name, contact_display_name as contact_name, user_username, forum_moderated, visit_user');
        $q->addJoin('forum_visits', 'v', 'visit_user = ' . (int) $this->_AppUI->user_id . ' AND visit_forum = ' . (int) $forum_id . ' AND visit_message = forum_messages.message_id');
        $q->addJoin('users', 'u', 'message_author = u.user_id', 'inner');
        $q->addJoin('contacts', 'con', 'contact_id = user_contact', 'inner');
        $q->addWhere('forum_id = message_forum AND (message_id = ' . (int) $message_id . ' OR message_parent = ' . (int) $message_id . ')');
        $q->addWhere('message_forum = ' . (int) $forum_id);
        $q->addOrder('message_datetime ' . ('desc' === strtolower((string) $sortDir) ? 'DESC' : 'ASC'));

        return $q->loadList();
    }

    /**
     * The forums the user may see, with their latest message cut to
     * $max_msg_length characters.
     *
     * @param int    $filter
     * @param string $orderby
     * @param string $orderdir
     * @param int    $max_msg_length
     */
    public function getAllowedForums($user_id, $company_id, $filter = -1, $orderby = 'forum_name', $orderdir = 'asc', $max_msg_length = 30)
    {
        $project = new CProject();
        $project->overrideDatabase($this->_query);

        $q = $this->_getQuery();
        $q->addTable('forums');

        $q->addQuery('forum_id, forum_project, forum_description, forum_owner, forum_name');
        $q->addQuery('forum_moderated, forum_created, forum_updated');
        $q->addQuery('sum(if(c.message_parent=-1,1,0)) as forum_topics, sum(if(c.message_parent>0,1,0)) as forum_replies');
        $q->addQuery('user_username, project_name, project_color_identifier, contact_display_name as owner_name, user_id');
        $q->addQuery('SUBSTRING(l.message_body,1,' . (int) $max_msg_length . ') message_body');
        $q->addQuery('LENGTH(l.message_body) message_length, watch_user, l.message_parent, l.message_id');
        $q->addQuery('count(distinct v.visit_message) as visit_count, count(distinct c.message_id) as message_count');

        $q->addJoin('users', 'u', 'u.user_id = forum_owner');
        $q->addJoin('projects', 'pr', 'pr.project_id = forum_project');
        $q->addJoin('forum_messages', 'l', 'l.message_id = forum_last_id');
        $q->addJoin('forum_messages', 'c', 'c.message_forum = forum_id');
        $q->addJoin('forum_watch', 'w', 'watch_user = ' . (int) $user_id . ' AND watch_forum = forum_id');
        $q->addJoin('forum_visits', 'v', 'visit_user = ' . (int) $user_id . ' AND visit_forum = forum_id and visit_message = c.message_id');
        $q->addJoin('contacts', 'cts', 'contact_id = u.user_contact');

        $q = $project->setAllowedSQL($user_id, $q, null, 'pr');
        $q = $this->setAllowedSQL($user_id, $q);

        switch ($filter) {
            case 1:
                $q->addWhere('forum_owner = ' . (int) $user_id);
                break;
            case 2:
                $q->addWhere('watch_user = ' . (int) $user_id);
                break;
            case 3:
                $q->addWhere('project_owner = ' . (int) $user_id);
                break;
            case 4:
                $q->addWhere('project_company = ' . (int) $company_id);
                break;
            case 5:
                $q->addWhere('(project_active = 0 OR forum_project = 0)');
                break;
            default:
                $q->addWhere('(project_active = 1 OR forum_project = 0)');
                break;
        }

        $q->addGroup('forum_id');
        $orderby = (property_exists($this, $orderby)) ? $orderby : 'forum_name';
        $q->addOrder($orderby . ' ' . ('desc' === strtolower((string) $orderdir) ? 'DESC' : 'ASC'));

        return $q->loadList();
    }

    /** {@inheritDoc} */
    protected function hook_preCreate() {
        $this->forum_created = $this->_AppUI->convertToSystemTZ($this->forum_created);

        return parent::hook_preCreate();
    }

    /** {@inheritDoc} */
    protected function hook_preStore()
    {
        $this->forum_owner = (int) $this->forum_owner ? $this->forum_owner : $this->_AppUI->user_id;

        return $this;
    }

    /** {@inheritDoc} */
    public function delete($unused = null)
    {
        $result = false;

        if ($this->canDelete()) {
            $q = $this->_getQuery();
            $q->setDelete('forum_messages');
            $q->addWhere('message_forum = ' . (int) $this->forum_id);
            if (!$q->exec()) {
                $this->_error['delete-messages'] = (new w2p_Database_Connection($GLOBALS['db']))->failureDescription('forum_messages', (int) $this->forum_id);
                return false;
            }

            $result = parent::delete();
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
        $q->addWhere('visit_forum = ' . (int) $this->forum_id);
        $q->exec();

        return $this;
    }

    /**
     * The forums in $forumIds that user $uid may see: view rights on the
     * forum, and on its project when it has one (the same rule as the forum
     * list).
     *
     * @param int   $uid
     * @param array $forumIds
     *
     * @return array forum ids
     */
    public function filterViewable($uid, array $forumIds)
    {
        $forumIds = array_values(array_unique(array_filter(array_map('intval', $forumIds))));
        if (!count($forumIds) || !(int) $uid) {
            return array();
        }
        $rows = $this->getAllowedRecords((int) $uid, 'forums.forum_id', '', null,
            array('where' => 'forums.forum_id IN (' . implode(',', $forumIds) . ')'));

        return array_values(array_intersect($forumIds, array_map('intval', array_keys($rows))));
    }

    /**
     * The topics (message ids) in $topicIds that user $uid may see: those in
     * a forum that filterViewable() allows.
     *
     * @param int   $uid
     * @param array $topicIds
     *
     * @return array message ids
     */
    public function filterViewableTopics($uid, array $topicIds)
    {
        $topicIds = array_values(array_unique(array_filter(array_map('intval', $topicIds))));
        if (!count($topicIds) || !(int) $uid) {
            return array();
        }
        $q = $this->_getQuery();
        $q->addTable('forum_messages');
        $q->addQuery('message_id, message_forum');
        $q->addWhere('message_id IN (' . implode(',', $topicIds) . ')');
        $topicForums = $q->loadHashList();
        $q->clear();

        $forums = $this->filterViewable($uid, array_values($topicForums));
        $topics = array();
        foreach ($topicForums as $topicId => $forumId) {
            if (in_array((int) $forumId, $forums, true)) {
                $topics[] = (int) $topicId;
            }
        }
        return $topics;
    }

    /** {@inheritDoc} */
    public function getAllowedRecords($uid, $fields = '*', $orderby = '', $index = null, $extra = null, $unused = '')
    {
        $oPrj = new CProject();
        $oPrj->overrideDatabase($this->_query);

        $aPrjs = $oPrj->getAllowedRecords($uid, 'projects.project_id, project_name', '', null, null, 'projects');
        if (count($aPrjs)) {
            $buffer = '(forum_project IN (' . implode(',', array_keys($aPrjs)) . ') OR forum_project IS NULL OR forum_project = \'\' OR forum_project = 0)';

            if (!is_null($extra) && $extra['where'] != '') {
                $extra['where'] = $extra['where'] . ' AND ' . $buffer;
            } else {
                $extra['where'] = $buffer;
            }
        } else {
            // There are no allowed projects, so only allow forums with no project associated.
            if (!is_null($extra) && $extra['where'] != '') {
                $extra['where'] = $extra['where'] . ' AND (forum_project IS NULL OR forum_project = \'\' OR forum_project = 0) ';
            } else {
                $extra['where'] = '(forum_project IS NULL OR forum_project = \'\' OR forum_project = 0)';
            }
        }
        return parent::getAllowedRecords($uid, $fields, $orderby, $index, $extra);
    }

    /**
     * How Smart Search searches forums.
     *
     * @return array
     */
    public function hook_search()
    {
        $search['table'] = 'forums';
        $search['table_alias'] = 'f';
        $search['table_module'] = 'forums';
        $search['table_key'] = 'f.forum_id';
        $search['table_link'] = 'index.php?m=forums&a=view&forum_id='; // first part of link
        $search['table_key2'] = 'fm.message_id';
        $search['table_link2'] = '&message_id='; // second part of link

        $search['table_title'] = 'Forums';
        $search['table_orderby'] = 'forum_name';
        $search['search_fields'] = array(
            'forum_name', 'forum_description',
            'message_title', 'message_body'
        );
        $search['display_fields'] = $search['search_fields'];
        $search['table_joins'] = array(
            array(
                'table' => 'forum_messages',
                'alias' => 'fm',
                'join' => 'f.forum_id = fm.message_forum'
            )
        );

        return $search;
    }
}
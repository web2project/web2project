<?php
/**
 * @package web2project\modules\misc
 */

class CLink extends w2p_Core_BaseObject
{

    public $link_id = null;
    public $link_project = null;
    public $link_url = null;
    public $link_task = null;
    public $link_name = null;
    public $link_parent = null;
    public $link_description = null;
    public $link_owner = null;
    public $link_datetime = null;
    public $link_icon = null;
    public $link_category = null;

    /** {@inheritDoc} */
    public function __construct()
    {
        parent::__construct('links', 'link_id');
    }

    /**
     * The links the user may see, of a project, task or category, matching the
     * search.
     *
     * @param int    $category_id
     * @param string $search
     */
    public function getProjectTaskLinksByCategory($notUsed = null, $project_id = 0, $task_id = 0, $category_id = 0, $search = '')
    {
        // load the following classes to retrieved denied records

        $project = new CProject();
        $project->overrideDatabase($this->_query);
        $task = new CTask();
        $task->overrideDatabase($this->_query);

        // Before the list query: getAccessSQL() runs its own query on the
        // shared query object, which cleared the list query for every user
        // but an admin (the Links list was empty, with an error).
        $accessSQL = $task->getAccessSQL($this->_AppUI->user_id, 'tx');

        // SETUP FOR LINK LIST
        $q = $this->_getQuery();
        $q->addQuery('links.*');
        $q->addTable('links');

        $q->leftJoin('projects', 'pr', 'project_id = link_project');
        $q->leftJoin('tasks', 't', 'task_id = link_task');

        if ($search != '') {
            $pattern = $q->quoteLike($search);
            $q->addWhere('(link_name LIKE ' . $pattern . ' OR link_description LIKE ' . $pattern . ')');
        }
        if ($project_id > 0) { // Project
            $q->addQuery('project_name, project_color_identifier, project_status');
            $q->addWhere('link_project = ' . (int) $project_id);
        }
        if ($task_id > 0) { // Task
            $q->addQuery('task_name, task_id');
            $q->addWhere('link_task = ' . (int) $task_id);
        }
        if ($category_id >= 0) { // Category
            $q->addWhere('link_category = ' . (int) $category_id);
        }
        // Permissions
        $q = $project->setAllowedSQL($this->_AppUI->user_id, $q, 'link_project');
        $q = $task->setAllowedSQL($this->_AppUI->user_id, $q, 'link_task');
        // and leave out the links of tasks hidden by their access setting
        if ('' != $accessSQL) {
            $q->addWhere('(link_task IS NULL OR link_task NOT IN (SELECT tx.task_id FROM tasks tx WHERE NOT ' . $accessSQL . '))');
        }
        $q->addOrder('project_name, link_name');

        return $q->loadList();
    }

    /**
     * A link is seen only by users who may see its project and task, the
     * rule the Links list applies.
     */
    public function canView()
    {
        return parent::canView() && $this->canSeeProjectAndTask($this->link_project, $this->link_task);
    }

    /**
     * A link is added only to a project and task the user may see
     * (GHSA-5748-w3cw-m24j). bind() takes both from the request.
     */
    public function canCreate()
    {
        return parent::canCreate() && $this->canUseProjectAndTask($this->link_project, $this->link_task);
    }

    /**
     * Edit permission on this link and, when a save moves it to another
     * project or task, the right to add a link there (GHSA-5748-w3cw-m24j).
     */
    public function canEdit()
    {
        // The stored link must be one the user may see: the request's project
        // and task are not the stored ones (GHSA-63pq-jm27-h4jf).
        if (!parent::canEdit() || !$this->canViewStored()) {
            return false;
        }
        $stored = $this->storedValues(array('link_project', 'link_task'));
        if (is_null($stored)
            || (int) $stored['link_project'] != (int) $this->link_project
            || (int) $stored['link_task'] != (int) $this->link_task) {
            return $this->canUseProjectAndTask($this->link_project, $this->link_task);
        }

        return true;
    }

    /**
     * Delete permission on this link and the right to see it where it is
     * (GHSA-63pq-jm27-h4jf).
     */
    public function canDelete($notUsed = '', $oid = null, $joins = null)
    {
        return parent::canDelete($notUsed, $oid, $joins) && $this->canViewStored();
    }

    /** {@inheritDoc} */
    public function isValid()
    {
        if ('' == trim((string) $this->link_name)) {
            $this->fieldError('link_name', 'fieldRequired', 'Link Name');
        }
        if (7 >= strlen(trim((string) $this->link_url))) {
            $this->fieldError('link_url', 'fieldRequired', 'URL');
        } elseif ('' == w2p_safe_url(html_entity_decode($this->link_url, ENT_QUOTES))) {
            $this->fieldError('link_url', 'fieldUrlScheme', 'URL');
        }

        return (count($this->_error)) ? false : true;
    }

    /** {@inheritDoc} */
    protected function hook_preStore()
    {
        $q = $this->_getQuery();
        $this->link_datetime = $q->dbfnNowWithTZ();

        $this->link_url = str_replace(array('"', '"', '<', '>'), '', (string) $this->link_url);
        // Adds http:// when there is no scheme; isValid() rejected the rest.
        $safe = w2p_safe_url(html_entity_decode($this->link_url, ENT_QUOTES));
        $this->link_url = ('' == $safe) ? $this->link_url : htmlentities($safe, ENT_QUOTES);
        // The owner is whoever created the link. bind() took link_owner from
        // the request, so a link could be created or edited in someone
        // else's name.
        $stored = $this->storedValues(array('link_owner'));
        $this->link_owner = (is_null($stored) || !(int) $stored['link_owner'])
            ? (int) $this->_AppUI->user_id : (int) $stored['link_owner'];

        return $this;
    }

    /**
     * How Smart Search searches links.
     *
     * @return array
     */
    public function hook_search()
    {
        $search['table'] = 'links';
        $search['table_alias'] = 'l';
        $search['table_module'] = 'links';
        $search['table_key'] = 'link_id'; // primary key in searched table
        $search['table_link'] = 'index.php?m=links&a=addedit&link_id='; // first part of link
        $search['table_title'] = 'Links';
        $search['table_orderby'] = 'link_name';
        $search['search_fields'] = array('l.link_name', 'l.link_url', 'l.link_description');
        $search['display_fields'] = $search['search_fields'];

        return $search;
    }
}

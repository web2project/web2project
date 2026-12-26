<?php
/**
 * @package web2project\modules\core
 *
 * @todo refactor static methods
 */

class CFile extends w2p_Core_BaseObject {

    public $file_id = null;
    public $file_version_id = null;
    public $file_project = null;
    public $file_real_filename = null;
    public $file_task = null;
    public $file_name = null;
    public $file_parent = null;
    public $file_description = null;
    public $file_type = null;
    public $file_owner = null;
    // @todo this should be file_datetime to take advantage of our templating
    public $file_datetime = null;
    public $file_size = null;
    public $file_version = null;
    public $file_icon = null;
    public $file_category = null;
    public $file_folder = null;
    public $file_checkout = null;
    public $file_co_reason = null;
    public $file_indexed = null;

    /*
     * For the file notification emails (EmailManager): what happened to the
     * file ('added', 'updated', 'deleted') and its project and task objects.
     * Not columns: store() skips names that start with _, and bind() leaves
     * them alone.
     */
    public $_message = null;
    public $_project = null;
    public $_task = null;
    protected $_derivedProperties = array('_message', '_project', '_task');

    /** @var bool */
    protected $indexer = false;
    /** @var int */
    protected $_file_id = 0;
    protected $_file_system = null;

    /** {@inheritDoc} */
    public function __construct() {
        parent::__construct('files', 'file_id');
    }

    /**
     * Sets where files are stored.
     *
     * @return void
     */
    public function setFileSystem($filesystem)
    {
        $this->_file_system = $filesystem;
    }

    /**
     * Where files are stored: the local file system unless another was set.
     */
    public function getFileSystem()
    {
        if (is_null($this->_file_system)) {
            $this->setFileSystem(new w2p_FileSystem_Local());
        }

        return $this->_file_system;
    }

    /** {@inheritDoc} */
    protected function hook_preStore() {
        $this->file_parent = (int) $this->file_parent;
        $this->file_owner = (int) $this->file_owner ? $this->file_owner : $this->_AppUI->user_id;

        return parent::hook_preStore();
    }

    /** {@inheritDoc} */
    protected function hook_preCreate() {
        $q = $this->_getQuery();
        $q->addTable('files');

        $this->file_owner = $this->_AppUI->user_id;
        if (!$this->file_version_id) {
            $q->addQuery('file_version_id');
            $q->addOrder('file_version_id DESC');
            $q->setLimit(1);
            $latest_file_version = $q->loadResult();
            $this->file_version_id = $latest_file_version + 1;
        } else {
            $q->addUpdate('file_checkout', '');
            $q->addWhere('file_version_id = ' . (int)$this->file_version_id);
            $q->exec();
        }

        $this->file_datetime = $q->dbfnNowWithTZ();
        return parent::hook_preCreate();
    }

    /**
     * If while editing a file we attach a new file, then we go ahead and set
     *   file_id to 0 so a new file object is created. We also set its owner to
     *   the current user.
     * If not then we are just editing the file information alone. So we should
     *   leave the file_id as it is.
     *
     * {@inheritDoc}
     */
    protected function hook_preUpdate() {
        $this->file_parent = $this->file_id;
        if ((int)$this->file_size > 0) {
            $this->file_id = 0;
            $this->file_owner = $this->_AppUI->user_id;
        }
        return parent::hook_preUpdate();
    }

    /**
     * Indexes the words of up to five files that haven't been indexed yet.
     *
     * @return void
     */
    public function hook_cron()
    {
        $this->indexer = true;
        $q = $this->_getQuery();
        $q->addQuery('file_id, file_name');
        $q->addTable('files');
        $q->addWhere('file_indexed = 0');
        $unindexedFiles = $q->loadList(5, 'file_id');

        foreach($unindexedFiles as $file_id => $notUsed) {
            $this->load($file_id);

            $indexer = new w2p_FileSystem_Indexer($this->_getQuery());
            $indexer->index($this);
        }
        $this->indexer = false;
    }

    /**
     * How Smart Search searches files.
     *
     * @return array
     */
    public function hook_search()
    {
        $search['table'] = 'files';
        $search['table_alias'] = 'f';
        $search['table_module'] = 'files';
        $search['table_key'] = 'f.file_id'; // primary key in searched table
        $search['table_link'] = 'index.php?m=files&a=view&file_id='; // first part of link
        $search['table_title'] = 'Files';
        $search['table_orderby'] = 'file_name';
        $search['search_fields'] = array('file_name', 'file_description',
            'file_type', 'file_version', 'file_co_reason', 'word');
        $search['display_fields'] = $search['search_fields'];
        $search['table_joins'] = array(array('table' => 'files_index',
            'alias' => 'fi', 'join' => 'f.file_id = fi.file_id'));

        return $search;
    }

    /**
     * The files that match the filter (project, task, category, owner and so
     * on).
     *
     * @param array $filter
     */
    public function list($filter = [])
    {
        $q = new w2p_Database_Query();
        $q->addQuery('f.*');
        $q->addTable('files', 'f');
        $q->addOrder('file_project, file_name');
        $q->addQuery('project_name, project_color_identifier'); 
        $q->addJoin('projects', 'p', 'p.project_id = file_project');

        // Remove disallowed projects
        $project = new CProject();
        $deny1 = $project->getDeniedRecords($this->_AppUI->user_id);
        if (count($deny1) > 0) {
            $q->addWhere('file_project NOT IN (' . implode(',', array_map('intval', $deny1)) . ')');
        }
        // Remove disallowed tasks
        $task = new CTask();
        $deny2 = $task->getDeniedRecords($this->_AppUI->user_id);
        if (count($deny2) > 0) {
            $q->addWhere('file_task NOT IN (' . implode(',', array_map('intval', $deny2)) . ')');
        }
        // and the files of tasks hidden by their access setting
        $accessSQL = $task->getAccessSQL($this->_AppUI->user_id, 'tx');
        if ('' != $accessSQL) {
            $q->addWhere('(file_task IS NULL OR file_task NOT IN (SELECT tx.task_id FROM tasks tx WHERE NOT ' . $accessSQL . '))');
        }

        foreach($filter as $key => $value) {
            switch ($key) {
                case 'category':
                    if ($value > -1) {
                        $q->addWhere('file_category = ' . (int) $value);
                    }
                    break;
                case 'company':
                    if ($value > 0) {
                        $q->addWhere('p.project_company = ' . (int) $value);
                    }
                    break;
                // todo: add a case for folders
                default:
                    if ($value > 0) {
                        $q->addWhereEquals('file_' . $key, (int) $value);
                    }
            }
        }
        return $q->loadList();
    }

    /**
     * The files of a project, task, category or owner.
     *
     * @param int $notUsed
     */
    public static function getFileList($AppUI = null, $notUsed = 0, $project_id = 0, $task_id = 0, $category_id = 0, $owner_id = 0) {
        $q = new w2p_Database_Query();
        $q->addQuery('f.*');
        $q->addTable('files', 'f');
        $q->addJoin('projects', 'p', 'p.project_id = file_project');
        $q->addJoin('project_departments', 'pd', 'p.project_id = pd.project_id');
        $q->addJoin('departments', '', 'pd.department_id = dept_id');
        $q->addJoin('tasks', 't', 't.task_id = file_task');

        $project = new CProject();
//TODO: We need to convert this from static to use ->overrideDatabase() for testing.
        $allowedProjects = $project->getAllowedSQL($AppUI->user_id, 'file_project');
        if (count($allowedProjects)) {
            $q->addWhere('( ( ' . implode(' AND ', $allowedProjects) . ') OR file_project = 0 )');
        }

        if (isset($project_id) && (int) $project_id > 0) {
            $q->addWhere('file_project = ' . (int)$project_id);
        }
        if (isset($task_id) && (int) $task_id > 0) {
            $q->addWhere('file_task = ' . (int)$task_id);
        }
        // leave out the files of tasks hidden by their access setting
        $accessTask = new CTask();
        $accessSQL = $accessTask->getAccessSQL($AppUI->user_id, 'tx');
        if ('' != $accessSQL) {
            $q->addWhere('(file_task IS NULL OR file_task NOT IN (SELECT tx.task_id FROM tasks tx WHERE NOT ' . $accessSQL . '))');
        }
        if ($category_id >= 0) {
            $q->addWhere('file_category = ' . (int) $category_id);
        }
        if ((int) $owner_id > 0) {
            $q->addWhere('file_owner = ' . (int) $owner_id);
        }

        return $q->loadList();
    }

    /**
     * Does nothing any more.
     *
     * @return null
     */
    public function addHelpDeskTaskLog()
    {
        trigger_error("The CFiles->addHelpDeskTaskLog method has been deprecated in 3.2 and will be removed in v5.0. There is no replacement in core.", E_USER_NOTICE );

        return null;
    }

    /**
     * A file is seen only by users who may see its project and task, the
     * rule the Files lists apply. fileviewer.php loads a file by id, so
     * without this any file id could be downloaded.
     */
    public function canView()
    {
        if ($this->indexer) {
            return true;
        }

        return parent::canView() && $this->canSeeProjectAndTask($this->file_project, $this->file_task);
    }

    /**
     * A file is added only to a project and task the user may see
     * (GHSA-5748-w3cw-m24j). bind() takes both from the request.
     */
    public function canCreate()
    {
        return parent::canCreate() && $this->canUseProjectAndTask($this->file_project, $this->file_task);
    }

    /**
     * Edit permission on this file, the right to see the file where it is now
     * (GHSA-63pq-jm27-h4jf: the request's project is not the stored one) and,
     * when a save moves it to another project or task, the right to add a
     * file there (GHSA-5748-w3cw-m24j).
     */
    public function canEdit()
    {
        if (!parent::canEdit() || !$this->canViewStored()) {
            return false;
        }
        $stored = $this->storedValues(array('file_project', 'file_task'));
        if (is_null($stored)
            || (int) $stored['file_project'] != (int) $this->file_project
            || (int) $stored['file_task'] != (int) $this->file_task) {
            return $this->canUseProjectAndTask($this->file_project, $this->file_task);
        }

        return true;
    }

    /**
     * Whether the current user owns the file's project (and so may manage its
     * files).
     *
     * @return bool
     */
    public function canAdmin() {
        if (!$this->file_project) {
            return false;
        }
        if (!$this->file_id) {
            return false;
        }

        $project = new CProject();
        $project->project_id = $this->file_project;
        $project->load();

        return ($project->project_owner == $this->_AppUI->user_id);
    }

    /** {@inheritDoc} */
    public function isValid()
    {
        if ($this->file_id == 0 && '' == $this->file_real_filename) {
            $this->fieldError('file_real_filename', 'fieldRequired', 'File');
        }
        // The stored name is joined to files/<project>/ to find the file on
        // disk, so it must be a plain name (GHSA-pw38-j7w8-hvpc).
        if (!is_null($this->file_real_filename) && '' != $this->file_real_filename
            && !w2p_FileSystem_Local::isPlainName($this->file_real_filename)) {
            $this->fieldError('file_real_filename', 'fieldInvalid', 'File');
        }
        if ($this->file_id == 0 && '' == $this->file_name) {
            $this->fieldError('file_name', 'fieldRequired', 'File Name');
        }
        if ($this->file_id == 0 && !is_int($this->file_size) && '' == $this->file_size) {
            $this->fieldError('file_size', 'fieldRequired', 'Size');
        }
        if ($this->file_id == 0 && '' == $this->file_type) {
            $this->fieldError('file_type', 'fieldRequired', 'Type');
        }

        return (count($this->_error)) ? false : true;
    }

    /**
     * Does nothing any more: returns true.
     *
     * @deprecated
     *
     * @return bool
     */
    public function checkout($userId, $fileId, $coReason) {
        return true;
    }

    /**
     * Does nothing any more: returns true.
     *
     * @deprecated
     *
     * @return bool
     */
    public function cancelCheckout($fileId) {
        return true;
    }

    /**
     * Delete permission on this file and the right to see it where it is
     * (GHSA-63pq-jm27-h4jf).
     */
    public function canDelete($notUsed = '', $oid = null, $joins = null)
    {
        return parent::canDelete($notUsed, $oid, $joins) && $this->canViewStored();
    }

    /** {@inheritDoc} */
    public function delete($unused = null)
    {
        $result = false;

        $this->_error = array();

        if ($this->canDelete()) {
            // remove the file from the file system
            if (!$this->deleteFile()) {
                $this->_error['file-delete'] = 'file-delete';
                return false;
            }

            $result = parent::delete();
        }
        return $result;
    }

    /** {@inheritDoc} */
    protected function hook_preDelete()
    {
        $this->_file_id = $this->file_id;

        return parent::hook_preDelete();
    }

    /** {@inheritDoc} */
    protected function hook_postDelete()
    {
        $indexer = new w2p_FileSystem_Indexer($this->_getQuery());
        $indexer->clear($this->_old_key);

        return parent::hook_postDelete();
    }

    /**
     * Does nothing any more: returns true.
     *
     * @deprecated
     *
     * @return bool
     */
    public function notify($notify) {
        return true;
    }

    /**
     * Does nothing any more: returns true.
     *
     * @deprecated
     *
     * @return bool
     */
    public function notifyContacts($notifyContacts) {
        return true;
    }

    /**
     * Load a CContact instead.
     */
    public function getOwner()
    {
        trigger_error("The CFile->getOwner method has been deprecated in v3.2 and will be removed in v5.0. Please use just load a CContact object instead", E_USER_NOTICE );

        $contact = new CContact();
        $contact->findContactByUserid((int) $this->file_owner);

        return $contact->contact_display_name;
    }

    /**
     * Load a CTask instead.
     *
     * @deprecated
     */
    public function getTaskName() {
        trigger_error("The CFile->getTaskName method has been deprecated in v3.0 and will be removed in v6.0. Please use just load a CTask object instead", E_USER_NOTICE );

        $task = new CTask();
        $task->load((int)$this->file_task);

        return $task->task_name;
    }

    /**
     * Use w2p_FileSystem_Indexer::index().
     *
     * @deprecated
     * @return void
     */
    public function indexStrings()
    {
        trigger_error("CFile->indexStrings() has been deprecated in v3.2 and will be removed by v5.0. Please use w2p_FileSystem_Indexer->index() instead.", E_USER_NOTICE);

        $indexer = new w2p_FileSystem_Indexer($this->_getQuery());
        $indexer->index($this);
    }

    /**
     * Whether files can be stored.
     *
     * @deprecated
     */
    public function isWritable()
    {
        return $this->getFileSystem()->isWritable();
    }

    /**
     * Deletes the stored file, as it was saved.
     *
     * @deprecated
     */
    public function deleteFile()
    {
        // delete() checked canDelete() first, and the file system checks it
        // again. The row is read without load()'s view check, so a project's
        // delete can remove the files on its tasks, which are already gone
        // (BaseObject::deleteWithProject()).
        $row = $this->storedValues(array('*'));
        if (!is_array($row)) {
            return false;
        }
        $this->_getQuery()->bindHashToObject($row, $this);

        return $this->getFileSystem()->delete($this);
    }

    /**
     * Moves the file to its project's folder after its project changed.
     *
     * @deprecated
     */
    public function moveFile($oldProj, $realname)
    {
        return $this->getFileSystem()->move($this, $oldProj, $realname);
    }

    /**
     * Copies the stored file; returns the copy's name, or false.
     *
     * @deprecated
     */
    public function duplicateFile($oldProj, $realname)
    {
        return $this->getFileSystem()->duplicate($oldProj, $realname, $this->_AppUI);
    }

    /**
     * Stores an upload for the file.
     *
     * @deprecated
     */
    public function moveTemp($upload)
    {
        return $this->getFileSystem()->moveTemp($this, $upload, $this->_AppUI);
    }
}
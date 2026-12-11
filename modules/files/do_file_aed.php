<?php
/** @var w2p_Core_CAppUI $AppUI */
if (!defined('W2P_BASE_DIR')) {
	die('You should not access this file directly.');
}
// @todo    refactor to use a core controller

$del = (int) w2PgetParam($_POST, 'del', 0);

$obj = new CFile();
if (!$obj->bind($_POST)) {
	$AppUI->setMsg($obj->getError(), UI_MSG_ERROR);
    $AppUI->redirect('m=files&a=addedit');
}

$action = ($del) ? 'deleted' : 'stored';
$file_id = (int) w2PgetParam($_POST, 'file_id', 0);
$isNotNew = (int) w2PgetParam($_POST, 'file_id', '0');
$cancel = (int) w2PgetParam($_POST, 'cancel', 0);
$duplicate = (int) w2PgetParam($_POST, 'duplicate', 0);
$redirect = w2PgetParam($_POST, 'redirect', 'm=files');

$perms = &$AppUI->acl();
if ($del) {
	if (!$perms->checkModuleItem('files', 'delete', $file_id)) {
		$AppUI->redirect(ACCESS_DENIED);
	}
} elseif ($cancel) {
	if (!$perms->checkModuleItem('files', 'delete', $file_id)) {
		$AppUI->redirect(ACCESS_DENIED);
	}
} elseif ($isNotNew) {
	if (!$perms->checkModuleItem('files', 'edit', $file_id)) {
		$AppUI->redirect(ACCESS_DENIED);
	}
} else {
	if (!canAdd('files')) {
		$AppUI->redirect(ACCESS_DENIED);
	}
}

if ($file_id) {
	$obj->_message = 'updated';
	$oldObj = new CFile();
	// load() refuses a file the user may not see where it is now, before
	// anything below edits, copies, moves or deletes it (GHSA-63pq-jm27-h4jf).
	if (!$oldObj->load($file_id)) {
		$AppUI->redirect(ACCESS_DENIED);
	}
} else {
	$obj->_message = 'added';
}

// The form edits the description, category, folder, project, task and
// version label. bind() took every posted field, so a request could set
// file_real_filename, the name on disk that the download, copy, index and
// delete code join to files/<project>/, and point it at any file on the
// server (GHSA-pw38-j7w8-hvpc), or set the owner, size or type. These come
// from the upload below on a new file or version, and are left as stored
// otherwise: null is not written on an update.
foreach (array('file_real_filename', 'file_name', 'file_type', 'file_size', 'file_owner',
	'file_version_id', 'file_parent', 'file_datetime', 'file_checkout', 'file_co_reason',
	'file_indexed', 'file_icon') as $field) {
	$obj->$field = null;
}
if ($file_id) {
	// A new version keeps the file's version group; the owner stays the uploader.
	$obj->file_version_id = $oldObj->file_version_id;
	$obj->file_owner = $oldObj->file_owner;
}
$obj->file_category = (int) w2PgetParam($_POST, 'file_category', 0);
$version = w2PgetParam($_POST, 'file_version', 0);
$revision_type = w2PgetParam($_POST, 'revision_type', 0);

if (strcasecmp('major', $revision_type) == 0) {
	$major_num = strtok($version, '.') + 1;
	$_POST['file_version'] = $major_num;
}

// prepare (and translate) the module name ready for the suffix
$AppUI->setMsg('File');
// duplicate a file
if ($duplicate) {
	if (!$obj->load($file_id)) {
		$AppUI->redirect(ACCESS_DENIED);
	}
	$new_file = new CFile();
	// The copy keeps the original's project, task and folder.
	$new_file = $obj->duplicate();
	// Check before copying on disk: a copy the save then refused stayed in
	// files/<project>/ with no row pointing at it.
	if (!$new_file->canCreate()) {
		$AppUI->redirect(ACCESS_DENIED);
	}
	if (!($dup_realname = $obj->duplicateFile($obj->file_project, $obj->file_real_filename))) {
		$AppUI->setMsg('Could not duplicate file, check file permissions', UI_MSG_ERROR);
		$AppUI->redirect($redirect);
	} else {
		$new_file->file_real_filename = $dup_realname;
        $result = $new_file->store();

        if (!$result || count($new_file->getError())) {
			// Remove the copy on disk that no row points at.
			$copy = w2p_FileSystem_Local::path($new_file->file_project, $dup_realname);
			if (false !== $copy && file_exists($copy)) {
				@unlink($copy);
			}
			$AppUI->setMsg(count($new_file->getError()) ? $new_file->getError() : 'Could not duplicate file', UI_MSG_ERROR);
		} else {
			$AppUI->setMsg('duplicated', UI_MSG_OK, true);
		}
        $AppUI->redirect($redirect);
	}
}

// delete the file
if ($del) {
	$result = $obj->delete();

    if (count($obj->getError())) {
		$AppUI->setMsg($obj->getError(), UI_MSG_ERROR);
		$AppUI->redirect($redirect);
	}
	// Stop here: going on to store() saved the deleted file again as a new
	// row (owned by whoever deleted it) pointing at the removed file.
	if (!$result) {
		$AppUI->redirect(ACCESS_DENIED);
	}
	$AppUI->setMsg('deleted', UI_MSG_ALERT, true);
	$AppUI->redirect($redirect);
}

// Check the save before the upload is written or the file is moved on disk:
// store() checks again, but a save it refused left the file moved to the
// requested project's folder while its row still named the old one.
if (!$obj->canAddEdit()) {
	$AppUI->redirect(ACCESS_DENIED);
}

if (!ini_get('safe_mode')) {
	set_time_limit(600);
}
ignore_user_abort(1);

$upload = null;
if (isset($_FILES['formfile'])) {
	$upload = $_FILES['formfile'];

	if ($upload['size'] < 1) {
		if (!$file_id) {
			$AppUI->setMsg('Upload file size is zero. Process aborted.', UI_MSG_ERROR);
            $AppUI->holdObject($obj);
			$AppUI->redirect('m=files&a=addedit');
		}
	} else {

		// store file with a unique name
		$obj->file_name = $upload['name'];
		$obj->file_type = $upload['type'];
		$obj->file_size = $upload['size'];

		$res = $obj->moveTemp($upload);
		if (!$res) {
			$AppUI->redirect($redirect);
		}

	}
}

// move the file on filesystem if the affiliated project was changed
if ($file_id && ($obj->file_project != $oldObj->file_project)) {
	$res = $obj->moveFile($oldObj->file_project, $oldObj->file_real_filename);
	if (!$res) {
		$AppUI->setMsg('File could not be moved', UI_MSG_ERROR);
		$AppUI->redirect($redirect);
	}
}

$result = $obj->store();

if (count($obj->getError())) {
    $AppUI->setMsg($obj->getError(), UI_MSG_ERROR, true);
    $AppUI->holdObject($obj);
    $AppUI->redirect('m=files&a=addedit');
}
if ($result) {
    $AppUI->setMsg($file_id ? 'updated' : 'added', UI_MSG_OK, true);

	if ($obj->file_task) {
		$redirect = 'm=tasks&a=view&task_id='.$obj->file_task;
	} elseif ($obj->file_project) {
		$redirect = 'm=projects&a=view&project_id='.$obj->file_project;
	} else {
		$redirect = 'm=files';
	}
    $AppUI->redirect($redirect);
} else {
    $AppUI->redirect(ACCESS_DENIED);
}
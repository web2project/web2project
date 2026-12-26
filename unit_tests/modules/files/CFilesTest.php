<?php
/**
 * Class for testing files functionality
 *
 * PHP version 5
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @author     D. Keith Casey, Jr.<caseydk@users.sourceforge.net>
 * @category   CFiles
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 * @link       http://www.web2project.net
 */

class CFilesTest extends CommonSetup
{

    protected function setUp(): void
    {
      parent::setUp();

      // Set before the object is made: it keeps the permissions it starts with.
      $GLOBALS['acl'] = new w2p_Mocks_Permissions();
      $this->obj = new CFile();
      $this->obj->overrideDatabase($this->mockDB);

      $this->post_data = array(
          'dosql' =>              'do_file_aed',
          'file_id' =>            0,
          'file_real_filename' => 'TheRealFileName',
          'file_project' =>       '0',
          'file_task' =>          '0',
          'file_name' =>          'thisIsTheFilename',
          'file_parent' =>        1,
          'file_description' =>   'File description',
          'file_type' =>          'image/jpeg',
          'file_owner' =>         '1',
          'file_size' =>          '0',
          'file_version' =>       1,
          'file_version_id' =>    1,
          'file_icon' =>          '',
          'file_category' =>      0,
          'file_checkout' =>      0,
          'file_co_reason' =>     '',
          'file_folder' =>        0,
          'file_indexed' =>       0
      );
    }

    public function testObjectProperties()
    {
        // the notification fields aren't columns of the files table
        parent::objectPropertiesTest('CFile', 19, array('_message', '_project', '_task'));
    }

    /**
     * GHSA-pw38-j7w8-hvpc: the stored name on disk must be a plain name.
     */
    public function testStoreRejectsPathInRealName()
    {
        foreach (array('../../includes/config.php', 'a/b', '..') as $name) {
            $this->obj = new CFile();
            $this->obj->overrideDatabase($this->mockDB);
            $this->post_data['file_real_filename'] = $name;
            $this->obj->bind($this->post_data);

            $this->assertFalse($this->obj->store(), $name);
            $this->assertArrayHasKey('file_real_filename', $this->obj->getError());
        }
    }

    /**
     * GHSA-5748-w3cw-m24j: a file is added only to a project the user may see.
     */
    public function testCreateInHiddenProjectIsRefused()
    {
        $this->post_data['file_project'] = 7;
        $this->obj->bind($this->post_data);
        $this->setPerms($this->obj, false);

        $this->assertFalse($this->obj->canCreate());
        $this->assertFalse($this->obj->canView());

        $this->setPerms($this->obj, true);
        $this->assertTrue($this->obj->canCreate());
        $this->assertTrue($this->obj->canView());
    }

    /**
     * GHSA-5748-w3cw-m24j: a file is not attached to a task of another
     * project, or to a task that does not exist.
     */
    public function testCreateWithTaskOfAnotherProjectIsRefused()
    {
        $this->post_data['file_project'] = 7;
        $this->post_data['file_task'] = 3;
        $this->obj->bind($this->post_data);
        $this->setPerms($this->obj, true);

        $this->mockDB->stageResult(8);
        $this->assertFalse($this->obj->canCreate());

        $this->mockDB->stageResult(7);
        $this->assertTrue($this->obj->canCreate());

        $this->mockDB->stageResult(null);
        $this->assertFalse($this->obj->canCreate());
    }

    /**
     * GHSA-67h6-cg3r-w65f / GHSA-63pq-jm27-h4jf: load() checks canView() on
     * the stored row. Before, it ran with only the id set, so the project
     * check always passed. A refused load leaves nothing of the row behind.
     */
    public function testLoadChecksTheStoredProject()
    {
        $this->setPerms($this->obj, false);
        $this->mockDB->stageHash(array('file_id' => 5, 'file_project' => 7, 'file_task' => 0, 'file_name' => 'secret.txt'));

        $this->assertFalse($this->obj->load(5));
        $this->assertNull($this->obj->file_name);
        $this->assertNull($this->obj->file_project);
        $this->assertEquals(5, $this->obj->file_id);

        $this->setPerms($this->obj, true);
        $this->mockDB->stageHash(array('file_id' => 5, 'file_project' => 7, 'file_task' => 0, 'file_name' => 'secret.txt'));
        $this->assertTrue($this->obj->load(5));
        $this->assertEquals('secret.txt', $this->obj->file_name);
    }

    /**
     * GHSA-63pq-jm27-h4jf: a save that takes a file out of a project the user
     * may not see (file_project=0) is refused; the stored project counts, not
     * the posted one.
     */
    public function testEditOfFileInHiddenProjectIsRefused()
    {
        $this->post_data['file_id'] = 5;
        $this->post_data['file_project'] = 0;
        $this->obj->bind($this->post_data);

        $this->setPerms($this->obj, false);
        $this->mockDB->stageHash(array('file_id' => 5, 'file_project' => 7, 'file_task' => 0));
        $this->assertFalse($this->obj->canEdit());

        $this->setPerms($this->obj, true);
        $this->mockDB->stageHash(array('file_id' => 5, 'file_project' => 7, 'file_task' => 0));
        $this->mockDB->stageHash(array('file_project' => 7, 'file_task' => 0));
        $this->assertTrue($this->obj->canEdit());
    }

    /**
     * GHSA-63pq-jm27-h4jf: a file in a project the user may not see can't be
     * deleted, even with the delete right.
     */
    public function testDeleteOfFileInHiddenProjectIsRefused()
    {
        $this->obj->file_id = 5;

        $this->setPerms($this->obj, false);
        $this->mockDB->stageHash(array('file_id' => 5, 'file_project' => 7, 'file_task' => 0));
        $this->assertFalse($this->obj->canDelete());

        $this->setPerms($this->obj, true);
        $this->mockDB->stageHash(array('file_id' => 5, 'file_project' => 7, 'file_task' => 0));
        $this->assertTrue($this->obj->canDelete());
    }

    /**
     * Deleting a project deletes its files even where the user could not see
     * them alone (a file on one of its tasks, which are deleted first).
     */
    public function testDeleteWithProjectAcceptsTheProjectsFiles()
    {
        $this->setPerms($this->obj, false);

        $this->mockDB->stageHash(array('file_project' => 7));
        $method = new ReflectionMethod('CFile', 'canViewStored');
        $method->setAccessible(true);
        $property = new ReflectionProperty('w2p_Core_BaseObject', '_projectDelete');
        $property->setAccessible(true);
        $this->obj->file_id = 5;
        $property->setValue($this->obj, 7);
        $this->assertTrue($method->invoke($this->obj));

        $this->mockDB->stageHash(array('file_project' => 8));
        $this->assertFalse($method->invoke($this->obj));
    }

    /**
     * Gives the object permissions that allow everything, or everything but
     * the projects module.
     */
    protected function setPerms($object, $allowProjects)
    {
        $perms = new class extends w2p_Mocks_Permissions {
            public $allowProjects = true;
            public function checkModuleItem($module, $op, $item = null, $userid = null)
            {
                return ('projects' == $module) ? $this->allowProjects : true;
            }
        };
        $perms->allowProjects = $allowProjects;
        $property = new ReflectionProperty('w2p_Core_BaseObject', '_perms');
        $property->setAccessible(true);
        $property->setValue($object, $perms);
    }

    /**
     * Tests that the proper error message is returned when no filename is
     * passed.
     */
    public function testCreateFileNoRealName()
    {
        unset($this->post_data['file_real_filename']);
        $this->obj->bind($this->post_data);

        /**
        * Verify we got the proper error message
        */
        $this->assertFalse($this->obj->store());
        $this->assertArrayHasKey('file_real_filename', $this->obj->getError());

        /**
        * Verify that project id was not set
        */
        $this->AssertEquals(0, $this->obj->file_id);
    }

    /**
     * Tests that the proper error message is returned when no filename is
     * passed.
     */
    public function testCreateFileNoName()
    {
        unset($this->post_data['file_name']);
        $this->obj->bind($this->post_data);

        /**
        * Verify we got the proper error message
        */
        $this->assertFalse($this->obj->store());
        $this->assertArrayHasKey('file_name', $this->obj->getError());

        /**
        * Verify that project id was not set
        */
        $this->AssertEquals(0, $this->obj->file_id);
    }

    /**
     * Tests that the proper error message is returned when no type is passed.
     */
    public function testCreateFileNoType()
    {
        unset($this->post_data['file_type']);
        $this->obj->bind($this->post_data);

        /**
        * Verify we got the proper error message
        */
        $this->assertFalse($this->obj->store());
        $this->assertArrayHasKey('file_type', $this->obj->getError());

        /**
        * Verify that project id was not set
        */
        $this->AssertEquals(0, $this->obj->file_id);
    }

    /**
     * Tests that the proper error message is returned when no filesize is
     * passed.
     */
    public function testCreateFileNoFilesize()
    {
        unset($this->post_data['file_size']);
        $this->obj->bind($this->post_data);

        /**
        * Verify we got the proper error message
        */
        $this->assertFalse($this->obj->store());
        $this->assertArrayHasKey('file_size', $this->obj->getError());

        /**
        * Verify that project id was not set
        */
        $this->AssertEquals(0, $this->obj->file_id);
    }

    /**
     * Tests that the proper error messages are returned for the full check.
     */
    public function testCheck()
    {
        unset($this->post_data['file_real_filename']);
        unset($this->post_data['file_name']);
        unset($this->post_data['file_parent']);
        unset($this->post_data['file_type']);
        unset($this->post_data['file_size']);
        $this->obj->bind($this->post_data);
        $errorArray = $this->obj->check();

        /**
        * Verify we got the proper error message
        */
        $this->AssertEquals(4, count($errorArray));
        $this->assertArrayHasKey('file_real_filename', $errorArray);
        $this->assertArrayHasKey('file_name',          $errorArray);
        $this->assertArrayHasKey('file_type',          $errorArray);
        $this->assertArrayHasKey('file_size',          $errorArray);
    }

    public function testDelete()
    {
        $this->obj->bind($this->post_data);
        $result = $this->obj->store();
        $this->assertTrue($result);
        $original_id = $this->obj->file_id;
        $result = $this->obj->delete();

        $item = new CFile();
        $item->overrideDatabase($this->mockDB);
        $this->mockDB->stageHash(
                array('file_real_filename' => '', 'file_name' => '', 'file_parent' => '',
                    'file_type' => '', 'file_size' => '')
        );
        $item->load($original_id);

        $this->assertTrue(is_a($item, 'CFile'));
        $this->assertEquals('',              $item->file_name);
        $this->assertEquals('',              $item->file_real_filename);
    }

    public function testLoad()
    {
        $this->obj->bind($this->post_data);
        $result = $this->obj->store();
        $this->assertTrue($result);

        $item = new CFile();
        $item->overrideDatabase($this->mockDB);
        $this->post_data['file_id'] = $this->obj->file_id;
        $this->mockDB->stageHash($this->post_data);
        $item->load($this->obj->file_id);

        $this->assertEquals($this->obj->file_name,              $item->file_name);
        $this->assertEquals($this->obj->file_real_filename,     $item->file_real_filename);
        $this->assertEquals($this->obj->file_parent,            $item->file_parent);
        $this->assertEquals($this->obj->file_description,       $item->file_description);
        $this->assertNotNull($this->obj->file_datetime);
    }

    /**
     * Tests the proper creation of a file
     */
    public function testStoreCreate()
    {
        $this->obj->bind($this->post_data);
        $result = $this->obj->store();

        $this->assertTrue($result);
        $this->assertEquals('TheRealFileName',   $this->obj->file_real_filename);
        $this->assertEquals('thisIsTheFilename', $this->obj->file_name);
        $this->assertEquals(1,                   $this->obj->file_parent);
        $this->assertEquals('File description',  $this->obj->file_description);
        $this->assertNotEquals(0,                $this->obj->file_id);
    }

    /**
     * Tests the update of a file
     */
    public function testStoreUpdate()
    {
      $this->obj->bind($this->post_data);
      $result = $this->obj->store();
      $this->assertTrue($result);
      $original_id = $this->obj->file_id;
      $original_date = $this->obj->file_datetime;   // Once created, this should not change

      $this->obj->file_name = 'Some new file name';
      $this->obj->file_description = 'A new file description';
      // The update checks the stored file (GHSA-63pq-jm27-h4jf).
      $this->mockDB->stageHash(array('file_id' => $original_id, 'file_project' => 0, 'file_task' => 0));
      $result = $this->obj->store();
      $this->assertTrue($result);
      $new_id = $this->obj->file_id;

      $this->assertEquals($original_id,             $new_id);
      $this->assertEquals($original_date,           $this->obj->file_datetime);
      $this->assertEquals('Some new file name',     $this->obj->file_name);
      $this->assertEquals('A new file description', $this->obj->file_description);
    }

    /**
     * The cron hook indexes the words of a file that isn't indexed yet
     */
    public function testHook_cron()
    {
        $GLOBALS['w2Pconfig']['index_max_file_size'] = -1;
        $GLOBALS['w2Pconfig']['parser_text/plain'] = 'plain';
        $name = w2p_FileSystem_Local::newName();
        $path = W2P_BASE_DIR . '/files/0/' . $name;
        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }
        file_put_contents($path, 'quarterly ledger summary');
        $this->insertFile(99821, array('file_real_filename' => $name, 'file_size' => filesize($path),
            'file_type' => 'text/plain', 'file_indexed' => 0));

        try {
            $file = new CFile();
            $file->hook_cron();

            $q = new w2p_Database_Query();
            $q->addTable('files_index');
            $q->addQuery('word');
            $q->addWhere('file_id = 99821');
            $q->addOrder('word_placement');
            $this->assertSame(array('quarterly', 'ledger', 'summary'), $q->loadColumn());

            // The indexer saves the flag with store(), and a save of a file
            // with a size is a new version (hook_preUpdate() clears file_id),
            // so the flag goes on a copy (signed in) or isn't saved (cron).
            $this->markTestIncomplete('hook_cron() indexes the words but cannot mark the file indexed (#676).');
            $q = new w2p_Database_Query();
            $q->addTable('files');
            $q->addQuery('file_indexed');
            $q->addWhere('file_id = 99821');
            $this->assertSame('1', (string) $q->loadResult());
        } finally {
            // The indexer's store() of a file with a size adds a new
            // version (a copy), which goes too.
            $this->deleteRows('files_index', 'file_id IN (SELECT file_id FROM files WHERE file_id = 99821 OR file_version_id = 99821)');
            $this->deleteRows('files', 'file_id = 99821 OR file_version_id = 99821');
            @unlink($path);
        }
    }

    public function testHook_search() {
        $search = $this->obj->hook_search();

        $this->assertTrue(array_key_exists('search_fields', $search));
        $this->assertEquals(count($search), 10);
    }

    /**
     * The files of a project, of a task and of an owner
     */
    public function testGetFileList()
    {
        $this->insertProject(99822, 1);
        $this->insertTask(99823, 99822);
        $this->insertFile(99824, array('file_project' => 99822, 'file_task' => 99823, 'file_owner' => 1));
        $this->insertFile(99825, array('file_project' => 99822, 'file_task' => 0, 'file_owner' => 2));

        try {
            $ids = function (array $list): array {
                $ids = array_map('intval', array_column($list, 'file_id'));
                sort($ids);

                return $ids;
            };
            $this->assertSame(array(99824, 99825), $ids(CFile::getFileList($this->_AppUI, 0, 99822)));
            $this->assertSame(array(99824), $ids(CFile::getFileList($this->_AppUI, 0, 99822, 99823)));
            $this->assertSame(array(99825), $ids(CFile::getFileList($this->_AppUI, 0, 99822, 0, 0, 2)));
            $this->assertSame(array(), $ids(CFile::getFileList($this->_AppUI, 0, 99822, 0, 3)));
        } finally {
            $this->deleteRows('files', 'file_id IN (99824, 99825)');
            $this->deleteRows('tasks', 'task_id = 99823');
            $this->deleteRows('projects', 'project_id = 99822');
        }
    }

    /**
     * addHelpDeskTaskLog() is deprecated: it says so and returns null
     */
    public function testAddHelpDeskTaskLog()
    {
        $result = 'not called';
        $notices = $this->captureNotices(function () use (&$result) {
            $result = $this->obj->addHelpDeskTaskLog();
        });

        $this->assertNull($result);
        $this->assertCount(1, $notices);
        $this->assertStringContainsString('addHelpDeskTaskLog method has been deprecated', $notices[0]);
    }

    /**
     * Only the owner of the file's project administers its files
     */
    public function testCanAdmin()
    {
        $this->insertProject(99826, (int) $this->_AppUI->user_id);
        $this->insertProject(99827, 2);

        try {
            $file = new CFile();
            $this->assertFalse($file->canAdmin(), 'no project');

            $file->file_project = 99826;
            $this->assertFalse($file->canAdmin(), 'not saved yet');

            $file->file_id = 1;
            $this->assertTrue($file->canAdmin());

            $file->file_project = 99827;
            $this->assertFalse($file->canAdmin(), 'someone else\'s project');
        } finally {
            $this->deleteRows('projects', 'project_id IN (99826, 99827)');
        }
    }

    /**
     * checkout() and cancelCheckout() do nothing any more and return true
     */
    public function testCheckout()
    {
        $this->assertTrue($this->obj->checkout(1, 2, 'editing'));
        $this->assertTrue($this->obj->cancelCheckout(2));
    }

    /**
     * deleteFile() hands the stored file to the file system, and refuses a
     *   file that isn't stored
     */
    public function testDeleteFile()
    {
        $this->insertFile(99828, array('file_real_filename' => 'stored-name', 'file_project' => 0));
        $files = new CFilesTest_FileSystem();

        try {
            $file = new CFile();
            $file->setFileSystem($files);
            $file->file_id = 99828;
            $file->file_real_filename = 'not what is stored';
            $this->assertTrue($file->deleteFile());
            $this->assertSame('delete', $files->calls[0][0]);
            $this->assertSame('stored-name', $files->calls[0][1]->file_real_filename, 'the stored name, not the one set');

            $missing = new CFile();
            $missing->setFileSystem($files);
            $missing->file_id = 99829;
            $this->assertFalse($missing->deleteFile());
            $this->assertCount(1, $files->calls);
        } finally {
            $this->deleteRows('files', 'file_id = 99828');
        }
    }

    /**
     * moveFile() hands the move to the file system
     */
    public function testMoveFile()
    {
        $files = new CFilesTest_FileSystem();
        $this->obj->setFileSystem($files);

        $this->assertTrue($this->obj->moveFile(3, 'real-name'));
        $this->assertSame(array('move', $this->obj, 3, 'real-name'), $files->calls[0]);
    }

    /**
     * duplicateFile() returns the copy's name from the file system
     */
    public function testDuplicateFile()
    {
        $files = new CFilesTest_FileSystem();
        $this->obj->setFileSystem($files);

        $this->assertSame('copy-of-real-name', $this->obj->duplicateFile(3, 'real-name'));
        $this->assertSame('duplicate', $files->calls[0][0]);
        $this->assertSame(3, $files->calls[0][1]);
    }

    /**
     * moveTemp() hands the upload to the file system
     */
    public function testMoveTemp()
    {
        $files = new CFilesTest_FileSystem();
        $this->obj->setFileSystem($files);
        $upload = array('tmp_name' => '/tmp/php123', 'name' => 'report.txt');

        $this->assertTrue($this->obj->moveTemp($upload));
        $this->assertSame('moveTemp', $files->calls[0][0]);
        $this->assertSame($upload, $files->calls[0][2]);
    }

    /**
     * indexStrings() is deprecated: it says so and still indexes the file
     */
    public function testIndexStrings()
    {
        $this->insertFile(99830, array('file_size' => 0, 'file_indexed' => 0));

        try {
            $file = new CFile();
            $file->load(99830);
            $notices = $this->captureNotices(function () use ($file) {
                $file->indexStrings();
            });

            $this->assertCount(1, $notices);
            $this->assertStringContainsString('indexStrings() has been deprecated', $notices[0]);
            $this->assertSame(1, (int) $file->file_indexed);
        } finally {
            $this->deleteRows('files', 'file_id = 99830');
        }
    }

    /**
     * notify() and notifyContacts() do nothing any more and return true
     */
    public function testNotify()
    {
        $this->assertTrue($this->obj->notify(1));
        $this->assertTrue($this->obj->notifyContacts(1));
    }

    /**
     * getOwner() is deprecated: it says so and gives the owner's name
     */
    public function testGetOwner()
    {
        $file = new CFile();
        $file->file_owner = 1;

        $owner = '';
        $notices = $this->captureNotices(function () use ($file, &$owner) {
            $owner = $file->getOwner();
        });

        $this->assertSame('Admin Person', $owner);
        $this->assertCount(1, $notices);
    }

    /**
     * getTaskName() is deprecated: it says so and gives the task's name
     */
    public function testGetTaskName()
    {
        $this->insertProject(99831, 1);
        $this->insertTask(99832, 99831);

        try {
            $file = new CFile();
            $file->file_task = 99832;

            $name = '';
            $notices = $this->captureNotices(function () use ($file, &$name) {
                $name = $file->getTaskName();
            });

            $this->assertSame('Unit test task 99832', $name);
            $this->assertCount(1, $notices);
        } finally {
            $this->deleteRows('tasks', 'task_id = 99832');
            $this->deleteRows('projects', 'project_id = 99831');
        }
    }

    /**
     * @param array<string, mixed> $values
     */
    private function insertFile(int $id, array $values = array()): void
    {
        $this->insertRow('files', array_merge(array('file_id' => $id, 'file_real_filename' => 'unit-test-' . $id,
            'file_project' => 0, 'file_task' => 0, 'file_name' => 'Unit test file ' . $id, 'file_parent' => 0,
            'file_description' => '', 'file_type' => 'text/plain', 'file_owner' => 1, 'file_size' => 1,
            'file_version' => 1, 'file_icon' => '', 'file_category' => 0, 'file_checkout' => '',
            'file_co_reason' => '', 'file_version_id' => $id, 'file_folder' => 0, 'file_indexed' => 1), $values));
    }

    private function insertProject(int $id, int $owner): void
    {
        $this->insertRow('projects', array('project_id' => $id, 'project_company' => 1, 'project_owner' => $owner,
            'project_name' => 'Unit test project ' . $id, 'project_active' => 1, 'project_status' => 3));
    }

    private function insertTask(int $id, int $project): void
    {
        $this->insertRow('tasks', array('task_id' => $id, 'task_project' => $project, 'task_parent' => $id,
            'task_name' => 'Unit test task ' . $id, 'task_path_enumeration' => (string) $id));
    }

    /**
     * The E_USER_NOTICE messages $run raises.
     *
     * @return list<string>
     */
    private function captureNotices(callable $run): array
    {
        $notices = array();
        set_error_handler(function (int $errno, string $errstr) use (&$notices): bool {
            $notices[] = $errstr;

            return true;
        }, E_USER_NOTICE);
        try {
            $run();
        } finally {
            restore_error_handler();
        }

        return $notices;
    }
}

/**
 * A file system that records what it is asked to do and touches no disk.
 */
class CFilesTest_FileSystem implements w2p_Interfaces_FileSystem
{
    /** @var list<array<int, mixed>> */
    public array $calls = array();

    public function isWritable()
    {
        return true;
    }

    public function move(CFile $file, $old_project_id, $actual_file_name)
    {
        $this->calls[] = array('move', $file, $old_project_id, $actual_file_name);

        return true;
    }

    public function duplicate($old_project_id, $actual_file_name, $AppUI)
    {
        $this->calls[] = array('duplicate', $old_project_id, $actual_file_name);

        return 'copy-of-' . $actual_file_name;
    }

    public function moveTemp(CFile $file, $upload_info, $AppUI)
    {
        $this->calls[] = array('moveTemp', $file, $upload_info);

        return true;
    }

    public function delete(CFile $file)
    {
        $this->calls[] = array('delete', $file);

        return true;
    }

    public function exists($project_id, $filename)
    {
        return true;
    }

    public function read($project_id, $filename)
    {
        return true;
    }
}

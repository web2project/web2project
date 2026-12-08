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
        $original_id = $this->obj->link_id;
        $result = $this->obj->delete();

        $item = new CFile();
        $item->overrideDatabase($this->mockDB);
        $this->mockDB->stageHash(
                array('file_real_filename' => '', 'file_name' => '', 'file_parent' => '',
                    'file_type' => '', 'file_size' => '')
        );
        $item->load($original_id);

        $this->assertTrue(is_a($item, 'CFile'));
        $this->assertEquals('',              $item->link_name);
        $this->assertEquals('',              $item->link_url);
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
     * @todo Implement testHook_cron().
     */
    public function testHook_cron()
    {
        // Remove the following lines when you implement this test.
        $this->markTestIncomplete(
                'This test has not been implemented yet.'
        );
    }

    public function testHook_search() {
        $search = $this->obj->hook_search();

        $this->assertTrue(array_key_exists('search_fields', $search));
        $this->assertEquals(count($search), 10);
    }

    /**
     * @todo Implement testGetFileList().
     */
    public function testGetFileList()
    {
        // Remove the following lines when you implement this test.
        $this->markTestIncomplete(
                'This test has not been implemented yet.'
        );
    }

    /**
     * @todo Implement testAddHelpDeskTaskLog().
     */
    public function testAddHelpDeskTaskLog()
    {
        // Remove the following lines when you implement this test.
        $this->markTestIncomplete(
                'This test has not been implemented yet.'
        );
    }

    /**
     * @todo Implement testCanAdmin().
     */
    public function testCanAdmin()
    {
        // Remove the following lines when you implement this test.
        $this->markTestIncomplete(
                'This test has not been implemented yet.'
        );
    }

    /**
     * @todo Implement testCheckout().
     */
    public function testCheckout()
    {
        // Remove the following lines when you implement this test.
        $this->markTestIncomplete(
                'This test has not been implemented yet.'
        );
    }

    /**
     * @todo Implement testCancelCheckout().
     */
    public function testCancelCheckout()
    {
        // Remove the following lines when you implement this test.
        $this->markTestIncomplete(
                'This test has not been implemented yet.'
        );
    }

    /**
     * @todo Implement testDeleteFile().
     */
    public function testDeleteFile()
    {
        // Remove the following lines when you implement this test.
        $this->markTestIncomplete(
                'This test has not been implemented yet.'
        );
    }

    /**
     * @todo Implement testMoveFile().
     */
    public function testMoveFile()
    {
        // Remove the following lines when you implement this test.
        $this->markTestIncomplete(
                'This test has not been implemented yet.'
        );
    }

    /**
     * @todo Implement testDuplicateFile().
     */
    public function testDuplicateFile()
    {
        // Remove the following lines when you implement this test.
        $this->markTestIncomplete(
                'This test has not been implemented yet.'
        );
    }

    /**
     * @todo Implement testMoveTemp().
     */
    public function testMoveTemp()
    {
        // Remove the following lines when you implement this test.
        $this->markTestIncomplete(
                'This test has not been implemented yet.'
        );
    }

    /**
     * @todo Implement testIndexStrings().
     */
    public function testIndexStrings()
    {
        // Remove the following lines when you implement this test.
        $this->markTestIncomplete(
                'This test has not been implemented yet.'
        );
    }

    /**
     * @todo Implement testNotify().
     */
    public function testNotify()
    {
        // Remove the following lines when you implement this test.
        $this->markTestIncomplete(
                'This test has not been implemented yet.'
        );
    }

    /**
     * @todo Implement testNotifyContacts().
     */
    public function testNotifyContacts()
    {
        // Remove the following lines when you implement this test.
        $this->markTestIncomplete(
                'This test has not been implemented yet.'
        );
    }

    /**
     * @todo Implement testGetOwner().
     */
    public function testGetOwner()
    {
        // Remove the following lines when you implement this test.
        $this->markTestIncomplete(
                'This test has not been implemented yet.'
        );
    }

    /**
     * @todo Implement testGetTaskName().
     */
    public function testGetTaskName()
    {
        // Remove the following lines when you implement this test.
        $this->markTestIncomplete(
                'This test has not been implemented yet.'
        );
    }
}

<?php
/**
 * Class for testing links functionality
 *
 * PHP version 5
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @author     D. Keith Casey, Jr.<caseydk@users.sourceforge.net>
 * @category   CLinks
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 * @link       http://www.web2project.net
 */

class CLinksTest extends CommonSetup
{

    protected function setUp(): void
    {
      parent::setUp();

      // Set before the object is made: it keeps the permissions it starts with.
      $GLOBALS['acl'] = new w2p_Mocks_Permissions();
      $this->obj    = new CLink();
      $this->obj->overrideDatabase($this->mockDB);

      $this->post_data = array(
          'dosql'             => 'do_link_aed',
          'link_id'           => 0,
          'link_name'         => 'web2project homepage',
          'link_project'      => 0,
          'link_task'         => 0,
          'link_url'          => 'http://web2project.net',
          'link_parent'       => '0',
          'link_description'  => 'This is web2project',
          'link_owner'        => 1,
          'link_datetime'     => '2009-01-01 00:00:00',
          'link_icon'         => '',
          'link_category'     => 0
      );
    }

    public function testObjectProperties()
    {
        parent::objectPropertiesTest('CLink', 11);
    }

    /**
     * bind() encodes and w2PHTMLDecode() decodes; with mismatched flags an
     * apostrophe came back as &#039; on PHP 8.1+ (#556).
     */
    public function testBindKeepsQuotes()
    {
        $this->post_data['link_name'] = "Jordan's \"link\" & <more>";
        $this->obj->bind($this->post_data);

        $this->assertEquals("Jordan's \"link\" & <more>", $this->obj->link_name);
    }

    /**
     * Tests that the proper error message is returned when a link is attempted
     * to be created without a name.
     */
    public function testCreateLinkNoName()
    {
        unset($this->post_data['link_name']);
        $this->obj->bind($this->post_data);

        /**
        * Verify we got the proper error message
        */
        $this->assertFalse($this->obj->store());
        $this->assertArrayHasKey('link_name', $this->obj->getError());

        /**
        * Verify that link id was not set
        */
        $this->AssertEquals(0, $this->obj->link_id);
    }

    /**
     * Tests that the proper error message is returned when a link is attempted
     * to be created without a url.
     */
    public function testCreateLinkNoUrl()
    {
        $this->post_data['link_url'] = '';
        $this->obj->bind($this->post_data);

        /**
        * Verify we got the proper error message
        */
        $this->assertFalse($this->obj->store());
        $this->assertArrayHasKey('link_url', $this->obj->getError());

        /**
        * Verify that link id was not set
        */
        $this->AssertEquals(0, $this->obj->link_id);
    }

    /**
     * Tests the proper creation of a link
     */
    public function testStoreCreate()
    {
        $this->obj->bind($this->post_data);
        $result = $this->obj->store();

        $this->assertTrue($result);
        $this->assertEquals('web2project homepage',   $this->obj->link_name);
        $this->assertEquals(0,                        $this->obj->link_project);
        $this->assertEquals(0,                        $this->obj->link_task);
        $this->assertEquals('http://web2project.net', $this->obj->link_url);
        $this->assertEquals(0,                        $this->obj->link_parent);
        $this->assertEquals('This is web2project',    $this->obj->link_description);
        $this->assertEquals(1,                        $this->obj->link_owner);
        $this->assertEquals('',                       $this->obj->link_icon);
        $this->assertEquals(0,                        $this->obj->link_category);
        $this->assertNotEquals(0,                     $this->obj->link_id);
    }

    /**
     * Tests loading the Link Object
     */
    public function testLoad()
    {
        $this->obj->bind($this->post_data);
        $result = $this->obj->store();
        $this->assertTrue($result);

        $item = new CLink();
        $item->overrideDatabase($this->mockDB);
        $this->post_data['link_id'] = $this->obj->link_id;
        $this->mockDB->stageHash($this->post_data);
        $item->load($this->obj->link_id);

        $this->assertEquals($this->obj->link_name,              $item->link_name);
        $this->assertEquals($this->obj->link_project,           $item->link_project);
        $this->assertEquals($this->obj->link_task,              $item->link_task);
        $this->assertEquals($this->obj->link_url,               $item->link_url);
        $this->assertEquals($this->obj->link_parent,            $item->link_parent);
        $this->assertEquals($this->obj->link_description,       $item->link_description);
        $this->assertEquals($this->obj->link_owner,             $item->link_owner);
        $this->assertEquals($this->obj->link_category,          $item->link_category);
        $this->assertNotNull($this->obj->link_datetime);
    }

    /**
     * Tests the update of a link
     */
    public function testStoreUpdate()
    {
        $this->obj->bind($this->post_data);
        $result = $this->obj->store();
        $this->assertTrue($result);
        $original_id = $this->obj->link_id;

        $this->obj->link_name = 'web2project Forums';
        $this->obj->link_url = 'http://support.web2project.net';
        // The update checks the stored link (GHSA-63pq-jm27-h4jf) and its
        // project and task, then reads the stored owner.
        $this->mockDB->stageHash(array('link_id' => $original_id, 'link_project' => 0, 'link_task' => 0));
        $this->mockDB->stageHash(array('link_project' => 0, 'link_task' => 0));
        $this->mockDB->stageHash(array('link_owner' => 1));
        $result = $this->obj->store();
        $this->assertTrue($result);
        $new_id = $this->obj->link_id;

        $this->assertEquals($original_id,                    $new_id);
        $this->assertEquals('web2project Forums',            $this->obj->link_name);
        $this->assertEquals('http://support.web2project.net', $this->obj->link_url);
        $this->assertEquals('This is web2project',           $this->obj->link_description);
    }

    /**
     * Tests the delete of a link
     */
    public function testDelete()
    {
        $this->obj->bind($this->post_data);
        $result = $this->obj->store();
        $this->assertTrue($result);
        $original_id = $this->obj->link_id;
        $result = $this->obj->delete();

        $item = new CLink();
        $item->overrideDatabase($this->mockDB);
        $this->mockDB->stageHash(array('link_name' => '', 'link_url' => ''));
        $item->load($original_id);

        $this->assertTrue(is_a($item, 'CLink'));
        $this->assertEquals('',              $item->link_name);
        $this->assertEquals('',              $item->link_url);
    }

    /**
     * loadFull() loads the link by id
     */
    public function testLoadFull()
    {
        $this->withLinks(function () {
            $link = new CLink();
            $link->loadFull(null, 99872);

            $this->assertSame('Project plan', $link->link_name);
            $this->assertSame('https://example.com/plan', $link->link_url);
        });
    }

    /**
     * The links of a project, a task and a category, and the search
     */
    public function testGetProjectTaskLinksByCategory()
    {
        $this->withLinks(function () {
            $ids = function (array $list): array {
                $ids = array_map('intval', array_column($list, 'link_id'));
                sort($ids);

                return $ids;
            };
            $link = new CLink();

            $this->assertSame(array(99872, 99873, 99874), $ids($link->getProjectTaskLinksByCategory(null, 99871, 0, -1)));
            $this->assertSame(array(99873), $ids($link->getProjectTaskLinksByCategory(null, 99871, 99875, -1)));
            $this->assertSame(array(99874), $ids($link->getProjectTaskLinksByCategory(null, 99871, 0, 2)));
            $this->assertSame(array(99872), $ids($link->getProjectTaskLinksByCategory(null, 99871, 0, -1, 'plan')));
            $this->assertSame(array(), $ids($link->getProjectTaskLinksByCategory(null, 99871, 0, -1, '%')), 'the search is literal');
        });
    }

    /**
     * check() gives the validation errors
     */
    public function testCheck()
    {
        $this->obj->bind($this->post_data);
        $this->assertSame(array(), $this->obj->check());

        $this->obj->link_name = ' ';
        $this->obj->link_url = 'http://';
        $errors = $this->obj->check();
        $this->assertArrayHasKey('link_name', $errors);
        $this->assertArrayHasKey('link_url', $errors);

        $link = new CLink();
        $link->overrideDatabase($this->mockDB);
        $link->bind($this->post_data);
        $link->link_url = 'javascript:alert(1)';
        $this->assertArrayHasKey('link_url', $link->check());
    }

    public function testHook_search() {
        $search = $this->obj->hook_search();

        $this->assertTrue(array_key_exists('search_fields', $search));
        $this->assertEquals(count($search), 9);
    }

    /**
     * GHSA-63pq-jm27-h4jf: a link in a project the user may not see can't be
     * opened, edited in place, moved out of the project or deleted. Before,
     * load() checked the project before reading it, and canEdit() checked only
     * the posted project.
     */
    public function testLinkInHiddenProjectIsRefused()
    {
        $row = array('link_id' => 5, 'link_project' => 7, 'link_task' => 0, 'link_url' => 'https://example.com/secret');
        $this->setPerms($this->obj, false);

        $this->mockDB->stageHash($row);
        $this->assertFalse($this->obj->load(5));
        $this->assertNull($this->obj->link_url);

        foreach (array(7, 0) as $project) {
            $this->post_data['link_id'] = 5;
            $this->post_data['link_project'] = $project;
            $this->obj->bind($this->post_data);
            $this->mockDB->stageHash($row);
            $this->assertFalse($this->obj->canEdit(), 'link_project ' . $project);
        }

        $this->mockDB->stageHash($row);
        $this->assertFalse($this->obj->canDelete());

        $this->setPerms($this->obj, true);
        $this->mockDB->stageHash($row);
        $this->mockDB->stageHash(array('link_project' => 7, 'link_task' => 0));
        $this->post_data['link_project'] = 7;
        $this->obj->bind($this->post_data);
        $this->assertTrue($this->obj->canEdit());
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
     * Runs $test with project 99871, its task 99875 and three links: a
     *   project link (99872), a task link (99873) and a category 2 link
     *   (99874).
     */
    private function withLinks(callable $test): void
    {
        $this->insertRow('projects', array('project_id' => 99871, 'project_company' => 1, 'project_owner' => 1,
            'project_name' => 'Link test project', 'project_active' => 1, 'project_status' => 3));
        $this->insertRow('tasks', array('task_id' => 99875, 'task_project' => 99871, 'task_parent' => 99875,
            'task_name' => 'Link test task', 'task_path_enumeration' => '99875'));
        foreach (array(99872 => array('Project plan', 0, 0), 99873 => array('Task notes', 99875, 0),
            99874 => array('Category link', 0, 2)) as $id => $link) {
            $this->insertRow('links', array('link_id' => $id, 'link_url' => 'https://example.com/' . ($id == 99872 ? 'plan' : $id),
                'link_project' => 99871, 'link_task' => $link[1], 'link_name' => $link[0], 'link_category' => $link[2],
                'link_owner' => 1));
        }
        try {
            $test();
        } finally {
            $this->deleteRows('links', 'link_project = 99871');
            $this->deleteRows('tasks', 'task_id = 99875');
            $this->deleteRows('projects', 'project_id = 99871');
        }
    }
}

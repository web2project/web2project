<?php
/**
 * Class for testing projects functionality
 *
 * PHP version 5
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @author     Trevor Morse <trevor.morse@gmail.com>
 * @category   CProjects
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 * @link       http://www.web2project.net
 */

class CProjectsTest extends CommonSetup
{
    protected function setUp(): void
    {
        parent::setUp();

        // Set before the object is made: it keeps the permissions it starts with.
        $GLOBALS['acl'] = new w2p_Mocks_Permissions();
        $this->obj = new CProject();
        $this->mockDB = new w2p_Mocks_Query();
$this->obj->overrideDatabase($this->mockDB);

        $this->post_data = array(
            'dosql' =>                      'do_project_aed',
            'project_id' =>                 0,
            'project_creator' =>            1,
            'project_contacts' =>           '',
            'project_name' =>               'New Project',
            'project_parent' =>             '',
            'project_owner' =>              1,
            'project_company' =>            1,
            'project_location' =>           '',
            'project_start_date' =>         '20090628',
            'project_end_date' =>           '20090728',
            'project_target_budget' =>      5,
            'project_actual_budget' =>      10,
            'project_scheduled_hours' =>    0,
            'project_worked_hours' =>       0,
            'project_task_count' =>         0,
            'project_url' =>                'project.example.org',
            'project_demo_url' =>           'projectdemo.example.org',
            'project_priority' =>           '-1',
            'project_short_name' =>         'nproject',
            'project_color_identifier' =>   'FFFFFF',
            'project_type' =>               0,
            'project_status' =>             0,
            'project_description' =>        'This is a project.',
            'email_project_owner' =>        1,
            'email_project_contacts' =>     1
        );
    }

    public function testObjectProperties()
    {
        // the worked-out arrays are covered by the next test
        $unset = array('budget', 'stored_departments', 'stored_contacts');
        parent::objectPropertiesTest('CProject', 31, $unset);
    }

    /**
     * budget, stored_departments and stored_contacts are declared (PHP 8.2
     * deprecates creating them on the fly) as arrays, which store() never
     * writes as columns, and a posted value can't replace them.
     */
    public function testWorkedOutPropertiesAreDeclaredArraysThatBindLeavesAlone()
    {
        $this->assertSame(array(), $this->obj->budget);
        $this->assertSame(array(), $this->obj->stored_departments);
        $this->assertSame(array(), $this->obj->stored_contacts);

        $this->post_data['budget'] = 'x';
        $this->post_data['stored_departments'] = 'y';
        $this->post_data['stored_contacts'] = 'z';
        $this->obj->bind($this->post_data);

        $this->assertSame(array(), $this->obj->budget);
        $this->assertSame(array(), $this->obj->stored_departments);
        $this->assertSame(array(), $this->obj->stored_contacts);
        $this->assertSame('New Project', $this->obj->project_name);
    }

    /**
     * Tests that the proper error message is returned when no name is passed.
     */
    public function testCreateProjectNoName()
    {
        unset($this->post_data['project_name']);
        $this->obj->bind($this->post_data);

        /**
         * Verify we got the proper error message
         */
        $this->assertFalse($this->obj->store());
        $this->assertArrayHasKey('project_name', $this->obj->getError());

        /**
         * Verify that project id was not set
         */
        $this->AssertEquals(0, $this->obj->project_id);
    }

    /**
     * Tests that the proper error message is returned when no company is passed.
     */
    public function testCreateProjectNoCompany()
    {
        unset($this->post_data['project_company']);
        $this->obj->bind($this->post_data);

        /**
         * Verify we got the proper error message
         */
        $this->assertFalse($this->obj->store());
        $this->assertArrayHasKey('project_company', $this->obj->getError());

        /**
         * Verify that project id was not set
         */
        $this->AssertEquals(0, $this->obj->project_id);
    }

    /**
     * Tests that the proper error message is returned when no priority is passed.
     */
    public function testCreateProjectNoPriority()
    {
        unset($this->post_data['project_priority']);
        $this->obj->bind($this->post_data);

        /**
         * Verify we didn't get this error message.
         */
        $this->assertTrue($this->obj->store());
        $this->assertArrayNotHasKey('project_priority', $this->obj->getError());

        /**
         * Verify that project id was not set
         */
        $this->assertGreaterThan(0, $this->obj->project_id);
    }

    /**
     * Tests that the proper error message is returned when no color identifier is passed.
     */
    public function testCreateProjectNoColorIdentifier()
    {
        unset($this->post_data['project_color_identifier']);
        $this->obj->bind($this->post_data);

        /**
         * Verify we got the proper error message
         */
        $this->assertFalse($this->obj->store());
        $this->assertArrayHasKey('project_color_identifier', $this->obj->getError());

        /**
         * Verify that project id was not set
         */
        $this->AssertEquals(0, $this->obj->project_id);
    }

    /**
     * The colour must be six hex digits; a leading # is dropped.
     */
    public function testProjectColorIdentifierMustBeHex()
    {
        foreach (array('"><b>', 'red', 'abc', '12345g') as $bad) {
            $this->post_data['project_color_identifier'] = $bad;
            $this->obj->bind($this->post_data);
            $this->assertFalse($this->obj->isValid(), $bad);
            $this->assertArrayHasKey('project_color_identifier', $this->obj->getError(), $bad);
            $this->obj->clearErrors();
        }

        $this->post_data['project_color_identifier'] = '#a1B2c3';
        $this->obj->bind($this->post_data);
        $this->obj->isValid();
        $this->assertArrayNotHasKey('project_color_identifier', $this->obj->getError());
        $this->assertEquals('a1B2c3', $this->obj->project_color_identifier);
    }

    /**
     * Tests that the proper error message is returned when no type is passed.
     */
    public function testCreateProjectNoType()
    {
        unset($this->post_data['project_type']);
        $this->obj->bind($this->post_data);

        /**
         * Verify we didn't get this error message.
         */
        $this->assertTrue($this->obj->store());
        $this->assertArrayNotHasKey('project_type', $this->obj->getError());

        /**
         * Verify that project id was not set
         */
        $this->assertGreaterThan(0, $this->obj->project_id);
    }

    /**
     * Tests that the proper error message is returned when no status is passed.
     */
    public function testCreateProjectNoStatus()
    {
        unset($this->post_data['project_status']);
        $this->obj->bind($this->post_data);

        /**
         * Verify we didn't get this error message.
         */
        $this->assertTrue($this->obj->store());
        $this->assertArrayNotHasKey('project_status', $this->obj->getError());

        /**
         * Verify that project id was not set
         */
        $this->assertGreaterThan(0, $this->obj->project_id);
    }

    /**
     * Tests that the proper error message is returned when no creator is passed.
     */
    public function testCreateProjectNoCreator()
    {
         unset($this->post_data['project_creator']);
        $this->obj->bind($this->post_data);

        /**
         * Verify we didn't get this error message.
         */
        $this->assertTrue($this->obj->store());
        $this->assertArrayNotHasKey('project_creator', $this->obj->getError());

        /**
         * Verify that project id was not set
         */
        $this->assertGreaterThan(0, $this->obj->project_id);
    }

    /**
     * Tests the proper creation of a project.
     */
    public function testStoreCreate()
    {
        $this->obj->bind($this->post_data);

        $results = $this->obj->store();
        $this->assertTrue($results);
        $this->assertEquals(1,                           $this->obj->project_id);
        /*
         *  These fields are all auto-generated in the CProject->store method.
         */
        $this->assertEquals(1,                           $this->obj->project_parent);
        $this->assertEquals(1,                           $this->obj->project_original_parent);
        $this->assertEquals(1,                           $this->obj->project_company);
        $this->assertNotNull($this->obj->project_created);
        $this->assertEquals($this->obj->project_created, $this->obj->project_updated);
        /*
         *  These fields are from the $_POST but are modified in the store().
         */
        $this->assertEquals('2009-06-28 00:00:00',       $this->obj->project_start_date);
        $this->assertEquals('2009-07-28 00:00:00',       $this->obj->project_end_date);
        /*
         *  These fields come from the $_POST data and should be pass throughs.
         */
        $this->assertEquals('New Project',               $this->obj->project_name);
        $this->assertEquals('nproject',                  $this->obj->project_short_name);
        $this->assertEquals(1,                           $this->obj->project_owner);
        $this->assertEquals('FFFFFF',                    $this->obj->project_color_identifier);
        $this->assertEquals('project.example.org',       $this->obj->project_url);
        $this->assertEquals('projectdemo.example.org',   $this->obj->project_demo_url);
        /*
         *  These fields are deprecated and should always be empty.
         */
        $this->assertEquals('',                          $this->obj->project_departments);
        $this->assertEquals(array(0 => ''),              $this->obj->project_contacts);
    }

    /**
     * Tests that the check function returns the proper error message when project_name is null.
     */
    public function testCheckNullName()
    {
        unset($this->post_data['project_name']);

        $this->obj->bind($this->post_data);
        $errorArray = $this->obj->check();
        $this->assertArrayHasKey('project_name', $errorArray);
    }

    /**
     * Tests that the check function returns the nothing when data is correct.
     */
    public function testCheck()
    {
        $this->obj->bind($this->post_data);
        $errorArray = $this->obj->check();
        $this->assertEquals(0, count($errorArray));
    }

    /**
     * Tests loading the Project object.
     */
    public function testLoad()
    {
        $this->obj->bind($this->post_data);
        $this->assertEquals($this->obj->project_created,    '');
        $this->assertEquals($this->obj->project_updated,    '');

        $result = $this->obj->store();
        $this->assertTrue($result);

        $item = new CProject();
        $item->overrideDatabase($this->mockDB);
        $this->post_data['link_id'] = $this->obj->project_id;
        $this->mockDB->stageHash($this->post_data);
        $item->load($this->obj->project_id);

        $this->assertEquals($this->obj->project_name,       $item->project_name);
        $this->assertNotEquals($this->obj->project_created, '');
        $this->assertNotEquals($this->obj->project_updated, '');
    }

    /**
     * Tests the update of a project.
     */
    public function testStoreUpdate()
    {
        $this->obj->bind($this->post_data);
        $result = $this->obj->store();
        $this->assertTrue($result);
        $original_id = $this->obj->project_id;

        $this->obj->project_name        = 'Updated Project';
        $this->obj->project_location    = 'Somewhere Updated';

        /*
         * This sleep() is used because we need at least a second to pass for the
         *   project_updated time to be different than the project_created earlier
         *   in this test.
         */
        sleep(1);
        $result = $this->obj->store();
        $this->assertTrue($result);
        $new_id = $this->obj->project_id;

        $this->assertEquals($original_id,                   $new_id);
        $this->assertEquals('Updated Project',              $this->obj->project_name);
        $this->assertEquals('Somewhere Updated',            $this->obj->project_location);
        $this->assertNotEquals($this->obj->project_created, $this->obj->project_updated);
    }

    /**
     * Tests deletion of a project.
     */
    public function testDelete()
    {
        $this->obj->bind($this->post_data);
        $result = $this->obj->store();
        $this->assertTrue($result);
        $original_id = $this->obj->project_id;
        $result = $this->obj->delete();

        $item = new CProject();
        $item->overrideDatabase($this->mockDB);
        $this->mockDB->stageHash(array('project_name' => '', 'project_url' => ''));
        $item->load($original_id);

        $this->assertTrue(is_a($item, 'CProject'));
        $this->assertEquals('',              $item->project_name);
        $this->assertEquals('',              $item->project_url);

        /*
         * TODO: Not sure on how to test the cascading deletes. They're handled
         *   in PHP, not in the database, so we need some assurance that they
         *   actually happen..
         */
    }

    /**
     * Importing from a project that doesn't exist is refused, and nothing
     *   is copied
     */
    public function testImportTasksFail()
    {
        $this->withProjects(function () {
            $project = new CProject();
            $project->load(99902);

            $this->assertSame(array('importTasks' => 'You may not import the tasks of that project'), $project->importTasks(999999));
            $this->assertSame(array('importTasks' => 'You may not import the tasks of that project'), $project->importTasks(0));
            $this->assertSame(array(), $this->taskNames(99902));
        });
    }

    /**
     * Importing copies the other project's tasks into this one
     */
    public function testImportTasks()
    {
        $this->withProjects(function () {
            $project = new CProject();
            $project->load(99902);

            $this->assertSame(array(), $project->importTasks(99901));
            $this->assertSame(array('Imported task one', 'Imported task two'), $this->taskNames(99902));
            $this->assertSame(array('Imported task one', 'Imported task two'), $this->taskNames(99901), 'the source keeps its tasks');
        });
    }
    /**
     * Tests checking allowed records with no permissions
     */
    public function testGetAllowedRecordsNoPermissions()
    {
        $allowed_records = $this->obj->getAllowedRecords(2);

        $this->assertEquals(0, count($allowed_records));
    }

    /**
     * Tests checking allowed records with where set
     */
    public function testGetAllowedRecordsWithWhere()
    {
        $this->mockDB->stageHashList(1, 'Test Project');

        $extra = array('where' => 'project_active = 1');
        $allowed_records = $this->obj->getAllowedRecords(1, 'projects.project_id,project_name', null, null, $extra);

        $this->assertEquals(1, count($allowed_records));
        $this->assertEquals('Test Project', $allowed_records[1]);
    }

    /**
     * The WHERE conditions for allowed companies, departments and projects
     */
    public function testGetAllowedSQL()
    {
        $project = $this->projectWith(array('companies' => array(array(1, 2), array()), 'departments' => array(array('0'), array()),
            'projects' => array(array('0'), array(7))));
        $this->assertSame(array('project_company IN (1,2)', 'pr.project_id NOT IN (7)'), $project->getAllowedSQL(1));

        $project = $this->projectWith(array('companies' => array(array('0'), array()), 'departments' => array(array('0'), array()),
            'projects' => array(array('0'), array())));
        $this->assertSame(array(), $project->getAllowedSQL(1), 'everything allowed: no conditions');

        $project = $this->projectWith(array('companies' => array(array(1), array()), 'departments' => array(array(3), array()),
            'projects' => array(array('0'), array())));
        $this->assertSame(array('project_company IN (1)', '(dept_id IN (3) OR dept_id IS NULL)'), $project->getAllowedSQL(1));
    }

    /**
     * The same rules added to a query: only allowed projects, of allowed
     *   companies, are listed
     */
    public function testSetAllowedSQL()
    {
        $this->withProjects(function () {
            $listed = function (CProject $project): array {
                $q = new w2p_Database_Query();
                $q->addTable('projects', 'pr');
                $q->addQuery('DISTINCT pr.project_id');
                $q->addWhere('pr.project_id IN (99901, 99902, 99903)');
                $q->addOrder('pr.project_id');
                $q = $project->setAllowedSQL(1, $q);

                return array_map('intval', $q->loadColumn());
            };

            $this->assertSame(array(99901, 99902, 99903), $listed($this->projectWith(array('companies' => array(array('0'), array()),
                'departments' => array(array('0'), array()), 'projects' => array(array('0'), array())))));
            $this->assertSame(array(99901, 99903), $listed($this->projectWith(array('companies' => array(array('0'), array()),
                'departments' => array(array('0'), array()), 'projects' => array(array('0'), array(99902))))));
            $this->assertSame(array(99901, 99902), $listed($this->projectWith(array('companies' => array(array(99900), array()),
                'departments' => array(array('0'), array()), 'projects' => array(array('0'), array())))));
        });
    }

    /**
     * Denied projects, and the projects of companies the user may not see
     */
    public function testGetDeniedRecords()
    {
        $this->withProjects(function () {
            $project = $this->projectWith(array('companies' => array(array(99900), array()),
                'departments' => array(array('0'), array()), 'projects' => array(array('0'), array(99901))));
            $denied = array_map('intval', $project->getDeniedRecords(1));

            $this->assertContains(99901, $denied, 'denied itself');
            $this->assertNotContains(99902, $denied);
            $this->assertContains(99903, $denied, 'of another company');

            // A department the user may not see denies its projects too,
            // even when their company is allowed.
            $this->insertRow('departments', array('dept_id' => 99909, 'dept_company' => 99900, 'dept_name' => 'Hidden', 'dept_parent' => 0, 'dept_owner' => 1));
            $this->insertRow('project_departments', array('project_id' => 99902, 'department_id' => 99909));
            try {
                $project = $this->projectWith(array('companies' => array(array('0'), array()),
                    'departments' => array(array('0'), array(99909)), 'projects' => array(array('0'), array())));
                $denied = array_map('intval', $project->getDeniedRecords(1));
                $this->assertContains(99902, $denied, 'in a denied department');
                $this->assertNotContains(99901, $denied, 'no department: the company decides');
            } finally {
                $this->deleteRows('project_departments', 'project_id = 99902');
                $this->deleteRows('departments', 'dept_id = 99909');
            }
        });
    }

    /**
     * Tests getting the most critical tasks with project loaded
     */
    public function testGetCriticalTasksNoArgs()
    {
        $this->mockDB->stageList(
                array('task_id' => 1, 'task_name' => 'Task',
                    'task_start_date' => '2009-07-05 00:00:00',
                    'task_end_date' => '2009-07-15 00:00:00',
                    'task_created' => '2009-07-05 15:43:00', 'task_updated' => '2009-07-05 15:43:00')
        );

        $this->obj->load(1);

        $critical_tasks = $this->obj->getCriticalTasks();

        $this->assertEquals(1,                      count($critical_tasks));
        $this->assertEquals(1,                      $critical_tasks[0]['task_id']);
        $this->assertEquals('Task',                 $critical_tasks[0]['task_name']);
        $this->assertEquals('2009-07-05 00:00:00',  $critical_tasks[0]['task_start_date']);
        $this->assertEquals('2009-07-15 00:00:00',  $critical_tasks[0]['task_end_date']);
        $this->assertEquals('2009-07-05 15:43:00',  $critical_tasks[0]['task_created']);
        $this->assertEquals('2009-07-05 15:43:00',  $critical_tasks[0]['task_updated']);
    }

    /**
     * Tests getting critical tasks with no project loaded and
     * project id passed as argument
     */
    public function testGetCriticalTasksProjectID()
    {
        $this->mockDB->stageList(
                array('task_id' => 1, 'task_name' => 'Task',
                    'task_start_date' => '2009-07-05 00:00:00',
                    'task_end_date' => '2009-07-15 00:00:00',
                    'task_created' => '2009-07-05 15:43:00', 'task_updated' => '2009-07-05 15:43:00')
        );

        $critical_tasks = $this->obj->getCriticalTasks(1);

        $this->assertEquals(1,                      count($critical_tasks));
        $this->assertEquals(1,                      $critical_tasks[0]['task_id']);
        $this->assertEquals('Task',                 $critical_tasks[0]['task_name']);
        $this->assertEquals('2009-07-05 00:00:00',  $critical_tasks[0]['task_start_date']);
        $this->assertEquals('2009-07-15 00:00:00',  $critical_tasks[0]['task_end_date']);
        $this->assertEquals('2009-07-05 15:43:00',  $critical_tasks[0]['task_created']);
        $this->assertEquals('2009-07-05 15:43:00',  $critical_tasks[0]['task_updated']);
    }

    /**
     * Tests getting critical tasks with no project loaded and
     * project id and limit passed as arguments
     */
    public function testGetCriticalTasksProjectIDAndLimit()
    {
        $this->mockDB->stageList(
                array('task_id' => 1, 'task_name' => 'Task',
                    'task_start_date' => '2009-07-05 00:00:00',
                    'task_end_date' => '2009-07-15 00:00:00',
                    'task_created' => '2009-07-05 15:43:00', 'task_updated' => '2009-07-05 15:43:00'));
        $this->mockDB->stageList(
                array('task_id' => 2, 'task_name' => 'Task 2',
                    'task_start_date' => '2009-07-06 00:00:00',
                    'task_end_date' => '2009-07-15 00:00:00',
                    'task_created' => '2009-07-08 15:43:00', 'task_updated' => '2009-07-08 15:43:00'));
        $critical_tasks = $this->obj->getCriticalTasks(1,2);

        $this->assertEquals(2,                      count($critical_tasks));
        $this->assertEquals(1,                      $critical_tasks[0]['task_id']);
        $this->assertEquals('Task',                 $critical_tasks[0]['task_name']);
        $this->assertEquals('2009-07-05 00:00:00',  $critical_tasks[0]['task_start_date']);
        $this->assertEquals('2009-07-15 00:00:00',  $critical_tasks[0]['task_end_date']);
        $this->assertEquals('2009-07-05 15:43:00',  $critical_tasks[0]['task_created']);
        $this->assertEquals('2009-07-05 15:43:00',  $critical_tasks[0]['task_updated']);

        $this->assertEquals('Task 2',               $critical_tasks[1]['task_name']);
        $this->assertEquals('2009-07-06 00:00:00',  $critical_tasks[1]['task_start_date']);
        $this->assertEquals('2009-07-15 00:00:00',  $critical_tasks[1]['task_end_date']);
        $this->assertEquals('2009-07-08 15:43:00',  $critical_tasks[1]['task_created']);
        $this->assertEquals('2009-07-08 15:43:00',  $critical_tasks[1]['task_updated']);
    }

    /**
     * Testing further functionality of store, specifically the contacts and
     * departments saving. The basic functionality is covered in the
     * create and update tests.
     */
    public function testStoreCreateContactsDepartments()
    {
        $this->post_data['project_departments'] = array(1,2);
        $this->post_data['project_contacts'] = array(3,4);
        $this->obj->bind($this->post_data);
        $result = $this->obj->store();

        $this->assertTrue($result);
        $this->assertEquals(1,                   $this->obj->project_id);
        /*
         * All of the rest of the fields are tested in the testStoreCreate and
         *   testStoreUpdate methods, so no need to retest here.
         */
        $this->assertEquals(2,                   count($this->obj->stored_departments));
        $this->assertTrue(isset($this->obj->stored_departments[1]));
        $this->assertTrue(isset($this->obj->stored_departments[2]));
        $this->assertEquals(2,                   count($this->obj->stored_contacts));
        $this->assertTrue(isset($this->obj->stored_contacts[3]));
        $this->assertTrue(isset($this->obj->stored_contacts[4]));
    }

    /**
     * The owner is e-mailed when a project is submitted or updated
     */
    public function testNotifyOwner()
    {
        $this->withProjects(function () {
            $GLOBALS['w2Pconfig']['mail_defer'] = true;
            $project = new CProject();
            $project->load(99901);

            $project->notifyOwner(false);
            $project->notifyOwner(true);

            $mails = $this->queuedMails();
            $this->assertCount(2, $mails);
            $this->assertStringEndsWith('Project submitted: Project test source', $mails[0]['Subject']);
            $this->assertStringEndsWith('Project updated: Project test source', $mails[1]['Subject']);
            $this->assertSame('w2p-unit-owner@example.com', $mails[0]['queuedRecipients']['to'][0][0]);
        });
    }

    /**
     * Each of the project's contacts is e-mailed
     */
    public function testNotifyContacts()
    {
        $this->withProjects(function () {
            $GLOBALS['w2Pconfig']['mail_defer'] = true;
            $this->insertRow('project_contacts', array('project_id' => 99901, 'contact_id' => 99907));
            $project = new CProject();
            $project->load(99901);

            $result = null;
            $notices = $this->captureNotices(function () use ($project, &$result) {
                $result = $project->notifyContacts(true);
            });
            $this->assertSame('', $result);
            // notifyContacts() still calls the deprecated getContacts()
            $this->assertCount(1, $notices);

            $mails = $this->queuedMails();
            $this->assertCount(1, $mails);
            $this->assertStringEndsWith('Project Updated: Project test source', trim($mails[0]['Subject']));
            $this->assertSame('w2p-unit-owner@example.com', $mails[0]['queuedRecipients']['to'][0][0]);
        });
    }

    /**
     * Tests getting allowed projects that are active.
     */
    public function testGetAllowedProjectsActiveOnly()
    {
        $this->mockDB->stageHashList(1,
                array('project_id' => 1, 'project_name' => 'Test Project',
                    'project_start_date' => '2009-07-05 00:00:00', 'project_end_date' => '2009-07-15 23:59:59'));
        $allowed_projects = $this->obj->getAllowedProjects(1);

        $this->assertEquals(1,                      count($allowed_projects));
        $this->assertEquals(1,                      $allowed_projects[1]['project_id']);
        $this->assertEquals('Test Project',         $allowed_projects[1]['project_name']);
        $this->assertEquals('2009-07-05 00:00:00',  $allowed_projects[1]['project_start_date']);
        $this->assertEquals('2009-07-15 23:59:59',  $allowed_projects[1]['project_end_date']);
    }

    /**
     * Tests getting allowed projects that are active or inactive.
     */
    public function testGetAllowedProjectsAll()
    {
        $this->mockDB->stageHashList(1,
                array('project_id' => 1, 'project_name' => 'Test Project',
                    'project_start_date' => '2009-07-05 00:00:00', 'project_end_date' => '2009-07-15 23:59:59'));
        $this->mockDB->stageHashList(2,
                array('project_id' => 2, 'project_name' => 'Test Project 2',
                    'project_start_date' => '2009-07-08 00:00:00', 'project_end_date' => '2009-07-18 23:59:59'));
        $this->mockDB->stageHashList(3,
                array('project_id' => 3, 'project_name' => 'Test Project 3',
                    'project_start_date' => '2009-07-08 00:00:00', 'project_end_date' => '2009-07-18 23:59:59'));
        $this->mockDB->stageHashList(4,
                array('project_id' => 4, 'project_name' => 'Test Project 4',
                    'project_start_date' => '2009-07-08 00:00:00', 'project_end_date' => '2009-07-18 23:59:59'));
        $allowed_projects = $this->obj->getAllowedProjects(1, false);

        $this->assertEquals(4,                      count($allowed_projects));
        $this->assertEquals(1,                      $allowed_projects[1]['project_id']);
        $this->assertEquals('Test Project',         $allowed_projects[1]['project_name']);
        $this->assertEquals('2009-07-05 00:00:00',  $allowed_projects[1]['project_start_date']);
        $this->assertEquals('2009-07-15 23:59:59',  $allowed_projects[1]['project_end_date']);
        $this->assertEquals(2,                      $allowed_projects[2]['project_id']);
        $this->assertEquals('Test Project 2',       $allowed_projects[2]['project_name']);
        $this->assertEquals('2009-07-08 00:00:00',  $allowed_projects[2]['project_start_date']);
        $this->assertEquals('2009-07-18 23:59:59',  $allowed_projects[2]['project_end_date']);
        $this->assertEquals(3,                      $allowed_projects[3]['project_id']);
        $this->assertEquals('Test Project 3',       $allowed_projects[3]['project_name']);
        $this->assertEquals('2009-07-08 00:00:00',  $allowed_projects[3]['project_start_date']);
        $this->assertEquals('2009-07-18 23:59:59',  $allowed_projects[3]['project_end_date']);
        $this->assertEquals(4,                      $allowed_projects[4]['project_id']);
        $this->assertEquals('Test Project 4',       $allowed_projects[4]['project_name']);
        $this->assertEquals('2009-07-08 00:00:00',  $allowed_projects[4]['project_start_date']);
        $this->assertEquals('2009-07-18 23:59:59',  $allowed_projects[4]['project_end_date']);
    }

    /**
     * Tests finding contacts of project that does have contact
     */
    public function testGetContacts()
    {
        $this->mockDB->stageHashList(1,
                array('contact_id' => 1, 'contact_first_name' => 'Admin',
                    'contact_last_name' => 'Person', 'contact_order_by' => '', 'dept_name' => ''));

        $this->obj->project_id = 1;
        $contacts = $this->obj->getContactList();

        $this->assertEquals(1,                      count($contacts));
        $this->assertEquals(1,                      $contacts[1]['contact_id']);
        $this->assertEquals('Admin',                $contacts[1]['contact_first_name']);
        $this->assertEquals('Person',               $contacts[1]['contact_last_name']);
        $this->assertEquals('',                     $contacts[1]['contact_order_by']);
        $this->assertEquals('',                     $contacts[1]['dept_name']);
    }

    /**
     * Test finding of departments of project
     */
    public function testGetDepartmentList()
    {
        $this->mockDB->stageHashList(1,
                array('dept_id' => 1, 'dept_name' => 'Department 1', 'dept_phone' => ''));
        $this->mockDB->stageHashList(2,
                array('dept_id' => 2, 'dept_name' => 'Department 2', 'dept_phone' => ''));

        $this->obj->project_id = 1;
        $departments = $this->obj->getDepartmentList();

        if ($this->_AppUI->isActiveModule('departments')) {
            $this->assertEquals(2,              count($departments));
            $this->assertEquals(1,              $departments[1]['dept_id']);
            $this->assertEquals('Department 1', $departments[1]['dept_name']);
            $this->assertEquals('',             $departments[1]['dept_phone']);
            $this->assertEquals(2,              $departments[2]['dept_id']);
            $this->assertEquals('Department 2', $departments[2]['dept_name']);
            $this->assertEquals('',             $departments[2]['dept_phone']);
        } else {
            // Departments module not enabled
            $this->assertNull($departments);
        }
    }

    /**
     * Tests finding of forums of project
     */
    public function testGetForums()
    {
        $this->mockDB->stageHashList(1,
                array('forum_id' => 1, 'forum_name' => 'Test Forum',
                    'forum_project' => 1, 'forum_owner' => 1,
                    'forum_message_count' => 1, 'forum_last_date' => '04-Aug-2009 17:03',
                    'project_id' => 1, 'project_name' => 'Test Project'));

        $this->obj->project_id = 1;
        $forums = $this->obj->getForumList();

        if ($this->_AppUI->isActiveModule('forums')) {
            $this->assertEquals(1,                  count($forums));
            $this->assertEquals(1,                  $forums[1]['forum_id']);
            $this->assertEquals(1,                  $forums[1]['forum_project']);
            $this->assertEquals(1,                  $forums[1]['forum_owner']);
            $this->assertEquals('Test Forum',       $forums[1]['forum_name']);
            $this->assertEquals(1,                  $forums[1]['forum_message_count']);
            $this->assertEquals('04-Aug-2009 17:03',$forums[1]['forum_last_date']);
            $this->assertEquals('Test Project',     $forums[1]['project_name']);
            $this->assertEquals(1,                  $forums[1]['project_id']);
        } else {
            // Forums module not enabled
            $this->assertNull($forums);
        }
    }

    /**
     * Tests finding if project id passed has children
     */
    public function testHasChildProjectsWithArg()
    {
        $this->mockDB->stageResult(3);
        $has_children = $this->obj->hasChildProjects(1);

        $this->assertEquals(3, $has_children);
    }

    /**
     * Tests finding if project has children if project is loaded and no argument passed
     */
    public function testHasChildProjects()
    {
        $this->mockDB->stageHash(array(
            'project_id' => 1, 'project_original_parent' => 1
        ));
        $this->mockDB->stageResult(3);

        $this->obj->load(1);
        $has_children = $this->obj->hasChildProjects();

        $this->assertEquals(3, $has_children);
    }

    /**
     * Tests finding if project has children if no project loaded and no argument passed
     */
    public function testHasChildProjectNoProjectID()
    {
        $this->mockDB->stageResult(0);
        $has_children = $this->obj->hasChildProjects();

        $this->assertEquals(0, $has_children);
    }

    /**
     * Tests getting task logs with no filters passed
     */
    public function testGetTaskLogsNoArgs()
    {
        $this->mockDB->stageList(
                array('task_log_id' => 1, 'task_log_task' => 1, 'task_log_description' => 'Task Log 1',
                    'user_username' => 'admin', 'real_name' => 'Admin Person'));
        $this->mockDB->stageList(
                array('task_log_id' => 2, 'task_log_task' => 1, 'task_log_description' => 'Task Log 2',
                    'user_username' => 'admin', 'real_name' => 'Admin Person'));
        $this->mockDB->stageList(
                array('task_log_id' => 3, 'task_log_task' => 2, 'task_log_description' => 'Task Log 3',
                    'user_username' => 'admin', 'real_name' => 'Admin Person'));
        $this->mockDB->stageList(
                array('task_log_id' => 4, 'task_log_task' => 2, 'task_log_description' => 'Task Log 4',
                    'user_username' => 'another_admin', 'real_name' => 'Contact Number 1'));

        $task_logs = $this->obj->getTaskLogs(null, 1);

        $this->assertEquals(4,                  count($task_logs));
        $this->assertEquals(1,                  $task_logs[0]['task_log_id']);
        $this->assertEquals(1,                  $task_logs[0]['task_log_task']);
        $this->assertEquals('Task Log 1',       $task_logs[0]['task_log_description']);
        $this->assertEquals('admin',            $task_logs[0]['user_username']);
        $this->assertEquals('Admin Person',     $task_logs[0]['real_name']);
        $this->assertEquals(2,                  $task_logs[1]['task_log_id']);
        $this->assertEquals(1,                  $task_logs[1]['task_log_task']);
        $this->assertEquals('Task Log 2',       $task_logs[1]['task_log_description']);
        $this->assertEquals('admin',            $task_logs[1]['user_username']);
        $this->assertEquals('Admin Person',     $task_logs[1]['real_name']);
        $this->assertEquals(3,                  $task_logs[2]['task_log_id']);
        $this->assertEquals(2,                  $task_logs[2]['task_log_task']);
        $this->assertEquals('Task Log 3',       $task_logs[2]['task_log_description']);
        $this->assertEquals('admin',            $task_logs[2]['user_username']);
        $this->assertEquals('Admin Person',     $task_logs[2]['real_name']);
        $this->assertEquals(4,                  $task_logs[3]['task_log_id']);
        $this->assertEquals(2,                  $task_logs[3]['task_log_task']);
        $this->assertEquals('Task Log 4',       $task_logs[3]['task_log_description']);
        $this->assertEquals('another_admin',    $task_logs[3]['user_username']);
        $this->assertEquals('Contact Number 1', $task_logs[3]['real_name']);
    }

    /**
     * Tests getting task logs with user id passed
     */
    public function testGetTaskLogsUserID()
    {
        $this->mockDB->stageList(
                array('task_log_id' => 4, 'task_log_task' => 2, 'task_log_description' => 'Task Log 4',
                    'user_username' => 'another_admin', 'real_name' => 'Contact Number 1'));
        $task_logs = $this->obj->getTaskLogs(null, 1, 2);

        $this->assertEquals(1,                  count($task_logs));
        $this->assertEquals(4,                  $task_logs[0]['task_log_id']);
        $this->assertEquals(2,                  $task_logs[0]['task_log_task']);
        $this->assertEquals('Task Log 4',       $task_logs[0]['task_log_description']);
        $this->assertEquals('another_admin',    $task_logs[0]['user_username']);
        $this->assertEquals('Contact Number 1', $task_logs[0]['real_name']);
    }

    /**
     * Tests getting task logs, hiding inactive
     */
    public function testGetTaskLogsHideInactive()
    {
        $this->mockDB->stageList(
                array('task_log_id' => 1, 'task_log_task' => 1, 'task_log_description' => 'Task Log 1',
                    'user_username' => 'admin', 'real_name' => 'Admin Person'));
        $this->mockDB->stageList(
                array('task_log_id' => 2, 'task_log_task' => 1, 'task_log_description' => 'Task Log 2',
                    'user_username' => 'admin', 'real_name' => 'Admin Person'));
        $task_logs = $this->obj->getTaskLogs(null, 1, 0, true);

        $this->assertEquals(2,                  count($task_logs));
        $this->assertEquals(1,                  $task_logs[0]['task_log_id']);
        $this->assertEquals(1,                  $task_logs[0]['task_log_task']);
        $this->assertEquals('Task Log 1',       $task_logs[0]['task_log_description']);
        $this->assertEquals('admin',            $task_logs[0]['user_username']);
        $this->assertEquals('Admin Person',     $task_logs[0]['real_name']);
        $this->assertEquals(2,                  $task_logs[1]['task_log_id']);
        $this->assertEquals(1,                  $task_logs[1]['task_log_task']);
        $this->assertEquals('Task Log 2',       $task_logs[1]['task_log_description']);
        $this->assertEquals('admin',            $task_logs[1]['user_username']);
        $this->assertEquals('Admin Person',     $task_logs[1]['real_name']);
    }

    /**
     * Tests getting task logs, hiding completed tasks
     */
    public function testGetTaskLogsHideComplete()
    {
        $this->mockDB->stageList(
                array('task_log_id' => 1, 'task_log_task' => 1, 'task_log_description' => 'Task Log 1',
                    'user_username' => 'admin', 'real_name' => 'Admin Person'));
        $this->mockDB->stageList(
                array('task_log_id' => 2, 'task_log_task' => 1, 'task_log_description' => 'Task Log 2',
                    'user_username' => 'admin', 'real_name' => 'Admin Person'));
        $task_logs = $this->obj->getTaskLogs(null, 1, 0, false, true);

        $this->assertEquals(2,                  count($task_logs));
        $this->assertEquals(1,                  $task_logs[0]['task_log_id']);
        $this->assertEquals(1,                  $task_logs[0]['task_log_task']);
        $this->assertEquals('Task Log 1',       $task_logs[0]['task_log_description']);
        $this->assertEquals('admin',            $task_logs[0]['user_username']);
        $this->assertEquals('Admin Person',     $task_logs[0]['real_name']);
        $this->assertEquals(2,                  $task_logs[1]['task_log_id']);
        $this->assertEquals(1,                  $task_logs[1]['task_log_task']);
        $this->assertEquals('Task Log 2',       $task_logs[1]['task_log_description']);
        $this->assertEquals('admin',            $task_logs[1]['user_username']);
        $this->assertEquals('Admin Person',     $task_logs[1]['real_name']);
    }

    /**
     * Tests getting task logs, hiding completed tasks
     */
    public function testGetTaskLogsWithCostCode()
    {
        $this->mockDB->stageList(
                array('task_log_id' => 4, 'task_log_task' => 2, 'task_log_description' => 'Task Log 4',
                    'user_username' => 'another_admin', 'real_name' => 'Contact Number 1'));
        $task_logs = $this->obj->getTaskLogs(null, 1, 0, false, false, 2);

        $this->assertEquals(1,                  count($task_logs));
        $this->assertEquals(4,                  $task_logs[0]['task_log_id']);
        $this->assertEquals(2,                  $task_logs[0]['task_log_task']);
        $this->assertEquals('Task Log 4',       $task_logs[0]['task_log_description']);
        $this->assertEquals('another_admin',    $task_logs[0]['user_username']);
        $this->assertEquals('Contact Number 1', $task_logs[0]['real_name']);
    }

    /**
     * The project list's data: the projects for the company filter, and the
     *   company and department picker it leaves in $buffer
     */
    public function testProjectsListData()
    {
        $this->withProjects(function () {
            global $buffer, $company_id, $department, $dept_ids, $orderby, $orderdir, $owner, $project_type;
            $saved = array($buffer, $company_id, $department, $dept_ids, $orderby, $orderdir, $owner, $project_type);
            list($company_id, $department, $dept_ids, $orderby, $orderdir, $owner, $project_type) =
                array(99900, null, array(), 'project_name', 'ASC', 0, -1);
            try {
                $projects = projects_list_data();

                $this->assertSame(array(99901, 99902), array_map('intval', array_column($projects, 'project_id')));
                $this->assertStringContainsString('Project test company', $buffer);
                $this->assertStringStartsWith('<select name="department"', $buffer);
            } finally {
                list($buffer, $company_id, $department, $dept_ids, $orderby, $orderdir, $owner, $project_type) = $saved;
            }
        });
    }

    /**
     * Tests getting projects from outside project class
     */
    public function testGetProjects()
    {
        $this->mockDB->stageHashList(1,
                array('project_id' => 1, 'project_name' => 'Test Project', 'project_parent' => 1));
        $this->mockDB->stageHashList(2,
                array('project_id' => 2, 'project_name' => 'Test Project 2', 'project_parent' => 1));
        $this->mockDB->stageHashList(3,
                array('project_id' => 3, 'project_name' => 'Test Project 3', 'project_parent' => 1));
        $this->mockDB->stageHashList(4,
                array('project_id' => 4, 'project_name' => 'Test Project 4', 'project_parent' => 1));
        $projects = $this->obj->getProjects();

        $this->assertEquals(4,                  count($projects));
        $this->assertEquals(1,                  $projects[1]['project_id']);
        $this->assertEquals('Test Project',     $projects[1]['project_name']);
        $this->assertEquals(1,                  $projects[1]['project_parent']);
        $this->assertEquals(2,                  $projects[2]['project_id']);
        $this->assertEquals('Test Project 2',   $projects[2]['project_name']);
        $this->assertEquals(1,                  $projects[2]['project_parent']);
        $this->assertEquals(3,                  $projects[3]['project_id']);
        $this->assertEquals('Test Project 3',   $projects[3]['project_name']);
        $this->assertEquals(1,                  $projects[3]['project_parent']);
        $this->assertEquals(4,                  $projects[4]['project_id']);
        $this->assertEquals('Test Project 4',   $projects[4]['project_name']);
        $this->assertEquals(1,                  $projects[4]['project_parent']);
    }

    /**
     * Tests find_proj_child with no level passed
     */
    public function testFindProjChildNoLevel()
    {
        $this->mockDB->stageList(
                array('project_id' => 1, 'project_name' => 'Test Project', 'project_parent' => 1));
        $this->mockDB->stageList(
                array('project_id' => 1, 'project_name' => 'Test Project', 'project_parent' => 1));
        $this->mockDB->stageList(
                array('project_id' => 2, 'project_name' => 'Test Project 2', 'project_parent' => 1));
        $this->mockDB->stageList(
                array('project_id' => 3, 'project_name' => 'Test Project 3', 'project_parent' => 1));
        $this->mockDB->stageList(
                array('project_id' => 4, 'project_name' => 'Test Project 4', 'project_parent' => 1));
        $st_projects = $this->mockDB->loadList();

        $this->obj->find_proj_child($st_projects, 1);

        $this->assertEquals(5,                  count($st_projects));
        $this->assertEquals(3,                  count($st_projects[0]));
        $this->assertEquals(3,                  count($st_projects[1]));
        $this->assertEquals(3,                  count($st_projects[2]));
        $this->assertEquals(3,                  count($st_projects[3]));
        $this->assertEquals(3,                  count($st_projects[4]));
        $this->assertEquals(1,                  $st_projects[0]['project_id']);
        $this->assertEquals('Test Project',     $st_projects[0]['project_name']);
        $this->assertEquals(1,                  $st_projects[0]['project_parent']);
        $this->assertEquals(1,                  $st_projects[1]['project_id']);
        $this->assertEquals('Test Project',     $st_projects[1]['project_name']);
        $this->assertEquals(1,                  $st_projects[1]['project_parent']);
        $this->assertEquals(2,                  $st_projects[2]['project_id']);
        $this->assertEquals('Test Project 2',   $st_projects[2]['project_name']);
        $this->assertEquals(1,                  $st_projects[2]['project_parent']);
        $this->assertEquals(3,                  $st_projects[3]['project_id']);
        $this->assertEquals('Test Project 3',   $st_projects[3]['project_name']);
        $this->assertEquals(1,                  $st_projects[3]['project_parent']);
        $this->assertEquals(4,                  $st_projects[4]['project_id']);
        $this->assertEquals('Test Project 4',   $st_projects[4]['project_name']);
        $this->assertEquals(1,                  $st_projects[4]['project_parent']);
    }

    /**
     * Test find_proj_child with passing in a level
     */
    public function testFindProjChildWithLevel()
    {
        global $st_projects_arr;
        $st_projects_arr = array();

        $this->mockDB->stageList(
                array('project_id' => 1, 'project_name' => 'Test Project', 'project_parent' => 1));
        $this->mockDB->stageList(
                array('project_id' => 1, 'project_name' => 'Test Project', 'project_parent' => 1));
        $this->mockDB->stageList(
                array('project_id' => 2, 'project_name' => 'Test Project 2', 'project_parent' => 1));
        $this->mockDB->stageList(
                array('project_id' => 3, 'project_name' => 'Test Project 3', 'project_parent' => 1));
        $this->mockDB->stageList(
                array('project_id' => 4, 'project_name' => 'Test Project 4', 'project_parent' => 1));
        $st_projects = $this->mockDB->loadList();

        $this->obj->find_proj_child($st_projects, 1, 2);

        $this->assertEquals(5,                  count($st_projects));
        $this->assertEquals(3,                  count($st_projects[0]));
        $this->assertEquals(3,                  count($st_projects[1]));
        $this->assertEquals(3,                  count($st_projects[2]));
        $this->assertEquals(3,                  count($st_projects[3]));
        $this->assertEquals(3,                  count($st_projects[4]));
        $this->assertEquals(1,                  $st_projects[0]['project_id']);
        $this->assertEquals('Test Project',     $st_projects[0]['project_name']);
        $this->assertEquals(1,                  $st_projects[0]['project_parent']);
        $this->assertEquals(1,                  $st_projects[1]['project_id']);
        $this->assertEquals('Test Project',     $st_projects[1]['project_name']);
        $this->assertEquals(1,                  $st_projects[1]['project_parent']);
        $this->assertEquals(2,                  $st_projects[2]['project_id']);
        $this->assertEquals('Test Project 2',   $st_projects[2]['project_name']);
        $this->assertEquals(1,                  $st_projects[2]['project_parent']);
        $this->assertEquals(3,                  $st_projects[3]['project_id']);
        $this->assertEquals('Test Project 3',   $st_projects[3]['project_name']);
        $this->assertEquals(1,                  $st_projects[3]['project_parent']);
        $this->assertEquals(4,                  $st_projects[4]['project_id']);
        $this->assertEquals('Test Project 4',   $st_projects[4]['project_name']);
        $this->assertEquals(1,                  $st_projects[4]['project_parent']);
    }

    /**
     * Tests getStructuredProjects passing no args
     */
    public function testGetStructedProjectsNoArgs()
    {
        $this->mockDB->stageList(
                array('project_id' => 1, 'project_name' => 'Test Project', 'project_parent' => 1));
        $this->mockDB->stageList(
                array('project_id' => 2, 'project_name' => 'Test Project 2', 'project_parent' => 1));
        $this->mockDB->stageList(
                array('project_id' => 3, 'project_name' => 'Test Project 3', 'project_parent' => 1));
        $this->mockDB->stageList(
                array('project_id' => 4, 'project_name' => 'Test Project 4', 'project_parent' => 1));
        $st_projects_arr = $this->obj->getStructuredProjects();

        $this->assertEquals(4,                  count($st_projects_arr));
        $this->assertEquals(3,                  count($st_projects_arr[0][0]));
        $this->assertEquals(3,                  count($st_projects_arr[1][0]));
        $this->assertEquals(3,                  count($st_projects_arr[2][0]));
        $this->assertEquals(1,                  $st_projects_arr[0][0]['project_id']);
        $this->assertEquals('Test Project',     $st_projects_arr[0][0]['project_name']);
        $this->assertEquals(1,                  $st_projects_arr[0][0]['project_parent']);
        $this->assertEquals(0,                  $st_projects_arr[0][1]);
        $this->assertEquals(2,                  $st_projects_arr[1][0]['project_id']);
        $this->assertEquals('Test Project 2',   $st_projects_arr[1][0]['project_name']);
        $this->assertEquals(1,                  $st_projects_arr[1][0]['project_parent']);
        $this->assertEquals(1,                  $st_projects_arr[1][1]);
        $this->assertEquals(3,                  $st_projects_arr[2][0]['project_id']);
        $this->assertEquals('Test Project 3',   $st_projects_arr[2][0]['project_name']);
        $this->assertEquals(1,                  $st_projects_arr[2][0]['project_parent']);
        $this->assertEquals(1,                  $st_projects_arr[2][1]);
        $this->assertEquals(4,                  $st_projects_arr[3][0]['project_id']);
        $this->assertEquals('Test Project 4',   $st_projects_arr[3][0]['project_name']);
        $this->assertEquals(1,                  $st_projects_arr[3][0]['project_parent']);
        $this->assertEquals(1,                  $st_projects_arr[3][1]);
    }

    /**
     * Test getting structured projects with a specific original project id
     */
    public function testGetStructuredProjectsOriginalProjectID()
    {
        $this->mockDB->stageList(
                array('project_id' => 1, 'project_name' => 'Test Project', 'project_parent' => 1));
        $this->mockDB->stageList(
                array('project_id' => 2, 'project_name' => 'Test Project 2', 'project_parent' => 1));
        $this->mockDB->stageList(
                array('project_id' => 3, 'project_name' => 'Test Project 3', 'project_parent' => 1));
        $this->mockDB->stageList(
                array('project_id' => 4, 'project_name' => 'Test Project 4', 'project_parent' => 1));
        $st_projects_arr = $this->obj->getStructuredProjects(1);

        $this->assertEquals(4,                  count($st_projects_arr));
        $this->assertEquals(3,                  count($st_projects_arr[0][0]));
        $this->assertEquals(3,                  count($st_projects_arr[1][0]));
        $this->assertEquals(3,                  count($st_projects_arr[2][0]));
        $this->assertEquals(3,                  count($st_projects_arr[3][0]));
        $this->assertEquals(1,                  $st_projects_arr[0][0]['project_id']);
        $this->assertEquals('Test Project',     $st_projects_arr[0][0]['project_name']);
        $this->assertEquals(1,                  $st_projects_arr[0][0]['project_parent']);
        $this->assertEquals(0,                  $st_projects_arr[0][1]);
        $this->assertEquals(2,                  $st_projects_arr[1][0]['project_id']);
        $this->assertEquals('Test Project 2',   $st_projects_arr[1][0]['project_name']);
        $this->assertEquals(1,                  $st_projects_arr[1][0]['project_parent']);
        $this->assertEquals(1,                  $st_projects_arr[1][1]);
        $this->assertEquals(3,                  $st_projects_arr[2][0]['project_id']);
        $this->assertEquals('Test Project 3',   $st_projects_arr[2][0]['project_name']);
        $this->assertEquals(1,                  $st_projects_arr[2][0]['project_parent']);
        $this->assertEquals(1,                  $st_projects_arr[2][1]);
        $this->assertEquals(4,                  $st_projects_arr[3][0]['project_id']);
        $this->assertEquals('Test Project 4',   $st_projects_arr[3][0]['project_name']);
        $this->assertEquals(1,                  $st_projects_arr[3][0]['project_parent']);
        $this->assertEquals(1,                  $st_projects_arr[3][1]);
    }

    /**
     * Tests getting structured projects when passing a project status
     *
     * TODO: If this test is run
     */
    public function testGetStructuredProjectsProjectStatus()
    {
        $this->mockDB->stageList(
                array('project_id' => 1, 'project_name' => 'Test Project',
                    'project_parent' => 1));

        $this->obj->project_original_parent = 0;
        $this->obj->project_status = 0;
        $st_projects_arr = $this->obj->getStructuredProjects();

        $this->assertEquals(1,              count($st_projects_arr));
        $this->assertEquals(3,              count($st_projects_arr[0][0]));
        $this->assertEquals(1,              $st_projects_arr[0][0]['project_id']);
        $this->assertEquals('Test Project', $st_projects_arr[0][0]['project_name']);
        $this->assertEquals(1,              $st_projects_arr[0][0]['project_parent']);
        $this->assertEquals(0,              $st_projects_arr[0][1]);
    }

    /**
     * Tests getting structured projects that are active
     */
    public function testGetStructedProjectsActiveOnly()
    {
        $this->mockDB->stageList(
                array('project_id' => 1, 'project_name' => 'Test Project',
                    'project_parent' => 1));

        $this->obj->project_original_parent = 0;
        $this->obj->project_status = -1;
        $result = $this->obj->getStructuredProjects(true);

        $this->assertEquals(1,              count($result));
        $this->assertEquals(3,              count($result[0][0]));
        $this->assertEquals(1,              $result[0][0]['project_id']);
        $this->assertEquals('Test Project', $result[0][0]['project_name']);
        $this->assertEquals(1,              $result[0][0]['project_parent']);
    }

    /**
     * Tests getting index of project in an array
     */
    public function testGetProjectIndex()
    {
        $array = array(
            0 => array('project_id' => 1),
            1 => array('project_id' => 2),
            2 => array('project_id' => 3)
        );

        $project_index = getProjectIndex($array, 2);

        $this->assertEquals(1, $project_index);
    }

    /**
     * GHSA-fwr6-hjff-cvfp: tasks are imported only from a project that exists
     * and that the user may see.
     */
    public function testCanImportTasksFrom()
    {
        $this->setPerms($this->obj, true);
        $this->mockDB->stageResult(7);
        $this->assertTrue($this->obj->canImportTasksFrom(7));

        $this->setPerms($this->obj, false);
        $this->assertFalse($this->obj->canImportTasksFrom(7));

        $this->setPerms($this->obj, true);
        $this->mockDB->stageResult(null);
        $this->assertFalse($this->obj->canImportTasksFrom(7));
        $this->assertFalse($this->obj->canImportTasksFrom(0));
    }

    public function testImportTasksFromHiddenProjectIsRefused()
    {
        $this->setPerms($this->obj, false);
        $this->mockDB->stageResult(7);
        $result = $this->obj->importTasks(7);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('importTasks', $result);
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

    /*
     * The actual finish the project view, Project Designer and the project
     * report show: the critical task's end, marked late after the planned
     * end (#602: the report showed "-" because nothing set it).
     */
    public function testActualFinishIsTheLastTasksEnd()
    {
        $this->obj->project_id = 1;
        $this->obj->project_end_date = '2009-07-10 00:00:00';
        $this->mockDB->stageList(array('task_id' => 4, 'task_end_date' => '2009-07-15 17:00:00'));

        $finish = $this->obj->getActualFinish();
        $this->assertSame(4, (int) $finish['criticalTasks'][0]['task_id']);
        $this->assertInstanceOf('w2p_Utilities_Date', $finish['actual_end_date']);
        $this->assertSame('2009-07-15', $finish['actual_end_date']->format('%Y-%m-%d'));
        $this->assertSame('class="w2p-late"', $finish['style']);

        $this->obj->project_end_date = '2009-07-31 00:00:00';
        $this->mockDB->stageList(array('task_id' => 4, 'task_end_date' => '2009-07-15 17:00:00'));
        $this->assertSame('', $this->obj->getActualFinish()['style'], 'ends before the planned end');
    }

    public function testAProjectWithNoDatedTasksHasNoActualFinish()
    {
        $this->obj->project_id = 1;
        $this->obj->project_end_date = '2009-07-10 00:00:00';

        $finish = $this->obj->getActualFinish();
        $this->assertNull($finish['actual_end_date']);
        $this->assertSame('', $finish['style']);
    }

    /**
     * Runs $test with company 99900 and its projects 99901 (two tasks) and
     *   99902 (none), project 99903 of company 1, and an owner (user 99908,
     *   contact 99907, w2p-unit-owner@example.com) for 99901.
     */
    private function withProjects(callable $test): void
    {
        $this->insertRow('companies', array('company_id' => 99900, 'company_name' => 'Project test company'));
        $this->insertRow('contacts', array('contact_id' => 99907, 'contact_first_name' => 'Owen', 'contact_last_name' => 'Owner',
            'contact_display_name' => 'Owen Owner', 'contact_email' => 'w2p-unit-owner@example.com', 'contact_owner' => 1,
            'contact_private' => 0, 'contact_company' => 99900, 'contact_department' => 0));
        $this->insertRow('users', array('user_id' => 99908, 'user_contact' => 99907, 'user_username' => 'w2p_unit_owner',
            'user_password' => '', 'user_type' => 0, 'user_signature' => ''));
        foreach (array(99901 => array(99900, 'Project test source', 99908), 99902 => array(99900, 'Project test target', 1),
            99903 => array(1, 'Project test other company', 1)) as $id => $p) {
            $this->insertRow('projects', array('project_id' => $id, 'project_company' => $p[0], 'project_owner' => $p[2],
                'project_name' => $p[1], 'project_active' => 1, 'project_status' => 3,
                'project_start_date' => '2031-06-02 09:00:00', 'project_end_date' => '2031-06-30 17:00:00'));
        }
        foreach (array(99911 => 'Imported task one', 99912 => 'Imported task two') as $id => $name) {
            $this->insertRow('tasks', array('task_id' => $id, 'task_project' => 99901, 'task_parent' => $id, 'task_name' => $name,
                'task_path_enumeration' => (string) $id, 'task_owner' => 1, 'task_start_date' => '2031-06-02 09:00:00',
                'task_end_date' => '2031-06-03 17:00:00', 'task_duration' => 1, 'task_duration_type' => 24));
        }
        try {
            $test();
        } finally {
            $this->deleteRows('event_queue', "queue_module = 'w2p_Utilities_Mail'");
            $this->deleteRows('project_contacts', 'project_id IN (99901, 99902, 99903)');
            $this->deleteRows('tasks', 'task_project IN (99901, 99902, 99903)');
            $this->deleteRows('projects', 'project_id IN (99901, 99902, 99903)');
            $this->deleteRows('users', 'user_id = 99908');
            $this->deleteRows('contacts', 'contact_id = 99907');
            $this->deleteRows('companies', 'company_id = 99900');
        }
    }

    /**
     * The names of a project's tasks, sorted.
     *
     * @return list<string>
     */
    private function taskNames(int $projectId): array
    {
        $q = new w2p_Database_Query();
        $q->addTable('tasks');
        $q->addQuery('task_name');
        $q->addWhere('task_project = ' . $projectId);
        $q->addOrder('task_name');

        return array_map('strval', $q->loadColumn());
    }

    /**
     * The queued mails, oldest first, as the queue stores them.
     *
     * @return list<array<string, mixed>>
     */
    private function queuedMails(): array
    {
        $q = new w2p_Database_Query();
        $q->addTable('event_queue');
        $q->addQuery('queue_data');
        $q->addWhere("queue_module = 'w2p_Utilities_Mail'");
        $q->addOrder('queue_id');

        return array_map(function ($data) {
            return (array) w2p_System_EventQueue::unserializeArgs($data);
        }, $q->loadColumn());
    }

    /**
     * A project, with permissions that allow and deny these items, per
     *   module: module => array(allowed, denied).
     *
     * @param array<string, array{0: list<int|string>, 1: list<int|string>}> $items
     */
    private function projectWith(array $items): CProject
    {
        // CProject makes its company and department objects as it goes, and
        // they take the global permissions; CommonSetup puts them back.
        $GLOBALS['acl'] = new CProjectsTest_Permissions($items);

        return new CProject();
    }
}

/**
 * Permissions that allow and deny the items they are given, per module.
 */
class CProjectsTest_Permissions extends w2p_Mocks_Permissions
{
    /** @var array<string, array{0: list<int|string>, 1: list<int|string>}> */
    private array $items;

    /**
     * @param array<string, array{0: list<int|string>, 1: list<int|string>}> $items
     */
    public function __construct(array $items)
    {
        $this->items = $items;
    }

    /**
     * @return list<int|string>
     */
    public function &getAllowedItems($module, $uid = null)
    {
        $allowed = isset($this->items[$module]) ? $this->items[$module][0] : array('0');

        return $allowed;
    }

    /**
     * @return list<int|string>
     */
    public function &getDeniedItems($module, $uid = null)
    {
        $denied = isset($this->items[$module]) ? $this->items[$module][1] : array();

        return $denied;
    }
}

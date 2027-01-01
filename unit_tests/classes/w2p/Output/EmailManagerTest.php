<?php
/**
 * Class for testing w2p_Output_EmailManager functionality
 *
 * PHP version 5
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @author     Keith Casey <contrib@caseysoftware.com>
 * @category   EmailManager
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 * @link       http://www.web2project.net
 */

class w2p_Output_EmailManagerTest extends CommonSetup
{
    protected $manager = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->manager = new w2p_Output_EmailManager($this->_AppUI);
    }

    public function testGetEventNotify()
    {
        $event = new CEvent();
        $event->event_name = 'Something Cool';
        $event->event_id = -1;
        $event->event_start_datetime = '2010-01-03 12:45:02';
        $event->event_end_datetime = '2010-02-03 12:45:02';
        $event->event_type = 1;
        $event->event_description = 'This will be a great event.';

        $target_body  = "Event:\tSomething Cool\nURL:\t" . W2P_BASE_URL . "/index.php?m=events&a=view&event_id=-1\n";
        $target_body .= "Starts:\t03/Jan/2010 12:45 pm GMT/UTC\nEnds:\t03/Feb/2010 12:45 pm GMT/UTC\n";
        $target_body .= "Type:\tAppointment\nAttendees:\t\n\nThis will be a great event.\n";
//todo: format dates

        $actual_body = $this->manager->getEventNotify($event, false, array());

        $this->assertEquals($target_body, $actual_body);
    }

    public function testGetFileUpdateNotify()
    {
        $this->_AppUI->user_display_name = 'Admin Person';
        $file = new CFile();
        $file->file_name = 'autoexec.bat';
        $file->_message = 'updated';

        $target_body  = "\n\nFile autoexec.bat was updated by Admin Person";

        $actual_body  = $this->manager->getFileUpdateNotify($this->_AppUI, $file);

        $this->assertEquals($target_body, $actual_body);
    }

    public function testGetForumWatchEmail()
    {
        $target_body  = "forumEmailBody\n\nForum: name1\nSubject: Title\nMessage From: name2\n\n";
        $target_body .= W2P_BASE_URL . "/index.php?m=forums&a=view&forum_id=-1\n\nMy Body";

        $message = new CForum_Message();
        $message->message_title = 'Title';
        $message->message_body = 'My Body';
        $message->message_forum = -1;

        $actual_body  = $this->manager->getForumWatchEmail($message, 'name1', 'name2');

        $this->assertEquals($target_body, $actual_body);
    }

    public function testGetFileNotify()
    {
        $this->_AppUI->user_display_name = 'Admin Person';
        $file = new CFile();
        $file->file_id = 1;
        $file->file_name = 'autoexec.bat';
        $file->file_description = "Some Description";
        $file->_message = 'updated';
        $project = new CProject();
        $project->project_name = 'My Project';
        $project->project_id = -1;
        $file->_project = $project;

        $target_body  = "Project: My Project\nURL:     " . W2P_BASE_URL . "/index.php?m=projects&a=view&project_id=-1\n\n";
        $target_body .= "File autoexec.bat was updated by Admin Person\nURL:     " . W2P_BASE_URL . "/fileviewer.php?file_id=1\n\n";
        $target_body .= "Description:\nSome Description";

        $actual_body  = $this->manager->getFileNotify($file);

        $this->assertEquals($target_body, $actual_body);
    }

    /**
     * The check read the manager's own (never set) _message, so a deleted
     * file's email still linked to it and quoted its description.
     */
    public function testGetFileNotifyLeavesOutTheLinkForADeletedFile()
    {
        $this->_AppUI->user_display_name = 'Admin Person';
        $file = new CFile();
        $file->file_id = 1;
        $file->file_name = 'autoexec.bat';
        $file->file_description = "Some Description";
        $file->_message = 'deleted';
        $project = new CProject();
        $project->project_name = 'My Project';
        $project->project_id = -1;
        $file->_project = $project;

        $body = $this->manager->getFileNotify($file);

        $this->assertStringEndsWith("File autoexec.bat was deleted by Admin Person", $body);
        $this->assertStringNotContainsString('fileviewer.php', $body);
        $this->assertStringNotContainsString('Some Description', $body);
    }

    public function testGetTaskNotify()
    {
        $task = new CTask();
        $task->task_id = -1;
        $task->task_name = 'My Task';
        $task->task_priority = 1;
        $task->task_percent_complete = 50;
        $task->task_start_date = '2010-01-30 12:30:30';
        $task->task_end_date   = '2011-02-02 12:45:15';
        $task->task_description = 'one two three';

        $target_body  = "Project:\tProject Name\n";
        $target_body .= "Task:\t\tMy Task\n";
        $target_body .= "Priority:\t1\n";
        $target_body .= "Progress:\t50%\n";
        $target_body .= "Start Date:\t30/Jan/2010 06:30 am CST\n";
        $target_body .= "Finish Date:\t02/Feb/2011 06:45 am CST\n";
        $target_body .= "URL:\t\t" . W2P_BASE_URL . "/index.php?m=tasks&a=view&task_id=-1\n\n";
        $target_body .= "Description: \none two three\n\n";
        $target_body .= "Owner:\nAdmin Person, admin@example.com";

        // CTask::notify() always selects these; no creator email leaves out the Creator lines.
        $user = array('creator_name' => '', 'creator_email' => '', 'owner_name' => 'Admin Person', 'owner_email' => 'admin@example.com');
        $actual_body  = $this->manager->getTaskNotify($task, $user, 'Project Name');

        $this->assertEquals($target_body, $actual_body);
    }

    /**
     * The comment from the task form ends the notice. notify() took it but
     * never passed it on, and getTaskNotify() checked a $comment it never had.
     */
    public function testGetTaskNotifyEndsWithTheComment()
    {
        $task = new CTask();
        $task->task_id = -1;
        $task->task_name = 'My Task';
        $task->task_start_date = '2010-01-30 12:30:30';
        $task->task_end_date   = '2011-02-02 12:45:15';

        $user = array('assignee_id' => 0, 'creator_email' => '', 'owner_name' => 'Owner Person', 'owner_email' => 'owner@example.com');

        $body = $this->manager->getTaskNotify($task, $user, 'Project Name', 'Please check the dates.');
        $this->assertStringEndsWith("Owner Person, owner@example.com\n\nPlease check the dates.", $body);

        $body = $this->manager->getTaskNotify($task, $user, 'Project Name', '');
        $this->assertStringEndsWith("Owner Person, owner@example.com", $body);
    }

    public function testGetTaskNotifyOwner()
    {
        $task = new CTask();
        $task->task_name = 'Task Name';
        $task->task_id = -1;
        $task->task_description = 'something cool';
        $task->task_percent_complete = 45;

        $target_body  = "Project:     \n";
        $target_body .= "Task:         Task Name\n";
        $target_body .= "URL:         " . W2P_BASE_URL . "/index.php?m=tasks&a=view&task_id=-1\n\n";
        $target_body .= "Task Description:\nsomething cool\n";
        $target_body .= "Creator: Admin Person\n\n";
        $target_body .= "Progress: 45%\n\n";
        $target_body .= "Summary: \n\n";
        $target_body .= "";

        $actual_body = $this->manager->getTaskNotifyOwner($task);

        $this->assertEquals($target_body, $actual_body);
    }

    public function testGetTaskRemind()
    {
        $contacts = array(array('contact_name' => 'Admin Person', 'contact_email' => 'admin@web2project.net'));
        $task = new CTask();
        $task->task_id = -1;
        $task->task_name = 'Task Name';
        $task->task_description = 'description';

        $target_body  = "Task Due: one\nProject: two\nTask: Task Name\nStart Date: START-TIME\nFinish Date: END-TIME\n";
        $target_body .= "URL: " . W2P_BASE_URL . "/index.php?m=tasks&a=view&task_id=-1&reminded=1\n\n";
        $target_body .= "Resources:\nAdmin Person <admin@web2project.net>\nDescription:\ndescription\n";

        $actual_body = $this->manager->getTaskRemind($task, 'one', 'two', $contacts);

        $this->assertEquals($target_body, $actual_body);
    }

    public function testGetTaskEmailLog()
    {
        $task = new CTask();
        $task->task_id = -1;
        $task->task_parent = -1;
        $task->task_name = 'Task Name';
        $task->task_type = 1;
        $task_log = new CTask_Log();
        $task_log->task_log_hours = 2.0;
        $task_log->task_log_name = 'Something cool';

        $target_body  = "Project: \nTask: Task Name\nTask Type:Administrative\n";
        $target_body .= "URL: " . W2P_BASE_URL . "/index.php?m=tasks&a=view&task_id=-1\n\n";
        $target_body .= "------------------------\n\nUser: \nHours: 2\nSummary: Something cool\n\n\n--\n";

        $actual_body = $this->manager->getTaskEmailLog($task, $task_log);

        $this->assertEquals($target_body, $actual_body);
    }

    public function testGetProjectNotify()
    {
        $project = new CProject();
        $project->project_name = 'Project Name';
        $project->project_description = 'something interesting';
        $project->project_id = -1;

        $target_body = "Project: Project Name has been Created\n";
        $target_body .= "You can view the Project by clicking:\n";
        $target_body .= "URL:     " . W2P_BASE_URL . "/index.php?m=projects&a=view&project_id=-1\n\n";
        $target_body .= "(You are receiving this message because you are affiliated with this Project)\n\n";
        $target_body .= "Description:\n something interesting \n\n";
        $target_body .= "Creator: Admin Person";

        $actual_body = $this->manager->getProjectNotify($project, false);

        $this->assertEquals($target_body, $actual_body);
    }

    /**
     * Project notices are sent when a project is created or updated, never
     * on delete; the "was deleted" lines read a $_message CProject doesn't
     * have, with a warning each time.
     */
    public function testGetProjectNotifyRaisesNoWarning()
    {
        $project = new CProject();
        $project->project_name = 'Project Name';
        $project->project_id = -1;

        $warnings = array();
        set_error_handler(function ($errno, $errstr) use (&$warnings) {
            $warnings[] = $errstr;
            return true;
        });
        try {
            $body = $this->manager->getProjectNotify($project, true);
        } finally {
            restore_error_handler();
        }

        $this->assertSame(array(), $warnings);
        $this->assertStringContainsString('has been Updated', $body);
    }

    public function testGetNotifyNewUser()
    {
        $target_body  = "Dear Keith Casey,\n\n";
        $target_body .= "Congratulations! Your account has been activated by the administrator.\n";
        $target_body .= "Please use the login information provided earlier.\n\n";
        $target_body .= "You may login at the following URL: " . W2P_BASE_URL . "\n\n";
        $target_body .= "If you have any difficulties or questions, please ask the administrator for help.\n";
        $target_body .= "Assuring you the best of our attention at all time.\n\n";
        $target_body .= "Our Warmest Regards,\n\nThe Support Staff.\n\n****PLEASE KEEP THIS EMAIL FOR YOUR RECORDS****";

        $actual_body = $this->manager->getNotifyNewUser('Keith Casey');

        $this->assertEquals($target_body, $actual_body);
    }

    public function testNotifyHR()
    {
        $target_body  = "A new user has signed up on web2Project Development. Please go through the user details below:\n";
        $target_body .= "Name: Keith Casey\nUsername: caseysoftware\nEmail: test@test.com\n\n";
        $target_body .= "You may check this account at the following URL: ";
        $target_body .= W2P_BASE_URL . "/index.php?m=users&a=view&user_id=-1\n\n";
        $target_body .= "Thank you very much.\n\nThe web2Project Development Taskforce.\n\n";
        $target_body .= "****PLEASE KEEP THIS EMAIL FOR YOUR RECORDS****";

        $actual_body = $this->manager->notifyHR("Keith Casey", "caseysoftware", "test@test.com", -1);

        $this->assertEquals($target_body, $actual_body);
    }

    public function testNotifyNewExternalUser()
    {
        $target_body  = "You have signed up for a new account on web2Project Development.\n\n";
        $target_body .= "Once the administrator approves your request, you will receive an email with confirmation.\n";
        $target_body .= "Your login information is below for your own record:\n\n";
        $target_body .= "Username: admin\nPassword: the one you chose when you signed up\n\n";
        $target_body .= "You may login at the following URL: " . W2P_BASE_URL . "\n\nThank you very much.\n\n";
        $target_body .= "The web2Project Development Support Staff.\n\n";
        $target_body .= "****PLEASE KEEP THIS EMAIL FOR YOUR RECORDS****";

        $actual_body = $this->manager->notifyNewExternalUser('admin', 'password');

        $this->assertEquals($target_body, $actual_body);
    }

    public function testNotifyNewUserCredentials()
    {
        $target_body  = "Admin,\n\nAn access account has been created for you in our web2Project project management system.\n\n";
        $target_body .= "You can access it here at " . W2P_BASE_URL . "\n\n";
        $target_body .= "Your username is: admin2\nYour password is: password\n\n";
        $target_body .= "This account will allow you to see and interact with projects. If you have any questions please contact us.";

        $actual_body = $this->manager->notifyNewUserCredentials('Admin', 'admin2', 'password');

        $this->assertEquals($target_body, $actual_body);
    }

    public function testNotifyPasswordReset()
    {
        $target_body  = "The user account admin has this email associated with it.\n";
        $target_body .= "A web user from " . W2P_BASE_URL ." has just requested that a new password be sent.\n\n";
        $target_body .= "Your New Password is: password If you didn't ask for this, don't worry. You are seeing this message, not them. If this was an error just login with your new password and then change your password to what you would like it to be.";

        $actual_body = $this->manager->notifyPasswordReset('admin', 'password');

        $this->assertEquals($target_body, $actual_body);
    }

    public function testNotifyPasswordResetLinkHasTheLinkAndNoPassword()
    {
        $link = W2P_BASE_URL . '/index.php?resetpass=1&token=' . str_repeat('c', 64);
        $body = $this->manager->notifyPasswordResetLink('admin', $link, 60);

        $this->assertStringContainsString(' admin (' . W2P_BASE_URL . ')', $body);
        $this->assertStringContainsString("\n" . $link . "\n", $body);
        $this->assertStringContainsString('60 minutes', $body);
        $this->assertStringContainsString('Your password has not been changed.', $body);
    }

    /**
     * load() returns true or false, so reading a name straight off it (as
     *   these emails did) always gave an empty name.
     */
    public function testTaskEmailsNameTheProjectAndTheParentTask()
    {
        $q = new w2p_Database_Query();
        $project = array('project_name' => 'Email Test Project', 'project_company' => 1,
            'project_owner' => 1, 'project_status' => 0);
        $projectId = (int) $q->insertArray('projects', $project);
        $q->clear();
        $parent = array('task_name' => 'Email Test Parent', 'task_project' => $projectId,
            'task_owner' => 1, 'task_access' => 0, 'task_path_enumeration' => '');
        $parentId = (int) $q->insertArray('tasks', $parent);
        $q->clear();

        // The allow-all mock, so the emails' own load()s can read the rows.
        //   CommonSetup::tearDown() puts the real permissions back.
        $GLOBALS['acl'] = new w2p_Mocks_Permissions();

        try {
            $this->assertGreaterThan(0, $projectId);
            $this->assertGreaterThan(0, $parentId);

            $task = new CTask();
            $task->task_id = $parentId + 1000;
            $task->task_parent = $parentId;
            $task->task_project = $projectId;
            $task->task_name = 'Task Name';
            $task->task_type = 1;
            $log = new CTask_Log();
            $log->task_log_hours = 1;

            $body = $this->manager->getTaskEmailLog($task, $log);
            $this->assertStringContainsString("Project: Email Test Project\n", $body);
            $this->assertStringContainsString("Parent Task: Email Test Parent\n", $body);

            $body = $this->manager->getTaskRemind($task, 'one', '', array());
            $this->assertStringContainsString("Project: Email Test Project\n", $body);
        } finally {
            $q->setDelete('tasks');
            $q->addWhere('task_id = ' . $parentId);
            $q->exec();
            $q->clear();
            $q->setDelete('projects');
            $q->addWhere('project_id = ' . $projectId);
            $q->exec();
        }
    }
}
<?php
/**
 * isValid() errors are readable, translated messages, keyed by the field
 * (the column) they are about, so a form can highlight the field.
 *
 * @package    web2project
 * @subpackage unit_tests
 */
class w2p_Core_ValidationMessagesTest extends CommonSetup
{
    /**
     * Calls the protected fieldError().
     */
    protected function callFieldError($object, ...$args)
    {
        $method = new ReflectionMethod($object, 'fieldError');
        $method->setAccessible(true);

        return $method->invoke($object, ...$args);
    }

    public function testFieldErrorIsKeyedByTheFieldAndTranslated()
    {
        $company = new CCompany();
        $this->callFieldError($company, 'company_name', 'fieldRequired', 'Name');
        $this->callFieldError($company, 'company_email', 'fieldInvalid', 'Email');

        $this->assertSame(array(
            'company_name' => 'Name is required.',
            'company_email' => "Email has a value that isn't valid.",
        ), $company->getError());
    }

    public function testFieldErrorWithoutALabel()
    {
        $company = new CCompany();
        $this->callFieldError($company, 'start_after_end', 'startAfterEnd');

        $this->assertSame(array('start_after_end' => 'The start date is after the end date.'), $company->getError());
    }

    public function testCompany()
    {
        $company = new CCompany();
        $company->company_name = ' ';

        $this->assertFalse($company->isValid());
        $this->assertSame(array('company_name' => 'Name is required.'), $company->getError());
    }

    public function testProject()
    {
        $project = new CProject();
        $project->project_name = '';
        $project->project_company = 0;
        $project->project_color_identifier = '';
        $this->assertFalse($project->isValid());
        $this->assertSame(array(
            'project_name' => 'Name is required.',
            'project_company' => 'Company is required.',
            'project_color_identifier' => 'Color Identifier is required.',
        ), $project->getError());

        $project = new CProject();
        $project->project_name = 'P';
        $project->project_company = 1;
        $project->project_color_identifier = 'red';
        $this->assertFalse($project->isValid());
        $this->assertSame(array(
            'project_color_identifier' => 'Color Identifier must be a six-digit hex colour, such as 00FF00.',
        ), $project->getError());
    }

    public function testUser()
    {
        $user = new CUser();
        $user->user_username = 'admin';
        $user->user_password = '';
        $this->assertFalse($user->isValid());
        $this->assertSame(array(
            'user_password' => 'Password is required.',
            'user_username' => 'A user with this username already exists',
        ), $user->getError());

        $user = new CUser();
        $user->user_username = ' ';
        $user->user_password = 'secret';
        $this->assertFalse($user->isValid());
        $this->assertSame(array('user_username' => 'Login Name is required.'), $user->getError());
    }

    public function testTask()
    {
        $GLOBALS['w2Pconfig']['check_task_dates'] = true;

        $task = new CTask();
        $task->task_name = '';
        $task->task_project = 0;
        $task->task_start_date = '';
        $task->task_end_date = '';
        $this->assertFalse($task->isValid());
        $this->assertSame(array(
            'task_name' => 'Name is required.',
            'task_project' => 'Project is required.',
            'task_start_date' => 'Start Date is required.',
            'task_end_date' => 'Finish Date is required.',
        ), $task->getError());

        $task = new CTask();
        $task->task_name = 'T';
        $task->task_project = 1;
        $task->task_start_date = '2026-02-01 09:00:00';
        $task->task_end_date = '2026-01-01 17:00:00';
        $this->assertFalse($task->isValid());
        $this->assertSame(array('task_end_date' => 'The start date is after the end date.'), $task->getError());
    }

    /**
     * The start/finish comparison checked an undefined $errorArray, so it
     *   ran even when a date was missing and added "The start date is after
     *   the end date." to "Finish Date is required.".
     */
    public function testTaskWithoutAFinishDateOnlySaysItIsRequired()
    {
        $GLOBALS['w2Pconfig']['check_task_dates'] = true;

        $task = new CTask();
        $task->task_name = 'T';
        $task->task_project = 1;
        $task->task_start_date = '2026-01-01 09:00:00';
        $task->task_end_date = '';

        $this->assertFalse($task->isValid());
        $this->assertSame(array('task_end_date' => 'Finish Date is required.'), $task->getError());
    }

    public function testTaskLog()
    {
        $log = new CTask_Log();
        $log->task_log_task = 0;
        $log->task_log_name = ' ';

        $this->assertFalse($log->isValid());
        $this->assertSame(array(
            'task_log_task' => 'Task is required.',
            'task_log_name' => 'Summary is required.',
        ), $log->getError());
    }

    public function testForum()
    {
        $forum = new CForum();
        $forum->forum_name = '';

        $this->assertFalse($forum->isValid());
        $this->assertSame(array('forum_name' => 'Name is required.'), $forum->getError());
    }

    public function testForumMessage()
    {
        $message = new CForum_Message();
        $message->message_forum = 0;
        $message->message_title = '';
        $message->message_body = ' ';

        $this->assertFalse($message->isValid());
        $this->assertSame(array(
            'message_forum' => 'Forum is required.',
            'message_title' => 'Subject is required.',
            'message_body' => 'Message is required.',
        ), $message->getError());
    }

    public function testFile()
    {
        $file = new CFile();
        $file->file_id = 0;
        $file->file_real_filename = '';
        $file->file_name = '';
        $file->file_size = '';
        $file->file_type = '';
        $this->assertFalse($file->isValid());
        $this->assertSame(array(
            'file_real_filename' => 'File is required.',
            'file_name' => 'File Name is required.',
            'file_size' => 'Size is required.',
            'file_type' => 'Type is required.',
        ), $file->getError());

        $file = new CFile();
        $file->file_id = 3;
        $file->file_real_filename = '../config.php';
        $this->assertFalse($file->isValid());
        $this->assertSame(array('file_real_filename' => "File has a value that isn't valid."), $file->getError());
    }

    public function testFolder()
    {
        $folder = new CFile_Folder();
        $folder->file_folder_id = 5;
        $folder->file_folder_parent = 5;
        $folder->file_folder_name = '';

        $this->assertFalse($folder->isValid());
        $this->assertSame(array(
            'file_folder_name' => 'Folder Name is required.',
            'file_folder_parent' => "A folder can't be moved into itself or one of its subfolders.",
        ), $folder->getError());
    }

    public function testEvent()
    {
        $event = new CEvent();
        $event->event_start_datetime = '2026-02-01 09:00:00';
        $event->event_end_datetime = '2026-01-01 09:00:00';

        $this->assertFalse($event->isValid());
        $this->assertSame(array('event_end_datetime' => 'The start date is after the end date.'), $event->getError());
    }

    public function testContact()
    {
        $contact = new CContact();
        $contact->contact_first_name = '';
        $contact->contact_display_name = '';
        $contact->contact_email = 'not an address';

        $this->assertFalse($contact->isValid());
        $this->assertSame(array(
            'contact_first_name' => 'First Name is required.',
            'contact_display_name' => 'Display Name is required.',
            'contact_email' => "Email has a value that isn't valid.",
        ), $contact->getError());
    }

    /**
     * canCreate() keyed an existing email as canCreate; it is the email field.
     */
    public function testContactWithAnEmailInUse()
    {
        $contact = new CContact();
        $contact->overrideDatabase($this->mockDB);
        $this->mockDB->stageHashList(4, array('contact_id' => 4, 'contact_email' => 'pat@example.com'));
        $contact->contact_email = 'pat@example.com';

        $this->assertFalse($contact->canCreate());
        $this->assertSame('conflict', $contact->getFailure());
        $this->assertSame(array('contact_email' => 'A contact with this email address already exists'), $contact->getError());
    }

    public function testDepartment()
    {
        $dept = new CDepartment();
        $dept->dept_id = 3;
        $dept->dept_parent = 3;
        $dept->dept_company = 0;
        $dept->dept_name = '';

        $this->assertFalse($dept->isValid());
        $this->assertSame(array(
            'dept_company' => 'Company is required.',
            'dept_name' => 'Department is required.',
            'dept_parent' => "A department can't be its own parent.",
        ), $dept->getError());
    }

    public function testResource()
    {
        $resource = new CResource();
        $resource->resource_name = '';
        $resource->resource_key = '';

        $this->assertFalse($resource->isValid());
        $this->assertSame(array(
            'resource_name' => 'Resource Name is required.',
            'resource_key' => 'Resource Identifier is required.',
        ), $resource->getError());
    }

    public function testLink()
    {
        $link = new CLink();
        $link->link_name = '';
        $link->link_url = '';
        $this->assertFalse($link->isValid());
        $this->assertSame(array(
            'link_name' => 'Link Name is required.',
            'link_url' => 'URL is required.',
        ), $link->getError());

        $link = new CLink();
        $link->link_name = 'L';
        $link->link_url = 'javascript:alert(1)';
        $this->assertFalse($link->isValid());
        $this->assertSame(array(
            'link_url' => 'URL must start with http://, https://, ftp:// or mailto:.',
        ), $link->getError());
    }

    public function testSystemValue()
    {
        $sysval = new CSystem_SysVal();
        $sysval->sysval_key_id = 0;
        $sysval->sysval_title = '';

        $this->assertFalse($sysval->isValid());
        $this->assertSame(array(
            'sysval_key_id' => 'Key Type is required.',
            'sysval_title' => 'Title is required.',
        ), $sysval->getError());
    }

    public function testBillingCode()
    {
        $bcode = new CSystem_Bcode();
        $bcode->overrideDatabase($this->mockDB);
        $this->mockDB->stageResult(7);
        $bcode->billingcode_name = 'Design';
        $bcode->billingcode_company = 1;

        $this->assertFalse($bcode->isValid());
        $this->assertSame(array('billingcode_name' => 'Billing Code is already in use.'), $bcode->getError());
    }

    public function testBudget()
    {
        $budget = new CSystem_Budget();
        $budget->budget_amount = '';

        $this->assertFalse($budget->isValid());
        $this->assertSame(array('budget_amount' => 'Amount must be greater than zero.'), $budget->getError());
    }
}

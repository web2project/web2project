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
            'user_exists' => 'A user with this username already exists',
        ), $user->getError());

        $user = new CUser();
        $user->user_username = ' ';
        $user->user_password = 'secret';
        $this->assertFalse($user->isValid());
        $this->assertSame(array('user_username' => 'Login Name is required.'), $user->getError());
    }
}

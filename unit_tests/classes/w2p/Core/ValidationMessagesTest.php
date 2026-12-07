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
}

<?php
/**
 * Class for testing w2p_Output_Email_Template functionality
 *
 * PHP version 5
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @author     Keith Casey <contrib@caseysoftware.com>
 * @category   EmailTemplate
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 * @link       http://www.web2project.net
 */

class w2p_Output_Email_TemplateTest extends CommonSetup
{
    protected $template = null;
    protected function setUp(): void
    {
        parent::setUp();

        $this->template = new w2p_Output_Email_Template();
    }

    public function testRender()
    {
        $object = new stdClass();
        $object->task_name = 'A task name';
        $object->company_id = '12345';
        $object->project_name = 'My Project';

        $raw_template = "My task is named task_name but my project is named project_name. By the way, they're owned by company_id.";
        $target_output = "My task is named A task name but my project is named My Project. By the way, they're owned by 12345.";

        $actual_output = $this->template->render($raw_template, $object);

        $this->assertEquals($target_output, $actual_output);
    }

    /**
     * The fields can come as an array (EmailManager adds names the object
     * doesn't have). Arrays and objects have no text to put in, and null is
     * an empty string.
     */
    public function testRenderTakesAnArrayAndSkipsValuesWithoutText()
    {
        $fields = array(
            'file_name'         => 'autoexec.bat',
            'file_description'  => null,
            'budget'            => array(1 => 5),
            '_project'          => new stdClass(),
            'user_display_name' => 'Admin Person',
        );

        $output = $this->template->render('file_name [file_description] budget _project by user_display_name', $fields);

        $this->assertSame('autoexec.bat [] budget _project by Admin Person', $output);
    }
}
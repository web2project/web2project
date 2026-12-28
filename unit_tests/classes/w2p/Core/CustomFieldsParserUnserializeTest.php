<?php
/**
 * Custom field data is read back without creating objects: an object in it
 *   can only come from an attack.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

class CustomFieldsParserUnserializeProbe
{
    public static int $wakeups = 0;

    public function __wakeup()
    {
        self::$wakeups++;
    }
}

class CustomFieldsParserUnserializeTest extends CommonSetup
{
    protected function tearDown(): void
    {
        $this->deleteRows('tasks', 'task_id = 99941');
        parent::tearDown();
    }

    private function taskWithCustom(string $custom): void
    {
        $this->insertRow('tasks', array('task_id' => 99941, 'task_name' => 'Custom', 'task_parent' => 99941,
            'task_project' => 1, 'task_owner' => 1, 'task_path_enumeration' => '99941', 'task_custom' => $custom));
    }

    public function testAnObjectIsNotCreated()
    {
        CustomFieldsParserUnserializeProbe::$wakeups = 0;
        $this->taskWithCustom(serialize(array('a' => new CustomFieldsParserUnserializeProbe(), 'b' => 'text')));

        $parser = new w2p_Core_CustomFieldsParser('TaskCustomFields', 99941);
        $data = $parser->previous_data;
        $this->assertSame(0, CustomFieldsParserUnserializeProbe::$wakeups);
        $this->assertInstanceOf(__PHP_Incomplete_Class::class, $data['a']);
        $this->assertSame('text', $data['b']);
    }

    public function testArraysComeBackAsTheyWere()
    {
        $this->taskWithCustom(serialize(array('a' => '1', 'b' => array('x', 'y'))));
        $parser = new w2p_Core_CustomFieldsParser('TaskCustomFields', 99941);
        $this->assertSame(array('a' => '1', 'b' => array('x', 'y')), $parser->previous_data);
    }

    public function testAFieldConfigWithAnObjectGivesNoObject()
    {
        CustomFieldsParserUnserializeProbe::$wakeups = 0;
        $parser = new w2p_Core_CustomFieldsParser('TaskCustomFields');
        $parser->fields_array = array(7 => serialize(array('type' => 'text', 'name' => 'Seven', 'options' => '',
            'selects' => '', 'record_type' => '', 'probe' => new CustomFieldsParserUnserializeProbe())));
        $this->assertStringContainsString('custom_tr_7', $parser->parseEditField(7));
        $this->assertSame(0, CustomFieldsParserUnserializeProbe::$wakeups);
    }
}

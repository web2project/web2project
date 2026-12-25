<?php
/**
 * Properties a class keeps between its own steps (a delete's hooks, an
 * upload's checks, a lookup cache) are declared, so PHP 8.2+ logs no
 * "Creation of dynamic property" deprecation. They are protected, so
 * insertObject() and updateObject() never see them.
 *
 * @package    web2project
 * @subpackage unit_tests
 */

class w2p_Core_WorkingPropertiesTest extends CommonSetup
{
    public static function workingProperties(): array
    {
        return array(
            'task being deleted: its project' => array('CTask', '_project_id'),
            'log being deleted: its task'     => array('CTask_Log', '_task_id'),
            'uploaded module: file name'      => array('w2p_System_Module', 'filename'),
            'uploaded module: type'           => array('w2p_System_Module', 'filetype'),
            'uploaded module: size'           => array('w2p_System_Module', 'filesize'),
            'custom fields: visible keys'     => array('w2p_Core_CustomFieldsParser', 'visible_keys'),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('workingProperties')]
    public function testDeclaredAndProtected($class, $property)
    {
        $reflection = new ReflectionClass($class);
        $this->assertTrue($reflection->hasProperty($property), "$class::\$$property is declared");
        $this->assertTrue($reflection->getProperty($property)->isProtected(), "$class::\$$property is protected");
    }

    /**
     * Runs $callback and returns the deprecations it raised.
     */
    private function deprecations(callable $callback)
    {
        $raised = array();
        set_error_handler(function ($errno, $errstr) use (&$raised) {
            $raised[] = $errstr;
            return true;
        }, E_DEPRECATED);
        try {
            $callback();
        } finally {
            restore_error_handler();
        }

        return $raised;
    }

    public function testModuleUploadChecksRaiseNoDeprecation()
    {
        $module = new w2p_System_Module();
        $result = null;
        $raised = $this->deprecations(function () use ($module, &$result) {
            $result = $module->deploy(array('tmp_name' => '/tmp/none.txt', 'type' => 'text/plain', 'size' => 10));
        });

        $this->assertSame(array(), $raised);
        $this->assertArrayHasKey('bad_type', $result);
    }

    public function testCustomFieldKeysRaiseNoDeprecation()
    {
        $parser = new w2p_Core_CustomFieldsParser('TaskCustomFields');
        $parser->fields_array = array(
            'a' => serialize(array('record_type' => '')),
            'b' => serialize(array('record_type' => 'Other')),
        );
        $keys = null;
        $raised = $this->deprecations(function () use ($parser, &$keys) {
            $keys = $parser->_getVisibleKeysForType('Other');
            $parser->_getVisibleKeysForType('Other');
        });

        $this->assertSame(array(), $raised);
        $this->assertSame(array('a', 'b'), $keys);
        $this->assertSame(array('a'), $parser->_getVisibleKeysForType('Task'));
    }
}

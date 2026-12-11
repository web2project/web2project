<?php
/**
 * w2p_Core_CustomOptionList: the options of a select-list custom field.
 *
 * @package    web2project
 * @subpackage unit_tests
 */

class w2p_Core_CustomOptionListTest extends CommonSetup
{
    /**
     * A record with no value saved for the field yet (''), or whose option
     * was deleted, shows no text instead of warning.
     */
    public function testItemAtIndexWithNoSuchOption()
    {
        $list = new w2p_Core_CustomOptionList(1);
        $list->setOptions(array(1 => 'Red', 2 => 'Blue'));

        $this->assertSame('Blue', $list->itemAtIndex(2));
        $this->assertSame('Blue', $list->itemAtIndex('2'));
        $this->assertSame('', $list->itemAtIndex(''));
        $this->assertSame('', $list->itemAtIndex(null));
        $this->assertSame('', $list->itemAtIndex(9));
    }

    public function testTextAreaViewWithNoValue()
    {
        $field = new w2p_Core_CustomFieldTextArea(2, 'projarea', 2, 'Project notes', '', 1);
        $this->assertStringContainsString('Project notes', $field->getHTML('view'));
    }
}

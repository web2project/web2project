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

    const FIELD = 99751;

    protected function tearDown(): void
    {
        $q = new w2p_Database_Query();
        $q->setDelete('custom_fields_lists');
        $q->addWhere('field_id = ' . self::FIELD);
        $q->exec();
        parent::tearDown();
    }

    /**
     * store() says whether it worked and gives each option its new id.
     */
    public function testStoreReturnsTrueAndTheNewIds(): void
    {
        $list = new w2p_Core_CustomOptionList(self::FIELD);
        $list->options = array('Red', 'Blue');

        $this->assertTrue($list->store());
        $options = $list->getOptions();
        $this->assertIsArray($options);
        $ids = array_map('intval', array_keys($options));
        $this->assertCount(2, $ids);
        $this->assertSame($ids[1], $list->list_option_id);
        $this->assertSame($ids[0] + 1, $ids[1]);

        $loaded = new w2p_Core_CustomOptionList(self::FIELD);
        $loaded->load();
        $this->assertSame(array($ids[1] => 'Blue', $ids[0] => 'Red'), $loaded->getOptions());
    }

    public function testDeleteReturnsTrue(): void
    {
        $list = new w2p_Core_CustomOptionList(self::FIELD);
        $list->options = array('Green');
        $this->assertTrue($list->store());

        $this->assertTrue($list->delete());
        $loaded = new w2p_Core_CustomOptionList(self::FIELD);
        $loaded->load();
        $this->assertSame(array(), $loaded->getOptions());
    }

    /**
     * The field id is used as a number, whatever the caller passes.
     */
    public function testLoadUsesTheFieldIdAsANumber(): void
    {
        $list = new w2p_Core_CustomOptionList(self::FIELD);
        $list->options = array('Only this field');
        $this->assertTrue($list->store());

        $loaded = new w2p_Core_CustomOptionList(self::FIELD . ' OR 1=1');
        $loaded->load();
        $options = $loaded->getOptions();
        $this->assertIsArray($options);
        $this->assertSame(array('Only this field'), array_values($options));
    }
}

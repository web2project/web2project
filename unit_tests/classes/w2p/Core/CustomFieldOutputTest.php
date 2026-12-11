<?php
/**
 * Custom field values are saved as typed, so every field type escapes them
 * where it prints them, on the edit form and on the view page.
 *
 * @package    web2project
 * @subpackage unit_tests
 */

class w2p_Core_CustomFieldOutputTest extends CommonSetup
{
    const PAYLOAD = '"><b id="x">x</b><script>alert(1)</script>\'';

    public static function fieldTypes()
    {
        return array(
            'text'      => array('w2p_Core_CustomFieldText'),
            'text area' => array('w2p_Core_CustomFieldTextArea'),
            'web link'  => array('w2p_Core_CustomFieldWeblink'),
            'email'     => array('w2p_Core_CustomFieldEmail'),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('fieldTypes')]
    public function testValuesAreEscaped($class)
    {
        $field = new $class(7, 'cfield', 1, 'A field', '', 1);
        $field->setValue(self::PAYLOAD);

        foreach (array('edit', 'view') as $mode) {
            $html = $field->getHTML($mode);
            $this->assertStringNotContainsString('<b id="x">', $html, $mode);
            $this->assertStringNotContainsString('<script>', $html, $mode);
            $this->assertStringNotContainsString('"><', $html, $mode);
        }
        $this->assertStringContainsString('&lt;script&gt;', $field->getHTML('edit'));
    }

    public function testTextKeepsOrdinaryValues()
    {
        $field = new w2p_Core_CustomFieldText(7, 'cfield', 1, 'A field', '', 1);
        $field->setValue('R&D, "Phase 2"');

        $this->assertStringContainsString('value="R&amp;D, &quot;Phase 2&quot;"', $field->getHTML('edit'));
        $this->assertStringContainsString('R&amp;D, &quot;Phase 2&quot;', $field->getHTML('view'));
    }

    public function testTextAreaKeepsLineBreaks()
    {
        $field = new w2p_Core_CustomFieldTextArea(7, 'cfield', 1, 'A field', '', 1);
        $field->setValue("one\n<two>");

        $this->assertStringContainsString("one<br />\n&lt;two&gt;", $field->getHTML('view'));
    }

    /**
     * A web link only links http, https, ftp and mailto addresses.
     */
    public function testWeblinkLinksOnlySafeAddresses()
    {
        $field = new w2p_Core_CustomFieldWeblink(7, 'cfield', 1, 'A field', '', 1);

        $field->setValue('https://example.org/?a=1&b=2');
        $this->assertStringContainsString('<a href="https://example.org/?a=1&amp;b=2"', $field->getHTML('view'));

        $field->setValue('javascript:alert(1)');
        $view = $field->getHTML('view');
        $this->assertStringNotContainsString('<a ', $view);
        $this->assertStringContainsString('javascript:alert(1)', $view);
    }

    public function testSelectOptionsAreEscaped()
    {
        $list = new w2p_Core_CustomOptionList(1);
        $list->setOptions(array(3 => 'R&D <b>', 4 => 'Ops'));

        $html = $list->getHTML('cfield', 3, 'cfield_7');
        $this->assertStringContainsString('<option value="3" selected="selected" >R&amp;D &lt;b&gt;</option>', $html);
    }
}

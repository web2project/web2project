<?php
/**
 * Every add/edit form has a Cancel button (FormHelper::addCancelButton()),
 *   so every language's common strings, which load on every page, have it.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

class CancelTranslationTest extends CommonSetup
{
    public function testEveryLanguageHasCancel()
    {
        $locales = glob(W2P_BASE_DIR . '/locales/*/common.inc');
        $this->assertNotEmpty($locales);
        foreach ($locales as $file) {
            $strings = eval('return array(' . file_get_contents($file) . ');');
            $language = basename(dirname($file));
            if ('en' === $language) {
                $this->assertContains('Cancel', $strings, $language);
            } else {
                $this->assertArrayHasKey('Cancel', $strings, $language);
                $this->assertNotSame('', trim($strings['Cancel']), $language);
            }
        }
    }
}

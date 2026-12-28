<?php
/**
 * Downloads name the file so that every client can read the name: an ASCII
 *   copy in filename, the exact name in filename*.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

class AttachmentDispositionTest extends CommonSetup
{
    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function names(): array
    {
        return array(
            'plain' => array('plan.pdf', 'attachment; filename="plan.pdf"; filename*=UTF-8\'\'plan.pdf'),
            'a quote and a backslash' => array('Bob"s \\ plan.pdf',
                'attachment; filename="Bob_s _ plan.pdf"; filename*=UTF-8\'\'Bob%22s%20%5C%20plan.pdf'),
            'accents' => array("R\u{e9}sum\u{e9} \u{dc}ber.docx",
                'attachment; filename="R_sum_ _ber.docx"; filename*=UTF-8\'\'R%C3%A9sum%C3%A9%20%C3%9Cber.docx'),
            'a line break' => array("a\r\nb.txt", 'attachment; filename="a__b.txt"; filename*=UTF-8\'\'a%0D%0Ab.txt'),
            'not UTF-8' => array("caf\xe9.txt", 'attachment; filename="caf_.txt"; filename*=UTF-8\'\'caf%E9.txt'),
            'percent and semicolon' => array('100% done; ok.pdf',
                'attachment; filename="100% done; ok.pdf"; filename*=UTF-8\'\'100%25%20done%3B%20ok.pdf'),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('names')]
    public function testTheName(string $name, string $expected): void
    {
        $this->assertSame($expected, w2PattachmentDisposition($name));
    }
}

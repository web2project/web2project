<?php
/**
 * Checks what w2p_Database_Query does with unusual arguments (see
 *   QueryArguments/cases.php) against the recording in
 *   QueryArguments/expected.json. QueryBehaviourTest covers ordinary use
 *   against a real database; this covers the values callers shouldn't pass
 *   but might: numbers as strings, quotes, arrays, objects, missing keys.
 *
 * To make a new recording (only when the behaviour is meant to change):
 *   W2P_QA_RECORD=1 ../vendor/bin/phpunit classes/w2p/Database/QueryArgumentsTest.php
 * or, to write it somewhere else for comparing, W2P_QA_RECORD=/path/to/file.json
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

require_once __DIR__ . '/QueryArguments/cases.php';

class w2p_Database_QueryArgumentsTest extends CommonSetup
{
    const EXPECTED = __DIR__ . '/QueryArguments/expected.json';

    private static $expected = null;
    private static $recorded = array();

    public static function caseNames()
    {
        $names = array();
        foreach (array_keys(w2p_QueryArguments_Cases::all()) as $name) {
            $names[$name] = array($name);
        }

        return $names;
    }

    private static function recording()
    {
        return '' !== (string) getenv('W2P_QA_RECORD');
    }

    /**
     * @dataProvider caseNames
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('caseNames')]
    public function testArguments($name)
    {
        $cases = w2p_QueryArguments_Cases::all();
        list($method, $args) = $cases[$name];
        $observed = json_decode(json_encode(w2p_QueryArguments_Cases::run($method, $args), JSON_PARTIAL_OUTPUT_ON_ERROR), true);

        if (self::recording()) {
            self::$recorded[$name] = $observed;
            $this->assertTrue(true);

            return;
        }

        if (null === self::$expected) {
            self::$expected = json_decode(file_get_contents(self::EXPECTED), true);
        }
        $this->assertArrayHasKey($name, self::$expected, 'No recording for this case');
        $this->assertSame(self::$expected[$name], $observed);
    }

    public static function tearDownAfterClass(): void
    {
        if (self::recording() && self::$recorded) {
            $target = getenv('W2P_QA_RECORD');
            $target = ('1' === $target) ? self::EXPECTED : $target;
            ksort(self::$recorded);
            $lines = array();
            foreach (self::$recorded as $name => $observed) {
                $lines[] = json_encode((string) $name) . ': ' . json_encode($observed, JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);
            }
            file_put_contents($target, "{\n" . implode(",\n", $lines) . "\n}\n");
        }
        parent::tearDownAfterClass();
    }
}

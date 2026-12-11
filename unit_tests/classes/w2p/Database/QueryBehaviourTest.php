<?php
/**
 * Checks that w2p_Database_Query behaves, from the outside, exactly as the
 *   recording in QueryBehaviour/expected.json says: the SQL it builds, its
 *   public state, what it returns and writes to the database, and the
 *   notices, log lines and messages it leaves.
 *
 * To make a new recording (only when the behaviour is meant to change):
 *   W2P_QB_RECORD=1 ../vendor/bin/phpunit classes/w2p/Database/QueryBehaviourTest.php
 * or, to write it somewhere else for comparing, W2P_QB_RECORD=/path/to/file.json
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

require_once __DIR__ . '/QueryBehaviour/Recorder.php';

class w2p_Database_QueryBehaviourTest extends CommonSetup
{
    const EXPECTED = __DIR__ . '/QueryBehaviour/expected.json';

    /**
     * Probes where the old class raised a PHP warning from a bug of its own
     * (not from the caller's input), which the new class doesn't repeat.
     * PHP's own warnings are left out of the comparison for these only;
     * everything else must still match.
     */
    const PHP_WARNINGS_DIFFER = array(
        // A type prepare() doesn't know: the old class read an undefined
        // variable ("Undefined variable $q"); both return null.
        'prepare: unknown type',
    );

    private static $probes = null;
    private static $expected = null;
    private static $recorded = array();

    private static function probes()
    {
        if (null === self::$probes) {
            self::$probes = w2p_QueryBehaviour_Recorder::probes();
        }

        return self::$probes;
    }

    public static function probeNames()
    {
        $names = array();
        foreach (array_keys(self::probes()) as $name) {
            $names[$name] = array($name);
        }

        return $names;
    }

    private static function recording()
    {
        return '' !== (string) getenv('W2P_QB_RECORD');
    }

    /**
     * @dataProvider probeNames
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('probeNames')]
    public function testBehaviour($name)
    {
        $recorder = new w2p_QueryBehaviour_Recorder();
        $probes = self::probes();
        $observed = $recorder->run($name, $probes[$name]);

        if (self::recording()) {
            self::$recorded[$name] = $observed;
            $this->assertTrue(true);

            return;
        }
        if (null === self::$expected) {
            self::$expected = json_decode(file_get_contents(self::EXPECTED), true);
        }
        $this->assertArrayHasKey($name, self::$expected, 'No recording for this probe');
        $expected = self::$expected[$name];
        if (in_array($name, self::PHP_WARNINGS_DIFFER, true)) {
            $expected = $this->withoutPhpWarnings($expected);
            $observed = json_decode(json_encode($this->withoutPhpWarnings($observed)), true);
        }
        $this->assertSame(
            json_encode($expected, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE),
            json_encode($observed, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE)
        );
    }

    private function withoutPhpWarnings(array $observed)
    {
        $observed['notices'] = array_values(array_filter($observed['notices'], function ($notice) {
            return !in_array($notice[0], array(E_WARNING, E_NOTICE, E_DEPRECATED), true);
        }));

        return $observed;
    }

    public static function tearDownAfterClass(): void
    {
        (new w2p_QueryBehaviour_Recorder())->dropData();
        if (self::recording() && self::$recorded) {
            // One probe per line, so a change shows up as a readable diff.
            ksort(self::$recorded);
            $lines = array();
            foreach (self::$recorded as $name => $observed) {
                $lines[] = json_encode((string) $name) . ': ' .
                    json_encode($observed, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
            }
            $file = getenv('W2P_QB_RECORD');
            $file = ('1' === $file) ? self::EXPECTED : $file;
            file_put_contents($file, "{\n" . implode(",\n", $lines) . "\n}\n");
        }
        parent::tearDownAfterClass();
    }
}

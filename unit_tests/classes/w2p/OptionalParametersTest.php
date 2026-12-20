<?php
/**
 * PHP 8 deprecates an optional parameter before a required one (#606).
 *
 * @package    web2project
 * @subpackage unit_tests
 */

class w2p_OptionalParametersTest extends \PHPUnit\Framework\TestCase
{
    /*
     * PHP reports it when it compiles the file, and treats the parameter as
     * required, so reflection can't see it. Each class and include file is
     * linted with every error reported instead. Only core's modules: an
     *   Add On module installed next to them isn't core's to check.
     */
    public function testNoOptionalParameterComesBeforeARequiredOne()
    {
        $files = array_merge(
            glob(W2P_BASE_DIR . '/classes/w2p/*/*.class.php'),
            glob(W2P_BASE_DIR . '/classes/w2p/*/*/*.class.php'),
            CommonSetup::coreModuleFiles('*.class.php'),
            glob(W2P_BASE_DIR . '/includes/*.php')
        );
        $this->assertGreaterThan(100, count($files));

        $problems = array();
        $command = escapeshellarg(PHP_BINARY) . ' -n -d error_reporting=-1 -d display_errors=stderr -l';
        foreach ($files as $file) {
            $output = shell_exec($command . ' ' . escapeshellarg($file) . ' 2>&1');
            if (false !== strpos((string) $output, 'Optional parameter')) {
                $problems[] = str_replace(W2P_BASE_DIR . '/', '', $file);
            }
        }
        $this->assertSame(array(), $problems);
    }
}

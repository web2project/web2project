<?php
/**
 * Deleting system values.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @category   CSystem_SysVal
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 * @link       http://www.web2project.net
 */

class CSystem_SysValTest extends CommonSetup
{
    protected function setUp(): void
    {
        parent::setUp();

        $GLOBALS['acl'] = new w2p_Mocks_Permissions();
        $this->obj = new CSystem_SysVal(1, 'UnitTestList', "1|One\n2|Two");
        $this->obj->overrideDatabase($this->mockDB);
    }

    /**
     * A failed delete reports why through getError(), like store(). It
     * wrote the message to $this->_errors, a property nothing reads (and,
     * on PHP 8.2+, a dynamic property).
     */
    public function testFailedDeleteReportsAnError()
    {
        $this->mockDB->stageResult(false);

        $deprecations = array();
        set_error_handler(function ($errno, $errstr) use (&$deprecations) {
            $deprecations[] = $errstr;
            return true;
        }, E_DEPRECATED);
        try {
            $result = $this->obj->delete();
        } finally {
            restore_error_handler();
        }

        $this->assertFalse($result);
        $this->assertNotEmpty($this->obj->getError());
        $this->assertSame(array(), $deprecations);
        $this->assertFalse(property_exists($this->obj, '_errors'));
    }

    public function testDeleteReturnsTheResult()
    {
        $this->mockDB->stageResult(true);

        $this->assertTrue((bool) $this->obj->delete());
        $this->assertEmpty($this->obj->getError());
    }
}

<?php
/**
 * Reading php.ini sizes for the installer's upload limit.
 *
 * @package    web2project
 * @subpackage unit_tests
 */

class w2p_IniSizeUpgradeManager extends w2p_System_UpgradeManager
{
    public function iniSize($val)
    {
        return $this->_getIniSize($val);
    }
}

class w2p_System_UpgradeManagerIniSizeTest extends \PHPUnit\Framework\TestCase
{
    public static function sizes(): array
    {
        return array(
            'megabytes'   => array('8M', 8388608),
            'lower case'  => array('128m', 134217728),
            'kilobytes'   => array('512K', 524288),
            'gigabytes'   => array('2G', 2147483648),
            'bytes'       => array('1048576', 1048576),
            'one byte'    => array('1', 1),
            'no limit'    => array('-1', -1),
            'empty'       => array('', 0),
            'spaces'      => array(' 64M ', 67108864),
        );
    }

    /**
     * "2G" came back as the string "2G" (no case for it), and the
     *   "strlen($val <= 1)" check only worked by accident.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('sizes')]
    public function testIniSize($value, $bytes)
    {
        $this->assertSame($bytes, (new w2p_IniSizeUpgradeManager())->iniSize($value));
    }
}

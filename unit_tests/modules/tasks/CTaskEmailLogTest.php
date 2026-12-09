<?php
/**
 * The task log's "other contacts" list (email_others) is posted by the
 * browser and ends up in an SQL IN (): only contact ids may get through.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 * @link       http://www.web2project.net
 */

class CTaskEmailLogTest extends CommonSetup
{
    public function testContactIdListKeepsIds()
    {
        $this->assertSame(array(3, 5, 7), CTask::contactIdList('3,5,7'));
        $this->assertSame(array(3, 5, 7), CTask::contactIdList(',3, 5 ,7,'));
        $this->assertSame(array(5, 3), CTask::contactIdList('5,3,5,3'));
    }

    public function testContactIdListIsEmptyForNothing()
    {
        $this->assertSame(array(), CTask::contactIdList(''));
        $this->assertSame(array(), CTask::contactIdList(null));
        $this->assertSame(array(), CTask::contactIdList(','));
        $this->assertSame(array(), CTask::contactIdList('0'));
    }

    public function testContactIdListDropsAnythingElse()
    {
        $this->assertSame(array(), CTask::contactIdList('0) OR SLEEP(1) OR (0'));
        $this->assertSame(array(4), CTask::contactIdList('4,1) UNION SELECT user_username, user_password FROM users -- '));
        $this->assertSame(array(), CTask::contactIdList('-1,1e3,0x10,2.5,3abc'));
    }
}

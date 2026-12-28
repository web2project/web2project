<?php
/**
 * The users list reads every user's latest login in one go, with the rows
 *   __extract_from_vw_usr() reads for each user.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

class UserLastLoginsTest extends CommonSetup
{
    protected function tearDown(): void
    {
        $q = new w2p_Database_Query();
        $q->setDelete('user_access_log');
        $q->addWhere('user_id BETWEEN 99981 AND 99984');
        $q->exec();
        parent::tearDown();
    }

    private function login(int $userId, string $in, string $last, ?string $out): void
    {
        $row = array('user_id' => $userId, 'user_ip' => '127.0.0.1', 'date_time_in' => $in,
            'date_time_last_action' => $last);
        if (null !== $out) {
            $row['date_time_out'] = $out;
        }
        $q = new w2p_Database_Query();
        $q->insertArray('user_access_log', $row);
    }

    public function testTheSameRowsAsForEachUser()
    {
        // 99981: two logins, the newer one open; 99982: one closed login;
        // 99983: none.
        $this->login(99981, '2026-01-01 08:00:00', '2026-01-01 09:00:00', '2026-01-01 10:00:00');
        $this->login(99981, '2026-02-01 08:00:00', '2026-02-01 09:30:00', null);
        $this->login(99982, '2026-03-01 08:00:00', '2026-03-01 08:15:00', '2026-03-01 08:20:00');

        $logins = __extract_from_vw_usr_last_logins(array(99981, 99982, 99983));
        $this->assertSame(array(99981, 99982, 99983), array_keys($logins));
        foreach ($logins as $userId => $rows) {
            $expected = __extract_from_vw_usr(array('user_id' => $userId));
            $this->assertSame(array_column($expected, 'user_access_log_id'), array_column($rows, 'user_access_log_id'), (string) $userId);
            $this->assertSame(array_column($expected, 'online'), array_column($rows, 'online'), (string) $userId);
            foreach ($rows as $index => $row) {
                $this->assertSame(array_keys($expected[$index]), array_keys($row));
                $this->assertEqualsWithDelta((float) $expected[$index]['hours'], (float) $row['hours'], 0.01);
                $this->assertEqualsWithDelta((float) $expected[$index]['idle'], (float) $row['idle'], 0.01);
            }
        }
        $this->assertSame('1', $logins[99981][0]['online']);
        $this->assertSame('0', $logins[99982][0]['online']);
        $this->assertSame(array(), $logins[99983]);
        $this->assertSame(array(), __extract_from_vw_usr_last_logins(array()));
    }
}

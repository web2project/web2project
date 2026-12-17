<?php
/**
 * Class for testing w2p_System_EventQueue: running and rescheduling entries
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @category   w2p_System_EventQueue_Test
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 * @link       http://www.web2project.net
 */

class w2p_System_EventQueueTest extends CommonSetup
{
    const DAY = 86400;

    private function row($start, $interval, $count)
    {
        return array(
            'queue_id' => 42,
            'queue_start' => $start,
            'queue_repeat_interval' => $interval,
            'queue_repeat_count' => $count,
        );
    }

    public function testOneOffEventIsDeleted()
    {
        $queue = new w2p_System_EventQueue();
        $fields = $this->row(1000, 0, 1);

        $queue->update_event($fields, 2000);

        $this->assertEquals(array(42), $queue->delete_list);
        $this->assertEquals(array(), $queue->update_list);
    }

    public function testRepeatingEventOnScheduleMovesOneInterval()
    {
        $queue = new w2p_System_EventQueue();
        $now = 1000000;
        $fields = $this->row($now - 60, self::DAY, 5);

        $queue->update_event($fields, $now);

        $this->assertEquals($now - 60 + self::DAY, $fields['queue_start']);
        $this->assertEquals(4, $fields['queue_repeat_count']);
        $this->assertEquals(array(), $queue->delete_list);
    }

    public function testRepeatingEventThatFellBehindSkipsMissedRuns()
    {
        $queue = new w2p_System_EventQueue();
        $now = 1000000;
        // Due ten days and one hour ago; the scanner was not running.
        $start = $now - 10 * self::DAY - 3600;
        $fields = $this->row($start, self::DAY, 30);

        $queue->update_event($fields, $now);

        // Next run is the first future slot at the same time of day,
        // so the next scan does not run it again.
        $this->assertGreaterThan($now, $fields['queue_start']);
        $this->assertLessThanOrEqual($now + self::DAY, $fields['queue_start']);
        $this->assertEquals(0, ($fields['queue_start'] - $start) % self::DAY);
        // Only the run that actually happened uses up a repeat.
        $this->assertEquals(29, $fields['queue_repeat_count']);
    }

    public function testNextStartExactlyNowIsPushedPastNow()
    {
        $queue = new w2p_System_EventQueue();
        $now = 1000000;
        $fields = $this->row($now - 3600, 3600, 3);

        $queue->update_event($fields, $now);

        $this->assertEquals($now + 3600, $fields['queue_start']);
    }

    public function testStringValuesFromTheDatabaseAreHandled()
    {
        $queue = new w2p_System_EventQueue();
        $now = 1000000;
        $fields = $this->row((string) ($now - 3 * 3600 - 5), '3600', '2');

        $queue->update_event($fields, $now);

        $this->assertSame($now + 3600 - 5, $fields['queue_start']);
        $this->assertEquals(1, $fields['queue_repeat_count']);
    }

    private function entry($callback, $args = null)
    {
        return array(
            'queue_id' => 7,
            'queue_callback' => $callback,
            'queue_data' => serialize($args),
            'queue_module' => 'tests',
            'queue_type' => 'test',
            'queue_origin_id' => 3,
            'queue_owner' => 1,
            'queue_start' => 1000,
            'queue_repeat_interval' => 0,
            'queue_repeat_count' => 1,
        );
    }

    public function testExecuteRunsAFunctionAndReturnsItsResult()
    {
        $queue = new w2p_System_EventQueueTest_Queue();
        $fields = $this->entry('w2p_event_queue_test_echo', array('x' => 1));

        $this->assertSame('tests/test/3/1/1', $queue->execute($fields));
        $this->assertSame(array(), $queue->failures);
    }

    public function testExecuteRunsAMethod()
    {
        $queue = new w2p_System_EventQueueTest_Queue();
        $fields = $this->entry('w2p_System_EventQueueTest_Callbacks::succeed');

        $this->assertTrue($queue->execute($fields));
    }

    public function testMissingClassIsAFailureNotAnError()
    {
        $queue = new w2p_System_EventQueueTest_Queue();
        $fields = $this->entry('w2p_No_Such_Class::run');

        $this->assertFalse($queue->execute($fields));
        $this->assertStringContainsString('w2p_No_Such_Class::run does not exist', $queue->failures[0]);
    }

    public function testMissingMethodIsAFailureNotAnError()
    {
        $queue = new w2p_System_EventQueueTest_Queue();
        $fields = $this->entry('w2p_System_EventQueueTest_Callbacks::noSuchMethod');

        $this->assertFalse($queue->execute($fields));
        $this->assertStringContainsString('does not exist', $queue->failures[0]);
    }

    public function testMissingFunctionIsAFailureNotAnError()
    {
        $queue = new w2p_System_EventQueueTest_Queue();
        $fields = $this->entry('w2p_no_such_function');

        $this->assertFalse($queue->execute($fields));
        $this->assertStringContainsString('w2p_no_such_function does not exist', $queue->failures[0]);
    }

    public function testCallbackThatThrowsAnErrorIsAFailure()
    {
        $queue = new w2p_System_EventQueueTest_Queue();
        $fields = $this->entry('w2p_System_EventQueueTest_Callbacks::throwError');

        $this->assertFalse($queue->execute($fields));
        $this->assertStringContainsString('TypeError in w2p_System_EventQueueTest_Callbacks::throwError: wrong type', $queue->failures[0]);
        $this->assertSame('TypeError in w2p_System_EventQueueTest_Callbacks::throwError', $queue->last_failure['reason']);
        $this->assertFalse($queue->last_failure['permanent']);
    }

    public function testQueuedObjectsAreNotRebuilt()
    {
        $args = w2p_System_EventQueue::unserializeArgs(serialize(array('to' => 'a@example.com', 'obj' => new ArrayObject(array(1)))));

        $this->assertSame('a@example.com', $args['to']);
        $this->assertInstanceOf('__PHP_Incomplete_Class', $args['obj']);
    }

    public function testArgumentsThatAreFalseStillRun()
    {
        $queue = new w2p_System_EventQueueTest_Queue();
        $fields = $this->entry('w2p_System_EventQueueTest_Callbacks::succeed', false);

        $this->assertTrue($queue->execute($fields));
    }

    public function testUnreadableDataIsMarkedDead()
    {
        $queue = new w2p_System_EventQueueTest_Queue();
        $fields = $this->entry('w2p_System_EventQueueTest_Callbacks::succeed');
        $fields['queue_data'] = 'a:1:{s:3:"bad';

        $this->assertFalse($queue->execute($fields));
        $queue->record_failure($fields, 5000);
        $this->assertSame(w2p_System_EventQueue::STATUS_DEAD, $fields['queue_status']);
        $this->assertSame('its queued data could not be read', $fields['queue_last_error']);
    }

    public function testFailedRunWaitsBeforeTheNextTry()
    {
        $queue = new w2p_System_EventQueueTest_Queue();
        $fields = $this->entry('w2p_System_EventQueueTest_Callbacks::fail');
        $queue->execute($fields);

        $queue->record_failure($fields, 5000);

        $this->assertSame(1, $fields['queue_attempts']);
        $this->assertSame(5000 + 300, $fields['queue_start']);
        $this->assertArrayNotHasKey('queue_status', $fields);
        $this->assertSame('the callback reported a failure', $fields['queue_last_error']);
        $this->assertCount(1, $queue->failure_list);
    }

    public function testEachFailureWaitsLongerUpToADay()
    {
        $queue = new w2p_System_EventQueueTest_Queue();
        $waits = array();
        $fields = $this->entry('w2p_System_EventQueueTest_Callbacks::fail');
        for ($i = 1; $i < w2p_System_EventQueue::MAX_ATTEMPTS; $i++) {
            $queue->execute($fields);
            $queue->record_failure($fields, 0);
            $waits[] = $fields['queue_start'];
        }

        $this->assertSame(array(300, 900, 3600, 10800, 21600, 43200, 86400), $waits);
        $this->assertArrayNotHasKey('queue_status', $fields);
    }

    public function testEntryIsMarkedDeadAfterTheLastAttempt()
    {
        $queue = new w2p_System_EventQueueTest_Queue();
        $fields = $this->entry('w2p_System_EventQueueTest_Callbacks::fail');
        $fields['queue_attempts'] = (string) (w2p_System_EventQueue::MAX_ATTEMPTS - 1);
        $queue->execute($fields);

        $queue->record_failure($fields, 5000);

        $this->assertSame(w2p_System_EventQueue::MAX_ATTEMPTS, $fields['queue_attempts']);
        $this->assertSame(w2p_System_EventQueue::STATUS_DEAD, $fields['queue_status']);
        $this->assertSame(1000, $fields['queue_start']);
        $this->assertStringContainsString('marked dead after 8 failed runs', end($queue->failures));
    }

    public function testMissingCallbackIsMarkedDeadAtOnce()
    {
        $queue = new w2p_System_EventQueueTest_Queue();
        $fields = $this->entry('w2p_No_Such_Class::run');
        $queue->execute($fields);

        $queue->record_failure($fields, 5000);

        $this->assertSame(1, $fields['queue_attempts']);
        $this->assertSame(w2p_System_EventQueue::STATUS_DEAD, $fields['queue_status']);
        $this->assertSame('the callback w2p_No_Such_Class::run does not exist', $fields['queue_last_error']);
    }

    /**
     * A second connection to the test database, as another process would have.
     */
    private function otherConnection()
    {
        $other = new mysqli(w2PgetConfig('dbhost'), w2PgetConfig('dbuser'), w2PgetConfig('dbpass'), w2PgetConfig('dbname'));
        $this->assertSame(0, $other->connect_errno);

        return $other;
    }

    private function otherTakes(mysqli $other, $name)
    {
        $row = $other->query("SELECT GET_LOCK(CONCAT('w2p_" . $name . "_', MD5(DATABASE())), 0)")->fetch_row();

        return '1' === (string) $row[0];
    }

    /**
     * Closes the other connection and waits until the server has freed its
     * locks. close() returns before the server has ended that session, so a
     * lock it held can still look taken for a moment, more so under load.
     */
    private function closeAndWaitForLocks(mysqli $other, array $names)
    {
        $other->close();
        foreach ($names as $name) {
            $deadline = microtime(true) + 5;
            do {
                $free = (string) $GLOBALS['db']->GetOne("SELECT IS_FREE_LOCK(CONCAT('w2p_" . $name . "_', MD5(DATABASE())))");
                if ('1' === $free) {
                    break;
                }
                usleep(10000);
            } while (microtime(true) < $deadline);
            $this->assertSame('1', $free, 'the server should free ' . $name . ' when the connection closes');
        }
    }

    public function testLockIsHeldUntilReleased()
    {
        $other = $this->otherConnection();

        $this->assertTrue(w2p_System_EventQueue::tryLock('eqtest_lock'));
        try {
            $this->assertFalse($this->otherTakes($other, 'eqtest_lock'));
        } finally {
            w2p_System_EventQueue::releaseLock('eqtest_lock');
        }
        $this->assertTrue($this->otherTakes($other, 'eqtest_lock'));
        $this->assertFalse(w2p_System_EventQueue::tryLock('eqtest_lock'));
        $this->closeAndWaitForLocks($other, array('eqtest_lock'));
        $this->assertTrue(w2p_System_EventQueue::tryLock('eqtest_lock'));
        w2p_System_EventQueue::releaseLock('eqtest_lock');
    }

    public function testLockNamesAreChecked()
    {
        $this->expectException(InvalidArgumentException::class);

        w2p_System_EventQueue::tryLock("x', 0); DROP TABLE users; --");
    }

    public function testScanRunsNothingWhileAnotherScanRuns()
    {
        $queue = new w2p_System_EventQueueTest_Queue();
        $args = null;
        $queue->add('w2p_event_queue_test_ok', $args, 'eqtest', true, 1, 'waiting', time() - 60);
        $other = $this->otherConnection();

        try {
            $this->assertTrue($this->otherTakes($other, 'event_queue'));
            $queue->scan();
            $this->assertSame(0, $queue->event_count);
            $this->assertCount(1, $queue->find('eqtest', 'waiting'));

            $this->closeAndWaitForLocks($other, array('event_queue'));
            $queue->scan();
            $this->assertSame(1, $queue->event_count);
            $this->assertCount(0, $queue->find('eqtest', 'waiting'));
        } finally {
            $q = new w2p_Database_Query();
            $q->setDelete('event_queue');
            $q->addWhere("queue_module = 'eqtest'");
            $q->exec();
        }
    }

    public function testFindAndRemoveTreatTheirArgumentsAsValues()
    {
        $queue = new w2p_System_EventQueueTest_Queue();
        $args = null;
        $queue->add('w2p_event_queue_test_ok', $args, 'eqtest', true, 5, "it's", time() + 3600);
        $queue->add('w2p_event_queue_test_ok', $args, 'eqtest', true, 6, 'other', time() + 3600);

        try {
            $found = $queue->find('eqtest', "it's");
            $this->assertCount(1, $found);
            $this->assertCount(1, $queue->find('eqtest', "it's", '5'));
            $this->assertCount(0, $queue->find('eqtest', "x' OR '1'='1"));
            $this->assertCount(0, $queue->find("eqtest' OR '1'='1", 'other'));

            $otherId = array_keys($queue->find('eqtest', 'other'))[0];
            $queue->remove($otherId . ' OR 1=1');
            $this->assertCount(0, $queue->find('eqtest', 'other'));
            $this->assertCount(1, $queue->find('eqtest', "it's"));
        } finally {
            $q = new w2p_Database_Query();
            $q->setDelete('event_queue');
            $q->addWhere("queue_module = 'eqtest'");
            $q->exec();
        }
    }

    public function testScanRunsGoodEntriesRetriesFailuresAndSkipsDeadOnes()
    {
        $queue = new w2p_System_EventQueueTest_Queue();
        $args = null;
        $past = time() - 60;
        $queue->add('w2p_event_queue_test_ok', $args, 'eqtest', true, 1, 'good', $past);
        $queue->add(array('w2p_System_EventQueueTest_Callbacks', 'fail'), $args, 'eqtest', true, 2, 'failing', $past);
        $queue->add(array('w2p_No_Such_Class', 'run'), $args, 'eqtest', true, 3, 'missing', $past);

        try {
            $queue->scan();
            $rows = $queue->find('eqtest', 'good') + $queue->find('eqtest', 'failing') + $queue->find('eqtest', 'missing');
            $byType = array();
            foreach ($rows as $row) {
                $byType[$row['queue_type']] = $row;
            }

            $this->assertSame(1, $queue->event_count);
            $this->assertArrayNotHasKey('good', $byType);
            $this->assertEquals(1, $byType['failing']['queue_attempts']);
            $this->assertEquals('pending', $byType['failing']['queue_status']);
            $this->assertGreaterThan(time(), (int) $byType['failing']['queue_start']);
            $this->assertEquals('dead', $byType['missing']['queue_status']);
            $this->assertEquals('the callback w2p_No_Such_Class::run does not exist', $byType['missing']['queue_last_error']);

            // Neither runs again on the next scan: one isn't due, one is dead.
            $queue->failures = array();
            $queue->scan();
            $this->assertSame(0, $queue->event_count);
            $this->assertSame(array(), $queue->failures);
        } finally {
            $q = new w2p_Database_Query();
            $q->setDelete('event_queue');
            $q->addWhere("queue_module = 'eqtest'");
            $q->exec();
        }
    }
}

/**
 * Collects failures instead of writing them to the error log.
 */
class w2p_System_EventQueueTest_Queue extends w2p_System_EventQueue
{
    public $failures = array();

    protected function logFailure(array $fields, $reason)
    {
        $this->failures[] = $reason;
    }
}

class w2p_System_EventQueueTest_Callbacks
{
    public function succeed($module, $type, $originId, $owner, $args)
    {
        return true;
    }

    public function fail($module, $type, $originId, $owner, $args)
    {
        return false;
    }

    public function throwError($module, $type, $originId, $owner, $args)
    {
        throw new TypeError('wrong type');
    }
}

function w2p_event_queue_test_echo($module, $type, $originId, $owner, $args)
{
    return $module . '/' . $type . '/' . $originId . '/' . $owner . '/' . $args['x'];
}

function w2p_event_queue_test_ok($module, $type, $originId, $owner, $args)
{
    return true;
}

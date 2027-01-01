<?php
/**
 * Tests for w2p_System_EventQueue: listing, retrying and deleting dead entries
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @category   w2p_System_EventQueueDeadEntries_Test
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 * @link       http://www.web2project.net
 */

// The queue subclass and the callbacks are defined with EventQueueTest.
require_once __DIR__ . '/EventQueueTest.php';

/**
 * System Admin's Event Queue page (#645): list, retry and delete dead entries.
 */
class w2p_System_EventQueueDeadEntriesTest extends CommonSetup
{
    protected function tearDown(): void
    {
        $q = new w2p_Database_Query();
        $q->setDelete('event_queue');
        $q->addWhere("queue_module = 'eqdead'");
        $q->exec();
        parent::tearDown();
    }

    private function byType(w2p_System_EventQueue $queue)
    {
        $rows = array();
        foreach (array('missing', 'failing', 'later') as $type) {
            foreach ($queue->find('eqdead', $type) as $row) {
                $rows[$type] = $row;
            }
        }

        return $rows;
    }

    // One scan with a missing callback: the entry is dead and listed,
    // without its queued data; pending entries are not listed.
    private function queueAndScan()
    {
        $queue = new w2p_System_EventQueueTest_Queue();
        $secret = array('body' => 'private message text');
        $past = time() - 60;
        $queue->add(array('w2p_No_Such_Class', 'run'), $secret, 'eqdead', true, 1, 'missing', $past);
        $queue->add(array('w2p_System_EventQueueTest_Callbacks', 'fail'), $secret, 'eqdead', true, 2, 'failing', $past);
        $queue->add('w2p_event_queue_test_ok', $secret, 'eqdead', true, 3, 'later', time() + 3600);
        $queue->scan();

        return $queue;
    }

    public function testAMissingCallbackIsListedAfterOneScan()
    {
        $queue = $this->queueAndScan();
        $dead = array_values(array_filter($queue->deadEntries(), function ($row) {
            return 'eqdead' === $row['queue_module'];
        }));

        $this->assertCount(1, $dead);
        $this->assertSame('missing', $dead[0]['queue_type']);
        $this->assertSame('w2p_No_Such_Class::run', $dead[0]['queue_callback']);
        $this->assertEquals(1, $dead[0]['queue_attempts']);
        $this->assertSame('the callback w2p_No_Such_Class::run does not exist', $dead[0]['queue_last_error']);
        $this->assertArrayNotHasKey('queue_data', $dead[0]);
        $this->assertGreaterThanOrEqual(1, $queue->countDead());
    }

    public function testRetryRunsTheEntryAgainAtTheNextScan()
    {
        $queue = $this->queueAndScan();
        $rows = $this->byType($queue);
        $before = $queue->countDead();

        $this->assertTrue($queue->retry($rows['missing']['queue_id']));
        $rows = $this->byType($queue);
        $this->assertSame('pending', $rows['missing']['queue_status']);
        $this->assertEquals(0, $rows['missing']['queue_attempts']);
        $this->assertSame('', $rows['missing']['queue_last_error']);
        $this->assertLessThan(time() + 1, (int) $rows['missing']['queue_start']);
        $this->assertSame($before - 1, $queue->countDead());

        // The next scan runs it (and, the callback still missing, it dies again).
        $queue->failures = array();
        $queue->scan();
        $this->assertCount(1, array_filter($queue->failures, function ($reason) {
            return false !== strpos($reason, 'w2p_No_Such_Class::run');
        }));
        $rows = $this->byType($queue);
        $this->assertSame('dead', $rows['missing']['queue_status']);
        $this->assertEquals(1, $rows['missing']['queue_attempts']);
    }

    public function testDeleteRemovesTheDeadEntry()
    {
        $queue = $this->queueAndScan();
        $rows = $this->byType($queue);

        $this->assertTrue($queue->removeDead($rows['missing']['queue_id']));
        $rows = $this->byType($queue);
        $this->assertArrayNotHasKey('missing', $rows);
        $this->assertArrayHasKey('failing', $rows);
        $this->assertArrayHasKey('later', $rows);
    }

    public function testPendingAndUnknownEntriesCanBeNeitherRetriedNorDeleted()
    {
        $queue = $this->queueAndScan();
        $rows = $this->byType($queue);

        foreach (array('failing', 'later') as $type) {
            $id = $rows[$type]['queue_id'];
            $this->assertFalse($queue->retry($id), $type);
            $this->assertFalse($queue->removeDead($id), $type);
        }
        $this->assertFalse($queue->retry(0));
        $this->assertFalse($queue->removeDead(-1));
        $this->assertFalse($queue->removeDead($rows['failing']['queue_id'] . ' OR 1=1'));

        $rows = $this->byType($queue);
        $this->assertCount(3, $rows);
        $this->assertEquals(1, $rows['failing']['queue_attempts']);
        $this->assertGreaterThan(time(), (int) $rows['later']['queue_start']);
    }
}

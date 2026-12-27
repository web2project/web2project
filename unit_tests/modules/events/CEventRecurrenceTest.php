<?php
/**
 * How getEventsForPeriod() lists recurring events in a day view and in a
 *   week view.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

class CEventRecurrenceTest extends CommonSetup
{
    /** The test database's admin, whom CommonSetup signs in. */
    private const USER_ID = 1;

    /** @var list<int> */
    private array $eventIds = array();

    protected function setUp(): void
    {
        parent::setUp();
        // Both start on Tuesday 4 March 2031 at 10:00 and repeat 3 more times.
        $this->eventIds = array(
            $this->addEvent('Hourly stand-up', 1),
            $this->addEvent('Daily check', 2),
        );
    }

    protected function tearDown(): void
    {
        $q = new w2p_Database_Query();
        $q->setDelete('user_events');
        $q->addWhereIn('event_id', $this->eventIds);
        $q->exec();
        $q->clear();
        $q->setDelete('events');
        $q->addWhereIn('event_id', $this->eventIds);
        $q->exec();
        parent::tearDown();
    }

    /**
     * @param int $recurs 1 is hourly, 2 daily (see getRecurrentEventforPeriod())
     */
    private function addEvent(string $name, int $recurs): int
    {
        $q = new w2p_Database_Query();
        $event = array('event_name' => $name, 'event_start_datetime' => '2031-03-04 10:00:00',
            'event_end_datetime' => '2031-03-04 10:30:00', 'event_owner' => self::USER_ID,
            'event_project' => 0, 'event_private' => 0,
            'event_recurs' => $recurs, 'event_times_recuring' => 3);
        $id = (int) $q->insertArray('events', $event);
        $q->clear();
        $q->addTable('user_events');
        $q->addInsert('user_id', self::USER_ID);
        $q->addInsert('event_id', $id);
        $q->exec();

        return $id;
    }

    /**
     * The names of the events listed from $start to $end, one for each
     *   occurrence, sorted.
     *
     * @return list<string>
     */
    private function names(string $start, string $end): array
    {
        $events = CEvent::getEventsForPeriod(new w2p_Utilities_Date($start), new w2p_Utilities_Date($end),
            'my', self::USER_ID);
        $names = array();
        foreach ($events as $event) {
            if (is_array($event) && is_numeric($event['event_id'])
                && in_array((int) $event['event_id'], $this->eventIds, true) && is_string($event['event_name'])) {
                $names[] = $event['event_name'];
            }
        }
        sort($names);

        return $names;
    }

    /**
     * A day view lists every occurrence that falls on that day: the hourly
     *   event four times (10:00 to 13:00), the daily one once.
     */
    public function testDayViewListsEachOccurrence(): void
    {
        $this->assertSame(
            array('Daily check', 'Hourly stand-up', 'Hourly stand-up', 'Hourly stand-up', 'Hourly stand-up'),
            $this->names('2031-03-04 00:00:00', '2031-03-04 23:59:59')
        );
    }

    /**
     * A week view lists an hourly event once, marked "(Hourly)", and every
     *   occurrence of a daily one (Tuesday to Friday).
     */
    public function testWeekViewListsAnHourlyEventOnce(): void
    {
        $this->assertSame(
            array('Daily check', 'Daily check', 'Daily check', 'Daily check', 'Hourly stand-up (Hourly)'),
            $this->names('2031-03-03 00:00:00', '2031-03-09 23:59:59')
        );
    }
}

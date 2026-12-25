<?php
/**
 * Whose events getEventsForPeriod() lists.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

class CEventPeriodUserTest extends CommonSetup
{
    private $eventIds = array();

    protected function setUp(): void
    {
        parent::setUp();
        // Two public events on the same day: one the signed-in user (admin)
        // is invited to, one only another user is invited to.
        $this->eventIds = array(
            $this->addEvent('Admin is invited', (int) $this->_AppUI->user_id),
            $this->addEvent('Someone else is invited', 99001),
        );
    }

    protected function tearDown(): void
    {
        $ids = implode(',', array_map('intval', $this->eventIds));
        $q = new w2p_Database_Query();
        $q->setDelete('user_events');
        $q->addWhere('event_id IN (' . $ids . ')');
        $q->exec();
        $q->clear();
        $q->setDelete('events');
        $q->addWhere('event_id IN (' . $ids . ')');
        $q->exec();
        parent::tearDown();
    }

    private function addEvent($name, $invitee)
    {
        $q = new w2p_Database_Query();
        $event = array('event_name' => $name, 'event_start_datetime' => '2031-03-04 10:00:00',
            'event_end_datetime' => '2031-03-04 11:00:00', 'event_owner' => 99002,
            'event_project' => 0, 'event_private' => 0);
        $id = (int) $q->insertArray('events', $event);
        $q->clear();
        $q->addTable('user_events');
        $q->addInsert('user_id', $invitee);
        $q->addInsert('event_id', $id);
        $q->exec();

        return $id;
    }

    private function names($user_id)
    {
        $events = CEvent::getEventsForPeriod(new w2p_Utilities_Date('2031-03-04 00:00:00'),
            new w2p_Utilities_Date('2031-03-04 23:59:59'), 'my', $user_id);
        $names = array_column($events, 'event_name');
        sort($names);

        return $names;
    }

    public function testInvitedEventsOfTheUserGiven()
    {
        $this->assertSame(array('Admin is invited'), $this->names($this->_AppUI->user_id));
        $this->assertSame(array('Someone else is invited'), $this->names(99001));
    }

    /**
     * The day view passes the user from its "Show Events for" list: only
     *   the id counts.
     */
    public function testOnlyTheUsersIdCounts()
    {
        $this->assertSame(array('Admin is invited'), $this->names($this->_AppUI->user_id . ' OR 1=1'));
    }
}

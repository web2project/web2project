<?php
/**
 * Permission checks on private events (GHSA-67h6-cg3r-w65f).
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @category   CEvent
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 * @link       http://www.web2project.net
 */

class CEventsTest extends CommonSetup
{
    protected function setUp(): void
    {
        parent::setUp();

        // Set before the object is made: it keeps the permissions it starts with.
        $GLOBALS['acl'] = new w2p_Mocks_Permissions();
        $this->obj = new CEvent();
        $this->obj->overrideDatabase($this->mockDB);
        $this->setPerms($this->obj);
    }

    protected function privateRow($owner)
    {
        return array('event_id' => 5, 'event_name' => 'Doctor', 'event_description' => 'room 4',
            'event_private' => 1, 'event_owner' => $owner, 'event_creator' => $owner, 'event_project' => 0);
    }

    /**
     * Another user's private event doesn't load, and nothing of it is left in
     * the object. Before, canView() ran with only the id set and passed.
     */
    public function testOthersPrivateEventDoesNotLoad()
    {
        $this->mockDB->stageHash($this->privateRow(99));

        $this->assertFalse($this->obj->load(5));
        $this->assertNull($this->obj->event_name);
        $this->assertNull($this->obj->event_description);
    }

    public function testOwnPrivateEventLoads()
    {
        $this->mockDB->stageHash($this->privateRow($this->userId()));

        $this->assertTrue($this->obj->load(5));
        $this->assertEquals('Doctor', $this->obj->event_name);
    }

    /**
     * loadFull() passed the id as load()'s second argument, so it loaded
     * whatever event_id the object already had.
     */
    public function testLoadFullLoadsTheEventItIsGiven()
    {
        $this->mockDB->stageHash($this->privateRow($this->userId()));

        $this->assertTrue($this->obj->loadFull(5));
        $this->assertEquals(5, $this->obj->event_id);
        $this->assertEquals('Doctor', $this->obj->event_name);
    }

    /**
     * Posting event_private=0 no longer passes the edit check: the stored
     * event is checked. Delete is refused the same way.
     */
    public function testOthersPrivateEventCannotBeEditedOrDeleted()
    {
        $this->obj->bind(array('event_id' => 5, 'event_name' => 'mine now', 'event_private' => 0));

        $this->mockDB->stageHash($this->privateRow(99));
        $this->assertFalse($this->obj->canEdit());

        $this->mockDB->stageHash($this->privateRow(99));
        $this->assertFalse($this->obj->canDelete());

        $this->mockDB->stageHash($this->privateRow($this->userId()));
        $this->assertTrue($this->obj->canEdit());
    }

    /**
     * canView() checked the project of an undefined $event; it now checks the
     * event's own project.
     */
    public function testEventInHiddenProjectDoesNotLoad()
    {
        $this->setPerms($this->obj, false);
        $this->mockDB->stageHash(array('event_id' => 6, 'event_name' => 'Board', 'event_private' => 0,
            'event_owner' => 99, 'event_project' => 7));

        $this->assertFalse($this->obj->load(6));
        $this->assertNull($this->obj->event_name);
    }

    public static function recurringEvents(): array
    {
        return array(
            'daily, ends two days later' => array(2, '2026-01-05 09:00:00', '2026-01-07 10:30:00', '2026-01-05 10:30:00'),
            'weekly, ends the same day' => array(3, '2026-03-02 14:15:00', '2026-03-02 16:45:00', '2026-03-02 16:45:00'),
        );
    }

    /**
     * A recurring event keeps its start day and takes only the end time from
     * its end. hook_preStore() read event_start_date and event_end_date,
     * which don't exist, so every save set the end to the current date and
     * time.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('recurringEvents')]
    public function testRecurringEventEndsOnItsStartDay($recurs, $start, $end, $expected)
    {
        $this->obj->event_recurs = $recurs;
        $this->obj->event_times_recuring = 3;
        $this->obj->event_start_datetime = $start;
        $this->obj->event_end_datetime = $end;

        $warnings = array();
        set_error_handler(function ($errno, $errstr) use (&$warnings) {
            $warnings[] = $errstr;
            return true;
        });
        try {
            $hook = new ReflectionMethod($this->obj, 'hook_preStore');
            $hook->setAccessible(true);
            $hook->invoke($this->obj);
        } finally {
            restore_error_handler();
        }

        $this->assertSame($expected, $this->obj->event_end_datetime);
        $this->assertSame($start, $this->obj->event_start_datetime);
        $this->assertSame(array(), $warnings);
    }

    protected function userId()
    {
        $property = new ReflectionProperty('w2p_Core_BaseObject', '_AppUI');
        $property->setAccessible(true);

        return (int) $property->getValue($this->obj)->user_id;
    }

    protected function setPerms($object, $allowProjects = true)
    {
        $perms = new class extends w2p_Mocks_Permissions {
            public $allowProjects = true;
            public function checkModuleItem($module, $op, $item = null, $userid = null)
            {
                return ('projects' == $module) ? $this->allowProjects : true;
            }
        };
        $perms->allowProjects = $allowProjects;
        $property = new ReflectionProperty('w2p_Core_BaseObject', '_perms');
        $property->setAccessible(true);
        $property->setValue($object, $perms);
    }
}

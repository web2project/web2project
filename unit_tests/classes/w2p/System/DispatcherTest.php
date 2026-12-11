<?php
/**
 * w2p_System_Dispatcher: every listener gets the event object (#475).
 *
 * @package    web2project
 * @subpackage unit_tests
 */

class w2p_RecordingListener implements w2p_Interfaces_Listener
{
    public $received = array();

    public function publish(w2p_System_Event $event)
    {
        $this->received[] = $event;
    }
}

class w2p_System_DispatcherTest extends \PHPUnit\Framework\TestCase
{
    public function testEveryKindOfListenerGetsTheEvent()
    {
        $dispatcher = new w2p_System_Dispatcher();
        $everything = new w2p_RecordingListener();
        $thisEventAnyResource = new w2p_RecordingListener();
        $anyEventThisResource = new w2p_RecordingListener();
        $thisEventThisResource = new w2p_RecordingListener();
        $otherResource = new w2p_RecordingListener();
        $dispatcher->subscribe($everything, '*', '*')
            ->subscribe($thisEventAnyResource, '*', 'postStoreEvent')
            ->subscribe($anyEventThisResource, 'CCompany', '*')
            ->subscribe($thisEventThisResource, 'CCompany', 'postStoreEvent')
            ->subscribe($otherResource, 'CProject', 'postStoreEvent');

        $event = new w2p_System_Event('CCompany', 'postStoreEvent', array('id' => 3));
        $dispatcher->publish($event);

        foreach (array($everything, $thisEventAnyResource, $anyEventThisResource, $thisEventThisResource) as $listener) {
            $this->assertSame(array($event), $listener->received);
        }
        $this->assertSame(array(), $otherResource->received);
    }

    public function testAListenerForAnotherEventOnAnyResourceIsSkipped()
    {
        $dispatcher = new w2p_System_Dispatcher();
        $other = new w2p_RecordingListener();
        $mine = new w2p_RecordingListener();
        $dispatcher->subscribe($other, '*', 'preDeleteEvent')
            ->subscribe($mine, 'CCompany', 'postStoreEvent');

        $event = new w2p_System_Event('CCompany', 'postStoreEvent');
        $dispatcher->publish($event);

        $this->assertSame(array(), $other->received);
        $this->assertSame(array($event), $mine->received);
    }
}

<?php
/**
 * Failure codes on w2p_Core_BaseObject (#478): why the last load(),
 * store() or delete() failed.
 *
 * @package    web2project
 * @subpackage unit_tests
 */
class w2p_Core_BaseObjectFailureTest extends CommonSetup
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->obj = new CCompany();
    }

    /**
     * Calls the protected fail().
     */
    protected function callFail($object, ...$args)
    {
        $method = new ReflectionMethod($object, 'fail');
        $method->setAccessible(true);

        return $method->invoke($object, ...$args);
    }

    public function testNoFailureAtFirst()
    {
        $this->assertNull($this->obj->getFailure());
    }

    public function testFailRecordsTheCodeAndMessage()
    {
        $this->assertFalse($this->callFail($this->obj, w2p_Core_BaseObject::FAILURE_CONFLICT));
        $this->assertSame('conflict', $this->obj->getFailure());
        $this->assertSame(array(), $this->obj->getError());

        $this->callFail($this->obj, w2p_Core_BaseObject::FAILURE_FORBIDDEN, 'someKey', 'Some message');
        $this->assertSame('forbidden', $this->obj->getFailure());
        $this->assertSame(array('someKey' => 'Some message'), $this->obj->getError());
    }

    public function testFailTranslatesTheKeyWithoutAMessage()
    {
        $this->callFail($this->obj, w2p_Core_BaseObject::FAILURE_FORBIDDEN, 'Edit');
        $this->assertSame(array('Edit' => $this->_AppUI->_('Edit')), $this->obj->getError());
    }

    public function testClearErrorsResetsTheFailure()
    {
        $this->callFail($this->obj, w2p_Core_BaseObject::FAILURE_DATABASE, 'x', 'y');
        $this->obj->clearErrors();

        $this->assertNull($this->obj->getFailure());
        $this->assertSame(array(), $this->obj->getError());
    }
}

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
    /** @var w2p_Core_BaseObject the object refusedStore() built */
    protected $lastObject;

    private int $lastCompany = 0;
    private int $lastDepartment = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->obj = new CCompany();
        $this->lastCompany = $this->maxId('companies', 'company_id');
        $this->lastDepartment = $this->maxId('departments', 'dept_id');
    }

    /**
     * The companies and departments the tests saved go again.
     */
    protected function tearDown(): void
    {
        $this->deleteRows('departments', 'dept_id > ' . $this->lastDepartment);
        $this->deleteRows('companies', 'company_id > ' . $this->lastCompany);
        parent::tearDown();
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

    /**
     * A company stored as admin, for the tests below.
     */
    protected function storedCompany()
    {
        $company = new CCompany();
        $company->bind(array('company_name' => 'Failure Test Co', 'company_owner' => 1, 'company_type' => 1, 'company_primary_url' => ''));
        $this->assertTrue((bool) $company->store());

        return $company;
    }

    public function testLoadOfAMissingRowIsNotFound()
    {
        $this->assertFalse($this->obj->load(99999999));
        $this->assertSame('not_found', $this->obj->getFailure());
        $this->assertSame(array(), $this->obj->getError());
    }

    public function testLoadOrFailThrowsNotFound()
    {
        $company = new CCompany();
        $this->expectException(\Web2project\Exceptions\NotFound::class);

        $company->loadOrFail(99999999);
    }

    public function testLoadWithoutAnIdIsNotFound()
    {
        $this->assertFalse($this->obj->load());
        $this->assertSame('not_found', $this->obj->getFailure());
    }

    /**
     * A company on the query mock with the allow-all permissions, loaded
     *   from a staged row (#607 tests).
     */
    protected function loadedMockCompany()
    {
        $GLOBALS['acl'] = new w2p_Mocks_Permissions();
        $company = new CCompany();
        $company->overrideDatabase($this->mockDB);
        // The mock hands out each staged row once: one for this load, and
        //   one for a test's reload.
        $this->mockDB->stageHash(array('company_id' => 5, 'company_name' => 'Staged Co'));
        $this->mockDB->stageHash(array('company_id' => 5, 'company_name' => 'Staged Co'));
        $this->assertTrue($company->load(5));

        return $company;
    }

    /**
     * load() with an id that isn't a positive integer used to reload the
     *   object's own row and return true (#607). The mock would return the
     *   staged row again if load() queried it.
     */
    public function testLoadOfAnIdThatIsNotAPositiveIntegerIsNotFound()
    {
        $company = $this->loadedMockCompany();

        foreach (array(0, '', '0', -1, '-1', 'abc', '5abc', 0.5, array(5)) as $id) {
            $this->assertFalse($company->load($id), var_export($id, true));
            $this->assertSame('not_found', $company->getFailure(), var_export($id, true));
            $this->assertEquals(5, $company->company_id, 'the object is left as it was');
            $this->assertSame('Staged Co', $company->company_name);
        }
    }

    public function testLoadAcceptsAnIdAsAString()
    {
        $company = $this->loadedMockCompany();

        $this->assertTrue($company->load('5'));
        $this->assertEquals(5, $company->company_id);
    }

    /**
     * CProject::company() and CFile::canAdmin() set the id and then call
     *   load() with no argument.
     */
    public function testLoadWithoutAnIdReloadsTheObjectsOwnRow()
    {
        $company = $this->loadedMockCompany();
        $company->company_name = 'Changed in memory';

        $this->assertTrue($company->load());
        $this->assertSame('Staged Co', $company->company_name);
    }

    /**
     * bind() can leave the key as ''. That used to build "WHERE company_id = "
     *   and an SQL error; now it isn't queried at all.
     */
    public function testLoadOfAnEmptyKeyIsNotFound()
    {
        $GLOBALS['acl'] = new w2p_Mocks_Permissions();
        $company = new CCompany();
        $company->overrideDatabase($this->mockDB);
        $this->mockDB->stageHash(array('company_id' => 5, 'company_name' => 'Staged Co'));
        $company->company_id = '';

        $this->assertFalse($company->load());
        $this->assertSame('not_found', $company->getFailure());
        $this->assertSame('', $company->company_id);
    }

    public function testLoadOfAHiddenRowIsForbidden()
    {
        $id = $this->storedCompany()->company_id;

        $loaded = $this->asUserWithNoRights(function () use ($id) {
            $company = new CCompany();
            $result = $company->load($id);

            return array($result, $company->getFailure(), $company->getError());
        });

        $this->assertFalse($loaded[0]);
        $this->assertSame('forbidden', $loaded[1]);
        $this->assertSame(array(), $loaded[2], 'no message, so the page reveals nothing');
    }

    public function testLoadOrFailThrowsForbidden()
    {
        $id = $this->storedCompany()->company_id;
        $this->expectException(\Web2project\Exceptions\Forbidden::class);

        $this->asUserWithNoRights(function () use ($id) {
            (new CCompany())->loadOrFail($id);
        });
    }

    public function testASuccessfulLoadClearsTheFailure()
    {
        $id = $this->storedCompany()->company_id;

        $this->assertFalse($this->obj->load(99999999));
        $this->assertTrue($this->obj->load($id));
        $this->assertNull($this->obj->getFailure());
    }

    public function testOrFailMethodsReturnTrueOnSuccess()
    {
        $company = new CCompany();
        $company->bind(array('company_name' => 'OrFail Test Co', 'company_owner' => 1,
            'company_type' => 1, 'company_primary_url' => ''));

        $this->assertTrue($company->storeOrFail());
        $this->assertTrue($company->loadOrFail((int) $company->company_id));
        $this->assertTrue($company->deleteOrFail());
    }

    public function testRefusedDeleteIsForbiddenWithAReadableMessage()
    {
        $id = $this->storedCompany()->company_id;

        $deleted = $this->asUserWithNoRights(function () use ($id) {
            $company = new CCompany();
            $company->company_id = $id;
            $result = $company->delete();

            return array($result, $company->getFailure(), $company->getError());
        });

        $this->assertFalse($deleted[0]);
        $this->assertSame('forbidden', $deleted[1]);
        $this->assertSame(array('noDeletePermission'), array_keys($deleted[2]), 'no developer message');
        $this->assertSame("You don't have permission to delete this item.", html_entity_decode($deleted[2]['noDeletePermission'], ENT_QUOTES));
    }

    public function testDeleteBlockedByDependentRecordsIsAConflict()
    {
        $company = $this->storedCompany();
        $department = new CDepartment();
        $department->bind(array('dept_name' => 'Failure Test Dept', 'dept_company' => $company->company_id));
        $this->assertTrue((bool) $department->store());

        $this->assertFalse($company->delete());
        $this->assertSame('conflict', $company->getFailure());
        $this->assertArrayHasKey('noDeleteRecord-Departments', $company->getError());
        $this->assertArrayNotHasKey('delete-check', $company->getError());

        $department->delete();
        $this->assertTrue((bool) $company->delete());
        $this->assertNull($company->getFailure());
    }

    public function testDeleteOrFailThrowsConflict()
    {
        /** @var CCompany $company */
        $company = $this->storedCompany();
        $department = new CDepartment();
        $department->bind(array('dept_name' => 'OrFail Test Dept', 'dept_company' => $company->company_id));
        $this->assertTrue((bool) $department->store());

        $this->expectException(\Web2project\Exceptions\Conflict::class);

        $company->deleteOrFail();
    }

    public function testAnOverrideThatRefusesSilentlyGetsTheGenericMessage()
    {
        $company = new class extends CCompany {
            public function canDelete($notUsed = null, $notUsed2 = null, $notUsed3 = null)
            {
                return false;
            }
        };
        $company->company_id = 1;

        $this->assertFalse($company->delete());
        $this->assertSame('forbidden', $company->getFailure());
        $this->assertSame(array('noDeletePermission'), array_keys($company->getError()));
    }

    public function testAnOverrideWithItsOwnMessageKeepsIt()
    {
        $company = new class extends CCompany {
            public function canDelete($notUsed = null, $notUsed2 = null, $notUsed3 = null)
            {
                $this->_error['custom'] = 'Not today';

                return false;
            }
        };
        $company->company_id = 1;

        $this->assertFalse($company->delete());
        $this->assertSame('forbidden', $company->getFailure());
        $this->assertSame(array('custom' => 'Not today'), $company->getError());
    }

    /**
     * Runs a save as the user with no rights and returns what it left. The
     * object takes its permissions object when it is built, so it is built
     * here, with the real one in place.
     */
    protected function refusedStore($class, array $values)
    {
        return $this->asUserWithNoRights(function () use ($class, $values) {
            $object = new $class();
            $object->bind($values);
            $result = $object->store();
            $this->lastObject = $object;

            return array($result, $object->getFailure(), $object->getError());
        });
    }

    public function testRefusedEditIsForbiddenAndChangesNothing()
    {
        $company = $this->storedCompany();
        $id = $company->company_id;

        list($result, $failure, $errors) = $this->refusedStore('CCompany',
                array('company_id' => $id, 'company_name' => 'Renamed Co', 'company_owner' => 0, 'company_primary_url' => ''));
        $edit = $this->lastObject;

        $this->assertFalse($result);
        $this->assertSame('forbidden', $failure);
        $this->assertSame(array('noEditPermission'), array_keys($errors));
        $this->assertSame("You don't have permission to change this item.", html_entity_decode($errors['noEditPermission'], ENT_QUOTES));
        $this->assertEquals(0, (int) $edit->company_owner, 'hook_preStore() did not run');

        $stored = new CCompany();
        $stored->load($id);
        $this->assertSame('Failure Test Co', $stored->company_name);
    }

    public function testRefusedCreateIsForbidden()
    {
        list($result, $failure, $errors) = $this->refusedStore('CCompany', array('company_name' => 'Not Allowed Co', 'company_primary_url' => ''));
        $new = $this->lastObject;

        $this->assertFalse($result);
        $this->assertSame('forbidden', $failure);
        $this->assertSame(array('noCreatePermission'), array_keys($errors));
        $this->assertEmpty($new->company_id);
    }

    public function testInvalidSaveIsInvalidWithTheFieldErrors()
    {
        $company = new CCompany();
        $company->bind(array('company_name' => '', 'company_primary_url' => ''));

        $this->assertFalse($company->store());
        $this->assertSame('invalid', $company->getFailure());
        $this->assertArrayHasKey('company_name', $company->getError());
    }

    public function testStoreOrFailThrowsValidationWithFieldErrors()
    {
        $company = new CCompany();
        $company->bind(array('company_name' => '', 'company_primary_url' => ''));

        try {
            $company->storeOrFail();
            $this->fail('Expected validation to throw.');
        } catch (\Web2project\Exceptions\Validation $exception) {
            $this->assertSame($company->getError(), $exception->getErrors());
            $this->assertArrayHasKey('company_name', $exception->getErrors());
        }
    }

    /**
     * A posted "company_id[]" binds an array as the id. Saving it must not
     *   reach the database: the update would have no WHERE on the id and
     *   would change every company.
     */
    public function testSaveWithAnIdThatIsNotASingleValueIsInvalidAndChangesNothing()
    {
        $first = $this->storedCompany();
        $second = $this->storedCompany();

        foreach (array(array($first->company_id), array(), new stdClass()) as $id) {
            $company = new CCompany();
            $company->bind(array('company_name' => 'Overwritten', 'company_owner' => 1, 'company_type' => 1, 'company_primary_url' => ''));
            $company->company_id = $id;

            $this->assertFalse($company->store());
            $this->assertSame('invalid', $company->getFailure());
            $this->assertArrayHasKey('company_id', $company->getError());
        }

        $q = new w2p_Database_Query();
        $q->addTable('companies');
        $q->addQuery('company_name');
        $q->addWhere('company_id IN (' . (int) $first->company_id . ', ' . (int) $second->company_id . ')');
        $this->assertSame(array('Failure Test Co', 'Failure Test Co'), $q->loadColumn());
    }

    public function testASuccessfulSaveHasNoFailure()
    {
        $company = $this->storedCompany();
        $this->assertNull($company->getFailure());
        $this->assertSame(array(), $company->getError());
    }

    public function testDatabaseErrorIsHiddenAndNamesTheField()
    {
        $company = new CCompany();
        $company->bind(array('company_name' => str_repeat('x', 300), 'company_owner' => 1, 'company_primary_url' => ''));

        $this->assertFalse($company->store());
        $this->assertSame('database', $company->getFailure());
        $errors = $company->getError();
        $this->assertSame(array('company_name', 'saveFailed'), array_keys($errors));
        $this->assertSame('Company Name is too long.', $errors['company_name']);
        $this->assertStringStartsWith('The item could not be saved.', $errors['saveFailed']);
        $this->assertStringNotContainsString('Data too long', implode(' ', $errors));
    }

    public function testStoreOrFailDoesNotHideDatabaseFailures()
    {
        $company = new CCompany();
        $company->bind(array('company_name' => str_repeat('x', 300), 'company_owner' => 1,
            'company_type' => 1, 'company_primary_url' => ''));

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Store failed (database).');

        $company->storeOrFail();
    }

    /**
     * store()'s line in the error log names the table, the id and the kind
     *   of error, never the SQL or the values.
     */
    public function testDatabaseErrorLogsOnlyTheTableTheIdAndTheKind()
    {
        $company = $this->storedCompany();
        $company->company_name = 'Secret ' . str_repeat('y', 300);

        $log = tempnam(sys_get_temp_dir(), 'w2plog');
        $previous = ini_set('error_log', $log);
        try {
            $this->assertFalse($company->store());
        } finally {
            ini_set('error_log', $previous);
        }
        $written = file_get_contents($log);
        unlink($log);

        $this->assertSame(1, preg_match('/CCompany::store failed:[^\n]*/', $written, $line));
        $this->assertSame('CCompany::store failed: companies, id ' . (int) $company->company_id . ': invalid value (1406)', $line[0]);
        // w2p_Database_Query's own failure line neither
        $this->assertStringContainsString('query failed: companies, id ' . (int) $company->company_id . ': invalid value (1406)', $written);
        $this->assertStringNotContainsString('Secret', $written);
        $this->assertStringNotContainsString('UPDATE', $written);
        $this->assertStringNotContainsString('Data too long', $written);
    }

    public function testRefusedTaskSaveSaysWhy()
    {
        list($result, $failure, $errors) = $this->refusedStore('CTask', array('task_id' => 999999, 'task_name' => 'Not mine'));
        $this->assertFalse($result);
        $this->assertSame('forbidden', $failure);
        $this->assertSame(array('noEditPermission'), array_keys($errors));

        list($result, $failure, $errors) = $this->refusedStore('CTask', array('task_name' => 'Not allowed'));
        $this->assertFalse($result);
        $this->assertSame('forbidden', $failure);
        $this->assertSame(array('noCreatePermission'), array_keys($errors));
    }

    public function testCanCreateSaysWhyItRefused()
    {
        $user = new CUser();
        $user->bind(array('user_username' => 'admin', 'user_password' => 'x'));

        $this->assertFalse($user->store());
        $this->assertSame('conflict', $user->getFailure());
        $this->assertSame(array('user_username' => 'A user with this username already exists'), $user->getError());
    }
}

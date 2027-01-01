<?php
/**
 * Tests for w2p_System_Session (#442).
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @category   w2p_System_Session_Test
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 * @link       http://www.web2project.net
 */

class w2p_System_SessionTest extends CommonSetup
{
    private const ID = 'unittestsession0000000000000001';

    protected function setUp(): void
    {
        parent::setUp();
        $this->deleteTestSessions();
        $q = new w2p_Database_Query();
        $q->addTable('sessions');
        $q->addInsert('session_id', self::ID);
        $q->addInsert('session_user', 0);
        $q->addInsert('session_data', 'secret|s:6:"stored";');
        $q->addInsert('session_created', $q->dbfnNowWithTZ());
        $q->addInsert('session_updated', $q->dbfnNowWithTZ());
        $q->exec();
    }

    protected function tearDown(): void
    {
        $this->deleteTestSessions();
        parent::tearDown();
    }

    private function deleteTestSessions(): void
    {
        $q = new w2p_Database_Query();
        $q->setDelete('sessions');
        $q->addWhere("session_id LIKE 'unittestsession%'");
        $q->exec();
    }

    public function testReadFindsTheSessionById(): void
    {
        $session = new w2p_System_Session();

        $this->assertSame('secret|s:6:"stored";', $session->read(self::ID));
    }

    /**
     * A quote in the id is part of the id, not the end of the SQL string, so
     *   it can't match another session.
     */
    public function testReadTreatsQuotesInTheIdAsText(): void
    {
        $session = new w2p_System_Session();

        $this->assertSame('', $session->read("nosuchsession' OR session_id LIKE 'unittestsession%"));
    }

    public function testDestroyRemovesOnlyTheNamedSession(): void
    {
        $session = new w2p_System_Session();
        $session->destroy("nosuchsession' OR session_id LIKE 'unittestsession%");

        $this->assertSame('secret|s:6:"stored";', $session->read(self::ID));

        $session->destroy(self::ID);
        $this->assertSame('', $session->read(self::ID));
    }

    public function testStartEnablesStrictSessionIdMode(): void
    {
        $original = ini_get('session.use_strict_mode');
        $session = new w2p_System_Session();
        try {
            $session->start();
            $this->assertSame('1', ini_get('session.use_strict_mode'));
        } finally {
            // Destroying it, rather than closing it, leaves no row behind.
            if (PHP_SESSION_ACTIVE === session_status()) {
                session_destroy();
            }
            ini_set('session.use_strict_mode', $original);
        }
    }
}

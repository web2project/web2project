<?php

class UserAuthenticationStateTest extends CommonSetup
{
    private int $userId;
    private $originalState;

    protected function setUp(): void
    {
        parent::setUp();

        if (!(new CUser())->isAuthenticationStateSchemaAvailable()) {
            $this->markTestSkipped('Authentication-state tests require migration 081.');
        }

        $query = new w2p_Database_Query();
        $query->addTable('users');
        $query->addQuery('user_id, user_status, user_auth_epoch, user_allow_local_login, user_password, user_last_login');
        $query->addWhere("user_username = 'admin'");
        $this->originalState = $query->loadHash();
        $this->userId = (int) $this->originalState['user_id'];
    }

    protected function tearDown(): void
    {
        if (is_array($this->originalState)) {
            $this->saveState($this->originalState);
        }
        parent::tearDown();
    }

    public function testSessionsBecomeStaleWhenDisabledOrAuthenticationEpochChanges(): void
    {
        $user = new CUser();
        $epoch = (int) $this->originalState['user_auth_epoch'];

        $this->assertTrue($user->isSessionCurrent($this->userId, 'active', $epoch));

        $this->saveState(array_merge($this->originalState, array('user_status' => 'disabled')));
        $this->assertFalse($user->isSessionCurrent($this->userId, 'active', $epoch));

        $this->saveState(array_merge($this->originalState, array('user_auth_epoch' => $epoch + 1)));
        $this->assertFalse($user->isSessionCurrent($this->userId, 'active', $epoch));
    }

    public function testSqlAuthenticationRejectsDisabledUsersAndLocalLoginOptOut(): void
    {
        $authenticator = new w2p_Authenticators_SQL();

        $this->saveState(array_merge($this->originalState, array('user_allow_local_login' => 0)));
        $this->assertFalse($authenticator->authenticate('admin', 'passwd'));

        $this->saveState(array_merge($this->originalState, array('user_status' => 'disabled')));
        $this->assertFalse($authenticator->authenticate('admin', 'passwd'));
    }

    public function testDisabledUsersCalendarTokensDoNotResolve(): void
    {
        $token = bin2hex(random_bytes(16));
        $query = new w2p_Database_Query();
        $query->addTable('user_feeds');
        $query->addInsert('feed_user', $this->userId);
        $query->addInsert('feed_token', $token);
        $this->assertNotFalse($query->exec());
        $query->clear();

        try {
            $user = new CUser();
            $this->assertSame($this->userId, $user->getIdByToken($token));
            $this->saveState(array_merge($this->originalState, array('user_status' => 'disabled')));
            $this->assertSame(0, $user->getIdByToken($token));
        } finally {
            $query->setDelete('user_feeds');
            $query->addWhere('feed_token = ' . $query->quote($token));
            $query->exec();
            $query->clear();
        }
    }

    public function testChangingPasswordIncrementsTheAuthenticationEpoch(): void
    {
        $GLOBALS['acl'] = new w2p_Mocks_Permissions();
        $user = new CUser();
        $this->assertTrue($user->load($this->userId));
        $user->user_password = 'new-password-for-test';

        $this->assertTrue($user->store());

        $query = new w2p_Database_Query();
        $query->addTable('users');
        $query->addQuery('user_auth_epoch');
        $query->addWhereEquals('user_id', $this->userId);
        $this->assertSame(
            (int) $this->originalState['user_auth_epoch'] + 1,
            (int) $query->loadResult()
        );
    }

    public function testRegisterLoginUpdatesLastLoginTime(): void
    {
        $originalRemoteAddress = $_SERVER['REMOTE_ADDR'] ?? null;
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
        $query = new w2p_Database_Query();
        $query->addTable('users');
        $query->addUpdate('user_last_login', '2000-01-01 00:00:00');
        $query->addWhereEquals('user_id', $this->userId);
        $query->exec();
        $app = null;

        try {
            $app = new w2p_Core_CAppUI();
            $app->user_id = $this->userId;
            $app->user_auth_state_available = true;
            $app->registerLogin();

            $query->clear();
            $query->addTable('users');
            $query->addQuery('user_last_login');
            $query->addWhereEquals('user_id', $this->userId);
            $this->assertNotSame('2000-01-01 00:00:00', $query->loadResult());
        } finally {
            $query->clear();
            if ($app && $app->last_insert_id > 0) {
                $query->setDelete('user_access_log');
                $query->addWhere('user_access_log_id = ' . (int) $app->last_insert_id);
                $query->exec();
                $query->clear();
            }
            if (null === $originalRemoteAddress) {
                unset($_SERVER['REMOTE_ADDR']);
            } else {
                $_SERVER['REMOTE_ADDR'] = $originalRemoteAddress;
            }
        }
    }

    private function saveState(array $state): void
    {
        $query = new w2p_Database_Query();
        $query->addTable('users');
        $query->addUpdate('user_status', $state['user_status']);
        $query->addUpdate('user_auth_epoch', (int) $state['user_auth_epoch']);
        $query->addUpdate('user_allow_local_login', (int) $state['user_allow_local_login']);
        $query->addUpdate('user_password', $state['user_password']);
        if (null === $state['user_last_login']) {
            $query->addUpdate('user_last_login', 'NULL', false, true);
        } else {
            $query->addUpdate('user_last_login', $state['user_last_login']);
        }
        $query->addWhereEquals('user_id', $this->userId);
        $this->assertNotFalse($query->exec());
        $query->clear();
    }
}

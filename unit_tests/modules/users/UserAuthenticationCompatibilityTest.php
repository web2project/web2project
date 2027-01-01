<?php

class UserAuthenticationCompatibilityTest extends CommonSetup
{
    private int $userId;

    protected function setUp(): void
    {
        parent::setUp();

        $query = new w2p_Database_Query();
        $query->addTable('users');
        $query->addQuery('user_id');
        $query->addWhere("user_username = 'admin'");
        $this->userId = (int) $query->loadResult();
    }

    public function testAuthenticationStateFallsBackBeforeMigration(): void
    {
        $user = new class extends CUser {
            public function isAuthenticationStateSchemaAvailable(): bool
            {
                return false;
            }
        };

        $this->assertTrue($user->isLoginEnabled($this->userId));
        $this->assertTrue($user->isLocalLoginAllowed($this->userId));
        $this->assertTrue($user->isSessionCurrent($this->userId, 'active', 0, false));
        $this->assertFalse($user->isSessionCurrent(99999999, 'active', 0, false));
    }

    public function testAppUiSessionStateWorksAcrossMigrationBoundary(): void
    {
        $context = w2p_Core_CAppUI::forUser($this->userId);
        $user = new CUser();

        $this->assertSame(
            $user->isAuthenticationStateSchemaAvailable(),
            $context->user_auth_state_available
        );
        $this->assertTrue($user->isSessionCurrent(
            $this->userId,
            (string) $context->user_status,
            (int) $context->user_auth_epoch,
            (bool) $context->user_auth_state_available
        ));
    }

    public function testLegacySessionUsesDefaultAuthenticationStateAfterMigration(): void
    {
        if (!(new CUser())->isAuthenticationStateSchemaAvailable()) {
            $this->markTestSkipped('Legacy sessions can be checked against migration 081 after upgrade.');
        }

        $query = new w2p_Database_Query();
        $query->addTable('users');
        $query->addQuery('user_status, user_auth_epoch');
        $query->addWhereEquals('user_id', $this->userId);
        $original = $query->loadHash();

        try {
            $query->addTable('users');
            $query->addUpdate('user_status', 'active');
            $query->addUpdate('user_auth_epoch', 0);
            $query->addWhereEquals('user_id', $this->userId);
            $this->assertNotFalse($query->exec());

            $this->assertTrue((new CUser())->isSessionCurrent($this->userId, 'active', 0, false));
        } finally {
            $query->clear();
            $query->addTable('users');
            $query->addUpdate('user_status', $original['user_status']);
            $query->addUpdate('user_auth_epoch', $original['user_auth_epoch']);
            $query->addWhereEquals('user_id', $this->userId);
            $query->exec();
            $query->clear();
        }
    }
}

<?php
/**
 * Tests for w2p_Authenticators_PasswordReset (#443).
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @category   w2p_Authenticators_PasswordReset_Test
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 * @link       http://www.web2project.net
 */

class w2p_Authenticators_PasswordResetTest extends CommonSetup
{
    /** @var w2p_Authenticators_PasswordReset */
    private $reset;

    /** @var string */
    private $savedPassword;

    protected function setUp(): void
    {
        parent::setUp();
        $this->reset = new w2p_Authenticators_PasswordReset();
        $this->reset->removeTokens(1);
        $this->savedPassword = (string) $this->query('SELECT user_password FROM users WHERE user_id = 1');
    }

    protected function tearDown(): void
    {
        $this->reset->removeTokens(1);
        $q = new w2p_Database_Query();
        $q->addTable('users');
        $q->addUpdate('user_password', $this->savedPassword);
        $q->addWhere('user_id = 1');
        $q->exec();
        parent::tearDown();
    }

    private function query(string $sql): mixed
    {
        $q = new w2p_Database_Query();

        return $q->_db->GetOne($sql);
    }

    private function adminEmail(): string
    {
        return (string) $this->query('SELECT contact_email FROM contacts JOIN users ON user_contact = contact_id WHERE user_id = 1');
    }

    public function testFindUserNeedsTheUsernameAndTheEmailOfTheSameAccount(): void
    {
        $email = $this->adminEmail();
        $this->assertNotSame('', $email, 'the test database should give admin an e-mail address');

        $this->assertSame(1, $this->reset->findUser('admin', $email));
        $this->assertSame(1, $this->reset->findUser('admin', strtoupper($email)), 'e-mail addresses are compared without case');
        $this->assertSame(0, $this->reset->findUser('admin', 'someone-else@example.com'));
        $this->assertSame(0, $this->reset->findUser('no-such-user', $email));
        $this->assertSame(0, $this->reset->findUser('', ''));
    }

    public function testOnlyTheHashOfTheTokenIsStored(): void
    {
        $token = $this->reset->createToken(1);

        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $token);
        $this->assertSame(0, (int) $this->query("SELECT COUNT(*) FROM password_resets WHERE reset_token_hash = '" . $token . "'"));
        $this->assertSame(1, (int) $this->query("SELECT COUNT(*) FROM password_resets WHERE reset_token_hash = '"
            . w2p_Authenticators_PasswordReset::hash($token) . "'"));
        $this->assertSame(1, $this->reset->userForToken($token));
    }

    public function testATokenExpires(): void
    {
        $now = time();
        $token = $this->reset->createToken(1, $now);

        $this->assertSame(1, $this->reset->userForToken($token, $now + w2p_Authenticators_PasswordReset::LIFETIME - 1));
        $this->assertSame(0, $this->reset->userForToken($token, $now + w2p_Authenticators_PasswordReset::LIFETIME + 1));
    }

    public function testUnknownAndMalformedTokensFindNoUser(): void
    {
        $this->assertSame(0, $this->reset->userForToken(str_repeat('a', 64)));
        $this->assertSame(0, $this->reset->userForToken("' OR 1=1 -- "));
        $this->assertSame(0, $this->reset->userForToken(''));
    }

    public function testOnlyOneLinkIsSentPerThrottlePeriodAndTheNewestReplacesTheOld(): void
    {
        $now = time();
        $first = $this->reset->createToken(1, $now);
        $this->assertNotSame('', $first);

        $this->assertSame('', $this->reset->createToken(1, $now + 10), 'a second request right away sends nothing');

        $second = $this->reset->createToken(1, $now + w2p_Authenticators_PasswordReset::THROTTLE + 1);
        $this->assertNotSame('', $second);
        $this->assertSame(0, $this->reset->userForToken($first, $now + w2p_Authenticators_PasswordReset::THROTTLE + 2),
            'the older link stops working');
        $this->assertSame(1, $this->reset->userForToken($second, $now + w2p_Authenticators_PasswordReset::THROTTLE + 2));
    }

    public function testResetPasswordChecksTheTokenAndThePassword(): void
    {
        $token = $this->reset->createToken(1);

        $this->assertNotSame('', $this->reset->resetPassword(str_repeat('b', 64), 'Secret123', 'Secret123'));
        $this->assertNotSame('', $this->reset->resetPassword($token, 'Secret123', 'Secret124'));
        $this->assertNotSame('', $this->reset->resetPassword($token, 'ab', 'ab'));
        $this->assertSame($this->savedPassword, (string) $this->query('SELECT user_password FROM users WHERE user_id = 1'),
            'a refused reset leaves the password alone');
        $this->assertSame(1, $this->reset->userForToken($token), 'a refused reset keeps the link working');
    }

    public function testResetPasswordSetsThePasswordAndUsesUpTheToken(): void
    {
        $token = $this->reset->createToken(1);

        $this->assertSame('', $this->reset->resetPassword($token, 'Secret123', 'Secret123'));
        $this->assertTrue(password_verify('Secret123', (string) $this->query('SELECT user_password FROM users WHERE user_id = 1')));
        $this->assertSame(0, $this->reset->userForToken($token));
        $this->assertNotSame('', $this->reset->resetPassword($token, 'Other456', 'Other456'), 'a link works once');
    }
}

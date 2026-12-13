<?php

require_once W2P_BASE_DIR . '/src/Security/SecretScope.php';
require_once W2P_BASE_DIR . '/src/Security/SecretProvider.php';
require_once W2P_BASE_DIR . '/src/Security/SecretStore.php';

class w2p_TestSecretProvider implements \Web2project\Security\SecretProvider
{
    public $records = array();

    public function read(\Web2project\Security\SecretScope $scope, string $name): ?array
    {
        return $this->records[$this->key($scope, $name)] ?? null;
    }

    public function write(
        \Web2project\Security\SecretScope $scope,
        string $name,
        string $kind,
        string $ciphertext,
        int $keyVersion
    ): void {
        $this->records[$this->key($scope, $name)] = array(
            'ciphertext' => $ciphertext,
            'keyVersion' => $keyVersion,
            'kind' => $kind,
        );
    }

    public function delete(\Web2project\Security\SecretScope $scope, string $name): void
    {
        unset($this->records[$this->key($scope, $name)]);
    }

    private function key(\Web2project\Security\SecretScope $scope, string $name): string
    {
        return $scope->getType() . ':' . $scope->getOwnerId() . ':' . $name;
    }
}

class SecretStoreTest extends \PHPUnit\Framework\TestCase
{
    private $originalKey;
    private $originalTestSecret;

    protected function setUp(): void
    {
        $this->originalKey = getenv('W2P_APP_KEY');
        $this->originalTestSecret = getenv('W2P_TEST_SECRET');
        putenv('W2P_APP_KEY=' . base64_encode(random_bytes(SODIUM_CRYPTO_SECRETBOX_KEYBYTES)));
    }

    protected function tearDown(): void
    {
        if (false === $this->originalKey) {
            putenv('W2P_APP_KEY');
        } else {
            putenv('W2P_APP_KEY=' . $this->originalKey);
        }
        if (false === $this->originalTestSecret) {
            putenv('W2P_TEST_SECRET');
        } else {
            putenv('W2P_TEST_SECRET=' . $this->originalTestSecret);
        }
    }

    public function testSecretsAreEncryptedAndBoundToTheirScopeAndName(): void
    {
        $provider = new w2p_TestSecretProvider();
        $store = new \Web2project\Security\SecretStore($provider);
        $application = \Web2project\Security\SecretScope::application();
        $user = \Web2project\Security\SecretScope::user(12);

        $store->put($application, 'service.api_key', 'application-secret', 'api_key');
        $store->put($user, 'service.api_key', 'user-secret', 'api_key');

        $applicationRecord = $provider->records['application:0:service.api_key'];
        $this->assertStringNotContainsString('application-secret', $applicationRecord['ciphertext']);
        $this->assertSame('application-secret', $store->get($application, 'service.api_key'));
        $this->assertSame('user-secret', $store->get($user, 'service.api_key'));
        $this->assertNull($store->get($application, 'missing'));
        $provider->records['application:0:service.api_key.copy'] = $applicationRecord;
        $this->expectException(\RuntimeException::class);
        $store->get($application, 'service.api_key.copy');
    }

    public function testEnvironmentReferencesResolveAndMissingValuesFail(): void
    {
        putenv('W2P_TEST_SECRET=from-environment');
        $store = new \Web2project\Security\SecretStore(new w2p_TestSecretProvider());

        $this->assertSame('from-environment', $store->resolve('env:W2P_TEST_SECRET'));
        $this->expectException(\RuntimeException::class);
        $store->resolve('env:W2P_TEST_SECRET_MISSING');
    }
}

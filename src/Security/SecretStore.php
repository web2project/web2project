<?php

namespace Web2project\Security;

use InvalidArgumentException;
use RuntimeException;

/**
 * Encrypts secrets (such as the LDAP bind password) with the W2P_APP_KEY
 * sodium key before a SecretProvider stores them, and decrypts them on the
 * way back. Each secret gets its own key, derived from W2P_APP_KEY, its scope
 * and its name. A stored value of "env:NAME" is read from that environment
 * variable instead.
 */
final class SecretStore
{
    private const KEY_VERSION = 1;
    private const ENV_PREFIX = 'env:';

    private SecretProvider $provider;

    /**
     * @param SecretProvider|null $provider where to keep the secrets; the database when null
     */
    public function __construct(?SecretProvider $provider = null)
    {
        $this->provider = $provider ?? new DatabaseSecretProvider();
    }

    /**
     * Whether W2P_APP_KEY is set to a usable key and sodium is loaded.
     */
    public static function hasValidKey(): bool
    {
        $key = self::configuredKey();
        if (null === $key || !extension_loaded('sodium')) {
            return false;
        }

        $decoded = base64_decode($key, true);

        return false !== $decoded && SODIUM_CRYPTO_SECRETBOX_KEYBYTES === strlen($decoded);
    }

    /**
     * The secret's value, or null when it isn't stored.
     *
     * @throws RuntimeException when it can't be decrypted, or names an
     *   environment variable that isn't set
     */
    public function get(SecretScope $scope, string $name): ?string
    {
        self::validateName($name);
        $record = $this->provider->read($scope, $name);
        if (null === $record) {
            return null;
        }
        if (self::KEY_VERSION !== $record['keyVersion']) {
            throw new RuntimeException('The stored secret uses an unsupported encryption version.');
        }

        $encoded = base64_decode($record['ciphertext'], true);
        if (false === $encoded || strlen($encoded) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            throw new RuntimeException('The stored secret is invalid.');
        }

        $nonce = substr($encoded, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $ciphertext = substr($encoded, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $plaintext = sodium_crypto_secretbox_open($ciphertext, $nonce, self::key($scope, $name));
        if (false === $plaintext) {
            throw new RuntimeException('The stored secret could not be decrypted.');
        }

        return $this->resolve($plaintext);
    }

    /**
     * Encrypts and stores a secret, replacing any already stored.
     *
     * @param string $kind what the secret is: a short lowercase identifier
     *
     * @throws InvalidArgumentException for a bad name or kind
     * @throws RuntimeException without sodium or a valid W2P_APP_KEY
     */
    public function put(SecretScope $scope, string $name, string $value, string $kind = 'credential'): void
    {
        self::validateName($name);
        if (!preg_match('/^[a-z][a-z0-9_-]{0,31}$/', $kind)) {
            throw new InvalidArgumentException('Secret kind must be a short lowercase identifier.');
        }

        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $ciphertext = sodium_crypto_secretbox($value, $nonce, self::key($scope, $name));
        $envelope = base64_encode($nonce . $ciphertext);
        $this->provider->write($scope, $name, $kind, $envelope, self::KEY_VERSION);
    }

    /**
     * Removes a stored secret.
     */
    public function delete(SecretScope $scope, string $name): void
    {
        self::validateName($name);
        $this->provider->delete($scope, $name);
    }

    /**
     * Resolves an environment reference; ordinary values are returned as-is
     * for compatibility with settings saved before the secret store existed.
     */
    public function resolve(string $value): string
    {
        if (0 !== strpos($value, self::ENV_PREFIX)) {
            return $value;
        }

        $name = substr($value, strlen(self::ENV_PREFIX));
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name)) {
            throw new InvalidArgumentException('Environment references must name a valid environment variable.');
        }

        $resolved = getenv($name);
        if (false === $resolved) {
            throw new RuntimeException('A referenced secret environment variable is not configured.');
        }

        return $resolved;
    }

    /**
     * This secret's own key: W2P_APP_KEY hashed with its scope and name.
     */
    private static function key(SecretScope $scope, string $name): string
    {
        if (!extension_loaded('sodium')) {
            throw new RuntimeException('The sodium extension is required to use stored secrets.');
        }

        $configured = self::configuredKey();
        $key = null === $configured ? false : base64_decode($configured, true);
        if (false === $key || SODIUM_CRYPTO_SECRETBOX_KEYBYTES !== strlen($key)) {
            throw new RuntimeException('W2P_APP_KEY must be a base64-encoded sodium secretbox key.');
        }

        $context = $scope->getType() . "\0" . $scope->getOwnerId() . "\0" . $name;

        return sodium_crypto_generichash($context, $key, SODIUM_CRYPTO_SECRETBOX_KEYBYTES);
    }

    /**
     * W2P_APP_KEY from the environment, else from config.php; null when unset.
     */
    private static function configuredKey(): ?string
    {
        $environment = getenv('W2P_APP_KEY');
        if (false !== $environment) {
            return $environment;
        }

        $config = $GLOBALS['w2Pconfig'] ?? array();

        return isset($config['W2P_APP_KEY']) ? (string) $config['W2P_APP_KEY'] : null;
    }

    /**
     * @throws InvalidArgumentException unless $name is 1-128 letters, digits, '.', '_' or '-'
     */
    private static function validateName(string $name): void
    {
        if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,127}$/', $name)) {
            throw new InvalidArgumentException('Secret names must be non-empty identifiers of at most 128 characters.');
        }
    }
}

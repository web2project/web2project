<?php

namespace Web2project\Security;

/**
 * Where SecretStore keeps encrypted secrets. DatabaseSecretProvider, the
 * default, uses the app_secrets table; a provider only ever sees ciphertext.
 */
interface SecretProvider
{
    /**
     * The stored ciphertext of a secret, or null when there is none.
     *
     * @return array{ciphertext: string, keyVersion: int}|null
     */
    public function read(SecretScope $scope, string $name): ?array;

    /**
     * Stores a secret's ciphertext, replacing any already stored.
     *
     * @param string $kind       what the secret is, such as "credential"
     * @param string $ciphertext base64 of the nonce and the encrypted value
     * @param int    $keyVersion the encryption scheme's version
     */
    public function write(
        SecretScope $scope,
        string $name,
        string $kind,
        string $ciphertext,
        int $keyVersion
    ): void;

    /**
     * Removes a secret; removing one that isn't stored is not an error.
     */
    public function delete(SecretScope $scope, string $name): void;
}

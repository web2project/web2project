<?php

namespace Web2project\Security;

interface SecretProvider
{
    /**
     * @return array{ciphertext: string, keyVersion: int}|null
     */
    public function read(SecretScope $scope, string $name): ?array;

    public function write(
        SecretScope $scope,
        string $name,
        string $kind,
        string $ciphertext,
        int $keyVersion
    ): void;

    public function delete(SecretScope $scope, string $name): void;
}

<?php

namespace Web2project\Security;

use RuntimeException;

/**
 * Keeps secrets in the app_secrets table (migration 081).
 */
final class DatabaseSecretProvider implements SecretProvider
{
    /**
     * @throws RuntimeException when the query fails
     */
    public function read(SecretScope $scope, string $name): ?array
    {
        $query = new \w2p_Database_Query();
        $query->addTable('app_secrets');
        $query->addQuery('secret_ciphertext, secret_key_version');
        $query->addWhere('secret_scope = ' . $query->quote($scope->getType()));
        $query->addWhere('secret_owner_id = ' . $scope->getOwnerId());
        $query->addWhere('secret_name = ' . $query->quote($name));

        $result = $query->exec(ADODB_FETCH_ASSOC);
        if (!$result) {
            $query->clear();
            throw new RuntimeException('The secret could not be read from the database.');
        }

        $row = $query->fetchRow();
        $query->clear();
        if (!$row) {
            return null;
        }

        return array(
            'ciphertext' => (string) $row['secret_ciphertext'],
            'keyVersion' => (int) $row['secret_key_version'],
        );
    }

    /**
     * @throws RuntimeException when the query fails
     */
    public function write(
        SecretScope $scope,
        string $name,
        string $kind,
        string $ciphertext,
        int $keyVersion
    ): void {
        $query = new \w2p_Database_Query();
        $query->addTable('app_secrets');
        $query->addReplace('secret_scope', $scope->getType());
        $query->addReplace('secret_owner_id', $scope->getOwnerId());
        $query->addReplace('secret_name', $name);
        $query->addReplace('secret_kind', $kind);
        $query->addReplace('secret_ciphertext', $ciphertext);
        $query->addReplace('secret_key_version', $keyVersion);
        $query->addReplace('secret_updated_at', $query->dbfnNow(), false, true);

        if (!$query->exec()) {
            $query->clear();
            throw new RuntimeException('The secret could not be written to the database.');
        }
        $query->clear();
    }

    /**
     * @throws RuntimeException when the query fails
     */
    public function delete(SecretScope $scope, string $name): void
    {
        $query = new \w2p_Database_Query();
        $query->setDelete('app_secrets');
        $query->addWhere('secret_scope = ' . $query->quote($scope->getType()));
        $query->addWhere('secret_owner_id = ' . $scope->getOwnerId());
        $query->addWhere('secret_name = ' . $query->quote($name));

        if (!$query->exec()) {
            $query->clear();
            throw new RuntimeException('The secret could not be deleted from the database.');
        }
        $query->clear();
    }
}

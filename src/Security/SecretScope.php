<?php

namespace Web2project\Security;

use InvalidArgumentException;

/**
 * Whose secret it is: the application's (owner 0) or one user's.
 */
final class SecretScope
{
    /**
     * Use application() or user().
     */
    private function __construct(
        private string $type,
        private int $ownerId
    ) {
    }

    /**
     * The scope for secrets the whole installation shares.
     */
    public static function application(): self
    {
        return new self('application', 0);
    }

    /**
     * The scope for one user's secrets.
     *
     * @throws InvalidArgumentException when $userId isn't a valid user id
     */
    public static function user(int $userId): self
    {
        if ($userId < 1) {
            throw new InvalidArgumentException('A user-scoped secret needs a valid user id.');
        }

        return new self('user', $userId);
    }

    /**
     * "application" or "user".
     */
    public function getType(): string
    {
        return $this->type;
    }

    /**
     * The user id, or 0 for the application.
     */
    public function getOwnerId(): int
    {
        return $this->ownerId;
    }
}

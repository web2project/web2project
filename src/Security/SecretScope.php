<?php

namespace Web2project\Security;

use InvalidArgumentException;

final class SecretScope
{
    private function __construct(
        private string $type,
        private int $ownerId
    ) {
    }

    public static function application(): self
    {
        return new self('application', 0);
    }

    public static function user(int $userId): self
    {
        if ($userId < 1) {
            throw new InvalidArgumentException('A user-scoped secret needs a valid user id.');
        }

        return new self('user', $userId);
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getOwnerId(): int
    {
        return $this->ownerId;
    }
}

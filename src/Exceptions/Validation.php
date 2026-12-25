<?php

namespace Web2project\Exceptions;

/**
 * Thrown by the *OrFail() methods when a record fails its checks; getErrors() lists them.
 */
class Validation extends \RuntimeException
{
    /**
     * @var array<int|string, string>
     */
    private array $errors;

    /**
     * @param array<int|string, string> $errors
     */
    public function __construct(array $errors)
    {
        $this->errors = $errors;
        parent::__construct('Validation failed.');
    }

    /**
     * @return array<int|string, string>
     */
    public function getErrors(): array
    {
        return $this->errors;
    }
}

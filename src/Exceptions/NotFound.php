<?php

namespace Web2project\Exceptions;

/**
 * Thrown by the *OrFail() methods and CAppUI::forUser() when the record does not exist.
 */
class NotFound extends \RuntimeException
{
}

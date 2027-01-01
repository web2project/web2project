<?php

namespace Web2project\Exceptions;

/**
 * Thrown by the *OrFail() methods when a save conflicts with what is stored (a duplicate key).
 */
class Conflict extends \RuntimeException
{
}

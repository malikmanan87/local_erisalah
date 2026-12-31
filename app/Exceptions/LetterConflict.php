<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * The letter is no longer in the state the user saw. The message is a language key.
 */
class LetterConflict extends RuntimeException
{
}

<?php

declare(strict_types=1);

namespace EugeneErg\MessageFormat2\Exceptions;

use LogicException;

/**
 * A message that is not valid.
 */
abstract class MessageFormatException extends LogicException
{
    /**
     * The error type of the specification: "syntax-error", "duplicate-declaration" ….
     */
    abstract public function type(): string;
}

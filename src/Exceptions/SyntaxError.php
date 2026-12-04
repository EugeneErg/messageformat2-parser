<?php

declare(strict_types=1);

namespace EugeneErg\MessageFormat2\Exceptions;

use EugeneErg\PegParser\Exceptions\ParseException;

/**
 * The message is not well-formed. The previous exception says where and what was expected.
 */
final class SyntaxError extends MessageFormatException
{
    public const TYPE = 'syntax-error';

    public static function at(ParseException $exception): self
    {
        return new self('Syntax error: ' . $exception->getMessage(), 0, $exception);
    }

    public function type(): string
    {
        return self::TYPE;
    }
}

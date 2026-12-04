<?php

declare(strict_types=1);

namespace EugeneErg\MessageFormat2\DataModel;

use JsonSerializable;
use Stringable;

/**
 * .input {$name …} or .local $name = {…}.
 */
abstract readonly class Declaration implements JsonSerializable, Stringable
{
    /**
     * @param string $name the variable, without $
     */
    public function __construct(public string $name, public Expression $value)
    {
    }

    /**
     * Declarations, one per line, with a line break after the last.
     *
     * @param list<Declaration> $declarations
     */
    public static function all(array $declarations): string
    {
        return implode('', array_map(static fn (self $declaration): string => $declaration . "\n", $declarations));
    }
}

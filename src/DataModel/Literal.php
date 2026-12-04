<?php

declare(strict_types=1);

namespace EugeneErg\MessageFormat2\DataModel;

use JsonSerializable;
use Stringable;

/**
 * A literal, quoted |like this| or not: its value with escapes resolved.
 */
final readonly class Literal implements JsonSerializable, Stringable
{
    public function __construct(public string $value)
    {
    }

    /**
     * Unquoted when the value is a valid unquoted literal, otherwise |quoted| with \ and | escaped.
     */
    public function __toString(): string
    {
        return Syntax::isUnquotedLiteral($this->value)
            ? $this->value
            : '|' . str_replace(['\\', '|'], ['\\\\', '\\|'], $this->value) . '|';
    }

    /**
     * @return array{type: 'literal', value: string}
     */
    public function jsonSerialize(): array
    {
        return ['type' => 'literal', 'value' => $this->value];
    }
}

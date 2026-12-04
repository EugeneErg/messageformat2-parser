<?php

declare(strict_types=1);

namespace EugeneErg\MessageFormat2\DataModel;

use JsonSerializable;
use Stringable;

/**
 * $name.
 */
final readonly class VariableRef implements JsonSerializable, Stringable
{
    /**
     * @param string $name without $
     */
    public function __construct(public string $name)
    {
    }

    public function __toString(): string
    {
        return '$' . $this->name;
    }

    /**
     * @return array{type: 'variable', name: string}
     */
    public function jsonSerialize(): array
    {
        return ['type' => 'variable', 'name' => $this->name];
    }
}

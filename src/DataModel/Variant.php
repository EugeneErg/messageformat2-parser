<?php

declare(strict_types=1);

namespace EugeneErg\MessageFormat2\DataModel;

use JsonSerializable;
use Stringable;

/**
 * one * {{…}}: keys, one per selector, and the pattern chosen when they match.
 */
final readonly class Variant implements JsonSerializable, Stringable
{
    /**
     * @var non-empty-list<CatchallKey|Literal>
     */
    public array $keys;

    /**
     * @param non-empty-list<CatchallKey|Literal> $keys
     */
    public function __construct(array $keys, public Pattern $value)
    {
        $this->keys = $keys;
    }

    public function __toString(): string
    {
        return implode(' ', array_map(strval(...), $this->keys)) . ' {{' . $this->value . '}}';
    }

    /**
     * @return array{keys: list<CatchallKey|Literal>, value: Pattern}
     */
    public function jsonSerialize(): array
    {
        return ['keys' => $this->keys, 'value' => $this->value];
    }
}

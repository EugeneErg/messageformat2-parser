<?php

declare(strict_types=1);

namespace EugeneErg\MessageFormat2\DataModel;

use JsonSerializable;
use Stringable;

/**
 * The key * that matches any value.
 */
final readonly class CatchallKey implements JsonSerializable, Stringable
{
    public function __toString(): string
    {
        return '*';
    }

    /**
     * @return array{type: '*'}
     */
    public function jsonSerialize(): array
    {
        return ['type' => '*'];
    }
}

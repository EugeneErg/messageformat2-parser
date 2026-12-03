<?php

declare(strict_types=1);

namespace EugeneErg\MessageFormat2\DataModel;

use JsonSerializable;
use Stringable;

/**
 * :number minimumFractionDigits=2: a function with its options.
 */
final readonly class FunctionRef implements JsonSerializable, Stringable
{
    /**
     * @var array<string, Literal|VariableRef>
     */
    public array $options;

    /**
     * @param string $name without :, with a namespace if any ("ns:func")
     * @param array<string, Literal|VariableRef> $options
     */
    public function __construct(public string $name, array $options = [])
    {
        $this->options = $options;
    }

    public function __toString(): string
    {
        return ':' . $this->name . Syntax::options($this->options);
    }

    /**
     * @return array{type: 'function', name: string, options: object}
     */
    public function jsonSerialize(): array
    {
        return ['type' => 'function', 'name' => $this->name, 'options' => (object) $this->options];
    }
}

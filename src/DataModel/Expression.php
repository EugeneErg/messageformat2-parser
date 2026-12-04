<?php

declare(strict_types=1);

namespace EugeneErg\MessageFormat2\DataModel;

use JsonSerializable;
use Stringable;

/**
 * {$count :number}, {|text|}, {:datetime}: an argument, a function, or both, and attributes.
 */
final readonly class Expression implements JsonSerializable, Stringable
{
    /**
     * @var array<string, Literal|true>
     */
    public array $attributes;

    /**
     * @param array<string, Literal|true> $attributes @name or @name=value
     */
    public function __construct(
        public Literal|VariableRef|null $arg = null,
        public FunctionRef|null $function = null,
        array $attributes = [],
    ) {
        $this->attributes = $attributes;
    }

    public function __toString(): string
    {
        $parts = array_filter([$this->arg, $this->function], static fn (Stringable|null $part): bool => $part !== null);

        return '{' . implode(' ', array_map(strval(...), $parts)) . Syntax::attributes($this->attributes) . '}';
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        $result = ['type' => 'expression'];

        if ($this->arg !== null) {
            $result['arg'] = $this->arg;
        }

        if ($this->function !== null) {
            $result['function'] = $this->function;
        }

        $result['attributes'] = (object) $this->attributes;

        return $result;
    }
}

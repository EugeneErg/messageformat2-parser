<?php

declare(strict_types=1);

namespace EugeneErg\MessageFormat2\DataModel;

/**
 * .input {$count :number}: an argument of the message, annotated.
 */
final readonly class InputDeclaration extends Declaration
{
    public function __toString(): string
    {
        return '.input ' . $this->value;
    }

    /**
     * @return array{type: 'input', name: string, value: Expression}
     */
    public function jsonSerialize(): array
    {
        return ['type' => 'input', 'name' => $this->name, 'value' => $this->value];
    }
}

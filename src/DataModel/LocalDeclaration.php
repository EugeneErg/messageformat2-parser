<?php

declare(strict_types=1);

namespace EugeneErg\MessageFormat2\DataModel;

/**
 * .local $price = {$amount :number style=currency}: a variable of the message itself.
 */
final readonly class LocalDeclaration extends Declaration
{
    public function __toString(): string
    {
        return '.local $' . $this->name . ' = ' . $this->value;
    }

    /**
     * @return array{type: 'local', name: string, value: Expression}
     */
    public function jsonSerialize(): array
    {
        return ['type' => 'local', 'name' => $this->name, 'value' => $this->value];
    }
}

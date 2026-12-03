<?php

declare(strict_types=1);

namespace EugeneErg\MessageFormat2\DataModel;

/**
 * A message that chooses a variant: ".input {$n :number} .match $n one {{…}} * {{…}}".
 */
final readonly class SelectMessage implements Message
{
    /**
     * @var list<Declaration>
     */
    public array $declarations;

    /**
     * @var non-empty-list<VariableRef>
     */
    public array $selectors;

    /**
     * @var non-empty-list<Variant>
     */
    public array $variants;

    /**
     * @param list<Declaration> $declarations
     * @param non-empty-list<VariableRef> $selectors
     * @param non-empty-list<Variant> $variants
     */
    public function __construct(array $declarations, array $selectors, array $variants)
    {
        $this->declarations = $declarations;
        $this->selectors = $selectors;
        $this->variants = $variants;
    }

    public function __toString(): string
    {
        return Declaration::all($this->declarations)
            . '.match ' . implode(' ', array_map(strval(...), $this->selectors))
            . "\n" . implode("\n", array_map(strval(...), $this->variants));
    }

    public function declarations(): array
    {
        return $this->declarations;
    }

    /**
     * @return array{type: 'select', declarations: list<Declaration>, selectors: list<VariableRef>, variants: list<Variant>}
     */
    public function jsonSerialize(): array
    {
        return [
            'type' => 'select',
            'declarations' => $this->declarations,
            'selectors' => $this->selectors,
            'variants' => $this->variants,
        ];
    }
}

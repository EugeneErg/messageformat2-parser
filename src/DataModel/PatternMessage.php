<?php

declare(strict_types=1);

namespace EugeneErg\MessageFormat2\DataModel;

/**
 * A message with one pattern: "Hello, {$name}!" or ".input {$n :number} {{{$n} items}}".
 */
final readonly class PatternMessage implements Message
{
    /**
     * @var list<Declaration>
     */
    public array $declarations;

    /**
     * @param list<Declaration> $declarations
     */
    public function __construct(public Pattern $pattern, array $declarations = [])
    {
        $this->declarations = $declarations;
    }

    /**
     * A simple message when it can be one: no declarations, and a pattern that does not start
     * with a dot or white space; otherwise the pattern is quoted: {{…}}.
     */
    public function __toString(): string
    {
        $simple = $this->declarations === [] && !$this->pattern->needsQuoting();

        return $simple
            ? (string) $this->pattern
            : Declaration::all($this->declarations) . '{{' . $this->pattern . '}}';
    }

    public function declarations(): array
    {
        return $this->declarations;
    }

    /**
     * @return array{type: 'message', declarations: list<Declaration>, pattern: Pattern}
     */
    public function jsonSerialize(): array
    {
        return ['type' => 'message', 'declarations' => $this->declarations, 'pattern' => $this->pattern];
    }
}

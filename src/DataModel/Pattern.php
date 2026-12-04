<?php

declare(strict_types=1);

namespace EugeneErg\MessageFormat2\DataModel;

use JsonSerializable;
use Stringable;

use function is_string;

/**
 * Text and placeholders, in order.
 */
final readonly class Pattern implements JsonSerializable, Stringable
{
    /**
     * @var list<Expression|Markup|string>
     */
    public array $parts;

    /**
     * @param list<Expression|Markup|string> $parts non-empty strings of text, expressions and markup
     */
    public function __construct(array $parts = [])
    {
        $this->parts = $parts;
    }

    public function __toString(): string
    {
        return implode('', array_map(
            static fn (string|Expression|Markup $part): string => is_string($part)
                ? str_replace(['\\', '{', '}'], ['\\\\', '\\{', '\\}'], $part)
                : (string) $part,
            $this->parts,
        ));
    }

    /**
     * Whether the pattern cannot stand as a simple message: it starts with a dot or with white
     * space followed by one, or with {{.
     */
    public function needsQuoting(): bool
    {
        $first = $this->parts[0] ?? null;

        return is_string($first) && preg_match('{^[\\t\\n\\r \\x{3000}\\x{61C}\\x{200E}\\x{200F}\\x{2066}-\\x{2069}]*+\\.}u', $first) === 1;
    }

    /**
     * @return list<Expression|Markup|string>
     */
    public function jsonSerialize(): array
    {
        return $this->parts;
    }
}

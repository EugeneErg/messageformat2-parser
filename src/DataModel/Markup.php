<?php

declare(strict_types=1);

namespace EugeneErg\MessageFormat2\DataModel;

use JsonSerializable;
use Stringable;

/**
 * {#b}, {/b}, {#img src=|x.png| /}: markup that opens, closes or stands alone.
 */
final readonly class Markup implements JsonSerializable, Stringable
{
    public const OPEN = 'open';

    public const STANDALONE = 'standalone';

    public const CLOSE = 'close';

    /**
     * @var array<string, Literal|VariableRef>
     */
    public array $options;

    /**
     * @var array<string, Literal|true>
     */
    public array $attributes;

    /**
     * @param self::CLOSE|self::OPEN|self::STANDALONE $kind
     * @param array<string, Literal|VariableRef> $options
     * @param array<string, Literal|true> $attributes
     */
    public function __construct(public string $kind, public string $name, array $options = [], array $attributes = [])
    {
        $this->options = $options;
        $this->attributes = $attributes;
    }

    public function __toString(): string
    {
        return '{' . ($this->kind === self::CLOSE ? '/' : '#') . $this->name
            . Syntax::options($this->options) . Syntax::attributes($this->attributes)
            . ($this->kind === self::STANDALONE ? ' /' : '') . '}';
    }

    /**
     * @return array{type: 'markup', kind: string, name: string, options: object, attributes: object}
     */
    public function jsonSerialize(): array
    {
        return [
            'type' => 'markup',
            'kind' => $this->kind,
            'name' => $this->name,
            'options' => (object) $this->options,
            'attributes' => (object) $this->attributes,
        ];
    }
}

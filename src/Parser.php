<?php

declare(strict_types=1);

namespace EugeneErg\MessageFormat2;

use EugeneErg\MessageFormat2\DataModel\CatchallKey;
use EugeneErg\MessageFormat2\DataModel\Declaration;
use EugeneErg\MessageFormat2\DataModel\Expression;
use EugeneErg\MessageFormat2\DataModel\FunctionRef;
use EugeneErg\MessageFormat2\DataModel\InputDeclaration;
use EugeneErg\MessageFormat2\DataModel\Literal;
use EugeneErg\MessageFormat2\DataModel\LocalDeclaration;
use EugeneErg\MessageFormat2\DataModel\Markup;
use EugeneErg\MessageFormat2\DataModel\Message;
use EugeneErg\MessageFormat2\DataModel\Pattern;
use EugeneErg\MessageFormat2\DataModel\PatternMessage;
use EugeneErg\MessageFormat2\DataModel\SelectMessage;
use EugeneErg\MessageFormat2\DataModel\VariableRef;
use EugeneErg\MessageFormat2\DataModel\Variant;
use EugeneErg\MessageFormat2\Exceptions\DataModelError;
use EugeneErg\MessageFormat2\Exceptions\MessageFormatException;
use EugeneErg\MessageFormat2\Exceptions\SyntaxError;
use EugeneErg\PegParser\Exceptions\ParseException;
use EugeneErg\PegParser\Nodes\Node;
use EugeneErg\PegParser\Nodes\Token;
use EugeneErg\PegParser\Parser as PegParser;
use LogicException;

use function assert;

/**
 * Reads a MessageFormat 2 message into the data model.
 *
 *     $message = (new Parser())->parse('.input {$count :number} .match $count one {{One item}} * {{{$count} items}}');
 *     $message instanceof SelectMessage;   // true
 *     json_encode($message);               // the interchange data model of the specification
 *     (string) $message;                   // the message written back
 */
final class Parser
{
    /**
     * @param array<string, Literal|VariableRef> $options
     *
     * @return array<string, Literal|VariableRef>
     */
    private static function option(Node $option, array $options): array
    {
        $name = self::identifier(self::token($option->children[0] ?? null));
        $value = self::token($option->children[1] ?? null);

        foreach (array_keys($options) as $existing) {
            if (Normalizer::nfc($existing) === Normalizer::nfc($name)) {
                throw DataModelError::duplicateOptionName($name);
            }
        }

        $options[$name] = $value->name === Grammar::VARIABLE ? new VariableRef(self::name($value)) : self::literal($value);

        return $options;
    }

    /**
     * @param array<string, Literal|true> $attributes
     *
     * @return array<string, Literal|true>
     */
    private static function attribute(Node $attribute, array $attributes): array
    {
        $value = $attribute->children[1] ?? null;
        $attributes[self::identifier(self::token($attribute->children[0] ?? null))] = $value instanceof Token ? self::literal($value) : true;

        return $attributes;
    }

    private static function literal(Token $literal): Literal
    {
        return new Literal(isset($literal->groups['quoted']) ? self::unescape($literal->groups['quoted']) : ($literal->groups['unquoted'] ?? ''));
    }

    private static function identifier(Token $identifier): string
    {
        $namespace = $identifier->groups['namespace'] ?? null;

        return ($namespace === null ? '' : $namespace . ':') . ($identifier->groups['name'] ?? '');
    }

    private static function name(Token $variable): string
    {
        return $variable->groups['name'] ?? '';
    }

    private static function unescape(string $text): string
    {
        return (string) preg_replace('{\\\\([\\\\{|}])}', '$1', $text);
    }

    private static function node(Node|Token|null $node): Node
    {
        return $node instanceof Node ? $node : throw new LogicException('A node was expected.');
    }

    private static function token(Node|Token|null $token): Token
    {
        return $token instanceof Token ? $token : throw new LogicException('A token was expected.');
    }

    /**
     * @throws MessageFormatException a SyntaxError, or a DataModelError (unless $validate is false)
     */
    public function parse(string $source, bool $validate = true): Message
    {
        try {
            $root = (new PegParser(Grammar::grammar()))->parse($source);
        } catch (ParseException $exception) {
            throw SyntaxError::at($exception);
        }

        $message = $this->message($root);

        if ($validate) {
            (new Validator())->validate($message);
        }

        return $message;
    }

    private function message(Node $root): Message
    {
        $declarations = [];

        foreach ($root->children as $child) {
            if (!$child instanceof Node) {
                continue;
            }

            switch ($child->name) {
                case Grammar::INPUT:
                    $expression = $this->expression(self::node($child->children[0] ?? null));
                    $variable = $expression->arg;
                    assert($variable instanceof VariableRef);
                    $declarations[] = new InputDeclaration($variable->name, $expression);

                    break;

                case Grammar::LOCAL:
                    $declarations[] = new LocalDeclaration(
                        self::name(self::token($child->children[0] ?? null)),
                        $this->expression(self::node($child->children[1] ?? null)),
                    );

                    break;

                case Grammar::PATTERN:
                    return new PatternMessage($this->pattern($child), $declarations);

                case Grammar::MATCH:
                    return $this->select($child, $declarations);
            }
        }

        throw new LogicException('A message without a pattern.');
    }

    /**
     * @param list<Declaration> $declarations
     */
    private function select(Node $match, array $declarations): SelectMessage
    {
        $selectors = [];
        $variants = [];

        foreach ($match->children as $child) {
            if ($child instanceof Token) {
                $selectors[] = new VariableRef(self::name($child));

                continue;
            }

            $keys = [];
            $pattern = new Pattern();

            foreach ($child->children as $part) {
                if ($part instanceof Node) {
                    $pattern = $this->pattern($part);
                } else {
                    $keys[] = $part->name === Grammar::CATCHALL ? new CatchallKey() : self::literal($part);
                }
            }

            assert($keys !== []);
            $variants[] = new Variant($keys, $pattern);
        }

        assert($selectors !== [] && $variants !== []);

        return new SelectMessage($declarations, $selectors, $variants);
    }

    private function pattern(Node $pattern): Pattern
    {
        $parts = [];
        $text = '';

        foreach ($pattern->children as $child) {
            if ($child instanceof Token) {
                $text .= self::unescape($child->text);

                continue;
            }

            if ($text !== '') {
                $parts[] = $text;
                $text = '';
            }

            $parts[] = $child->name === Grammar::MARKUP ? $this->markup($child) : $this->expression($child);
        }

        if ($text !== '') {
            $parts[] = $text;
        }

        return new Pattern($parts);
    }

    private function expression(Node $expression): Expression
    {
        $arg = null;
        $function = null;
        $attributes = [];

        foreach ($expression->children as $child) {
            match ($child->name) {
                Grammar::LITERAL => $arg = self::literal(self::token($child)),
                Grammar::VARIABLE => $arg = new VariableRef(self::name(self::token($child))),
                Grammar::FUNCTION => $function = $this->function(self::node($child)),
                Grammar::ATTRIBUTE => $attributes = self::attribute(self::node($child), $attributes),
                default => throw new LogicException('Unexpected ' . $child->name . '.'),
            };
        }

        return new Expression($arg, $function, $attributes);
    }

    private function function(Node $function): FunctionRef
    {
        $options = [];
        $name = '';

        foreach ($function->children as $child) {
            if ($child instanceof Token) {
                $name = self::identifier($child);
            } else {
                $options = self::option($child, $options);
            }
        }

        return new FunctionRef($name, $options);
    }

    private function markup(Node $markup): Markup
    {
        $kind = Markup::OPEN;
        $name = '';
        $options = [];
        $attributes = [];

        foreach ($markup->children as $child) {
            match ($child->name) {
                Grammar::MARKUP_KIND => $kind = $child->text === '/' ? Markup::CLOSE : Markup::OPEN,
                Grammar::SELF_CLOSING => $kind = Markup::STANDALONE,
                Grammar::IDENTIFIER => $name = self::identifier(self::token($child)),
                Grammar::OPTION => $options = self::option(self::node($child), $options),
                Grammar::ATTRIBUTE => $attributes = self::attribute(self::node($child), $attributes),
                default => throw new LogicException('Unexpected ' . $child->name . '.'),
            };
        }

        return new Markup($kind, $name, $options, $attributes);
    }
}

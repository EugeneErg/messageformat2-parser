<?php

declare(strict_types=1);

namespace Tests;

use EugeneErg\MessageFormat2\DataModel\CatchallKey;
use EugeneErg\MessageFormat2\DataModel\Expression;
use EugeneErg\MessageFormat2\DataModel\FunctionRef;
use EugeneErg\MessageFormat2\DataModel\InputDeclaration;
use EugeneErg\MessageFormat2\DataModel\Literal;
use EugeneErg\MessageFormat2\DataModel\LocalDeclaration;
use EugeneErg\MessageFormat2\DataModel\Markup;
use EugeneErg\MessageFormat2\DataModel\Pattern;
use EugeneErg\MessageFormat2\DataModel\PatternMessage;
use EugeneErg\MessageFormat2\DataModel\SelectMessage;
use EugeneErg\MessageFormat2\DataModel\VariableRef;
use EugeneErg\MessageFormat2\DataModel\Variant;
use EugeneErg\MessageFormat2\Exceptions\DataModelError;
use EugeneErg\MessageFormat2\Exceptions\SyntaxError;
use EugeneErg\MessageFormat2\Parser;
use EugeneErg\PegParser\Exceptions\ParseException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;

use function count;

/**
 * @internal
 */
final class ParserTest extends TestCase
{
    private static function randomMessage(Randomizer $random): PatternMessage|SelectMessage
    {
        $declarations = [];

        if ($random->getInt(0, 1) === 1) {
            $declarations[] = new InputDeclaration('in', new Expression(new VariableRef('in'), new FunctionRef('number', self::randomOptions($random))));
        }

        if ($random->getInt(0, 1) === 1) {
            $declarations[] = new LocalDeclaration('loc', self::randomExpression($random));
        }

        if ($random->getInt(0, 1) === 0) {
            return new PatternMessage(self::randomPattern($random), $declarations);
        }

        $declarations[] = new LocalDeclaration('sel', new Expression(self::randomLiteral($random), new FunctionRef('string')));
        $variants = [];

        foreach (['a', '|*|', 'b c', ''] as $key) {
            $variants[] = new Variant([new Literal($key)], self::randomPattern($random));
        }

        $variants[] = new Variant([new CatchallKey()], self::randomPattern($random));

        return new SelectMessage($declarations, [new VariableRef('sel')], $variants);
    }

    private static function randomPattern(Randomizer $random): Pattern
    {
        $parts = [];
        $text = false;

        for ($i = $random->getInt(0, 6); $i > 0; --$i) {
            if (!$text && $random->getInt(0, 1) === 1) {
                $parts[] = self::randomText($random);
                $text = true;

                continue;
            }

            $parts[] = $random->getInt(0, 2) === 0
                ? new Markup([Markup::OPEN, Markup::CLOSE, Markup::STANDALONE][$random->getInt(0, 2)], 'm', self::randomOptions($random), self::randomAttributes($random))
                : self::randomExpression($random);
            $text = false;
        }

        return new Pattern($parts);
    }

    private static function randomExpression(Randomizer $random): Expression
    {
        $arg = [null, self::randomLiteral($random), new VariableRef('v')][$random->getInt(0, 2)];
        $function = $arg === null || $random->getInt(0, 1) === 1 ? new FunctionRef('ns:fn', self::randomOptions($random)) : null;

        return new Expression($arg, $function, self::randomAttributes($random));
    }

    /**
     * @return array<string, Literal|VariableRef>
     */
    private static function randomOptions(Randomizer $random): array
    {
        $options = [];

        foreach (['a', 'b-c', 'u:d'] as $name) {
            if ($random->getInt(0, 1) === 1) {
                $options[$name] = $random->getInt(0, 1) === 1 ? self::randomLiteral($random) : new VariableRef('w');
            }
        }

        return $options;
    }

    /**
     * @return array<string, Literal|true>
     */
    private static function randomAttributes(Randomizer $random): array
    {
        $attributes = [];

        foreach (['x', 'y'] as $name) {
            if ($random->getInt(0, 2) === 0) {
                $attributes[$name] = $random->getInt(0, 1) === 1 ? true : self::randomLiteral($random);
            }
        }

        return $attributes;
    }

    private static function randomLiteral(Randomizer $random): Literal
    {
        return new Literal(self::randomText($random));
    }

    private static function randomText(Randomizer $random): string
    {
        $alphabet = ['a', 'Z', '1', '-', '.', ' ', "\t", "\n", '{', '}', '|', '\\', '$', ':', '@', '#', '/', '*', '=', 'é', "\u{3000}", "\u{200E}", "\u{061C}", '😀'];
        $text = '';

        for ($i = $random->getInt(1, 8); $i > 0; --$i) {
            $text .= $alphabet[$random->getInt(0, count($alphabet) - 1)];
        }

        return $text;
    }

    #[Test]
    public function simpleMessage(): void
    {
        $message = (new Parser())->parse('Hello, {$name :string @translate=no}! {#b}\\{{|a\\|b|}\\}{/b}');

        $this->assertInstanceOf(PatternMessage::class, $message);
        $this->assertSame([], $message->declarations);
        $this->assertEquals(new Pattern([
            'Hello, ',
            new Expression(new VariableRef('name'), new FunctionRef('string'), ['translate' => new Literal('no')]),
            '! ',
            new Markup(Markup::OPEN, 'b'),
            '{',
            new Expression(new Literal('a|b')),
            '}',
            new Markup(Markup::CLOSE, 'b'),
        ]), $message->pattern);
    }

    #[Test]
    public function selectMessage(): void
    {
        $source = ".input {\$count :number}\n.local \$x = {1 :u:f a=1 b=\$count}\n.match \$count \$x\none |*| {{One}}\n* * {{{\$count} {#img src=a.png @hidden /}}}";
        $message = (new Parser())->parse($source);

        $this->assertEquals(new SelectMessage(
            [
                new InputDeclaration('count', new Expression(new VariableRef('count'), new FunctionRef('number'))),
                new LocalDeclaration('x', new Expression(new Literal('1'), new FunctionRef('u:f', ['a' => new Literal('1'), 'b' => new VariableRef('count')]))),
            ],
            [new VariableRef('count'), new VariableRef('x')],
            [
                new Variant([new Literal('one'), new Literal('*')], new Pattern(['One'])),
                new Variant([new CatchallKey(), new CatchallKey()], new Pattern([
                    new Expression(new VariableRef('count')),
                    ' ',
                    new Markup(Markup::STANDALONE, 'img', ['src' => new Literal('a.png')], ['hidden' => true]),
                ])),
            ],
        ), $message);
        $this->assertSame($source, (string) $message);
    }

    #[Test]
    public function interchangeJson(): void
    {
        $this->assertSame(
            '{"type":"message","declarations":[{"type":"local","name":"x","value":{"type":"expression","function":{"type":"function","name":"f","options":{}},"attributes":{}}}],"pattern":[" a ",{"type":"expression","arg":{"type":"variable","name":"x"},"attributes":{}}]}',
            json_encode((new Parser())->parse('.local $x = {:f} {{ a {$x}}}')),
        );
    }

    #[Test]
    #[DataProvider('provideSerializationCases')]
    public function serialization(string $source, string $expected): void
    {
        $this->assertSame($expected, (string) (new Parser())->parse($source));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideSerializationCases(): iterable
    {
        yield 'leading white space is text' => ["\n hello\t", "\n hello\t"];

        yield 'white space of a complex message is not' => [' {{ a }} ', ' a '];

        yield 'a dot in front needs quoting' => ['{{.a}}', '{{.a}}'];

        yield 'white space then a dot' => ['{{ .a}}', '{{ .a}}'];

        yield 'escapes' => ['\\\\\\{|\\}', '\\\\\\{|\\}'];

        yield 'quoted literal only when needed' => ['{|abc|} {|a b|} {||} {|1.5|}', '{abc} {|a b|} {||} {1.5}'];

        yield 'bidi marks around names are dropped' => ["{\u{200E}\$x\u{200F} :\u{200E}f\u{200F}}", '{$x :f}'];

        yield 'option white space' => ['{:f  a = 1   b=$c}', '{:f a=1 b=$c}'];
    }

    #[Test]
    #[DataProvider('provideErrorCases')]
    public function error(string $source, string $type): void
    {
        try {
            (new Parser())->parse($source);
            self::fail('No error.');
        } catch (SyntaxError|DataModelError $exception) {
            $this->assertSame($type, $exception->type());
        }
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideErrorCases(): iterable
    {
        yield 'unclosed placeholder' => ['{$x', SyntaxError::TYPE];

        yield 'text closing brace' => ['a}', SyntaxError::TYPE];

        yield 'simple message starting with a dot' => [' .a', SyntaxError::TYPE];

        yield 'no white space before the first variant' => ['.input {$x :x} .match $x* {{}}', SyntaxError::TYPE];

        yield 'keys mismatch' => ['.input {$x :x} .match $x a b {{}} * {{}}', DataModelError::VARIANT_KEY_MISMATCH];

        yield 'no fallback' => ['.input {$x :x} .match $x a {{}}', DataModelError::MISSING_FALLBACK_VARIANT];

        yield 'literal star is not a fallback' => ['.input {$x :x} .match $x |*| {{}}', DataModelError::MISSING_FALLBACK_VARIANT];

        yield 'selector without a function' => ['.input {$x} .match $x * {{}}', DataModelError::MISSING_SELECTOR_ANNOTATION];

        yield 'undeclared selector' => ['.match $x * {{}}', DataModelError::MISSING_SELECTOR_ANNOTATION];

        yield 'local chain without a function' => ['.input {$x} .local $y = {$x} .match $y * {{}}', DataModelError::MISSING_SELECTOR_ANNOTATION];

        yield 'declared twice' => ['.input {$x} .local $x = {1} {{}}', DataModelError::DUPLICATE_DECLARATION];

        yield 'declared after use' => ['.local $y = {$x} .input {$x} {{}}', DataModelError::DUPLICATE_DECLARATION];

        yield 'self reference' => ['.local $x = {:f a=$x} {{}}', DataModelError::DUPLICATE_DECLARATION];

        yield 'option twice' => ['{#b a=1 a=2}', DataModelError::DUPLICATE_OPTION_NAME];

        yield 'option twice after normalization' => ["{:f \u{00C5}=1 A\u{030A}=2}", DataModelError::DUPLICATE_OPTION_NAME];

        yield 'variant twice after normalization' => [".input {\$x :x} .match \$x \u{00C5} {{}} |A\u{030A}| {{}} * {{}}", DataModelError::DUPLICATE_VARIANT];
    }

    #[Test]
    public function validationCanBeSkipped(): void
    {
        $message = (new Parser())->parse('.match $x a {{}}', validate: false);

        $this->assertInstanceOf(SelectMessage::class, $message);
    }

    #[Test]
    public function syntaxErrorPosition(): void
    {
        try {
            (new Parser())->parse("a\n{\$x :}");
            self::fail('No error.');
        } catch (SyntaxError $exception) {
            $previous = $exception->getPrevious();
            $this->assertInstanceOf(ParseException::class, $previous);
            $this->assertSame(2, $previous->lineNumber);
            $this->assertSame(6, $previous->column);
        }
    }

    #[Test]
    public function longMessagesParseInLinearTime(): void
    {
        $source = str_repeat('text {$x :f a=1} {#b}more{/b} ', 20_000);
        $start = hrtime(true);
        $message = (new Parser())->parse($source);

        $this->assertInstanceOf(PatternMessage::class, $message);
        $this->assertCount(120_001, $message->pattern->parts);
        $this->assertLessThan(10_000_000_000, hrtime(true) - $start);
    }

    /**
     * Random data models survive serialization and parsing unchanged.
     */
    #[Test]
    public function randomRoundTrip(): void
    {
        $random = new Randomizer(new Mt19937(42));
        $parser = new Parser();

        for ($i = 0; $i < 500; ++$i) {
            $message = self::randomMessage($random);
            $source = (string) $message;
            $this->assertSame(json_encode($message), json_encode($parser->parse($source)), $source);
        }
    }
}

<?php

declare(strict_types=1);

namespace EugeneErg\MessageFormat2;

use EugeneErg\MessageFormat2\DataModel\Syntax;
use EugeneErg\PegParser\Expressions\Expression;
use EugeneErg\PegParser\Grammar as PegGrammar;
use EugeneErg\PegParser\Peg;

/**
 * The MessageFormat 2 syntax (message.abnf of the specification) as a PEG grammar.
 *
 * The ABNF translates almost rule by rule; the ordered choice decides where it is ambiguous: a
 * complex message is tried before a simple one, a function before attributes.
 *
 * @internal
 */
final class Grammar
{
    // nodes and tokens of the tree
    public const PATTERN = 'pattern';

    public const TEXT = 'text';

    public const EXPRESSION = 'expression';

    public const MARKUP = 'markup';

    public const MARKUP_KIND = 'markup kind';

    public const SELF_CLOSING = 'self-closing';

    public const FUNCTION = 'function';

    public const OPTION = 'option';

    public const ATTRIBUTE = 'attribute';

    public const IDENTIFIER = 'identifier';

    public const VARIABLE = 'variable';

    public const LITERAL = 'literal';

    public const INPUT = 'input';

    public const LOCAL = 'local';

    public const MATCH = 'match';

    public const VARIANT = 'variant';

    public const CATCHALL = 'catchall';

    private static PegGrammar|null $grammar = null;

    public static function grammar(): PegGrammar
    {
        return self::$grammar ??= new PegGrammar(self::rules(), 'message');
    }

    /**
     * @return array<string, Expression>
     */
    private static function rules(): array
    {
        $bidi = '[' . Syntax::BIDI . ']';
        $o = Peg::pattern('[' . Syntax::WHITE_SPACE . Syntax::BIDI . ']*+');
        $s = Peg::expected('white space', Peg::pattern($bidi . '*+[' . Syntax::WHITE_SPACE . '][' . Syntax::WHITE_SPACE . Syntax::BIDI . ']*+'));
        $name = '[' . Syntax::NAME_START . '][' . Syntax::NAME_CHAR . ']*+';
        // name = [bidi] name-start *name-char [bidi]; the bidi marks are not part of the name
        $identifier = Peg::expected('an identifier', Peg::token(self::IDENTIFIER, Peg::pattern(
            '(?:' . $bidi . '?(?<namespace>' . $name . ')' . $bidi . '?:)?' . $bidi . '?(?<name>' . $name . ')' . $bidi . '?',
        )));
        $variable = Peg::expected('a variable', Peg::token(self::VARIABLE, Peg::pattern('\\$' . $bidi . '?(?<name>' . $name . ')' . $bidi . '?')));
        $literal = Peg::expected('a literal', Peg::token(self::LITERAL, Peg::pattern(
            '\\|(?<quoted>(?:[^\\\\|\\x00]++|\\\\[\\\\{|}])*+)\\||(?<unquoted>[' . Syntax::NAME_CHAR . ']++)',
        )));
        $option = Peg::node(self::OPTION, $identifier, $o, '=', $o, Peg::choice($literal, $variable));
        $attribute = Peg::node(self::ATTRIBUTE, '@', $identifier, Peg::optional($o, '=', $o, $literal));
        $attributes = Peg::many($s, $attribute);
        $function = Peg::node(self::FUNCTION, ':', $identifier, Peg::many($s, $option));
        $quotedPattern = Peg::seq('{{', Peg::ref('pattern'), Peg::expected('"}}"', '}}'));

        return [
            'message' => Peg::choice(
                Peg::seq(Peg::ref('complex message'), Peg::end()),
                // whitespace at the start of a simple message is text; it must not start with a dot
                Peg::seq(Peg::expected('a pattern', Peg::not($o, '.')), Peg::ref('pattern'), Peg::end()),
            ),

            'complex message' => Peg::seq(
                $o,
                Peg::many(Peg::ref('declaration'), $o),
                Peg::choice($quotedPattern, Peg::ref('matcher')),
                $o,
            ),

            'declaration' => Peg::choice(
                Peg::node(self::INPUT, '.input', $o, Peg::ref('expression')),
                Peg::node(self::LOCAL, '.local', $s, $variable, $o, '=', $o, Peg::ref('expression')),
            ),

            'matcher' => Peg::node(
                self::MATCH,
                '.match',
                Peg::some($s, $variable),
                // the first variant is separated from the selectors by white space, not only by bidi marks
                $s,
                Peg::ref('variant'),
                Peg::many($o, Peg::ref('variant')),
            ),

            'variant' => Peg::node(
                self::VARIANT,
                Peg::ref('key'),
                Peg::many($s, Peg::ref('key')),
                $o,
                $quotedPattern,
            ),

            'key' => Peg::expected('a key', Peg::choice($literal, Peg::token(self::CATCHALL, '*'))),

            'pattern' => Peg::node(self::PATTERN, Peg::many(Peg::choice(
                Peg::expected('text', Peg::token(self::TEXT, Peg::pattern('(?:[^\\\\{}\\x00]++|\\\\[\\\\{|}])++'))),
                Peg::ref('expression'),
                Peg::ref('markup'),
            ))),

            'expression' => Peg::node(
                self::EXPRESSION,
                '{',
                $o,
                Peg::choice(
                    Peg::seq(Peg::choice($literal, $variable), Peg::optional($s, $function)),
                    $function,
                ),
                $attributes,
                $o,
                Peg::expected('"}"', '}'),
            ),

            'markup' => Peg::node(
                self::MARKUP,
                '{',
                $o,
                Peg::token(self::MARKUP_KIND, Peg::pattern('[#/]')),
                $identifier,
                Peg::many($s, $option),
                $attributes,
                $o,
                Peg::optional(Peg::token(self::SELF_CLOSING, '/')),
                Peg::expected('"}"', '}'),
            ),
        ];
    }
}

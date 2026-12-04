<?php

declare(strict_types=1);

namespace EugeneErg\MessageFormat2\DataModel;

/**
 * Character classes of the MessageFormat 2 syntax (message.abnf) and how options and attributes
 * are written.
 */
final class Syntax
{
    /**
     * name-start of the ABNF, as a PCRE class body (u mode).
     */
    public const NAME_START = 'a-zA-Z+_\\x{A1}-\\x{61B}\\x{61D}-\\x{167F}\\x{1681}-\\x{1FFF}\\x{200B}-\\x{200D}'
        . '\\x{2010}-\\x{2027}\\x{2030}-\\x{205E}\\x{2060}-\\x{2065}\\x{206A}-\\x{2FFF}\\x{3001}-\\x{D7FF}\\x{E000}-\\x{FDCF}'
        . '\\x{FDF0}-\\x{FFFD}\\x{10000}-\\x{1FFFD}\\x{20000}-\\x{2FFFD}\\x{30000}-\\x{3FFFD}\\x{40000}-\\x{4FFFD}'
        . '\\x{50000}-\\x{5FFFD}\\x{60000}-\\x{6FFFD}\\x{70000}-\\x{7FFFD}\\x{80000}-\\x{8FFFD}\\x{90000}-\\x{9FFFD}'
        . '\\x{A0000}-\\x{AFFFD}\\x{B0000}-\\x{BFFFD}\\x{C0000}-\\x{CFFFD}\\x{D0000}-\\x{DFFFD}\\x{E0000}-\\x{EFFFD}'
        . '\\x{F0000}-\\x{FFFFD}\\x{100000}-\\x{10FFFD}';

    /**
     * name-char: name-start, digits, - and .
     */
    public const NAME_CHAR = self::NAME_START . '0-9\\-.';

    /**
     * bidi: ALM, LRM, RLM, LRI, RLI, FSI, PDI.
     */
    public const BIDI = '\\x{61C}\\x{200E}\\x{200F}\\x{2066}-\\x{2069}';

    /**
     * ws: space, tab, CR, LF, ideographic space.
     */
    public const WHITE_SPACE = '\\t\\n\\r \\x{3000}';

    public static function isUnquotedLiteral(string $value): bool
    {
        return preg_match('{\\A[' . self::NAME_CHAR . ']++\\z}u', $value) === 1;
    }

    /**
     * @param array<string, Literal|VariableRef> $options
     */
    public static function options(array $options): string
    {
        $result = '';

        foreach ($options as $name => $value) {
            $result .= ' ' . $name . '=' . $value;
        }

        return $result;
    }

    /**
     * @param array<string, Literal|true> $attributes
     */
    public static function attributes(array $attributes): string
    {
        $result = '';

        foreach ($attributes as $name => $value) {
            $result .= ' @' . $name . ($value === true ? '' : '=' . $value);
        }

        return $result;
    }
}

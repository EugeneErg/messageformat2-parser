# messageformat2-parser

A parser of [Unicode MessageFormat 2](https://www.unicode.org/reports/tr35/tr35-messageFormat.html)
(MF2) for PHP. It reads a message into the interchange data model of the specification, finds the
syntax and data model errors the specification defines, and writes a data model back as a message.
It is built on [eugene-erg/peg-parser](https://github.com/EugeneErg/peg-parser) and follows the
[ABNF of the specification](https://github.com/unicode-org/message-format-wg/blob/main/spec/message.abnf)
rule for rule.

```bash
composer require eugene-erg/messageformat2-parser
```

```php
use EugeneErg\MessageFormat2\Parser;

$message = (new Parser())->parse(<<<'MF2'
    .input {$count :number}
    .match $count
    one {{You have {$count} new message}}
    *   {{You have {$count} new messages}}
    MF2);

json_encode($message);
// {"type":"select","declarations":[{"type":"input","name":"count","value":{...}}],
//  "selectors":[{"type":"variable","name":"count"}],"variants":[...]}

echo $message;
// .input {$count :number}
// .match $count
// one {{You have {$count} new message}}
// * {{You have {$count} new messages}}
```

It parses; it does not format. There is no function registry, no locale data and no selection: what
`:number` means is up to the code that reads the data model.

## Data model

`parse()` returns a `PatternMessage` or a `SelectMessage`; both are `Message`, `JsonSerializable` and
`Stringable`. The classes in `EugeneErg\MessageFormat2\DataModel` mirror the
[interchange data model](https://github.com/unicode-org/message-format-wg/blob/main/spec/data-model/README.md)
and are read-only:

| Class | Holds | JSON `type` |
|---|---|---|
| `PatternMessage` | `declarations`, `pattern` | `message` |
| `SelectMessage` | `declarations`, `selectors` (`VariableRef`), `variants` | `select` |
| `InputDeclaration`, `LocalDeclaration` | `name`, `value` (`Expression`) | `input`, `local` |
| `Variant` | `keys` (`Literal` or `CatchallKey`), `value` (`Pattern`) | — |
| `Pattern` | `parts`: strings, `Expression`, `Markup` | — (an array) |
| `Expression` | `arg` (`Literal`, `VariableRef` or null), `function` (`FunctionRef` or null), `attributes` | `expression` |
| `FunctionRef` | `name` (with its namespace, `u:f`), `options` | `function` |
| `Markup` | `kind` (`open`, `standalone`, `close`), `name`, `options`, `attributes` | `markup` |
| `Literal`, `VariableRef`, `CatchallKey` | `value`, `name`, — | `literal`, `variable`, `*` |

`json_encode()` gives exactly the JSON of the specification's
[schema](https://github.com/unicode-org/message-format-wg/blob/main/spec/data-model/message.json).
Text and quoted literals are unescaped; the bidi marks the syntax allows around names are dropped.

A data model can also be built by hand and written out; the writer quotes and escapes what needs it:

```php
use EugeneErg\MessageFormat2\DataModel\{Expression, FunctionRef, Literal, Pattern, PatternMessage, VariableRef};

echo new PatternMessage(new Pattern([
    'Price: {',
    new Expression(new VariableRef('price'), new FunctionRef('number', ['style' => new Literal('currency code')])),
    '}',
]));
// Price: \{{$price :number style=|currency code|}\}
```

Writing and reading back gives the same data model. White space of a simple message is text and is
kept; white space between the parts of a complex message is not part of the data model, so the
writer uses its own layout (one declaration, the `.match` line and each variant on a line of their own).

## Errors

All errors extend `MessageFormatException` (a `LogicException`), and `type()` returns the name the
specification gives them.

- `SyntaxError` (`syntax-error`): the message does not match the grammar. The message says where and
  what was expected; the previous exception is the `ParseException` of peg-parser, with
  `lineNumber`, `column` and `offset`.

  ```text
  Syntax error: Unexpected "}" at line 1, column 2, expected text, "{" or end of input.
  ```

- `DataModelError`, one of the [data model errors](https://github.com/unicode-org/message-format-wg/blob/main/spec/errors.md#data-model-errors):

  | `type()` | Example |
  |---|---|
  | `variant-key-mismatch` | `.input {$x :x} .match $x a b {{}} * {{}}` |
  | `missing-fallback-variant` | `.input {$x :x} .match $x a {{}}` |
  | `missing-selector-annotation` | `.input {$x} .match $x * {{}}` |
  | `duplicate-declaration` | `.local $y = {$x} .input {$x} {{}}` |
  | `duplicate-option-name` | `{:f a=1 a=2}` |
  | `duplicate-variant` | `.input {$x :x} .match $x a {{}} \|a\| {{}} * {{}}` |

  Names and keys are compared after NFC normalization, as the specification requires; this needs
  the `intl` extension (without it they are compared as they are written).

`parse($source, validate: false)` skips the checks of `Validator` (all but `duplicate-option-name`,
which cannot be represented in the data model) — for tools that want to show a broken message.
`(new Validator())->validate($message)` checks a data model built by hand.

## Conformance

The tests run every message of the official test suite of the Unicode MessageFormat Working Group
(462 messages, in `tests/Fixtures`): those that must fail with a syntax or data model error fail
with exactly that error, the others parse, match the JSON schema, and come back unchanged after
writing and reading again. Random data models are checked the same way.

Parsing is linear in the length of the message.

## Development

```bash
composer check    # pint --test, phpstan (level max, strict rules), phpunit
```

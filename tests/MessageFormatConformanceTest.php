<?php

declare(strict_types=1);

namespace Tests;

use EugeneErg\MessageFormat2\Exceptions\DataModelError;
use EugeneErg\MessageFormat2\Exceptions\SyntaxError;
use EugeneErg\MessageFormat2\Parser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function dirname;
use function in_array;
use function is_array;

use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_UNICODE;

/**
 * @internal
 */
final class MessageFormatConformanceTest extends TestCase
{
    private const DATA_MODEL_ERRORS = [
        DataModelError::VARIANT_KEY_MISMATCH,
        DataModelError::MISSING_FALLBACK_VARIANT,
        DataModelError::MISSING_SELECTOR_ANNOTATION,
        DataModelError::DUPLICATE_DECLARATION,
        DataModelError::DUPLICATE_OPTION_NAME,
        DataModelError::DUPLICATE_VARIANT,
    ];

    /**
     * @return list<string>
     */
    private static function files(string $pattern): array
    {
        $files = glob(__DIR__ . $pattern);

        return $files === false ? [] : $files;
    }

    #[Test]
    #[DataProvider('provideMessageCases')]
    public function message(string $source, string|null $error): void
    {
        $parser = new Parser();

        if ($error === SyntaxError::TYPE) {
            $this->expectException(SyntaxError::class);
            $parser->parse($source);

            return;
        }

        if ($error !== null) {
            try {
                $parser->parse($source);
                self::fail('A ' . $error . ' was expected.');
            } catch (DataModelError $exception) {
                $this->assertSame($error, $exception->type());
            }

            return;
        }

        $message = $parser->parse($source);
        $serialized = (string) $message;
        $this->assertSame(json_encode($message), json_encode($parser->parse($serialized)), $serialized);
        $this->assertSame($serialized, (string) $parser->parse($serialized));
    }

    /**
     * @return iterable<string, array{string, string|null}>
     */
    public static function provideMessageCases(): iterable
    {
        $files = [...self::files('/Fixtures/*.json'), ...self::files('/Fixtures/functions/*.json')];

        foreach ($files as $file) {
            /** @var array{defaultTestProperties?: array{expErrors?: list<array{type: string}>}, tests: list<array{src: string, expErrors?: bool|list<array{type: string}>}>} $suite */
            $suite = json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
            $defaults = $suite['defaultTestProperties']['expErrors'] ?? [];

            foreach ($suite['tests'] as $index => $test) {
                $errors = $test['expErrors'] ?? $defaults;
                $expected = null;

                foreach (is_array($errors) ? $errors : [] as $error) {
                    if ($error['type'] === SyntaxError::TYPE || in_array($error['type'], self::DATA_MODEL_ERRORS, true)) {
                        $expected = $error['type'];
                    }
                }

                yield basename(dirname($file)) . '/' . basename($file) . ' #' . $index . ' ' . json_encode($test['src'], JSON_UNESCAPED_UNICODE) => [$test['src'], $expected];
            }
        }
    }
}

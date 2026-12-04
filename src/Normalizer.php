<?php

declare(strict_types=1);

namespace EugeneErg\MessageFormat2;

use Normalizer as IntlNormalizer;

use function is_string;

/**
 * Unicode Normalization Form C, which the specification asks for when names and keys are compared.
 * Without the intl extension, strings are compared as they are.
 *
 * @internal
 */
final class Normalizer
{
    public static function nfc(string $value): string
    {
        if (!class_exists(IntlNormalizer::class)) {
            return $value;
        }

        $normalized = IntlNormalizer::normalize($value, IntlNormalizer::FORM_C);

        return is_string($normalized) ? $normalized : $value;
    }
}

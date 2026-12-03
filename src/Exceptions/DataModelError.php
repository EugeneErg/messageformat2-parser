<?php

declare(strict_types=1);

namespace EugeneErg\MessageFormat2\Exceptions;

/**
 * The message is well-formed but breaks a rule of the data model.
 */
final class DataModelError extends MessageFormatException
{
    public const VARIANT_KEY_MISMATCH = 'variant-key-mismatch';

    public const MISSING_FALLBACK_VARIANT = 'missing-fallback-variant';

    public const MISSING_SELECTOR_ANNOTATION = 'missing-selector-annotation';

    public const DUPLICATE_DECLARATION = 'duplicate-declaration';

    public const DUPLICATE_OPTION_NAME = 'duplicate-option-name';

    public const DUPLICATE_VARIANT = 'duplicate-variant';

    /**
     * @param self::* $errorType
     */
    private function __construct(private readonly string $errorType, string $message)
    {
        parent::__construct($message);
    }

    public static function variantKeyMismatch(int $keys, int $selectors): self
    {
        return new self(self::VARIANT_KEY_MISMATCH, 'A variant has ' . $keys . ' keys for ' . $selectors . ' selectors.');
    }

    public static function missingFallbackVariant(): self
    {
        return new self(self::MISSING_FALLBACK_VARIANT, 'No variant has only * keys.');
    }

    public static function missingSelectorAnnotation(string $variable): self
    {
        return new self(self::MISSING_SELECTOR_ANNOTATION, 'The selector $' . $variable . ' does not refer to a declaration with a function.');
    }

    public static function duplicateDeclaration(string $variable): self
    {
        return new self(self::DUPLICATE_DECLARATION, 'The variable $' . $variable . ' is declared after it was declared or used.');
    }

    public static function duplicateOptionName(string $option): self
    {
        return new self(self::DUPLICATE_OPTION_NAME, 'The option ' . $option . ' is given twice.');
    }

    public static function duplicateVariant(string $keys): self
    {
        return new self(self::DUPLICATE_VARIANT, 'Two variants have the keys ' . $keys . '.');
    }

    public function type(): string
    {
        return $this->errorType;
    }
}

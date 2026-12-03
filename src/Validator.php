<?php

declare(strict_types=1);

namespace EugeneErg\MessageFormat2;

use EugeneErg\MessageFormat2\DataModel\CatchallKey;
use EugeneErg\MessageFormat2\DataModel\Expression;
use EugeneErg\MessageFormat2\DataModel\InputDeclaration;
use EugeneErg\MessageFormat2\DataModel\Literal;
use EugeneErg\MessageFormat2\DataModel\Message;
use EugeneErg\MessageFormat2\DataModel\SelectMessage;
use EugeneErg\MessageFormat2\DataModel\VariableRef;
use EugeneErg\MessageFormat2\Exceptions\DataModelError;

use function count;
use function in_array;

/**
 * The data model errors of the specification (errors.md), except Duplicate Option Name, which the
 * parser finds while it reads the options.
 */
final class Validator
{
    /**
     * The variables an expression uses, the argument first.
     *
     * @return list<string>
     */
    private static function references(Expression $expression): array
    {
        $result = [];

        if ($expression->arg instanceof VariableRef) {
            $result[] = Normalizer::nfc($expression->arg->name);
        }

        foreach ($expression->function->options ?? [] as $value) {
            if ($value instanceof VariableRef) {
                $result[] = Normalizer::nfc($value->name);
            }
        }

        return $result;
    }

    /**
     * @throws DataModelError
     */
    public function validate(Message $message): void
    {
        $this->declarations($message);

        if ($message instanceof SelectMessage) {
            $this->selectors($message);
            $this->variants($message);
        }
    }

    /**
     * A variable is declared once, and not after it was used: a use declares it implicitly.
     */
    private function declarations(Message $message): void
    {
        $known = [];

        foreach ($message->declarations() as $declaration) {
            $name = Normalizer::nfc($declaration->name);
            $references = self::references($declaration->value);

            if ($declaration instanceof InputDeclaration) {
                // the argument of .input {$x} is the declared variable itself
                array_shift($references);
            }

            if (isset($known[$name]) || in_array($name, $references, true)) {
                throw DataModelError::duplicateDeclaration($declaration->name);
            }

            foreach ($references as $reference) {
                $known[$reference] = true;
            }

            $known[$name] = true;
        }
    }

    /**
     * Every selector refers, perhaps through local variables, to a declaration with a function.
     */
    private function selectors(SelectMessage $message): void
    {
        $declarations = [];

        foreach ($message->declarations as $declaration) {
            $declarations[Normalizer::nfc($declaration->name)] = $declaration->value;
        }

        foreach ($message->selectors as $selector) {
            $name = Normalizer::nfc($selector->name);
            $seen = [];

            while (true) {
                $expression = $declarations[$name] ?? null;

                if ($expression === null || isset($seen[$name])) {
                    throw DataModelError::missingSelectorAnnotation($selector->name);
                }

                if ($expression->function !== null) {
                    break;
                }

                if (!$expression->arg instanceof VariableRef || Normalizer::nfc($expression->arg->name) === $name) {
                    throw DataModelError::missingSelectorAnnotation($selector->name);
                }

                $seen[$name] = true;
                $name = Normalizer::nfc($expression->arg->name);
            }
        }
    }

    /**
     * As many keys as selectors, a variant of * only, and no two variants with the same keys.
     */
    private function variants(SelectMessage $message): void
    {
        $selectors = count($message->selectors);
        $fallback = false;
        $seen = [];

        foreach ($message->variants as $variant) {
            if (count($variant->keys) !== $selectors) {
                throw DataModelError::variantKeyMismatch(count($variant->keys), $selectors);
            }

            $catchall = true;
            $keys = [];

            foreach ($variant->keys as $key) {
                $catchall = $catchall && $key instanceof CatchallKey;
                // * and the literal |*| are different keys
                $keys[] = $key instanceof Literal ? 'l' . Normalizer::nfc($key->value) : '*';
            }

            $fallback = $fallback || $catchall;
            $id = implode("\x00", $keys);

            if (isset($seen[$id])) {
                throw DataModelError::duplicateVariant(implode(' ', array_map(strval(...), $variant->keys)));
            }

            $seen[$id] = true;
        }

        if (!$fallback) {
            throw DataModelError::missingFallbackVariant();
        }
    }
}

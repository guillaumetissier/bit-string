<?php

declare(strict_types=1);

namespace Guillaumetissier\BitString\Sanitizer;

/**
 * Sanitizer for binary strings, before BitString::fromString() or BinaryConverter.
 *
 * Example: " 1011 0101\n" and "1011_0101" both give "10110101".
 * Any other character is left in place (e.g. "1O1" with the letter O stays "1O1"), so that it is still rejected.
 */
final class BinarySanitizer extends AbstractSanitizer
{
    /**
     * Remove the separators from a binary string.
     *
     * @param mixed $value Binary string, possibly with separators
     *
     * @throws \InvalidArgumentException If the value is not a string
     */
    public function sanitize(mixed $value): string
    {
        if (!is_string($value)) {
            throw new \InvalidArgumentException('Value must be a string');
        }

        return $this->removeSeparators($value);
    }

    protected function formatCharacters(): string
    {
        return '/[01]/';
    }

    protected function formatCharactersDescription(): string
    {
        return '0 or 1';
    }
}

<?php

declare(strict_types=1);

namespace Guillaumetissier\BitString\Sanitizer;

/**
 * Sanitizer for arrays of codewords, before CodewordConverter.
 *
 * Removes the separators from each codeword, like BinarySanitizer.
 * Example: [" 1011", "01_01"] gives ["1011", "0101"].
 * A value that is not a string is left in place, and a codeword that only holds separators
 * becomes "": CodewordConverter still rejects both.
 */
final class CodewordSanitizer extends AbstractSanitizer
{
    /**
     * Remove the separators from each codeword.
     *
     * @param mixed $value Array of binary strings, possibly with separators
     *
     * @return array<mixed> The array with the same keys
     *
     * @throws \InvalidArgumentException If the value is not an array
     */
    public function sanitize(mixed $value): array
    {
        if (!is_array($value)) {
            throw new \InvalidArgumentException('Value must be an array');
        }

        return array_map(
            fn (mixed $codeword): mixed => is_string($codeword) ? $this->removeSeparators($codeword) : $codeword,
            $value
        );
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

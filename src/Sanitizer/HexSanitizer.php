<?php

declare(strict_types=1);

namespace Guillaumetissier\BitString\Sanitizer;

/**
 * Sanitizer for hexadecimal strings, before HexConverter.
 *
 * Removes the separators, writes the digits in uppercase and the prefix as "0x".
 * Example: " 0Xb5 ff " gives "0xB5FF", "B5:FF" gives "B5FF".
 * Any other character is left in place (e.g. "0xG1" gives "0xG1"), so that it is still rejected.
 */
final class HexSanitizer extends AbstractSanitizer
{
    /**
     * Remove the separators from a hexadecimal string and normalize its case.
     *
     * @param mixed $value Hexadecimal string, possibly with separators
     *
     * @throws \InvalidArgumentException If the value is not a string
     */
    public function sanitize(mixed $value): string
    {
        if (!is_string($value)) {
            throw new \InvalidArgumentException('Value must be a string');
        }

        $hex = $this->removeSeparators($value);

        if (str_starts_with($hex, '0x') || str_starts_with($hex, '0X')) {
            return '0x'.strtoupper(substr($hex, 2));
        }

        return strtoupper($hex);
    }

    protected function formatCharacters(): string
    {
        return '/[0-9a-fA-FxX]/';
    }

    protected function formatCharactersDescription(): string
    {
        return 'hexadecimal digit, x or X';
    }
}

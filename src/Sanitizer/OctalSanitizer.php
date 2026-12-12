<?php

declare(strict_types=1);

namespace Guillaumetissier\BitString\Sanitizer;

/**
 * Sanitizer for octal strings, before OctalConverter.
 *
 * Removes the separators and writes the prefix "0O" as "0o".
 * Example: " 0O7_55 " gives "0o755", "755 644" gives "755644".
 * Any other character is left in place (e.g. "0o78" gives "0o78"), so that it is still rejected.
 */
final class OctalSanitizer extends AbstractSanitizer
{
    /**
     * Remove the separators from an octal string and normalize its prefix.
     *
     * @param mixed $value Octal string, possibly with separators
     *
     * @throws \InvalidArgumentException If the value is not a string
     */
    public function sanitize(mixed $value): string
    {
        if (!is_string($value)) {
            throw new \InvalidArgumentException('Value must be a string');
        }

        $octal = $this->removeSeparators($value);

        if (str_starts_with($octal, '0O')) {
            return '0o'.substr($octal, 2);
        }

        return $octal;
    }

    protected function formatCharacters(): string
    {
        return '/[0-7oO]/';
    }

    protected function formatCharactersDescription(): string
    {
        return 'octal digit, o or O';
    }
}

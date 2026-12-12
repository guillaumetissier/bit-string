<?php

declare(strict_types=1);

namespace Guillaumetissier\BitString\Converter;

/**
 * Prefixes accepted in front of the digits (e.g. "0x" for hexadecimal, "0o" for octal).
 *
 * @internal
 */
trait AcceptedPrefixesTrait
{
    /**
     * @var list<string>
     */
    private array $acceptedPrefixes = [];

    /**
     * Prefixes accepted in front of the digits, in the order given to the constructor.
     *
     * @return list<string>
     */
    public function getAcceptedPrefixes(): array
    {
        return $this->acceptedPrefixes;
    }

    /**
     * @param array<mixed> $prefixes
     *
     * @throws \InvalidArgumentException If a prefix is not a non-empty string
     */
    private function setAcceptedPrefixes(array $prefixes): void
    {
        $valid = [];
        foreach ($prefixes as $prefix) {
            if (!is_string($prefix) || '' === $prefix) {
                throw new \InvalidArgumentException('Each accepted prefix must be a non-empty string');
            }
            $valid[] = $prefix;
        }

        $this->acceptedPrefixes = $valid;
    }

    /**
     * Remove at most one accepted prefix, the longest one first, and only if digits follow it:
     * with the prefix "0" accepted in octal, "0755" gives "755" but "0" stays "0".
     */
    private function removePrefix(string $value): string
    {
        $prefixes = $this->acceptedPrefixes;
        usort($prefixes, static fn (string $a, string $b): int => strlen($b) <=> strlen($a));

        foreach ($prefixes as $prefix) {
            if (strlen($value) > strlen($prefix) && str_starts_with($value, $prefix)) {
                return substr($value, strlen($prefix));
            }
        }

        return $value;
    }
}

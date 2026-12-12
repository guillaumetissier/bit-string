<?php

declare(strict_types=1);

namespace Guillaumetissier\BitString\Converter;

use Guillaumetissier\BitString\BitString;
use Guillaumetissier\BitString\BitStringImmutable;
use Guillaumetissier\BitString\BitStringInterface;

/**
 * Converter for octal string format: each digit gives 3 bits.
 */
final class OctalConverter implements ConverterInterface
{
    use AcceptedPrefixesTrait;

    public const DEFAULT_ACCEPTED_PREFIXES = ['0o', '0O'];

    /**
     * @param bool         $addPrefix        Whether fromBitString() adds the "0o" prefix
     * @param array<mixed> $acceptedPrefixes Prefixes accepted in front of the digits by toBitString(), e.g. ['0o', '0O', '0'];
     *                                       at most one is removed, the longest one first, and only if digits follow it
     *                                       (with '0' accepted, "0755" gives 9 bits instead of 12)
     *
     * @throws \InvalidArgumentException If an accepted prefix is not a non-empty string
     */
    public function __construct(private bool $addPrefix = false, array $acceptedPrefixes = self::DEFAULT_ACCEPTED_PREFIXES)
    {
        $this->setAcceptedPrefixes($acceptedPrefixes);
    }

    /**
     * Convert an octal string to a BitString (mutable).
     *
     * @param mixed $value Octal string (e.g., "755", "0o755" or "0O755", or with another accepted prefix); each digit gives 3 bits, leading zeros included
     *
     * @throws \InvalidArgumentException If value is not a valid octal string
     */
    public function toBitString(mixed $value): BitString
    {
        return BitString::fromString($this->oct2bin($value));
    }

    /**
     * Convert an octal string to a BitStringImmutable.
     *
     * @param mixed $value Octal string (e.g., "755", "0o755" or "0O755", or with another accepted prefix); each digit gives 3 bits, leading zeros included
     *
     * @throws \InvalidArgumentException If value is not a valid octal string
     */
    public function toBitStringImmutable(mixed $value): BitStringImmutable
    {
        return BitStringImmutable::fromString($this->oct2bin($value));
    }

    /**
     * Convert a BitString to an octal string.
     * The bit string is padded on the left with 0s to a multiple of 3 bits.
     * An empty bit string gives no digit: '' (or '0o' with the prefix).
     */
    public function fromBitString(BitStringInterface $bitString): string
    {
        $binary = $bitString->toString();

        // Pad to multiple of 3
        $padding = (3 - (strlen($binary) % 3)) % 3;
        $binary = str_repeat('0', $padding).$binary;

        $octal = '';
        // str_split('') gives [''] before PHP 8.2 (and [] since)
        if ('' !== $binary) {
            foreach (str_split($binary, 3) as $chunk) {
                $octal .= (string) bindec($chunk);
            }
        }

        return ($this->addPrefix ? '0o' : '').$octal;
    }

    /**
     * Set whether to add the "0o" prefix to the output.
     * Changes this converter and returns it.
     */
    public function setPrefix(bool $addPrefix = true): self
    {
        $this->addPrefix = $addPrefix;

        return $this;
    }

    /**
     * Set whether to add the "0o" prefix to the output.
     * Returns a modified copy and leaves this converter unchanged; setPrefix() changes this converter instead.
     */
    public function withPrefix(bool $addPrefix = true): self
    {
        $copy = clone $this;
        $copy->setPrefix($addPrefix);

        return $copy;
    }

    private function oct2bin(mixed $value): string
    {
        if (!is_string($value)) {
            throw new \InvalidArgumentException('Value must be a string');
        }

        // Remove only the prefix: ltrim() would also strip the leading zeros of the value
        $octal = $this->removePrefix($value);

        if (1 !== preg_match('/\A[0-7]+\z/', $octal)) {
            throw new \InvalidArgumentException('Invalid octal string');
        }

        $binary = '';
        foreach (str_split($octal) as $digit) {
            $binary .= str_pad(decbin((int) $digit), 3, '0', STR_PAD_LEFT);
        }

        return $binary;
    }
}

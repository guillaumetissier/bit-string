<?php

declare(strict_types=1);

namespace Guillaumetissier\BitString\Converter;

use Guillaumetissier\BitString\BitString;
use Guillaumetissier\BitString\BitStringImmutable;
use Guillaumetissier\BitString\BitStringInterface;

/**
 * Converter for hexadecimal string format.
 */
final class HexConverter implements ConverterInterface
{
    public function __construct(private bool $addPrefix = false)
    {
    }

    /**
     * Convert a hexadecimal string to a BitString (mutable).
     *
     * @param mixed $value Hexadecimal string (e.g., "B5", "0xB5" or "0XB5"); each digit gives 4 bits, leading zeros included
     *
     * @throws \InvalidArgumentException If value is not a valid hexadecimal string
     */
    public function toBitString(mixed $value): BitString
    {
        return BitString::fromString($this->hex2bin($value));
    }

    /**
     * Convert a hexadecimal string to a BitStringImmutable.
     *
     * @param mixed $value Hexadecimal string (e.g., "B5", "0xB5" or "0XB5"); each digit gives 4 bits, leading zeros included
     *
     * @throws \InvalidArgumentException If value is not a valid hexadecimal string
     */
    public function toBitStringImmutable(mixed $value): BitStringImmutable
    {
        return BitStringImmutable::fromString($this->hex2bin($value));
    }

    /**
     * Convert a BitString to a hexadecimal string.
     * An empty bit string gives no digit: '' (or '0x' with the prefix).
     */
    public function fromBitString(BitStringInterface $bitString): string
    {
        $binary = $bitString->toString();

        // Pad to multiple of 4
        $padding = (4 - (strlen($binary) % 4)) % 4;
        $binary = str_repeat('0', $padding).$binary;

        $hex = '';
        // str_split('') gives [''] before PHP 8.2 (and [] since): it produced a '0' digit on PHP 8.1
        if ('' !== $binary) {
            foreach (str_split($binary, 4) as $chunk) {
                $hex .= dechex((int) bindec($chunk));
            }
        }

        return ($this->addPrefix ? '0x' : '').strtoupper($hex);
    }

    /**
     * Set whether to add the "0x" prefix to the output.
     * Changes this converter and returns it.
     */
    public function setPrefix(bool $addPrefix = true): self
    {
        $this->addPrefix = $addPrefix;

        return $this;
    }

    /**
     * Set whether to add the "0x" prefix to the output.
     * Changes this converter and returns it, like setPrefix().
     *
     * @deprecated since 1.6.0, use setPrefix() instead: in 2.0.0, withPrefix() will leave this converter unchanged and return a modified copy
     */
    public function withPrefix(bool $addPrefix = true): self
    {
        @trigger_error(sprintf('Since guillaumetissier/bit-string 1.6.0: %s::withPrefix() is deprecated, use setPrefix() instead; in 2.0.0 it will return a modified copy and leave the converter unchanged.', self::class), \E_USER_DEPRECATED);

        return $this->setPrefix($addPrefix);
    }

    private function hex2bin(mixed $value): string
    {
        if (!is_string($value)) {
            throw new \InvalidArgumentException('Value must be a string');
        }

        // Remove only the "0x" / "0X" prefix: ltrim() would also strip the leading zeros of the value
        $hex = (str_starts_with($value, '0x') || str_starts_with($value, '0X')) ? substr($value, 2) : $value;

        if (!ctype_xdigit($hex)) {
            throw new \InvalidArgumentException('Invalid hexadecimal string');
        }

        $binary = '';
        foreach (str_split($hex) as $char) {
            $binary .= str_pad(decbin((int) hexdec($char)), 4, '0', STR_PAD_LEFT);
        }

        return $binary;
    }
}

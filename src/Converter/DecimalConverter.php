<?php

declare(strict_types=1);

namespace Guillaumetissier\BitString\Converter;

use Guillaumetissier\BitString\BitString;
use Guillaumetissier\BitString\BitStringImmutable;
use Guillaumetissier\BitString\BitStringInterface;

/**
 * Converter for decimal integer format.
 */
final class DecimalConverter implements ConverterInterface
{
    public function __construct(private ?int $width = null)
    {
    }

    /**
     * Convert a decimal number to a BitString (mutable).
     *
     * @param mixed $value Decimal number (int)
     *
     * @throws \InvalidArgumentException If value is not a valid decimal number
     */
    public function toBitString(mixed $value): BitString
    {
        return BitString::fromString($this->dec2bin($value));
    }

    /**
     * Convert a decimal number to a BitStringImmutable.
     *
     * @param mixed $value Decimal number (int)
     *
     * @throws \InvalidArgumentException If value is not a valid decimal number
     */
    public function toBitStringImmutable(mixed $value): BitStringImmutable
    {
        return BitStringImmutable::fromString($this->dec2bin($value));
    }

    /**
     * Convert a BitString to a decimal number.
     * Leading zeros are ignored; the significant bits must fit in an int (at most 63 bits on 64-bit PHP).
     *
     * @throws \InvalidArgumentException If the value is greater than PHP_INT_MAX
     */
    public function fromBitString(BitStringInterface $bitString): int
    {
        $binary = $bitString->toString();

        // Beyond PHP_INT_MAX, bindec() returns a float and the cast to int gives a wrong value
        if (strlen(ltrim($binary, '0')) >= PHP_INT_SIZE * 8) {
            throw new \InvalidArgumentException(sprintf('Bit string value is greater than PHP_INT_MAX (more than %d significant bits)', PHP_INT_SIZE * 8 - 1));
        }

        return (int) bindec($binary);
    }

    /**
     * Set the fixed width for output (padding with zeros).
     * Changes this converter and returns it.
     *
     * @param int|null $width Width in bits, null for minimum width
     */
    public function setWidth(?int $width): self
    {
        $this->width = $width;

        return $this;
    }

    /**
     * Set the fixed width for output (padding with zeros).
     * Changes this converter and returns it, like setWidth().
     *
     * @param int|null $width Width in bits, null for minimum width
     *
     * @deprecated since 1.6.0, use setWidth() instead: in 2.0.0, withWidth() will leave this converter unchanged and return a modified copy
     */
    public function withWidth(?int $width): self
    {
        @trigger_error(sprintf('Since guillaumetissier/bit-string 1.6.0: %s::withWidth() is deprecated, use setWidth() instead; in 2.0.0 it will return a modified copy and leave the converter unchanged.', self::class), \E_USER_DEPRECATED);

        return $this->setWidth($width);
    }

    private function dec2bin(mixed $value): string
    {
        if (!is_int($value)) {
            throw new \InvalidArgumentException('Value must be an integer');
        }

        if ($value < 0) {
            throw new \InvalidArgumentException('Decimal number must be non-negative');
        }

        $binary = 0 === $value ? '0' : decbin($value);

        if (null !== $this->width) {
            if (strlen($binary) > $this->width) {
                throw new \InvalidArgumentException('Width is too small for the decimal value');
            }
            $binary = str_pad($binary, $this->width, '0', STR_PAD_LEFT);
        }

        return $binary;
    }
}

<?php

declare(strict_types=1);

namespace Guillaumetissier\BitString\Converter;

use Guillaumetissier\BitString\BitString;
use Guillaumetissier\BitString\BitStringImmutable;
use Guillaumetissier\BitString\BitStringInterface;

/**
 * Converter for binary string format.
 */
final class BitsConverter implements ConverterInterface
{
    /**
     * Convert an array of bits to a BitString (mutable).
     *
     * @param mixed $value array of bits (e.g., [1, 0, 0, 1, 1]); each bit is 0, 1, '0', '1', true, false, 0.0 or 1.0
     *
     * @throws \InvalidArgumentException If value is not an array of valid bits
     */
    public function toBitString(mixed $value): BitString
    {
        return BitString::fromString($this->toBinaryString($value));
    }

    /**
     * Convert an array of bits to a BitStringImmutable.
     *
     * @param mixed $value array of bits (e.g., [1, 0, 0, 1, 1]); each bit is 0, 1, '0', '1', true, false, 0.0 or 1.0
     *
     * @throws \InvalidArgumentException If value is not an array of valid bits
     */
    public function toBitStringImmutable(mixed $value): BitStringImmutable
    {
        return BitStringImmutable::fromString($this->toBinaryString($value));
    }

    /**
     * Convert a BitString to an array of bits.
     *
     * @return int[]
     */
    public function fromBitString(BitStringInterface $bitString): array
    {
        if (($string = $bitString->toString()) === '') {
            return [];
        }

        return array_map(static fn (string $b): int => intval($b), str_split($string));
    }

    private function toBinaryString(mixed $value): string
    {
        if (!is_array($value)) {
            throw new \InvalidArgumentException('Value must be an array');
        }

        $binary = '';
        foreach ($value as $bit) {
            // Strict comparisons: no intval(), which turned 'abc' into 0, 1.9 into 1 and '11' into two bits
            $binary .= match (true) {
                1 === $bit, '1' === $bit, true === $bit, 1.0 === $bit => '1',
                0 === $bit, '0' === $bit, false === $bit, 0.0 === $bit => '0',
                default => throw new \InvalidArgumentException("Each bit must be 0, 1, '0', '1', true, false, 0.0 or 1.0"),
            };
        }

        return $binary;
    }
}

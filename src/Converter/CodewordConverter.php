<?php

declare(strict_types=1);

namespace Guillaumetissier\BitString\Converter;

use Guillaumetissier\BitString\BitString;
use Guillaumetissier\BitString\BitStringImmutable;
use Guillaumetissier\BitString\BitStringInterface;

/**
 * Converter for codeword array format.
 */
final class CodewordConverter implements ConverterInterface
{
    public function __construct(private int $wordLength = 8, private bool $pad = true)
    {
    }

    /**
     * Convert an array of codewords to a BitString (mutable).
     *
     * @param mixed $value Array of binary strings
     *
     * @throws \InvalidArgumentException If value is not a valid array of codewords
     */
    public function toBitString(mixed $value): BitString
    {
        return BitString::fromString($this->joinCodewords($value));
    }

    /**
     * Convert an array of codewords to a BitStringImmutable.
     *
     * @param mixed $value Array of binary strings
     *
     * @throws \InvalidArgumentException If value is not a valid array of codewords
     */
    public function toBitStringImmutable(mixed $value): BitStringImmutable
    {
        return BitStringImmutable::fromString($this->joinCodewords($value));
    }

    /**
     * Convert a BitString to an array of codewords.
     *
     * @return array<string>
     */
    public function fromBitString(BitStringInterface $bitString): array
    {
        if ($this->wordLength < 1) {
            throw new \InvalidArgumentException('Word length must be at least 1');
        }

        $binary = $bitString->toString();

        // An empty bit string has no codeword. str_split('') gives [''] before PHP 8.2 and [] since,
        // and padding the missing last chunk crashed (PHP >= 8.2) or invented one (PHP 8.1)
        if ('' === $binary) {
            return [];
        }

        $chunks = str_split($binary, $this->wordLength);

        if ($this->pad) {
            $lastKey = array_key_last($chunks);
            if (strlen($chunks[$lastKey]) < $this->wordLength) {
                $chunks[$lastKey] = str_pad($chunks[$lastKey], $this->wordLength, '0');
            }
        }

        return $chunks;
    }

    /**
     * Set the length of each codeword.
     * Changes this converter and returns it.
     *
     * @param int $wordLength Length in bits
     */
    public function setWordLength(int $wordLength): self
    {
        $this->wordLength = $wordLength;

        return $this;
    }

    /**
     * Set the length of each codeword.
     * Changes this converter and returns it, like setWordLength().
     *
     * @param int $wordLength Length in bits
     *
     * @deprecated since 1.6.0, use setWordLength() instead: in 2.0.0, withWordLength() will leave this converter unchanged and return a modified copy
     */
    public function withWordLength(int $wordLength): self
    {
        @trigger_error(sprintf('Since guillaumetissier/bit-string 1.6.0: %s::withWordLength() is deprecated, use setWordLength() instead; in 2.0.0 it will return a modified copy and leave the converter unchanged.', self::class), \E_USER_DEPRECATED);

        return $this->setWordLength($wordLength);
    }

    /**
     * Set whether to pad the last codeword with zeros.
     * Changes this converter and returns it.
     */
    public function setPadding(bool $pad): self
    {
        $this->pad = $pad;

        return $this;
    }

    /**
     * Set whether to pad the last codeword with zeros.
     * Changes this converter and returns it, like setPadding().
     *
     * @deprecated since 1.6.0, use setPadding() instead: in 2.0.0, withPadding() will leave this converter unchanged and return a modified copy
     */
    public function withPadding(bool $pad): self
    {
        @trigger_error(sprintf('Since guillaumetissier/bit-string 1.6.0: %s::withPadding() is deprecated, use setPadding() instead; in 2.0.0 it will return a modified copy and leave the converter unchanged.', self::class), \E_USER_DEPRECATED);

        return $this->setPadding($pad);
    }

    /**
     * Join the codewords into one binary string.
     * Each codeword must be a non-empty string of 0s and 1s; codewords may have different lengths.
     *
     * @throws \InvalidArgumentException If value is not an array of codewords
     */
    private function joinCodewords(mixed $value): string
    {
        if (!is_array($value)) {
            throw new \InvalidArgumentException('Value must be an array');
        }

        foreach ($value as $codeword) {
            // implode() alone accepted ints and booleans: [1, '10', true] gave '1101'
            if (!is_string($codeword) || !preg_match('/\A[01]+\z/', $codeword)) {
                throw new \InvalidArgumentException('Each codeword must be a non-empty string of 0s and 1s');
            }
        }

        return implode('', $value);
    }
}

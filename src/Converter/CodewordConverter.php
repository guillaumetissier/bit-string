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
     * Returns a modified copy and leaves this converter unchanged; setWordLength() changes this converter instead.
     *
     * @param int $wordLength Length in bits
     */
    public function withWordLength(int $wordLength): self
    {
        $copy = clone $this;
        $copy->setWordLength($wordLength);

        return $copy;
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
     * Returns a modified copy and leaves this converter unchanged; setPadding() changes this converter instead.
     */
    public function withPadding(bool $pad): self
    {
        $copy = clone $this;
        $copy->setPadding($pad);

        return $copy;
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

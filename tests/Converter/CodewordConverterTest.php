<?php

declare(strict_types=1);

namespace Guillaumetissier\BitString\Tests\Converter;

use Guillaumetissier\BitString\BitString;
use Guillaumetissier\BitString\BitStringImmutable;
use Guillaumetissier\BitString\Converter\CodewordConverter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CodewordConverterTest extends TestCase
{
    /**
     * @param array<string> $codewords
     */
    #[DataProvider('dataToBitString')]
    public function testToBitString(array $codewords, string $expected): void
    {
        $bits = (new CodewordConverter())->toBitString($codewords);

        $this->assertInstanceOf(BitString::class, $bits);
        $this->assertSame($expected, $bits->toString());
    }

    public static function dataToBitString(): \Generator
    {
        yield 'no codeword' => [[], ''];
        yield 'one codeword' => [['1011'], '1011'];
        yield 'one byte' => [['10110101'], '10110101'];
        yield 'two codewords' => [['1011', '0101'], '10110101'];
        yield 'four codewords' => [['11', '00', '11', '00'], '11001100'];
        yield 'different lengths' => [['1', '00', '111', '0000'], '1001110000'];
        yield 'single bits' => [['1', '0', '1'], '101'];
        yield 'eight bytes' => [array_fill(0, 8, '10110101'), str_repeat('10110101', 8)];
    }

    /**
     * @param array<string> $codewords
     */
    #[DataProvider('dataToBitStringImmutable')]
    public function testToBitStringImmutable(array $codewords, string $expected): void
    {
        $bits = (new CodewordConverter())->toBitStringImmutable($codewords);

        $this->assertInstanceOf(BitStringImmutable::class, $bits);
        $this->assertSame($expected, $bits->toString());
    }

    public static function dataToBitStringImmutable(): \Generator
    {
        yield from self::dataToBitString();
    }

    #[DataProvider('dataToBitStringException')]
    public function testToBitStringException(mixed $value, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);
        (new CodewordConverter())->toBitString($value);
    }

    public static function dataToBitStringException(): \Generator
    {
        $invalidCodeword = 'Each codeword must be a non-empty string of 0s and 1s';

        yield 'not an array' => ['10110101', 'Value must be an array'];
        yield 'null' => [null, 'Value must be an array'];
        yield 'int codeword' => [[1, '10'], $invalidCodeword];
        yield 'bool codeword' => [['10', true], $invalidCodeword];
        yield 'float codeword' => [['10', 1.0], $invalidCodeword];
        yield 'null codeword' => [['10', null], $invalidCodeword];
        yield 'nested array' => [['10', ['1']], $invalidCodeword];
        yield 'empty codeword' => [['10', ''], $invalidCodeword];
        yield 'invalid character' => [['10', '12'], $invalidCodeword];
        yield 'codeword with space' => [['10', '1 0'], $invalidCodeword];
        yield 'codeword with trailing newline' => [['10', "01\n"], $invalidCodeword];
    }

    #[DataProvider('dataToBitStringImmutableException')]
    public function testToBitStringImmutableException(mixed $value, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);
        (new CodewordConverter())->toBitStringImmutable($value);
    }

    public static function dataToBitStringImmutableException(): \Generator
    {
        yield from self::dataToBitStringException();
    }

    /**
     * @param array<string> $expected
     */
    #[DataProvider('dataFromBitString')]
    public function testFromBitString(string $bits, ?int $wordLength, bool $pad, array $expected): void
    {
        $converter = null === $wordLength ? new CodewordConverter() : new CodewordConverter($wordLength, $pad);

        $this->assertSame($expected, $converter->fromBitString(BitString::fromString($bits)));
        $this->assertSame($expected, $converter->fromBitString(BitStringImmutable::fromString($bits)));
    }

    public static function dataFromBitString(): \Generator
    {
        yield 'empty with padding' => ['', 8, true, []];
        yield 'empty without padding' => ['', 8, false, []];
        yield 'empty with words of 1' => ['', 1, true, []];
        yield '1 bit, words of 1' => ['1', 1, true, ['1']];
        yield '1 bit, words of 8, with padding' => ['1', 8, true, ['10000000']];
        yield '1 bit, words of 8, without padding' => ['1', 8, false, ['1']];
        yield '4 bits, words of 1' => ['1011', 1, true, ['1', '0', '1', '1']];
        yield '8 bits, words of 2' => ['10110101', 2, true, ['10', '11', '01', '01']];
        yield '8 bits, words of 4' => ['10110101', 4, true, ['1011', '0101']];
        yield '8 bits, words of 4, exact match without padding' => ['10110101', 4, false, ['1011', '0101']];
        yield '8 bits, words of 8' => ['10110101', 8, true, ['10110101']];
        yield '8 bits, words of 1' => ['10110101', 1, false, ['1', '0', '1', '1', '0', '1', '0', '1']];
        yield '6 bits, words of 4, with padding' => ['101101', 4, true, ['1011', '0100']];
        yield '6 bits, words of 4, without padding' => ['101101', 4, false, ['1011', '01']];
        yield '9 bits, words of 8, with padding' => ['101101011', 8, true, ['10110101', '10000000']];
        yield '64 bits, words of 8' => [str_repeat('10110101', 8), 8, true, array_fill(0, 8, '10110101')];
        yield '800 bits, words of 8' => [str_repeat('10110101', 100), 8, true, array_fill(0, 100, '10110101')];
        yield 'default: words of 8 with padding' => ['1011010110', null, true, ['10110101', '10000000']];
    }

    #[DataProvider('dataFromBitStringException')]
    public function testFromBitStringException(int $wordLength): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Word length must be at least 1');
        (new CodewordConverter($wordLength))->fromBitString(BitString::fromString('1011'));
    }

    public static function dataFromBitStringException(): \Generator
    {
        yield 'word length 0' => [0];
        yield 'word length -1' => [-1];
    }

    /**
     * @param array<string> $expected
     */
    #[DataProvider('dataSetWordLength')]
    public function testSetWordLength(int $initial, int $wordLength, string $bits, array $expected): void
    {
        $converter = new CodewordConverter($initial);

        $this->assertSame($converter, $converter->setWordLength($wordLength));
        $this->assertSame($expected, $converter->fromBitString(BitString::fromString($bits)));
    }

    public static function dataSetWordLength(): \Generator
    {
        yield 'from 8 to 2' => [8, 2, '10110101', ['10', '11', '01', '01']];
        yield 'from 2 to 4' => [2, 4, '10110101', ['1011', '0101']];
        yield 'from 4 to 8' => [4, 8, '10110101', ['10110101']];
        yield 'same word length' => [4, 4, '10110101', ['1011', '0101']];
    }

    /**
     * @param array<string> $expected
     * @param array<string> $unchanged
     */
    #[DataProvider('dataWithWordLength')]
    public function testWithWordLength(int $initial, int $wordLength, string $bits, array $expected, array $unchanged): void
    {
        $bitString = BitString::fromString($bits);
        $converter = new CodewordConverter($initial, false);
        $result = $converter->withWordLength($wordLength);

        $this->assertInstanceOf(CodewordConverter::class, $result);
        $this->assertNotSame($converter, $result);
        $this->assertSame($expected, $result->fromBitString($bitString));
        $this->assertSame($unchanged, $converter->fromBitString($bitString));
    }

    public static function dataWithWordLength(): \Generator
    {
        yield 'from 8 to 2' => [8, 2, '10110101', ['10', '11', '01', '01'], ['10110101']];
        yield 'from 2 to 4' => [2, 4, '10110101', ['1011', '0101'], ['10', '11', '01', '01']];
        yield 'from 4 to 8' => [4, 8, '10110101', ['10110101'], ['1011', '0101']];
        yield 'same word length' => [4, 4, '10110101', ['1011', '0101'], ['1011', '0101']];
        yield 'padding setting kept in the copy' => [4, 8, '101101', ['101101'], ['1011', '01']];
    }

    /**
     * @param array<string> $expected
     */
    #[DataProvider('dataSetPadding')]
    public function testSetPadding(bool $initial, bool $pad, string $bits, array $expected): void
    {
        $converter = new CodewordConverter(4, $initial);

        $this->assertSame($converter, $converter->setPadding($pad));
        $this->assertSame($expected, $converter->fromBitString(BitString::fromString($bits)));
    }

    public static function dataSetPadding(): \Generator
    {
        yield 'enable padding' => [false, true, '101101', ['1011', '0100']];
        yield 'disable padding' => [true, false, '101101', ['1011', '01']];
        yield 'keep padding' => [true, true, '101101', ['1011', '0100']];
        yield 'exact match is not padded' => [false, true, '10110101', ['1011', '0101']];
    }

    /**
     * @param array<string> $expected
     * @param array<string> $unchanged
     */
    #[DataProvider('dataWithPadding')]
    public function testWithPadding(bool $initial, bool $pad, string $bits, array $expected, array $unchanged): void
    {
        $bitString = BitString::fromString($bits);
        $converter = new CodewordConverter(4, $initial);
        $result = $converter->withPadding($pad);

        $this->assertInstanceOf(CodewordConverter::class, $result);
        $this->assertNotSame($converter, $result);
        $this->assertSame($expected, $result->fromBitString($bitString));
        $this->assertSame($unchanged, $converter->fromBitString($bitString));
    }

    public static function dataWithPadding(): \Generator
    {
        yield 'enable padding' => [false, true, '101101', ['1011', '0100'], ['1011', '01']];
        yield 'disable padding' => [true, false, '101101', ['1011', '01'], ['1011', '0100']];
        yield 'keep padding' => [true, true, '101101', ['1011', '0100'], ['1011', '0100']];
        yield 'exact match is not padded' => [false, true, '10110101', ['1011', '0101'], ['1011', '0101']];
    }

    /**
     * @param array<string> $codewords
     * @param array<string> $expected
     */
    #[DataProvider('dataRoundTrip')]
    public function testRoundTrip(array $codewords, int $wordLength, bool $pad, array $expected): void
    {
        $converter = new CodewordConverter($wordLength, $pad);

        $this->assertSame($expected, $converter->fromBitString($converter->toBitString($codewords)));
    }

    public static function dataRoundTrip(): \Generator
    {
        yield 'full words with padding' => [['1011', '0101'], 4, true, ['1011', '0101']];
        yield 'full words without padding' => [['1011', '0101'], 4, false, ['1011', '0101']];
        yield 'incomplete last word with padding' => [['1011', '01'], 4, true, ['1011', '0100']];
        yield 'incomplete last word without padding' => [['1011', '01'], 4, false, ['1011', '01']];
        yield 'no codeword' => [[], 4, true, []];
    }
}

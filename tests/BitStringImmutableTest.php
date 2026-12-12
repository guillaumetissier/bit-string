<?php

declare(strict_types=1);

namespace Guillaumetissier\BitString\Tests;

use Guillaumetissier\BitString\BitStringImmutable;
use Guillaumetissier\BitString\Converter\BinaryConverter;
use Guillaumetissier\BitString\Converter\BitsConverter;
use Guillaumetissier\BitString\Converter\CodewordConverter;
use Guillaumetissier\BitString\Converter\ConverterInterface;
use Guillaumetissier\BitString\Converter\DecimalConverter;
use Guillaumetissier\BitString\Converter\HexConverter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class BitStringImmutableTest extends TestCase
{
    #[DataProvider('dataFromString')]
    public function testFromString(string $bits): void
    {
        $bitString = BitStringImmutable::fromString($bits);

        $this->assertInstanceOf(BitStringImmutable::class, $bitString);
        $this->assertSame($bits, $bitString->toString());
    }

    public static function dataFromString(): \Generator
    {
        yield 'empty' => [''];
        yield '1 bit 0' => ['0'];
        yield '1 bit 1' => ['1'];
        yield '2 bits' => ['10'];
        yield '3 bits' => ['011'];
        yield '8 bits' => ['10110101'];
        yield '9 bits' => ['101101011'];
        yield '64 bits' => [str_repeat('10110011', 8)];
        yield '1000 bits' => [str_repeat('1001', 250)];
    }

    #[DataProvider('dataFromStringException')]
    public function testFromStringException(string $bits): void
    {
        $this->expectException(\InvalidArgumentException::class);
        BitStringImmutable::fromString($bits);
    }

    public static function dataFromStringException(): \Generator
    {
        yield 'digit 2' => ['2'];
        yield 'digit in the middle' => ['102'];
        yield 'letters' => ['abc'];
        yield 'leading space' => [' 1'];
        yield 'inner space' => ['1 0'];
        yield 'trailing space' => ['10 '];
        yield 'minus sign' => ['-1'];
        yield 'binary prefix' => ['0b101'];
        yield 'trailing newline' => ["0101\n"];
        yield 'trailing CRLF' => ["0101\r\n"];
        yield 'leading newline' => ["\n0101"];
        yield 'newline only' => ["\n"];
        yield 'inner newline' => ["01\n01"];
        yield 'NUL byte' => ["01\x0001"];
    }

    #[DataProvider('dataEmpty')]
    public function testEmpty(string $expected, int $expectedLength): void
    {
        $bitString = BitStringImmutable::empty();

        $this->assertInstanceOf(BitStringImmutable::class, $bitString);
        $this->assertSame($expected, $bitString->toString());
        $this->assertSame($expectedLength, $bitString->length());
    }

    public static function dataEmpty(): \Generator
    {
        yield 'empty' => ['', 0];
    }

    #[DataProvider('dataZeros')]
    public function testZeros(int $length, string $expected): void
    {
        $bitString = BitStringImmutable::zeros($length);

        $this->assertInstanceOf(BitStringImmutable::class, $bitString);
        $this->assertSame($expected, $bitString->toString());
    }

    public static function dataZeros(): \Generator
    {
        yield '0 bit' => [0, ''];
        yield '1 bit' => [1, '0'];
        yield '2 bits' => [2, '00'];
        yield '7 bits' => [7, '0000000'];
        yield '8 bits' => [8, '00000000'];
        yield '9 bits' => [9, '000000000'];
        yield '64 bits' => [64, str_repeat('0', 64)];
        yield '1000 bits' => [1000, str_repeat('0', 1000)];
    }

    #[DataProvider('dataZerosException')]
    public function testZerosException(int $length): void
    {
        $this->expectException(\InvalidArgumentException::class);
        BitStringImmutable::zeros($length);
    }

    public static function dataZerosException(): \Generator
    {
        yield '-1' => [-1];
        yield '-100' => [-100];
        yield 'PHP_INT_MIN' => [PHP_INT_MIN];
    }

    #[DataProvider('dataOnes')]
    public function testOnes(int $length, string $expected): void
    {
        $bitString = BitStringImmutable::ones($length);

        $this->assertInstanceOf(BitStringImmutable::class, $bitString);
        $this->assertSame($expected, $bitString->toString());
    }

    public static function dataOnes(): \Generator
    {
        yield '0 bit' => [0, ''];
        yield '1 bit' => [1, '1'];
        yield '2 bits' => [2, '11'];
        yield '7 bits' => [7, '1111111'];
        yield '8 bits' => [8, '11111111'];
        yield '9 bits' => [9, '111111111'];
        yield '64 bits' => [64, str_repeat('1', 64)];
        yield '1000 bits' => [1000, str_repeat('1', 1000)];
    }

    #[DataProvider('dataOnesException')]
    public function testOnesException(int $length): void
    {
        $this->expectException(\InvalidArgumentException::class);
        BitStringImmutable::ones($length);
    }

    public static function dataOnesException(): \Generator
    {
        yield '-1' => [-1];
        yield '-100' => [-100];
        yield 'PHP_INT_MIN' => [PHP_INT_MIN];
    }

    #[DataProvider('dataToBitStringImmutable')]
    public function testToBitStringImmutable(
        ConverterInterface $converter,
        mixed $value,
        string $expectedBits,
        mixed $expectedValue,
    ): void {
        $bitString = $converter->toBitStringImmutable($value);

        $this->assertInstanceOf(BitStringImmutable::class, $bitString);
        $this->assertSame($expectedBits, $bitString->toString());
        $this->assertSame($expectedValue, $converter->fromBitString($bitString));
    }

    public static function dataToBitStringImmutable(): \Generator
    {
        yield 'binary empty' => [new BinaryConverter(), '', '', ''];
        yield 'binary 1 bit' => [new BinaryConverter(), '1', '1', '1'];
        yield 'binary 8 bits' => [new BinaryConverter(), '10110101', '10110101', '10110101'];
        yield 'hex 1 digit' => [new HexConverter(), 'F', '1111', 'F'];
        yield 'hex 2 digits' => [new HexConverter(), 'B5', '10110101', 'B5'];
        yield 'hex lowercase' => [new HexConverter(), 'b5', '10110101', 'B5'];
        yield 'hex with prefix' => [new HexConverter(true), '0xB5', '10110101', '0xB5'];
        yield 'hex 16 digits' => [new HexConverter(), 'FFFFFFFFFFFFFFFF', str_repeat('1', 64), 'FFFFFFFFFFFFFFFF'];
        yield 'decimal 0' => [new DecimalConverter(), 0, '0', 0];
        yield 'decimal 1' => [new DecimalConverter(), 1, '1', 1];
        yield 'decimal 181' => [new DecimalConverter(), 181, '10110101', 181];
        yield 'decimal with width' => [new DecimalConverter(8), 5, '00000101', 5];
        yield 'decimal PHP_INT_MAX' => [new DecimalConverter(), PHP_INT_MAX, str_repeat('1', 63), PHP_INT_MAX];
        yield 'codewords of 4 bits' => [new CodewordConverter(4), ['1011', '0101'], '10110101', ['1011', '0101']];
        yield 'codewords with padding' => [new CodewordConverter(4, true), ['1011', '01'], '101101', ['1011', '0100']];
        yield 'codewords without padding' => [new CodewordConverter(4, false), ['1011', '01'], '101101', ['1011', '01']];
        yield 'bits empty' => [new BitsConverter(), [], '', []];
        yield 'bits 4 bits' => [new BitsConverter(), [1, 0, 1, 1], '1011', [1, 0, 1, 1]];
    }

    #[DataProvider('dataGet')]
    public function testGet(string $bits, int $index, int $expected): void
    {
        $this->assertSame($expected, BitStringImmutable::fromString($bits)->get($index));
    }

    public static function dataGet(): \Generator
    {
        yield '1 bit 0' => ['0', 0, 0];
        yield '1 bit 1' => ['1', 0, 1];
        yield '2 bits first' => ['10', 0, 1];
        yield '2 bits last' => ['10', 1, 0];
        yield '4 bits index 0' => ['1011', 0, 1];
        yield '4 bits index 1' => ['1011', 1, 0];
        yield '4 bits index 2' => ['1011', 2, 1];
        yield '4 bits index 3' => ['1011', 3, 1];
        yield '8 bits last' => ['10110100', 7, 0];
        yield '64 bits first' => ['1'.str_repeat('0', 63), 0, 1];
        yield '64 bits last' => [str_repeat('0', 63).'1', 63, 1];
    }

    #[DataProvider('dataGetException')]
    public function testGetException(string $bits, int $index): void
    {
        $this->expectException(\OutOfBoundsException::class);
        BitStringImmutable::fromString($bits)->get($index);
    }

    public static function dataGetException(): \Generator
    {
        yield 'empty' => ['', 0];
        yield '1 bit index 1' => ['1', 1];
        yield '1 bit index -1' => ['1', -1];
        yield '4 bits index 4' => ['1011', 4];
        yield '4 bits index -5' => ['1011', -5];
        yield '8 bits index 100' => ['10110101', 100];
        yield 'PHP_INT_MAX' => ['10110101', PHP_INT_MAX];
        yield 'PHP_INT_MIN' => ['10110101', PHP_INT_MIN];
    }

    #[DataProvider('dataSet')]
    public function testSet(string $bits, int $index, int $value, string $expected): void
    {
        $bitString = BitStringImmutable::fromString($bits);
        $result = $bitString->set($index, $value);

        $this->assertInstanceOf(BitStringImmutable::class, $result);
        $this->assertNotSame($bitString, $result);
        $this->assertSame($expected, $result->toString());
        $this->assertSame($bits, $bitString->toString());
    }

    public static function dataSet(): \Generator
    {
        yield '1 bit 0 to 1' => ['0', 0, 1, '1'];
        yield '1 bit 1 to 0' => ['1', 0, 0, '0'];
        yield '1 bit unchanged 0' => ['0', 0, 0, '0'];
        yield '1 bit unchanged 1' => ['1', 0, 1, '1'];
        yield '4 bits index 1' => ['1011', 1, 1, '1111'];
        yield '4 bits last' => ['1011', 3, 0, '1010'];
        yield '8 bits first' => ['10110101', 0, 0, '00110101'];
        yield '64 bits last' => [str_repeat('0', 64), 63, 1, str_repeat('0', 63).'1'];
    }

    /**
     * @param class-string<\Throwable> $exception
     */
    #[DataProvider('dataSetException')]
    public function testSetException(string $bits, int $index, int $value, string $exception): void
    {
        $this->expectException($exception);
        BitStringImmutable::fromString($bits)->set($index, $value);
    }

    public static function dataSetException(): \Generator
    {
        yield 'empty' => ['', 0, 1, \OutOfBoundsException::class];
        yield 'index = length' => ['1011', 4, 1, \OutOfBoundsException::class];
        yield 'index -1' => ['1011', -1, 1, \OutOfBoundsException::class];
        yield 'value 2' => ['1011', 0, 2, \InvalidArgumentException::class];
        yield 'value -1' => ['1011', 0, -1, \InvalidArgumentException::class];
    }

    #[DataProvider('dataFlip')]
    public function testFlip(string $bits, int $index, string $expected): void
    {
        $bitString = BitStringImmutable::fromString($bits);
        $result = $bitString->flip($index);

        $this->assertInstanceOf(BitStringImmutable::class, $result);
        $this->assertNotSame($bitString, $result);
        $this->assertSame($expected, $result->toString());
        $this->assertSame($bits, $bitString->toString());
    }

    public static function dataFlip(): \Generator
    {
        yield '1 bit 0' => ['0', 0, '1'];
        yield '1 bit 1' => ['1', 0, '0'];
        yield '4 bits first' => ['1011', 0, '0011'];
        yield '4 bits index 1' => ['1011', 1, '1111'];
        yield '4 bits last' => ['1011', 3, '1010'];
        yield '8 bits' => ['10110101', 4, '10111101'];
        yield '64 bits last' => [str_repeat('1', 64), 63, str_repeat('1', 63).'0'];
    }

    #[DataProvider('dataFlipException')]
    public function testFlipException(string $bits, int $index): void
    {
        $this->expectException(\OutOfBoundsException::class);
        BitStringImmutable::fromString($bits)->flip($index);
    }

    public static function dataFlipException(): \Generator
    {
        yield 'empty' => ['', 0];
        yield 'index = length' => ['1011', 4];
        yield 'index -1' => ['1011', -1];
    }

    #[DataProvider('dataLength')]
    public function testLength(string $bits, int $expected): void
    {
        $this->assertSame($expected, BitStringImmutable::fromString($bits)->length());
    }

    public static function dataLength(): \Generator
    {
        yield 'empty' => ['', 0];
        yield '1 bit' => ['1', 1];
        yield '2 bits' => ['10', 2];
        yield '8 bits' => ['10110101', 8];
        yield '9 bits' => ['101101011', 9];
        yield '64 bits' => [str_repeat('10', 32), 64];
        yield '1000 bits' => [str_repeat('0', 1000), 1000];
    }

    #[DataProvider('dataBitCount')]
    public function testBitCount(string $bits, int $expected): void
    {
        $bitString = BitStringImmutable::fromString($bits);

        $this->assertSame($expected, $bitString->bitCount());
        $this->assertSame($bitString->length(), $bitString->bitCount());
    }

    public static function dataBitCount(): \Generator
    {
        yield from self::dataLength();
    }

    #[DataProvider('dataAnd')]
    public function testAnd(string $a, string $b, string $expected): void
    {
        $bitStringA = BitStringImmutable::fromString($a);
        $bitStringB = BitStringImmutable::fromString($b);

        $result = $bitStringA->and($bitStringB);
        $this->assertInstanceOf(BitStringImmutable::class, $result);
        $this->assertNotSame($bitStringA, $result);
        $this->assertSame($expected, $result->toString());
        $this->assertSame($expected, $bitStringA->and($b)->toString());
        $this->assertSame($a, $bitStringA->toString());
        $this->assertSame($b, $bitStringB->toString());
    }

    public static function dataAnd(): \Generator
    {
        yield 'empty' => ['', '', ''];
        yield '0 and 0' => ['0', '0', '0'];
        yield '0 and 1' => ['0', '1', '0'];
        yield '1 and 0' => ['1', '0', '0'];
        yield '1 and 1' => ['1', '1', '1'];
        yield '4 bits' => ['1100', '1010', '1000'];
        yield '8 bits' => ['10110101', '11110000', '10110000'];
        yield '64 bits with ones' => [str_repeat('10', 32), str_repeat('1', 64), str_repeat('10', 32)];
        yield '64 bits with zeros' => [str_repeat('10', 32), str_repeat('0', 64), str_repeat('0', 64)];
    }

    #[DataProvider('dataAndException')]
    public function testAndException(string $a, BitStringImmutable|string $b, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);
        BitStringImmutable::fromString($a)->and($b);
    }

    public static function dataAndException(): \Generator
    {
        yield 'shorter bit string' => ['1100', BitStringImmutable::fromString('10'), 'Bit strings must have the same length (4 and 2)'];
        yield 'longer bit string' => ['1100', BitStringImmutable::fromString('11001'), 'Bit strings must have the same length (4 and 5)'];
        yield 'empty and 1 bit' => ['', BitStringImmutable::fromString('1'), 'Bit strings must have the same length (0 and 1)'];
        yield 'shorter string' => ['1100', '10', 'Bit strings must have the same length (4 and 2)'];
        yield 'longer string' => ['1100', '110011', 'Bit strings must have the same length (4 and 6)'];
        yield 'empty and 1-bit string' => ['', '1', 'Bit strings must have the same length (0 and 1)'];
        yield 'invalid string' => ['1100', '1a10', 'Binary string must contain only 0 and 1'];
        yield 'same length string with trailing newline' => ['1100', "110\n", 'Binary string must contain only 0 and 1'];
    }

    #[DataProvider('dataOr')]
    public function testOr(string $a, string $b, string $expected): void
    {
        $bitStringA = BitStringImmutable::fromString($a);
        $bitStringB = BitStringImmutable::fromString($b);

        $result = $bitStringA->or($bitStringB);
        $this->assertInstanceOf(BitStringImmutable::class, $result);
        $this->assertNotSame($bitStringA, $result);
        $this->assertSame($expected, $result->toString());
        $this->assertSame($expected, $bitStringA->or($b)->toString());
        $this->assertSame($a, $bitStringA->toString());
        $this->assertSame($b, $bitStringB->toString());
    }

    public static function dataOr(): \Generator
    {
        yield 'empty' => ['', '', ''];
        yield '0 or 0' => ['0', '0', '0'];
        yield '0 or 1' => ['0', '1', '1'];
        yield '1 or 0' => ['1', '0', '1'];
        yield '1 or 1' => ['1', '1', '1'];
        yield '4 bits' => ['1100', '1010', '1110'];
        yield '8 bits' => ['10110101', '11110000', '11110101'];
        yield '64 bits with ones' => [str_repeat('10', 32), str_repeat('1', 64), str_repeat('1', 64)];
        yield '64 bits with zeros' => [str_repeat('10', 32), str_repeat('0', 64), str_repeat('10', 32)];
    }

    #[DataProvider('dataOrException')]
    public function testOrException(string $a, BitStringImmutable|string $b, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);
        BitStringImmutable::fromString($a)->or($b);
    }

    public static function dataOrException(): \Generator
    {
        yield from self::dataAndException();
    }

    #[DataProvider('dataXor')]
    public function testXor(string $a, string $b, string $expected): void
    {
        $bitStringA = BitStringImmutable::fromString($a);
        $bitStringB = BitStringImmutable::fromString($b);

        $result = $bitStringA->xor($bitStringB);
        $this->assertInstanceOf(BitStringImmutable::class, $result);
        $this->assertNotSame($bitStringA, $result);
        $this->assertSame($expected, $result->toString());
        $this->assertSame($expected, $bitStringA->xor($b)->toString());
        $this->assertSame($a, $bitStringA->toString());
        $this->assertSame($b, $bitStringB->toString());
    }

    public static function dataXor(): \Generator
    {
        yield 'empty' => ['', '', ''];
        yield '0 xor 0' => ['0', '0', '0'];
        yield '0 xor 1' => ['0', '1', '1'];
        yield '1 xor 0' => ['1', '0', '1'];
        yield '1 xor 1' => ['1', '1', '0'];
        yield '4 bits' => ['1100', '1010', '0110'];
        yield '8 bits' => ['10110101', '11110000', '01000101'];
        yield '64 bits with ones' => [str_repeat('10', 32), str_repeat('1', 64), str_repeat('01', 32)];
        yield '64 bits with itself' => [str_repeat('10', 32), str_repeat('10', 32), str_repeat('0', 64)];
    }

    #[DataProvider('dataXorException')]
    public function testXorException(string $a, BitStringImmutable|string $b, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);
        BitStringImmutable::fromString($a)->xor($b);
    }

    public static function dataXorException(): \Generator
    {
        yield from self::dataAndException();
    }

    #[DataProvider('dataNot')]
    public function testNot(string $bits, string $expected): void
    {
        $bitString = BitStringImmutable::fromString($bits);
        $result = $bitString->not();

        $this->assertInstanceOf(BitStringImmutable::class, $result);
        $this->assertNotSame($bitString, $result);
        $this->assertSame($expected, $result->toString());
        $this->assertSame($bits, $bitString->toString());
    }

    public static function dataNot(): \Generator
    {
        yield 'empty' => ['', ''];
        yield '1 bit 0' => ['0', '1'];
        yield '1 bit 1' => ['1', '0'];
        yield '4 bits' => ['1100', '0011'];
        yield '8 bits' => ['10110101', '01001010'];
        yield '64 bits zeros' => [str_repeat('0', 64), str_repeat('1', 64)];
        yield '64 bits alternating' => [str_repeat('10', 32), str_repeat('01', 32)];
    }

    #[DataProvider('dataShiftLeft')]
    public function testShiftLeft(string $bits, int $positions, bool $circular, string $expected): void
    {
        $bitString = BitStringImmutable::fromString($bits);
        $result = $bitString->shiftLeft($positions, $circular);

        $this->assertInstanceOf(BitStringImmutable::class, $result);
        $this->assertNotSame($bitString, $result);
        $this->assertSame($expected, $result->toString());
        $this->assertSame($bits, $bitString->toString());
    }

    public static function dataShiftLeft(): \Generator
    {
        yield 'empty by 0' => ['', 0, false, ''];
        yield 'empty by 3' => ['', 3, false, ''];
        yield '1 bit by 0' => ['1', 0, false, '1'];
        yield '1 bit by 1' => ['1', 1, false, '0'];
        yield '1 bit by 2' => ['1', 2, false, '0'];
        yield '2 bits by 1' => ['01', 1, false, '10'];
        yield '4 bits by 0' => ['1011', 0, false, '1011'];
        yield '4 bits by 1' => ['1011', 1, false, '0110'];
        yield '4 bits by 3' => ['1011', 3, false, '1000'];
        yield '4 bits by length' => ['1011', 4, false, '0000'];
        yield '4 bits by more than length' => ['1011', 5, false, '0000'];
        yield '8 bits by 2' => ['10110101', 2, false, '11010100'];
        yield '8 bits by 7' => ['10110101', 7, false, '10000000'];
        yield '8 bits by PHP_INT_MAX' => ['10110101', PHP_INT_MAX, false, '00000000'];
        yield '64 bits by 1' => [str_repeat('1', 64), 1, false, str_repeat('1', 63).'0'];
        yield '64 bits by 63' => [str_repeat('1', 64), 63, false, '1'.str_repeat('0', 63)];
        yield '64 bits by length' => [str_repeat('1', 64), 64, false, str_repeat('0', 64)];
        yield 'circular empty by 3' => ['', 3, true, ''];
        yield 'circular 1 bit by 3' => ['1', 3, true, '1'];
        yield 'circular 4 bits by 0' => ['1011', 0, true, '1011'];
        yield 'circular 4 bits by 1' => ['1011', 1, true, '0111'];
        yield 'circular 4 bits by length' => ['1011', 4, true, '1011'];
        yield 'circular 4 bits by more than length' => ['1011', 5, true, '0111'];
        yield 'circular 8 bits by 2' => ['10110101', 2, true, '11010110'];
    }

    #[DataProvider('dataShiftLeftException')]
    public function testShiftLeftException(string $bits, int $positions): void
    {
        $this->expectException(\InvalidArgumentException::class);
        BitStringImmutable::fromString($bits)->shiftLeft($positions);
    }

    public static function dataShiftLeftException(): \Generator
    {
        yield 'empty by -1' => ['', -1];
        yield '4 bits by -1' => ['1011', -1];
        yield '4 bits by -4' => ['1011', -4];
        yield '8 bits by PHP_INT_MIN' => ['10110101', PHP_INT_MIN];
    }

    #[DataProvider('dataShiftRight')]
    public function testShiftRight(string $bits, int $positions, bool $circular, string $expected): void
    {
        $bitString = BitStringImmutable::fromString($bits);
        $result = $bitString->shiftRight($positions, $circular);

        $this->assertInstanceOf(BitStringImmutable::class, $result);
        $this->assertNotSame($bitString, $result);
        $this->assertSame($expected, $result->toString());
        $this->assertSame($bits, $bitString->toString());
    }

    public static function dataShiftRight(): \Generator
    {
        yield 'empty by 0' => ['', 0, false, ''];
        yield 'empty by 3' => ['', 3, false, ''];
        yield '1 bit by 0' => ['1', 0, false, '1'];
        yield '1 bit by 1' => ['1', 1, false, '0'];
        yield '1 bit by 2' => ['1', 2, false, '0'];
        yield '2 bits by 1' => ['10', 1, false, '01'];
        yield '4 bits by 0' => ['1011', 0, false, '1011'];
        yield '4 bits by 1' => ['1011', 1, false, '0101'];
        yield '4 bits by 3' => ['1011', 3, false, '0001'];
        yield '4 bits by length' => ['1011', 4, false, '0000'];
        yield '4 bits by more than length' => ['1011', 9, false, '0000'];
        yield '8 bits by 2' => ['10110101', 2, false, '00101101'];
        yield '8 bits by 7' => ['10110101', 7, false, '00000001'];
        yield '8 bits by PHP_INT_MAX' => ['10110101', PHP_INT_MAX, false, '00000000'];
        yield '64 bits by 1' => [str_repeat('1', 64), 1, false, '0'.str_repeat('1', 63)];
        yield '64 bits by 63' => [str_repeat('1', 64), 63, false, str_repeat('0', 63).'1'];
        yield '64 bits by length' => [str_repeat('1', 64), 64, false, str_repeat('0', 64)];
        yield 'circular empty by 3' => ['', 3, true, ''];
        yield 'circular 1 bit by 3' => ['1', 3, true, '1'];
        yield 'circular 4 bits by 0' => ['1011', 0, true, '1011'];
        yield 'circular 4 bits by 1' => ['1011', 1, true, '1101'];
        yield 'circular 4 bits by length' => ['1011', 4, true, '1011'];
        yield 'circular 4 bits by more than length' => ['1011', 5, true, '1101'];
        yield 'circular 8 bits by 2' => ['10110101', 2, true, '01101101'];
    }

    #[DataProvider('dataShiftRightException')]
    public function testShiftRightException(string $bits, int $positions): void
    {
        $this->expectException(\InvalidArgumentException::class);
        BitStringImmutable::fromString($bits)->shiftRight($positions);
    }

    public static function dataShiftRightException(): \Generator
    {
        yield from self::dataShiftLeftException();
    }

    #[DataProvider('dataRotateLeft')]
    public function testRotateLeft(string $bits, int $positions, string $expected): void
    {
        $bitString = BitStringImmutable::fromString($bits);
        $result = $bitString->rotateLeft($positions);

        $this->assertInstanceOf(BitStringImmutable::class, $result);
        $this->assertNotSame($bitString, $result);
        $this->assertSame($expected, $result->toString());
        $this->assertSame($bits, $bitString->toString());
    }

    public static function dataRotateLeft(): \Generator
    {
        yield 'empty by 0' => ['', 0, ''];
        yield 'empty by 3' => ['', 3, ''];
        yield 'empty by -2' => ['', -2, ''];
        yield '1 bit by 0' => ['1', 0, '1'];
        yield '1 bit by 1' => ['1', 1, '1'];
        yield '1 bit by 5' => ['1', 5, '1'];
        yield '2 bits by 1' => ['10', 1, '01'];
        yield '2 bits by 2' => ['10', 2, '10'];
        yield '4 bits by 0' => ['1011', 0, '1011'];
        yield '4 bits by 1' => ['1011', 1, '0111'];
        yield '4 bits by 2' => ['1011', 2, '1110'];
        yield '4 bits by 3' => ['1011', 3, '1101'];
        yield '4 bits by length' => ['1011', 4, '1011'];
        yield '4 bits by more than length' => ['1011', 6, '1110'];
        yield '8 bits by 2' => ['10110101', 2, '11010110'];
        yield '8 bits by 1000003' => ['10110101', 1000003, '10101101'];
        yield '64 bits by 1' => ['1'.str_repeat('0', 63), 1, str_repeat('0', 63).'1'];
        yield '64 bits by 63' => ['1'.str_repeat('0', 63), 63, '01'.str_repeat('0', 62)];
        yield '4 bits by -1' => ['1011', -1, '1101'];
        yield '4 bits by -5' => ['1011', -5, '1101'];
        yield '8 bits by PHP_INT_MAX' => ['10110101', PHP_INT_MAX, '11011010'];
        yield '8 bits by PHP_INT_MIN' => ['10110101', PHP_INT_MIN, '10110101'];
    }

    #[DataProvider('dataRotateRight')]
    public function testRotateRight(string $bits, int $positions, string $expected): void
    {
        $bitString = BitStringImmutable::fromString($bits);
        $result = $bitString->rotateRight($positions);

        $this->assertInstanceOf(BitStringImmutable::class, $result);
        $this->assertNotSame($bitString, $result);
        $this->assertSame($expected, $result->toString());
        $this->assertSame($bits, $bitString->toString());
    }

    public static function dataRotateRight(): \Generator
    {
        yield 'empty by 0' => ['', 0, ''];
        yield 'empty by 3' => ['', 3, ''];
        yield 'empty by -2' => ['', -2, ''];
        yield '1 bit by 0' => ['1', 0, '1'];
        yield '1 bit by 1' => ['1', 1, '1'];
        yield '1 bit by 5' => ['1', 5, '1'];
        yield '2 bits by 1' => ['10', 1, '01'];
        yield '2 bits by 2' => ['10', 2, '10'];
        yield '4 bits by 0' => ['1011', 0, '1011'];
        yield '4 bits by 1' => ['1011', 1, '1101'];
        yield '4 bits by 2' => ['1011', 2, '1110'];
        yield '4 bits by 3' => ['1011', 3, '0111'];
        yield '4 bits by length' => ['1011', 4, '1011'];
        yield '4 bits by more than length' => ['1011', 6, '1110'];
        yield '8 bits by 2' => ['10110101', 2, '01101101'];
        yield '8 bits by 1000003' => ['10110101', 1000003, '10110110'];
        yield '64 bits by 1' => [str_repeat('0', 63).'1', 1, '1'.str_repeat('0', 63)];
        yield '64 bits by 63' => [str_repeat('0', 63).'1', 63, str_repeat('0', 62).'10'];
        yield '4 bits by -1' => ['1011', -1, '0111'];
        yield '4 bits by -5' => ['1011', -5, '0111'];
        yield '8 bits by PHP_INT_MAX' => ['10110101', PHP_INT_MAX, '01101011'];
        yield '8 bits by PHP_INT_MIN' => ['10110101', PHP_INT_MIN, '10110101'];
    }

    #[DataProvider('dataPopCount')]
    public function testPopCount(string $bits, int $expected): void
    {
        $this->assertSame($expected, BitStringImmutable::fromString($bits)->popCount());
    }

    public static function dataPopCount(): \Generator
    {
        yield 'empty' => ['', 0];
        yield '1 bit 0' => ['0', 0];
        yield '1 bit 1' => ['1', 1];
        yield '4 bits' => ['1011', 3];
        yield '8 bits' => ['10110101', 5];
        yield '64 zeros' => [str_repeat('0', 64), 0];
        yield '64 ones' => [str_repeat('1', 64), 64];
        yield '100 bits alternating' => [str_repeat('10', 50), 50];
    }

    #[DataProvider('dataPrepend')]
    public function testPrepend(string $bits, string $other, string $expected): void
    {
        $bitString = BitStringImmutable::fromString($bits);
        $otherBitString = BitStringImmutable::fromString($other);

        $result = $bitString->prepend($otherBitString);
        $this->assertInstanceOf(BitStringImmutable::class, $result);
        $this->assertNotSame($bitString, $result);
        $this->assertSame($expected, $result->toString());
        $this->assertSame($expected, $bitString->prepend($other)->toString());
        $this->assertSame($bits, $bitString->toString());
        $this->assertSame($other, $otherBitString->toString());
    }

    public static function dataPrepend(): \Generator
    {
        yield 'empty to empty' => ['', '', ''];
        yield '1 bit to empty' => ['', '1', '1'];
        yield 'empty to 1 bit' => ['1', '', '1'];
        yield '1 bit to 1 bit' => ['0', '1', '10'];
        yield '2 bits to 4 bits' => ['0101', '11', '110101'];
        yield '8 bits to 8 bits' => ['00000000', '11111111', '1111111100000000'];
        yield '64 bits to 1 bit' => ['0', str_repeat('1', 64), str_repeat('1', 64).'0'];
    }

    #[DataProvider('dataPrependException')]
    public function testPrependException(string $bits, string $other): void
    {
        $this->expectException(\InvalidArgumentException::class);
        BitStringImmutable::fromString($bits)->prepend($other);
    }

    public static function dataPrependException(): \Generator
    {
        yield 'letters' => ['0101', 'AB'];
        yield 'digit 2' => ['0101', '2'];
        yield 'space' => ['0101', '1 0'];
        yield 'minus sign' => ['0101', '-1'];
        yield 'to empty' => ['', 'x'];
        yield 'trailing newline' => ['0101', "1\n"];
        yield 'newline only' => ['0101', "\n"];
    }

    #[DataProvider('dataAppend')]
    public function testAppend(string $bits, string $other, string $expected): void
    {
        $bitString = BitStringImmutable::fromString($bits);
        $otherBitString = BitStringImmutable::fromString($other);

        $result = $bitString->append($otherBitString);
        $this->assertInstanceOf(BitStringImmutable::class, $result);
        $this->assertNotSame($bitString, $result);
        $this->assertSame($expected, $result->toString());
        $this->assertSame($expected, $bitString->append($other)->toString());
        $this->assertSame($bits, $bitString->toString());
        $this->assertSame($other, $otherBitString->toString());
    }

    public static function dataAppend(): \Generator
    {
        yield 'empty to empty' => ['', '', ''];
        yield '1 bit to empty' => ['', '1', '1'];
        yield 'empty to 1 bit' => ['1', '', '1'];
        yield '1 bit to 1 bit' => ['0', '1', '01'];
        yield '2 bits to 4 bits' => ['1011', '00', '101100'];
        yield '8 bits to 8 bits' => ['00000000', '11111111', '0000000011111111'];
        yield '64 bits to 1 bit' => ['0', str_repeat('1', 64), '0'.str_repeat('1', 64)];
    }

    #[DataProvider('dataAppendException')]
    public function testAppendException(string $bits, string $other): void
    {
        $this->expectException(\InvalidArgumentException::class);
        BitStringImmutable::fromString($bits)->append($other);
    }

    public static function dataAppendException(): \Generator
    {
        yield from self::dataPrependException();
    }

    #[DataProvider('dataEquals')]
    public function testEquals(string $a, string $b, bool $expected): void
    {
        $bitStringA = BitStringImmutable::fromString($a);

        $this->assertSame($expected, $bitStringA->equals(BitStringImmutable::fromString($b)));
        $this->assertSame($expected, $bitStringA->equals($b));
    }

    public static function dataEquals(): \Generator
    {
        yield 'empty and empty' => ['', '', true];
        yield 'empty and 0' => ['', '0', false];
        yield '0 and 0' => ['0', '0', true];
        yield '0 and 1' => ['0', '1', false];
        yield '0 and 00' => ['0', '00', false];
        yield '4 bits equal' => ['1011', '1011', true];
        yield '4 bits different' => ['1011', '1010', false];
        yield 'prefix' => ['1011', '10110', false];
        yield '64 bits equal' => [str_repeat('10', 32), str_repeat('10', 32), true];
        yield '64 bits different last bit' => [str_repeat('10', 32), str_repeat('10', 31).'11', false];
    }

    #[DataProvider('dataToString')]
    public function testToString(string $bits): void
    {
        $bitString = BitStringImmutable::fromString($bits);

        $this->assertSame($bits, $bitString->toString());
        $this->assertSame($bits, (string) $bitString);
    }

    public static function dataToString(): \Generator
    {
        yield 'empty' => [''];
        yield '1 bit' => ['0'];
        yield '4 bits' => ['1011'];
        yield '64 bits' => [str_repeat('10110011', 8)];
    }

    #[DataProvider('dataPad')]
    public function testPad(string $bits, int $length, bool $prepend, string $expected): void
    {
        $bitString = BitStringImmutable::fromString($bits);
        $result = $bitString->pad($length, $prepend);

        $this->assertInstanceOf(BitStringImmutable::class, $result);
        $this->assertNotSame($bitString, $result);
        $this->assertSame($expected, $result->toString());
        $this->assertSame($bits, $bitString->toString());
    }

    public static function dataPad(): \Generator
    {
        yield 'empty to 0' => ['', 0, true, ''];
        yield 'empty to 3 prepend' => ['', 3, true, '000'];
        yield 'empty to 3 append' => ['', 3, false, '000'];
        yield '1 bit to 1' => ['1', 1, true, '1'];
        yield '1 bit to 2 prepend' => ['1', 2, true, '01'];
        yield '1 bit to 2 append' => ['1', 2, false, '10'];
        yield 'negative length' => ['1010101', -1, true, '1010101'];
        yield 'shorter length' => ['1010101', 6, true, '1010101'];
        yield 'same length' => ['1010101', 7, false, '1010101'];
        yield '7 bits to 10 prepend' => ['1111111', 10, true, '0001111111'];
        yield '8 bits to 10 append' => ['11111111', 10, false, '1111111100'];
        yield '1 bit to 64 prepend' => ['1', 64, true, str_repeat('0', 63).'1'];
    }

    #[DataProvider('dataExtract')]
    public function testExtract(string $bits, int $position, int $length, string $expected): void
    {
        $result = BitStringImmutable::fromString($bits)->extract($position, $length);

        $this->assertInstanceOf(BitStringImmutable::class, $result);
        $this->assertSame($expected, $result->toString());
    }

    public static function dataExtract(): \Generator
    {
        yield '1 bit' => ['1', 0, 1, '1'];
        yield '8 bits first bit' => ['10110101', 0, 1, '1'];
        yield '8 bits last bit' => ['10110101', 7, 1, '1'];
        yield '8 bits middle' => ['10110101', 2, 4, '1101'];
        yield '8 bits whole' => ['10110101', 0, 8, '10110101'];
        yield '8 bits up to the end' => ['10110101', 5, 3, '101'];
        yield '64 bits last 8' => [str_repeat('0', 56).'10110101', 56, 8, '10110101'];
    }

    /**
     * @param class-string<\Throwable> $exception
     */
    #[DataProvider('dataExtractException')]
    public function testExtractException(string $bits, int $position, int $length, string $exception): void
    {
        $this->expectException($exception);
        BitStringImmutable::fromString($bits)->extract($position, $length);
    }

    public static function dataExtractException(): \Generator
    {
        yield 'length 0' => ['10110101', 0, 0, \InvalidArgumentException::class];
        yield 'length -1' => ['10110101', 0, -1, \InvalidArgumentException::class];
        yield 'empty' => ['', 0, 1, \OutOfBoundsException::class];
        yield 'position -1' => ['10110101', -1, 2, \OutOfBoundsException::class];
        yield 'position = length' => ['10110101', 8, 1, \OutOfBoundsException::class];
        yield 'past the end' => ['10110101', 6, 3, \OutOfBoundsException::class];
    }

    #[DataProvider('dataSlice')]
    public function testSlice(string $bits, int $start, int $end, string $expected): void
    {
        $result = BitStringImmutable::fromString($bits)->slice($start, $end);

        $this->assertInstanceOf(BitStringImmutable::class, $result);
        $this->assertSame($expected, $result->toString());
    }

    public static function dataSlice(): \Generator
    {
        yield '1 bit' => ['1', 0, 1, '1'];
        yield '8 bits first bit' => ['10110101', 0, 1, '1'];
        yield '8 bits last bit' => ['10110101', 7, 8, '1'];
        yield '8 bits middle' => ['10110101', 2, 6, '1101'];
        yield '8 bits whole' => ['10110101', 0, 8, '10110101'];
        yield '64 bits last 8' => [str_repeat('0', 56).'10110101', 56, 64, '10110101'];
    }

    /**
     * @param class-string<\Throwable> $exception
     */
    #[DataProvider('dataSliceException')]
    public function testSliceException(string $bits, int $start, int $end, string $exception): void
    {
        $this->expectException($exception);
        BitStringImmutable::fromString($bits)->slice($start, $end);
    }

    public static function dataSliceException(): \Generator
    {
        yield 'start = end' => ['10110101', 2, 2, \InvalidArgumentException::class];
        yield 'start > end' => ['10110101', 3, 2, \InvalidArgumentException::class];
        yield 'empty' => ['', 0, 1, \OutOfBoundsException::class];
        yield 'start -1' => ['10110101', -1, 2, \OutOfBoundsException::class];
        yield 'end > length' => ['10110101', 2, 9, \OutOfBoundsException::class];
    }

    #[DataProvider('dataFirst')]
    public function testFirst(string $bits, int $length, string $expected): void
    {
        $result = BitStringImmutable::fromString($bits)->first($length);

        $this->assertInstanceOf(BitStringImmutable::class, $result);
        $this->assertSame($expected, $result->toString());
    }

    public static function dataFirst(): \Generator
    {
        yield '1 bit' => ['1', 1, '1'];
        yield '2 bits first' => ['10', 1, '1'];
        yield '8 bits first 3' => ['10110101', 3, '101'];
        yield '8 bits whole' => ['10110101', 8, '10110101'];
        yield '64 bits first 63' => [str_repeat('1', 63).'0', 63, str_repeat('1', 63)];
    }

    /**
     * @param class-string<\Throwable> $exception
     */
    #[DataProvider('dataFirstException')]
    public function testFirstException(string $bits, int $length, string $exception): void
    {
        $this->expectException($exception);
        BitStringImmutable::fromString($bits)->first($length);
    }

    public static function dataFirstException(): \Generator
    {
        yield 'length 0' => ['10110101', 0, \InvalidArgumentException::class];
        yield 'length -1' => ['10110101', -1, \InvalidArgumentException::class];
        yield 'empty' => ['', 1, \OutOfBoundsException::class];
        yield 'length > bit string length' => ['10110101', 9, \OutOfBoundsException::class];
    }

    #[DataProvider('dataLast')]
    public function testLast(string $bits, int $length, string $expected): void
    {
        $result = BitStringImmutable::fromString($bits)->last($length);

        $this->assertInstanceOf(BitStringImmutable::class, $result);
        $this->assertSame($expected, $result->toString());
    }

    public static function dataLast(): \Generator
    {
        yield '1 bit' => ['1', 1, '1'];
        yield '2 bits last' => ['10', 1, '0'];
        yield '8 bits last 3' => ['10110101', 3, '101'];
        yield '8 bits whole' => ['10110101', 8, '10110101'];
        yield '64 bits last 63' => ['0'.str_repeat('1', 63), 63, str_repeat('1', 63)];
    }

    /**
     * @param class-string<\Throwable> $exception
     */
    #[DataProvider('dataLastException')]
    public function testLastException(string $bits, int $length, string $exception): void
    {
        $this->expectException($exception);
        BitStringImmutable::fromString($bits)->last($length);
    }

    public static function dataLastException(): \Generator
    {
        yield from self::dataFirstException();
    }

    #[DataProvider('dataCodeword')]
    public function testCodeword(string $bits, int $index, int $wordLength, string $expected): void
    {
        $result = BitStringImmutable::fromString($bits)->codeword($index, $wordLength);

        $this->assertInstanceOf(BitStringImmutable::class, $result);
        $this->assertSame($expected, $result->toString());
    }

    public static function dataCodeword(): \Generator
    {
        yield '1 bit word of 1' => ['1', 0, 1, '1'];
        yield '8 bits words of 1 last' => ['10110101', 7, 1, '1'];
        yield '8 bits first word of 4' => ['10110101', 0, 4, '1011'];
        yield '8 bits second word of 4' => ['10110101', 1, 4, '0101'];
        yield '8 bits word of 8' => ['10110101', 0, 8, '10110101'];
        yield '8 bits word longer than bit string' => ['10110101', 0, 16, '10110101'];
        yield '8 bits last partial word of 3' => ['10110101', 2, 3, '01'];
        yield '64 bits last word of 8' => [str_repeat('0', 56).'10110101', 7, 8, '10110101'];
    }

    /**
     * @param class-string<\Throwable> $exception
     */
    #[DataProvider('dataCodewordException')]
    public function testCodewordException(string $bits, int $index, int $wordLength, string $exception): void
    {
        $this->expectException($exception);
        BitStringImmutable::fromString($bits)->codeword($index, $wordLength);
    }

    public static function dataCodewordException(): \Generator
    {
        yield 'word length 0' => ['10110101', 0, 0, \InvalidArgumentException::class];
        yield 'word length -1' => ['10110101', 0, -1, \InvalidArgumentException::class];
        yield 'empty' => ['', 0, 1, \OutOfBoundsException::class];
        yield 'index -1' => ['10110101', -1, 4, \OutOfBoundsException::class];
        yield 'index past the end' => ['10110101', 2, 4, \OutOfBoundsException::class];
    }
}

<?php

declare(strict_types=1);

namespace Guillaumetissier\BitString\Tests;

use Guillaumetissier\BitString\BitString;
use Guillaumetissier\BitString\BitStringInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * BitString and BitStringImmutable must give the same results: the data providers
 * reuse those of BitStringImmutableTest. These tests check in addition that the
 * mutable methods change the instance itself and return it, and that they leave
 * it unchanged when they throw.
 */
class BitStringTest extends TestCase
{
    #[DataProvider('dataFromString')]
    public function testFromString(string $bits): void
    {
        $bitString = BitString::fromString($bits);

        $this->assertInstanceOf(BitString::class, $bitString);
        $this->assertSame($bits, $bitString->toString());
    }

    public static function dataFromString(): \Generator
    {
        yield from BitStringImmutableTest::dataFromString();
    }

    #[DataProvider('dataFromStringException')]
    public function testFromStringException(string $bits): void
    {
        $this->expectException(\InvalidArgumentException::class);
        BitString::fromString($bits);
    }

    public static function dataFromStringException(): \Generator
    {
        yield from BitStringImmutableTest::dataFromStringException();
    }

    #[DataProvider('dataEmpty')]
    public function testEmpty(string $expected, int $expectedLength): void
    {
        $bitString = BitString::empty();

        $this->assertInstanceOf(BitString::class, $bitString);
        $this->assertSame($expected, $bitString->toString());
        $this->assertSame($expectedLength, $bitString->length());
    }

    public static function dataEmpty(): \Generator
    {
        yield from BitStringImmutableTest::dataEmpty();
    }

    #[DataProvider('dataZeros')]
    public function testZeros(int $length, string $expected): void
    {
        $bitString = BitString::zeros($length);

        $this->assertInstanceOf(BitString::class, $bitString);
        $this->assertSame($expected, $bitString->toString());
    }

    public static function dataZeros(): \Generator
    {
        yield from BitStringImmutableTest::dataZeros();
    }

    #[DataProvider('dataZerosException')]
    public function testZerosException(int $length): void
    {
        $this->expectException(\InvalidArgumentException::class);
        BitString::zeros($length);
    }

    public static function dataZerosException(): \Generator
    {
        yield from BitStringImmutableTest::dataZerosException();
    }

    #[DataProvider('dataOnes')]
    public function testOnes(int $length, string $expected): void
    {
        $bitString = BitString::ones($length);

        $this->assertInstanceOf(BitString::class, $bitString);
        $this->assertSame($expected, $bitString->toString());
    }

    public static function dataOnes(): \Generator
    {
        yield from BitStringImmutableTest::dataOnes();
    }

    #[DataProvider('dataOnesException')]
    public function testOnesException(int $length): void
    {
        $this->expectException(\InvalidArgumentException::class);
        BitString::ones($length);
    }

    public static function dataOnesException(): \Generator
    {
        yield from BitStringImmutableTest::dataOnesException();
    }

    #[DataProvider('dataGet')]
    public function testGet(string $bits, int $index, int $expected): void
    {
        $this->assertSame($expected, BitString::fromString($bits)->get($index));
    }

    public static function dataGet(): \Generator
    {
        yield from BitStringImmutableTest::dataGet();
    }

    #[DataProvider('dataGetException')]
    public function testGetException(string $bits, int $index): void
    {
        $this->expectException(\OutOfBoundsException::class);
        BitString::fromString($bits)->get($index);
    }

    public static function dataGetException(): \Generator
    {
        yield from BitStringImmutableTest::dataGetException();
    }

    #[DataProvider('dataSet')]
    public function testSet(string $bits, int $index, int $value, string $expected): void
    {
        $bitString = BitString::fromString($bits);

        $this->assertSame($bitString, $bitString->set($index, $value));
        $this->assertSame($expected, $bitString->toString());
    }

    public static function dataSet(): \Generator
    {
        yield from BitStringImmutableTest::dataSet();
    }

    /**
     * @param class-string<\Throwable> $exception
     */
    #[DataProvider('dataSetException')]
    public function testSetException(string $bits, int $index, int $value, string $exception): void
    {
        $this->assertThrowsAndUnchanged($exception, $bits, static fn (BitString $b) => $b->set($index, $value));
    }

    public static function dataSetException(): \Generator
    {
        yield from BitStringImmutableTest::dataSetException();
    }

    #[DataProvider('dataFlip')]
    public function testFlip(string $bits, int $index, string $expected): void
    {
        $bitString = BitString::fromString($bits);

        $this->assertSame($bitString, $bitString->flip($index));
        $this->assertSame($expected, $bitString->toString());
    }

    public static function dataFlip(): \Generator
    {
        yield from BitStringImmutableTest::dataFlip();
    }

    #[DataProvider('dataFlipException')]
    public function testFlipException(string $bits, int $index): void
    {
        $this->assertThrowsAndUnchanged(\OutOfBoundsException::class, $bits, static fn (BitString $b) => $b->flip($index));
    }

    public static function dataFlipException(): \Generator
    {
        yield from BitStringImmutableTest::dataFlipException();
    }

    #[DataProvider('dataLength')]
    public function testLength(string $bits, int $expected): void
    {
        $this->assertSame($expected, BitString::fromString($bits)->length());
    }

    public static function dataLength(): \Generator
    {
        yield from BitStringImmutableTest::dataLength();
    }

    #[DataProvider('dataBitCount')]
    public function testBitCount(string $bits, int $expected): void
    {
        $bitString = BitString::fromString($bits);

        $this->assertSame($expected, $bitString->bitCount());
        $this->assertSame($bitString->length(), $bitString->bitCount());
    }

    public static function dataBitCount(): \Generator
    {
        yield from BitStringImmutableTest::dataBitCount();
    }

    #[DataProvider('dataAnd')]
    public function testAnd(string $a, string $b, string $expected): void
    {
        $bitString = BitString::fromString($a);
        $other = BitString::fromString($b);
        $this->assertSame($bitString, $bitString->and($other));
        $this->assertSame($expected, $bitString->toString());
        $this->assertSame($b, $other->toString());

        $bitString = BitString::fromString($a);
        $this->assertSame($bitString, $bitString->and($b));
        $this->assertSame($expected, $bitString->toString());
    }

    public static function dataAnd(): \Generator
    {
        yield from BitStringImmutableTest::dataAnd();
    }

    #[DataProvider('dataAndException')]
    public function testAndException(string $a, BitStringInterface|string $b, string $message): void
    {
        $this->assertThrowsAndUnchanged(\InvalidArgumentException::class, $a, static fn (BitString $bits) => $bits->and($b), $message);
    }

    public static function dataAndException(): \Generator
    {
        yield from BitStringImmutableTest::dataAndException();
    }

    #[DataProvider('dataOr')]
    public function testOr(string $a, string $b, string $expected): void
    {
        $bitString = BitString::fromString($a);
        $other = BitString::fromString($b);
        $this->assertSame($bitString, $bitString->or($other));
        $this->assertSame($expected, $bitString->toString());
        $this->assertSame($b, $other->toString());

        $bitString = BitString::fromString($a);
        $this->assertSame($bitString, $bitString->or($b));
        $this->assertSame($expected, $bitString->toString());
    }

    public static function dataOr(): \Generator
    {
        yield from BitStringImmutableTest::dataOr();
    }

    #[DataProvider('dataOrException')]
    public function testOrException(string $a, BitStringInterface|string $b, string $message): void
    {
        $this->assertThrowsAndUnchanged(\InvalidArgumentException::class, $a, static fn (BitString $bits) => $bits->or($b), $message);
    }

    public static function dataOrException(): \Generator
    {
        yield from BitStringImmutableTest::dataOrException();
    }

    #[DataProvider('dataXor')]
    public function testXor(string $a, string $b, string $expected): void
    {
        $bitString = BitString::fromString($a);
        $other = BitString::fromString($b);
        $this->assertSame($bitString, $bitString->xor($other));
        $this->assertSame($expected, $bitString->toString());
        $this->assertSame($b, $other->toString());

        $bitString = BitString::fromString($a);
        $this->assertSame($bitString, $bitString->xor($b));
        $this->assertSame($expected, $bitString->toString());
    }

    public static function dataXor(): \Generator
    {
        yield from BitStringImmutableTest::dataXor();
    }

    #[DataProvider('dataXorException')]
    public function testXorException(string $a, BitStringInterface|string $b, string $message): void
    {
        $this->assertThrowsAndUnchanged(\InvalidArgumentException::class, $a, static fn (BitString $bits) => $bits->xor($b), $message);
    }

    public static function dataXorException(): \Generator
    {
        yield from BitStringImmutableTest::dataXorException();
    }

    #[DataProvider('dataNot')]
    public function testNot(string $bits, string $expected): void
    {
        $bitString = BitString::fromString($bits);

        $this->assertSame($bitString, $bitString->not());
        $this->assertSame($expected, $bitString->toString());
    }

    public static function dataNot(): \Generator
    {
        yield from BitStringImmutableTest::dataNot();
    }

    #[DataProvider('dataShiftLeft')]
    public function testShiftLeft(string $bits, int $positions, bool $circular, string $expected): void
    {
        $bitString = BitString::fromString($bits);

        $this->assertSame($bitString, $bitString->shiftLeft($positions, $circular));
        $this->assertSame($expected, $bitString->toString());
    }

    public static function dataShiftLeft(): \Generator
    {
        yield from BitStringImmutableTest::dataShiftLeft();
    }

    #[DataProvider('dataShiftLeftException')]
    public function testShiftLeftException(string $bits, int $positions): void
    {
        $this->assertThrowsAndUnchanged(\InvalidArgumentException::class, $bits, static fn (BitString $b) => $b->shiftLeft($positions));
    }

    public static function dataShiftLeftException(): \Generator
    {
        yield from BitStringImmutableTest::dataShiftLeftException();
    }

    #[DataProvider('dataShiftRight')]
    public function testShiftRight(string $bits, int $positions, bool $circular, string $expected): void
    {
        $bitString = BitString::fromString($bits);

        $this->assertSame($bitString, $bitString->shiftRight($positions, $circular));
        $this->assertSame($expected, $bitString->toString());
    }

    public static function dataShiftRight(): \Generator
    {
        yield from BitStringImmutableTest::dataShiftRight();
    }

    #[DataProvider('dataShiftRightException')]
    public function testShiftRightException(string $bits, int $positions): void
    {
        $this->assertThrowsAndUnchanged(\InvalidArgumentException::class, $bits, static fn (BitString $b) => $b->shiftRight($positions));
    }

    public static function dataShiftRightException(): \Generator
    {
        yield from BitStringImmutableTest::dataShiftRightException();
    }

    #[DataProvider('dataRotateLeft')]
    public function testRotateLeft(string $bits, int $positions, string $expected): void
    {
        $bitString = BitString::fromString($bits);

        $this->assertSame($bitString, $bitString->rotateLeft($positions));
        $this->assertSame($expected, $bitString->toString());
    }

    public static function dataRotateLeft(): \Generator
    {
        yield from BitStringImmutableTest::dataRotateLeft();
    }

    #[DataProvider('dataRotateRight')]
    public function testRotateRight(string $bits, int $positions, string $expected): void
    {
        $bitString = BitString::fromString($bits);

        $this->assertSame($bitString, $bitString->rotateRight($positions));
        $this->assertSame($expected, $bitString->toString());
    }

    public static function dataRotateRight(): \Generator
    {
        yield from BitStringImmutableTest::dataRotateRight();
    }

    #[DataProvider('dataPopCount')]
    public function testPopCount(string $bits, int $expected): void
    {
        $this->assertSame($expected, BitString::fromString($bits)->popCount());
    }

    public static function dataPopCount(): \Generator
    {
        yield from BitStringImmutableTest::dataPopCount();
    }

    #[DataProvider('dataPrepend')]
    public function testPrepend(string $bits, string $other, string $expected): void
    {
        $bitString = BitString::fromString($bits);
        $otherBitString = BitString::fromString($other);
        $this->assertSame($bitString, $bitString->prepend($otherBitString));
        $this->assertSame($expected, $bitString->toString());
        $this->assertSame($other, $otherBitString->toString());

        $bitString = BitString::fromString($bits);
        $this->assertSame($bitString, $bitString->prepend($other));
        $this->assertSame($expected, $bitString->toString());
    }

    public static function dataPrepend(): \Generator
    {
        yield from BitStringImmutableTest::dataPrepend();
    }

    #[DataProvider('dataPrependException')]
    public function testPrependException(string $bits, string $other): void
    {
        $this->assertThrowsAndUnchanged(\InvalidArgumentException::class, $bits, static fn (BitString $b) => $b->prepend($other));
    }

    public static function dataPrependException(): \Generator
    {
        yield from BitStringImmutableTest::dataPrependException();
    }

    #[DataProvider('dataAppend')]
    public function testAppend(string $bits, string $other, string $expected): void
    {
        $bitString = BitString::fromString($bits);
        $otherBitString = BitString::fromString($other);
        $this->assertSame($bitString, $bitString->append($otherBitString));
        $this->assertSame($expected, $bitString->toString());
        $this->assertSame($other, $otherBitString->toString());

        $bitString = BitString::fromString($bits);
        $this->assertSame($bitString, $bitString->append($other));
        $this->assertSame($expected, $bitString->toString());
    }

    public static function dataAppend(): \Generator
    {
        yield from BitStringImmutableTest::dataAppend();
    }

    #[DataProvider('dataAppendException')]
    public function testAppendException(string $bits, string $other): void
    {
        $this->assertThrowsAndUnchanged(\InvalidArgumentException::class, $bits, static fn (BitString $b) => $b->append($other));
    }

    public static function dataAppendException(): \Generator
    {
        yield from BitStringImmutableTest::dataAppendException();
    }

    #[DataProvider('dataEquals')]
    public function testEquals(string $a, string $b, bool $expected): void
    {
        $bitString = BitString::fromString($a);

        $this->assertSame($expected, $bitString->equals(BitString::fromString($b)));
        $this->assertSame($expected, $bitString->equals($b));
    }

    public static function dataEquals(): \Generator
    {
        yield from BitStringImmutableTest::dataEquals();
    }

    #[DataProvider('dataToString')]
    public function testToString(string $bits): void
    {
        $bitString = BitString::fromString($bits);

        $this->assertSame($bits, $bitString->toString());
        $this->assertSame($bits, (string) $bitString);
    }

    public static function dataToString(): \Generator
    {
        yield from BitStringImmutableTest::dataToString();
    }

    #[DataProvider('dataPad')]
    public function testPad(string $bits, int $length, bool $prepend, string $expected): void
    {
        $bitString = BitString::fromString($bits);

        $this->assertSame($bitString, $bitString->pad($length, $prepend));
        $this->assertSame($expected, $bitString->toString());
    }

    public static function dataPad(): \Generator
    {
        yield from BitStringImmutableTest::dataPad();
    }

    #[DataProvider('dataExtract')]
    public function testExtract(string $bits, int $position, int $length, string $expected): void
    {
        $bitString = BitString::fromString($bits);
        $result = $bitString->extract($position, $length);

        $this->assertInstanceOf(BitString::class, $result);
        $this->assertNotSame($bitString, $result);
        $this->assertSame($expected, $result->toString());
        $this->assertSame($bits, $bitString->toString());
    }

    public static function dataExtract(): \Generator
    {
        yield from BitStringImmutableTest::dataExtract();
    }

    /**
     * @param class-string<\Throwable> $exception
     */
    #[DataProvider('dataExtractException')]
    public function testExtractException(string $bits, int $position, int $length, string $exception): void
    {
        $this->expectException($exception);
        BitString::fromString($bits)->extract($position, $length);
    }

    public static function dataExtractException(): \Generator
    {
        yield from BitStringImmutableTest::dataExtractException();
    }

    #[DataProvider('dataSlice')]
    public function testSlice(string $bits, int $start, int $end, string $expected): void
    {
        $bitString = BitString::fromString($bits);
        $result = $bitString->slice($start, $end);

        $this->assertInstanceOf(BitString::class, $result);
        $this->assertNotSame($bitString, $result);
        $this->assertSame($expected, $result->toString());
        $this->assertSame($bits, $bitString->toString());
    }

    public static function dataSlice(): \Generator
    {
        yield from BitStringImmutableTest::dataSlice();
    }

    /**
     * @param class-string<\Throwable> $exception
     */
    #[DataProvider('dataSliceException')]
    public function testSliceException(string $bits, int $start, int $end, string $exception): void
    {
        $this->expectException($exception);
        BitString::fromString($bits)->slice($start, $end);
    }

    public static function dataSliceException(): \Generator
    {
        yield from BitStringImmutableTest::dataSliceException();
    }

    #[DataProvider('dataFirst')]
    public function testFirst(string $bits, int $length, string $expected): void
    {
        $bitString = BitString::fromString($bits);
        $result = $bitString->first($length);

        $this->assertInstanceOf(BitString::class, $result);
        $this->assertNotSame($bitString, $result);
        $this->assertSame($expected, $result->toString());
        $this->assertSame($bits, $bitString->toString());
    }

    public static function dataFirst(): \Generator
    {
        yield from BitStringImmutableTest::dataFirst();
    }

    /**
     * @param class-string<\Throwable> $exception
     */
    #[DataProvider('dataFirstException')]
    public function testFirstException(string $bits, int $length, string $exception): void
    {
        $this->expectException($exception);
        BitString::fromString($bits)->first($length);
    }

    public static function dataFirstException(): \Generator
    {
        yield from BitStringImmutableTest::dataFirstException();
    }

    #[DataProvider('dataLast')]
    public function testLast(string $bits, int $length, string $expected): void
    {
        $bitString = BitString::fromString($bits);
        $result = $bitString->last($length);

        $this->assertInstanceOf(BitString::class, $result);
        $this->assertNotSame($bitString, $result);
        $this->assertSame($expected, $result->toString());
        $this->assertSame($bits, $bitString->toString());
    }

    public static function dataLast(): \Generator
    {
        yield from BitStringImmutableTest::dataLast();
    }

    /**
     * @param class-string<\Throwable> $exception
     */
    #[DataProvider('dataLastException')]
    public function testLastException(string $bits, int $length, string $exception): void
    {
        $this->expectException($exception);
        BitString::fromString($bits)->last($length);
    }

    public static function dataLastException(): \Generator
    {
        yield from BitStringImmutableTest::dataLastException();
    }

    #[DataProvider('dataCodeword')]
    public function testCodeword(string $bits, int $index, int $wordLength, string $expected): void
    {
        $bitString = BitString::fromString($bits);
        $result = $bitString->codeword($index, $wordLength);

        $this->assertInstanceOf(BitString::class, $result);
        $this->assertNotSame($bitString, $result);
        $this->assertSame($expected, $result->toString());
        $this->assertSame($bits, $bitString->toString());
    }

    public static function dataCodeword(): \Generator
    {
        yield from BitStringImmutableTest::dataCodeword();
    }

    /**
     * @param class-string<\Throwable> $exception
     */
    #[DataProvider('dataCodewordException')]
    public function testCodewordException(string $bits, int $index, int $wordLength, string $exception): void
    {
        $this->expectException($exception);
        BitString::fromString($bits)->codeword($index, $wordLength);
    }

    public static function dataCodewordException(): \Generator
    {
        yield from BitStringImmutableTest::dataCodewordException();
    }

    /**
     * Run a mutating operation that must throw, and check that it left the bit string unchanged.
     *
     * @param class-string<\Throwable>   $exception
     * @param callable(BitString): mixed $operation
     * @param string|null                $message   Expected message, if it must be checked
     */
    private function assertThrowsAndUnchanged(string $exception, string $bits, callable $operation, ?string $message = null): void
    {
        $bitString = BitString::fromString($bits);

        try {
            $operation($bitString);
        } catch (\Throwable $e) {
            $this->assertInstanceOf($exception, $e);
            if (null !== $message) {
                $this->assertSame($message, $e->getMessage());
            }
            $this->assertSame($bits, $bitString->toString());

            return;
        }

        $this->fail($exception.' expected');
    }
}

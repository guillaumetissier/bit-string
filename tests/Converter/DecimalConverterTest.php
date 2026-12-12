<?php

declare(strict_types=1);

namespace Guillaumetissier\BitString\Tests\Converter;

use Guillaumetissier\BitString\BitString;
use Guillaumetissier\BitString\BitStringImmutable;
use Guillaumetissier\BitString\Converter\DecimalConverter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DecimalConverterTest extends TestCase
{
    #[DataProvider('dataToBitString')]
    public function testToBitString(int $value, ?int $width, string $expected): void
    {
        $bits = (new DecimalConverter($width))->toBitString($value);

        $this->assertInstanceOf(BitString::class, $bits);
        $this->assertSame($expected, $bits->toString());
    }

    public static function dataToBitString(): \Generator
    {
        yield '0' => [0, null, '0'];
        yield '1' => [1, null, '1'];
        yield '5' => [5, null, '101'];
        yield '16' => [16, null, '10000'];
        yield '181' => [181, null, '10110101'];
        yield '256' => [256, null, '100000000'];
        yield '65535' => [65535, null, '1111111111111111'];
        yield 'PHP_INT_MAX' => [PHP_INT_MAX, null, str_repeat('1', 63)];
        yield '0 with width 4' => [0, 4, '0000'];
        yield '5 with width 8' => [5, 8, '00000101'];
        yield '255 with exact width 8' => [255, 8, '11111111'];
        yield '1 with width 64' => [1, 64, str_repeat('0', 63).'1'];
    }

    #[DataProvider('dataToBitStringImmutable')]
    public function testToBitStringImmutable(int $value, ?int $width, string $expected): void
    {
        $bits = (new DecimalConverter($width))->toBitStringImmutable($value);

        $this->assertInstanceOf(BitStringImmutable::class, $bits);
        $this->assertSame($expected, $bits->toString());
    }

    public static function dataToBitStringImmutable(): \Generator
    {
        yield from self::dataToBitString();
    }

    #[DataProvider('dataToBitStringException')]
    public function testToBitStringException(mixed $value, ?int $width, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);
        (new DecimalConverter($width))->toBitString($value);
    }

    public static function dataToBitStringException(): \Generator
    {
        yield 'numeric string' => ['123', null, 'Value must be an integer'];
        yield 'float' => [1.0, null, 'Value must be an integer'];
        yield 'null' => [null, null, 'Value must be an integer'];
        yield 'negative' => [-1, null, 'Decimal number must be non-negative'];
        yield 'PHP_INT_MIN' => [PHP_INT_MIN, null, 'Decimal number must be non-negative'];
        yield 'width too small' => [255, 4, 'Width is too small for the decimal value'];
        yield 'width too small by one' => [255, 7, 'Width is too small for the decimal value'];
        yield '0 with width 0' => [0, 0, 'Width is too small for the decimal value'];
    }

    #[DataProvider('dataToBitStringImmutableException')]
    public function testToBitStringImmutableException(mixed $value, ?int $width, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);
        (new DecimalConverter($width))->toBitStringImmutable($value);
    }

    public static function dataToBitStringImmutableException(): \Generator
    {
        yield from self::dataToBitStringException();
    }

    #[DataProvider('dataFromBitString')]
    public function testFromBitString(string $bits, int $expected): void
    {
        $converter = new DecimalConverter();

        $this->assertSame($expected, $converter->fromBitString(BitString::fromString($bits)));
        $this->assertSame($expected, $converter->fromBitString(BitStringImmutable::fromString($bits)));
    }

    public static function dataFromBitString(): \Generator
    {
        yield 'empty' => ['', 0];
        yield '0' => ['0', 0];
        yield '1' => ['1', 1];
        yield '8 bits' => ['10110101', 181];
        yield 'leading zeros' => ['00000101', 5];
        yield '100 zeros' => [str_repeat('0', 100), 0];
        yield '2^62' => ['1'.str_repeat('0', 62), 2 ** 62];
        yield 'PHP_INT_MAX (63 ones)' => [str_repeat('1', 63), PHP_INT_MAX];
        yield 'PHP_INT_MAX with leading zeros (70 bits)' => [str_repeat('0', 7).str_repeat('1', 63), PHP_INT_MAX];
    }

    #[DataProvider('dataFromBitStringException')]
    public function testFromBitStringException(string $bits): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Bit string value is greater than PHP_INT_MAX');
        (new DecimalConverter())->fromBitString(BitString::fromString($bits));
    }

    public static function dataFromBitStringException(): \Generator
    {
        yield '2^63 (PHP_INT_MAX + 1)' => ['1'.str_repeat('0', 63)];
        yield '64 ones' => [str_repeat('1', 64)];
        yield '2^63 with a leading zero' => ['01'.str_repeat('0', 63)];
        yield '70 ones' => [str_repeat('1', 70)];
        yield '1000 bits' => [str_repeat('1', 1000)];
    }

    #[DataProvider('dataSetWidth')]
    public function testSetWidth(?int $initial, ?int $width, int $value, string $expected): void
    {
        $converter = new DecimalConverter($initial);

        $this->assertSame($converter, $converter->setWidth($width));
        $this->assertSame($expected, $converter->toBitString($value)->toString());
    }

    public static function dataSetWidth(): \Generator
    {
        yield 'set a width' => [null, 8, 5, '00000101'];
        yield 'change the width' => [4, 8, 5, '00000101'];
        yield 'reduce the width' => [8, 4, 5, '0101'];
        yield 'remove the width' => [8, null, 5, '101'];
        yield 'keep no width' => [null, null, 5, '101'];
    }

    #[DataProvider('dataWithWidth')]
    public function testWithWidth(?int $initial, ?int $width, int $value, string $expected, string $unchanged): void
    {
        $converter = new DecimalConverter($initial);
        $result = $converter->withWidth($width);

        $this->assertInstanceOf(DecimalConverter::class, $result);
        $this->assertNotSame($converter, $result);
        $this->assertSame($expected, $result->toBitString($value)->toString());
        $this->assertSame($unchanged, $converter->toBitString($value)->toString());
    }

    public static function dataWithWidth(): \Generator
    {
        yield 'set a width' => [null, 8, 5, '00000101', '101'];
        yield 'change the width' => [4, 8, 5, '00000101', '0101'];
        yield 'reduce the width' => [8, 4, 5, '0101', '00000101'];
        yield 'remove the width' => [8, null, 5, '101', '00000101'];
        yield 'keep no width' => [null, null, 5, '101', '101'];
    }

    #[DataProvider('dataRoundTrip')]
    public function testRoundTrip(int $value, ?int $width): void
    {
        $converter = new DecimalConverter($width);

        $this->assertSame($value, $converter->fromBitString($converter->toBitString($value)));
    }

    public static function dataRoundTrip(): \Generator
    {
        yield '0' => [0, null];
        yield '181' => [181, null];
        yield '181 with width 16' => [181, 16];
        yield 'PHP_INT_MAX' => [PHP_INT_MAX, null];
        yield 'PHP_INT_MAX with width 64' => [PHP_INT_MAX, 64];
    }
}

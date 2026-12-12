<?php

declare(strict_types=1);

namespace Guillaumetissier\BitString\Tests\Converter;

use Guillaumetissier\BitString\BitString;
use Guillaumetissier\BitString\BitStringImmutable;
use Guillaumetissier\BitString\BitStringInterface;
use Guillaumetissier\BitString\Converter\HexConverter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class HexConverterTest extends TestCase
{
    use CapturesDeprecationsTrait;

    #[DataProvider('dataToBitString')]
    public function testToBitString(string $hex, string $expected): void
    {
        $bits = (new HexConverter())->toBitString($hex);

        $this->assertInstanceOf(BitString::class, $bits);
        $this->assertSame($expected, $bits->toString());
    }

    public static function dataToBitString(): \Generator
    {
        yield 'single digit 0' => ['0', '0000'];
        yield 'single digit F' => ['F', '1111'];
        yield 'two digits' => ['B5', '10110101'];
        yield 'lowercase' => ['b5', '10110101'];
        yield 'leading zeros' => ['00FF', '0000000011111111'];
        yield 'prefix 0x' => ['0xB5', '10110101'];
        yield 'prefix 0X' => ['0XB5', '10110101'];
        yield 'prefix 0x and lowercase' => ['0xb5', '10110101'];
        yield 'prefix then 0' => ['0x0', '0000'];
        yield 'prefix then 00' => ['0x00', '00000000'];
        yield 'prefix then leading zeros' => ['0x00FF', '0000000011111111'];
        yield 'prefix 0X then leading zeros' => ['0X00ff', '0000000011111111'];
        yield 'prefix then 0 then x digit' => ['0x0A', '00001010'];
        yield 'all digits' => ['0123456789ABCDEF', '0000000100100011010001010110011110001001101010111100110111101111'];
        yield '16 digits' => ['FFFFFFFFFFFFFFFF', str_repeat('1', 64)];
    }

    #[DataProvider('dataToBitStringImmutable')]
    public function testToBitStringImmutable(string $hex, string $expected): void
    {
        $bits = (new HexConverter())->toBitStringImmutable($hex);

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
        (new HexConverter())->toBitString($value);
    }

    public static function dataToBitStringException(): \Generator
    {
        yield 'int' => [123, 'Value must be a string'];
        yield 'null' => [null, 'Value must be a string'];
        yield 'empty' => ['', 'Invalid hexadecimal string'];
        yield 'prefix only' => ['0x', 'Invalid hexadecimal string'];
        yield 'prefix 0X only' => ['0X', 'Invalid hexadecimal string'];
        yield 'not hexadecimal' => ['XYZ', 'Invalid hexadecimal string'];
        yield 'prefix then not hexadecimal' => ['0xG1', 'Invalid hexadecimal string'];
        yield 'x without 0' => ['xB5', 'Invalid hexadecimal string'];
        yield 'double prefix' => ['0x0xB5', 'Invalid hexadecimal string'];
        yield 'leading space' => [' B5', 'Invalid hexadecimal string'];
        yield 'trailing newline' => ["B5\n", 'Invalid hexadecimal string'];
    }

    #[DataProvider('dataToBitStringImmutableException')]
    public function testToBitStringImmutableException(mixed $value, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);
        (new HexConverter())->toBitStringImmutable($value);
    }

    public static function dataToBitStringImmutableException(): \Generator
    {
        yield from self::dataToBitStringException();
    }

    #[DataProvider('dataFromBitString')]
    public function testFromBitString(BitStringInterface $bits, bool $addPrefix, string $expected): void
    {
        $this->assertSame($expected, (new HexConverter($addPrefix))->fromBitString($bits));
    }

    public static function dataFromBitString(): \Generator
    {
        yield 'empty' => [BitString::empty(), false, ''];
        yield 'empty with prefix' => [BitString::empty(), true, '0x'];
        yield 'empty immutable' => [BitStringImmutable::empty(), false, ''];
        yield '4 bits 0' => [BitString::fromString('0000'), false, '0'];
        yield '4 bits F' => [BitString::fromString('1111'), false, 'F'];
        yield '8 bits' => [BitString::fromString('10110101'), false, 'B5'];
        yield 'immutable' => [BitStringImmutable::fromString('10110101'), false, 'B5'];
        yield '3 bits padded on the left' => [BitString::fromString('101'), false, '5'];
        yield '5 bits padded on the left' => [BitString::fromString('11111'), false, '1F'];
        yield 'leading zeros kept' => [BitString::fromString('0000000011111111'), false, '00FF'];
        yield '64 bits' => [BitString::ones(64), false, 'FFFFFFFFFFFFFFFF'];
        yield 'with prefix' => [BitString::fromString('10110101'), true, '0xB5'];
        yield 'with prefix and leading zeros' => [BitString::fromString('00001010'), true, '0x0A'];
    }

    #[DataProvider('dataSetPrefix')]
    public function testSetPrefix(bool $initial, ?bool $addPrefix, string $expected): void
    {
        $converter = new HexConverter($initial);
        [$result, $deprecations] = $this->captureDeprecations(
            static fn () => null === $addPrefix ? $converter->setPrefix() : $converter->setPrefix($addPrefix)
        );

        $this->assertSame($converter, $result);
        $this->assertSame([], $deprecations);
        $this->assertSame($expected, $converter->fromBitString(BitString::fromString('10110101')));
    }

    public static function dataSetPrefix(): \Generator
    {
        yield 'default argument adds the prefix' => [false, null, '0xB5'];
        yield 'add the prefix' => [false, true, '0xB5'];
        yield 'remove the prefix' => [true, false, 'B5'];
        yield 'keep the prefix' => [true, true, '0xB5'];
        yield 'keep no prefix' => [false, false, 'B5'];
    }

    #[DataProvider('dataWithPrefix')]
    public function testWithPrefix(bool $initial, ?bool $addPrefix, string $expected): void
    {
        $converter = new HexConverter($initial);
        [$result, $deprecations] = $this->captureDeprecations(
            static fn () => null === $addPrefix ? $converter->withPrefix() : $converter->withPrefix($addPrefix)
        );

        $this->assertSame($converter, $result);
        $this->assertDeprecatedFor($deprecations, HexConverter::class, 'withPrefix', 'setPrefix');
        $this->assertSame($expected, $converter->fromBitString(BitString::fromString('10110101')));
    }

    public static function dataWithPrefix(): \Generator
    {
        yield from self::dataSetPrefix();
    }

    #[DataProvider('dataRoundTrip')]
    public function testRoundTrip(string $hex, bool $addPrefix): void
    {
        $converter = new HexConverter($addPrefix);

        $this->assertSame($hex, $converter->fromBitString($converter->toBitString($hex)));
    }

    public static function dataRoundTrip(): \Generator
    {
        yield 'two digits' => ['B5', false];
        yield 'word' => ['DEADBEEF', false];
        yield 'all digits' => ['0123456789ABCDEF', false];
        yield 'zero' => ['0', false];
        yield 'with prefix' => ['0xB5', true];
        yield 'with prefix, one zero' => ['0x0', true];
        yield 'with prefix, two zeros' => ['0x00', true];
        yield 'with prefix, leading zeros' => ['0x00FF', true];
        yield 'with prefix, zero then digit' => ['0x0A', true];
    }
}

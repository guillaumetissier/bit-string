<?php

declare(strict_types=1);

namespace Guillaumetissier\BitString\Tests\Converter;

use Guillaumetissier\BitString\BitString;
use Guillaumetissier\BitString\BitStringImmutable;
use Guillaumetissier\BitString\Converter\HexConverter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class HexConverterTest extends TestCase
{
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

    #[DataProvider('dataToBitStringException')]
    public function testToBitStringException(string $hex): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid hexadecimal string');
        (new HexConverter())->toBitString($hex);
    }

    public static function dataToBitStringException(): \Generator
    {
        yield 'empty' => [''];
        yield 'prefix only' => ['0x'];
        yield 'prefix 0X only' => ['0X'];
        yield 'not hexadecimal' => ['XYZ'];
        yield 'prefix then not hexadecimal' => ['0xG1'];
        yield 'x without 0' => ['xB5'];
        yield 'double prefix' => ['0x0xB5'];
        yield 'leading space' => [' B5'];
        yield 'trailing newline' => ["B5\n"];
    }

    public function testToBitStringImmutable(): void
    {
        $converter = new HexConverter();
        $bits = $converter->toBitStringImmutable('B5');

        $this->assertInstanceOf(BitStringImmutable::class, $bits);
        $this->assertEquals('10110101', $bits->toString());
    }

    public function testFromBitString(): void
    {
        $converter = new HexConverter();
        $bits = BitString::fromString('10110101');

        $this->assertEquals('B5', $converter->fromBitString($bits));
    }

    public function testWithPrefix(): void
    {
        $converter = new HexConverter();
        $converter->withPrefix(true);
        $bits = BitString::fromString('10110101');

        $this->assertEquals('0xB5', $converter->fromBitString($bits));
    }

    public function testWithoutPrefix(): void
    {
        $converter = new HexConverter();
        $converter->withPrefix(false);
        $bits = BitString::fromString('10110101');

        $this->assertEquals('B5', $converter->fromBitString($bits));
    }

    public function testPadding(): void
    {
        $converter = new HexConverter();
        $bits = BitString::fromString('101'); // 3 bits

        // Should pad to 4 bits (0101) = 5 in hex
        $this->assertEquals('5', $converter->fromBitString($bits));
    }

    public function testPaddingMultipleDigits(): void
    {
        $converter = new HexConverter();
        $bits = BitString::fromString('11111'); // 5 bits

        // Should pad to 8 bits (00011111) = 1F in hex
        $this->assertEquals('1F', $converter->fromBitString($bits));
    }

    public function testThrowsOnInvalidType(): void
    {
        $converter = new HexConverter();

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Value must be a string');
        $converter->toBitString(123);
    }

    public function testRoundTrip(): void
    {
        $converter = new HexConverter();
        $original = 'DEADBEEF';

        $bits = $converter->toBitString($original);
        $result = $converter->fromBitString($bits);

        $this->assertEquals($original, $result);
    }

    public function testRoundTripWithPrefix(): void
    {
        $converter = new HexConverter();
        $converter->withPrefix(true);

        $bits = $converter->toBitString('0xB5');
        $result = $converter->fromBitString($bits);

        $this->assertEquals('0xB5', $result);
    }

    #[DataProvider('dataRoundTripKeepsLeadingZeros')]
    public function testRoundTripKeepsLeadingZeros(string $hex): void
    {
        $converter = new HexConverter(true);

        $this->assertSame($hex, $converter->fromBitString($converter->toBitString($hex)));
    }

    public static function dataRoundTripKeepsLeadingZeros(): \Generator
    {
        yield 'one zero' => ['0x0'];
        yield 'two zeros' => ['0x00'];
        yield 'leading zeros' => ['0x00FF'];
        yield 'zero then digit' => ['0x0A'];
    }

    public function testAllHexDigits(): void
    {
        $converter = new HexConverter();

        $hexDigits = '123456789ABCDEF';
        $bits = $converter->toBitString($hexDigits);
        $result = $converter->fromBitString($bits);

        $this->assertEquals($hexDigits, $result);
    }

    public function testZero(): void
    {
        $converter = new HexConverter();
        $bits = $converter->toBitString('0');

        $this->assertEquals('0000', $bits->toString());
        $this->assertEquals('0', $converter->fromBitString($bits));
    }
}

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
    /**
     * @param array<string>|null $acceptedPrefixes
     */
    #[DataProvider('dataToBitString')]
    public function testToBitString(string $hex, string $expected, ?array $acceptedPrefixes = null): void
    {
        $bits = self::converter($acceptedPrefixes)->toBitString($hex);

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
        yield 'default prefixes given explicitly' => ['0xB5', '10110101', ['0x', '0X']];
        yield 'prefix #' => ['#B5', '10110101', ['#']];
        yield 'prefix $' => ['$B5', '10110101', ['$']];
        yield 'prefix \\x' => ['\\xB5', '10110101', ['\\x']];
        yield 'several prefixes, first one' => ['#B5', '10110101', ['#', '0x']];
        yield 'several prefixes, second one' => ['0xB5', '10110101', ['#', '0x']];
        yield 'prefix # then leading zeros' => ['#00FF', '0000000011111111', ['#']];
        yield 'no prefix accepted, digits only' => ['B5', '10110101', []];
        yield 'custom prefixes, digits only' => ['B5', '10110101', ['#']];
        yield 'longest prefix first' => ['0xB5', '10110101', ['0', '0x']];
        yield 'prefix 0: removed when digits follow' => ['0B5', '10110101', ['0']];
        yield 'prefix 0: kept when alone' => ['0', '0000', ['0']];
        yield 'prefix 0: only one removed' => ['00', '0000', ['0']];
    }

    /**
     * @param array<string>|null $acceptedPrefixes
     */
    #[DataProvider('dataToBitStringImmutable')]
    public function testToBitStringImmutable(string $hex, string $expected, ?array $acceptedPrefixes = null): void
    {
        $bits = self::converter($acceptedPrefixes)->toBitStringImmutable($hex);

        $this->assertInstanceOf(BitStringImmutable::class, $bits);
        $this->assertSame($expected, $bits->toString());
    }

    public static function dataToBitStringImmutable(): \Generator
    {
        yield from self::dataToBitString();
    }

    /**
     * @param array<string>|null $acceptedPrefixes
     */
    #[DataProvider('dataToBitStringException')]
    public function testToBitStringException(mixed $value, string $message, ?array $acceptedPrefixes = null): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);
        self::converter($acceptedPrefixes)->toBitString($value);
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
        yield 'prefix not accepted' => ['#B5', 'Invalid hexadecimal string'];
        yield 'default prefix no longer accepted' => ['0xB5', 'Invalid hexadecimal string', ['#']];
        yield 'no prefix accepted' => ['0xB5', 'Invalid hexadecimal string', []];
        yield 'custom prefix only' => ['#', 'Invalid hexadecimal string', ['#']];
        yield 'custom prefix twice' => ['##B5', 'Invalid hexadecimal string', ['#']];
        yield 'prefixes are case-sensitive' => ['0XB5', 'Invalid hexadecimal string', ['0x']];
    }

    /**
     * @param array<string>|null $acceptedPrefixes
     */
    #[DataProvider('dataToBitStringImmutableException')]
    public function testToBitStringImmutableException(mixed $value, string $message, ?array $acceptedPrefixes = null): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);
        self::converter($acceptedPrefixes)->toBitStringImmutable($value);
    }

    public static function dataToBitStringImmutableException(): \Generator
    {
        yield from self::dataToBitStringException();
    }

    /**
     * @param array<mixed> $acceptedPrefixes
     */
    #[DataProvider('dataConstructException')]
    public function testConstructException(array $acceptedPrefixes): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Each accepted prefix must be a non-empty string');
        new HexConverter(false, $acceptedPrefixes);
    }

    public static function dataConstructException(): \Generator
    {
        yield 'empty prefix' => [['']];
        yield 'int prefix' => [[0]];
        yield 'null prefix' => [[null]];
        yield 'one invalid among valid ones' => [['0x', '']];
    }

    /**
     * @param array<mixed>|null $acceptedPrefixes
     * @param list<string>      $expected
     */
    #[DataProvider('dataGetAcceptedPrefixes')]
    public function testGetAcceptedPrefixes(?array $acceptedPrefixes, array $expected): void
    {
        $this->assertSame($expected, self::converter($acceptedPrefixes)->getAcceptedPrefixes());
    }

    public static function dataGetAcceptedPrefixes(): \Generator
    {
        yield 'default' => [null, ['0x', '0X']];
        yield 'custom, order kept' => [['#', '0x', '$'], ['#', '0x', '$']];
        yield 'keys are dropped' => [['a' => '#'], ['#']];
        yield 'none' => [[], []];
    }

    /**
     * @param array<mixed>|null $acceptedPrefixes
     */
    private static function converter(?array $acceptedPrefixes): HexConverter
    {
        return null === $acceptedPrefixes ? new HexConverter() : new HexConverter(acceptedPrefixes: $acceptedPrefixes);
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
        $result = null === $addPrefix ? $converter->setPrefix() : $converter->setPrefix($addPrefix);

        $this->assertSame($converter, $result);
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
    public function testWithPrefix(bool $initial, ?bool $addPrefix, string $expected, string $unchanged): void
    {
        $bits = BitString::fromString('10110101');
        $converter = new HexConverter($initial, ['#']);
        $result = null === $addPrefix ? $converter->withPrefix() : $converter->withPrefix($addPrefix);

        $this->assertInstanceOf(HexConverter::class, $result);
        $this->assertNotSame($converter, $result);
        $this->assertSame($expected, $result->fromBitString($bits));
        $this->assertSame($unchanged, $converter->fromBitString($bits));
        $this->assertSame(['#'], $result->getAcceptedPrefixes());
    }

    public static function dataWithPrefix(): \Generator
    {
        yield 'default argument adds the prefix' => [false, null, '0xB5', 'B5'];
        yield 'add the prefix' => [false, true, '0xB5', 'B5'];
        yield 'remove the prefix' => [true, false, 'B5', '0xB5'];
        yield 'keep the prefix' => [true, true, '0xB5', '0xB5'];
        yield 'keep no prefix' => [false, false, 'B5', 'B5'];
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

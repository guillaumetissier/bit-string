<?php

declare(strict_types=1);

namespace Guillaumetissier\BitString\Tests\Converter;

use Guillaumetissier\BitString\BitString;
use Guillaumetissier\BitString\BitStringImmutable;
use Guillaumetissier\BitString\BitStringInterface;
use Guillaumetissier\BitString\Converter\OctalConverter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class OctalConverterTest extends TestCase
{
    /**
     * @param array<string>|null $acceptedPrefixes
     */
    #[DataProvider('dataToBitString')]
    public function testToBitString(string $octal, string $expected, ?array $acceptedPrefixes = null): void
    {
        $bits = self::converter($acceptedPrefixes)->toBitString($octal);

        $this->assertInstanceOf(BitString::class, $bits);
        $this->assertSame($expected, $bits->toString());
    }

    public static function dataToBitString(): \Generator
    {
        yield 'single digit 0' => ['0', '000'];
        yield 'single digit 1' => ['1', '001'];
        yield 'single digit 7' => ['7', '111'];
        yield 'chmod 755' => ['755', '111101101'];
        yield 'chmod 644' => ['644', '110100100'];
        yield 'leading zero kept' => ['0755', '000111101101'];
        yield 'leading zeros kept' => ['007', '000000111'];
        yield 'all digits' => ['01234567', '000001010011100101110111'];
        yield '21 digits' => [str_repeat('7', 21), str_repeat('1', 63)];
        yield 'prefix 0o' => ['0o755', '111101101'];
        yield 'prefix 0O' => ['0O755', '111101101'];
        yield 'prefix then 0' => ['0o0', '000'];
        yield 'prefix then leading zeros' => ['0o0755', '000111101101'];
        yield 'default prefixes given explicitly' => ['0o755', '111101101', ['0o', '0O']];
        yield 'prefix 0 accepted' => ['0755', '111101101', ['0o', '0O', '0']];
        yield 'prefix 0 accepted, 0o still works' => ['0o755', '111101101', ['0', '0o']];
        yield 'prefix 0 accepted, 0 alone stays a digit' => ['0', '000', ['0']];
        yield 'prefix 0 accepted, only one removed' => ['00755', '000111101101', ['0']];
        yield 'prefix 0 accepted, no prefix' => ['755', '111101101', ['0']];
        yield 'prefix \\0' => ['\\0755', '111101101', ['\\0']];
        yield 'no prefix accepted' => ['755', '111101101', []];
    }

    /**
     * @param array<string>|null $acceptedPrefixes
     */
    #[DataProvider('dataToBitStringImmutable')]
    public function testToBitStringImmutable(string $octal, string $expected, ?array $acceptedPrefixes = null): void
    {
        $bits = self::converter($acceptedPrefixes)->toBitStringImmutable($octal);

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
        yield 'int' => [755, 'Value must be a string'];
        yield 'null' => [null, 'Value must be a string'];
        yield 'array' => [['7'], 'Value must be a string'];
        yield 'empty' => ['', 'Invalid octal string'];
        yield 'prefix only' => ['0o', 'Invalid octal string'];
        yield 'prefix 0O only' => ['0O', 'Invalid octal string'];
        yield 'digit 8' => ['78', 'Invalid octal string'];
        yield 'digit 9' => ['0o19', 'Invalid octal string'];
        yield 'hexadecimal letter' => ['7A', 'Invalid octal string'];
        yield 'prefix 0x' => ['0x755', 'Invalid octal string'];
        yield 'o without 0' => ['o755', 'Invalid octal string'];
        yield 'double prefix' => ['0o0o755', 'Invalid octal string'];
        yield 'negative' => ['-7', 'Invalid octal string'];
        yield 'leading space' => [' 755', 'Invalid octal string'];
        yield 'trailing newline' => ["755\n", 'Invalid octal string'];
        yield 'default prefix no longer accepted' => ['0o755', 'Invalid octal string', ['0']];
        yield 'no prefix accepted' => ['0o755', 'Invalid octal string', []];
        yield 'prefixes are case-sensitive' => ['0O755', 'Invalid octal string', ['0o']];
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

    #[DataProvider('dataFromBitString')]
    public function testFromBitString(BitStringInterface $bits, bool $addPrefix, string $expected): void
    {
        $this->assertSame($expected, (new OctalConverter($addPrefix))->fromBitString($bits));
    }

    public static function dataFromBitString(): \Generator
    {
        yield 'empty' => [BitString::empty(), false, ''];
        yield 'empty with prefix' => [BitString::empty(), true, '0o'];
        yield 'empty immutable' => [BitStringImmutable::empty(), false, ''];
        yield '1 bit 0' => [BitString::fromString('0'), false, '0'];
        yield '1 bit 1' => [BitString::fromString('1'), false, '1'];
        yield '3 bits 0' => [BitString::fromString('000'), false, '0'];
        yield '3 bits 7' => [BitString::fromString('111'), false, '7'];
        yield '4 bits padded on the left' => [BitString::fromString('1011'), false, '13'];
        yield '9 bits' => [BitString::fromString('111101101'), false, '755'];
        yield 'immutable' => [BitStringImmutable::fromString('111101101'), false, '755'];
        yield 'leading zeros kept' => [BitString::fromString('000111101101'), false, '0755'];
        yield '8 bits' => [BitString::fromString('10110101'), false, '265'];
        yield '63 bits' => [BitString::ones(63), false, str_repeat('7', 21)];
        yield '64 bits' => [BitString::ones(64), false, '1'.str_repeat('7', 21)];
        yield 'with prefix' => [BitString::fromString('111101101'), true, '0o755'];
        yield 'with prefix and leading zeros' => [BitString::fromString('000111101101'), true, '0o0755'];
    }

    #[DataProvider('dataSetPrefix')]
    public function testSetPrefix(bool $initial, ?bool $addPrefix, string $expected): void
    {
        $converter = new OctalConverter($initial);
        $result = null === $addPrefix ? $converter->setPrefix() : $converter->setPrefix($addPrefix);

        $this->assertSame($converter, $result);
        $this->assertSame($expected, $converter->fromBitString(BitString::fromString('111101101')));
    }

    public static function dataSetPrefix(): \Generator
    {
        yield 'default argument adds the prefix' => [false, null, '0o755'];
        yield 'add the prefix' => [false, true, '0o755'];
        yield 'remove the prefix' => [true, false, '755'];
        yield 'keep the prefix' => [true, true, '0o755'];
        yield 'keep no prefix' => [false, false, '755'];
    }

    #[DataProvider('dataWithPrefix')]
    public function testWithPrefix(bool $initial, ?bool $addPrefix, string $expected, string $unchanged): void
    {
        $bits = BitString::fromString('111101101');
        $converter = new OctalConverter($initial, ['0']);
        $result = null === $addPrefix ? $converter->withPrefix() : $converter->withPrefix($addPrefix);

        $this->assertInstanceOf(OctalConverter::class, $result);
        $this->assertNotSame($converter, $result);
        $this->assertSame($expected, $result->fromBitString($bits));
        $this->assertSame($unchanged, $converter->fromBitString($bits));
        $this->assertSame(['0'], $result->getAcceptedPrefixes());
    }

    public static function dataWithPrefix(): \Generator
    {
        yield 'default argument adds the prefix' => [false, null, '0o755', '755'];
        yield 'add the prefix' => [false, true, '0o755', '755'];
        yield 'remove the prefix' => [true, false, '755', '0o755'];
        yield 'keep the prefix' => [true, true, '0o755', '0o755'];
        yield 'keep no prefix' => [false, false, '755', '755'];
    }

    /**
     * @param array<mixed> $acceptedPrefixes
     */
    #[DataProvider('dataConstructException')]
    public function testConstructException(array $acceptedPrefixes): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Each accepted prefix must be a non-empty string');
        new OctalConverter(false, $acceptedPrefixes);
    }

    public static function dataConstructException(): \Generator
    {
        yield 'empty prefix' => [['']];
        yield 'int prefix' => [[0]];
        yield 'array prefix' => [[['0o']]];
        yield 'one invalid among valid ones' => [['0o', '']];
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
        yield 'default' => [null, ['0o', '0O']];
        yield 'with 0' => [['0o', '0O', '0'], ['0o', '0O', '0']];
        yield 'none' => [[], []];
    }

    #[DataProvider('dataRoundTrip')]
    public function testRoundTrip(string $octal, bool $addPrefix): void
    {
        $converter = new OctalConverter($addPrefix);

        $this->assertSame($octal, $converter->fromBitString($converter->toBitString($octal)));
    }

    public static function dataRoundTrip(): \Generator
    {
        yield 'chmod 755' => ['755', false];
        yield 'all digits' => ['01234567', false];
        yield 'zero' => ['0', false];
        yield 'leading zeros' => ['0007', false];
        yield 'with prefix' => ['0o755', true];
        yield 'with prefix, zero' => ['0o0', true];
        yield 'with prefix, leading zeros' => ['0o0755', true];
    }

    /**
     * @param array<mixed>|null $acceptedPrefixes
     */
    private static function converter(?array $acceptedPrefixes): OctalConverter
    {
        return null === $acceptedPrefixes ? new OctalConverter() : new OctalConverter(acceptedPrefixes: $acceptedPrefixes);
    }
}

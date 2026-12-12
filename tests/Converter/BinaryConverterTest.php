<?php

declare(strict_types=1);

namespace Guillaumetissier\BitString\Tests\Converter;

use Guillaumetissier\BitString\BitString;
use Guillaumetissier\BitString\BitStringImmutable;
use Guillaumetissier\BitString\BitStringInterface;
use Guillaumetissier\BitString\Converter\BinaryConverter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class BinaryConverterTest extends TestCase
{
    #[DataProvider('dataToBitString')]
    public function testToBitString(string $binary): void
    {
        $converter = new BinaryConverter();
        $bits = $converter->toBitString($binary);

        $this->assertInstanceOf(BitString::class, $bits);
        $this->assertSame($binary, $bits->toString());
        $this->assertSame($binary, $converter->fromBitString($bits));
    }

    public static function dataToBitString(): \Generator
    {
        yield 'empty' => [''];
        yield '1 bit 0' => ['0'];
        yield '1 bit 1' => ['1'];
        yield '8 bits' => ['10110101'];
        yield '200 bits' => [str_repeat('10', 100)];
    }

    #[DataProvider('dataToBitStringImmutable')]
    public function testToBitStringImmutable(string $binary): void
    {
        $converter = new BinaryConverter();
        $bits = $converter->toBitStringImmutable($binary);

        $this->assertInstanceOf(BitStringImmutable::class, $bits);
        $this->assertSame($binary, $bits->toString());
        $this->assertSame($binary, $converter->fromBitString($bits));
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
        (new BinaryConverter())->toBitString($value);
    }

    public static function dataToBitStringException(): \Generator
    {
        yield 'int' => [123, 'Value must be a string'];
        yield 'null' => [null, 'Value must be a string'];
        yield 'array' => [['1', '0'], 'Value must be a string'];
        yield 'digit 2' => ['102', 'Binary string must contain only 0 and 1'];
        yield 'letters' => ['abc', 'Binary string must contain only 0 and 1'];
        yield 'trailing newline' => ["0101\n", 'Binary string must contain only 0 and 1'];
    }

    #[DataProvider('dataToBitStringImmutableException')]
    public function testToBitStringImmutableException(mixed $value, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);
        (new BinaryConverter())->toBitStringImmutable($value);
    }

    public static function dataToBitStringImmutableException(): \Generator
    {
        yield from self::dataToBitStringException();
    }

    #[DataProvider('dataFromBitString')]
    public function testFromBitString(BitStringInterface $bits, string $expected): void
    {
        $this->assertSame($expected, (new BinaryConverter())->fromBitString($bits));
    }

    public static function dataFromBitString(): \Generator
    {
        yield 'empty mutable' => [BitString::empty(), ''];
        yield 'mutable' => [BitString::fromString('10110101'), '10110101'];
        yield 'immutable' => [BitStringImmutable::fromString('10110101'), '10110101'];
        yield 'zeros' => [BitStringImmutable::zeros(4), '0000'];
    }
}

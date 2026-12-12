<?php

declare(strict_types=1);

namespace Guillaumetissier\BitString\Tests\Converter;

use Guillaumetissier\BitString\BitString;
use Guillaumetissier\BitString\BitStringImmutable;
use Guillaumetissier\BitString\BitStringInterface;
use Guillaumetissier\BitString\Converter\BitsConverter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class BitsConverterTest extends TestCase
{
    private BitsConverter $converter;

    protected function setUp(): void
    {
        $this->converter = new BitsConverter();
    }

    /**
     * @param array<int|string|float|bool> $bits
     */
    #[DataProvider('dataToBitString')]
    public function testToBitString(array $bits, string $expected): void
    {
        $this->assertInstanceOf(BitString::class, $actual = $this->converter->toBitString($bits));
        $this->assertSame($expected, (string) $actual);
    }

    public static function dataToBitString(): \Generator
    {
        yield 'empty' => [[], ''];
        yield 'int 1' => [[1], '1'];
        yield 'int 0' => [[0], '0'];
        yield 'ints' => [[1, 0, 0, 1, 0, 1], '100101'];
        yield 'strings' => [['1', '1', '0', '1', '0', '0', '1'], '1101001'];
        yield 'booleans' => [[true, true, true, false, false, false, false, false], '11100000'];
        yield 'floats 0.0 and 1.0' => [[0.0, 1.0, 1.0, 0.0, 1.0], '01101'];
        yield 'mixed types' => [[1, '0', true, false, 1.0, 0.0, 0, '1'], '10101001'];
        yield 'string keys' => [['a' => 1, 'b' => 0], '10'];
        yield '64 bits' => [array_fill(0, 64, 1), str_repeat('1', 64)];
    }

    /**
     * @param array<int|string|float|bool> $bits
     */
    #[DataProvider('dataToBitStringImmutable')]
    public function testToBitStringImmutable(array $bits, string $expected): void
    {
        $this->assertInstanceOf(BitStringImmutable::class, $actual = $this->converter->toBitStringImmutable($bits));
        $this->assertSame($expected, (string) $actual);
    }

    public static function dataToBitStringImmutable(): \Generator
    {
        yield from self::dataToBitString();
    }

    #[DataProvider('dataToBitStringException')]
    public function testToBitStringException(mixed $value): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->converter->toBitString($value);
    }

    public static function dataToBitStringException(): \Generator
    {
        yield 'null' => [null];
        yield 'bool' => [true];
        yield 'int' => [1];
        yield 'binary string' => ['1010101010'];
        yield 'nested array' => [[1, 1, 0, [1]]];
        yield 'null bit' => [[1, null]];
        yield 'object bit' => [[1, new \stdClass()]];
        yield 'int 2' => [[1, 2]];
        yield 'int -1' => [[1, -1]];
        yield 'string of two bits' => [['11']];
        yield 'empty string' => [['']];
        yield 'letters' => [['abc', 1]];
        yield 'string with space' => [[' 1']];
        yield 'string 1.0' => [['1.0']];
        yield 'float 1.1' => [[1.1]];
        yield 'float 1.999' => [[1.999]];
        yield 'float 0.5' => [[0.5]];
        yield 'float -1.0' => [[-1.0]];
        yield 'float 2.0' => [[2.0]];
        yield 'NAN' => [[NAN]];
        yield 'INF' => [[INF]];
    }

    #[DataProvider('dataToBitStringImmutableException')]
    public function testToBitStringImmutableException(mixed $value): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->converter->toBitStringImmutable($value);
    }

    public static function dataToBitStringImmutableException(): \Generator
    {
        yield from self::dataToBitStringException();
    }

    /**
     * @param int[] $expected
     */
    #[DataProvider('dataFromBitString')]
    public function testFromBitString(BitStringInterface $bits, array $expected): void
    {
        $this->assertSame($expected, $this->converter->fromBitString($bits));
    }

    public static function dataFromBitString(): \Generator
    {
        yield 'empty' => [BitString::empty(), []];
        yield '1 bit' => [BitStringImmutable::fromString('1'), [1]];
        yield '6 bits' => [BitString::fromString('100101'), [1, 0, 0, 1, 0, 1]];
        yield 'zeros' => [BitStringImmutable::zeros(4), [0, 0, 0, 0]];
        yield 'ones' => [BitStringImmutable::ones(8), [1, 1, 1, 1, 1, 1, 1, 1]];
    }
}

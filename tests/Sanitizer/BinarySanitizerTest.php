<?php

declare(strict_types=1);

namespace Guillaumetissier\BitString\Tests\Sanitizer;

use Guillaumetissier\BitString\BitString;
use Guillaumetissier\BitString\Sanitizer\AbstractSanitizer;
use Guillaumetissier\BitString\Sanitizer\BinarySanitizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class BinarySanitizerTest extends TestCase
{
    /**
     * @param array<mixed>|null $separators
     */
    #[DataProvider('dataSanitize')]
    public function testSanitize(string $value, ?array $separators, string $expected): void
    {
        $sanitizer = null === $separators ? new BinarySanitizer() : new BinarySanitizer($separators);

        $this->assertSame($expected, $sanitizer->sanitize($value));
    }

    public static function dataSanitize(): \Generator
    {
        yield 'empty' => ['', null, ''];
        yield 'nothing to remove' => ['10110101', null, '10110101'];
        yield 'one bit' => ['1', null, '1'];
        yield 'leading and trailing spaces' => ['  1011  ', null, '1011'];
        yield 'spaces between nibbles' => ['1011 0101', null, '10110101'];
        yield 'tabs' => ["1011\t0101", null, '10110101'];
        yield 'trailing newline' => ["10110101\n", null, '10110101'];
        yield 'windows newline' => ["10110101\r\n", null, '10110101'];
        yield 'several lines' => ["1011\n0101\n", null, '10110101'];
        yield 'underscores' => ['1011_0101', null, '10110101'];
        yield 'dashes' => ['1011-0101', null, '10110101'];
        yield 'colons' => ['1011:0101', null, '10110101'];
        yield 'dots' => ['1011.0101', null, '10110101'];
        yield 'mixed separators' => [" 10_11-01:01.\n", null, '10110101'];
        yield 'only separators' => [" _-:.\t\r\n", null, ''];
        yield 'invalid digit kept' => ['10 2', null, '102'];
        yield 'letter O kept' => ['1O1', null, '1O1'];
        yield 'comma is not a default separator' => ['1011,0101', null, '1011,0101'];
        yield 'custom separator' => ['1011,0101', [','], '10110101'];
        yield 'custom separators replace the default ones' => ['1011,0101 1', [','], '10110101 1'];
        yield 'multi-character separator' => ['1011<>0101', ['<>'], '10110101'];
        yield 'no separator' => ['1011 0101', [], '1011 0101'];
        yield '1000 bits with spaces' => [implode(' ', array_fill(0, 125, '10110101')), null, str_repeat('10110101', 125)];
    }

    #[DataProvider('dataSanitizeException')]
    public function testSanitizeException(mixed $value): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Value must be a string');
        (new BinarySanitizer())->sanitize($value);
    }

    public static function dataSanitizeException(): \Generator
    {
        yield 'int' => [1011];
        yield 'null' => [null];
        yield 'bool' => [true];
        yield 'array' => [['1011']];
        yield 'bit string object' => [BitString::fromString('1011')];
    }

    /**
     * @param array<mixed> $separators
     */
    #[DataProvider('dataConstructException')]
    public function testConstructException(array $separators): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Each separator must be a non-empty string without 0 or 1');
        new BinarySanitizer($separators);
    }

    public static function dataConstructException(): \Generator
    {
        yield 'empty separator' => [['']];
        yield 'separator 0' => [['0']];
        yield 'separator 1' => [['1']];
        yield 'separator containing 1' => [['-1-']];
        yield 'int separator' => [[1]];
        yield 'null separator' => [[null]];
        yield 'one invalid among valid ones' => [[' ', '_', '0']];
    }

    /**
     * @param array<mixed>|null $separators
     * @param list<string>      $expected
     */
    #[DataProvider('dataGetSeparators')]
    public function testGetSeparators(?array $separators, array $expected): void
    {
        $sanitizer = null === $separators ? new BinarySanitizer() : new BinarySanitizer($separators);

        $this->assertSame($expected, $sanitizer->getSeparators());
    }

    public static function dataGetSeparators(): \Generator
    {
        yield 'default' => [null, AbstractSanitizer::DEFAULT_SEPARATORS];
        yield 'custom' => [[',', ';'], [',', ';']];
        yield 'keys are dropped' => [['a' => ',', 'b' => ';'], [',', ';']];
        yield 'none' => [[], []];
    }
}

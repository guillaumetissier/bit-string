<?php

declare(strict_types=1);

namespace Guillaumetissier\BitString\Tests\Sanitizer;

use Guillaumetissier\BitString\Sanitizer\AbstractSanitizer;
use Guillaumetissier\BitString\Sanitizer\CodewordSanitizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CodewordSanitizerTest extends TestCase
{
    /**
     * @param array<mixed>      $value
     * @param array<mixed>|null $separators
     * @param array<mixed>      $expected
     */
    #[DataProvider('dataSanitize')]
    public function testSanitize(array $value, ?array $separators, array $expected): void
    {
        $sanitizer = null === $separators ? new CodewordSanitizer() : new CodewordSanitizer($separators);

        $this->assertSame($expected, $sanitizer->sanitize($value));
    }

    public static function dataSanitize(): \Generator
    {
        yield 'no codeword' => [[], null, []];
        yield 'nothing to remove' => [['1011', '0101'], null, ['1011', '0101']];
        yield 'one codeword' => [[' 10110101 '], null, ['10110101']];
        yield 'spaces' => [[' 1011', '0101 '], null, ['1011', '0101']];
        yield 'separators inside' => [['10_11', '01-01', '11:00', '00.11'], null, ['1011', '0101', '1100', '0011']];
        yield 'newlines' => [["1011\n", "0101\r\n"], null, ['1011', '0101']];
        yield 'keys kept' => [['a' => ' 1011', 'b' => '0101 '], null, ['a' => '1011', 'b' => '0101']];
        yield 'only separators gives an empty codeword' => [['1011', ' '], null, ['1011', '']];
        yield 'invalid character kept' => [['10 2'], null, ['102']];
        yield 'int codeword kept' => [[1, ' 10'], null, [1, '10']];
        yield 'null codeword kept' => [[null, '10'], null, [null, '10']];
        yield 'bool codeword kept' => [['10', true], null, ['10', true]];
        yield 'nested array kept' => [['10', [' 1']], null, ['10', [' 1']]];
        yield 'custom separator' => [['10,11', '01,01'], [','], ['1011', '0101']];
        yield 'custom separators replace the default ones' => [['10,11 '], [','], ['1011 ']];
        yield 'no separator' => [[' 1011'], [], [' 1011']];
        yield '100 codewords' => [array_fill(0, 100, '1011 0101'), null, array_fill(0, 100, '10110101')];
    }

    #[DataProvider('dataSanitizeException')]
    public function testSanitizeException(mixed $value): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Value must be an array');
        (new CodewordSanitizer())->sanitize($value);
    }

    public static function dataSanitizeException(): \Generator
    {
        yield 'string' => ['1011 0101'];
        yield 'int' => [1011];
        yield 'null' => [null];
    }

    /**
     * @param array<mixed> $separators
     */
    #[DataProvider('dataConstructException')]
    public function testConstructException(array $separators): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Each separator must be a non-empty string without 0 or 1');
        new CodewordSanitizer($separators);
    }

    public static function dataConstructException(): \Generator
    {
        yield 'empty separator' => [['']];
        yield 'separator 0' => [['0']];
        yield 'separator 1' => [['1']];
        yield 'array separator' => [[[' ']]];
    }

    /**
     * @param array<mixed>|null $separators
     * @param list<string>      $expected
     */
    #[DataProvider('dataGetSeparators')]
    public function testGetSeparators(?array $separators, array $expected): void
    {
        $sanitizer = null === $separators ? new CodewordSanitizer() : new CodewordSanitizer($separators);

        $this->assertSame($expected, $sanitizer->getSeparators());
    }

    public static function dataGetSeparators(): \Generator
    {
        yield 'default' => [null, AbstractSanitizer::DEFAULT_SEPARATORS];
        yield 'custom' => [[','], [',']];
    }
}

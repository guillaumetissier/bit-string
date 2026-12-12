<?php

declare(strict_types=1);

namespace Guillaumetissier\BitString\Tests\Sanitizer;

use Guillaumetissier\BitString\Sanitizer\AbstractSanitizer;
use Guillaumetissier\BitString\Sanitizer\HexSanitizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class HexSanitizerTest extends TestCase
{
    /**
     * @param array<mixed>|null $separators
     */
    #[DataProvider('dataSanitize')]
    public function testSanitize(string $value, ?array $separators, string $expected): void
    {
        $sanitizer = null === $separators ? new HexSanitizer() : new HexSanitizer($separators);

        $this->assertSame($expected, $sanitizer->sanitize($value));
    }

    public static function dataSanitize(): \Generator
    {
        yield 'empty' => ['', null, ''];
        yield 'nothing to change' => ['B5FF', null, 'B5FF'];
        yield 'lowercase' => ['b5ff', null, 'B5FF'];
        yield 'mixed case' => ['dEaDbEeF', null, 'DEADBEEF'];
        yield 'leading zeros kept' => ['00ff', null, '00FF'];
        yield 'prefix 0x kept' => ['0xB5', null, '0xB5'];
        yield 'prefix 0X written 0x' => ['0XB5', null, '0xB5'];
        yield 'prefix and lowercase' => ['0xb5', null, '0xB5'];
        yield 'prefix then leading zeros' => ['0X00ff', null, '0x00FF'];
        yield 'prefix only' => ['0x', null, '0x'];
        yield 'spaces' => [' b5 ff ', null, 'B5FF'];
        yield 'spaces around the prefix' => [' 0x b5 ', null, '0xB5'];
        yield 'separator inside the prefix' => ['0 x b5', null, '0xB5'];
        yield 'colons' => ['B5:FF:00', null, 'B5FF00'];
        yield 'dashes' => ['de-ad-be-ef', null, 'DEADBEEF'];
        yield 'dots' => ['B5.FF', null, 'B5FF'];
        yield 'underscores' => ['0xdead_beef', null, '0xDEADBEEF'];
        yield 'trailing newline' => ["b5\n", null, 'B5'];
        yield 'windows newline' => ["b5\r\n", null, 'B5'];
        yield 'invalid digit kept as it is' => ['0xg1', null, '0xg1'];
        yield 'x without 0 kept' => ['xb5', null, 'xB5'];
        yield 'double prefix kept' => ['0x0xb5', null, '0x0xB5'];
        yield 'prefix \\x kept' => ['\\xb5', null, '\\xB5'];
        yield 'prefix # kept' => ['#b5ff', null, '#B5FF'];
        yield 'invalid letters kept as they are' => ['b5zz', null, 'B5zz'];
        yield 'comma is not a default separator' => ['B5,FF', null, 'B5,FF'];
        yield 'custom separator' => ['b5,ff', [','], 'B5FF'];
        yield 'custom separators replace the default ones' => ['b5,ff 00', [','], 'B5FF 00'];
        yield 'multi-character separator' => ['B5::FF', ['::'], 'B5FF'];
        yield 'no separator' => ['b5 ff', [], 'B5 FF'];
    }

    #[DataProvider('dataSanitizeException')]
    public function testSanitizeException(mixed $value): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Value must be a string');
        (new HexSanitizer())->sanitize($value);
    }

    public static function dataSanitizeException(): \Generator
    {
        yield 'int' => [181];
        yield 'null' => [null];
        yield 'float' => [1.5];
        yield 'array' => [['B5']];
    }

    /**
     * @param array<mixed> $separators
     */
    #[DataProvider('dataConstructException')]
    public function testConstructException(array $separators): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Each separator must be a non-empty string without hexadecimal digit, x or X');
        new HexSanitizer($separators);
    }

    public static function dataConstructException(): \Generator
    {
        yield 'empty separator' => [['']];
        yield 'digit' => [['0']];
        yield 'digit 9' => [['9']];
        yield 'lowercase letter' => [['a']];
        yield 'uppercase letter' => [['F']];
        yield 'x' => [['x']];
        yield 'X' => [['X']];
        yield 'separator containing a digit' => [['-5-']];
        yield 'int separator' => [[5]];
        yield 'one invalid among valid ones' => [[' ', ':', 'e']];
    }

    /**
     * @param array<mixed>|null $separators
     * @param list<string>      $expected
     */
    #[DataProvider('dataGetSeparators')]
    public function testGetSeparators(?array $separators, array $expected): void
    {
        $sanitizer = null === $separators ? new HexSanitizer() : new HexSanitizer($separators);

        $this->assertSame($expected, $sanitizer->getSeparators());
    }

    public static function dataGetSeparators(): \Generator
    {
        yield 'default' => [null, AbstractSanitizer::DEFAULT_SEPARATORS];
        yield 'custom' => [[',', ';'], [',', ';']];
        yield 'none' => [[], []];
    }
}

<?php

declare(strict_types=1);

namespace Guillaumetissier\BitString\Tests\Sanitizer;

use Guillaumetissier\BitString\Sanitizer\AbstractSanitizer;
use Guillaumetissier\BitString\Sanitizer\OctalSanitizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class OctalSanitizerTest extends TestCase
{
    /**
     * @param array<mixed>|null $separators
     */
    #[DataProvider('dataSanitize')]
    public function testSanitize(string $value, ?array $separators, string $expected): void
    {
        $sanitizer = null === $separators ? new OctalSanitizer() : new OctalSanitizer($separators);

        $this->assertSame($expected, $sanitizer->sanitize($value));
    }

    public static function dataSanitize(): \Generator
    {
        yield 'empty' => ['', null, ''];
        yield 'nothing to change' => ['755', null, '755'];
        yield 'leading zeros kept' => ['0755', null, '0755'];
        yield 'prefix 0o kept' => ['0o755', null, '0o755'];
        yield 'prefix 0O written 0o' => ['0O755', null, '0o755'];
        yield 'prefix only' => ['0O', null, '0o'];
        yield 'spaces' => [' 755 644 ', null, '755644'];
        yield 'spaces around the prefix' => [' 0O 755 ', null, '0o755'];
        yield 'separator inside the prefix' => ['0 o 755', null, '0o755'];
        yield 'underscores' => ['0o7_5_5', null, '0o755'];
        yield 'dashes' => ['755-644', null, '755644'];
        yield 'colons' => ['755:644', null, '755644'];
        yield 'dots' => ['755.644', null, '755644'];
        yield 'trailing newline' => ["755\n", null, '755'];
        yield 'windows newline' => ["755\r\n", null, '755'];
        yield 'digit 8 kept' => ['0o78', null, '0o78'];
        yield 'letters kept as they are' => ['7a', null, '7a'];
        yield 'O without 0 kept' => ['O755', null, 'O755'];
        yield 'prefix 0x kept' => ['0x755', null, '0x755'];
        yield 'comma is not a default separator' => ['755,644', null, '755,644'];
        yield 'custom separator' => ['755,644', [','], '755644'];
        yield 'custom separators replace the default ones' => ['755,644 1', [','], '755644 1'];
        yield 'no separator' => ['755 644', [], '755 644'];
    }

    #[DataProvider('dataSanitizeException')]
    public function testSanitizeException(mixed $value): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Value must be a string');
        (new OctalSanitizer())->sanitize($value);
    }

    public static function dataSanitizeException(): \Generator
    {
        yield 'int' => [755];
        yield 'null' => [null];
        yield 'array' => [['755']];
    }

    /**
     * @param array<mixed> $separators
     */
    #[DataProvider('dataConstructException')]
    public function testConstructException(array $separators): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Each separator must be a non-empty string without octal digit, o or O');
        new OctalSanitizer($separators);
    }

    public static function dataConstructException(): \Generator
    {
        yield 'empty separator' => [['']];
        yield 'digit 0' => [['0']];
        yield 'digit 7' => [['7']];
        yield 'o' => [['o']];
        yield 'O' => [['O']];
        yield 'separator containing a digit' => [['-5-']];
        yield 'int separator' => [[5]];
    }

    /**
     * @param array<mixed>|null $separators
     * @param list<string>      $expected
     */
    #[DataProvider('dataGetSeparators')]
    public function testGetSeparators(?array $separators, array $expected): void
    {
        $sanitizer = null === $separators ? new OctalSanitizer() : new OctalSanitizer($separators);

        $this->assertSame($expected, $sanitizer->getSeparators());
    }

    public static function dataGetSeparators(): \Generator
    {
        yield 'default' => [null, AbstractSanitizer::DEFAULT_SEPARATORS];
        yield 'separators 8 and 9 are allowed' => [['8', '9'], ['8', '9']];
    }
}

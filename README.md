# BitString

A PHP library for manipulating bit strings with both mutable and immutable implementations.

## Features

- **Two implementations**: Mutable (`BitString`) and Immutable (`BitStringImmutable`)
- **Flexible conversion system**: Pluggable converters for binary, hexadecimal, octal, decimal, codeword and bit array formats
- **Sanitizers**: Remove spaces and separators from user input before converting it
- **Bitwise operations**: AND, OR, XOR, NOT, shifts, rotations, padding
- **Type-safe**: Full type hints and strict typing
- **Well-tested**: Comprehensive test suite


## Installation

```bash
composer require guillaumetissier/bit-string
```

## Usage

### Creating BitStrings

```php
use Guillaumetissier\BitString\BitString;
use Guillaumetissier\BitString\BitStringImmutable;

// From binary string
$mutable = BitString::fromString('10110101');
$immutable = BitStringImmutable::fromString('10110101');

// Factory methods
$empty = BitString::empty();            // ''
$zeros = BitString::zeros(8);           // '00000000'
$ones = BitStringImmutable::ones(8);    // '11111111'
```

### Using Converters

```php
use Guillaumetissier\BitString\BitString;
use Guillaumetissier\BitString\Converter\BinaryConverter;
use Guillaumetissier\BitString\Converter\BitsConverter;
use Guillaumetissier\BitString\Converter\HexConverter;
use Guillaumetissier\BitString\Converter\OctalConverter;
use Guillaumetissier\BitString\Converter\DecimalConverter;
use Guillaumetissier\BitString\Converter\CodewordConverter;

// Binary - returns mutable by default
$binConverter = new BinaryConverter();
$bits = $binConverter->toBitString('10110101');              // BitString (mutable)
$immutable = $binConverter->toBitStringImmutable('10110101'); // BitStringImmutable
$binary = $binConverter->fromBitString($bits);                // '10110101'

// Hexadecimal
$hexConverter = new HexConverter();
$bits = $hexConverter->toBitString('B5');                     // BitString (mutable)
$immutable = $hexConverter->toBitStringImmutable('B5');       // BitStringImmutable
$hex = $hexConverter->fromBitString($bits);                   // 'B5'

// With prefix
$hexConverter->setPrefix(true);
$hex = $hexConverter->fromBitString($bits);                   // '0xB5'

// Other accepted prefixes (default: ['0x', '0X'])
$cssConverter = new HexConverter(acceptedPrefixes: ['#']);
$bits = $cssConverter->toBitString('#FF8000');               // '111111111000000000000000'

// Octal: each digit gives 3 bits
$octConverter = new OctalConverter();
$bits = $octConverter->toBitString('0o755');                  // '111101101'
$octal = $octConverter->fromBitString($bits);                // '755'
$octal = $octConverter->setPrefix(true)->fromBitString($bits); // '0o755'

// The C-style prefix 0 is only accepted on request
$cConverter = new OctalConverter(acceptedPrefixes: ['0o', '0O', '0']);
$bits = $cConverter->toBitString('0755');                     // '111101101' (9 bits, not 12)

// Decimal
$decConverter = new DecimalConverter();
$bits = $decConverter->toBitString(181);                      // BitString (mutable)
$immutable = $decConverter->toBitStringImmutable(181);        // BitStringImmutable
$decimal = $decConverter->fromBitString($bits);               // 181
$zero = $decConverter->fromBitString(BitString::empty());    // 0, like '0'

// With fixed width
$decConverter->setWidth(8);
$bits = $decConverter->toBitString(5);                        // '00000101'

// Codewords
$cwConverter = new CodewordConverter();
$cwConverter->setWordLength(4);
$bits = $cwConverter->toBitString(['1011', '0101']);          // BitString (mutable)
$immutable = $cwConverter->toBitStringImmutable(['1011', '0101']); // BitStringImmutable
$codewords = $cwConverter->fromBitString($bits);              // ['1011', '0101']

// Array of bits
$bitsConverter = new BitsConverter();
$bits = $bitsConverter->toBitString([1, 0, 1, 1]);            // BitString (mutable): '1011'
$immutable = $bitsConverter->toBitStringImmutable([true, false]); // BitStringImmutable: '10'
$array = $bitsConverter->fromBitString($bits);                // [1, 0, 1, 1]
```

`BitsConverter` accepts `0`, `1`, `'0'`, `'1'`, `true`, `false`, `0.0` and `1.0` as bits; any other value (`2`, `'11'`, `'abc'`, `1.5`, …) throws an `InvalidArgumentException`.

The `set*()` methods (`setPrefix()`, `setWidth()`, `setWordLength()`, `setPadding()`) change the converter itself and return it. The `with*()` methods (`withPrefix()`, `withWidth()`, `withWordLength()`, `withPadding()`) leave the converter unchanged and return a modified copy:

```php
$bits = BitString::fromString('10110101');
$hexConverter = new HexConverter();
$prefixed = $hexConverter->withPrefix();          // a new HexConverter
$prefixed->fromBitString($bits);                  // '0xB5'
$hexConverter->fromBitString($bits);              // 'B5': unchanged

$hexConverter->setPrefix();                       // changes $hexConverter
$hexConverter->fromBitString($bits);              // '0xB5'
```

> **Upgrading from 1.x:** before 2.0.0, the `with*()` methods changed the converter itself (deprecated since 1.6.0). If your code calls them without using the returned value, such as `$converter->withPrefix(true);`, replace them with the `set*()` methods, which keep the 1.x behavior.

`HexConverter` and `OctalConverter` take the prefixes they accept in front of the digits as their second constructor parameter (`acceptedPrefixes`); by default `0x` / `0X` and `0o` / `0O`. At most one prefix is removed, the longest one first, and only if digits follow it. Each digit counts, leading zeros included: `'0755'` gives 12 bits. This is why the C-style octal prefix `0` is not accepted by default: once accepted, `'0755'` gives 9 bits (prefix `0`, then `755`), while `'0'` alone is still read as the digit 0. `fromBitString()` always writes `0x` or `0o` when `setPrefix(true)` is used.

### Sanitizers

`BitString::fromString()` and the converters are strict: a space, a newline or a separator makes them throw. To accept formatted input, clean it first with a sanitizer:

```php
use Guillaumetissier\BitString\BitString;
use Guillaumetissier\BitString\Converter\CodewordConverter;
use Guillaumetissier\BitString\Converter\HexConverter;
use Guillaumetissier\BitString\Converter\OctalConverter;
use Guillaumetissier\BitString\Sanitizer\BinarySanitizer;
use Guillaumetissier\BitString\Sanitizer\CodewordSanitizer;
use Guillaumetissier\BitString\Sanitizer\HexSanitizer;
use Guillaumetissier\BitString\Sanitizer\OctalSanitizer;

$binary = (new BinarySanitizer())->sanitize(" 1011 0101\n");  // '10110101'
$bits = BitString::fromString($binary);

$hex = (new HexSanitizer())->sanitize(' 0Xb5:ff ');          // '0xB5FF'
$bits = (new HexConverter())->toBitString($hex);             // '1011010111111111'

$octal = (new OctalSanitizer())->sanitize(' 0O7_55 ');        // '0o755'
$bits = (new OctalConverter())->toBitString($octal);         // '111101101'

$codewords = (new CodewordSanitizer())->sanitize([' 1011', '01_01']); // ['1011', '0101']
$bits = (new CodewordConverter(4))->toBitString($codewords);          // '10110101'

// Custom separators (they replace the default ones)
$binary = (new BinarySanitizer([',']))->sanitize('1011,0101'); // '10110101'
```

By default, the sanitizers remove whitespace (space, tab, `\r`, `\n`), `_`, `-`, `:` and `.`; `HexSanitizer` also writes the digits `a`-`f` in uppercase and the prefix `0X` as `0x`, and `OctalSanitizer` writes the prefix `0O` as `0o`; any other prefix, such as `#`, is kept as it is. They remove nothing else: an invalid character such as `2` or the letter `O` stays in place, so the converter still throws instead of silently giving a wrong value. A separator cannot contain a character of the format (`0` or `1`; a hexadecimal digit, `x` or `X`; an octal digit, `o` or `O`).

### Mutable vs Immutable

```php
// Mutable - modifies in place
$mutable = BitString::fromString('1100');
$mutable->not();                        // Mutates instance
echo $mutable->toString();              // '0011'

// Immutable - returns new instance
$immutable = BitStringImmutable::fromString('1100');
$result = $immutable->not();            // Returns new instance
echo $immutable->toString();            // '1100' (unchanged)
echo $result->toString();               // '0011' (new instance)

// Chaining with mutable
$bits = BitString::fromString('11')
    ->prepend(BitString::fromString('00'))
    ->append(BitString::fromString('11'))
    ->not();                            // All operations mutate
echo $bits->toString();                 // '110000'

// Chaining with immutable
$result = BitStringImmutable::fromString('11')
    ->prepend(BitStringImmutable::fromString('00'))
    ->append(BitStringImmutable::fromString('11'))
    ->not();                            // All operations return new instances
```

### Bitwise Operations

```php
// Immutable: each line starts again from $a = '1100'
$a = BitStringImmutable::fromString('1100');
$b = BitStringImmutable::fromString('1010');

$a->and($b);        // '1000'
$a->or($b);         // '1110'
$a->xor($b);        // '0110'
$a->not();          // '0011'
$a->and('1010');    // '1000' (a binary string works too)
```

### Bit Manipulation

```php
$bits = BitString::fromString('1011');

// Access
$bit = $bits->get(0);                   // 1
$length = $bits->length();              // 4
$count = $bits->bitCount();             // 4 (alias)
$ones = $bits->popCount();              // 3

// Modify (mutable)
$bits->set(1, 1);                       // Mutates: '1111'
$bits->flip(0);                         // Mutates: '0111'

// Concatenate
$bits->prepend(BitString::fromString('00'));  // Mutates: '000111'
$bits->append(BitString::fromString('11'));   // Mutates: '00011111'
```

### Padding

```php
// Immutable: each line starts again from '101'
$bits = BitStringImmutable::fromString('101');

$bits->pad(8);              // '00000101' (0s prepended by default)
$bits->pad(8, false);       // '10100000' (0s appended)
$bits->pad(3);              // '101' (length not greater than the current one: unchanged)
$bits->pad(-1);             // '101' (unchanged)
```

`pad()` adds 0s until the bit string has the given length. With the mutable `BitString`, it pads the instance itself.

### Shifts and Rotations

```php
// Immutable: each line starts again from '10110101'
$bits = BitStringImmutable::fromString('10110101');

// Shifts fill with 0s; the bits pushed out are lost
$bits->shiftLeft(2);            // '11010100'
$bits->shiftRight(2);           // '00101101'
$bits->shiftLeft(0);            // '10110101' (unchanged)
$bits->shiftRight(8);           // '00000000' (shifting by the length or more gives all 0s)
$bits->shiftLeft(-1);           // throws InvalidArgumentException

// Rotations put the bits pushed out back on the other side
$bits->rotateLeft(2);           // '11010110'
$bits->rotateRight(2);          // '01101101'
$bits->rotateLeft(11);          // '10101101' (same as rotateLeft(3): 11 % 8 = 3)
$bits->rotateLeft(-3);          // '10110110' (negative: same as rotateRight(3))
$bits->rotateRight(-3);         // '10101101' (negative: same as rotateLeft(3))

// A circular shift is a rotation
$bits->shiftLeft(3, true);      // '10101101' (same as rotateLeft(3))
$bits->shiftRight(3, true);     // '10110110' (same as rotateRight(3))

// An empty bit string stays empty
BitStringImmutable::empty()->rotateLeft(3);   // ''
```

With the mutable `BitString`, the same calls change the instance itself, so chained calls apply one after the other.

### Extraction
```php
$bits = BitString::fromString('10110101');

// Extract N bits from a position
$bits->extract(2, 4);                   // '1101'

// Slice an interval [start, end)
$bits->slice(2, 6);                     // '1101'

// First / last N bits
$bits->first(3);                        // '101'
$bits->last(3);                         // '101'

// Single codeword at index
$bits->codeword(0, 4);                  // '1011'
$bits->codeword(1, 4);                  // '0101'

// Extraction is composable — extract then split
$bits->slice(2, 6)->first(2);           // '11'
```

All extraction methods return the same type as the source (`BitString` or `BitStringImmutable`), and work identically on both implementations.

## When to Use Mutable vs Immutable

**Use `BitString` (mutable) when:**
- You need to modify bits in loops (better performance)
- Working with large bit strings that change frequently
- Building bit strings incrementally
- Performance is critical

**Use `BitStringImmutable` when:**
- Thread safety is important
- You want to avoid side effects
- Working with functional programming patterns
- The bit string represents a value that shouldn't change

## Requirements

- PHP 8.1 or higher

## Testing

```bash
composer test
```

## License

MIT License
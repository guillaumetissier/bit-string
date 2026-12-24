# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Changed
- Security: `SECURITY.md` (2.x supported, private reporting through GitHub), Dependabot updates for the Composer
  dependencies and the GitHub Actions, and a `composer audit` step in CI. The actions are pinned to commit hashes, with
  `actions/checkout` 7 instead of 4.

## [2.0.1] - 2026-12-12

### Fixed
- `and()`, `or()` and `xor()` with a string of another length now throw `Bit strings must have the same length (4 and 2)`, like with a bit string object, instead of the unclear `Other expected string`; both messages now give the two lengths

### Changed
- `DecimalConverter::fromBitString()` documents that an empty bit string gives 0, like `'0'` (the behavior does not change; it is now tested)
- README: example of `DecimalConverter` with an empty bit string

## [2.0.0] - 2026-12-12

### Added
- `OctalConverter::withPrefix()`, like the other `with*()` methods

### Changed
- **Breaking:** the `with*()` methods of the converters (`HexConverter::withPrefix()`, `DecimalConverter::withWidth()`, `CodewordConverter::withWordLength()` and `CodewordConverter::withPadding()`) now leave the converter unchanged and return a modified copy. In 1.x they changed the converter itself and returned it (deprecated since 1.6.0). To upgrade, replace a call whose result is not used, such as `$converter->withPrefix(true);`, with the matching `set*()` method, which keeps the 1.x behavior
- README: documents the `with*()` and `set*()` methods, with an upgrade note

### Removed
- The `E_USER_DEPRECATED` notice triggered by the `with*()` methods since 1.6.0

## [1.8.0] - 2026-12-12

### Added
- `OctalConverter`: converts octal strings (each digit gives 3 bits, leading zeros included) to and from bit strings; the prefix `0o` / `0O` is accepted in input, and `setPrefix(true)` adds `0o` in output
- `OctalSanitizer`: removes the separators from an octal string and writes the prefix `0O` as `0o`
- `HexConverter` and `OctalConverter` take the prefixes they accept as an optional second constructor parameter `acceptedPrefixes` (default `['0x', '0X']` and `['0o', '0O']`), e.g. `['#']` for CSS colors or `['0o', '0O', '0']` for C-style octal; at most one prefix is removed, the longest one first, and only if digits follow it. `getAcceptedPrefixes()` returns them

### Changed
- `HexSanitizer` writes only the digits `a`-`f` in uppercase, so that a prefix such as `\x` is kept as it is; valid input gives the same result as before, an invalid character keeps its case (`'0xg1'` now gives `'0xg1'` instead of `'0xG1'`, still rejected by `HexConverter`)
- README: documents `OctalConverter`, `OctalSanitizer` and the accepted prefixes

## [1.7.0] - 2026-12-12

### Added
- Sanitizers, to clean user input before giving it to `BitString::fromString()` or a converter: `BinarySanitizer`, `HexSanitizer` and `CodewordSanitizer`, in the `Guillaumetissier\BitString\Sanitizer` namespace (`SanitizerInterface`, `AbstractSanitizer`)
  - they remove only known separators: whitespace (space, tab, `\r`, `\n`), `_`, `-`, `:` and `.` by default, or the list given to the constructor; an invalid character is left in place, so the converter still rejects it
  - `HexSanitizer` also writes the digits in uppercase and the prefix as `0x`
- README: "Sanitizers" section

## [1.6.0] - 2026-12-12

### Added
- `HexConverter::setPrefix()`, `DecimalConverter::setWidth()`, `CodewordConverter::setWordLength()` and `CodewordConverter::setPadding()`: they change the converter itself and return it

### Deprecated
- `HexConverter::withPrefix()`, `DecimalConverter::withWidth()`, `CodewordConverter::withWordLength()` and `CodewordConverter::withPadding()`: use the `set*()` methods instead. They still change the converter and return it (they now also trigger a silenced `E_USER_DEPRECATED`), but in 2.0.0 they will leave the converter unchanged and return a modified copy

### Changed
- README: the converter examples use the `set*()` methods
- Development: PHPStan upgraded from 1.x to 2.x (`phpstan/phpstan: ^2.0`); the code passes level max with no change

## [1.5.8] - 2026-12-12

### Fixed
- `HexConverter::fromBitString()` on an empty bit string now returns `''` (or `'0x'` with the prefix) on every PHP version: on PHP 8.1 it returned `'0'` (or `'0x0'`), because `str_split('')` gives `['']` before PHP 8.2

### Changed
- README: the `use` statements now give the real namespace (`Guillaumetissier\BitString\...` instead of `BitString\...`), the `BitSt:empty()` typo is fixed, and the "Bitwise Operations" examples use `BitStringImmutable` so that each line starts from the same value (with the mutable `BitString`, the `or`, `xor` and `not` results shown were wrong)
- README: documents `BitsConverter` (with the accepted bit values) and `pad()`
- Tests: every test is written as `test<Method>` with a `#[DataProvider]` named `data<Method>`; `BitStringTest` reuses the data of `BitStringImmutableTest` (both classes must give the same results) and checks in addition that the mutable methods change and return the instance, and leave it unchanged when they throw

## [1.5.7] - 2026-12-12

### Fixed
- `BitsConverter::toBitString()` / `toBitStringImmutable()` now accept only `0`, `1`, `'0'`, `'1'`, `true`, `false`, `0.0` and `1.0` as bits, and throw an `InvalidArgumentException` for anything else. Values were converted with `intval()`: `'abc'` silently became `0`, `1.999` became `1` and `'11'` gave two bits
- `CodewordConverter::toBitString()` / `toBitStringImmutable()` now require every codeword to be a non-empty string of 0s and 1s: ints and booleans were accepted (`[1, '10', true]` gave `1101`). Codewords may still have different lengths

## [1.5.6] - 2026-12-12

### Fixed
- `CodewordConverter::fromBitString()` now returns `[]` for an empty bit string, with or without padding and on every PHP version. With padding (the default), it threw a `TypeError` on PHP 8.2 and later, and returned one invented codeword (`['00000000']`) on PHP 8.1. Without padding, it returned `['']` on PHP 8.1. Regression introduced in 1.4.0

## [1.5.5] - 2026-12-12

### Fixed
- `DecimalConverter::fromBitString()` now throws an `InvalidArgumentException` when the value is greater than `PHP_INT_MAX`, instead of silently returning a wrong value (e.g. 64 bits set to 1 gave `0`, and `1` followed by 63 zeros gave `PHP_INT_MIN`). Leading zeros are still accepted

## [1.5.4] - 2026-12-12

### Fixed
- `HexConverter` no longer drops the leading zeros after the `0x` prefix: `0x00FF` now gives 16 bits (it gave 8) and `0x0` gives `0000` (it threw an exception). Only the prefix is removed, instead of every leading `0` and `x`
- `HexConverter` now rejects a doubled prefix such as `0x0xB5` (it was read as `B5`)
- `HexConverter` also accepts the uppercase prefix `0X`

## [1.5.3] - 2026-12-12

### Fixed
- Binary strings ending with a newline (e.g. `"0101\n"`) are now rejected by `fromString()` and by the methods that accept a string (`append`, `prepend`, `and`, `or`, `xor`): the validation pattern used `$`, which also matches before a trailing newline

## [1.5.2] - 2026-12-12

### Added
- GitHub Actions workflow: PHPUnit on PHP 8.1 to 8.5 (plus lowest dependencies on PHP 8.1), PHPStan and PHP CS Fixer

### Changed
- README: the "Shifts and Rotations" examples use `BitStringImmutable` (each line starts from the same value) and cover shifts by the length or more, negative positions, circular shifts and empty bit strings

### Fixed
- `rotateLeft` and `rotateRight` (and circular shifts) on an empty bit string no longer throw a `DivisionByZeroError`: the bit string stays empty

## [1.5.1] - 2026-12-12

### Fixed
- `shiftLeft` and `shiftRight` (non circular) now fill with 0s when shifting by the length or more, instead of wrapping the positions modulo the length
- `shiftRight(0)` (and right shifts by a multiple of the length) no longer empty the bit string
- Negative positions for a non circular shift now throw an `InvalidArgumentException` instead of a `ValueError`

## [1.5.0] - 2026-02-12

### Added
- `pad(int $length, bool $prepend = true)` in `BitStringInterface`: pads the bit string with 0s, on the left or on the right
- `and()`, `or()` and `xor()` now accept `string` parameters in addition to `BitStringInterface`

### Changed
- Bitwise operations (`and`, `or`, `xor`, `not`) are now computed in `AbstractBitString`, shared by `BitString` and `BitStringImmutable`

## [1.4.1] - 2026-02-12

### Fixed
- `BitsConverter` no longer uses `array_all()`, which is only available from PHP 8.4

## [1.4.0] - 2026-02-12

### Added
- `BitsConverter`: converts an array of bits (e.g. `[1, 0, 1, 1]`) to a `BitStringInterface` and back

### Changed
- The parameter of `fromBitString()` is renamed from `$bits` to `$bitString` in `ConverterInterface` and all converters

## [1.3.1] - 2026-02-04

### Fixed
- Validate string before appending/prepending to `BitString` or `BitStringImmutable`

## [1.3.0] - 2026-02-04

### Added
- `BitStringInterface` now extends `Stringable` for native PHP type compatibility
- `append()`, `prepend()`, and `equals()` now accept `string` parameters in addition to `BitStringInterface`

### Changed
- Enhanced method signatures for better ergonomics:
    - `append(BitStringInterface|string $other): self`
    - `prepend(BitStringInterface|string $other): self`
    - `equals(BitStringInterface|string $other): bool`

## [1.2.0] - 2026-02-03

### Added
- Extraction methods in `AbstractBitString`: `extract()`, `slice()`, `first()`, `last()`, `codeword()`
- `empty()` factory method to create an empty BitString
- `AbstractBitString` as shared base class for `BitString` and `BitStringImmutable`

### Changed
- `BitString` and `BitStringImmutable` now extend `AbstractBitString`
- `zeros()` and `ones()` now accept `0` as length parameter
- `validate()` no longer rejects empty bit strings

## [1.0.0] - 2026-02-02

### Added

#### Core Classes
- `BitStringInterface` - Common interface for all BitString implementations
- `BitString` - Mutable implementation
- `BitStringImmutable` - Immutable implementation

#### Converter System
- `ConverterInterface` - Common interface for all converters
- `BinaryConverter` - Convert to/from binary strings
- `HexConverter` - Convert to/from hexadecimal strings with optional `0x` prefix
- `DecimalConverter` - Convert to/from decimal integers with optional fixed width
- `CodewordConverter` - Convert to/from arrays of codewords with configurable word length and padding
- All converters support both `toBitString()` (mutable) and `toBitStringImmutable()` methods

#### BitString Operations
- **Factory methods**: `fromString()`, `zeros()`, `ones()`
- **Bit access**: `get()`, `set()`, `flip()`
- **Bitwise operations**: `and()`, `or()`, `xor()`, `not()`
- **Shifts**: `shiftLeft()`, `shiftRight()` (linear)
- **Rotations**: `rotateLeft()`, `rotateRight()` (circular)
- **Concatenation**: `prepend()`, `append()`
- **Information**: `length()`, `bitCount()`, `popcount()`, `equals()`
- **Conversion**: `toString()`, `__toString()`

### Technical Details
- PHP 8.1+ requirement
- Strict typing throughout
- PSR-4 autoloading
- PSR-12 coding standards
- MIT License

[1.0.0]: https://github.com/your-vendor/bit-string/releases/tag/v1.0.0
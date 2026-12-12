<?php

declare(strict_types=1);

namespace Guillaumetissier\BitString\Sanitizer;

/**
 * Base class of the sanitizers: holds the list of separators to remove.
 */
abstract class AbstractSanitizer implements SanitizerInterface
{
    /**
     * Separators removed by default: whitespace (space, tab, carriage return, line feed), '_', '-', ':' and '.'.
     */
    public const DEFAULT_SEPARATORS = [' ', "\t", "\r", "\n", '_', '-', ':', '.'];

    /**
     * @var list<string>
     */
    private readonly array $separators;

    /**
     * @param array<mixed> $separators Separators to remove; each one must be a non-empty string
     *                                 that contains no character of the format (e.g. no 0 or 1 in a binary string)
     *
     * @throws \InvalidArgumentException If a separator is not valid
     */
    public function __construct(array $separators = self::DEFAULT_SEPARATORS)
    {
        $valid = [];
        foreach ($separators as $separator) {
            if (!is_string($separator) || '' === $separator || 1 === preg_match($this->formatCharacters(), $separator)) {
                throw new \InvalidArgumentException(sprintf('Each separator must be a non-empty string without %s', $this->formatCharactersDescription()));
            }
            $valid[] = $separator;
        }

        $this->separators = $valid;
    }

    /**
     * @return list<string>
     */
    public function getSeparators(): array
    {
        return $this->separators;
    }

    protected function removeSeparators(string $value): string
    {
        return str_replace($this->separators, '', $value);
    }

    /**
     * Regular expression matching the characters of the format, which a separator must not contain.
     */
    abstract protected function formatCharacters(): string;

    /**
     * Description of these characters, for the error message.
     */
    abstract protected function formatCharactersDescription(): string;
}

<?php

declare(strict_types=1);

namespace Guillaumetissier\BitString\Sanitizer;

/**
 * Interface for sanitizers: they clean a value before it is given to a converter.
 *
 * A sanitizer only removes known separators (whitespace, '_', '-', ':', '.' by default)
 * and normalizes the format. It never removes an invalid character: the converter
 * still rejects it, so that a typo is reported instead of silently giving a wrong value.
 */
interface SanitizerInterface
{
    /**
     * Clean a value.
     *
     * @param mixed $value Value to clean
     *
     * @throws \InvalidArgumentException If the value does not have the expected type
     */
    public function sanitize(mixed $value): mixed;
}

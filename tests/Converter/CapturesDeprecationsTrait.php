<?php

declare(strict_types=1);

namespace Guillaumetissier\BitString\Tests\Converter;

trait CapturesDeprecationsTrait
{
    /**
     * Run $operation and return its result with the E_USER_DEPRECATED messages it triggered,
     * even silenced ones (@trigger_error).
     *
     * @return array{mixed, list<string>}
     */
    private function captureDeprecations(callable $operation): array
    {
        $deprecations = [];
        set_error_handler(static function (int $level, string $message) use (&$deprecations): bool {
            if (\E_USER_DEPRECATED !== $level) {
                return false;
            }
            $deprecations[] = $message;

            return true;
        });

        try {
            $result = $operation();
        } finally {
            restore_error_handler();
        }

        return [$result, $deprecations];
    }

    /**
     * @param list<string> $deprecations
     */
    private function assertDeprecatedFor(array $deprecations, string $class, string $deprecated, string $replacement): void
    {
        $this->assertSame([
            sprintf('Since guillaumetissier/bit-string 1.6.0: %s::%s() is deprecated, use %s() instead; in 2.0.0 it will return a modified copy and leave the converter unchanged.', $class, $deprecated, $replacement),
        ], $deprecations);
    }
}

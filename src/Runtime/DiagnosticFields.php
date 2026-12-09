<?php

declare(strict_types=1);

namespace SuperKernel\Context\Runtime;

use SuperKernel\Context\Context;
use SuperKernel\Context\DiagnosticContext;

use function is_array;

/**
 * Stores the diagnostic fields as one value of the current execution context.
 *
 * @internal
 */
final class DiagnosticFields
{
    private const string KEY = DiagnosticContext::class;

    /** @return array<non-empty-string, string> */
    public static function read(): array
    {
        $fields = Context::get(self::KEY, []);

        return is_array($fields) ? $fields : [];
    }

    /**
     * Stores the fields, or removes the value when there are none.
     *
     * @param array<non-empty-string, string> $fields
     */
    public static function write(array $fields): void
    {
        if ([] === $fields) {
            Context::clear(self::KEY);

            return;
        }

        Context::set(self::KEY, $fields);
    }
}

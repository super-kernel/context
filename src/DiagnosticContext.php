<?php

declare(strict_types=1);

namespace SuperKernel\Context;

use InvalidArgumentException;
use SuperKernel\Context\Runtime\DiagnosticFields;

use function preg_match;
use function sprintf;

/**
 * Keeps named fields that describe the work running now, such as the method and path of an HTTP request, for
 * diagnostics such as log records.
 *
 * The fields belong to the same execution context as `Context` values: each Swoole coroutine and thread has its own,
 * and the process has one set elsewhere. A new coroutine starts without fields, even when its parent has some.
 */
final class DiagnosticContext
{
    /** Lowercase words separated by dots, such as `http.request.method` or `tenant.id` */
    private const string NAME_PATTERN = '/\A[a-z][a-z0-9_]*(?:\.[a-z][a-z0-9_]*)*\z/';

    /**
     * Sets a field; a field that is set again keeps its position.
     *
     * @throws InvalidArgumentException When the name is not lowercase words separated by dots
     */
    public static function set(string $name, string $value): void
    {
        if (1 !== preg_match(self::NAME_PATTERN, $name)) {
            throw new InvalidArgumentException(sprintf(
                'Diagnostic field name "%s" must be lowercase words separated by dots, such as "tenant.id".',
                $name,
            ));
        }

        $fields = DiagnosticFields::read();
        $fields[$name] = $value;
        DiagnosticFields::write($fields);
    }

    public static function remove(string $name): void
    {
        $fields = DiagnosticFields::read();
        unset($fields[$name]);
        DiagnosticFields::write($fields);
    }

    /** @return array<non-empty-string, string> The fields in the order they were first set */
    public static function all(): array
    {
        return DiagnosticFields::read();
    }

    public static function clear(): void
    {
        DiagnosticFields::write([]);
    }
}

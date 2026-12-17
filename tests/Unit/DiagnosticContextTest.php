<?php

declare(strict_types=1);

namespace SuperKernel\Context\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use SuperKernel\Context\Context;
use SuperKernel\Context\Context\ProcessContext;
use SuperKernel\Context\Context\ThreadContext;
use SuperKernel\Context\DiagnosticContext;
use Swoole\Coroutine as SwooleCoroutine;

use function class_exists;
use function Swoole\Coroutine\run;

final class DiagnosticContextTest extends TestCase
{
    protected function setUp(): void
    {
        self::resetContexts();
    }

    protected function tearDown(): void
    {
        self::resetContexts();
    }

    public function testKeepsFieldsInTheOrderTheyWereFirstSet(): void
    {
        self::assertSame([], DiagnosticContext::all());

        DiagnosticContext::set('http.request.method', 'GET');
        DiagnosticContext::set('url.path', '/orders');
        DiagnosticContext::set('http.request.method', 'POST');

        self::assertSame([
            'http.request.method' => 'POST',
            'url.path'            => '/orders',
        ], DiagnosticContext::all());
    }

    public function testRemovesOneFieldOrAll(): void
    {
        DiagnosticContext::set('tenant.id', 'acme');
        DiagnosticContext::set('job.name', 'import');

        DiagnosticContext::remove('tenant.id');
        DiagnosticContext::remove('missing');

        self::assertSame([
            'job.name' => 'import',
        ], DiagnosticContext::all());

        DiagnosticContext::clear();

        self::assertSame([], DiagnosticContext::all());
    }

    public function testAcceptsAnyStringValue(): void
    {
        DiagnosticContext::set('note', "two words\nand a line");
        DiagnosticContext::set('empty', '');

        self::assertSame([
            'note'  => "two words\nand a line",
            'empty' => '',
        ], DiagnosticContext::all());
    }

    public function testIsClearedWithTheRestOfTheExecutionContext(): void
    {
        DiagnosticContext::set('tenant.id', 'acme');

        Context::clear();

        self::assertSame([], DiagnosticContext::all());
    }

    #[DataProvider('invalidNames')]
    public function testRejectsANameThatIsNotLowercaseDottedWords(string $name): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs(
            'Diagnostic field name "' . $name
            . '" must be lowercase words separated by dots, such as "tenant.id".',
        );

        DiagnosticContext::set($name, 'value');
    }

    /** @return iterable<string, array{string}> */
    public static function invalidNames(): iterable
    {
        yield 'empty' => [
            '',
        ];
        yield 'uppercase' => [
            'Tenant.id',
        ];
        yield 'leading dot' => [
            '.tenant',
        ];
        yield 'trailing dot' => [
            'tenant.',
        ];
        yield 'empty word' => [
            'tenant..id',
        ];
        yield 'leading digit' => [
            '1tenant',
        ];
        yield 'space' => [
            'tenant id',
        ];
        yield 'equals sign' => [
            'tenant=id',
        ];
    }

    public function testGivesEachCoroutineItsOwnFieldsAndStartsAChildWithout(): void
    {
        if (!class_exists(SwooleCoroutine::class, false)) {
            self::markTestSkipped('ext-swoole is unavailable.');
        }

        DiagnosticContext::set('scope', 'process');

        run(static function (): void {
            TestCase::assertSame([], DiagnosticContext::all());
            DiagnosticContext::set('scope', 'parent');

            SwooleCoroutine::create(static function (): void {
                TestCase::assertSame([], DiagnosticContext::all());
                DiagnosticContext::set('scope', 'child');
            });

            TestCase::assertSame([
                'scope' => 'parent',
            ], DiagnosticContext::all());
        });

        self::assertSame([
            'scope' => 'process',
        ], DiagnosticContext::all());
    }

    private static function resetContexts(): void
    {
        new ReflectionProperty(ProcessContext::class, 'values')->setValue(null, []);
        new ReflectionProperty(ThreadContext::class, 'storages')->setValue(null, null);
    }
}

<?php

declare(strict_types=1);

namespace ZiraPHP\ServiceProvider\Tests\Config;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZiraPHP\ServiceProvider\Config\Env;

final class EnvTest extends TestCase
{
    private const KEY = 'ZIRAPHP_SP_TEST_VALUE';

    protected function tearDown(): void
    {
        unset($_ENV[self::KEY], $_SERVER[self::KEY]);
        putenv(self::KEY);
    }

    /** @return iterable<string, array{string, mixed}> */
    public static function values(): iterable
    {
        yield 'true' => ['true', true];
        yield 'TRUE in parentheses' => ['(TRUE)', true];
        yield 'false' => ['False', false];
        yield 'false in parentheses' => ['(false)', false];
        yield 'null' => ['null', null];
        yield 'null in parentheses' => ['(null)', null];
        yield 'empty' => ['empty', ''];
        yield 'empty in parentheses' => ['(empty)', ''];
        yield 'double quoted' => ['"quoted value"', 'quoted value'];
        yield 'single quoted' => ["'quoted'", 'quoted'];
        yield 'mismatched quotes' => ['"half\'', '"half\''];
        yield 'lone quote' => ['"', '"'];
        yield 'plain' => ['postgres', 'postgres'];
        yield 'number stays a string' => ['5432', '5432'];
    }

    #[DataProvider('values')]
    public function testConvertsSpecialValues(string $raw, mixed $expected): void
    {
        $_ENV[self::KEY] = $raw;

        self::assertSame($expected, Env::get(self::KEY));
    }

    public function testFallsBackToServerThenGetenvThenDefault(): void
    {
        self::assertSame('default', Env::get(self::KEY, 'default'));

        putenv(self::KEY . '=from-getenv');
        self::assertSame('from-getenv', Env::get(self::KEY));

        $_SERVER[self::KEY] = 'from-server';
        self::assertSame('from-server', Env::get(self::KEY));

        $_ENV[self::KEY] = 'from-env';
        self::assertSame('from-env', Env::get(self::KEY));
    }

    public function testReturnsNonStringValuesUnchanged(): void
    {
        $_SERVER[self::KEY] = 1700000000;

        self::assertSame(1700000000, Env::get(self::KEY));
    }
}

<?php

declare(strict_types=1);

namespace ZiraPHP\ServiceProvider\Tests\Config;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZiraPHP\ServiceProvider\Config\Repository;
use ZiraPHP\ServiceProvider\Exception\ConfigException;

final class RepositoryTest extends TestCase
{
    private Repository $config;

    protected function setUp(): void
    {
        $this->config = new Repository([
            'app' => ['name' => 'Zira', 'debug' => false, 'timeout' => 30, 'ratio' => 0.5, 'nothing' => null],
            'database' => ['connections' => ['pgsql' => ['host' => 'db', 'port' => 5432]]],
            'list' => ['a', 'b'],
        ]);
    }

    public function testReadsNestedValuesWithDotNotation(): void
    {
        self::assertSame('db', $this->config->get('database.connections.pgsql.host'));
        self::assertSame(['host' => 'db', 'port' => 5432], $this->config->get('database.connections.pgsql'));
        self::assertSame('b', $this->config->get('list.1'));
        self::assertSame('fallback', $this->config->get('database.connections.mysql.host', 'fallback'));
        self::assertNull($this->config->get('app.name.first'));
    }

    public function testHasIsTrueForNullValuesAndFalseForMissingKeys(): void
    {
        self::assertTrue($this->config->has('app.nothing'));
        self::assertNull($this->config->get('app.nothing', 'default'));
        self::assertFalse($this->config->has('app.missing'));
        self::assertFalse($this->config->has('app.name.length'));
    }

    public function testTypedGettersReturnValuesAndDefaults(): void
    {
        self::assertSame('Zira', $this->config->string('app.name'));
        self::assertSame(30, $this->config->int('app.timeout'));
        self::assertSame(0.5, $this->config->float('app.ratio'));
        self::assertSame(30.0, $this->config->float('app.timeout'));
        self::assertFalse($this->config->bool('app.debug'));
        self::assertSame(['a', 'b'], $this->config->array('list'));

        self::assertSame('en', $this->config->string('app.locale', 'en'));
        self::assertSame(1, $this->config->int('app.retries', 1));
        self::assertSame(1.5, $this->config->float('app.factor', 1.5));
        self::assertTrue($this->config->bool('app.cache', true));
        self::assertSame([], $this->config->array('app.paths', []));
    }

    /** @return iterable<string, array{string, string}> */
    public static function wrongTypes(): iterable
    {
        yield 'string' => ['string', 'app.timeout'];
        yield 'int' => ['int', 'app.ratio'];
        yield 'float' => ['float', 'app.name'];
        yield 'bool' => ['bool', 'app.name'];
        yield 'array' => ['array', 'app.name'];
    }

    #[DataProvider('wrongTypes')]
    public function testTypedGettersRejectOtherTypes(string $getter, string $key): void
    {
        $this->expectException(ConfigException::class);
        $this->expectExceptionMessage(sprintf('Configuration value "%s" must be', $key));

        $this->config->{$getter}($key);
    }

    public function testTypedGettersRequireAValueOrDefault(): void
    {
        $this->expectException(ConfigException::class);
        $this->expectExceptionMessage('Missing configuration value "app.missing".');

        $this->config->string('app.missing');
    }

    public function testTypedGettersRejectANullValue(): void
    {
        $this->expectException(ConfigException::class);
        $this->expectExceptionMessage('must be a string; got null');

        $this->config->string('app.nothing', 'default');
    }

    public function testSetCreatesAndReplacesNestedValues(): void
    {
        $this->config->set('cache.stores.redis.port', 6379);
        $this->config->set('app.name.first', 'Zira');
        $this->config->set('top', 'level');

        self::assertSame(6379, $this->config->int('cache.stores.redis.port'));
        self::assertSame(['first' => 'Zira'], $this->config->get('app.name'));
        self::assertSame('level', $this->config->get('top'));
        self::assertSame(30, $this->config->get('app.timeout'), 'Siblings are kept.');
        self::assertArrayHasKey('cache', $this->config->all());
    }

    /** @return iterable<string, array{string}> */
    public static function invalidKeys(): iterable
    {
        yield 'empty' => [''];
        yield 'leading dot' => ['.app'];
        yield 'trailing dot' => ['app.'];
        yield 'double dot' => ['app..name'];
    }

    #[DataProvider('invalidKeys')]
    public function testRejectsInvalidKeys(string $key): void
    {
        $this->expectException(ConfigException::class);
        $this->expectExceptionMessage('Invalid configuration key');

        $this->config->get($key);
    }

    public function testSetRejectsInvalidKeys(): void
    {
        $this->expectException(ConfigException::class);

        $this->config->set('a..b', 1);
    }
}

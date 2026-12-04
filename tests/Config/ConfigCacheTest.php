<?php

declare(strict_types=1);

namespace ZiraPHP\ServiceProvider\Tests\Config;

use PHPUnit\Framework\TestCase;
use stdClass;
use ZiraPHP\ServiceProvider\Config\ConfigCache;
use ZiraPHP\ServiceProvider\Exception\CacheException;
use ZiraPHP\ServiceProvider\Tests\TemporaryDirectory;

final class ConfigCacheTest extends TestCase
{
    use TemporaryDirectory;

    private ConfigCache $cache;

    protected function setUp(): void
    {
        $this->cache = new ConfigCache($this->makeDirectory() . '/var/cache/config.php');
    }

    protected function tearDown(): void
    {
        $this->removeDirectory();
    }

    public function testRoundTripsConfigurationAndCreatesTheDirectory(): void
    {
        $config = ['app' => ['name' => 'Zira', 'debug' => false, 'ratio' => 0.5, 'none' => null, 'list' => [1, 2]]];

        self::assertFalse($this->cache->exists());
        self::assertNull($this->cache->read());

        $this->cache->write($config);

        self::assertTrue($this->cache->exists());
        self::assertSame($config, $this->cache->read());
        self::assertStringEndsWith('config.php', $this->cache->path());
        self::assertSame([], glob(dirname($this->cache->path()) . '/*.tmp'), 'No temporary files are left behind.');
    }

    public function testOverwritesAndClears(): void
    {
        $this->cache->write(['a' => 1]);
        $this->cache->write(['a' => 2]);
        self::assertSame(['a' => 2], $this->cache->read());

        $this->cache->clear();
        self::assertFalse($this->cache->exists());
        $this->cache->clear();
    }

    public function testIgnoresAFileThatDoesNotReturnAnArray(): void
    {
        mkdir(dirname($this->cache->path()), 0777, true);
        file_put_contents($this->cache->path(), '<?php return 42;');

        self::assertNull($this->cache->read());
    }

    public function testRefusesValuesThatCannotBeExported(): void
    {
        $this->expectException(CacheException::class);
        $this->expectExceptionMessage('Cannot cache the value at "app.handler": it is Closure.');

        $this->cache->write(['app' => ['name' => 'Zira', 'handler' => static fn (): null => null]]);
    }

    public function testRefusesObjectsWithoutWritingAnything(): void
    {
        try {
            $this->cache->write(['service' => new stdClass()]);
            self::fail('Expected a CacheException.');
        } catch (CacheException $exception) {
            self::assertStringContainsString('"service": it is stdClass', $exception->getMessage());
        }

        self::assertFalse($this->cache->exists());
    }
}

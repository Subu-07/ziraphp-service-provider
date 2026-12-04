<?php

declare(strict_types=1);

namespace ZiraPHP\ServiceProvider\Tests\Discovery;

use PHPUnit\Framework\TestCase;
use ZiraPHP\ServiceProvider\Discovery\PackageDiscovery;
use ZiraPHP\ServiceProvider\Discovery\ProviderManifest;
use ZiraPHP\ServiceProvider\Tests\TemporaryDirectory;

final class ProviderManifestTest extends TestCase
{
    use TemporaryDirectory;

    private string $cache;

    private ProviderManifest $manifest;

    protected function setUp(): void
    {
        $project = $this->makeDirectory();
        $this->cache = $project . '/var/cache/providers.php';
        $this->putJson('composer.json', []);
        $this->installed(['Acme\\Blog\\BlogProvider']);
        $this->manifest = new ProviderManifest(new PackageDiscovery($project), $this->cache);
    }

    protected function tearDown(): void
    {
        $this->removeDirectory();
    }

    public function testWritesTheCacheOnFirstUse(): void
    {
        self::assertSame(['Acme\\Blog\\BlogProvider'], $this->manifest->providers());

        $cached = require $this->cache;
        self::assertIsArray($cached);
        self::assertSame(['Acme\\Blog\\BlogProvider'], $cached['providers']);
        self::assertIsString($cached['fingerprint']);
    }

    public function testUsesTheCacheWhileComposerFilesAreUnchanged(): void
    {
        $this->manifest->providers();
        $this->rewriteCachedProviders(['From\\The\\Cache']);

        self::assertSame(['From\\The\\Cache'], $this->manifest->providers());
    }

    public function testRebuildsWhenInstalledPackagesChange(): void
    {
        $this->manifest->providers();
        $this->installed(['Acme\\Blog\\BlogProvider', 'Acme\\Shop\\ShopProvider']);

        self::assertSame(['Acme\\Blog\\BlogProvider', 'Acme\\Shop\\ShopProvider'], $this->manifest->providers());
    }

    public function testRebuildsWhenTheCacheIsDamaged(): void
    {
        $this->manifest->providers();
        $this->rewriteCachedProviders([42]);

        self::assertSame(['Acme\\Blog\\BlogProvider'], $this->manifest->providers());

        $this->rewriteCachedProviders('not a list');
        self::assertSame(['Acme\\Blog\\BlogProvider'], $this->manifest->providers());
    }

    public function testRebuildAndClear(): void
    {
        $this->manifest->providers();
        $this->rewriteCachedProviders(['Stale\\Provider']);

        self::assertSame(['Acme\\Blog\\BlogProvider'], $this->manifest->rebuild());
        self::assertSame(['Acme\\Blog\\BlogProvider'], $this->manifest->providers());

        $this->manifest->clear();
        self::assertFileDoesNotExist($this->cache);
    }

    /** @param list<string> $providers */
    private function installed(array $providers): void
    {
        $this->putJson('vendor/composer/installed.json', ['packages' => [
            ['name' => 'acme/all', 'extra' => ['ziraphp' => ['providers' => $providers]]],
        ]]);
    }

    private function rewriteCachedProviders(mixed $providers): void
    {
        $cached = require $this->cache;
        self::assertIsArray($cached);
        $cached['providers'] = $providers;
        file_put_contents($this->cache, '<?php return ' . var_export($cached, true) . ';');
    }
}

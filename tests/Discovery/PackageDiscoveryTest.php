<?php

declare(strict_types=1);

namespace ZiraPHP\ServiceProvider\Tests\Discovery;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZiraPHP\ServiceProvider\Discovery\PackageDiscovery;
use ZiraPHP\ServiceProvider\Exception\DiscoveryException;
use ZiraPHP\ServiceProvider\Tests\TemporaryDirectory;

final class PackageDiscoveryTest extends TestCase
{
    use TemporaryDirectory;

    private string $project;

    protected function setUp(): void
    {
        $this->project = $this->makeDirectory();
    }

    protected function tearDown(): void
    {
        $this->removeDirectory();
    }

    public function testCollectsPackageProvidersThenRootProvidersWithoutDuplicates(): void
    {
        $this->root(['providers' => ['App\\AppProvider', 'Acme\\Blog\\BlogProvider']]);
        $this->putJson('vendor/composer/installed.json', ['packages' => [
            self::package('acme/blog', ['\\Acme\\Blog\\BlogProvider', 'Acme\\Blog\\FeedProvider']),
            ['name' => 'psr/log'],
            self::package('acme/shop', 'Acme\\Shop\\ShopProvider'),
            'not a package',
            ['extra' => ['ziraphp' => ['providers' => ['Nameless\\Provider']]]],
        ]]);

        self::assertSame(
            ['Acme\\Blog\\BlogProvider', 'Acme\\Blog\\FeedProvider', 'Acme\\Shop\\ShopProvider', 'App\\AppProvider'],
            (new PackageDiscovery($this->project . DIRECTORY_SEPARATOR))->providers(),
        );
    }

    public function testReadsComposer1InstalledJson(): void
    {
        $this->putJson('composer.json', []);
        $this->putJson('vendor/composer/installed.json', [self::package('acme/blog', ['Acme\\Blog\\BlogProvider'])]);

        self::assertSame(['Acme\\Blog\\BlogProvider'], (new PackageDiscovery($this->project))->providers());
    }

    public function testDontDiscoverSkipsNamedPackages(): void
    {
        $this->putJson('composer.json', ['extra' => ['ziraphp' => ['dont-discover' => ['acme/blog']]]]);
        $this->putJson('vendor/composer/installed.json', ['packages' => [
            self::package('acme/blog', ['Acme\\Blog\\BlogProvider']),
            self::package('acme/shop', ['Acme\\Shop\\ShopProvider']),
        ]]);

        self::assertSame(['Acme\\Shop\\ShopProvider'], (new PackageDiscovery($this->project))->providers());
    }

    public function testDontDiscoverStarKeepsOnlyRootProviders(): void
    {
        $this->root(['dont-discover' => '*', 'providers' => 'App\\AppProvider']);
        $this->installed('vendor', [self::package('acme/blog', ['Acme\\Blog\\BlogProvider'])]);

        self::assertSame(['App\\AppProvider'], (new PackageDiscovery($this->project))->providers());
    }

    public function testWithoutInstalledJsonOnlyRootProvidersAreFound(): void
    {
        $this->putJson('composer.json', ['extra' => ['ziraphp' => ['providers' => ['App\\AppProvider']]]]);

        self::assertSame(['App\\AppProvider'], (new PackageDiscovery($this->project))->providers());
    }

    public function testHonoursARelativeOrAbsoluteVendorDir(): void
    {
        $this->putJson('composer.json', ['config' => ['vendor-dir' => 'lib/vendor']]);
        $this->installed('lib/vendor', [self::package('acme/blog', ['Acme\\Blog\\BlogProvider'])]);
        $discovery = new PackageDiscovery($this->project);
        $separator = DIRECTORY_SEPARATOR;

        self::assertSame(['Acme\\Blog\\BlogProvider'], $discovery->providers());
        self::assertSame(
            [
                "{$this->project}{$separator}composer.json",
                "{$this->project}{$separator}lib/vendor{$separator}composer{$separator}installed.json",
            ],
            $discovery->sources(),
        );

        $absolute = $this->project . DIRECTORY_SEPARATOR . 'elsewhere';
        $this->putJson('composer.json', ['config' => ['vendor-dir' => $absolute]]);
        $this->installed('elsewhere', [self::package('acme/shop', ['Acme\\Shop\\ShopProvider'])]);

        self::assertSame(['Acme\\Shop\\ShopProvider'], (new PackageDiscovery($this->project))->providers());
    }

    public function testRequiresTheRootComposerJson(): void
    {
        $this->expectException(DiscoveryException::class);
        $this->expectExceptionMessage('composer.json" does not exist.');

        (new PackageDiscovery($this->project))->providers();
    }

    /** @return iterable<string, array{string, string}> */
    public static function invalidFiles(): iterable
    {
        yield 'invalid JSON' => ['{"extra":', 'is not valid JSON'];
        yield 'not an object' => ['"text"', 'must contain a JSON object'];
    }

    #[DataProvider('invalidFiles')]
    public function testRejectsUnreadableComposerJson(string $content, string $message): void
    {
        $this->putFile('composer.json', $content);

        $this->expectException(DiscoveryException::class);
        $this->expectExceptionMessage($message);

        (new PackageDiscovery($this->project))->providers();
    }

    public function testRejectsInstalledJsonWithInvalidPackages(): void
    {
        $this->putJson('composer.json', []);
        $this->putJson('vendor/composer/installed.json', ['packages' => 'nope']);

        $this->expectException(DiscoveryException::class);
        $this->expectExceptionMessage('has an invalid "packages" entry');

        (new PackageDiscovery($this->project))->providers();
    }

    /** @return iterable<string, array{mixed, string}> */
    public static function invalidExtras(): iterable
    {
        yield 'extra.ziraphp not an object' => [
            'providers',
            '"extra.ziraphp" in package "acme/blog" must be an object.',
        ];
        yield 'providers is a map' => [
            ['providers' => ['a' => 'A\\B']],
            '"extra.ziraphp.providers" in package "acme/blog" must be a list of strings.',
        ];
        yield 'providers has a number' => [['providers' => [42]], 'must contain only non-empty strings'];
        yield 'providers has a blank' => [['providers' => ['  ']], 'must contain only non-empty strings'];
    }

    #[DataProvider('invalidExtras')]
    public function testRejectsInvalidPackageExtras(mixed $ziraphp, string $message): void
    {
        $this->putJson('composer.json', []);
        $this->installed('vendor', [['name' => 'acme/blog', 'extra' => ['ziraphp' => $ziraphp]]]);

        $this->expectException(DiscoveryException::class);
        $this->expectExceptionMessage($message);

        (new PackageDiscovery($this->project))->providers();
    }

    /** @param array<string, mixed> $ziraphp */
    private function root(array $ziraphp): void
    {
        $this->putJson('composer.json', ['extra' => ['ziraphp' => $ziraphp]]);
    }

    /** @param list<array<string, mixed>> $packages */
    private function installed(string $vendor, array $packages): void
    {
        $this->putJson($vendor . '/composer/installed.json', ['packages' => $packages]);
    }

    /**
     * @param string|list<string> $providers
     * @return array<string, mixed>
     */
    private static function package(string $name, string|array $providers): array
    {
        return ['name' => $name, 'extra' => ['ziraphp' => ['providers' => $providers]]];
    }
}

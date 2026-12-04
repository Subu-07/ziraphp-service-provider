<?php

declare(strict_types=1);

namespace ZiraPHP\ServiceProvider\Tests;

use PHPUnit\Framework\TestCase;
use ZiraPHP\Core\Application;
use ZiraPHP\ServiceProvider\Bootstrapper;
use ZiraPHP\ServiceProvider\Config\ConfigCache;
use ZiraPHP\ServiceProvider\Config\ConfigInterface;
use ZiraPHP\ServiceProvider\Config\Repository;
use ZiraPHP\ServiceProvider\Exception\ConfigException;
use ZiraPHP\ServiceProvider\Exception\DiscoveryException;
use ZiraPHP\ServiceProvider\Tests\Fixtures\NotAProvider;
use ZiraPHP\ServiceProvider\Tests\Fixtures\QuietProvider;
use ZiraPHP\ServiceProvider\Tests\Fixtures\RecordingProvider;
use ZiraPHP\ServiceProvider\Tests\Fixtures\SecondProvider;
use ZiraPHP\ServiceProvider\Tests\Fixtures\ThirdProvider;

final class BootstrapperTest extends TestCase
{
    use TemporaryDirectory;

    private Application $app;

    private Bootstrapper $bootstrapper;

    protected function setUp(): void
    {
        RecordingProvider::$log = [];
        $this->app = new Application($this->makeDirectory());
        $this->bootstrapper = new Bootstrapper($this->app);
        $this->putConfig('config/app.php', ['name' => 'Zira', 'providers' => [ThirdProvider::class]]);
        $this->putConfig('config/local/app.php', ['name' => 'Zira (local)']);
        $this->putJson('composer.json', ['extra' => ['ziraphp' => ['providers' => [SecondProvider::class]]]]);
        $this->putJson('vendor/composer/installed.json', ['packages' => [
            [
                'name' => 'acme/recording',
                'extra' => ['ziraphp' => ['providers' => [RecordingProvider::class, QuietProvider::class]]],
            ],
        ]]);
    }

    protected function tearDown(): void
    {
        $this->removeDirectory();
    }

    public function testLoadConfigBindsTheRepositoryUnderThreeIds(): void
    {
        $config = $this->bootstrapper->loadConfig(environment: 'local');
        $container = $this->app->getContainer();

        self::assertSame('Zira (local)', $config->string('app.name'));
        self::assertSame($config, $container->get(ConfigInterface::class));
        self::assertSame($config, $container->get(Repository::class));
        self::assertSame($config, $container->get(Bootstrapper::CONFIG_ID));
    }

    public function testLoadConfigPrefersAnExistingCache(): void
    {
        $cachePath = $this->app->basePath('var/cache/config.php');

        self::assertSame('Zira', $this->bootstrapper->loadConfig(cachePath: $cachePath)->string('app.name'));

        (new ConfigCache($cachePath))->write(['app' => ['name' => 'Cached']]);
        self::assertSame('Cached', $this->bootstrapper->loadConfig(cachePath: $cachePath)->string('app.name'));
    }

    public function testLoadConfigAcceptsAnotherDirectory(): void
    {
        $this->putConfig('settings/app.php', ['name' => 'Elsewhere']);

        $config = $this->bootstrapper->loadConfig($this->app->basePath('settings'));

        self::assertSame('Elsewhere', $config->string('app.name'));
    }

    public function testRegistersPackageRootAndConfiguredProvidersInOrderThenBootsThem(): void
    {
        $this->bootstrapper->loadConfig();

        $registered = $this->bootstrapper->registerProviders();
        $this->app->boot();

        self::assertSame(
            [RecordingProvider::class, QuietProvider::class, SecondProvider::class, ThirdProvider::class],
            $registered,
        );
        self::assertSame(
            [
                RecordingProvider::class . ':register',
                SecondProvider::class . ':register',
                ThirdProvider::class . ':register',
                RecordingProvider::class . ':boot',
                SecondProvider::class . ':boot',
                ThirdProvider::class . ':boot',
            ],
            RecordingProvider::$log,
        );
        self::assertTrue($this->app->getContainer()->get(ThirdProvider::class . '.registered'));
    }

    public function testUsesTheManifestCacheWhenGiven(): void
    {
        $manifest = $this->app->basePath('var/cache/providers.php');

        $this->bootstrapper->registerProviders($manifest);

        self::assertFileExists($manifest);
    }

    public function testWithoutDiscoveryOnlyConfiguredProvidersRegister(): void
    {
        $this->bootstrapper->loadConfig();

        self::assertSame([ThirdProvider::class], $this->bootstrapper->registerProviders(discover: false));
    }

    public function testWithoutConfigOrDiscoveryNothingRegisters(): void
    {
        self::assertSame([], $this->bootstrapper->registerProviders(discover: false));
    }

    public function testAMissingConfigKeyRegistersNothingExtra(): void
    {
        $this->bootstrapper->loadConfig();

        self::assertSame([], $this->bootstrapper->registerProviders(discover: false, configKey: 'app.extra_providers'));
    }

    public function testRejectsAConfiguredListWithNonStrings(): void
    {
        $this->bootstrapper->loadConfig()->set('app.providers', [ThirdProvider::class, 42]);

        $this->expectException(ConfigException::class);
        $this->expectExceptionMessage('"app.providers" must be a list of service provider class names');

        $this->bootstrapper->registerProviders(discover: false);
    }

    public function testRejectsUnknownClasses(): void
    {
        $this->bootstrapper->loadConfig()->set('app.providers', ['\\Acme\\Missing\\Provider']);

        $this->expectException(DiscoveryException::class);
        $this->expectExceptionMessage('Service provider "Acme\\Missing\\Provider" does not exist.');

        $this->bootstrapper->registerProviders(discover: false);
    }

    public function testRejectsClassesThatAreNotProviders(): void
    {
        $this->bootstrapper->loadConfig()->set('app.providers', [NotAProvider::class]);

        $this->expectException(DiscoveryException::class);
        $this->expectExceptionMessage('does not implement');

        $this->bootstrapper->registerProviders(discover: false);
    }
}

<?php

declare(strict_types=1);

namespace ZiraPHP\ServiceProvider;

use ZiraPHP\Interfaces\ApplicationInterface;
use ZiraPHP\Interfaces\Container\ServiceProviderInterface;
use ZiraPHP\ServiceProvider\Config\ConfigCache;
use ZiraPHP\ServiceProvider\Config\ConfigInterface;
use ZiraPHP\ServiceProvider\Config\ConfigLoader;
use ZiraPHP\ServiceProvider\Config\Repository;
use ZiraPHP\ServiceProvider\Discovery\PackageDiscovery;
use ZiraPHP\ServiceProvider\Discovery\ProviderManifest;
use ZiraPHP\ServiceProvider\Exception\ConfigException;
use ZiraPHP\ServiceProvider\Exception\DiscoveryException;

/**
 * Loads configuration into a ZiraPHP application and registers its providers.
 *
 *     $app = new Application(dirname(__DIR__));
 *     $bootstrapper = new Bootstrapper($app);
 *     $bootstrapper->loadConfig(environment: getenv('APP_ENV') ?: null);
 *     $bootstrapper->registerProviders($app->basePath('var/cache/providers.php'));
 *     $app->run();
 */
final class Bootstrapper
{
    /** Container id the configuration is also available under. */
    public const CONFIG_ID = 'config';

    private ?ConfigInterface $config = null;

    public function __construct(private readonly ApplicationInterface $application)
    {
    }

    /**
     * Load configuration and bind it as ConfigInterface, Repository and "config".
     *
     * @param string|null $directory Defaults to the application's "config" folder.
     * @param string|null $environment Merges "<directory>/<environment>/*.php" on top.
     * @param string|null $cachePath When this file exists, it is used instead of the directory.
     *
     * @throws ConfigException
     */
    public function loadConfig(
        ?string $directory = null,
        ?string $environment = null,
        ?string $cachePath = null,
    ): ConfigInterface {
        $items = $cachePath === null ? null : (new ConfigCache($cachePath))->read();
        $items ??= (new ConfigLoader($directory ?? $this->application->basePath('config')))->load($environment);

        $config = new Repository($items);
        $container = $this->application->getContainer();
        $container->set(ConfigInterface::class, $config);
        $container->set(Repository::class, $config);
        $container->set(self::CONFIG_ID, $config);

        return $this->config = $config;
    }

    /**
     * Register providers in this order: those discovered from Composer
     * packages, those in the root composer.json, then the list at
     * $configKey (when configuration is loaded). Duplicates are skipped.
     *
     * @param string|null $manifestPath Cache discovery results in this file.
     * @param bool $discover False to register only the providers listed in configuration.
     * @return list<class-string<ServiceProviderInterface>> The providers registered.
     *
     * @throws DiscoveryException When a provider does not exist or is not a provider.
     * @throws ConfigException When the configured list is not a list of strings.
     */
    public function registerProviders(
        ?string $manifestPath = null,
        bool $discover = true,
        string $configKey = 'app.providers',
    ): array {
        $providers = [];
        if ($discover) {
            $discovery = new PackageDiscovery($this->application->basePath());
            $providers = $manifestPath === null
                ? $discovery->providers()
                : (new ProviderManifest($discovery, $manifestPath))->providers();
        }
        array_push($providers, ...$this->configuredProviders($configKey));

        $registered = [];
        foreach (array_unique($providers) as $provider) {
            $provider = self::assertProvider($provider);
            $this->application->register($provider);
            $registered[] = $provider;
        }

        return $registered;
    }

    /** @return list<string> */
    private function configuredProviders(string $key): array
    {
        if ($this->config === null || !$this->config->has($key)) {
            return [];
        }

        $providers = [];
        foreach ($this->config->array($key) as $provider) {
            if (!is_string($provider) || $provider === '') {
                throw new ConfigException(sprintf(
                    'Configuration value "%s" must be a list of service provider class names.',
                    $key,
                ));
            }
            $providers[] = ltrim($provider, '\\');
        }

        return $providers;
    }

    /** @return class-string<ServiceProviderInterface> */
    private static function assertProvider(string $provider): string
    {
        if (!class_exists($provider)) {
            throw new DiscoveryException(sprintf(
                'Service provider "%s" does not exist. '
                . 'Run "composer dump-autoload", or remove it from the provider list.',
                $provider,
            ));
        }
        if (!is_subclass_of($provider, ServiceProviderInterface::class)) {
            throw new DiscoveryException(sprintf(
                '"%s" is listed as a service provider but does not implement %s.',
                $provider,
                ServiceProviderInterface::class,
            ));
        }

        return $provider;
    }
}

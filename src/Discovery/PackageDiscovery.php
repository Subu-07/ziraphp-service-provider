<?php

declare(strict_types=1);

namespace ZiraPHP\ServiceProvider\Discovery;

use JsonException;
use ZiraPHP\ServiceProvider\Exception\DiscoveryException;

/**
 * Finds service providers declared by installed Composer packages.
 *
 * A package declares them in its composer.json:
 *
 *     "extra": { "ziraphp": { "providers": ["Acme\\Blog\\BlogServiceProvider"] } }
 *
 * The application's own composer.json can add providers the same way (they
 * come last, after every package's) and opt out of discovery with
 * "dont-discover": a list of package names, or ["*"] for all packages.
 */
final class PackageDiscovery
{
    private readonly string $basePath;

    /** @var array<array-key, mixed>|null */
    private ?array $root = null;

    /** @param string $basePath The directory holding the application's composer.json. */
    public function __construct(string $basePath)
    {
        $this->basePath = rtrim($basePath, '/\\');
    }

    /**
     * Provider class names in registration order, without duplicates.
     *
     * @return list<string>
     *
     * @throws DiscoveryException
     */
    public function providers(): array
    {
        $rootExtra = self::ziraphpExtra($this->root(), 'the root composer.json');
        $ignored = self::stringList($rootExtra, 'dont-discover', 'the root composer.json');

        $providers = [];
        if (!in_array('*', $ignored, true)) {
            foreach ($this->installedPackages() as $package) {
                $name = $package['name'] ?? null;
                if (!is_string($name) || in_array($name, $ignored, true)) {
                    continue;
                }
                $owner = sprintf('package "%s"', $name);
                array_push($providers, ...self::stringList(self::ziraphpExtra($package, $owner), 'providers', $owner));
            }
        }
        array_push($providers, ...self::stringList($rootExtra, 'providers', 'the root composer.json'));

        return array_values(array_unique($providers));
    }

    /**
     * Files whose contents decide the result of providers().
     *
     * @return list<string>
     */
    public function sources(): array
    {
        return [$this->rootComposerPath(), $this->installedPath()];
    }

    private function rootComposerPath(): string
    {
        return $this->basePath . DIRECTORY_SEPARATOR . 'composer.json';
    }

    private function installedPath(): string
    {
        $config = $this->root()['config'] ?? null;
        $vendor = is_array($config) ? ($config['vendor-dir'] ?? null) : null;
        if (!is_string($vendor) || $vendor === '') {
            $vendor = 'vendor';
        }
        if (!self::isAbsolute($vendor)) {
            $vendor = $this->basePath . DIRECTORY_SEPARATOR . $vendor;
        }

        return rtrim($vendor, '/\\') . DIRECTORY_SEPARATOR . 'composer' . DIRECTORY_SEPARATOR . 'installed.json';
    }

    /** @return array<array-key, mixed> */
    private function root(): array
    {
        return $this->root ??= self::readJson($this->rootComposerPath());
    }

    /**
     * Packages from vendor/composer/installed.json (Composer 2, or Composer 1's plain list).
     *
     * @return list<array<array-key, mixed>>
     */
    private function installedPackages(): array
    {
        $path = $this->installedPath();
        if (!is_file($path)) {
            return [];
        }

        $installed = self::readJson($path);
        $packages = array_is_list($installed) ? $installed : ($installed['packages'] ?? []);
        if (!is_array($packages)) {
            throw new DiscoveryException(sprintf('"%s" has an invalid "packages" entry.', $path));
        }

        $valid = [];
        foreach ($packages as $package) {
            if (is_array($package)) {
                $valid[] = $package;
            }
        }

        return $valid;
    }

    /** @return array<array-key, mixed> */
    private static function readJson(string $path): array
    {
        if (!is_file($path)) {
            throw new DiscoveryException(sprintf('"%s" does not exist.', $path));
        }

        $json = file_get_contents($path);
        if ($json === false) {
            throw new DiscoveryException(sprintf('Cannot read "%s".', $path));
        }

        try {
            $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new DiscoveryException(
                sprintf('"%s" is not valid JSON: %s', $path, $exception->getMessage()),
                0,
                $exception,
            );
        }
        if (!is_array($data)) {
            throw new DiscoveryException(sprintf('"%s" must contain a JSON object.', $path));
        }

        return $data;
    }

    /**
     * @param array<array-key, mixed> $package
     * @return array<array-key, mixed>
     */
    private static function ziraphpExtra(array $package, string $owner): array
    {
        $extra = $package['extra'] ?? [];
        $ziraphp = is_array($extra) ? ($extra['ziraphp'] ?? []) : [];
        if (!is_array($ziraphp)) {
            throw new DiscoveryException(sprintf('"extra.ziraphp" in %s must be an object.', $owner));
        }

        return $ziraphp;
    }

    /**
     * A list of non-empty strings; a single string is accepted as a list of one.
     *
     * @param array<array-key, mixed> $extra
     * @return list<string>
     */
    private static function stringList(array $extra, string $key, string $owner): array
    {
        $value = $extra[$key] ?? [];
        if (is_string($value)) {
            $value = [$value];
        }

        if (!is_array($value) || !array_is_list($value)) {
            throw new DiscoveryException(sprintf('"extra.ziraphp.%s" in %s must be a list of strings.', $key, $owner));
        }

        $strings = [];
        foreach ($value as $item) {
            if (!is_string($item) || trim($item) === '') {
                throw new DiscoveryException(sprintf(
                    '"extra.ziraphp.%s" in %s must contain only non-empty strings.',
                    $key,
                    $owner,
                ));
            }
            $strings[] = ltrim(trim($item), '\\');
        }

        return $strings;
    }

    private static function isAbsolute(string $path): bool
    {
        return str_starts_with($path, '/')
            || str_starts_with($path, '\\')
            || preg_match('/^[A-Za-z]:[\/\\\\]/', $path) === 1;
    }
}

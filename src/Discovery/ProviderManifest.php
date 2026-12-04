<?php

declare(strict_types=1);

namespace ZiraPHP\ServiceProvider\Discovery;

use ZiraPHP\ServiceProvider\Exception\CacheException;
use ZiraPHP\ServiceProvider\Exception\DiscoveryException;
use ZiraPHP\ServiceProvider\Support\PhpArrayFile;

/**
 * Caches discovered providers in a PHP file so requests skip parsing
 * installed.json. The cache stores a hash of composer.json and installed.json
 * and rebuilds itself when either changes (for example after
 * "composer require"), so it never needs clearing by hand.
 */
final class ProviderManifest
{
    public function __construct(
        private readonly PackageDiscovery $discovery,
        private readonly string $path,
    ) {
    }

    /**
     * @return list<string>
     *
     * @throws DiscoveryException
     * @throws CacheException
     */
    public function providers(): array
    {
        $fingerprint = $this->fingerprint();
        $cached = PhpArrayFile::read($this->path);

        if ($cached !== null && ($cached['fingerprint'] ?? null) === $fingerprint) {
            $providers = $cached['providers'] ?? null;
            if (self::isStringList($providers)) {
                return $providers;
            }
        }

        return $this->write($fingerprint);
    }

    /**
     * Discover again and rewrite the cache.
     *
     * @return list<string>
     */
    public function rebuild(): array
    {
        return $this->write($this->fingerprint());
    }

    public function clear(): void
    {
        PhpArrayFile::delete($this->path);
    }

    /** @return list<string> */
    private function write(string $fingerprint): array
    {
        $providers = $this->discovery->providers();
        PhpArrayFile::write($this->path, ['fingerprint' => $fingerprint, 'providers' => $providers]);

        return $providers;
    }

    private function fingerprint(): string
    {
        $parts = [];
        foreach ($this->discovery->sources() as $file) {
            $hash = is_file($file) ? hash_file('xxh128', $file) : false;
            $parts[] = $file . '=' . ($hash === false ? 'missing' : $hash);
        }

        return hash('xxh128', implode("\n", $parts));
    }

    /** @psalm-assert-if-true list<string> $value */
    private static function isStringList(mixed $value): bool
    {
        if (!is_array($value) || !array_is_list($value)) {
            return false;
        }
        foreach ($value as $item) {
            if (!is_string($item)) {
                return false;
            }
        }

        return true;
    }
}

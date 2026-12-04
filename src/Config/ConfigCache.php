<?php

declare(strict_types=1);

namespace ZiraPHP\ServiceProvider\Config;

use ZiraPHP\ServiceProvider\Exception\CacheException;
use ZiraPHP\ServiceProvider\Support\PhpArrayFile;

/**
 * The whole configuration compiled into one PHP file.
 *
 * A cache is used as-is until cleared, so write it during deployment and
 * clear it whenever configuration files or environment variables change.
 */
final class ConfigCache
{
    public function __construct(private readonly string $path)
    {
    }

    public function path(): string
    {
        return $this->path;
    }

    public function exists(): bool
    {
        return is_file($this->path);
    }

    /** @return array<array-key, mixed>|null Null when there is no usable cache. */
    public function read(): ?array
    {
        return PhpArrayFile::read($this->path);
    }

    /**
     * @param array<array-key, mixed> $config
     *
     * @throws CacheException When a value is an object or closure, or the file cannot be written.
     */
    public function write(array $config): void
    {
        PhpArrayFile::write($this->path, $config);
    }

    /** @throws CacheException */
    public function clear(): void
    {
        PhpArrayFile::delete($this->path);
    }
}

<?php

declare(strict_types=1);

namespace ZiraPHP\ServiceProvider\Config;

use ZiraPHP\ServiceProvider\Exception\ConfigException;

/**
 * Configuration read with dot notation: "database.connections.pgsql.host"
 * is $items['database']['connections']['pgsql']['host'].
 *
 * The typed getters throw ConfigException when the value has another type,
 * so a typo in a config file fails loudly instead of leaking through as mixed.
 */
interface ConfigInterface
{
    /** True when the key exists, even if its value is null. */
    public function has(string $key): bool;

    public function get(string $key, mixed $default = null): mixed;

    /** @throws ConfigException */
    public function string(string $key, ?string $default = null): string;

    /** @throws ConfigException */
    public function int(string $key, ?int $default = null): int;

    /**
     * Integers are accepted and converted.
     *
     * @throws ConfigException
     */
    public function float(string $key, ?float $default = null): float;

    /** @throws ConfigException */
    public function bool(string $key, ?bool $default = null): bool;

    /**
     * @param array<array-key, mixed>|null $default
     * @return array<array-key, mixed>
     *
     * @throws ConfigException
     */
    public function array(string $key, ?array $default = null): array;

    /** Set a value, creating intermediate arrays (and replacing non-array values on the way). */
    public function set(string $key, mixed $value): void;

    /** @return array<array-key, mixed> */
    public function all(): array;
}

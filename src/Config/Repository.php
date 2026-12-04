<?php

declare(strict_types=1);

namespace ZiraPHP\ServiceProvider\Config;

use ZiraPHP\ServiceProvider\Exception\ConfigException;

final class Repository implements ConfigInterface
{
    /** @param array<array-key, mixed> $items */
    public function __construct(private array $items = [])
    {
    }

    public function has(string $key): bool
    {
        return $this->find($key)[0];
    }

    public function get(string $key, mixed $default = null): mixed
    {
        [$found, $value] = $this->find($key);

        return $found ? $value : $default;
    }

    public function string(string $key, ?string $default = null): string
    {
        $value = $this->required($key, $default);
        if (!is_string($value)) {
            throw self::typeError($key, 'a string', $value);
        }

        return $value;
    }

    public function int(string $key, ?int $default = null): int
    {
        $value = $this->required($key, $default);
        if (!is_int($value)) {
            throw self::typeError($key, 'an integer', $value);
        }

        return $value;
    }

    public function float(string $key, ?float $default = null): float
    {
        $value = $this->required($key, $default);
        if (!is_float($value) && !is_int($value)) {
            throw self::typeError($key, 'a number', $value);
        }

        return (float) $value;
    }

    public function bool(string $key, ?bool $default = null): bool
    {
        $value = $this->required($key, $default);
        if (!is_bool($value)) {
            throw self::typeError($key, 'a boolean', $value);
        }

        return $value;
    }

    public function array(string $key, ?array $default = null): array
    {
        $value = $this->required($key, $default);
        if (!is_array($value)) {
            throw self::typeError($key, 'an array', $value);
        }

        return $value;
    }

    public function set(string $key, mixed $value): void
    {
        $this->items = self::put($this->items, self::segments($key), $value);
    }

    public function all(): array
    {
        return $this->items;
    }

    /** @return array{bool, mixed} */
    private function find(string $key): array
    {
        $value = $this->items;
        foreach (self::segments($key) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return [false, null];
            }
            $value = $value[$segment];
        }

        return [true, $value];
    }

    /** The value, or the default when the key is missing; a missing key without a default is an error. */
    private function required(string $key, mixed $default): mixed
    {
        [$found, $value] = $this->find($key);
        if ($found) {
            return $value;
        }
        if ($default === null) {
            throw new ConfigException(sprintf('Missing configuration value "%s".', $key));
        }

        return $default;
    }

    /**
     * @param array<array-key, mixed> $items
     * @param non-empty-list<string> $segments
     * @return array<array-key, mixed>
     */
    private static function put(array $items, array $segments, mixed $value): array
    {
        $segment = array_shift($segments);
        if ($segments === []) {
            $items[$segment] = $value;

            return $items;
        }

        $child = $items[$segment] ?? [];
        $items[$segment] = self::put(is_array($child) ? $child : [], $segments, $value);

        return $items;
    }

    /** @return non-empty-list<string> */
    private static function segments(string $key): array
    {
        $segments = explode('.', $key);
        if (in_array('', $segments, true)) {
            throw new ConfigException(sprintf('Invalid configuration key "%s".', $key));
        }

        return $segments;
    }

    private static function typeError(string $key, string $expected, mixed $value): ConfigException
    {
        return new ConfigException(sprintf(
            'Configuration value "%s" must be %s; got %s.',
            $key,
            $expected,
            get_debug_type($value),
        ));
    }
}

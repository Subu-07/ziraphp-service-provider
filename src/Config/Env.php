<?php

declare(strict_types=1);

namespace ZiraPHP\ServiceProvider\Config;

/**
 * Read environment variables from configuration files.
 *
 * "true"/"false", "null" and "empty" (also written "(true)" and so on, any
 * case) become true, false, null and ''. A value wrapped in matching single
 * or double quotes is unquoted. Everything else is returned as a string.
 */
final class Env
{
    public static function get(string $key, mixed $default = null): mixed
    {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
        if ($value === false) {
            return $default;
        }
        if (!is_string($value)) {
            return $value;
        }

        return match (strtolower($value)) {
            'true', '(true)' => true,
            'false', '(false)' => false,
            'null', '(null)' => null,
            'empty', '(empty)' => '',
            default => self::unquote($value),
        };
    }

    private static function unquote(string $value): string
    {
        $length = strlen($value);
        if ($length >= 2 && ($value[0] === '"' || $value[0] === "'") && $value[$length - 1] === $value[0]) {
            return substr($value, 1, -1);
        }

        return $value;
    }
}

<?php

declare(strict_types=1);

namespace ZiraPHP\ServiceProvider\Config;

use ZiraPHP\ServiceProvider\Exception\ConfigException;

/**
 * Loads every "*.php" file in a directory; each returns an array, stored
 * under its file name ("database.php" becomes the "database" key).
 *
 * With an environment, files in the "<directory>/<environment>/" folder are
 * merged on top: nested associative arrays merge key by key, while lists and
 * scalar values are replaced whole.
 */
final class ConfigLoader
{
    public function __construct(private readonly string $directory)
    {
    }

    /**
     * @return array<array-key, mixed>
     *
     * @throws ConfigException
     */
    public function load(?string $environment = null): array
    {
        if (!is_dir($this->directory)) {
            throw new ConfigException(sprintf('The configuration directory "%s" does not exist.', $this->directory));
        }

        $config = self::loadDirectory($this->directory);

        if ($environment !== null && $environment !== '') {
            if (preg_match('/^[A-Za-z0-9_-]+$/', $environment) !== 1) {
                throw new ConfigException(sprintf(
                    'Invalid environment name "%s"; use letters, digits, "-" and "_".',
                    $environment,
                ));
            }

            $overrides = $this->directory . DIRECTORY_SEPARATOR . $environment;
            if (is_dir($overrides)) {
                $config = self::merge($config, self::loadDirectory($overrides));
            }
        }

        return $config;
    }

    /**
     * Merge $override into $base: associative arrays recursively, anything else replaced.
     *
     * @param array<array-key, mixed> $base
     * @param array<array-key, mixed> $override
     * @return array<array-key, mixed>
     */
    public static function merge(array $base, array $override): array
    {
        foreach ($override as $key => $value) {
            $current = $base[$key] ?? null;
            if (
                is_array($value) && is_array($current)
                && !array_is_list($value) && !array_is_list($current)
            ) {
                $base[$key] = self::merge($current, $value);
            } else {
                $base[$key] = $value;
            }
        }

        return $base;
    }

    /** @return array<array-key, mixed> */
    private static function loadDirectory(string $directory): array
    {
        $entries = scandir($directory);
        if ($entries === false) {
            throw new ConfigException(sprintf('Cannot read the configuration directory "%s".', $directory));
        }

        $config = [];
        foreach ($entries as $entry) {
            $file = $directory . DIRECTORY_SEPARATOR . $entry;
            if (!str_ends_with($entry, '.php') || !is_file($file)) {
                continue;
            }

            $value = self::requireFile($file);
            if (!is_array($value)) {
                throw new ConfigException(sprintf(
                    'The configuration file "%s" must return an array; it returned %s.',
                    $file,
                    get_debug_type($value),
                ));
            }
            $config[substr($entry, 0, -4)] = $value;
        }

        return $config;
    }

    /** Static, so the included file sees no $this and only the $file variable. */
    private static function requireFile(string $file): mixed
    {
        return require $file;
    }
}

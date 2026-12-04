<?php

declare(strict_types=1);

namespace ZiraPHP\ServiceProvider\Tests;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/** Gives each test its own directory, removed afterwards. */
trait TemporaryDirectory
{
    private string $directory = '';

    protected function makeDirectory(): string
    {
        $this->directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ziraphp-sp-' . bin2hex(random_bytes(6));
        mkdir($this->directory);

        return $this->directory;
    }

    protected function removeDirectory(): void
    {
        if ($this->directory === '' || !is_dir($this->directory)) {
            return;
        }

        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->directory, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );
        /** @var SplFileInfo $item */
        foreach ($items as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }
        rmdir($this->directory);
    }

    protected function putFile(string $relative, string $content): string
    {
        $path = $this->directory . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0777, true);
        }
        file_put_contents($path, $content);

        return $path;
    }

    /** @param array<array-key, mixed> $data */
    protected function putJson(string $relative, array $data): string
    {
        return $this->putFile($relative, (string) json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    /** @param array<array-key, mixed> $data */
    protected function putConfig(string $relative, array $data): string
    {
        return $this->putFile($relative, '<?php return ' . var_export($data, true) . ';');
    }
}

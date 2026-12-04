<?php

declare(strict_types=1);

namespace ZiraPHP\ServiceProvider\Tests\Fixtures;

use ZiraPHP\Interfaces\ApplicationInterface;
use ZiraPHP\Interfaces\Container\ContainerInterface;
use ZiraPHP\ServiceProvider\ServiceProvider;

/** Records each phase in a shared log so tests can check order. */
class RecordingProvider extends ServiceProvider
{
    /** @var list<string> */
    public static array $log = [];

    public function register(ContainerInterface $container): void
    {
        self::$log[] = static::class . ':register';
        $container->set(static::class . '.registered', true);
    }

    public function boot(ApplicationInterface $application): void
    {
        self::$log[] = static::class . ':boot';
    }
}

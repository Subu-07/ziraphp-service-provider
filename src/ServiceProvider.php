<?php

declare(strict_types=1);

namespace ZiraPHP\ServiceProvider;

use ZiraPHP\Interfaces\ApplicationInterface;
use ZiraPHP\Interfaces\Container\ContainerInterface;
use ZiraPHP\Interfaces\Container\ServiceProviderInterface;

/**
 * Convenience base class: override only the phase a provider needs.
 */
abstract class ServiceProvider implements ServiceProviderInterface
{
    public function register(ContainerInterface $container): void
    {
    }

    public function boot(ApplicationInterface $application): void
    {
    }
}

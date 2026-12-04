<?php

declare(strict_types=1);

namespace ZiraPHP\ServiceProvider\Exception;

use RuntimeException;

/** Composer metadata could not be read, or lists an invalid provider. */
final class DiscoveryException extends RuntimeException
{
}

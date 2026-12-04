<?php

declare(strict_types=1);

namespace ZiraPHP\ServiceProvider\Exception;

use RuntimeException;

/** A configuration file, value or key is invalid. */
final class ConfigException extends RuntimeException
{
}

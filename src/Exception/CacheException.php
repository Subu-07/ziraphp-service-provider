<?php

declare(strict_types=1);

namespace ZiraPHP\ServiceProvider\Exception;

use RuntimeException;

/** A cache file could not be written or removed, or holds an uncacheable value. */
final class CacheException extends RuntimeException
{
}

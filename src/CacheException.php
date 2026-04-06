<?php

declare(strict_types=1);

namespace Quill\Cache;

use Psr\SimpleCache\CacheException as PsrCacheException;

class CacheException extends \Exception implements PsrCacheException
{
}

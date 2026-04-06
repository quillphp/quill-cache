<?php

declare(strict_types=1);

namespace Quill\Cache;

use Quill\App;

class CacheServiceProvider
{
    /**
     * Register the cache system in the application.
     * @param App $app
     * @param array{driver: string, prefix?: string, url?: string, path?: string} $config
     */
    public static function register(App $app, array $config): void
    {
        $driver = $config['driver'] ?? 'array';
        $prefix = $config['prefix'] ?? 'quill:';

        $manager = new CacheManager($driver);

        // 1. Array Driver (always available)
        $manager->addDriver('array', new ArrayDriver());

        // 2. File Driver
        if (isset($config['path'])) {
            $manager->addDriver('file', new FileDriver($config['path']));
        }

        // 3. APCu Driver
        if (extension_loaded('apcu')) {
            $manager->addDriver('apcu', new ApcuDriver($prefix));
        }

        // 4. Redis Driver (if url provided)
        if (isset($config['url'])) {
            // Predis or Extension? Let's assume predis or extension for now.
            // Simplified implementation:
            if (extension_loaded('redis')) {
                $redis = new \Redis();
                $redis->connect($config['url']);
                $manager->addDriver('redis', new RedisDriver($redis, $prefix));
            }
        }

        // Bind to container
        $app->singleton(CacheManager::class, $manager);
    }
}

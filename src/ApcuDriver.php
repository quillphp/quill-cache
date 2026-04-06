<?php

declare(strict_types=1);

namespace Quill\Cache;

use Psr\SimpleCache\CacheInterface;

class ApcuDriver implements CacheInterface
{
    private string $prefix;

    public function __construct(string $prefix = 'quill:')
    {
        if (!extension_loaded('apcu')) {
            throw new CacheException('APCu extension is not loaded.');
        }
        $this->prefix = $prefix;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $success = false;
        $value = apcu_fetch($this->prefix . $key, $success);
        return $success ? $value : $default;
    }

    public function set(string $key, mixed $value, \DateInterval|int|null $ttl = null): bool
    {
        $ttlSeconds = $this->ttlToSeconds($ttl);
        return apcu_store($this->prefix . $key, $value, $ttlSeconds);
    }

    public function delete(string $key): bool
    {
        return apcu_delete($this->prefix . $key);
    }

    public function clear(): bool
    {
        return apcu_clear_cache();
    }

    public function getMultiple(iterable $keys, mixed $default = null): iterable
    {
        $result = [];
        foreach ($keys as $key) {
            $result[$key] = $this->get((string)$key, $default);
        }
        return $result;
    }

    public function setMultiple(iterable $values, \DateInterval|int|null $ttl = null): bool
    {
        foreach ($values as $key => $value) {
            $this->set((string)$key, $value, $ttl);
        }
        return true;
    }

    public function deleteMultiple(iterable $keys): bool
    {
        foreach ($keys as $key) {
            $this->delete((string)$key);
        }
        return true;
    }

    public function has(string $key): bool
    {
        return apcu_exists($this->prefix . $key);
    }

    private function ttlToSeconds(\DateInterval|int|null $ttl): int
    {
        if ($ttl === null) {
            return 0; // standard apcu 0 is forever
        }

        if ($ttl instanceof \DateInterval) {
            return (new \DateTimeImmutable())->add($ttl)->getTimestamp() - time();
        }

        return $ttl;
    }
}

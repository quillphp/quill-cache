<?php

declare(strict_types=1);

namespace Quill\Cache;

use Psr\SimpleCache\CacheInterface;

class RedisDriver implements CacheInterface
{
    private mixed $redis;
    private string $prefix;

    public function __construct(mixed $redis, string $prefix = 'quill:')
    {
        $this->redis = $redis;
        $this->prefix = $prefix;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $value = $this->redis->get($this->prefix . $key);
        if ($value === false || $value === null) {
            return $default;
        }

        return unserialize($value);
    }

    public function set(string $key, mixed $value, \DateInterval|int|null $ttl = null): bool
    {
        $ttlSeconds = $this->ttlToSeconds($ttl);
        $encoded = serialize($value);

        if ($ttlSeconds > 0) {
            return (bool)$this->redis->setex($this->prefix . $key, $ttlSeconds, $encoded);
        }

        return (bool)$this->redis->set($this->prefix . $key, $encoded);
    }

    public function delete(string $key): bool
    {
        return (bool)$this->redis->del($this->prefix . $key);
    }

    public function clear(): bool
    {
        $keys = $this->redis->keys($this->prefix . '*');
        if (!empty($keys)) {
            return (bool)$this->redis->del($keys);
        }
        return true;
    }

    public function getMultiple(iterable $keys, mixed $default = null): iterable
    {
        $prefixedKeys = [];
        $originalKeys = [];
        foreach ($keys as $key) {
            $prefixedKeys[] = $this->prefix . $key;
            $originalKeys[] = $key;
        }

        if (empty($prefixedKeys)) {
            return [];
        }

        $values = $this->redis->mget($prefixedKeys);
        $result = [];
        foreach ($originalKeys as $index => $key) {
            $value = $values[$index] ?? null;
            $result[$key] = ($value !== false && $value !== null) ? unserialize($value) : $default;
        }

        return $result;
    }

    public function setMultiple(iterable $values, \DateInterval|int|null $ttl = null): bool
    {
        $pipeline = $this->redis->pipeline();
        foreach ($values as $key => $value) {
            $this->set((string)$key, $value, $ttl);
        }
        return true; // Simple implementation for now
    }

    public function deleteMultiple(iterable $keys): bool
    {
        $prefixedKeys = [];
        foreach ($keys as $key) {
            $prefixedKeys[] = $this->prefix . $key;
        }

        if (!empty($prefixedKeys)) {
            $this->redis->del($prefixedKeys);
        }

        return true;
    }

    public function has(string $key): bool
    {
        return (bool)$this->redis->exists($this->prefix . $key);
    }

    private function ttlToSeconds(\DateInterval|int|null $ttl): int
    {
        if ($ttl === null) {
            return 0;
        }

        if ($ttl instanceof \DateInterval) {
            return (new \DateTimeImmutable())->add($ttl)->getTimestamp() - time();
        }

        return $ttl;
    }
}

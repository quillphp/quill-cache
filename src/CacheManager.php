<?php

declare(strict_types=1);

namespace Quill\Cache;

use Psr\SimpleCache\CacheInterface;

class CacheManager
{
    /** @var array<string, CacheInterface> */
    private array $drivers = [];
    private string $default;

    public function __construct(string $default = 'array')
    {
        $this->default = $default;
    }

    public function addDriver(string $name, CacheInterface $driver): self
    {
        $this->drivers[$name] = $driver;
        return $this;
    }

    public function driver(?string $name = null): CacheInterface
    {
        $name ??= $this->default;
        if (!isset($this->drivers[$name])) {
            throw new CacheException("Cache driver '{$name}' not registered.");
        }
        return $this->drivers[$name];
    }

    public function setDefault(string $name): self
    {
        $this->default = $name;
        return $this;
    }

    // Proxy methods to default driver for ease of use
    public function get(string $key, mixed $default = null): mixed { return $this->driver()->get($key, $default); }
    public function set(string $key, mixed $value, \DateInterval|int|null $ttl = null): bool { return $this->driver()->set($key, $value, $ttl); }
    public function delete(string $key): bool { return $this->driver()->delete($key); }
    public function clear(): bool { return $this->driver()->clear(); }
    public function has(string $key): bool { return $this->driver()->has($key); }
}

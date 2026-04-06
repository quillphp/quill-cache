<?php

declare(strict_types=1);

namespace Quill\Cache\Tests;

use PHPUnit\Framework\TestCase;
use Quill\Cache\ArrayDriver;
use Quill\Cache\FileDriver;
use Psr\SimpleCache\CacheInterface;

class CacheTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/quill_cache_test_' . uniqid();
    }

    protected function tearDown(): void
    {
        if (is_dir($this->tempDir)) {
            $files = glob($this->tempDir . '/*');
            foreach ($files as $file) {
                unlink($file);
            }
            rmdir($this->tempDir);
        }
    }

    /**
     * @dataProvider driverProvider
     */
    public function test_it_handles_basic_crud(CacheInterface $driver): void
    {
        $driver->set('foo', 'bar');
        $this->assertEquals('bar', $driver->get('foo'));
        $this->assertTrue($driver->has('foo'));

        $driver->delete('foo');
        $this->assertNull($driver->get('foo'));
        $this->assertFalse($driver->has('foo'));
    }

    /**
     * @dataProvider driverProvider
     */
    public function test_it_handles_multiple_operations(CacheInterface $driver): void
    {
        $driver->setMultiple(['a' => 1, 'b' => 2]);
        $this->assertEquals(['a' => 1, 'b' => 2], $driver->getMultiple(['a', 'b']));

        $driver->deleteMultiple(['a', 'b']);
        $this->assertNull($driver->get('a'));
        $this->assertNull($driver->get('b'));
    }

    /**
     * @dataProvider driverProvider
     */
    public function test_it_handles_ttl(CacheInterface $driver): void
    {
        $driver->set('expiring', 'value', 1); // 1 second
        $this->assertEquals('value', $driver->get('expiring'));
        
        sleep(2);
        
        $this->assertNull($driver->get('expiring'));
        $this->assertFalse($driver->has('expiring'));
    }

    /**
     * @dataProvider driverProvider
     */
    public function test_it_handles_clear(CacheInterface $driver): void
    {
        $driver->set('a', 1);
        $driver->set('b', 2);
        $driver->clear();
        
        $this->assertNull($driver->get('a'));
        $this->assertNull($driver->get('b'));
    }

    public static function driverProvider(): array
    {
        $tempDir = sys_get_temp_dir() . '/quill_cache_test_provider';
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0777, true);
        }
        
        return [
            'Array Driver' => [new ArrayDriver()],
            'File Driver'  => [new FileDriver($tempDir)],
        ];
    }
}

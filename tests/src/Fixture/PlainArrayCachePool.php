<?php

declare(strict_types=1);

/**
 * Derafu: Cache - Consistent PSR-6/PSR-16 Cache Wiring Across Derafu Packages.
 *
 * Copyright (c) 2026 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\TestsCache\Fixture;

use Psr\Cache\CacheItemInterface;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

/**
 * Exposes a real Symfony cache through PSR-6 alone, as a consumer's decorator
 * can do. Item storage and expiration remain the real adapter's behavior.
 */
final class PlainArrayCachePool implements CacheItemPoolInterface
{
    public function __construct(private readonly ArrayAdapter $storage)
    {
    }

    public function getItem(string $key): CacheItemInterface
    {
        return $this->storage->getItem($key);
    }

    /** @return iterable<CacheItemInterface> */
    public function getItems(array $keys = []): iterable
    {
        return $this->storage->getItems($keys);
    }

    public function hasItem(string $key): bool
    {
        return $this->storage->hasItem($key);
    }

    public function clear(): bool
    {
        return $this->storage->clear();
    }

    public function deleteItem(string $key): bool
    {
        return $this->storage->deleteItem($key);
    }

    public function deleteItems(array $keys): bool
    {
        return $this->storage->deleteItems($keys);
    }

    public function save(CacheItemInterface $item): bool
    {
        return $this->storage->save($item);
    }

    public function saveDeferred(CacheItemInterface $item): bool
    {
        return $this->storage->saveDeferred($item);
    }

    public function commit(): bool
    {
        return $this->storage->commit();
    }
}

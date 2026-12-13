<?php

declare(strict_types=1);

/**
 * Derafu: Cache - Consistent PSR-6/PSR-16 Cache Wiring Across Derafu Packages.
 *
 * Copyright (c) 2026 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\TestsCache;

use Derafu\Cache\Memoizer;
use Derafu\TestsCache\Fixture\PlainArrayCachePool;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Contracts\Cache\ItemInterface;

#[CoversClass(Memoizer::class)]
final class MemoizerExpiryTest extends TestCase
{
    public function testPlainPsr6PoolStoresTheValueWithTheRequestedExpiry(): void
    {
        $storage = new ArrayAdapter();
        $pool = new PlainArrayCachePool($storage);
        $memoizer = new Memoizer();
        $calls = 0;
        $compute = static function () use (&$calls): string {
            $calls++;

            return 'computed';
        };
        $before = microtime(true);
        $this->assertSame('computed', $memoizer->remember($pool, 'entry', $compute, ttl: 60));
        $after = microtime(true);
        $this->assertSame('computed', $memoizer->remember(
            $pool,
            'entry',
            static function (): never {
                self::fail('A valid cached value must not be recomputed.');
            },
            ttl: 60
        ));
        $this->assertSame(1, $calls);

        $item = $storage->getItem('entry');
        $this->assertTrue($item->isHit());
        $this->assertInstanceOf(ItemInterface::class, $item);
        $metadata = $item->getMetadata();
        $this->assertArrayHasKey(ItemInterface::METADATA_EXPIRY, $metadata);
        $this->assertGreaterThanOrEqual($before + 60, $metadata[ItemInterface::METADATA_EXPIRY]);
        $this->assertLessThanOrEqual($after + 60, $metadata[ItemInterface::METADATA_EXPIRY]);
    }

    public function testExpiredPlainPsr6EntriesAreRecomputedWithoutWaiting(): void
    {
        $pool = new PlainArrayCachePool(new ArrayAdapter());
        $memoizer = new Memoizer();
        $calls = 0;
        $compute = static function () use (&$calls): int {
            return ++$calls;
        };

        $this->assertSame(1, $memoizer->remember($pool, 'entry', $compute, ttl: -1));
        $this->assertFalse($pool->hasItem('entry'));
        $this->assertSame(2, $memoizer->remember($pool, 'entry', $compute, ttl: -1));
        $this->assertSame(2, $calls);
    }
}

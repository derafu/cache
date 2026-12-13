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
use Symfony\Component\Cache\Adapter\NullAdapter;
use Symfony\Contracts\Cache\ItemInterface;

#[CoversClass(Memoizer::class)]
class MemoizerTest extends TestCase
{
    private Memoizer $memoizer;

    protected function setUp(): void
    {
        $this->memoizer = new Memoizer();
    }

    public function testComputesAndReturnsTheValueOnAMiss(): void
    {
        $value = $this->memoizer->remember(
            new ArrayAdapter(),
            'example_key',
            fn () => 'computed',
        );

        $this->assertSame('computed', $value);
    }

    public function testComputesOnlyOnceAcrossSeveralCallsWithASymfonyAdapter(): void
    {
        $cache = new ArrayAdapter();
        $calls = 0;
        $compute = function () use (&$calls) {
            $calls++;

            return 'computed';
        };

        $this->memoizer->remember($cache, 'example_key', $compute);
        $this->memoizer->remember($cache, 'example_key', $compute);
        $this->memoizer->remember($cache, 'example_key', $compute);

        $this->assertSame(1, $calls);
    }

    public function testComputesOnlyOnceWithAPlainPsr6PoolNotImplementingSymfonysContract(): void
    {
        $cache = new PlainArrayCachePool(new ArrayAdapter());
        $calls = 0;
        $compute = function () use (&$calls) {
            $calls++;

            return 'computed';
        };

        $this->memoizer->remember($cache, 'example_key', $compute);
        $this->memoizer->remember($cache, 'example_key', $compute);

        $this->assertSame(1, $calls);
    }

    public function testAlwaysRecomputesWithANullAdapter(): void
    {
        // The "disable caching" pattern: no bool flag anywhere, just a
        // different pool. remember() doesn't know or care that this one
        // never actually caches anything.
        $cache = new NullAdapter();
        $calls = 0;
        $compute = function () use (&$calls) {
            $calls++;

            return 'computed';
        };

        $this->memoizer->remember($cache, 'example_key', $compute);
        $this->memoizer->remember($cache, 'example_key', $compute);

        $this->assertSame(2, $calls);
    }

    public function testTtlIsAppliedToTheStoredItem(): void
    {
        $cache = new ArrayAdapter();

        $before = microtime(true);
        $this->memoizer->remember($cache, 'example_key', fn () => 'computed', ttl: 60);
        $after = microtime(true);

        $item = $cache->getItem('example_key');
        $this->assertTrue($item->isHit());
        $this->assertSame('computed', $item->get());
        $this->assertInstanceOf(ItemInterface::class, $item);
        $expiry = $item->getMetadata()[ItemInterface::METADATA_EXPIRY] ?? null;
        $this->assertIsFloat($expiry);
        $this->assertGreaterThanOrEqual($before + 60, $expiry);
        $this->assertLessThanOrEqual($after + 60, $expiry);
    }

    public function testWithoutATtlTheItemDoesNotExpire(): void
    {
        $cache = new ArrayAdapter();

        $this->memoizer->remember($cache, 'example_key', fn () => 'computed');

        $item = $cache->getItem('example_key');
        $this->assertInstanceOf(ItemInterface::class, $item);
        $this->assertArrayNotHasKey(ItemInterface::METADATA_EXPIRY, $item->getMetadata());
    }
}

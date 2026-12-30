<?php

declare(strict_types=1);

namespace Aksoyih\RandomProfile\Tests\Cache;

use Aksoyih\RandomProfile\Cache\ProfileCache;
use PHPUnit\Framework\TestCase;

final class ProfileCacheTest extends TestCase
{
    public function testEvictionPreservesNumericKeys(): void
    {
        $cache = new ProfileCache(2);
        $cache->add('12345678901', ['name' => 'A']);
        $cache->add('12345678902', ['name' => 'B']);
        $cache->add('12345678903', ['name' => 'C']);

        self::assertNull($cache->get('12345678901'));
        self::assertSame(['name' => 'B'], $cache->get('12345678902'));
        self::assertSame(['name' => 'C'], $cache->get('12345678903'));
    }

    public function testDeferredEntriesAreCompletedOnlyOnceWhenRead(): void
    {
        $cache = new ProfileCache(1);
        $calls = 0;
        $complete = static function () use (&$calls): array {
            return ['calls' => ++$calls];
        };

        $cache->addDeferred('12345678901', $complete);
        $cache->addDeferred('12345678902', $complete);
        self::assertSame(0, $calls);
        self::assertNull($cache->get('12345678901'));
        self::assertSame(['calls' => 1], $cache->get('12345678902'));
        self::assertSame(['calls' => 1], $cache->get('12345678902'));
    }
}

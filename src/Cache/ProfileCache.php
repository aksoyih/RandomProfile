<?php

declare(strict_types=1);

namespace Aksoyih\RandomProfile\Cache;

use Closure;

final class ProfileCache
{
    /** @var array<array<string, mixed>|Closure(): array<string, mixed>> */
    private array $cache = [];
    private int $maxSize;

    public function __construct(int $maxSize = 1000)
    {
        $this->maxSize = $maxSize;
    }

    /**
     * @param array<string, mixed> $profile
     */
    public function add(string $tckn, array $profile): void
    {
        $this->store($tckn, $profile);
    }

    /**
     * @internal
     * @param Closure(): array<string, mixed> $complete
     */
    public function addDeferred(string $tckn, Closure $complete): void
    {
        $this->store($tckn, $complete);
    }

    /** @param array<string, mixed>|Closure(): array<string, mixed> $profile */
    private function store(string $tckn, array|Closure $profile): void
    {
        if ($this->maxSize <= 0) {
            return;
        }

        if (!isset($this->cache[$tckn]) && count($this->cache) >= $this->maxSize) {
            unset($this->cache[array_key_first($this->cache)]);
        }
        $this->cache[$tckn] = $profile;
    }

    public function get(string $tckn): ?array
    {
        $entry = $this->cache[$tckn] ?? null;
        if ($entry instanceof Closure) {
            return $this->cache[$tckn] = $entry();
        }

        return $entry;
    }

    public function clear(): void
    {
        $this->cache = [];
    }

    /** @return list<string> */
    public function __sleep(): array
    {
        // Keep the existing serialized format, which contains only complete profiles.
        foreach (array_keys($this->cache) as $tckn) {
            $this->get((string) $tckn);
        }

        return ['cache', 'maxSize'];
    }
}

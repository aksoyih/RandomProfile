<?php

declare(strict_types=1);

namespace Aksoyih\RandomProfile\Generator;

use Aksoyih\RandomProfile\Cache\ProfileCache;

final class GeneratorPool
{
    private ProfileCache $cache;
    private ?ProfileGenerator $generator = null;

    public function __construct(
        private readonly int $poolSize = 4,
        ?ProfileCache $cache = null,
        ?ProfileGenerator $generator = null,
    ) {
        $this->cache = $cache ?? new ProfileCache();
        $this->generator = $generator;
    }

    /**
     * @param array<string> $fields
     * @return list<array<string, mixed>>
     */
    public function generateBulk(int $count, array $fields = [], ?string $gender = null, bool $cacheProfiles = true): array
    {
        $this->generator ??= new ProfileGenerator();
        $generator = new DynamicProfileGenerator(array_values($fields), $this->cache, $this->generator);

        return $generator->generateMultiple($count, $gender, $cacheProfiles);
    }

    /**
     * @param array<string> $fields
     * @return list<array<string, mixed>>
     */
    public function generateParallel(int $count, array $fields = [], ?string $gender = null, ?int $workers = null): array
    {
        return ParallelProfileGenerator::generate($count, array_values($fields), $gender, $workers ?? $this->poolSize);
    }

    public function getCache(): ProfileCache
    {
        return $this->cache;
    }

    /** @param array<string, mixed> $data */
    public function __unserialize(array $data): void
    {
        $prefix = "\0" . self::class . "\0";
        $this->poolSize = $data[$prefix . 'poolSize'];
        $this->cache = $data[$prefix . 'cache'];
        $this->generator = $data[$prefix . 'generator'] ?? null;
    }
}

<?php

declare(strict_types=1);

namespace Aksoyih\RandomProfile\Factory;

use Aksoyih\RandomProfile\Cache\ProfileCache;
use Aksoyih\RandomProfile\Generator\DynamicProfileGenerator;
use Aksoyih\RandomProfile\Generator\GeneratorPool;
use Aksoyih\RandomProfile\Generator\ProfileGenerator;
use Generator;
use InvalidArgumentException;

final class RandomProfileFactory
{
    private ProfileGenerator $generator;
    private GeneratorPool $pool;
    private ProfileCache $cache;
    private int $batchThreshold;

    public function __construct(int $poolSize = 4, int $batchThreshold = 10)
    {
        $this->cache = new ProfileCache();
        $this->generator = new ProfileGenerator();
        $this->pool = new GeneratorPool($poolSize, $this->cache, $this->generator);
        $this->batchThreshold = $batchThreshold;
    }

    /**
     * Generate a single random profile
     *
     * @param array<string> $fields Optional specific fields to include
     * @param ?string $gender Optional specific gender (male/female)
     * @return array<string, mixed>
     */
    public function generate(array $fields = [], ?string $gender = null): array
    {
        if (empty($fields)) {
            return $this->generator->generate($gender)->jsonSerialize();
        }

        $dynamicGenerator = new DynamicProfileGenerator(array_values($fields), $this->cache, $this->generator);
        return $dynamicGenerator->generate($gender);
    }

    /**
     * Generate multiple random profiles optimally
     *
     * @param int $count Number of profiles to generate
     * @param array<string> $fields Optional specific fields to include
     * @param ?string $gender Optional specific gender (male/female)
     * @param bool $usePool Whether to route larger batches through the generator pool
     * @param bool $cacheProfiles Whether to make full profiles available from the cache
     * @return array<int, array<string, mixed>>
     */
    public function generateMultiple(
        int $count,
        array $fields = [],
        ?string $gender = null,
        bool $usePool = true,
        bool $cacheProfiles = true,
    ): array {
        if ($usePool && $count > $this->batchThreshold) {
            return $this->pool->generateBulk($count, $fields, $gender, $cacheProfiles);
        }

        return iterator_to_array($this->generateStream($count, $fields, $gender, $cacheProfiles), false);
    }

    /**
     * @param array<string> $fields
     * @return Generator<int, array<string, mixed>>
     */
    public function generateStream(int $count, array $fields = [], ?string $gender = null, bool $cacheProfiles = false): Generator
    {
        $generator = new DynamicProfileGenerator(array_values($fields), $this->cache, $this->generator);

        yield from $generator->generateStream($count, $gender, $cacheProfiles);
    }

    /**
     * @param array<string> $fields
     * @return Generator<int, list<array<string, mixed>>>
     */
    public function generateChunks(
        int $count,
        int $chunkSize,
        array $fields = [],
        ?string $gender = null,
        bool $cacheProfiles = false,
    ): Generator {
        if ($chunkSize < 1) {
            throw new InvalidArgumentException('Chunk size must be at least one.');
        }

        $chunk = [];
        foreach ($this->generateStream($count, $fields, $gender, $cacheProfiles) as $profile) {
            $chunk[] = $profile;
            if (count($chunk) === $chunkSize) {
                yield $chunk;
                $chunk = [];
            }
        }
        if ($chunk !== []) {
            yield $chunk;
        }
    }

    /**
     * @param array<string> $fields
     * @return list<array<string, mixed>>
     */
    public function generateParallel(int $count, array $fields = [], ?string $gender = null, ?int $workers = null): array
    {
        return $this->pool->generateParallel($count, $fields, $gender, $workers);
    }

    /**
     * Get the current cache instance
     */
    public function getCache(): ProfileCache
    {
        return $this->cache;
    }

    /**
     * Clear all cached profiles.
     */
    public function clearCache(): void
    {
        $this->cache->clear();
    }

    /**
     * Configure the batch threshold for pool usage
     */
    public function setBatchThreshold(int $threshold): void
    {
        $this->batchThreshold = $threshold;
    }
}

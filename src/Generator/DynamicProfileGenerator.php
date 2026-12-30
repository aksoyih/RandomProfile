<?php

declare(strict_types=1);

namespace Aksoyih\RandomProfile\Generator;

use Aksoyih\RandomProfile\Cache\ProfileCache;
use Aksoyih\RandomProfile\Validator\TcknValidator;
use Closure;
use Generator;

final class DynamicProfileGenerator implements GeneratorInterface
{
    private const DEFAULT_FIELDS = [
        'gender', 'name', 'surname', 'tckn', 'birthdate', 'age', 'email', 'phone', 'address', 'bankAccount', 'job',
    ];

    private ProfileGenerator $baseGenerator;
    private ProfileCache $cache;
    /** @var array<string> */
    private array $includedFields;
    /** @var list<string>|null */
    private ?array $selectedFields = null;

    /** @param array<string> $includedFields */
    public function __construct(
        array $includedFields = [],
        ?ProfileCache $cache = null,
        ?ProfileGenerator $baseGenerator = null,
    ) {
        $this->baseGenerator = $baseGenerator ?? new ProfileGenerator();
        $this->cache = $cache ?? new ProfileCache();
        $this->includedFields = $includedFields ?: self::DEFAULT_FIELDS;
    }

    /** @return array<string, mixed> */
    public function generate(?string $gender = null): array
    {
        return $this->generateSelected($gender, new ProfileDates(), true);
    }

    /** @return list<array<string, mixed>> */
    public function generateMultiple(int $count, ?string $gender = null, bool $cacheProfiles = true): array
    {
        return iterator_to_array($this->generateStream($count, $gender, $cacheProfiles), false);
    }

    /** @return Generator<int, array<string, mixed>> */
    public function generateStream(int $count, ?string $gender = null, bool $cacheProfiles = false): Generator
    {
        $dates = new ProfileDates();
        for ($i = 0; $i < $count; ++$i) {
            yield $this->generateSelected($gender, $dates, $cacheProfiles);
        }
    }

    /** @return array<string, mixed> */
    private function generateSelected(?string $gender, ProfileDates $dates, bool $cacheProfiles): array
    {
        $generateField = $this->baseGenerator->prepareFields($gender, $dates);
        $tckn = $cacheProfiles ? TcknValidator::generate() : null;
        $profile = [];
        $this->selectedFields ??= array_values(array_intersect(array_unique($this->includedFields), ProfileGenerator::FIELDS));

        foreach ($this->selectedFields as $field) {
            $value = $field === 'tckn' && $tckn !== null ? $tckn : $generateField($field);
            if ($value !== null) {
                $profile[$field] = $value;
            }
        }

        if ($tckn !== null) {
            $this->cache->addDeferred($tckn, self::completeProfile($profile + ['tckn' => $tckn], $generateField));
        }

        return $profile;
    }

    /**
     * @param array<string, mixed> $selected
     * @param Closure(string): mixed $generateField
     * @return Closure(): array<string, mixed>
     */
    private static function completeProfile(array $selected, Closure $generateField): Closure
    {
        return static function () use ($selected, $generateField): array {
            $profile = [];
            foreach (ProfileGenerator::FIELDS as $field) {
                $profile[$field] = $selected[$field] ?? $generateField($field);
            }

            return $profile;
        };
    }

    /** @return array<string> */
    public function getIncludedFields(): array
    {
        return $this->includedFields;
    }

    public function getCache(): ProfileCache
    {
        return $this->cache;
    }

    /** @deprecated The generator no longer keeps a local cache. */
    public function clearLocalCache(): void
    {
    }

    /** @param array<string, mixed> $data */
    public function __unserialize(array $data): void
    {
        $prefix = "\0" . self::class . "\0";
        $this->baseGenerator = $data[$prefix . 'baseGenerator'];
        $this->cache = $data[$prefix . 'cache'];
        $this->includedFields = $data[$prefix . 'includedFields'];
    }
}

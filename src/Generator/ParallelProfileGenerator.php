<?php

declare(strict_types=1);

namespace Aksoyih\RandomProfile\Generator;

use Aksoyih\RandomProfile\Data\AddressInfo;
use Aksoyih\RandomProfile\Data\Coordinates;
use Aksoyih\RandomProfile\Data\PhoneInfo;
use Aksoyih\RandomProfile\Enum\Gender;
use Composer\Autoload\ClassLoader;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process;

/** @internal */
final class ParallelProfileGenerator
{
    /**
     * @param list<string> $fields
     * @return list<array<string, mixed>>
     */
    public static function generate(int $count, array $fields, ?string $gender, int $workers): array
    {
        if ($workers < 1) {
            throw new InvalidArgumentException('Worker count must be at least one.');
        }
        if ($count <= 0) {
            return [];
        }
        if ($gender !== null) {
            Gender::from($gender);
        }

        $workers = min($workers, $count);
        if ($workers === 1) {
            return (new DynamicProfileGenerator($fields))->generateMultiple($count, $gender, false);
        }
        if (PHP_SAPI !== 'cli' || !function_exists('proc_open')) {
            throw new RuntimeException('Parallel generation requires PHP CLI with proc_open enabled.');
        }

        $autoload = self::autoloadPath();
        $profilesPerWorker = intdiv($count, $workers);
        $remainder = $count % $workers;
        $processes = [];
        $profiles = [];

        try {
            for ($i = 0; $i < $workers; ++$i) {
                $input = json_encode([
                    'count' => $profilesPerWorker + (int) ($i < $remainder),
                    'fields' => $fields,
                    'gender' => $gender,
                    'timezone' => date_default_timezone_get(),
                ], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
                $process = new Process([PHP_BINARY, __DIR__ . '/profile-worker.php', $autoload], input: $input, timeout: null);
                $processes[] = $process;
                $process->start();
            }

            foreach ($processes as $index => $process) {
                $process->wait();
                if (!$process->isSuccessful()) {
                    throw new ProcessFailedException($process);
                }

                // Family fields contain value objects that a JSON round trip would flatten.
                $rows = unserialize($process->getOutput(), ['allowed_classes' => [AddressInfo::class, Coordinates::class, PhoneInfo::class]]);
                if (!is_array($rows) || !array_is_list($rows)) {
                    throw new RuntimeException('Profile worker returned invalid output.');
                }
                foreach ($rows as $profile) {
                    $profiles[] = $profile;
                }
                unset($processes[$index]);
            }
        } finally {
            foreach ($processes as $process) {
                $process->stop(0);
            }
        }

        return $profiles;
    }

    private static function autoloadPath(): string
    {
        foreach (ClassLoader::getRegisteredLoaders() as $directory => $loader) {
            $file = $loader->findFile(self::class);
            if ($file !== false && realpath($file) === __FILE__) {
                return $directory . '/autoload.php';
            }
        }

        throw new RuntimeException('Could not locate the Composer autoloader for profile workers.');
    }
}

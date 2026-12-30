<?php

declare(strict_types=1);

namespace Aksoyih\RandomProfile\Generator;

use DateTimeImmutable;
use Faker\Generator;

/** @internal */
final class ProfileDates
{
    /** @var array{int, int}|null */
    private ?array $adultRange = null;
    /** @var array{int, int}|null */
    private ?array $childRange = null;

    public function __construct(private readonly DateTimeImmutable $now = new DateTimeImmutable())
    {
    }

    public function adultBirthdate(Generator $faker): DateTimeImmutable
    {
        $this->adultRange ??= $this->range('-80 years', '-18 years');

        return $this->birthdate($faker, $this->adultRange);
    }

    public function childBirthdate(Generator $faker): DateTimeImmutable
    {
        $this->childRange ??= $this->range('-30 years', '-1 year');

        return $this->birthdate($faker, $this->childRange);
    }

    public function age(DateTimeImmutable $birthdate): int
    {
        return (int) $birthdate->diff($this->now)->y;
    }

    /** @return array{int, int} */
    private function range(string $start, string $end): array
    {
        return [$this->now->modify($start)->getTimestamp(), $this->now->modify($end)->getTimestamp()];
    }

    /** @param array{int, int} $range */
    private function birthdate(Generator $faker, array $range): DateTimeImmutable
    {
        return DateTimeImmutable::createFromMutable($faker->dateTimeBetween(...$range))->setTime(0, 0);
    }
}

<?php

declare(strict_types=1);

namespace Aksoyih\RandomProfile\Tests\Generator;

use Aksoyih\RandomProfile\Generator\ProfileDates;
use DateTimeImmutable;
use Faker\Factory;
use PHPUnit\Framework\TestCase;

final class ProfileDatesTest extends TestCase
{
    public function testBirthdateBoundsIncludeDatesBeforeTheUnixEpoch(): void
    {
        $dates = new ProfileDates(new DateTimeImmutable('2026-12-30 12:00:00'));
        $faker = Factory::create('tr_TR');
        $faker->seed(830);
        $adults = [];
        $children = [];

        try {
            for ($i = 0; $i < 100; ++$i) {
                $adults[] = $dates->adultBirthdate($faker)->format('Y-m-d');
                $children[] = $dates->childBirthdate($faker)->format('Y-m-d');
            }
        } finally {
            $faker->seed();
        }

        self::assertGreaterThanOrEqual('1946-12-30', min($adults));
        self::assertLessThan('1956-12-30', min($adults));
        self::assertLessThanOrEqual('2008-12-30', max($adults));
        self::assertGreaterThanOrEqual('1996-12-30', min($children));
        self::assertLessThanOrEqual('2025-12-30', max($children));
    }
}

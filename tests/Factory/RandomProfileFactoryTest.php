<?php

declare(strict_types=1);

namespace Aksoyih\RandomProfile\Tests\Factory;

use Aksoyih\RandomProfile\Factory\RandomProfileFactory;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class RandomProfileFactoryTest extends TestCase
{
    private RandomProfileFactory $factory;

    protected function setUp(): void
    {
        $this->factory = new RandomProfileFactory();
    }

    public function testGenerateSingleProfile(): void
    {
        $profile = $this->factory->generate();

        $this->assertIsArray($profile);
        $this->assertArrayHasKey('name', $profile);
        $this->assertArrayHasKey('surname', $profile);
        $this->assertArrayHasKey('tckn', $profile);
    }

    public function testGenerateWithSpecificGender(): void
    {
        $maleProfile = $this->factory->generate([], 'male');
        $femaleProfile = $this->factory->generate([], 'female');

        $this->assertEquals('male', $maleProfile['gender']);
        $this->assertEquals('female', $femaleProfile['gender']);
    }

    public function testGenerateMultipleProfiles(): void
    {
        $count = 5;
        $profiles = $this->factory->generateMultiple($count);

        $this->assertCount($count, $profiles);
        $this->assertIsArray($profiles[0]);

        // Ensure profiles are unique
        $tckns = array_column($profiles, 'tckn');
        $uniqueTckns = array_unique($tckns);
        $this->assertCount($count, $uniqueTckns);
    }

    public function testGenerateMultipleProfilesWithGender(): void
    {
        $count = 5;
        $maleProfiles = $this->factory->generateMultiple($count, [], 'male');
        $femaleProfiles = $this->factory->generateMultiple($count, [], 'female');

        $this->assertCount($count, $maleProfiles);
        $this->assertCount($count, $femaleProfiles);

        foreach ($maleProfiles as $profile) {
            $this->assertEquals('male', $profile['gender']);
        }

        foreach ($femaleProfiles as $profile) {
            $this->assertEquals('female', $profile['gender']);
        }
    }

    public function testGeneratedProfileMatchesSchema(): void
    {
        $profile = $this->factory->generate();

        // Test required top-level fields
        $requiredFields = [
            'gender', 'name', 'surname', 'tckn', 'serialNumber',
            'birthdate', 'age', 'email', 'phone', 'address',
            'bankAccount', 'loginCredentials', 'images',
        ];

        foreach ($requiredFields as $field) {
            $this->assertArrayHasKey($field, $profile);
        }

        // Test nested structures after serialization
        $phone = $profile['phone'];
        $this->assertIsArray($phone);
        $this->assertArrayHasKey('number', $phone);
        $this->assertArrayHasKey('device', $phone);
        $this->assertArrayHasKey('device_operation_system', $phone);

        $address = $profile['address'];
        $this->assertIsArray($address);
        $this->assertArrayHasKey('city', $address);
        $this->assertArrayHasKey('coordinates', $address);
    }

    public function testSelectiveGenerationCanSkipCaching(): void
    {
        $profiles = $this->factory->generateMultiple(12, ['age', 'birthdate', 'tckn', 'missing', 'gender', 'age'], 'female', cacheProfiles: false);

        $this->assertCount(12, $profiles);
        foreach ($profiles as $profile) {
            $this->assertSame(['age', 'birthdate', 'tckn', 'gender'], array_keys($profile));
            $this->assertSame('female', $profile['gender']);
            $this->assertSame((new DateTimeImmutable($profile['birthdate']))->diff(new DateTimeImmutable())->y, $profile['age']);
            $this->assertNull($this->factory->getCache()->get($profile['tckn']));
        }
    }

    public function testFactoryCacheCanCompleteAPooledProfile(): void
    {
        [$profile] = $this->factory->generateMultiple(11, ['name', 'tckn', 'age'], 'female');
        $cached = $this->factory->getCache()->get($profile['tckn']);

        $this->assertNotNull($cached);
        foreach ($profile as $field => $value) {
            $this->assertSame($value, $cached[$field]);
        }
        $this->assertSame('female', $cached['gender']);
        $credentials = $cached['loginCredentials'];
        $this->assertTrue(password_verify($credentials['password'] . $credentials['salt'], $credentials['hash']));
        $this->assertSame($cached, $this->factory->getCache()->get($profile['tckn']));

        $this->factory->clearCache();
        $this->assertNull($this->factory->getCache()->get($profile['tckn']));
    }

    public function testStreamAndChunks(): void
    {
        $stream = $this->factory->generateStream(3, ['tckn'], 'male');
        $this->assertCount(3, iterator_to_array($stream));
        $this->assertSame([], iterator_to_array($this->factory->generateStream(0)));
        $chunks = iterator_to_array($this->factory->generateChunks(5, 2, ['gender'], 'male'));
        $this->assertSame([2, 2, 1], array_map('count', $chunks));
        $this->assertSame(array_fill(0, 5, ['gender' => 'male']), array_merge(...$chunks));
    }

    public function testParallelGenerationKeepsAllRowsAndRequestedFields(): void
    {
        if (!function_exists('proc_open')) {
            $this->markTestSkipped('Multiple profile workers require proc_open.');
        }
        $profiles = $this->factory->generateParallel(5, ['gender'], 'female', workers: 2);

        $this->assertSame(array_fill(0, 5, ['gender' => 'female']), $profiles);
    }

    public function testParallelCredentialsAreUsableAndNotCached(): void
    {
        if (!function_exists('proc_open')) {
            $this->markTestSkipped('Multiple profile workers require proc_open.');
        }
        $profiles = $this->factory->generateParallel(2, ['tckn', 'loginCredentials'], workers: 2);

        $this->assertCount(2, $profiles);
        foreach ($profiles as $profile) {
            $credentials = $profile['loginCredentials'];
            $this->assertTrue(password_verify($credentials['password'] . $credentials['salt'], $credentials['hash']));
            $this->assertNull($this->factory->getCache()->get($profile['tckn']));
        }
    }

    public function testOneWorkerCanGenerateWithoutStartingAProcess(): void
    {
        $this->assertSame(
            array_fill(0, 3, ['gender' => 'male']),
            $this->factory->generateParallel(3, ['gender'], 'male', workers: 1),
        );
    }

    public function testInvalidChunkSizeIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        iterator_to_array($this->factory->generateChunks(5, 0));
    }

    public function testFactoryWithCachedProfilesCanBeSerialized(): void
    {
        [$profile] = $this->factory->generateMultiple(1, ['tckn', 'name'], 'female');

        $restored = unserialize(serialize($this->factory));

        $this->assertInstanceOf(RandomProfileFactory::class, $restored);
        $cached = $restored->getCache()->get($profile['tckn']);
        $this->assertNotNull($cached);
        $this->assertSame($profile['name'], $cached['name']);
        $this->assertSame('female', $cached['gender']);
    }
}

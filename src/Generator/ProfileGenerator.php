<?php

declare(strict_types=1);

namespace Aksoyih\RandomProfile\Generator;

use Aksoyih\RandomProfile\Data\Profile;
use Aksoyih\RandomProfile\Enum\Gender;
use Aksoyih\RandomProfile\Validator\TcknValidator;
use Closure;
use Faker\Factory;
use Faker\Generator;

final class ProfileGenerator implements GeneratorInterface
{
    /** @internal */
    public const FIELDS = [
        'gender', 'name', 'surname', 'tckn', 'serialNumber', 'birthdate', 'age', 'titles', 'email', 'phone',
        'loginCredentials', 'miscellaneous', 'networkInfo', 'maritalInfo', 'children', 'address', 'bankAccount',
        'images', 'job',
    ];

    private Generator $faker;
    private AddressGenerator $addressGenerator;
    private BankAccountGenerator $bankAccountGenerator;
    private LoginCredentialsGenerator $loginCredentialsGenerator;
    private PhoneInfoGenerator $phoneInfoGenerator;
    private JobGenerator $jobGenerator;

    public function __construct()
    {
        $this->faker = Factory::create('tr_TR');
        $this->addressGenerator = new AddressGenerator($this->faker);
        $this->bankAccountGenerator = new BankAccountGenerator($this->faker);
        $this->loginCredentialsGenerator = new LoginCredentialsGenerator($this->faker);
        $this->phoneInfoGenerator = new PhoneInfoGenerator($this->faker);
        $this->jobGenerator = new JobGenerator($this->faker);
    }

    public function generate(?string $gender = null): Profile
    {
        $gender = $this->resolveGender($gender);
        $dates = new ProfileDates();
        $birthDate = $dates->adultBirthdate($this->faker);

        return new Profile(
            gender: $gender,
            name: $this->generateName($gender),
            surname: $this->faker->lastName(),
            tckn: TcknValidator::generate(),
            serialNumber: $this->generateSerialNumber(),
            birthdate: $birthDate,
            age: $dates->age($birthDate),
            titles: ['academic_title' => null],
            email: $this->faker->safeEmail(),
            phone: $this->phoneInfoGenerator->generate(),
            loginCredentials: $this->loginCredentialsGenerator->generate(),
            miscellaneous: $this->generateMiscellaneous(),
            networkInfo: $this->generateNetworkInfo(),
            maritalInfo: $this->generateMaritalInfo($gender->value),
            children: $this->generateChildren($dates),
            address: $this->addressGenerator->generate(),
            bankAccount: $this->bankAccountGenerator->generate(),
            images: $this->generateImages($gender->value),
            job: $this->jobGenerator->generate(),
        );
    }

    /**
     * @internal
     * @return Closure(string): mixed
     */
    public function prepareFields(?string $gender, ProfileDates $dates): Closure
    {
        $gender = $this->resolveGender($gender);
        $birthDate = null;

        return function (string $field) use ($gender, $dates, &$birthDate): mixed {
            return match ($field) {
                'gender' => $gender->value,
                'name' => $this->generateName($gender),
                'surname' => $this->faker->lastName(),
                'tckn' => TcknValidator::generate(),
                'serialNumber' => $this->generateSerialNumber(),
                'birthdate' => ($birthDate ??= $dates->adultBirthdate($this->faker))->format('Y-m-d'),
                'age' => $dates->age($birthDate ??= $dates->adultBirthdate($this->faker)),
                'titles' => ['academic_title' => null],
                'email' => $this->faker->safeEmail(),
                'phone' => $this->phoneInfoGenerator->generate()->jsonSerialize(),
                'loginCredentials' => $this->loginCredentialsGenerator->generate()->jsonSerialize(),
                'miscellaneous' => $this->generateMiscellaneous(),
                'networkInfo' => $this->generateNetworkInfo(),
                'maritalInfo' => $this->generateMaritalInfo($gender->value),
                'children' => $this->serializeChildren($dates),
                'address' => $this->addressGenerator->generate()->jsonSerialize(),
                'bankAccount' => $this->bankAccountGenerator->generate()->jsonSerialize(),
                'images' => $this->generateImages($gender->value),
                'job' => $this->jobGenerator->generate()->jsonSerialize(),
                default => null,
            };
        };
    }

    private function resolveGender(?string $gender): Gender
    {
        return Gender::from($gender ?? $this->faker->randomElement(['male', 'female']));
    }

    private function generateName(Gender $gender): string
    {
        return $gender === Gender::MALE ? $this->faker->firstNameMale() : $this->faker->firstNameFemale();
    }

    private function generateSerialNumber(): string
    {
        $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $serialNumber = '';
        for ($i = 0; $i < 9; ++$i) {
            $serialNumber .= $characters[$this->faker->numberBetween(0, 35)];
        }

        return $serialNumber;
    }

    /** @return array{count: int, children: array<int, array<string, mixed>>} */
    private function serializeChildren(ProfileDates $dates): array
    {
        $children = $this->generateChildren($dates);

        return ['count' => count($children), 'children' => $children];
    }

    /**
     * @return array<string, mixed>
     */
    private function generateMiscellaneous(): array
    {
        return [
            'favorite_emojis' => $this->faker->randomElements(['😊', '😂', '🤣', '❤️', '😍', '😒', '😡'], 2),
            'language_code' => $this->faker->languageCode(),
            'country_code' => 'TR',
            'locale_data' => $this->faker->locale(),
            'currency_code' => 'TRY',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function generateNetworkInfo(): array
    {
        return [
            'ipv_4' => $this->faker->ipv4(),
            'ipv_6' => $this->faker->ipv6(),
            'mac_address' => $this->faker->macAddress(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function generateMaritalInfo(string $gender): array
    {
        $isMarried = $this->faker->boolean(70);
        if (!$isMarried) {
            return ['status' => 'single'];
        }

        return [
            'status' => 'married',
            'marriage_date' => $this->faker->date(),
            'marriedFor' => random_int(1, 40),
            'spouse' => $this->generateSpouse($gender),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function generateSpouse(string $gender): array
    {
        // Generate opposite gender for spouse
        $spouseGender = $gender === 'male' ? 'female' : 'male';
        $name = $spouseGender === 'male' ? $this->faker->firstNameMale() : $this->faker->firstNameFemale();

        return [
            'gender' => $spouseGender,
            'name' => $name,
            'surname' => $this->faker->lastName(),
            'tckn' => TcknValidator::generate(),
            'serialNumber' => $this->generateSerialNumber(),
            'birthdate' => $this->faker->date(),
            'age' => random_int(20, 80),
            'email' => $this->faker->safeEmail(),
            'phone' => $this->phoneInfoGenerator->generate(),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function generateChildren(ProfileDates $dates): array
    {
        $hasChildren = $this->faker->boolean(60);
        if (!$hasChildren) {
            return [];
        }

        $childrenCount = random_int(1, 4);
        $children = [];

        for ($i = 0; $i < $childrenCount; $i++) {
            $gender = $this->faker->randomElement(['male', 'female']);
            $name = $gender === 'male' ? $this->faker->firstNameMale() : $this->faker->firstNameFemale();
            $birthDate = $dates->childBirthdate($this->faker);

            $children[] = [
                'gender' => $gender,
                'name' => $name,
                'surname' => $this->faker->lastName(),
                'tckn' => TcknValidator::generate(),
                'serialNumber' => $this->generateSerialNumber(),
                'birthdate' => $birthDate->format('Y-m-d'),
                'age' => $dates->age($birthDate),
                'email' => $this->faker->safeEmail(),
                'phone' => $this->phoneInfoGenerator->generate(),
                'address' => $this->addressGenerator->generate(),
            ];
        }

        return $children;
    }

    /**
     * @return array<string, string>
     */
    private function generateImages(string $gender): array
    {
        $name = strtolower($this->faker->firstName());
        return [
            'avatar' => "https://avatars.dicebear.com/api/personas/{$name}.jpg",
            'profile_picture' => "https://xsgames.co/randomusers/avatar.php?g={$gender}",
            'pixel_art' => 'https://xsgames.co/randomusers/avatar.php?g=pixel',
        ];
    }
}

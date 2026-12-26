<?php

namespace Database\Factories;

use App\Models\Provider;
use App\Models\ProviderSpecialty;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProviderSpecialty>
 */
class ProviderSpecialtyFactory extends Factory
{
    private const array SPECIALTIES = [
        'Family Medicine',
        'Internal Medicine',
        'Pediatrics',
        'Cardiology',
        'Orthopedics',
        'Dermatology',
        'Psychiatry',
        'Neurology',
        'OB/GYN',
        'General Surgery',
        'Emergency Medicine',
        'Geriatrics',
    ];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $boardCertified = fake()->boolean(60);

        return [
            'provider_id' => Provider::factory(),
            'specialty' => fake()->randomElement(self::SPECIALTIES),
            'taxonomy_code' => fake()->numerify('#########X'),
            'is_primary' => false,
            'board_certified' => $boardCertified,
        ];
    }

    public function primary(): static
    {
        return $this->state(fn (): array => ['is_primary' => true]);
    }
}

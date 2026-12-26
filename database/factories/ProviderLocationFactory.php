<?php

namespace Database\Factories;

use App\Models\Provider;
use App\Models\ProviderLocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProviderLocation>
 */
class ProviderLocationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'provider_id' => Provider::factory(),
            'name' => fake()->optional()->company(),
            'address_line1' => fake()->streetAddress(),
            'address_line2' => fake()->optional()->secondaryAddress(),
            'city' => fake()->city(),
            'state' => fake()->stateAbbr(),
            'zip' => fake()->postcode(),
            'phone' => fake()->numerify('(###) ###-####'),
            'fax' => fake()->optional(0.6)->numerify('(###) ###-####'),
            'telehealth' => fake()->boolean(25),
            'office_hours' => fake()->boolean(50) ? [
                ['day' => 'Monday', 'start_time' => '09:00', 'end_time' => '17:00'],
                ['day' => 'Tuesday', 'start_time' => '09:00', 'end_time' => '17:00'],
                ['day' => 'Wednesday', 'start_time' => '09:00', 'end_time' => '17:00'],
                ['day' => 'Thursday', 'start_time' => '09:00', 'end_time' => '17:00'],
                ['day' => 'Friday', 'start_time' => '09:00', 'end_time' => '17:00'],
            ] : null,
            'is_primary' => false,
            'accepting_new_patients' => fake()->boolean(75),
        ];
    }
}

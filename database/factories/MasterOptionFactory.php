<?php

namespace Database\Factories;

use App\Enums\MasterOptionGroup;
use App\Models\MasterOption;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<MasterOption>
 */
class MasterOptionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);
        $value = Str::slug($name, '_');

        return [
            'group' => fake()->randomElement(MasterOptionGroup::cases())->value,
            'name' => Str::title($name),
            'value' => $value,
            'sort_order' => fake()->numberBetween(0, 100),
            'is_active' => true,
        ];
    }

    public function group(MasterOptionGroup $group): static
    {
        return $this->state(fn (): array => ['group' => $group->value]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }
}

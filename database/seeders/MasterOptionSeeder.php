<?php

namespace Database\Seeders;

use App\Models\MasterOption;
use Illuminate\Database\Seeder;

class MasterOptionSeeder extends Seeder
{
    /**
     * Seed the configurable option lists managed by the Master Options module.
     */
    public function run(): void
    {
        foreach (MasterOption::defaults() as $group => $options) {
            $sortOrder = 0;

            foreach ($options as $value => $name) {
                MasterOption::query()->firstOrCreate(
                    ['group' => $group, 'value' => $value],
                    ['name' => $name, 'sort_order' => $sortOrder, 'is_active' => true],
                );

                $sortOrder++;
            }
        }
    }
}

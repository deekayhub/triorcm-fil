<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const array OLD_SPECIALTY_COLUMNS = [
        'primary_specialty',
        'secondary_specialty',
        'taxonomy_code',
        'board_certified',
        'board_name',
        'certification_date',
        'expiry_date',
    ];

    public function up(): void
    {
        Schema::create('provider_specialties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_id')->constrained('providers')->cascadeOnDelete();
            $table->string('specialty');
            $table->string('taxonomy_code')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->boolean('board_certified')->default(false);
            $table->timestamps();

            $table->index(['provider_id', 'is_primary']);
        });

        DB::table('providers')
            ->select('id', ...self::OLD_SPECIALTY_COLUMNS)
            ->orderBy('id')
            ->chunkById(100, function (Collection $providers): void {
                $now = now();
                $rows = [];

                foreach ($providers as $provider) {
                    $specialties = array_values(array_filter([
                        $provider->primary_specialty,
                        $provider->secondary_specialty,
                    ]));

                    foreach ($specialties as $index => $specialty) {
                        $rows[] = [
                            'provider_id' => $provider->id,
                            'specialty' => $specialty,
                            'taxonomy_code' => $index === 0 ? $provider->taxonomy_code : null,
                            'is_primary' => $index === 0,
                            'board_certified' => (bool) $provider->board_certified,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }

                if ($rows !== []) {
                    DB::table('provider_specialties')->insert($rows);
                }
            });

        Schema::table('providers', function (Blueprint $table) {
            $table->dropColumn(self::OLD_SPECIALTY_COLUMNS);
        });
    }

    public function down(): void
    {
        Schema::table('providers', function (Blueprint $table) {
            $table->string('primary_specialty')->nullable();
            $table->string('secondary_specialty')->nullable();
            $table->string('taxonomy_code')->nullable();
            $table->boolean('board_certified')->default(false);
            $table->string('board_name')->nullable();
            $table->date('certification_date')->nullable();
            $table->date('expiry_date')->nullable();
        });

        DB::table('provider_specialties')
            ->orderBy('provider_id')
            ->orderBy('is_primary', 'desc')
            ->orderBy('id')
            ->get()
            ->groupBy('provider_id')
            ->each(function (Collection $specialties): void {
                $primary = $specialties->firstWhere('is_primary', true) ?? $specialties->first();
                $secondary = $specialties->first(fn ($specialty): bool => $specialty->id !== $primary->id);

                DB::table('providers')
                    ->where('id', $primary->provider_id)
                    ->update([
                        'primary_specialty' => $primary->specialty,
                        'secondary_specialty' => $secondary?->specialty,
                        'taxonomy_code' => $primary->taxonomy_code,
                        'board_certified' => $primary->board_certified,
                    ]);
            });

        Schema::dropIfExists('provider_specialties');
    }
};

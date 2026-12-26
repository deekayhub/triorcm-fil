<?php

namespace App\Models;

use Database\Factories\ProviderSpecialtyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

#[Fillable([
    'provider_id',
    'specialty',
    'taxonomy_code',
    'is_primary',
    'board_certified',
])]
class ProviderSpecialty extends Model
{
    /** @use HasFactory<ProviderSpecialtyFactory> */
    use HasFactory, LogsActivity;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'board_certified' => 'boolean',
        ];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['provider_id', 'specialty', 'taxonomy_code', 'is_primary', 'board_certified'])
            ->logOnlyDirty();
    }
}

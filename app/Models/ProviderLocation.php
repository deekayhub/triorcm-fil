<?php

namespace App\Models;

use Database\Factories\ProviderLocationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

#[Fillable([
    'provider_id',
    'name',
    'address_line1',
    'address_line2',
    'city',
    'state',
    'zip',
    'phone',
    'fax',
    'telehealth',
    'office_hours',
    'is_primary',
    'accepting_new_patients',
])]
class ProviderLocation extends Model
{
    /** @use HasFactory<ProviderLocationFactory> */
    use HasFactory, LogsActivity;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'accepting_new_patients' => 'boolean',
            'telehealth' => 'boolean',
            'office_hours' => 'array',
        ];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['provider_id', 'name', 'city', 'state', 'zip', 'phone', 'is_primary', 'accepting_new_patients', 'telehealth'])
            ->logOnlyDirty();
    }
}

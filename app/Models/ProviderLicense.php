<?php

namespace App\Models;

use App\Enums\LicenseStatus;
use Database\Factories\ProviderLicenseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

#[Fillable([
    'provider_id',
    'type',
    'number',
    'file',
    'state',
    'issued_at',
    'expires_at',
    'status',
])]
class ProviderLicense extends Model
{
    /** @use HasFactory<ProviderLicenseFactory> */
    use HasFactory, LogsActivity;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'number' => 'encrypted',
            'status' => LicenseStatus::class,
            'issued_at' => 'date',
            'expires_at' => 'date',
        ];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['provider_id', 'type', 'state', 'issued_at', 'expires_at', 'status'])
            ->logOnlyDirty();
    }
}

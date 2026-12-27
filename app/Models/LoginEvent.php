<?php

namespace App\Models;

use App\Enums\LoginEventStatus;
use Database\Factories\LoginEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'ip',
    'user_agent',
    'status',
])]
class LoginEvent extends Model
{
    /** @use HasFactory<LoginEventFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => LoginEventStatus::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getBrowserAttribute(): ?string
    {
        $agent = $this->user_agent;

        if (blank($agent)) {
            return null;
        }

        $patterns = [
            '/Chrome\/([\d.]+)/i' => 'Chrome',
            '/Chromium\/([\d.]+)/i' => 'Chromium',
            '/Safari\/([\d.]+)/i' => 'Safari',
            '/Firefox\/([\d.]+)/i' => 'Firefox',
            '/Edge\/([\d.]+)/i' => 'Edge',
            '/Edg\/([\d.]+)/i' => 'Edge',
            '/Opera\/([\d.]+)/i' => 'Opera',
            '/OPR\/([\d.]+)/i' => 'Opera',
            '/MSIE/i' => 'Internet Explorer',
            '/Trident/i' => 'Internet Explorer',
        ];

        foreach ($patterns as $pattern => $browser) {
            if (preg_match($pattern, $agent)) {
                return $browser;
            }
        }

        return 'Other';
    }
}

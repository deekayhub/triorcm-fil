<?php

namespace App\Filament\Reports;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Immutable filter state for the reports page.
 */
final readonly class ReportFilters
{
    public function __construct(
        public string $period = '90d',
        public ?int $payerId = null,
        public ?int $practiceId = null,
        public ?int $specialistId = null,
        public int $documentWindow = 60,
    ) {}

    /**
     * Period options shown in the filter bar.
     *
     * @return array<string, string>
     */
    public static function periodOptions(): array
    {
        return [
            '30d' => 'Last 30 days',
            '90d' => 'Last 90 days',
            '365d' => 'Last 12 months',
            'all' => 'All time',
        ];
    }

    public function periodLabel(): string
    {
        return self::periodOptions()[$this->period] ?? 'Last 90 days';
    }

    /**
     * Start of the selected activity period, or null for all time.
     */
    public function from(): ?Carbon
    {
        return match ($this->period) {
            '30d' => now()->subDays(29)->startOfDay(),
            '90d' => now()->subDays(89)->startOfDay(),
            '365d' => now()->subYear()->startOfDay(),
            default => null,
        };
    }

    /**
     * End of the selected activity period, or null for all time.
     */
    public function to(): ?Carbon
    {
        return $this->period === 'all' ? null : now()->endOfDay();
    }

    /**
     * Apply the selected period to an activity timestamp column.
     *
     * @param  Builder<*>  $query
     * @return Builder<*>
     */
    public function applyPeriod(Builder $query, string $column): Builder
    {
        return $query
            ->when($this->from(), fn ($builder, Carbon $from) => $builder->where($column, '>=', $from))
            ->when($this->to(), fn ($builder, Carbon $to) => $builder->where($column, '<=', $to));
    }

    /**
     * Human readable description of the active filters, used in exports.
     */
    public function summary(): string
    {
        return $this->periodLabel().' · '.$this->documentWindow.'-day expiry window';
    }
}

<?php

namespace App\Filament\Widgets;

use App\Enums\EnrollmentStage;
use App\Enums\ProviderStatus;
use App\Models\Enrollment;
use App\Models\Payer;
use App\Models\Practice;
use App\Models\Provider;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DashboardStats extends BaseWidget
{
    protected static ?int $sort = 1;

    /**
     * @var int | array<string, ?int> | null
     */
    protected int|array|null $columns = [
        'default' => 1,
        'sm' => 2,
        'lg' => 4,
    ];

    protected ?string $heading = '';

    protected ?string $description = '';

    protected ?string $pollingInterval = null;

    protected static bool $isLazy = false;

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $activeProviders = Provider::query()
            ->where('status', ProviderStatus::Active)
            ->count();
        $pendingProviders = Provider::query()
            ->where('status', ProviderStatus::Pending)
            ->count();

        $inFlightEnrollments = Enrollment::query()
            ->whereIn('status', [
                EnrollmentStage::Intake,
                EnrollmentStage::Verification,
                EnrollmentStage::Submitted,
            ])
            ->count();
        $submittedEnrollments = Enrollment::query()
            ->where('status', EnrollmentStage::Submitted)
            ->count();
        $approvedEnrollments = Enrollment::query()
            ->where('status', EnrollmentStage::Approved)
            ->count();
        $totalEnrollments = Enrollment::query()->count();
        $approvalRate = $totalEnrollments > 0
            ? (int) round(($approvedEnrollments / $totalEnrollments) * 100)
            : 0;

        $payers = Payer::query()->count();
        $practices = Practice::query()->count();

        return [
            Stat::make('Active providers', $activeProviders)
                ->description("{$pendingProviders} pending onboarding")
                ->descriptionIcon($pendingProviders > 0 ? 'heroicon-m-clock' : 'heroicon-m-check-circle')
                ->chart($this->dailyCounts('providers'))
                ->color('success')
                ->icon('heroicon-o-user-group'),
            Stat::make('In-flight enrollments', $inFlightEnrollments)
                ->description("{$submittedEnrollments} submitted to payers")
                ->descriptionIcon('heroicon-m-arrow-path')
                ->chart($this->dailyCounts('enrollments'))
                ->color('info')
                ->icon('heroicon-o-rectangle-stack'),
            Stat::make('Approved enrollments', $approvedEnrollments)
                ->description("{$approvalRate}% approval rate")
                ->descriptionIcon('heroicon-m-check-badge')
                ->chart($this->dailyCounts('enrollments', conditions: ['status' => EnrollmentStage::Approved->value]))
                ->color('success')
                ->icon('heroicon-o-check-circle'),
            Stat::make('Payer network', $payers)
                ->description("{$practices} ".Str::plural('practice', $practices))
                ->descriptionIcon('heroicon-m-building-office-2')
                ->chart($this->dailyCounts('payers'))
                ->color('primary')
                ->icon('heroicon-o-building-office-2'),
        ];
    }

    /**
     * Count records per day for the last seven days.
     *
     * @param  array<string, scalar>  $conditions
     * @return array<int, int>
     */
    private function dailyCounts(
        string $table,
        string $column = 'created_at',
        ?Carbon $start = null,
        ?Carbon $end = null,
        array $conditions = [],
    ): array {
        $start ??= now()->subDays(6)->startOfDay();
        $end ??= now()->endOfDay();

        $query = DB::table($table)
            ->selectRaw("DATE({$column}) as day, COUNT(*) as total")
            ->whereBetween($column, [$start, $end]);

        foreach ($conditions as $filterColumn => $value) {
            $query->where($filterColumn, $value);
        }

        $totals = $query
            ->groupByRaw("DATE({$column})")
            ->pluck('total', 'day');

        return collect(range(0, 6))
            ->map(fn (int $offset): int => (int) ($totals[$start->copy()->addDays($offset)->toDateString()] ?? 0))
            ->all();
    }
}

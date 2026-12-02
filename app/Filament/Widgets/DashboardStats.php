<?php

namespace App\Filament\Widgets;

use App\Enums\AttestationStatus;
use App\Enums\DocumentStatus;
use App\Enums\EnrollmentStage;
use App\Enums\LoginEventStatus;
use App\Enums\ProviderStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Attestation;
use App\Models\Document;
use App\Models\Enrollment;
use App\Models\LoginEvent;
use App\Models\Payer;
use App\Models\Practice;
use App\Models\Provider;
use App\Models\Task;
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

    protected ?string $heading = 'Credentialing at a glance';

    protected ?string $description = 'Live workload across providers, enrollments, documents, and attestations.';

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
            ->whereIn('stage', [
                EnrollmentStage::Intake,
                EnrollmentStage::Verification,
                EnrollmentStage::Submitted,
            ])
            ->count();
        $submittedEnrollments = Enrollment::query()
            ->where('stage', EnrollmentStage::Submitted)
            ->count();
        $approvedEnrollments = Enrollment::query()
            ->where('stage', EnrollmentStage::Approved)
            ->count();
        $totalEnrollments = Enrollment::query()->count();
        $approvalRate = $totalEnrollments > 0
            ? (int) round(($approvedEnrollments / $totalEnrollments) * 100)
            : 0;

        $expiredDocuments = Document::query()
            ->where('status', DocumentStatus::Expired)
            ->count();
        $missingDocuments = Document::query()
            ->where('status', DocumentStatus::Missing)
            ->count();
        $documentsNeedingAttention = Document::query()
            ->whereIn('status', [
                DocumentStatus::Expiring,
                DocumentStatus::Expired,
                DocumentStatus::Missing,
            ])
            ->count();

        $overdueAttestations = Attestation::query()
            ->where('status', AttestationStatus::Overdue)
            ->count();
        $attestationsDue = Attestation::query()
            ->whereIn('status', [
                AttestationStatus::DueSoon,
                AttestationStatus::Overdue,
            ])
            ->count();

        $openTasks = Task::query()
            ->whereIn('status', [
                TaskStatus::Open,
                TaskStatus::InProgress,
            ])
            ->count();
        $urgentTasks = Task::query()
            ->whereIn('status', [
                TaskStatus::Open,
                TaskStatus::InProgress,
            ])
            ->where('priority', TaskPriority::Urgent)
            ->count();

        $successfulLogins = LoginEvent::query()
            ->where('status', LoginEventStatus::Success)
            ->where('created_at', '>=', now()->subDays(6)->startOfDay())
            ->count();
        $failedLogins = LoginEvent::query()
            ->where('status', LoginEventStatus::Failed)
            ->where('created_at', '>=', now()->subDays(6)->startOfDay())
            ->count();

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
                ->chart($this->dailyCounts('enrollments', conditions: ['stage' => EnrollmentStage::Approved->value]))
                ->color('success')
                ->icon('heroicon-o-check-circle'),
            Stat::make('Documents needing attention', $documentsNeedingAttention)
                ->description("{$expiredDocuments} expired · {$missingDocuments} missing")
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->chart($this->dailyCounts('documents'))
                ->color(($expiredDocuments + $missingDocuments) > 0 ? 'danger' : 'warning')
                ->icon('heroicon-o-document-minus'),
            Stat::make('Attestations due', $attestationsDue)
                ->description("{$overdueAttestations} overdue")
                ->descriptionIcon($overdueAttestations > 0 ? 'heroicon-m-exclamation-circle' : 'heroicon-m-calendar-days')
                ->chart($this->upcomingAttestations())
                ->color($overdueAttestations > 0 ? 'danger' : 'warning')
                ->icon('heroicon-o-check-badge'),
            Stat::make('Open tasks', $openTasks)
                ->description("{$urgentTasks} urgent")
                ->descriptionIcon('heroicon-m-bolt')
                ->chart($this->dailyCounts('tasks'))
                ->color($urgentTasks > 0 ? 'danger' : 'warning')
                ->icon('heroicon-o-clipboard-document-list'),
            Stat::make('Successful sign-ins', $successfulLogins)
                ->description("{$failedLogins} ".Str::plural('failed attempt', $failedLogins))
                ->descriptionIcon($failedLogins > 0 ? 'heroicon-m-exclamation-triangle' : 'heroicon-m-shield-check')
                ->chart($this->dailyCounts('login_events', conditions: ['status' => LoginEventStatus::Success->value]))
                ->color($failedLogins > 0 ? 'warning' : 'success')
                ->icon('heroicon-o-arrow-left-end-on-rectangle'),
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

    /**
     * Count attestations becoming due over the next seven days.
     *
     * @return array<int, int>
     */
    private function upcomingAttestations(): array
    {
        return $this->dailyCounts(
            table: 'attestations',
            column: 'due_at',
            start: today(),
            end: today()->addDays(6)->endOfDay(),
        );
    }
}

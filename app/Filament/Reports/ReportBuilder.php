<?php

namespace App\Filament\Reports;

use App\Enums\AttestationStatus;
use App\Enums\DocumentStatus;
use App\Enums\EnrollmentStage;
use App\Enums\MasterOptionGroup;
use App\Enums\ProviderStatus;
use App\Enums\ReportType;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Attestation;
use App\Models\Document;
use App\Models\Enrollment;
use App\Models\MasterOption;
use App\Models\Practice;
use App\Models\Provider;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Builds the data sets rendered by the Insights > Reports page.
 *
 * Every public report method returns the same shape so the Blade view and
 * exports can treat all seven reports generically.
 */
class ReportBuilder
{
    /**
     * @return array{
     *     type: ReportType,
     *     title: string,
     *     description: string,
     *     icon: string,
     *     color: string,
     *     columns: list<array{key: string, label: string, align?: string}>,
     *     rows: list<array<string, mixed>>,
     *     summary: list<array{label: string, value: string, hint: string, icon: string, color: string}>,
     *     distribution: list<array{label: string, value: int, percent: float, color: string}>,
     *     note: string|null,
     *     total: int
     * }
     */
    public function build(ReportType $type, ReportFilters $filters): array
    {
        return match ($type) {
            ReportType::ProviderPipeline => $this->providerPipeline($filters),
            ReportType::EnrollmentPipeline => $this->enrollmentPipeline($filters),
            ReportType::PayerTurnaround => $this->payerTurnaround($filters),
            ReportType::ApprovalRate => $this->approvalRate($filters),
            ReportType::ExpiringDocuments => $this->expiringDocuments($filters),
            ReportType::AttestationCompliance => $this->attestationCompliance($filters),
            ReportType::SpecialistWorkload => $this->specialistWorkload($filters),
        };
    }

    /**
     * Live headline numbers shown above the report tabs.
     *
     * @return list<array{label: string, value: string, hint: string, icon: string, color: string}>
     */
    public function overview(ReportFilters $filters): array
    {
        $providers = $this->providerQuery($filters);
        $totalProviders = (clone $providers)->count();
        $activeProviders = (clone $providers)->where('status', ProviderStatus::Active)->count();

        $enrollments = $this->enrollmentQuery($filters);
        $inFlightEnrollments = (clone $enrollments)
            ->whereIn('status', [
                EnrollmentStage::Intake,
                EnrollmentStage::Verification,
                EnrollmentStage::Submitted,
            ])
            ->count();
        $approvedEnrollments = (clone $enrollments)->where('status', EnrollmentStage::Approved)->count();
        $deniedEnrollments = (clone $enrollments)->where('status', EnrollmentStage::Denied)->count();
        $decidedEnrollments = $approvedEnrollments + $deniedEnrollments;
        $approvalRate = $decidedEnrollments > 0
            ? (int) round(($approvedEnrollments / $decidedEnrollments) * 100)
            : 0;

        $attentionDocuments = $this->documentsNeedingAttention($filters)->count();

        $overdueAttestations = $this->attestationQuery($filters)
            ->where('due_at', '<', today())
            ->count();
        $dueSoonAttestations = $this->attestationQuery($filters)
            ->whereBetween('due_at', [today(), today()->addDays(30)])
            ->count();

        $openTasks = $this->taskQuery($filters)
            ->whereIn('status', [TaskStatus::Open, TaskStatus::InProgress])
            ->count();
        $overdueTasks = $this->taskQuery($filters)
            ->whereIn('status', [TaskStatus::Open, TaskStatus::InProgress])
            ->whereNotNull('due_at')
            ->where('due_at', '<', today())
            ->count();

        return [
            [
                'label' => 'Active providers',
                'value' => (string) $activeProviders,
                'hint' => $totalProviders.' in the filtered roster',
                'icon' => 'heroicon-o-user-group',
                'color' => 'success',
            ],
            [
                'label' => 'In-flight enrollments',
                'value' => (string) $inFlightEnrollments,
                'hint' => $approvedEnrollments.' approved',
                'icon' => 'heroicon-o-rectangle-stack',
                'color' => 'info',
            ],
            [
                'label' => 'Approval rate',
                'value' => $approvalRate.'%',
                'hint' => $approvedEnrollments.' approved · '.$deniedEnrollments.' denied',
                'icon' => 'heroicon-o-check-badge',
                'color' => $approvalRate >= 60 ? 'success' : 'warning',
            ],
            [
                'label' => 'Documents needing attention',
                'value' => (string) $attentionDocuments,
                'hint' => $filters->documentWindow.'-day warning window',
                'icon' => 'heroicon-o-document-minus',
                'color' => $attentionDocuments > 0 ? 'danger' : 'success',
            ],
            [
                'label' => 'Attestations due',
                'value' => (string) ($overdueAttestations + $dueSoonAttestations),
                'hint' => $overdueAttestations.' overdue',
                'icon' => 'heroicon-o-shield-check',
                'color' => $overdueAttestations > 0 ? 'danger' : 'success',
            ],
            [
                'label' => 'Open tasks',
                'value' => (string) $openTasks,
                'hint' => $overdueTasks.' overdue',
                'icon' => 'heroicon-o-clipboard-document-list',
                'color' => $overdueTasks > 0 ? 'danger' : 'warning',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function providerPipeline(ReportFilters $filters): array
    {
        $providers = $this->providerQuery($filters)
            ->with('specialties')
            ->get(['id', 'practice_id', 'status']);

        $practiceNames = Practice::query()
            ->whereIn('id', $providers->pluck('practice_id')->unique())
            ->pluck('name', 'id');

        $rows = $providers
            ->groupBy('practice_id')
            ->map(function (Collection $group, int|string $practiceId) use ($practiceNames): array {
                $counts = $group->countBy(fn (Provider $provider): string => $provider->status->value);

                return [
                    'practice' => blank($practiceId)
                        ? 'Unassigned practice'
                        : ($practiceNames[$practiceId] ?? 'Unknown practice'),
                    'active' => $counts[ProviderStatus::Active->value] ?? 0,
                    'pending' => $counts[ProviderStatus::Pending->value] ?? 0,
                    'inactive' => $counts[ProviderStatus::Inactive->value] ?? 0,
                    'board_certified' => $group->filter(fn (Provider $provider): bool => $provider->specialties->contains('board_certified', true))->count(),
                    'total' => $group->count(),
                ];
            })
            ->sortByDesc('total')
            ->values()
            ->all();

        $total = $providers->count();
        $active = $providers->where('status', ProviderStatus::Active)->count();
        $pending = $providers->where('status', ProviderStatus::Pending)->count();
        $inactive = $providers->where('status', ProviderStatus::Inactive)->count();
        $boardCertified = $providers->filter(fn (Provider $provider): bool => $provider->specialties->contains('board_certified', true))->count();

        return [
            'type' => ReportType::ProviderPipeline,
            'title' => 'Provider pipeline by practice',
            'description' => ReportType::ProviderPipeline->getDescription(),
            'icon' => ReportType::ProviderPipeline->getIcon(),
            'color' => ReportType::ProviderPipeline->getColor(),
            'columns' => [
                ['key' => 'practice', 'label' => 'Practice'],
                ['key' => 'active', 'label' => 'Active', 'align' => 'right'],
                ['key' => 'pending', 'label' => 'Pending', 'align' => 'right'],
                ['key' => 'inactive', 'label' => 'Inactive', 'align' => 'right'],
                ['key' => 'board_certified', 'label' => 'Board certified', 'align' => 'right'],
                ['key' => 'total', 'label' => 'Total', 'align' => 'right'],
            ],
            'rows' => $rows,
            'summary' => [
                $this->summaryStat('Providers', (string) $total, 'Across '.count($rows).' practices', 'heroicon-o-user-group', 'primary'),
                $this->summaryStat('Active', (string) $active, $this->percentOf($active, $total).' of roster', 'heroicon-o-check-circle', 'success'),
                $this->summaryStat('Pending onboarding', (string) $pending, 'Awaiting credentialing', 'heroicon-o-clock', 'warning'),
                $this->summaryStat('Board certified', (string) $boardCertified, $this->percentOf($boardCertified, $total).' of roster', 'heroicon-o-academic-cap', 'info'),
            ],
            'distribution' => $this->distribution([
                'Active' => [$active, 'success'],
                'Pending' => [$pending, 'warning'],
                'Inactive' => [$inactive, 'gray'],
            ]),
            'note' => 'The provider roster is a live snapshot. The activity period does not filter roster counts.',
            'total' => count($rows),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function enrollmentPipeline(ReportFilters $filters): array
    {
        $enrollments = $this->enrollmentQuery($filters)
            ->with('payer:id,name')
            ->get(['payer_id', 'status']);

        $rows = $enrollments
            ->groupBy('payer_id')
            ->map(function (Collection $group, int|string $payerId): array {
                $counts = $group->countBy(fn (Enrollment $enrollment): string => $enrollment->status->value);
                $approved = $counts[EnrollmentStage::Approved->value] ?? 0;
                $denied = $counts[EnrollmentStage::Denied->value] ?? 0;
                $decided = $approved + $denied;

                return [
                    'payer' => $group->first()->payer?->name ?? 'Unknown payer',
                    'in_flight' => ($counts[EnrollmentStage::Intake->value] ?? 0)
                        + ($counts[EnrollmentStage::Verification->value] ?? 0)
                        + ($counts[EnrollmentStage::Submitted->value] ?? 0),
                    'submitted' => $counts[EnrollmentStage::Submitted->value] ?? 0,
                    'approved' => $approved,
                    'denied' => $denied,
                    'total' => $group->count(),
                    'approval_rate' => $this->rateCell($approved, $decided),
                ];
            })
            ->sortByDesc('total')
            ->values()
            ->all();

        $stageCounts = $enrollments->countBy(fn (Enrollment $enrollment): string => $enrollment->status->value);
        $total = $enrollments->count();
        $inFlight = ($stageCounts[EnrollmentStage::Intake->value] ?? 0)
            + ($stageCounts[EnrollmentStage::Verification->value] ?? 0)
            + ($stageCounts[EnrollmentStage::Submitted->value] ?? 0);
        $approved = $stageCounts[EnrollmentStage::Approved->value] ?? 0;
        $denied = $stageCounts[EnrollmentStage::Denied->value] ?? 0;

        return [
            'type' => ReportType::EnrollmentPipeline,
            'title' => 'Enrollment pipeline by payer',
            'description' => ReportType::EnrollmentPipeline->getDescription(),
            'icon' => ReportType::EnrollmentPipeline->getIcon(),
            'color' => ReportType::EnrollmentPipeline->getColor(),
            'columns' => [
                ['key' => 'payer', 'label' => 'Payer'],
                ['key' => 'in_flight', 'label' => 'In flight', 'align' => 'right'],
                ['key' => 'submitted', 'label' => 'Submitted', 'align' => 'right'],
                ['key' => 'approved', 'label' => 'Approved', 'align' => 'right'],
                ['key' => 'denied', 'label' => 'Denied', 'align' => 'right'],
                ['key' => 'total', 'label' => 'Total', 'align' => 'right'],
                ['key' => 'approval_rate', 'label' => 'Approval rate', 'align' => 'right'],
            ],
            'rows' => $rows,
            'summary' => [
                $this->summaryStat('Enrollments', (string) $total, $filters->periodLabel(), 'heroicon-o-rectangle-stack', 'primary'),
                $this->summaryStat('In flight', (string) $inFlight, 'Intake, verification, submitted', 'heroicon-o-arrow-path', 'info'),
                $this->summaryStat('Approved', (string) $approved, $this->percentOf($approved, $total).' of enrollments', 'heroicon-o-check-badge', 'success'),
                $this->summaryStat('Denied', (string) $denied, $this->percentOf($denied, $total).' of enrollments', 'heroicon-o-x-circle', 'danger'),
            ],
            'distribution' => $this->distribution([
                'Intake' => [$stageCounts[EnrollmentStage::Intake->value] ?? 0, 'gray'],
                'Verification' => [$stageCounts[EnrollmentStage::Verification->value] ?? 0, 'warning'],
                'Submitted' => [$stageCounts[EnrollmentStage::Submitted->value] ?? 0, 'info'],
                'Approved' => [$approved, 'success'],
                'Denied' => [$denied, 'danger'],
            ]),
            'note' => 'Activity period applies to the enrollment created date.',
            'total' => count($rows),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function payerTurnaround(ReportFilters $filters): array
    {
        $enrollments = $this->enrollmentQuery($filters, 'submitted_at')
            ->with('payer:id,name')
            ->whereNotNull('submitted_at')
            ->whereNotNull('approved_at')
            ->get(['payer_id', 'submitted_at', 'approved_at']);

        $rows = $enrollments
            ->groupBy('payer_id')
            ->map(function (Collection $group, int|string $payerId): array {
                $days = $group
                    ->map(fn (Enrollment $enrollment): int => max(0, (int) round(
                        $enrollment->submitted_at->diffInDays($enrollment->approved_at),
                    )))
                    ->sort()
                    ->values();

                $average = $days->avg() ?? 0.0;

                return [
                    'payer' => $group->first()->payer?->name ?? 'Unknown payer',
                    'approved' => $group->count(),
                    'avg_days' => $this->daysCell($average),
                    'fastest' => $days->first().' days',
                    'slowest' => $days->last().' days',
                    '_average' => $average,
                ];
            })
            ->sortByDesc('_average')
            ->values();

        $fastestPayer = $rows->sortBy('_average')->first();
        $slowestPayer = $rows->sortByDesc('_average')->first();

        $rows = $rows
            ->map(function (array $row): array {
                unset($row['_average']);

                return $row;
            })
            ->all();

        $allDays = $enrollments
            ->map(fn (Enrollment $enrollment): int => max(0, (int) round(
                $enrollment->submitted_at->diffInDays($enrollment->approved_at),
            )))
            ->sort()
            ->values();

        $average = $allDays->avg() ?? 0.0;

        $buckets = [
            'Under 7 days' => [$allDays->filter(fn (int $days): bool => $days < 7)->count(), 'success'],
            '7–14 days' => [$allDays->filter(fn (int $days): bool => $days >= 7 && $days <= 14)->count(), 'info'],
            '15–30 days' => [$allDays->filter(fn (int $days): bool => $days >= 15 && $days <= 30)->count(), 'warning'],
            'Over 30 days' => [$allDays->filter(fn (int $days): bool => $days > 30)->count(), 'danger'],
        ];

        return [
            'type' => ReportType::PayerTurnaround,
            'title' => 'Payer turnaround time',
            'description' => ReportType::PayerTurnaround->getDescription(),
            'icon' => ReportType::PayerTurnaround->getIcon(),
            'color' => ReportType::PayerTurnaround->getColor(),
            'columns' => [
                ['key' => 'payer', 'label' => 'Payer'],
                ['key' => 'approved', 'label' => 'Approved', 'align' => 'right'],
                ['key' => 'avg_days', 'label' => 'Average', 'align' => 'right'],
                ['key' => 'fastest', 'label' => 'Fastest', 'align' => 'right'],
                ['key' => 'slowest', 'label' => 'Slowest', 'align' => 'right'],
            ],
            'rows' => $rows,
            'summary' => [
                $this->summaryStat('Network average', number_format($average, 1).' days', $allDays->count().' approved enrollments', 'heroicon-o-clock', 'primary'),
                $this->summaryStat('Fastest payer', $fastestPayer['payer'] ?? '—', filled($fastestPayer) ? $fastestPayer['avg_days']['label'] : 'No decisions yet', 'heroicon-o-bolt', 'success'),
                $this->summaryStat('Slowest payer', $slowestPayer['payer'] ?? '—', filled($slowestPayer) ? $slowestPayer['avg_days']['label'] : 'No decisions yet', 'heroicon-o-exclamation-triangle', 'warning'),
                $this->summaryStat('Approved in period', (string) $allDays->count(), $filters->periodLabel(), 'heroicon-o-check-badge', 'info'),
            ],
            'distribution' => $this->distribution($buckets),
            'note' => 'Turnaround is the calendar-day difference between the submitted and approved dates. Activity period applies to the submitted date.',
            'total' => count($rows),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function approvalRate(ReportFilters $filters): array
    {
        $enrollments = $this->enrollmentQuery($filters)
            ->with('payer:id,name')
            ->get(['payer_id', 'status']);

        $rows = $enrollments
            ->groupBy('payer_id')
            ->map(function (Collection $group): array {
                $approved = $group->where('status', EnrollmentStage::Approved)->count();
                $denied = $group->where('status', EnrollmentStage::Denied)->count();
                $decided = $approved + $denied;

                return [
                    'payer' => $group->first()->payer?->name ?? 'Unknown payer',
                    'approved' => $approved,
                    'denied' => $denied,
                    'decided' => $decided,
                    'in_flight' => $group->count() - $decided,
                    'approval_rate' => $this->rateCell($approved, $decided),
                ];
            })
            ->sortBy([
                fn (array $a, array $b): int => $this->rateValue($b['approval_rate']) <=> $this->rateValue($a['approval_rate']),
                fn (array $a, array $b): int => $b['decided'] <=> $a['decided'],
            ])
            ->values()
            ->all();

        $approved = $enrollments->where('status', EnrollmentStage::Approved)->count();
        $denied = $enrollments->where('status', EnrollmentStage::Denied)->count();
        $decided = $approved + $denied;
        $rate = $decided > 0 ? (int) round(($approved / $decided) * 100) : 0;
        $bestPayer = collect($rows)->first();

        return [
            'type' => ReportType::ApprovalRate,
            'title' => 'Payer approval rate',
            'description' => ReportType::ApprovalRate->getDescription(),
            'icon' => ReportType::ApprovalRate->getIcon(),
            'color' => ReportType::ApprovalRate->getColor(),
            'columns' => [
                ['key' => 'payer', 'label' => 'Payer'],
                ['key' => 'approved', 'label' => 'Approved', 'align' => 'right'],
                ['key' => 'denied', 'label' => 'Denied', 'align' => 'right'],
                ['key' => 'decided', 'label' => 'Decided', 'align' => 'right'],
                ['key' => 'in_flight', 'label' => 'In flight', 'align' => 'right'],
                ['key' => 'approval_rate', 'label' => 'Approval rate', 'align' => 'right'],
            ],
            'rows' => $rows,
            'summary' => [
                $this->summaryStat('Network approval rate', $rate.'%', $approved.' of '.$decided.' decisions', 'heroicon-o-check-badge', $rate >= 60 ? 'success' : 'warning'),
                $this->summaryStat('Approved', (string) $approved, $filters->periodLabel(), 'heroicon-o-check-circle', 'success'),
                $this->summaryStat('Denied', (string) $denied, $filters->periodLabel(), 'heroicon-o-x-circle', 'danger'),
                $this->summaryStat('Top payer', $bestPayer['payer'] ?? '—', filled($bestPayer) ? $bestPayer['approval_rate']['label'].' approval rate' : 'No decisions yet', 'heroicon-o-trophy', 'info'),
            ],
            'distribution' => $this->distribution([
                'Approved' => [$approved, 'success'],
                'Denied' => [$denied, 'danger'],
                'Undecided' => [max(0, $enrollments->count() - $decided), 'gray'],
            ]),
            'note' => 'Approval rate uses decided enrollments only (approved + denied). Activity period applies to the enrollment created date.',
            'total' => count($rows),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function expiringDocuments(ReportFilters $filters): array
    {
        $rows = [];
        $counts = [
            DocumentStatus::Expired->value => 0,
            DocumentStatus::Expiring->value => 0,
            DocumentStatus::Missing->value => 0,
        ];
        $priority = [
            DocumentStatus::Expired->value => 0,
            DocumentStatus::Expiring->value => 1,
            DocumentStatus::Missing->value => 2,
        ];

        foreach ($this->documentQuery($filters)->get() as $document) {
            $status = $this->resolveDocumentStatus($document, $filters->documentWindow);

            if (! in_array($status, [DocumentStatus::Expired, DocumentStatus::Expiring, DocumentStatus::Missing], true)) {
                continue;
            }

            $provider = $document->provider;

            if ($provider === null) {
                continue;
            }

            $daysLeft = $document->expires_at !== null
                ? (int) round(today()->diffInDays($document->expires_at, false))
                : null;

            $counts[$status->value]++;

            $rows[] = [
                'provider' => $provider->full_name,
                'practice' => $provider->practice?->name ?? '—',
                'document' => MasterOption::labelFor(MasterOptionGroup::DocumentType, $document->type),
                'status' => $this->statusCell($status),
                'expires' => $document->expires_at?->format('M d, Y') ?? 'No expiry',
                'days_left' => $this->daysLeftCell($daysLeft, $filters->documentWindow),
                '_priority' => $priority[$status->value],
                '_sort' => $document->expires_at?->timestamp ?? PHP_INT_MAX,
            ];
        }

        usort($rows, fn (array $a, array $b): int => [$a['_priority'], $a['_sort']] <=> [$b['_priority'], $b['_sort']]);

        $rows = array_map(function (array $row): array {
            unset($row['_priority'], $row['_sort']);

            return $row;
        }, $rows);

        return [
            'type' => ReportType::ExpiringDocuments,
            'title' => 'Documents needing attention',
            'description' => ReportType::ExpiringDocuments->getDescription(),
            'icon' => ReportType::ExpiringDocuments->getIcon(),
            'color' => ReportType::ExpiringDocuments->getColor(),
            'columns' => [
                ['key' => 'provider', 'label' => 'Provider'],
                ['key' => 'practice', 'label' => 'Practice'],
                ['key' => 'document', 'label' => 'Document'],
                ['key' => 'status', 'label' => 'Status'],
                ['key' => 'expires', 'label' => 'Expires'],
                ['key' => 'days_left', 'label' => 'Days left', 'align' => 'right'],
            ],
            'rows' => $rows,
            'summary' => [
                $this->summaryStat('Needs attention', (string) array_sum($counts), 'Expired, expiring, missing', 'heroicon-o-document-minus', 'danger'),
                $this->summaryStat('Expired', (string) $counts[DocumentStatus::Expired->value], 'Past the expiry date', 'heroicon-o-x-circle', 'danger'),
                $this->summaryStat('Expiring', (string) $counts[DocumentStatus::Expiring->value], 'Within '.$filters->documentWindow.' days', 'heroicon-o-clock', 'warning'),
                $this->summaryStat('Missing', (string) $counts[DocumentStatus::Missing->value], 'Not on file', 'heroicon-o-question-mark-circle', 'gray'),
            ],
            'distribution' => $this->distribution([
                'Expired' => [$counts[DocumentStatus::Expired->value], 'danger'],
                'Expiring' => [$counts[DocumentStatus::Expiring->value], 'warning'],
                'Missing' => [$counts[DocumentStatus::Missing->value], 'gray'],
            ]),
            'note' => 'Status is evaluated against today and the selected '.$filters->documentWindow.'-day expiry window.',
            'total' => count($rows),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function attestationCompliance(ReportFilters $filters): array
    {
        $rows = [];
        $counts = [
            AttestationStatus::Overdue->value => 0,
            AttestationStatus::DueSoon->value => 0,
            AttestationStatus::Current->value => 0,
        ];
        $priority = [
            AttestationStatus::Overdue->value => 0,
            AttestationStatus::DueSoon->value => 1,
            AttestationStatus::Current->value => 2,
        ];

        foreach ($this->attestationQuery($filters)->get() as $attestation) {
            $provider = $attestation->provider;

            if ($provider === null) {
                continue;
            }

            $status = $attestation->resolveStatus();
            $daysLeft = (int) round(today()->diffInDays($attestation->due_at, false));

            $counts[$status->value]++;

            $rows[] = [
                'provider' => $provider->full_name,
                'practice' => $provider->practice?->name ?? '—',
                'attested' => $attestation->attested_at?->format('M d, Y') ?? 'Not attested',
                'due' => $attestation->due_at->format('M d, Y'),
                'status' => $this->statusCell($status),
                'days_left' => $this->daysLeftCell($daysLeft, 30),
                '_priority' => $priority[$status->value],
                '_sort' => $attestation->due_at->timestamp,
            ];
        }

        usort($rows, fn (array $a, array $b): int => [$a['_priority'], $a['_sort']] <=> [$b['_priority'], $b['_sort']]);

        $rows = array_map(function (array $row): array {
            unset($row['_priority'], $row['_sort']);

            return $row;
        }, $rows);

        $total = array_sum($counts);

        return [
            'type' => ReportType::AttestationCompliance,
            'title' => 'Attestation compliance',
            'description' => ReportType::AttestationCompliance->getDescription(),
            'icon' => ReportType::AttestationCompliance->getIcon(),
            'color' => ReportType::AttestationCompliance->getColor(),
            'columns' => [
                ['key' => 'provider', 'label' => 'Provider'],
                ['key' => 'practice', 'label' => 'Practice'],
                ['key' => 'attested', 'label' => 'Last attested'],
                ['key' => 'due', 'label' => 'Due'],
                ['key' => 'status', 'label' => 'Status'],
                ['key' => 'days_left', 'label' => 'Days left', 'align' => 'right'],
            ],
            'rows' => $rows,
            'summary' => [
                $this->summaryStat('Attestations', (string) $total, 'Tracked provider records', 'heroicon-o-shield-check', 'primary'),
                $this->summaryStat('Overdue', (string) $counts[AttestationStatus::Overdue->value], 'Action required now', 'heroicon-o-exclamation-circle', $counts[AttestationStatus::Overdue->value] > 0 ? 'danger' : 'success'),
                $this->summaryStat('Due soon', (string) $counts[AttestationStatus::DueSoon->value], 'Within 30 days', 'heroicon-o-clock', 'warning'),
                $this->summaryStat('Current', (string) $counts[AttestationStatus::Current->value], 'No action needed', 'heroicon-o-check-circle', 'success'),
            ],
            'distribution' => $this->distribution([
                'Overdue' => [$counts[AttestationStatus::Overdue->value], 'danger'],
                'Due soon' => [$counts[AttestationStatus::DueSoon->value], 'warning'],
                'Current' => [$counts[AttestationStatus::Current->value], 'success'],
            ]),
            'note' => 'Attestation status is recalculated from the due date: overdue after the due date, due soon within 30 days.',
            'total' => count($rows),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function specialistWorkload(ReportFilters $filters): array
    {
        $users = User::query()
            ->where('is_active', true)
            ->whereHas('roles')
            ->when($filters->specialistId, fn (Builder $query, int $id): Builder => $query->whereKey($id))
            ->orderBy('name')
            ->get(['id', 'name']);

        $userIds = $users->pluck('id');

        $taskStats = Task::query()
            ->whereIn('assigned_user_id', $userIds)
            ->whereIn('status', [TaskStatus::Open, TaskStatus::InProgress])
            ->selectRaw(
                'assigned_user_id, count(*) as open_tasks, sum(case when priority = ? then 1 else 0 end) as urgent_tasks, sum(case when due_at is not null and due_at < ? then 1 else 0 end) as overdue_tasks',
                [TaskPriority::Urgent->value, today()->toDateString()],
            )
            ->groupBy('assigned_user_id')
            ->get()
            ->keyBy('assigned_user_id');

        $providerStats = Provider::query()
            ->whereIn('assigned_user_id', $userIds)
            ->selectRaw('assigned_user_id, count(*) as total')
            ->groupBy('assigned_user_id')
            ->pluck('total', 'assigned_user_id');

        $enrollmentStats = Enrollment::query()
            ->join('providers', 'providers.id', '=', 'enrollments.provider_id')
            ->whereIn('providers.assigned_user_id', $userIds)
            ->whereIn('enrollments.status', [
                EnrollmentStage::Intake->value,
                EnrollmentStage::Verification->value,
                EnrollmentStage::Submitted->value,
            ])
            ->select('providers.assigned_user_id', DB::raw('count(*) as total'))
            ->groupBy('providers.assigned_user_id')
            ->pluck('total', 'providers.assigned_user_id');

        $rows = $users
            ->map(function (User $user) use ($taskStats, $providerStats, $enrollmentStats): array {
                $tasks = $taskStats->get($user->id);

                return [
                    'specialist' => $user->name,
                    'open_tasks' => (int) ($tasks->open_tasks ?? 0),
                    'urgent_tasks' => (int) ($tasks->urgent_tasks ?? 0),
                    'overdue_tasks' => (int) ($tasks->overdue_tasks ?? 0),
                    'providers' => (int) ($providerStats[$user->id] ?? 0),
                    'in_flight_enrollments' => (int) ($enrollmentStats[$user->id] ?? 0),
                ];
            })
            ->sortByDesc('open_tasks')
            ->values()
            ->all();

        $openTasks = array_sum(array_column($rows, 'open_tasks'));
        $urgentTasks = array_sum(array_column($rows, 'urgent_tasks'));
        $overdueTasks = array_sum(array_column($rows, 'overdue_tasks'));
        $unassignedTasks = Task::query()
            ->whereNull('assigned_user_id')
            ->whereIn('status', [TaskStatus::Open, TaskStatus::InProgress])
            ->count();

        $priorityCounts = Task::query()
            ->whereIn('status', [TaskStatus::Open, TaskStatus::InProgress])
            ->selectRaw('priority, count(*) as total')
            ->groupBy('priority')
            ->pluck('total', 'priority');

        return [
            'type' => ReportType::SpecialistWorkload,
            'title' => 'Specialist workload',
            'description' => ReportType::SpecialistWorkload->getDescription(),
            'icon' => ReportType::SpecialistWorkload->getIcon(),
            'color' => ReportType::SpecialistWorkload->getColor(),
            'columns' => [
                ['key' => 'specialist', 'label' => 'Specialist'],
                ['key' => 'open_tasks', 'label' => 'Open tasks', 'align' => 'right'],
                ['key' => 'urgent_tasks', 'label' => 'Urgent', 'align' => 'right'],
                ['key' => 'overdue_tasks', 'label' => 'Overdue', 'align' => 'right'],
                ['key' => 'providers', 'label' => 'Providers', 'align' => 'right'],
                ['key' => 'in_flight_enrollments', 'label' => 'In-flight enrollments', 'align' => 'right'],
            ],
            'rows' => $rows,
            'summary' => [
                $this->summaryStat('Open tasks', (string) $openTasks, count($rows).' specialists', 'heroicon-o-clipboard-document-list', 'primary'),
                $this->summaryStat('Urgent', (string) $urgentTasks, 'Needs immediate attention', 'heroicon-o-bolt', $urgentTasks > 0 ? 'danger' : 'success'),
                $this->summaryStat('Overdue', (string) $overdueTasks, 'Past the due date', 'heroicon-o-exclamation-circle', $overdueTasks > 0 ? 'warning' : 'success'),
                $this->summaryStat('Unassigned', (string) $unassignedTasks, 'Open work without an owner', 'heroicon-o-user-minus', $unassignedTasks > 0 ? 'warning' : 'success'),
            ],
            'distribution' => $this->distribution([
                'Low' => [(int) ($priorityCounts[TaskPriority::Low->value] ?? 0), 'gray'],
                'Medium' => [(int) ($priorityCounts[TaskPriority::Medium->value] ?? 0), 'info'],
                'High' => [(int) ($priorityCounts[TaskPriority::High->value] ?? 0), 'warning'],
                'Urgent' => [(int) ($priorityCounts[TaskPriority::Urgent->value] ?? 0), 'danger'],
            ]),
            'note' => 'Workload is a live snapshot of open and in-progress work. Only panel users with a role are listed.',
            'total' => count($rows),
        ];
    }

    /**
     * @return Builder<Provider>
     */
    private function providerQuery(ReportFilters $filters): Builder
    {
        return Provider::query()
            ->when($filters->practiceId, fn (Builder $query, int $id): Builder => $query->where('practice_id', $id))
            ->when($filters->specialistId, fn (Builder $query, int $id): Builder => $query->where('assigned_user_id', $id));
    }

    /**
     * @return Builder<Enrollment>
     */
    private function enrollmentQuery(ReportFilters $filters, string $periodColumn = 'created_at'): Builder
    {
        $query = Enrollment::query()
            ->when($filters->payerId, fn (Builder $builder, int $id): Builder => $builder->where('payer_id', $id))
            ->when($filters->specialistId, fn (Builder $builder, int $id): Builder => $builder->whereHas(
                'provider',
                fn (Builder $providerQuery): Builder => $providerQuery->where('assigned_user_id', $id),
            ))
            ->when($filters->practiceId, fn (Builder $builder, int $id): Builder => $builder->whereHas(
                'provider',
                fn (Builder $providerQuery): Builder => $providerQuery->where('practice_id', $id),
            ));

        return $filters->applyPeriod($query, $periodColumn);
    }

    /**
     * @return Builder<Document>
     */
    private function documentQuery(ReportFilters $filters): Builder
    {
        return Document::query()
            ->with(['provider:id,first_name,middle_name,last_name,suffix,practice_id,assigned_user_id', 'provider.practice:id,name'])
            ->when($filters->practiceId, fn (Builder $query, int $id): Builder => $query->whereHas(
                'provider',
                fn (Builder $providerQuery): Builder => $providerQuery->where('practice_id', $id),
            ))
            ->when($filters->specialistId, fn (Builder $query, int $id): Builder => $query->whereHas(
                'provider',
                fn (Builder $providerQuery): Builder => $providerQuery->where('assigned_user_id', $id),
            ));
    }

    /**
     * @return Builder<Document>
     */
    private function documentsNeedingAttention(ReportFilters $filters): Builder
    {
        $windowEnd = now()->addDays($filters->documentWindow)->endOfDay();

        return $this->documentQuery($filters)
            ->where('status', '!=', DocumentStatus::UnderReview->value)
            ->where(function (Builder $query) use ($windowEnd): void {
                $query
                    ->where('status', DocumentStatus::Missing->value)
                    ->orWhere(function (Builder $query) use ($windowEnd): void {
                        $query
                            ->whereNotNull('expires_at')
                            ->where('expires_at', '<=', $windowEnd);
                    });
            });
    }

    /**
     * @return Builder<Attestation>
     */
    private function attestationQuery(ReportFilters $filters): Builder
    {
        return Attestation::query()
            ->with(['provider:id,first_name,middle_name,last_name,suffix,practice_id,assigned_user_id', 'provider.practice:id,name'])
            ->when($filters->practiceId, fn (Builder $query, int $id): Builder => $query->whereHas(
                'provider',
                fn (Builder $providerQuery): Builder => $providerQuery->where('practice_id', $id),
            ))
            ->when($filters->specialistId, fn (Builder $query, int $id): Builder => $query->whereHas(
                'provider',
                fn (Builder $providerQuery): Builder => $providerQuery->where('assigned_user_id', $id),
            ));
    }

    /**
     * @return Builder<Task>
     */
    private function taskQuery(ReportFilters $filters): Builder
    {
        return Task::query()
            ->when($filters->specialistId, fn (Builder $query, int $id): Builder => $query->where('assigned_user_id', $id));
    }

    private function resolveDocumentStatus(Document $document, int $window): DocumentStatus
    {
        if ($document->status === DocumentStatus::Missing) {
            return DocumentStatus::Missing;
        }

        if ($document->expires_at === null) {
            return DocumentStatus::Valid;
        }

        if ($document->expires_at->isPast()) {
            return DocumentStatus::Expired;
        }

        if ($document->expires_at->lte(now()->addDays($window))) {
            return DocumentStatus::Expiring;
        }

        return DocumentStatus::Valid;
    }

    /**
     * @return array{label: string, value: string, hint: string, icon: string, color: string}
     */
    private function summaryStat(string $label, string $value, string $hint, string $icon, string $color): array
    {
        return compact('label', 'value', 'hint', 'icon', 'color');
    }

    /**
     * @param  array<string, array{0: int, 1: string}>  $parts
     * @return list<array{label: string, value: int, percent: float, color: string}>
     */
    private function distribution(array $parts): array
    {
        $total = array_sum(array_map(static fn (array $part): int => $part[0], $parts));

        return array_values(array_map(
            static fn (string $label, array $part): array => [
                'label' => $label,
                'value' => $part[0],
                'percent' => $total > 0 ? round(($part[0] / $total) * 100, 1) : 0.0,
                'color' => $part[1],
            ],
            array_keys($parts),
            array_values($parts),
        ));
    }

    /**
     * @return array{label: string, color: string}
     */
    private function rateCell(int $approved, int $decided): array
    {
        if ($decided === 0) {
            return ['label' => '—', 'color' => 'gray'];
        }

        $rate = (int) round(($approved / $decided) * 100);

        return [
            'label' => $rate.'%',
            'color' => $rate >= 75 ? 'success' : ($rate >= 50 ? 'warning' : 'danger'),
        ];
    }

    /**
     * @return array{label: string, color: string}
     */
    private function daysCell(float $days): array
    {
        return [
            'label' => number_format($days, 1).' days',
            'color' => $days <= 7 ? 'success' : ($days <= 14 ? 'info' : ($days <= 30 ? 'warning' : 'danger')),
        ];
    }

    /**
     * @return array{label: string, color: string}
     */
    private function daysLeftCell(?int $days, int $warningWindow): array
    {
        if ($days === null) {
            return ['label' => '—', 'color' => 'gray'];
        }

        if ($days < 0) {
            return ['label' => abs($days).' days ago', 'color' => 'danger'];
        }

        return [
            'label' => $days.' days',
            'color' => $days <= $warningWindow ? 'warning' : 'success',
        ];
    }

    /**
     * @return array{label: string, color: string}
     */
    private function statusCell(AttestationStatus|DocumentStatus $status): array
    {
        $color = match (true) {
            $status instanceof AttestationStatus => $status->getColor(),
            $status === DocumentStatus::Expired => 'danger',
            $status === DocumentStatus::Expiring => 'warning',
            $status === DocumentStatus::Missing => 'gray',
            $status === DocumentStatus::UnderReview => 'info',
            default => 'success',
        };

        return [
            'label' => Str::headline($status->value),
            'color' => $color,
        ];
    }

    private function percentOf(int $value, int $total): string
    {
        if ($total === 0) {
            return '0%';
        }

        return (int) round(($value / $total) * 100).'%';
    }

    /**
     * @param  array{label: string, color: string}  $cell
     */
    private function rateValue(array $cell): int
    {
        return (int) rtrim($cell['label'], '%');
    }
}

<?php

namespace App\Filament\Widgets;

use App\Enums\AttestationStatus;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class AttestationStatusChart extends ChartWidget
{
    protected static ?int $sort = 7;

    protected static bool $isLazy = false;

    protected ?string $heading = 'Attestation status';

    protected ?string $description = 'All attestations grouped by current status.';

    protected ?string $maxHeight = '280px';

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $counts = DB::table('attestations')
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $statuses = AttestationStatus::cases();

        $labels = [
            AttestationStatus::Current->value => 'Current',
            AttestationStatus::DueSoon->value => 'Due in 30 days',
            AttestationStatus::Overdue->value => 'Overdue',
        ];

        return [
            'datasets' => [
                [
                    'label' => 'Attestations',
                    'data' => array_map(
                        fn (AttestationStatus $status): int => (int) ($counts[$status->value] ?? 0),
                        $statuses,
                    ),
                    'backgroundColor' => [
                        '#10b981',
                        '#f59e0b',
                        '#ef4444',
                    ],
                    'borderWidth' => 2,
                    'borderColor' => '#ffffff',
                ],
            ],
            'labels' => array_map(
                fn (AttestationStatus $status): string => $labels[$status->value],
                $statuses,
            ),
        ];
    }

    public function getChartAssistiveContent(): string
    {
        $data = $this->getCachedData();
        $counts = [];

        foreach ($data['labels'] as $index => $label) {
            $counts[] = "{$label}: {$data['datasets'][0]['data'][$index]}";
        }

        return 'Attestations by status. '.implode(', ', $counts).'.';
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => 'bottom',
                ],
            ],
        ];
    }
}

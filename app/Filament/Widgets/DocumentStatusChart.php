<?php

namespace App\Filament\Widgets;

use App\Enums\DocumentStatus;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DocumentStatusChart extends ChartWidget
{
    protected static ?int $sort = 5;

    protected static bool $isLazy = false;

    protected ?string $heading = 'Document compliance';

    protected ?string $description = 'Every tracked document grouped by its current status.';

    protected ?string $maxHeight = '280px';

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $counts = DB::table('documents')
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statuses = DocumentStatus::cases();

        return [
            'datasets' => [
                [
                    'label' => 'Documents',
                    'data' => array_map(
                        fn (DocumentStatus $status): int => (int) ($counts[$status->value] ?? 0),
                        $statuses,
                    ),
                    'backgroundColor' => [
                        '#10b981',
                        '#f59e0b',
                        '#ef4444',
                        '#94a3b8',
                        '#3b82f6',
                    ],
                    'borderWidth' => 0,
                    'cutout' => '62%',
                ],
            ],
            'labels' => array_map(
                fn (DocumentStatus $status): string => Str::headline($status->value),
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

        return 'Documents by status. '.implode(', ', $counts).'.';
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
                    'position' => 'bottom',
                ],
            ],
        ];
    }
}

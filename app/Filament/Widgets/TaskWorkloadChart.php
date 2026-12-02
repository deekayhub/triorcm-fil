<?php

namespace App\Filament\Widgets;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TaskWorkloadChart extends ChartWidget
{
    protected static ?int $sort = 6;

    protected static bool $isLazy = false;

    protected ?string $heading = 'Open task workload';

    protected ?string $description = 'Open and in-progress tasks grouped by priority.';

    protected ?string $maxHeight = '280px';

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $counts = DB::table('tasks')
            ->selectRaw('priority, COUNT(*) as total')
            ->whereIn('status', [
                TaskStatus::Open->value,
                TaskStatus::InProgress->value,
            ])
            ->groupBy('priority')
            ->pluck('total', 'priority');

        $priorities = TaskPriority::cases();

        return [
            'datasets' => [
                [
                    'label' => 'Open tasks',
                    'data' => array_map(
                        fn (TaskPriority $priority): int => (int) ($counts[$priority->value] ?? 0),
                        $priorities,
                    ),
                    'backgroundColor' => [
                        '#94a3b8',
                        '#3b82f6',
                        '#f59e0b',
                        '#ef4444',
                    ],
                    'borderWidth' => 0,
                    'borderRadius' => 6,
                ],
            ],
            'labels' => array_map(
                fn (TaskPriority $priority): string => Str::headline($priority->value),
                $priorities,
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

        return 'Open tasks by priority. '.implode(', ', $counts).'.';
    }

    protected function getType(): string
    {
        return 'bar';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => [
                    'display' => false,
                ],
            ],
            'scales' => [
                'x' => [
                    'grid' => [
                        'display' => false,
                    ],
                ],
                'y' => [
                    'beginAtZero' => true,
                    'ticks' => [
                        'precision' => 0,
                    ],
                ],
            ],
        ];
    }
}

<?php

namespace App\Filament\Widgets;

use App\Models\Enrollment;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class EnrollmentTrendChart extends ChartWidget
{
    protected static ?int $sort = 4;

    protected static bool $isLazy = false;

    protected ?string $heading = 'Enrollment volume';

    protected ?string $description = 'New enrollments opened over the last six months.';

    protected ?string $maxHeight = '280px';

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $months = collect(range(5, 0))
            ->map(fn (int $offset): Carbon => now()->subMonths($offset)->startOfMonth());

        $counts = Enrollment::query()
            ->where('created_at', '>=', $months->first())
            ->get(['created_at'])
            ->countBy(fn (Enrollment $enrollment): string => $enrollment->created_at->format('Y-m'));

        return [
            'datasets' => [
                [
                    'label' => 'New enrollments',
                    'data' => $months
                        ->map(fn (Carbon $month): int => (int) ($counts[$month->format('Y-m')] ?? 0))
                        ->all(),
                    'backgroundColor' => 'rgba(37, 99, 235, 0.12)',
                    'borderColor' => '#2563eb',
                    'fill' => true,
                    'tension' => 0.35,
                ],
            ],
            'labels' => $months->map(fn (Carbon $month): string => $month->format('M Y'))->all(),
        ];
    }

    public function getChartAssistiveContent(): string
    {
        $data = $this->getCachedData();

        $counts = [];

        foreach ($data['labels'] as $index => $label) {
            $counts[] = "{$label}: {$data['datasets'][0]['data'][$index]}";
        }

        return 'New enrollments by month. '.implode(', ', $counts).'.';
    }

    protected function getType(): string
    {
        return 'line';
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

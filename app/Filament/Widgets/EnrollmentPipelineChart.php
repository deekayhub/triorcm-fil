<?php

namespace App\Filament\Widgets;

use App\Enums\EnrollmentStage;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EnrollmentPipelineChart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected static bool $isLazy = false;

    protected ?string $heading = 'Enrollment pipeline';

    protected ?string $description = 'Where every payer enrollment currently sits.';

    protected ?string $maxHeight = '280px';

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $counts = DB::table('enrollments')
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $stages = EnrollmentStage::cases();

        return [
            'datasets' => [
                [
                    'label' => 'Enrollments',
                    'data' => array_map(
                        fn (EnrollmentStage $stage): int => (int) ($counts[$stage->value] ?? 0),
                        $stages,
                    ),
                    'backgroundColor' => [
                        '#64748b',
                        '#f59e0b',
                        '#3b82f6',
                        '#10b981',
                        '#ef4444',
                    ],
                    'borderWidth' => 0,
                    'cutout' => '62%',
                ],
            ],
            'labels' => array_map(
                fn (EnrollmentStage $stage): string => Str::headline($stage->value),
                $stages,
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

        return 'Enrollments by status. '.implode(', ', $counts).'.';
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

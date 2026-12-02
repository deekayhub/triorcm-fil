<?php

namespace App\Filament\Widgets;

use App\Enums\ProviderStatus;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProviderStatusChart extends ChartWidget
{
    protected static ?int $sort = 7;

    protected static bool $isLazy = false;

    protected ?string $heading = 'Provider mix';

    protected ?string $description = 'Providers grouped by onboarding status.';

    protected ?string $maxHeight = '280px';

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $counts = DB::table('providers')
            ->whereNull('deleted_at')
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statuses = ProviderStatus::cases();

        return [
            'datasets' => [
                [
                    'label' => 'Providers',
                    'data' => array_map(
                        fn (ProviderStatus $status): int => (int) ($counts[$status->value] ?? 0),
                        $statuses,
                    ),
                    'backgroundColor' => [
                        '#10b981',
                        '#f59e0b',
                        '#94a3b8',
                    ],
                    'borderWidth' => 0,
                    'cutout' => '62%',
                ],
            ],
            'labels' => array_map(
                fn (ProviderStatus $status): string => Str::headline($status->value),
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

        return 'Providers by status. '.implode(', ', $counts).'.';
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

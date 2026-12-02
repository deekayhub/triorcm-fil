<?php

namespace App\Filament\Widgets;

use App\Enums\LoginEventStatus;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class LoginChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected static bool $isLazy = false;

    protected ?string $heading = 'Sign-in activity';

    protected ?string $maxHeight = '280px';

    public ?string $filter = '7d';

    public function getDescription(): string
    {
        return $this->filter === '30d'
            ? 'Successful and failed sign-ins over the last 30 days.'
            : 'Successful and failed sign-ins over the last 7 days.';
    }

    /**
     * @return array<string, string>
     */
    protected function getFilters(): ?array
    {
        return [
            '7d' => 'Last 7 days',
            '30d' => 'Last 30 days',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $days = $this->filter === '30d' ? 30 : 7;
        $start = now()->subDays($days - 1)->startOfDay();
        $end = now()->endOfDay();

        $events = DB::table('login_events')
            ->selectRaw('DATE(created_at) as day, status, COUNT(*) as total')
            ->whereBetween('created_at', [$start, $end])
            ->groupByRaw('DATE(created_at), status')
            ->get()
            ->groupBy('day');

        $dates = collect(range($days - 1, 0))
            ->map(fn (int $offset): Carbon => now()->subDays($offset)->startOfDay());

        return [
            'datasets' => [
                [
                    'label' => 'Successful',
                    'data' => $dates->map(fn (Carbon $date): int => (int) ($events->get($date->toDateString())?->firstWhere('status', LoginEventStatus::Success->value)->total ?? 0))->all(),
                    'backgroundColor' => 'rgba(37, 99, 235, 0.12)',
                    'borderColor' => '#2563eb',
                    'fill' => true,
                    'tension' => 0.35,
                ],
                [
                    'label' => 'Failed',
                    'data' => $dates->map(fn (Carbon $date): int => (int) ($events->get($date->toDateString())?->firstWhere('status', LoginEventStatus::Failed->value)->total ?? 0))->all(),
                    'backgroundColor' => 'rgba(220, 38, 38, 0.08)',
                    'borderColor' => '#dc2626',
                    'fill' => false,
                    'tension' => 0.35,
                ],
            ],
            'labels' => $dates->map(fn (Carbon $date): string => $date->format('M j'))->all(),
        ];
    }

    public function getChartAssistiveContent(): string
    {
        $data = $this->getCachedData();

        $successful = array_sum($data['datasets'][0]['data']);
        $failed = array_sum($data['datasets'][1]['data']);

        return "Successful sign-ins: {$successful}. Failed sign-ins: {$failed}.";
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
                    'display' => true,
                    'position' => 'bottom',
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

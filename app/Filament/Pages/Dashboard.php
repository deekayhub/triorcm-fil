<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\DocumentStatusChart;
use App\Filament\Widgets\ProviderStatusChart;
use BackedEnum;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-home';

    protected static ?string $navigationLabel = 'Dashboard';

    protected static ?string $title = 'Dashboard';

    protected ?string $subheading = '';

    protected static ?int $navigationSort = 1;

    public function getWidgets(): array
    {
        return array_values(array_filter(
            parent::getWidgets(),
            fn (mixed $widget): bool => ! in_array($widget, [DocumentStatusChart::class, ProviderStatusChart::class], true),
        ));
    }
}

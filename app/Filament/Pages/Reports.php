<?php

namespace App\Filament\Pages;

use App\Enums\ReportType;
use App\Filament\Reports\ReportBuilder;
use App\Filament\Reports\ReportExporter;
use App\Filament\Reports\ReportFilters;
use App\Models\Payer;
use App\Models\Practice;
use App\Models\Setting;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class Reports extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

    protected static string|UnitEnum|null $navigationGroup = 'Insights';

    protected static ?string $navigationLabel = 'Reports';

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'Reports';

    protected ?string $subheading = 'Filter the credentialing network, review live performance, and export any view.';

    protected string $view = 'filament.pages.reports';

    public string $period = '90d';

    public string $payerId = '';

    public string $practiceId = '';

    public string $specialistId = '';

    public string $documentWindow = '60';

    public string $activeReport = ReportType::ProviderPipeline->value;

    public function mount(): void
    {
        $this->documentWindow = $this->normaliseDocumentWindow(
            Setting::get('documents', [])['expiry_window'] ?? 60,
        );

        $types = $this->reportTypes();
        $this->activeReport = ($types[0] ?? ReportType::ProviderPipeline)->value;
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->hasAnyRole([
            'Super Admin',
            'Admin',
            'Credentialing Manager',
            'Specialist',
            'Read-only',
        ]) ?? false;
    }

    /**
     * Reports visible to the signed-in user, in tab order.
     *
     * @return list<ReportType>
     */
    public function reportTypes(): array
    {
        return ReportType::visibleFor(auth()->user());
    }

    public function activeReportType(): ReportType
    {
        $type = ReportType::tryFrom($this->activeReport);

        if ($type !== null && $type->isVisibleTo(auth()->user())) {
            return $type;
        }

        return $this->reportTypes()[0] ?? ReportType::ProviderPipeline;
    }

    /**
     * @return array<string, mixed>
     */
    public function report(): array
    {
        return app(ReportBuilder::class)->build($this->activeReportType(), $this->filters());
    }

    /**
     * @return list<array{label: string, value: string, hint: string, icon: string, color: string}>
     */
    public function overview(): array
    {
        return app(ReportBuilder::class)->overview($this->filters());
    }

    public function filters(): ReportFilters
    {
        return new ReportFilters(
            period: array_key_exists($this->period, ReportFilters::periodOptions())
                ? $this->period
                : '90d',
            payerId: $this->numericId($this->payerId),
            practiceId: $this->numericId($this->practiceId),
            specialistId: $this->numericId($this->specialistId),
            documentWindow: max(7, min(365, (int) $this->documentWindow)),
        );
    }

    /**
     * @return array<int, string>
     */
    public function payerOptions(): array
    {
        return Payer::query()->orderBy('name')->pluck('name', 'id')->all();
    }

    /**
     * @return array<int, string>
     */
    public function practiceOptions(): array
    {
        return Practice::query()->orderBy('name')->pluck('name', 'id')->all();
    }

    /**
     * @return array<int, string>
     */
    public function specialistOptions(): array
    {
        return User::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * @return array<string, string>
     */
    public function periodOptions(): array
    {
        return ReportFilters::periodOptions();
    }

    /**
     * @return array<string, string>
     */
    public function documentWindowOptions(): array
    {
        $options = [
            '30' => '30 days',
            '60' => '60 days',
            '90' => '90 days',
            '120' => '120 days',
        ];

        if (! array_key_exists($this->documentWindow, $options)) {
            $options[$this->documentWindow] = $this->documentWindow.' days';
        }

        return $options;
    }

    /**
     * Human-readable active filter values shown below the filter controls.
     *
     * @return list<string>
     */
    public function appliedFilters(): array
    {
        $filters = $this->filters();
        $chips = [$filters->periodLabel()];

        if ($filters->payerId !== null) {
            $chips[] = 'Payer: '.($this->payerOptions()[$filters->payerId] ?? 'Unknown');
        }

        if ($filters->practiceId !== null) {
            $chips[] = 'Practice: '.($this->practiceOptions()[$filters->practiceId] ?? 'Unknown');
        }

        if ($filters->specialistId !== null) {
            $chips[] = 'Specialist: '.($this->specialistOptions()[$filters->specialistId] ?? 'Unknown');
        }

        $chips[] = $filters->documentWindow.'-day expiry window';

        return $chips;
    }

    public function resetFilters(): void
    {
        $this->period = '90d';
        $this->payerId = '';
        $this->practiceId = '';
        $this->specialistId = '';
        $this->documentWindow = $this->normaliseDocumentWindow(
            Setting::get('documents', [])['expiry_window'] ?? 60,
        );
    }

    public function updated(string $property): void
    {
        if ($property === 'activeReport' && ! $this->activeReportType()->isVisibleTo(auth()->user())) {
            $types = $this->reportTypes();
            $this->activeReport = ($types[0] ?? ReportType::ProviderPipeline)->value;
        }

        if ($property === 'documentWindow') {
            $window = $this->normaliseDocumentWindow($this->documentWindow);

            if ($window !== $this->documentWindow) {
                $this->documentWindow = $window;
            }
        }
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportCsv')
                ->label('Export CSV')
                ->icon('heroicon-m-arrow-down-tray')
                ->color('gray')
                ->action(fn (): StreamedResponse => ReportExporter::csvDownload($this->report())),
            Action::make('exportXlsx')
                ->label('Export Excel')
                ->icon('heroicon-m-table-cells')
                ->color('primary')
                ->action(fn (): StreamedResponse => ReportExporter::xlsxDownload($this->report())),
        ];
    }

    private function numericId(string $value): ?int
    {
        return filled($value) ? (int) $value : null;
    }

    private function normaliseDocumentWindow(mixed $value): string
    {
        $window = (int) $value;

        return (string) ($window >= 7 ? min(365, $window) : 60);
    }
}

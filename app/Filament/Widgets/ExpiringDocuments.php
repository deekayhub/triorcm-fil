<?php

namespace App\Filament\Widgets;

use App\Enums\DocumentStatus;
use App\Enums\MasterOptionGroup;
use App\Filament\Resources\Documents\DocumentResource;
use App\Models\Document;
use App\Models\MasterOption;
use Filament\Actions\Action;
use Filament\Support\Enums\IconPosition;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class ExpiringDocuments extends TableWidget
{
    protected static ?int $sort = 8;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        $documentTypes = MasterOption::labelsFor(MasterOptionGroup::DocumentType);

        return $table
            ->query(fn (): Builder => Document::query()
                ->whereIn('status', [
                    DocumentStatus::Expiring,
                    DocumentStatus::Expired,
                    DocumentStatus::Missing,
                ])
                ->with('provider')
                ->limit(10))
            ->heading('Documents requiring attention')
            ->description('The 10 most urgent expired, expiring, and missing documents.')
            ->headerActions([
                Action::make('viewAll')
                    ->label('View all documents')
                    ->url(DocumentResource::getUrl('index'))
                    ->link()
                    ->icon('heroicon-m-arrow-up-right')
                    ->iconPosition(IconPosition::After),
            ])
            ->columns([
                TextColumn::make('provider.full_name')
                    ->label('Provider')
                    ->searchable()
                    ->sortable()
                    ->wrap()
                    ->limit(30),
                TextColumn::make('type')
                    ->label('Document')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => $documentTypes[$state] ?? Str::headline($state ?? ''))
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->sortable()
                    ->color(fn (DocumentStatus $state): string => match ($state) {
                        DocumentStatus::Valid => 'success',
                        DocumentStatus::Expiring => 'warning',
                        DocumentStatus::Expired => 'danger',
                        DocumentStatus::Missing => 'gray',
                        DocumentStatus::UnderReview => 'info',
                    }),
                TextColumn::make('expires_at')
                    ->label('Expires')
                    ->date('M d, Y')
                    ->placeholder('No expiry on file')
                    ->sortable()
                    ->color(fn (Document $record): ?string => match (true) {
                        $record->expires_at === null => 'gray',
                        $record->expires_at->isPast() => 'danger',
                        $record->expires_at->lte(now()->addDays(30)) => 'warning',
                        default => 'success',
                    }),
            ])
            ->defaultSort('expires_at')
            ->paginated(false)
            ->searchable(false)
            ->emptyStateHeading('No documents need attention')
            ->emptyStateDescription('Every tracked document is valid and on file.')
            ->emptyStateIcon('heroicon-o-document-check');
    }
}

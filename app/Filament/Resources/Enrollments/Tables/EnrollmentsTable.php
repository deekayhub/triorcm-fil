<?php

namespace App\Filament\Resources\Enrollments\Tables;

use App\Enums\EnrollmentStage;
use App\Filament\Resources\Providers\ProviderResource;
use App\Models\Enrollment;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EnrollmentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('provider.full_name')
                    ->label('Provider')
                    ->weight('medium')
                    ->placeholder('—')
                    ->limit(24)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query
                        ->whereHas('provider', fn (Builder $inner) => $inner
                            ->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhere('npi', 'like', "%{$search}%")))
                    ->url(fn (Enrollment $record): ?string => $record->provider
                        ? ProviderResource::getUrl('view', ['record' => $record->provider])
                        : null),

                TextColumn::make('provider_id')
                    ->label('Provider ID')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('payer.name')
                    ->label('Payer')
                    ->searchable()
                    ->placeholder('—')
                    ->limit(24)
                    ->tooltip(fn (?string $state): ?string => $state),

                TextColumn::make('status')
                    ->badge()
                    ->sortable(),

                TextColumn::make('tracking_number')
                    ->label('Tracking number')
                    ->searchable()
                    ->copyable()
                    ->placeholder('—')
                    ->limit(16)
                    ->tooltip(fn (?string $state): ?string => $state),

                TextColumn::make('submitted_at')
                    ->label('Submitted')
                    ->date('M d, Y')
                    ->placeholder('—')
                    ->sortable(),

                TextColumn::make('approved_at')
                    ->label('Approved')
                    ->date('M d, Y')
                    ->placeholder('—')
                    ->sortable(),

                TextColumn::make('effective_date')
                    ->label('Effective')
                    ->date('M d, Y')
                    ->placeholder('—')
                    ->sortable(),

                TextColumn::make('re_credentialing_date')
                    ->label('Re-credentialing')
                    ->date('M d, Y')
                    ->placeholder('—')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(EnrollmentStage::options()),

                SelectFilter::make('payer_id')
                    ->label('Payer')
                    ->relationship('payer', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}

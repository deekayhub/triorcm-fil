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

                TextColumn::make('payer.name')
                    ->label('Payer')
                    ->searchable()
                    ->placeholder('—')
                    ->limit(24)
                    ->tooltip(fn (?string $state): ?string => $state),

                TextColumn::make('stage')
                    ->badge()
                    ->sortable(),

                TextColumn::make('reference_no')
                    ->label('Reference no')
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

                TextColumn::make('assignedUser.name')
                    ->label('Assigned to')
                    ->searchable()
                    ->placeholder('Unassigned')
                    ->limit(16)
                    ->tooltip(fn (?string $state): ?string => $state),
            ])
            ->filters([
                SelectFilter::make('stage')
                    ->label('Stage')
                    ->options(EnrollmentStage::options()),

                SelectFilter::make('payer_id')
                    ->label('Payer')
                    ->relationship('payer', 'name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('assigned_user_id')
                    ->label('Assigned specialist')
                    ->relationship('assignedUser', 'name')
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

<?php

namespace App\Filament\Resources\Attestations\Tables;

use App\Enums\AttestationStatus;
use App\Filament\Resources\Attestations\Actions\MarkAttestedAction;
use App\Filament\Resources\Attestations\Exports\AttestationExporter;
use App\Filament\Resources\Providers\ProviderResource;
use App\Models\Attestation;
use App\Models\Provider;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ExportAction;
use Filament\Actions\Exports\Enums\ExportFormat;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AttestationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('due_at')
            ->columns([
                TextColumn::make('provider.full_name')
                    ->label('Provider')
                    ->weight('medium')
                    ->placeholder('—')
                    ->limit(28)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query
                        ->whereHas('provider', fn (Builder $inner) => $inner
                            ->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhere('npi', 'like', "%{$search}%")))
                    ->url(fn (Attestation $record): ?string => $record->provider
                        ? ProviderResource::getUrl('view', ['record' => $record->provider])
                        : null),

                TextColumn::make('status')
                    ->badge()
                    ->sortable(),

                TextColumn::make('due_at')
                    ->label('Due')
                    ->date('M d, Y')
                    ->sortable()
                    ->color(fn (Attestation $record): string => $record->status->getColor()),

                TextColumn::make('attested_at')
                    ->label('Last attested')
                    ->date('M d, Y')
                    ->placeholder('Not attested')
                    ->sortable(),

                TextColumn::make('attestedBy.name')
                    ->label('Attested by')
                    ->placeholder('Not recorded')
                    ->limit(20)
                    ->tooltip(fn (?string $state): ?string => $state),

                TextColumn::make('profile')
                    ->label('Profile')
                    ->limit(30)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('notes')
                    ->label('Notes')
                    ->limit(40)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime('M d, Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(AttestationStatus::options()),

                SelectFilter::make('provider_id')
                    ->label('Provider')
                    ->relationship('provider', 'first_name')
                    ->getOptionLabelFromRecordUsing(fn (Provider $record): string => $record->full_name)
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                EditAction::make(),
                MarkAttestedAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                ExportAction::make()
                    ->label('Export XLSX')
                    ->exporter(AttestationExporter::class)
                    ->formats([ExportFormat::Xlsx])
                    ->modifyQueryUsing(function (Builder $query): Builder {
                        activity()
                            ->causedBy(auth()->user())
                            ->log('exported attestations XLSX ('.$query->toBase()->getCountForPagination().' rows)');

                        return $query;
                    }),

                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}

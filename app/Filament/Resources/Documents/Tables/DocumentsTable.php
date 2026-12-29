<?php

namespace App\Filament\Resources\Documents\Tables;

use App\Enums\MasterOptionGroup;
use App\Models\Document;
use App\Models\MasterOption;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class DocumentsTable
{
    public static function configure(Table $table): Table
    {
        $documentTypeLabels = MasterOption::labelsFor(MasterOptionGroup::DocumentType);

        return $table
            ->columns([
                TextColumn::make('type')
                    ->label('Type')
                    ->formatStateUsing(fn (?string $state): string => $documentTypeLabels[$state] ?? $state ?? '—')
                    ->sortable(),

                BadgeColumn::make('status')
                    ->label('Status'),

                TextColumn::make('provider')
                    ->label('Provider')
                    ->getStateUsing(fn (Document $record): string => trim(($record->provider?->first_name ?? '').' '.($record->provider?->last_name ?? '')) ?: '—')
                    ->searchable(['provider.first_name', 'provider.last_name']),

                TextColumn::make('issued_at')
                    ->label('Issued At')
                    ->dateTime(),

                TextColumn::make('expires_at')
                    ->label('Expires At')
                    ->dateTime(),

                TextColumn::make('uploadedBy.name')
                    ->label('Uploaded By')
                    ->placeholder('—'),

                TextColumn::make('created_at')
                    ->label('Created At')
                    ->dateTime(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Type')
                    ->options(fn (): array => MasterOption::optionsFor(MasterOptionGroup::DocumentType)),

                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'valid' => 'Valid',
                        'expiring' => 'Expiring (within 60 days)',
                        'expired' => 'Expired',
                        'missing' => 'Missing',
                        'under_review' => 'Under Review',
                    ]),
            ])
            ->emptyStateActions([]);
    }
}

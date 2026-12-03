<?php

namespace App\Filament\Resources\Payers\Tables;

use App\Enums\PayerType;
use App\Filament\Resources\Providers\ProviderResource;
use App\Models\Payer;
use App\Models\Provider;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class PayersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('type')
                    ->badge()
                    ->searchable()
                    ->sortable()
                    ->color(fn (PayerType $state): string => match ($state) {
                        PayerType::Commercial => 'success',
                        PayerType::Medicare => 'info',
                        PayerType::Medicaid => 'warning',
                        PayerType::Marketplace => 'gray',
                        PayerType::Other => 'gray',
                    }),
                TextColumn::make('contact_email')
                    ->label('Email')
                    ->searchable()
                    ->copyable()
                    ->limit(30)
                    ->tooltip(fn (string $state): string => $state),
                TextColumn::make('contact_phone')
                    ->label('Phone')
                    ->searchable()
                    ->copyable()
                    ->limit(16)
                    ->placeholder('—')
                    ->tooltip(fn (?string $state): ?string => $state),
                TextColumn::make('portal_url')
                    ->label('Portal')
                    ->searchable()
                    ->url(fn (?string $state): ?string => $state)
                    ->openUrlInNewTab()
                    ->placeholder('—')
                    ->limit(22)
                    ->tooltip(fn (?string $state): ?string => $state),
                TextColumn::make('enrollments.provider.full_name')
                    ->label('Enrollments')
                    ->listWithLineBreaks()
                    ->limitList(3)
                    ->expandableLimitedList()
                    ->distinctList()
                    ->placeholder('No enrollments')
                    ->description(function (Payer $record): ?string {
                        $count = $record->enrollments->count();

                        return $count > 0
                            ? $count.' '.Str::plural('enrollment', $count)
                            : null;
                    })
                    ->url(fn (Provider $relatedRecord): string => ProviderResource::getUrl('view', ['record' => $relatedRecord])),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Payer type')
                    ->options(PayerType::class),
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

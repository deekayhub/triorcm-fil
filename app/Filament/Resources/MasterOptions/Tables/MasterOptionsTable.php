<?php

namespace App\Filament\Resources\MasterOptions\Tables;

use App\Enums\MasterOptionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class MasterOptionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('group')
            ->columns([
                TextColumn::make('name')
                    ->label('Option')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),

                TextColumn::make('group')
                    ->label('Group')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => MasterOptionGroup::tryFrom($state)?->getLabel() ?? Str::headline($state))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('value')
                    ->label('Stored value')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('sort_order')
                    ->label('Sort order')
                    ->numeric()
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('group')
                    ->label('Group')
                    ->options(MasterOptionGroup::options()),

                TernaryFilter::make('is_active')
                    ->label('Active'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}

<?php

namespace App\Filament\Resources\Payers\RelationManagers;

use App\Enums\EnrollmentStage;
use App\Models\Provider;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EnrollmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'enrollments';

    protected static ?string $title = 'Enrollments';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Enrollment details')
                    ->description('Choose the provider and track this payer enrollment.')
                    ->columns(2)
                    ->schema([
                        Select::make('provider_id')
                            ->label('Provider')
                            ->relationship('provider', 'first_name')
                            ->getOptionLabelFromRecordUsing(
                                fn (Provider $record): string => "{$record->full_name} · NPI {$record->npi}"
                            )
                            ->searchable(['first_name', 'last_name', 'npi'])
                            ->preload()
                            ->required(),

                        Select::make('stage')
                            ->options(EnrollmentStage::class)
                            ->default(EnrollmentStage::Intake->value)
                            ->required(),

                        Select::make('assigned_user_id')
                            ->label('Assigned specialist')
                            ->relationship('assignedUser', 'name')
                            ->searchable()
                            ->preload()
                            ->placeholder('Unassigned'),

                        TextInput::make('reference_no')
                            ->label('Reference number')
                            ->maxLength(255)
                            ->placeholder('e.g. REF12345678'),
                    ]),

                Section::make('Key dates')
                    ->description('Leave a date blank until that step has happened.')
                    ->columns(3)
                    ->schema([
                        DatePicker::make('submitted_at')
                            ->label('Submitted')
                            ->maxDate(today()),

                        DatePicker::make('approved_at')
                            ->label('Approved')
                            ->maxDate(today()),

                        DatePicker::make('effective_date')
                            ->label('Effective date'),
                    ]),

                Section::make('Notes')
                    ->schema([
                        Textarea::make('notes')
                            ->hiddenLabel()
                            ->rows(3)
                            ->maxLength(5000),
                    ]),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->recordTitleAttribute('reference_no')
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
                            ->orWhere('npi', 'like', "%{$search}%"))),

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
                    ->placeholder('Unassigned')
                    ->limit(16)
                    ->tooltip(fn (?string $state): ?string => $state),
            ])
            ->filters([
                SelectFilter::make('stage')
                    ->label('Stage')
                    ->options(EnrollmentStage::options()),

                SelectFilter::make('assigned_user_id')
                    ->label('Assigned specialist')
                    ->relationship('assignedUser', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->headerActions([
                CreateAction::make(),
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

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

                        Select::make('status')
                            ->options(EnrollmentStage::class)
                            ->default(EnrollmentStage::Intake->value)
                            ->required()
                            ->helperText('The current status of the payer enrollment process.'),

                        TextInput::make('tracking_number')
                            ->label('Tracking number')
                            ->maxLength(255)
                            ->placeholder('e.g. TRK12345678')
                            ->helperText('The payer’s tracking or confirmation number.'),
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

                        DatePicker::make('re_credentialing_date')
                            ->label('Re-credentialing date')
                            ->helperText('When the provider must re-credential with this payer.'),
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
            ->recordTitleAttribute('tracking_number')
            ->columns([
                TextColumn::make('provider_id')
                    ->label('Provider ID')
                    ->searchable()
                    ->sortable(),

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

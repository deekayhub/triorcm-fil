<?php

namespace App\Filament\Resources\Attestations\Schemas;

use App\Enums\AttestationStatus;
use App\Models\Provider;
use App\Models\Setting;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Carbon;

class AttestationForm
{
    public static function configure(Schema $schema): Schema
    {
        $cycleDays = (int) Setting::get('attestation.cycle_days', 120);

        return $schema
            ->components([
                Section::make('Attestation Details')
                    ->description('The status is calculated automatically from the due date.')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('provider_id')
                            ->label('Provider')
                            ->relationship('provider', 'first_name')
                            ->getOptionLabelFromRecordUsing(fn (Provider $record): string => $record->full_name)
                            ->searchable(['first_name', 'last_name', 'npi'])
                            ->preload()
                            ->required(),

                        Select::make('status')
                            ->options(AttestationStatus::class)
                            ->default(AttestationStatus::Current->value)
                            ->disabled()
                            ->dehydrated(false)
                            ->helperText('Current, due soon (within 30 days), or overdue.'),

                        DatePicker::make('attested_at')
                            ->label('Attested at')
                            ->default(today())
                            ->maxDate(today())
                            ->live()
                            ->afterStateUpdated(function (mixed $state, Set $set) use ($cycleDays): void {
                                if (blank($state)) {
                                    return;
                                }

                                $set(
                                    'due_at',
                                    Carbon::parse($state)
                                        ->addDays($cycleDays)
                                        ->toDateString(),
                                );
                            }),

                        DatePicker::make('due_at')
                            ->label('Next attestation due')
                            ->default(today()->addDays($cycleDays))
                            ->helperText("Defaults to the attested date plus {$cycleDays} days.")
                            ->required(),

                        Select::make('attested_by')
                            ->label('Attested by')
                            ->relationship('attestedBy', 'name')
                            ->default(fn (): ?int => auth()->id())
                            ->searchable()
                            ->preload()
                            ->placeholder('Not recorded'),

                        TextInput::make('profile')
                            ->label('Profile')
                            ->maxLength(255),

                        Textarea::make('notes')
                            ->label('Notes')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}

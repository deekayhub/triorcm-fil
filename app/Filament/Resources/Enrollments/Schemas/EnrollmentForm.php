<?php

namespace App\Filament\Resources\Enrollments\Schemas;

use App\Enums\EnrollmentStage;
use App\Models\Provider;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class EnrollmentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Enrollment details')
                    ->description('Link this enrollment to a provider and payer, then track its current stage.')
                    ->icon(Heroicon::OutlinedClipboardDocumentCheck)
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

                        Select::make('payer_id')
                            ->label('Payer')
                            ->relationship('payer', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),

                        Select::make('stage')
                            ->options(EnrollmentStage::class)
                            ->default(EnrollmentStage::Intake->value)
                            ->required()
                            ->helperText('The current step in the payer enrollment process.'),

                        Select::make('assigned_user_id')
                            ->label('Assigned specialist')
                            ->relationship('assignedUser', 'name')
                            ->searchable()
                            ->preload()
                            ->placeholder('Unassigned'),

                        TextInput::make('reference_no')
                            ->label('Reference number')
                            ->maxLength(255)
                            ->placeholder('e.g. REF12345678')
                            ->helperText('The payer’s tracking or confirmation number.')
                            ->columnSpanFull(),
                    ]),

                Section::make('Key dates')
                    ->description('Leave a date blank until that step has happened.')
                    ->icon(Heroicon::OutlinedCalendarDays)
                    ->columns(3)
                    ->schema([
                        DatePicker::make('submitted_at')
                            ->label('Submitted')
                            ->maxDate(today())
                            ->helperText('When the application was sent to the payer.'),

                        DatePicker::make('approved_at')
                            ->label('Approved')
                            ->maxDate(today())
                            ->helperText('When the payer approved the enrollment.'),

                        DatePicker::make('effective_date')
                            ->label('Effective date')
                            ->helperText('The first date coverage is active.'),
                    ]),

                Section::make('Notes')
                    ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                    ->schema([
                        Textarea::make('notes')
                            ->hiddenLabel()
                            ->rows(4)
                            ->maxLength(5000)
                            ->helperText('Internal notes about this enrollment.'),
                    ]),
            ]);
    }
}

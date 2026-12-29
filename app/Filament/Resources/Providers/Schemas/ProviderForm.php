<?php

namespace App\Filament\Resources\Providers\Schemas;

use App\Enums\Gender;
use App\Enums\LicenseStatus;
use App\Enums\MasterOptionGroup;
use App\Enums\ProviderStatus;
use App\Models\MasterOption;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;

class ProviderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Provider')
                    ->tabs([
                        self::basicInfoTab(),
                        self::specialtiesTab(),
                        self::licensesTab(),
                        self::locationsTab(),
                        self::workHistoryTab(),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    private static function basicInfoTab(): Tab
    {
        return Tab::make('Basic Info')
            ->schema([
                TextInput::make('first_name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('last_name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('middle_name')
                    ->maxLength(255),
                TextInput::make('suffix')
                    ->maxLength(10),
                DatePicker::make('date_of_birth')
                    ->label('Date of birth')
                    ->helperText('Stored encrypted.')
                    ->maxDate(today())
                    ->required(),
                Select::make('gender')
                    ->options(Gender::class)
                    ->placeholder('Not specified')
                    ->searchable(),
                TextInput::make('ssn_last4')
                    ->label('SSN (last 4)')
                    ->helperText('Stored encrypted.')
                    ->maxLength(4)
                    ->numeric()
                    ->required(),
                TextInput::make('npi')
                    ->label('NPI')
                    ->helperText('10 digits, must be unique.')
                    ->maxLength(10)
                    ->rule('regex:/^\d{10}$/')
                    ->unique(ignoreRecord: true)
                    ->required(),
                TextInput::make('caqh_id')
                    ->label('CAQH ID')
                    ->maxLength(255),
                TextInput::make('caqh_username')
                    ->label('CAQH username')
                    ->maxLength(255),
                TextInput::make('caqh_password')
                    ->label('CAQH password')
                    ->password()
                    ->revealable()
                    ->helperText('Stored encrypted. Leave blank to keep the existing password.')
                    ->maxLength(255)
                    ->formatStateUsing(fn (): string => '')
                    ->dehydrated(fn (?string $state): bool => filled($state)),
                TextInput::make('primary_email')
                    ->label('Primary email')
                    ->email()
                    ->required()
                    ->maxLength(255),
                TextInput::make('phone')
                    ->tel()
                    ->required()
                    ->maxLength(30),
                Select::make('status')
                    ->options(ProviderStatus::class)
                    ->default(ProviderStatus::Pending->value)
                    ->required(),
                Select::make('practice_id')
                    ->label('Practice')
                    ->relationship('practice', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('assigned_user_id')
                    ->label('Assigned specialist')
                    ->relationship('assignedUser', 'name')
                    ->searchable()
                    ->preload()
                    ->placeholder('Unassigned'),
            ])
            ->columns(2);

    }

    private static function specialtiesTab(): Tab
    {
        return Tab::make('Specialties')
            ->schema([
                Repeater::make('specialties')
                    ->relationship()
                    ->label('Specialties')
                    ->addActionLabel('Add specialty')
                    ->defaultItems(1)
                    ->table([
                        TableColumn::make('Specialty'),
                        TableColumn::make('Primary'),
                        TableColumn::make('Taxonomy code'),
                        TableColumn::make('Board certified'),
                    ])
                    ->schema([
                        Select::make('specialty')
                            ->options(fn (): array => MasterOption::optionsFor(MasterOptionGroup::Specialty))
                            ->searchable()
                            ->required(),
                        Toggle::make('is_primary')
                            ->label('Primary'),
                        TextInput::make('taxonomy_code')
                            ->label('Taxonomy code')
                            ->maxLength(20),
                        Toggle::make('board_certified')
                            ->label('Board certified'),
                    ]),
            ]);
    }

    private static function licensesTab(): Tab
    {
        return Tab::make('Licenses and IDs')
            ->schema([
                Repeater::make('licenses')
                    ->relationship()
                    ->label('Licenses')
                    ->columns(3)
                    ->schema([
                        Select::make('type')
                            ->options(fn (): array => MasterOption::optionsFor(MasterOptionGroup::LicenseType))
                            ->required(),
                        TextInput::make('number')
                            ->helperText('Stored encrypted.')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('state')
                            ->label('State / Region')
                            ->maxLength(2),
                        DatePicker::make('issued_at')
                            ->label('Issued'),
                        DatePicker::make('expires_at')
                            ->label('Expires'),
                        Select::make('status')
                            ->options(LicenseStatus::class)
                            ->default(LicenseStatus::Active->value)
                            ->required(),
                        FileUpload::make('file')
                            ->label('Attachment')
                            ->disk('local')
                            ->directory('provider-licenses')
                            ->visibility('private')
                            ->acceptedFileTypes(['application/pdf', 'image/*'])
                            ->maxSize(10240)
                            ->downloadable()
                            ->openable()
                            ->columnSpanFull()
                            ->helperText('Drag & drop or click to upload (PDF or image, max 10 MB).'),
                    ]),
            ]);
    }

    private static function locationsTab(): Tab
    {
        return Tab::make('Practice Locations')
            ->schema([
                Repeater::make('locations')
                    ->relationship()
                    ->label('Locations')
                    ->columns(3)
                    ->schema([
                        TextInput::make('name')
                            ->label('Practice location name')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('address_line1')
                            ->label('Address line 1')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('address_line2')
                            ->label('Address line 2')
                            ->maxLength(255),
                        TextInput::make('city')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('state')
                            ->label('State / Region')
                            ->required()
                            ->maxLength(2),
                        TextInput::make('zip')
                            ->label('ZIP / Postal code')
                            ->required()
                            ->maxLength(10),
                        TextInput::make('phone')
                            ->tel()
                            ->maxLength(30),
                        TextInput::make('fax')
                            ->tel()
                            ->maxLength(30),
                        Toggle::make('telehealth')
                            ->label('Telehealth')
                            ->helperText('Yes / No')
                            ->default(false),
                        Textarea::make('office_hours')
                            ->label('Office hours')
                            ->placeholder('e.g. Mon–Fri 9:00 AM – 5:00 PM')
                            ->maxLength(500)
                            ->columnSpanFull(),
                        Toggle::make('is_primary')
                            ->label('Primary location'),
                        Toggle::make('accepting_new_patients')
                            ->label('Accepting new patients')
                            ->default(true),
                    ]),
            ]);
    }

    private static function workHistoryTab(): Tab
    {
        return Tab::make('Education and Work History')
            ->schema([
                Repeater::make('workHistory')
                    ->relationship()
                    ->label('History')
                    ->columns(3)
                    ->schema([
                        Select::make('type')
                            ->options(fn (): array => MasterOption::optionsFor(MasterOptionGroup::WorkHistoryType))
                            ->required(),
                        TextInput::make('institution')
                            ->required()
                            ->maxLength(255),
                        DatePicker::make('from_date')
                            ->label('From')
                            ->required()
                            ->maxDate(today()),
                        DatePicker::make('to_date')
                            ->label('To')
                            ->maxDate(today()),
                        Textarea::make('notes')
                            ->maxLength(1000)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}

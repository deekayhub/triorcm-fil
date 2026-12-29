<?php

namespace App\Filament\Resources\Documents\Schemas;

use App\Enums\MasterOptionGroup;
use App\Models\MasterOption;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DocumentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Document Details')
                    ->schema([
                        Select::make('provider_id')
                            ->label('Provider')
                            ->relationship('provider', 'first_name')
                            ->searchable()
                            ->preload()
                            ->required(),

                        FileUpload::make('file')
                            ->label('Attachment')
                            ->disk('local')
                            ->directory('documents')
                            ->visibility('private')
                            ->acceptedFileTypes(['application/pdf', 'image/*'])
                            ->maxSize(10240)
                            ->downloadable()
                            ->openable()
                            ->helperText('Drag & drop or click to upload.'),

                        Select::make('type')
                            ->label('Type')
                            ->options(fn (): array => MasterOption::optionsFor(MasterOptionGroup::DocumentType))
                            ->required(),

                        TextInput::make('issued_at')
                            ->label('Issued At')
                            ->type('date')
                            ->required(),

                        TextInput::make('expires_at')
                            ->label('Expires At')
                            ->type('date')
                            ->required(),

                        Select::make('status')
                            ->label('Status')
                            ->options([
                                'valid' => 'Valid',
                                'expiring' => 'Expiring (within 60 days)',
                                'expired' => 'Expired',
                                'missing' => 'Missing',
                                'under_review' => 'Under Review',
                            ])
                            ->required(),

                        Textarea::make('notes')
                            ->label('Notes')
                            ->rows(3),
                    ]),
            ]);
    }
}

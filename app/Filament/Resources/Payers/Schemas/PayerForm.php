<?php

namespace App\Filament\Resources\Payers\Schemas;

use App\Enums\PayerType;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class PayerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Payer details')
                    ->description('The payer organization and how the credentialing team reaches it.')
                    ->icon(Heroicon::OutlinedBuildingLibrary)
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->placeholder('e.g. Aetna'),

                        Select::make('type')
                            ->label('Payer type')
                            ->options(PayerType::class)
                            ->default(PayerType::Commercial->value)
                            ->required(),

                        TextInput::make('portal_url')
                            ->label('Provider portal')
                            ->url()
                            ->maxLength(255)
                            ->placeholder('https://portal.example.com')
                            ->helperText('The payer’s provider enrollment or credentialing portal.'),

                        TextInput::make('contact_email')
                            ->label('Contact email')
                            ->email()
                            ->maxLength(255)
                            ->placeholder('credentialing@example.com'),

                        TextInput::make('contact_phone')
                            ->label('Contact phone')
                            ->tel()
                            ->maxLength(30)
                            ->placeholder('(555) 123-4567'),
                    ]),

                Section::make('Requirements checklist')
                    ->description('Documents and credentials providers must submit when enrolling with this payer.')
                    ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                    ->schema([
                        Repeater::make('requirements')
                            ->hiddenLabel()
                            ->schema([
                                TextInput::make('label')
                                    ->label('Requirement')
                                    ->required()
                                    ->maxLength(255)
                                    ->placeholder('e.g. W-9'),

                                Toggle::make('required')
                                    ->label('Required')
                                    ->default(true),
                            ])
                            ->columns(2)
                            ->defaultItems(0)
                            ->addActionLabel('Add requirement')
                            ->reorderable()
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => $state['label'] ?? null),
                    ]),

                Section::make('Notes')
                    ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                    ->schema([
                        Textarea::make('notes')
                            ->hiddenLabel()
                            ->rows(4)
                            ->maxLength(5000)
                            ->placeholder('Internal notes about this payer, submission quirks, or escalation contacts.'),
                    ]),
            ]);
    }
}

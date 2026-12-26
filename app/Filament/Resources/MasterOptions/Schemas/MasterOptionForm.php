<?php

namespace App\Filament\Resources\MasterOptions\Schemas;

use App\Enums\MasterOptionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class MasterOptionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Option details')
                    ->description('Manage the selectable values used across provider, license, document, and education forms.')
                    ->columns(2)
                    ->schema([
                        Select::make('group')
                            ->label('Group')
                            ->options(MasterOptionGroup::options())
                            ->required(),

                        TextInput::make('sort_order')
                            ->label('Sort order')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->default(0)
                            ->required(),

                        TextInput::make('name')
                            ->label('Label')
                            ->required()
                            ->maxLength(255)
                            ->unique(
                                ignoreRecord: true,
                                modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule->where('group', $get('group')),
                            ),

                        TextInput::make('value')
                            ->label('Stored value')
                            ->helperText('The value saved on existing records. Keep it in sync with the label.')
                            ->required()
                            ->maxLength(255)
                            ->unique(
                                ignoreRecord: true,
                                modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule->where('group', $get('group')),
                            ),

                        Toggle::make('is_active')
                            ->label('Active')
                            ->helperText('Inactive options are hidden from selection lists.')
                            ->default(true),
                    ]),
            ]);
    }
}

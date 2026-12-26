<?php

namespace App\Filament\Resources\Roles\Schemas;

use App\Support\Permissions;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class RoleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Role details')
                    ->description('Roles control what each user can access across the panel.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Role name')
                            ->required()
                            ->maxLength(255)
                            ->unique(
                                ignoreRecord: true,
                                modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('guard_name', 'web'),
                            ),
                        TextInput::make('guard_name')
                            ->label('Guard')
                            ->disabled()
                            ->default('web'),
                    ]),

                Section::make('Permissions')
                    ->description('Permissions granted to this role. Users inherit every permission assigned to their roles.')
                    ->schema([
                        CheckboxList::make('permissions')
                            ->label('Permissions')
                            ->options(Permissions::options())
                            ->columns(2)
                            ->bulkToggleable()
                            ->helperText('Select every permission this role should grant.'),
                    ]),
            ]);
    }
}

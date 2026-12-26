<?php

namespace App\Filament\Resources\MasterOptions;

use App\Filament\Resources\MasterOptions\Pages\CreateMasterOption;
use App\Filament\Resources\MasterOptions\Pages\EditMasterOption;
use App\Filament\Resources\MasterOptions\Pages\ListMasterOptions;
use App\Filament\Resources\MasterOptions\Schemas\MasterOptionForm;
use App\Filament\Resources\MasterOptions\Tables\MasterOptionsTable;
use App\Models\MasterOption;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class MasterOptionResource extends Resource
{
    protected static ?string $model = MasterOption::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedListBullet;

    protected static string|\UnitEnum|null $navigationGroup = 'Settings';

    protected static ?string $navigationLabel = 'Master Options';

    protected static ?string $modelLabel = 'master option';

    protected static ?string $pluralModelLabel = 'Master Options';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return MasterOptionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MasterOptionsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMasterOptions::route('/'),
            'create' => CreateMasterOption::route('/create'),
            'edit' => EditMasterOption::route('/{record}/edit'),
        ];
    }
}

<?php

namespace App\Filament\Resources\Attestations;

use App\Filament\Resources\Attestations\Pages\CreateAttestation;
use App\Filament\Resources\Attestations\Pages\EditAttestation;
use App\Filament\Resources\Attestations\Pages\ListAttestations;
use App\Filament\Resources\Attestations\Schemas\AttestationForm;
use App\Filament\Resources\Attestations\Tables\AttestationsTable;
use App\Models\Attestation;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class AttestationResource extends Resource
{
    protected static ?string $model = Attestation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckBadge;

    protected static string|UnitEnum|null $navigationGroup = 'Credentialing';

    protected static ?string $navigationLabel = 'Attestations';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return AttestationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AttestationsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAttestations::route('/'),
            'create' => CreateAttestation::route('/create'),
            'edit' => EditAttestation::route('/{record}/edit'),
        ];
    }
}

<?php

namespace App\Filament\Resources\Attestations\Pages;

use App\Filament\Resources\Attestations\AttestationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAttestations extends ListRecords
{
    protected static string $resource = AttestationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

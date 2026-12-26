<?php

namespace App\Filament\Resources\MasterOptions\Pages;

use App\Filament\Resources\MasterOptions\MasterOptionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMasterOptions extends ListRecords
{
    protected static string $resource = MasterOptionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

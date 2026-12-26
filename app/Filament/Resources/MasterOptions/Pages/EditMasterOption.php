<?php

namespace App\Filament\Resources\MasterOptions\Pages;

use App\Filament\Resources\MasterOptions\MasterOptionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditMasterOption extends EditRecord
{
    protected static string $resource = MasterOptionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}

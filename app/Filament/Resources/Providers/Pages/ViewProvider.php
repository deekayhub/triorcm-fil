<?php

namespace App\Filament\Resources\Providers\Pages;

use App\Filament\Resources\Providers\Actions\MarkAttestedAction;
use App\Filament\Resources\Providers\ProviderResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;

class ViewProvider extends ViewRecord
{
    protected static string $resource = ProviderResource::class;

    /**
     * Use the provider's name as the browser title; the profile hero renders
     * the name visually, so the duplicate page heading is hidden.
     */
    public function getTitle(): string|Htmlable
    {
        return $this->getRecordTitle() ?? parent::getTitle();
    }

    public function getHeading(): string|Htmlable|null
    {
        return null;
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            MarkAttestedAction::make(),
            DeleteAction::make()
                ->visible(fn (): bool => ! $this->getRecord()->trashed()),
            RestoreAction::make()
                ->visible(fn (): bool => $this->getRecord()->trashed()),
        ];
    }
}

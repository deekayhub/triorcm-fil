<?php

namespace App\Filament\Resources\Attestations\Pages;

use App\Filament\Resources\Attestations\AttestationResource;
use App\Models\Attestation;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAttestation extends EditRecord
{
    protected static string $resource = AttestationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        $isLatest = Attestation::query()
            ->where('provider_id', $this->record->provider_id)
            ->latest('due_at')
            ->first()
            ?->is($this->record) ?? false;

        if (! $isLatest) {
            return;
        }

        $this->record->provider?->update([
            'attested_at' => $this->record->attested_at?->toDateString(),
            'attestation_due_at' => $this->record->due_at?->toDateString(),
        ]);
    }
}

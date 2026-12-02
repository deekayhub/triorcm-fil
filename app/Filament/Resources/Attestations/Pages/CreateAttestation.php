<?php

namespace App\Filament\Resources\Attestations\Pages;

use App\Filament\Resources\Attestations\AttestationResource;
use Filament\Resources\Pages\CreateRecord;

class CreateAttestation extends CreateRecord
{
    protected static string $resource = AttestationResource::class;

    protected function afterCreate(): void
    {
        $this->record->provider?->update([
            'attested_at' => $this->record->attested_at?->toDateString(),
            'attestation_due_at' => $this->record->due_at?->toDateString(),
        ]);
    }
}

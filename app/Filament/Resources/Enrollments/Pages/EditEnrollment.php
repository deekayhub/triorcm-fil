<?php

namespace App\Filament\Resources\Enrollments\Pages;

use App\Filament\Resources\Enrollments\EnrollmentResource;
use App\Filament\Resources\Providers\ProviderResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

class EditEnrollment extends EditRecord
{
    protected static string $resource = EnrollmentResource::class;

    public function getSubheading(): string|Htmlable|null
    {
        $enrollment = $this->getRecord();

        return collect([
            $enrollment->status?->getLabel(),
            $enrollment->tracking_number ? "Trk {$enrollment->tracking_number}" : null,
        ])->filter()->implode(' · ') ?: null;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('viewProvider')
                ->label('View provider')
                ->icon(Heroicon::OutlinedUser)
                ->color('gray')
                ->url(fn (): string => ProviderResource::getUrl('view', [
                    'record' => $this->getRecord()->provider_id,
                ]))
                ->openUrlInNewTab()
                ->visible(fn (): bool => filled($this->getRecord()->provider_id)),

            DeleteAction::make(),
        ];
    }
}

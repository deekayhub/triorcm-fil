<?php

namespace App\Filament\Resources\Attestations\Exports;

use App\Models\Attestation;
use Carbon\Carbon;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;

class AttestationExporter extends Exporter
{
    protected static ?string $model = Attestation::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('provider.full_name')
                ->label('Provider'),
            ExportColumn::make('status')
                ->label('Status'),
            ExportColumn::make('due_at')
                ->label('Due')
                ->formatStateUsing(fn (mixed $state): ?string => $state
                    ? Carbon::parse($state)->format('Y-m-d')
                    : null),
            ExportColumn::make('attested_at')
                ->label('Last attested')
                ->formatStateUsing(fn (mixed $state): ?string => $state
                    ? Carbon::parse($state)->format('Y-m-d')
                    : null),
            ExportColumn::make('attestedBy.name')
                ->label('Attested by'),
            ExportColumn::make('notes')
                ->label('Notes'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        return "Exported {$export->total_rows} attestations.";
    }
}

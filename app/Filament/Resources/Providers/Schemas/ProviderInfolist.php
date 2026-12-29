<?php

namespace App\Filament\Resources\Providers\Schemas;

use App\Enums\DocumentStatus;
use App\Enums\EnrollmentStage;
use App\Enums\Gender;
use App\Enums\LicenseStatus;
use App\Enums\MasterOptionGroup;
use App\Enums\ProviderStatus;
use App\Models\MasterOption;
use App\Models\Provider;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;

class ProviderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                View::make('filament.resources.providers.profile-hero')
                    ->columnSpanFull(),

                Tabs::make('Provider Profile')
                    ->persistTabInQueryString()
                    ->tabs([
                        Tab::make('Basic Info')
                            ->icon(Heroicon::OutlinedUser)
                            ->schema(self::basicInfoEntries()),
                        Tab::make('Specialties')
                            ->icon(Heroicon::OutlinedAcademicCap)
                            ->badge(fn (Provider $record): ?string => self::countBadge($record->specialties->count()))
                            ->schema(fn (Provider $record): array => self::specialtyRows($record)),
                        Tab::make('Licenses and IDs')
                            ->icon(Heroicon::OutlinedIdentification)
                            ->badge(fn (Provider $record): ?string => self::countBadge($record->licenses->count()))
                            ->schema(fn (Provider $record): array => self::licenseRows($record)),
                        Tab::make('Practice Locations')
                            ->icon(Heroicon::OutlinedMapPin)
                            ->badge(fn (Provider $record): ?string => self::countBadge($record->locations->count()))
                            ->schema(fn (Provider $record): array => self::locationRows($record)),
                        Tab::make('Education and Work History')
                            ->icon(Heroicon::OutlinedBuildingOffice2)
                            ->badge(fn (Provider $record): ?string => self::countBadge($record->workHistory->count()))
                            ->schema(fn (Provider $record): array => self::workHistoryRows($record)),
                        Tab::make('Documents')
                            ->icon(Heroicon::OutlinedDocumentText)
                            ->badge(fn (Provider $record): ?string => self::countBadge($record->documents->count()))
                            ->schema(fn (Provider $record): array => self::documentRows($record)),
                        Tab::make('Enrollments')
                            ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                            ->badge(fn (Provider $record): ?string => self::countBadge($record->enrollments->count()))
                            ->schema(fn (Provider $record): array => self::enrollmentRows($record)),
                        Tab::make('Notes and Activity')
                            ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                            ->schema(fn (Provider $record): array => self::notesAndActivity($record)),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    private static function countBadge(int $count): ?string
    {
        return $count > 0 ? (string) $count : null;
    }

    /**
     * @return list<Component>
     */
    private static function basicInfoEntries(): array
    {
        return [
            Section::make('Personal details')
                ->icon(Heroicon::OutlinedUser)
                ->columns(3)
                ->schema([
                    TextEntry::make('first_name')
                        ->label('First name'),
                    TextEntry::make('middle_name')
                        ->label('Middle name')
                        ->placeholder('—'),
                    TextEntry::make('last_name')
                        ->label('Last name'),
                    TextEntry::make('suffix')
                        ->placeholder('—'),
                    TextEntry::make('date_of_birth')
                        ->label('Date of birth')
                        ->date('M d, Y'),
                    TextEntry::make('gender')
                        ->badge()
                        ->formatStateUsing(fn (Gender $state): string => Str::headline($state->value))
                        ->placeholder('—'),
                ]),

            Section::make('Credentials and assignment')
                ->icon(Heroicon::OutlinedIdentification)
                ->columns(3)
                ->schema([
                    TextEntry::make('npi')
                        ->label('NPI')
                        ->copyable(),
                    TextEntry::make('caqh_id')
                        ->label('CAQH ID')
                        ->copyable()
                        ->placeholder('—'),
                    TextEntry::make('caqh_username')
                        ->label('CAQH username')
                        ->copyable()
                        ->placeholder('—'),
                    TextEntry::make('ssn_last4')
                        ->label('SSN')
                        ->copyable(),
                    TextEntry::make('status')
                        ->badge()
                        ->color(fn (ProviderStatus $state): string => match ($state) {
                            ProviderStatus::Active => 'success',
                            ProviderStatus::Pending => 'warning',
                            ProviderStatus::Inactive => 'gray',
                        }),
                    TextEntry::make('assignedUser.name')
                        ->label('Assigned specialist')
                        ->placeholder('Unassigned'),
                    TextEntry::make('practice.name')
                        ->label('Practice')
                        ->placeholder('—'),
                ]),

            Section::make('Contact')
                ->icon(Heroicon::OutlinedEnvelope)
                ->columns(2)
                ->schema([
                    TextEntry::make('primary_email')
                        ->label('Primary email')
                        ->icon(Heroicon::OutlinedEnvelope)
                        ->copyable(),
                    TextEntry::make('phone')
                        ->icon(Heroicon::OutlinedPhone)
                        ->placeholder('—'),
                ]),

            Section::make('Attestation')
                ->icon(Heroicon::OutlinedShieldCheck)
                ->columns(2)
                ->schema([
                    TextEntry::make('attested_at')
                        ->label('Last attested')
                        ->date('M d, Y')
                        ->placeholder('Never'),
                    TextEntry::make('attestation_due_at')
                        ->label('Attestation due')
                        ->date('M d, Y')
                        ->badge()
                        ->placeholder('Not scheduled')
                        ->color(fn (?Provider $record): ?string => match (true) {
                            $record?->attestation_due_at === null => null,
                            $record->attestation_due_at->isPast() => 'danger',
                            $record->attestation_due_at->lte(today()->addDays(30)) => 'warning',
                            default => 'success',
                        }),
                ]),
        ];
    }

    /**
     * @return list<Component>
     */
    private static function specialtyRows(Provider $record): array
    {
        if ($record->specialties->isEmpty()) {
            return [
                self::emptyState(
                    Heroicon::OutlinedAcademicCap,
                    'No specialties on file',
                    'Specialties added to this provider will appear here.',
                ),
            ];
        }

        return [
            RepeatableEntry::make('specialties')
                ->hiddenLabel()
                ->table([
                    TableColumn::make('Specialty'),
                    TableColumn::make('Primary'),
                    TableColumn::make('Taxonomy code'),
                    TableColumn::make('Board certified'),
                ])
                ->schema([
                    TextEntry::make('specialty')
                        ->placeholder('—'),
                    TextEntry::make('is_primary')
                        ->label('Primary')
                        ->badge()
                        ->formatStateUsing(fn (bool $state): string => $state ? 'Yes' : 'No')
                        ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
                    TextEntry::make('taxonomy_code')
                        ->label('Taxonomy code')
                        ->placeholder('—'),
                    TextEntry::make('board_certified')
                        ->label('Board certified')
                        ->badge()
                        ->formatStateUsing(fn (bool $state): string => $state ? 'Yes' : 'No')
                        ->color(fn (bool $state): string => $state ? 'info' : 'gray'),
                ]),
        ];
    }

    /**
     * @return list<Component>
     */
    private static function licenseRows(Provider $record): array
    {
        if ($record->licenses->isEmpty()) {
            return [
                self::emptyState(
                    Heroicon::OutlinedIdentification,
                    'No licenses on file',
                    'Licenses added to this provider will appear here.',
                ),
            ];
        }

        $licenseTypes = MasterOption::labelsFor(MasterOptionGroup::LicenseType);

        return [
            RepeatableEntry::make('licenses')
                ->hiddenLabel()
                ->table([
                    TableColumn::make('Type'),
                    TableColumn::make('Number'),
                    TableColumn::make('State'),
                    TableColumn::make('Issued'),
                    TableColumn::make('Expires'),
                    TableColumn::make('Status'),
                    TableColumn::make('Attachment'),
                ])
                ->schema([
                    TextEntry::make('type')
                        ->badge()
                        ->formatStateUsing(fn (?string $state): string => $licenseTypes[$state] ?? Str::headline($state ?? ''))
                        ->color(fn (?string $state): string => $state === 'dea' ? 'danger' : 'info'),
                    TextEntry::make('number')
                        ->placeholder('—'),
                    TextEntry::make('state')
                        ->placeholder('—'),
                    TextEntry::make('issued_at')
                        ->date('M d, Y')
                        ->placeholder('—'),
                    TextEntry::make('expires_at')
                        ->date('M d, Y')
                        ->placeholder('—')
                        ->color(fn ($state): ?string => match (true) {
                            $state === null => null,
                            $state->isPast() => 'danger',
                            $state->lte(today()->addDays(60)) => 'warning',
                            default => null,
                        }),
                    TextEntry::make('status')
                        ->badge()
                        ->formatStateUsing(fn (LicenseStatus $state): string => Str::headline($state->value))
                        ->color(fn (LicenseStatus $state): string => match ($state) {
                            LicenseStatus::Active => 'success',
                            LicenseStatus::Expired => 'danger',
                            LicenseStatus::Suspended => 'warning',
                            LicenseStatus::Pending => 'gray',
                        }),
                    TextEntry::make('file')
                        ->label('Attachment')
                        ->placeholder('—')
                        ->formatStateUsing(fn (?string $state): string => $state ? 'View file' : '—')
                        ->url(fn (?string $state): ?string => $state ? Storage::disk('local')->temporaryUrl($state, now()->addMinutes(5)) : null, true),
                ]),
        ];
    }

    /**
     * @return list<Component>
     */
    private static function locationRows(Provider $record): array
    {
        if ($record->locations->isEmpty()) {
            return [
                self::emptyState(
                    Heroicon::OutlinedMapPin,
                    'No locations on file',
                    'Practice locations for this provider will appear here.',
                ),
            ];
        }

        return [
            RepeatableEntry::make('locations')
                ->hiddenLabel()
                ->table([
                    TableColumn::make('Name'),
                    TableColumn::make('Address'),
                    TableColumn::make('City'),
                    TableColumn::make('Phone'),
                    TableColumn::make('Fax'),
                    TableColumn::make('Telehealth'),
                    TableColumn::make('Office hours'),
                    TableColumn::make('Primary'),
                    TableColumn::make('Accepting patients'),
                ])
                ->schema([
                    TextEntry::make('name')
                        ->label('Name')
                        ->placeholder('—'),
                    TextEntry::make('address_line1')
                        ->label('Address')
                        ->formatStateUsing(fn (?string $state, $record): string => trim(implode(' ', array_filter([
                            $record->address_line1,
                            $record->address_line2,
                        ]))) ?: '—'),
                    TextEntry::make('city')
                        ->label('City')
                        ->formatStateUsing(fn ($state, $record): string => trim(implode(', ', array_filter([
                            $record->city,
                            trim(($record->state ?? '').' '.($record->zip ?? '')),
                        ]))) ?: '—'),
                    TextEntry::make('phone')
                        ->placeholder('—'),
                    TextEntry::make('fax')
                        ->placeholder('—'),
                    TextEntry::make('telehealth')
                        ->label('Telehealth')
                        ->badge()
                        ->formatStateUsing(fn (bool $state): string => $state ? 'Yes' : 'No')
                        ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
                    TextEntry::make('office_hours')
                        ->label('Office hours')
                        ->placeholder('—'),
                    TextEntry::make('is_primary')
                        ->label('Primary')
                        ->badge()
                        ->formatStateUsing(fn (bool $state): string => $state ? 'Yes' : 'No')
                        ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
                    TextEntry::make('accepting_new_patients')
                        ->label('Accepting patients')
                        ->badge()
                        ->formatStateUsing(fn (bool $state): string => $state ? 'Yes' : 'No')
                        ->color(fn (bool $state): string => $state ? 'info' : 'gray'),
                ]),
        ];
    }

    /**
     * @return list<Component>
     */
    private static function workHistoryRows(Provider $record): array
    {
        if ($record->workHistory->isEmpty()) {
            return [
                self::emptyState(
                    Heroicon::OutlinedBuildingOffice2,
                    'No education or work history on file',
                    'Education, training, and employment records will appear here.',
                ),
            ];
        }

        $historyTypes = MasterOption::labelsFor(MasterOptionGroup::WorkHistoryType);

        return [
            RepeatableEntry::make('workHistory')
                ->hiddenLabel()
                ->table([
                    TableColumn::make('Type'),
                    TableColumn::make('Institution'),
                    TableColumn::make('Dates'),
                    TableColumn::make('Notes'),
                ])
                ->schema([
                    TextEntry::make('type')
                        ->badge()
                        ->formatStateUsing(fn (?string $state): string => $historyTypes[$state] ?? Str::headline($state ?? ''))
                        ->color(fn (?string $state): string => match ($state) {
                            'education' => 'info',
                            'training' => 'warning',
                            default => 'success',
                        }),
                    TextEntry::make('institution')
                        ->placeholder('—'),
                    TextEntry::make('from_date')
                        ->label('Dates')
                        ->formatStateUsing(fn ($state, $record): string => $record->from_date->format('M Y')
                            .' – '
                            .($record->to_date?->format('M Y') ?? 'Present')),
                    TextEntry::make('notes')
                        ->placeholder('—')
                        ->limit(80)
                        ->tooltip(fn (?string $state): ?string => filled($state) ? $state : null),
                ]),
        ];
    }

    /**
     * @return list<Component>
     */
    private static function documentRows(Provider $record): array
    {
        $documents = $record->documents()->orderBy('type')->get();

        if ($documents->isEmpty()) {
            return [
                self::emptyState(
                    Heroicon::OutlinedDocumentText,
                    'No documents on file',
                    'Uploaded credentialing documents will appear here.',
                ),
            ];
        }

        return [
            RepeatableEntry::make('documents')
                ->hiddenLabel()
                ->state($documents->all())
                ->table([
                    TableColumn::make('Type'),
                    TableColumn::make('File'),
                    TableColumn::make('Expires'),
                    TableColumn::make('Status'),
                ])
                ->schema([
                    TextEntry::make('type')
                        ->badge()
                        ->formatStateUsing(fn ($state): string => MasterOption::labelFor(MasterOptionGroup::DocumentType, $state)),
                    TextEntry::make('file_name')
                        ->label('File')
                        ->formatStateUsing(fn ($state, $record): string => $record->file_name ?? $record->file ?? '—')
                        ->limit(40)
                        ->tooltip(fn ($state, $record): ?string => $record->file_name ?? $record->file),
                    TextEntry::make('expires_at')
                        ->date('M d, Y')
                        ->placeholder('—')
                        ->color(fn ($state): ?string => match (true) {
                            $state === null => null,
                            $state->isPast() => 'danger',
                            $state->lte(today()->addDays(60)) => 'warning',
                            default => null,
                        }),
                    TextEntry::make('status')
                        ->badge()
                        ->formatStateUsing(fn (DocumentStatus $state): string => Str::headline($state->value))
                        ->color(fn (DocumentStatus $state): string => match ($state) {
                            DocumentStatus::Valid => 'success',
                            DocumentStatus::Expiring => 'warning',
                            DocumentStatus::Expired => 'danger',
                            DocumentStatus::Missing => 'danger',
                            DocumentStatus::UnderReview => 'info',
                        }),
                ]),
        ];
    }

    /**
     * @return list<Component>
     */
    private static function enrollmentRows(Provider $record): array
    {
        $enrollments = $record->enrollments()->with('payer')->orderBy('id')->get();

        if ($enrollments->isEmpty()) {
            return [
                self::emptyState(
                    Heroicon::OutlinedClipboardDocumentCheck,
                    'No enrollments yet',
                    'Payer enrollments for this provider will appear here.',
                ),
            ];
        }

        return [
            RepeatableEntry::make('enrollments')
                ->hiddenLabel()
                ->state($enrollments->all())
                ->table([
                    TableColumn::make('Payer'),
                    TableColumn::make('Status'),
                    TableColumn::make('Submitted'),
                    TableColumn::make('Effective'),
                    TableColumn::make('Re-credentialing'),
                    TableColumn::make('Tracking'),
                ])
                ->schema([
                    TextEntry::make('payer.name')
                        ->label('Payer')
                        ->placeholder('—'),
                    TextEntry::make('status')
                        ->badge()
                        ->formatStateUsing(fn (EnrollmentStage $state): string => Str::headline($state->value))
                        ->color(fn (EnrollmentStage $state): string => match ($state) {
                            EnrollmentStage::Approved => 'success',
                            EnrollmentStage::Denied => 'danger',
                            EnrollmentStage::Submitted => 'info',
                            EnrollmentStage::Verification => 'warning',
                            EnrollmentStage::Intake => 'gray',
                        }),
                    TextEntry::make('submitted_at')
                        ->date('M d, Y')
                        ->placeholder('—'),
                    TextEntry::make('effective_date')
                        ->date('M d, Y')
                        ->placeholder('—'),
                    TextEntry::make('re_credentialing_date')
                        ->label('Re-credentialing')
                        ->date('M d, Y')
                        ->placeholder('—'),
                    TextEntry::make('tracking_number')
                        ->label('Tracking')
                        ->placeholder('—'),
                ]),
        ];
    }

    /**
     * @return list<Component>
     */
    private static function notesAndActivity(Provider $record): array
    {
        $notes = $record->notes()
            ->with('user')
            ->latest()
            ->limit(10)
            ->get()
            ->map(fn ($note): string => sprintf(
                '%s — %s: %s',
                $note->created_at->format('M d, Y H:i'),
                $note->user?->name ?? 'Unknown',
                Str::limit($note->body, 140),
            ));

        $activity = Activity::query()
            ->where('subject_type', Provider::class)
            ->where('subject_id', $record->id)
            ->with('causer')
            ->latest()
            ->limit(10)
            ->get()
            ->map(fn (Activity $entry): string => sprintf(
                '%s — %s: %s',
                $entry->created_at->format('M d, Y H:i'),
                $entry->causer?->name ?? 'System',
                $entry->description,
            ));

        return [
            Section::make('Notes')
                ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                ->description('The ten most recent notes for this provider.')
                ->schema([
                    TextEntry::make('notes_list')
                        ->hiddenLabel()
                        ->state($notes->all())
                        ->listWithLineBreaks()
                        ->placeholder('No notes yet.'),
                ]),

            Section::make('Recent activity')
                ->icon(Heroicon::OutlinedClock)
                ->description('The ten most recent changes recorded by the audit log.')
                ->schema([
                    TextEntry::make('activity_list')
                        ->hiddenLabel()
                        ->state($activity->all())
                        ->listWithLineBreaks()
                        ->placeholder('No activity recorded yet.'),
                ]),
        ];
    }

    private static function emptyState(Heroicon $icon, string $title, string $description): View
    {
        return View::make('filament.resources.providers.partials.empty-state')
            ->viewData([
                'icon' => $icon,
                'title' => $title,
                'description' => $description,
            ]);
    }
}

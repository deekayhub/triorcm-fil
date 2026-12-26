@use('App\Enums\DocumentStatus')
@use('App\Enums\EnrollmentStage')
@use('App\Enums\ProviderStatus')
@use('Filament\Support\Icons\Heroicon')
@use('Illuminate\Support\Str')

@php
    $provider = $record;

    $initials = Str::upper(
        collect([$provider->first_name, $provider->last_name])
            ->filter()
            ->map(fn (?string $name): string => Str::substr($name, 0, 1))
            ->implode('')
    );

    $statusClasses = match ($provider->status) {
        ProviderStatus::Active => 'bg-success-50 text-success-700 ring-success-600/20 dark:bg-success-500/10 dark:text-success-400 dark:ring-success-500/25',
        ProviderStatus::Pending => 'bg-warning-50 text-warning-700 ring-warning-600/20 dark:bg-warning-500/10 dark:text-warning-400 dark:ring-warning-500/25',
        ProviderStatus::Inactive => 'bg-gray-100 text-gray-600 ring-gray-500/10 dark:bg-white/5 dark:text-gray-400 dark:ring-white/10',
    };

    $documents = $provider->documents;
    $documentsNeedingAttention = $documents
        ->filter(fn ($document): bool => in_array($document->status, [DocumentStatus::Expiring, DocumentStatus::Expired], true))
        ->count();

    $licenses = $provider->licenses;
    $licensesExpiringSoon = $licenses
        ->filter(fn ($license): bool => $license->expires_at?->lte(today()->addDays(60)) ?? false)
        ->count();

    $enrollments = $provider->enrollments;
    $enrollmentsApproved = $enrollments->where('status', EnrollmentStage::Approved)->count();

    $attestationDue = $provider->attestation_due_at;

    $attestationTone = match (true) {
        $attestationDue === null => 'gray',
        $attestationDue->isPast() => 'danger',
        $attestationDue->lte(today()->addDays(30)) => 'warning',
        default => 'success',
    };

    $attestationCaption = match (true) {
        $attestationDue === null => 'No date on file',
        $attestationDue->isPast() => 'Overdue',
        $attestationDue->lte(today()->addDays(30)) => 'Due soon',
        default => 'Current',
    };

    $toneClasses = fn (string $tone): string => match ($tone) {
        'success' => 'text-success-600 dark:text-success-400',
        'warning' => 'text-warning-600 dark:text-warning-400',
        'danger' => 'text-danger-600 dark:text-danger-400',
        default => 'text-gray-500 dark:text-gray-400',
    };

    $statTiles = [
        [
            'icon' => Heroicon::OutlinedDocumentText,
            'label' => 'Documents',
            'value' => $documents->count(),
            'caption' => $documentsNeedingAttention > 0 ? "{$documentsNeedingAttention} need attention" : 'All up to date',
            'tone' => $documentsNeedingAttention > 0 ? 'warning' : 'success',
        ],
        [
            'icon' => Heroicon::OutlinedIdentification,
            'label' => 'Licenses',
            'value' => $licenses->count(),
            'caption' => $licensesExpiringSoon > 0 ? "{$licensesExpiringSoon} expiring soon" : 'All up to date',
            'tone' => $licensesExpiringSoon > 0 ? 'warning' : 'success',
        ],
        [
            'icon' => Heroicon::OutlinedClipboardDocumentCheck,
            'label' => 'Enrollments',
            'value' => $enrollments->count(),
            'caption' => "{$enrollmentsApproved} approved",
            'tone' => 'gray',
        ],
        [
            'icon' => Heroicon::OutlinedShieldCheck,
            'label' => 'Attestation',
            'value' => $attestationDue?->format('M d, Y') ?? '—',
            'caption' => $attestationCaption,
            'tone' => $attestationTone,
        ],
    ];
@endphp

<div
    class="fi-provider-hero relative overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-white/10 dark:bg-gray-900"
>
    <div class="h-1.5 w-full bg-gradient-to-r from-primary-400 via-primary-600 to-primary-800"></div>

    <div class="flex flex-col gap-8 p-6 lg:flex-row lg:items-center lg:justify-between">
        <div class="flex min-w-0 items-start gap-5">
            <div
                class="flex h-20 w-20 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-primary-500 to-primary-700 text-2xl font-bold tracking-wide text-white shadow-lg shadow-primary-600/25"
            >
                {{ $initials }}
            </div>

            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2.5">
                    <h2 class="truncate text-2xl font-bold tracking-tight text-gray-950 dark:text-white">
                        {{ $provider->full_name }}
                    </h2>

                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $statusClasses }}">
                        <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                        {{ Str::headline($provider->status->value) }}
                    </span>
                </div>

                <p class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-gray-500 dark:text-gray-400">
                    <span>{{ $provider->primary_specialty ?: 'No specialty on file' }}</span>

                    @if ($provider->practice)
                        <span class="text-gray-300 dark:text-gray-600">•</span>
                        <span>{{ $provider->practice->name }}</span>
                    @endif

                    @if ($provider->assignedUser)
                        <span class="text-gray-300 dark:text-gray-600">•</span>
                        <span>Assigned to {{ $provider->assignedUser->name }}</span>
                    @endif
                </p>

                <div class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-2 text-xs text-gray-500 dark:text-gray-400">
                    <span class="inline-flex items-center gap-1.5">
                        <x-filament::icon :icon="Heroicon::OutlinedIdentification" class="h-4 w-4 text-gray-400" />
                        NPI <span class="font-semibold text-gray-700 dark:text-gray-200">{{ $provider->npi }}</span>
                    </span>

                    @if ($provider->caqh_id)
                        <span class="inline-flex items-center gap-1.5">
                            <x-filament::icon :icon="Heroicon::OutlinedShieldCheck" class="h-4 w-4 text-gray-400" />
                            CAQH <span class="font-semibold text-gray-700 dark:text-gray-200">{{ $provider->caqh_id }}</span>
                        </span>
                    @endif

                    @if ($provider->primary_email)
                        <a
                            href="mailto:{{ $provider->primary_email }}"
                            class="inline-flex items-center gap-1.5 transition hover:text-primary-600 dark:hover:text-primary-400"
                        >
                            <x-filament::icon :icon="Heroicon::OutlinedEnvelope" class="h-4 w-4 text-gray-400" />
                            {{ $provider->primary_email }}
                        </a>
                    @endif

                    @if ($provider->phone)
                        <a
                            href="tel:{{ $provider->phone }}"
                            class="inline-flex items-center gap-1.5 transition hover:text-primary-600 dark:hover:text-primary-400"
                        >
                            <x-filament::icon :icon="Heroicon::OutlinedPhone" class="h-4 w-4 text-gray-400" />
                            {{ $provider->phone }}
                        </a>
                    @endif
                </div>
            </div>
        </div>

        <div class="grid shrink-0 grid-cols-2 gap-3 sm:grid-cols-4 lg:w-[26rem] lg:grid-cols-2">
            @foreach ($statTiles as $tile)
                <div class="rounded-xl border border-gray-100 bg-gray-50/80 p-3.5 dark:border-white/5 dark:bg-white/5">
                    <div class="flex items-center gap-2">
                        <x-filament::icon :icon="$tile['icon']" class="h-4 w-4 text-primary-500 dark:text-primary-400" />
                        <span class="text-[11px] font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">
                            {{ $tile['label'] }}
                        </span>
                    </div>

                    <p class="mt-2 truncate text-lg font-bold text-gray-950 dark:text-white">
                        {{ $tile['value'] }}
                    </p>

                    <p class="mt-0.5 text-xs font-medium {{ $toneClasses($tile['tone']) }}">
                        {{ $tile['caption'] }}
                    </p>
                </div>
            @endforeach
        </div>
    </div>
</div>

<x-filament-panels::page>
    @php
        $report = $this->report();
        $overview = $this->overview();
        $reportTypes = $this->reportTypes();
        $activeType = $this->activeReportType();

        $tone = static fn (string $color): string => match ($color) {
            'success' => 'bg-success-50 text-success-600 ring-success-600/10 dark:bg-success-400/10 dark:text-success-400 dark:ring-success-400/20',
            'info' => 'bg-info-50 text-info-600 ring-info-600/10 dark:bg-info-400/10 dark:text-info-400 dark:ring-info-400/20',
            'warning' => 'bg-warning-50 text-warning-600 ring-warning-600/10 dark:bg-warning-400/10 dark:text-warning-400 dark:ring-warning-400/20',
            'danger' => 'bg-danger-50 text-danger-600 ring-danger-600/10 dark:bg-danger-400/10 dark:text-danger-400 dark:ring-danger-400/20',
            'primary' => 'bg-primary-50 text-primary-600 ring-primary-600/10 dark:bg-primary-400/10 dark:text-primary-400 dark:ring-primary-400/20',
            default => 'bg-gray-100 text-gray-600 ring-gray-600/10 dark:bg-white/5 dark:text-gray-300 dark:ring-white/10',
        };

        $barTone = static fn (string $color): string => match ($color) {
            'success' => 'bg-success-500',
            'info' => 'bg-info-500',
            'warning' => 'bg-warning-500',
            'danger' => 'bg-danger-500',
            'primary' => 'bg-primary-500',
            default => 'bg-gray-400 dark:bg-gray-500',
        };
    @endphp

    <div class="grid gap-6">
        {{-- Filters --}}
        <x-filament::section
            heading="Filters"
            description="These filters drive the reports and exports wherever they apply. The activity period applies to dated records only."
            icon="heroicon-o-funnel"
            collapsible
            :collapsed="false"
        >
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-6">
                <label class="grid gap-1.5">
                    <span class="text-xs font-medium text-gray-600 dark:text-gray-300">Activity period</span>
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model.live="period">
                            @foreach ($this->periodOptions() as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </label>

                <label class="grid gap-1.5">
                    <span class="text-xs font-medium text-gray-600 dark:text-gray-300">Payer</span>
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model.live="payerId">
                            <option value="">All payers</option>
                            @foreach ($this->payerOptions() as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </label>

                <label class="grid gap-1.5">
                    <span class="text-xs font-medium text-gray-600 dark:text-gray-300">Practice</span>
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model.live="practiceId">
                            <option value="">All practices</option>
                            @foreach ($this->practiceOptions() as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </label>

                <label class="grid gap-1.5">
                    <span class="text-xs font-medium text-gray-600 dark:text-gray-300">Specialist</span>
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model.live="specialistId">
                            <option value="">All specialists</option>
                            @foreach ($this->specialistOptions() as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </label>

                <label class="grid gap-1.5">
                    <span class="text-xs font-medium text-gray-600 dark:text-gray-300">Expiry window</span>
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model.live="documentWindow">
                            @foreach ($this->documentWindowOptions() as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </label>

                <div class="flex items-end">
                    <x-filament::button
                        color="gray"
                        icon="heroicon-m-arrow-path"
                        wire:click="resetFilters"
                        class="w-full"
                    >
                        Reset filters
                    </x-filament::button>
                </div>
            </div>

            <div class="mt-4 flex flex-wrap items-center gap-2">
                <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Applied:</span>
                @foreach ($this->appliedFilters() as $filter)
                    <x-filament::badge color="gray" size="sm">{{ $filter }}</x-filament::badge>
                @endforeach
            </div>
        </x-filament::section>

        {{-- Live headline numbers --}}
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-6">
            @foreach ($overview as $stat)
                <div class="group rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-950/5 transition hover:-translate-y-0.5 hover:shadow-md dark:bg-white/5 dark:ring-white/10">
                    <div class="flex items-start justify-between gap-3">
                        <span class="rounded-xl p-2.5 ring-1 {{ $tone($stat['color']) }}">
                            <x-filament::icon :icon="$stat['icon']" class="size-5" />
                        </span>

                        <span class="line-clamp-2 max-w-28 text-right text-xs leading-5 text-gray-500 dark:text-gray-400">
                            {{ $stat['hint'] }}
                        </span>
                    </div>

                    <p class="mt-4 text-3xl font-semibold tracking-tight text-gray-950 dark:text-white">
                        {{ $stat['value'] }}
                    </p>

                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $stat['label'] }}</p>
                </div>
            @endforeach
        </div>

        {{-- Report workspace --}}
        <section class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <div class="overflow-x-auto border-b border-gray-200 px-4 pt-4 dark:border-white/10">
                <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Report</p>
                <x-filament::tabs>
                    @foreach ($reportTypes as $type)
                        <x-filament::tabs.item
                            :icon="$type->getIcon()"
                            :active="$activeType === $type"
                            wire:click="$set('activeReport', '{{ $type->value }}')"
                        >
                            {{ $type->getLabel() }}
                        </x-filament::tabs.item>
                    @endforeach
                </x-filament::tabs>
            </div>

            <div class="p-5 sm:p-6">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div class="flex items-start gap-3">
                        <span class="rounded-xl p-2.5 ring-1 {{ $tone($report['color']) }}">
                            <x-filament::icon :icon="$report['icon']" class="size-6" />
                        </span>

                        <div>
                            <h2 class="text-lg font-semibold tracking-tight text-gray-950 dark:text-white">
                                {{ $report['title'] }}
                            </h2>
                            <p class="mt-1 max-w-2xl text-sm leading-6 text-gray-500 dark:text-gray-400">
                                {{ $report['description'] }}
                            </p>
                        </div>
                    </div>

                    <x-filament::badge color="gray" size="sm">
                        {{ $report['total'] }} {{ \Illuminate\Support\Str::plural('row', $report['total']) }}
                    </x-filament::badge>
                </div>

                {{-- Distribution --}}
                @php
                    $visibleNominal = collect($report['distribution'])->where('value', '>', 0);
                @endphp

                @if ($visibleNominal->isNotEmpty())
                    <div class="mt-6 space-y-3">
                        <div class="flex h-2.5 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-white/10">
                            @foreach ($report['distribution'] as $part)
                                @if ($part['value'] > 0)
                                    <div
                                        class="h-full {{ $barTone($part['color']) }} transition-all"
                                        style="width: {{ $part['percent'] }}%"
                                        title="{{ $part['label'] }}: {{ $part['value'] }} ({{ $part['percent'] }}%)"
                                    ></div>
                                @endif
                            @endforeach
                        </div>

                        <div class="flex flex-wrap gap-x-5 gap-y-2">
                            @foreach ($report['distribution'] as $part)
                                <span class="inline-flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                                    <span class="size-2 rounded-full {{ $barTone($part['color']) }}"></span>
                                    <span class="font-medium text-gray-700 dark:text-gray-200">{{ $part['label'] }}</span>
                                    <span class="tabular-nums">{{ $part['value'] }}</span>
                                </span>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Report summary --}}
                <div class="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach ($report['summary'] as $stat)
                        <div class="rounded-xl bg-gray-50 p-4 ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10">
                            <div class="flex items-center gap-2">
                                <x-filament::icon :icon="$stat['icon']" class="size-4 text-gray-400 dark:text-gray-500" />
                                <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                    {{ $stat['label'] }}
                                </p>
                            </div>

                            <p class="mt-2 text-2xl font-semibold tracking-tight text-gray-950 dark:text-white">
                                {{ $stat['value'] }}
                            </p>

                            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">{{ $stat['hint'] }}</p>
                        </div>
                    @endforeach
                </div>

                {{-- Data table --}}
                <div class="mt-6 overflow-hidden rounded-xl ring-1 ring-gray-950/5 dark:ring-white/10">
                    <div class="max-h-[34rem] overflow-auto">
                        <table class="w-full border-collapse text-left text-sm">
                            <thead class="sticky top-0 z-10 bg-gray-50/95 backdrop-blur dark:bg-gray-800/95">
                                <tr>
                                    @foreach ($report['columns'] as $column)
                                        <th
                                            scope="col"
                                            @class([
                                                'whitespace-nowrap px-4 py-3 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400',
                                                'text-right' => ($column['align'] ?? 'left') === 'right',
                                            ])
                                        >
                                            {{ $column['label'] }}
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-100 bg-white dark:divide-white/5 dark:bg-gray-900">
                                @forelse ($report['rows'] as $row)
                                    <tr class="transition hover:bg-gray-50 dark:hover:bg-white/5">
                                        @foreach ($report['columns'] as $column)
                                            @php
                                                $cell = $row[$column['key']] ?? null;
                                                $isNumeric = ($column['align'] ?? 'left') === 'right';
                                            @endphp

                                            <td
                                                @class([
                                                    'whitespace-nowrap px-4 py-3 text-sm text-gray-600 dark:text-gray-300',
                                                    'text-right tabular-nums' => $isNumeric,
                                                    'font-medium text-gray-950 dark:text-white' => $loop->first,
                                                ])
                                            >
                                                @if (is_array($cell))
                                                    <x-filament::badge :color="$cell['color'] ?? 'gray'" size="sm">
                                                        {{ $cell['label'] ?? '—' }}
                                                    </x-filament::badge>
                                                @else
                                                    {{ filled($cell) ? $cell : '—' }}
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ count($report['columns']) }}" class="px-6 py-16 text-center">
                                            <div class="flex flex-col items-center gap-3">
                                                <span class="rounded-2xl bg-gray-100 p-4 text-gray-400 dark:bg-white/5 dark:text-gray-500">
                                                    <x-filament::icon :icon="$report['icon']" class="size-8" />
                                                </span>

                                                <div>
                                                    <p class="text-sm font-medium text-gray-950 dark:text-white">
                                                        Nothing to report for these filters
                                                    </p>
                                                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                                        Try widening the period or clearing a filter.
                                                    </p>
                                                </div>

                                                <x-filament::button color="gray" size="sm" wire:click="resetFilters">
                                                    Clear filters
                                                </x-filament::button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="mt-4 flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $report['note'] }}</p>
                    <p class="text-xs text-gray-400 dark:text-gray-500">
                        Exports respect the filters and this report.
                    </p>
                </div>
            </div>
        </section>
    </div>
</x-filament-panels::page>

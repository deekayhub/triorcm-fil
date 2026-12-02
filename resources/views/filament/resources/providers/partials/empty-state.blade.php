<div
    class="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-gray-300 bg-gray-50/60 px-6 py-10 text-center dark:border-white/10 dark:bg-white/[0.02]"
>
    @if ($icon)
        <span class="rounded-full bg-gray-100 p-3 dark:bg-white/5">
            <x-filament::icon :icon="$icon" class="h-6 w-6 text-gray-400 dark:text-gray-500" />
        </span>
    @endif

    <div>
        <p class="text-sm font-medium text-gray-700 dark:text-gray-200">{{ $title }}</p>

        @if ($description)
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $description }}</p>
        @endif
    </div>
</div>

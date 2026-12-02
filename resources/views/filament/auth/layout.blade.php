<x-filament-panels::layout.base :livewire="$livewire">
    <a
        href="#login-main"
        class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-blue-600 focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white"
    >
        Skip to sign in
    </a>

    {{ $slot }}
</x-filament-panels::layout.base>

<x-filament-panels::page>
    <div class="mb-6">
        <h1 class="text-xl font-semibold text-gray-950 dark:text-white">Settings</h1>
        <p class="text-gray-500 dark:text-gray-400">
            Manage system configuration, attestation cycles, document handling, notifications, and security policies.
        </p>
    </div>

    <form wire:submit="save">
        {{ $this->form }}
        <div class="mt-6 flex items-center justify-end gap-3">
            <x-filament::button
                color="gray"
                type="button"
                wire:click="$refresh"
            >
                Reset
            </x-filament::button>
            <x-filament::button
                type="submit"
            >
                Save changes
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>

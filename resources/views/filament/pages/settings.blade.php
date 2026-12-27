<x-filament-panels::page>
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

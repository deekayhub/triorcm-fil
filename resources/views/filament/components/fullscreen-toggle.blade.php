<button
    type="button"
    x-data
    x-on:click="
        if (!document.fullscreenElement) {
            document.documentElement.requestFullscreen();
        } else {
            document.exitFullscreen();
        }
    "
    class="fi-fullscreen-toggle"
    aria-label="Toggle full screen"
>
    <x-filament::icon icon="heroicon-o-arrows-pointing-out" class="size-5" />
</button>

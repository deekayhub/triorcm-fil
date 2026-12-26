<button
    type="button"
    x-data
    x-on:click="
        const html = document.documentElement;
        if (html.classList.contains('dark')) {
            html.classList.remove('dark');
            localStorage.setItem('filament:theme:mode', 'light');
        } else {
            html.classList.add('dark');
            localStorage.setItem('filament:theme:mode', 'dark');
        }
    "
    class="fi-dark-mode-toggle"
    aria-label="Toggle dark mode"
>
    <x-filament::icon icon="heroicon-o-moon" class="size-5 dark:hidden" />
    <x-filament::icon icon="heroicon-o-sun" class="hidden size-5 dark:block" />
</button>

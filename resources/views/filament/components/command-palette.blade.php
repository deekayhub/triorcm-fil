@php
    $commandPaletteCommands = \App\Filament\CommandPalette::commands();

    $commandPaletteData = array_map(
        fn (array $command): array => [
            'group' => $command['group'],
            'label' => $command['label'],
            'keywords' => $command['keywords'],
            'url' => $command['url'],
            'iconHtml' => filled($command['icon'])
                ? \Filament\Support\generate_icon_html($command['icon'])?->toHtml()
                : null,
        ],
        $commandPaletteCommands,
    );
@endphp

@if (filled($commandPaletteData))
    <div
        x-data="{
            open: false,
            query: '',
            active: 0,
            commands: @js($commandPaletteData),
            get filtered() {
                const tokens = this.query.trim().toLowerCase().split(/\s+/).filter(Boolean);

                if (tokens.length === 0) {
                    return this.commands;
                }

                return this.commands.filter((command) =>
                    tokens.every((token) => command.keywords.includes(token)),
                );
            },
            openPalette() {
                this.open = true;
                this.query = '';
                this.active = 0;
                this.$nextTick(() => this.$refs.input?.focus());
            },
            closePalette() {
                this.open = false;
            },
            next() {
                const last = this.filtered.length - 1;

                this.active = this.active >= last ? 0 : this.active + 1;
            },
            previous() {
                const last = this.filtered.length - 1;

                this.active = this.active <= 0 ? last : this.active - 1;
            },
            selectActive() {
                const command = this.filtered[this.active];

                if (! command) {
                    return;
                }

                this.closePalette();

                if (window.Livewire?.navigate) {
                    window.Livewire.navigate(command.url);

                    return;
                }

                window.location.assign(command.url);
            },
        }"
        x-on:keydown.window="if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') { event.preventDefault(); openPalette() }"
        class="fi-command-palette"
    >
        <button
            type="button"
            x-on:click="openPalette()"
            class="fi-command-palette-trigger"
            aria-label="Open command palette"
        >
            <x-filament::icon
                icon="heroicon-o-command-line"
                class="fi-command-palette-trigger-icon"
            />

            <span class="fi-command-palette-trigger-label">Search</span>

            <kbd class="fi-command-palette-trigger-kbd">Ctrl K</kbd>
        </button>

        <template x-if="open">
            <div
                x-on:click.self="closePalette()"
                x-on:keydown.escape.prevent="closePalette()"
                class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-gray-950/50 px-4 py-[10vh] backdrop-blur-sm"
                role="presentation"
            >
                <div
                    role="dialog"
                    aria-modal="true"
                    aria-label="Command palette"
                    class="fi-command-palette-panel"
                >
                    <div class="fi-command-palette-input-row">
                        <x-filament::icon
                            icon="heroicon-o-magnifying-glass"
                            class="fi-command-palette-search-icon"
                        />

                        <input
                            x-ref="input"
                            x-model="query"
                            x-on:input="active = 0"
                            x-on:keydown.arrow-down.prevent="next()"
                            x-on:keydown.arrow-up.prevent="previous()"
                            x-on:keydown.enter.prevent="selectActive()"
                            x-on:keydown.escape.prevent="closePalette()"
                            type="text"
                            placeholder="Type a command or search..."
                            autocomplete="off"
                            spellcheck="false"
                            class="fi-command-palette-input"
                        />

                        <kbd class="fi-command-palette-kbd">Esc</kbd>
                    </div>

                    <div class="fi-command-palette-results">
                        <template x-for="(command, index) in filtered" :key="command.url + ':' + index">
                            <a
                                :href="command.url"
                                x-on:mouseenter="active = index"
                                x-on:click="closePalette()"
                                :class="active === index
                                    ? 'bg-gray-100 text-gray-950 dark:bg-white/10 dark:text-white'
                                    : 'text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-white/5'"
                                class="fi-command-palette-result"
                            >
                                <span class="fi-command-palette-result-icon" x-html="command.iconHtml ?? ''"></span>

                                <span class="fi-command-palette-result-label" x-text="command.label"></span>

                                <span class="fi-command-palette-result-group" x-text="command.group"></span>
                            </a>
                        </template>

                        <p x-show="filtered.length === 0" class="fi-command-palette-empty">
                            No commands found.
                        </p>
                    </div>

                    <div class="fi-command-palette-footer">
                        <span>↑↓ navigate &middot; ↵ open &middot; Esc close</span>

                        <span>{{ count($commandPaletteData) }} commands</span>
                    </div>
                </div>
            </div>
        </template>
    </div>
@endif

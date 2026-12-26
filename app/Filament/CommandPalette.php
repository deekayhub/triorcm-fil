<?php

namespace App\Filament;

use BackedEnum;
use Filament\Facades\Filament;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Str;

class CommandPalette
{
    /**
     * Build the permission-aware list of command palette entries.
     *
     * @return array<int, array{group: string, label: string, keywords: string, url: string, icon: string|BackedEnum|Htmlable|null}>
     */
    public static function commands(): array
    {
        $panel = Filament::getCurrentOrDefaultPanel();

        if (! $panel instanceof Panel) {
            return [];
        }

        return [
            ...static::navigationCommands($panel),
            ...static::createCommands($panel),
        ];
    }

    /**
     * @return array<int, array{group: string, label: string, keywords: string, url: string, icon: string|BackedEnum|Htmlable|null}>
     */
    protected static function navigationCommands(Panel $panel): array
    {
        $commands = [];

        foreach ($panel->getNavigation() as $group) {
            $groupLabel = static::stringify($group->getLabel()) ?: 'Navigate';

            foreach (collect($group->getItems()) as $item) {
                static::collectNavigationItem($item, $groupLabel, $commands);
            }
        }

        return $commands;
    }

    /**
     * @param  array<int, array{group: string, label: string, keywords: string, url: string, icon: string|BackedEnum|Htmlable|null}>  $commands
     */
    protected static function collectNavigationItem(NavigationItem $item, string $groupLabel, array &$commands): void
    {
        $url = $item->getUrl();

        if ($item->isVisible() && filled($url)) {
            $label = static::stringify($item->getLabel()) ?: $url;

            $commands[] = [
                'group' => $groupLabel,
                'label' => $label,
                'keywords' => Str::lower("{$label} {$groupLabel}"),
                'url' => $url,
                'icon' => $item->getIcon(),
            ];
        }

        foreach (collect($item->getChildItems()) as $childItem) {
            static::collectNavigationItem($childItem, $groupLabel, $commands);
        }
    }

    /**
     * @return array<int, array{group: string, label: string, keywords: string, url: string, icon: string|BackedEnum|Htmlable|null}>
     */
    protected static function createCommands(Panel $panel): array
    {
        $commands = [];

        foreach ($panel->getResources() as $resource) {
            if (! $resource::hasPage('create') || ! $resource::canCreate()) {
                continue;
            }

            $modelLabel = $resource::getModelLabel();

            $commands[] = [
                'group' => 'Create',
                'label' => "Create {$modelLabel}",
                'keywords' => Str::lower("new add create {$modelLabel} {$resource::getPluralModelLabel()}"),
                'url' => $resource::getUrl('create'),
                'icon' => $resource::getNavigationIcon(),
            ];
        }

        return $commands;
    }

    protected static function stringify(string|Htmlable|null $value): ?string
    {
        if ($value instanceof Htmlable) {
            return trim(strip_tags($value->toHtml()));
        }

        return $value;
    }
}

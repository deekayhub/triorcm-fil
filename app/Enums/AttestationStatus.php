<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum AttestationStatus: string implements HasColor, HasLabel
{
    case Current = 'current';

    case DueSoon = 'due_soon';

    case Overdue = 'overdue';

    /**
     * Human readable label for the status.
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::Current => 'Current',
            self::DueSoon => 'Due Soon',
            self::Overdue => 'Overdue',
        };
    }

    /**
     * Filament badge colour for the status.
     */
    public function getColor(): string
    {
        return match ($this) {
            self::Current => 'success',
            self::DueSoon => 'warning',
            self::Overdue => 'danger',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->getLabel();
        }

        return $options;
    }
}

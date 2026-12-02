<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum EnrollmentStage: string implements HasColor, HasLabel
{
    case Intake = 'intake';

    case Verification = 'verification';

    case Submitted = 'submitted';

    case Approved = 'approved';

    case Denied = 'denied';

    /**
     * Human readable label for the stage.
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::Intake => 'Intake',
            self::Verification => 'Verification',
            self::Submitted => 'Submitted',
            self::Approved => 'Approved',
            self::Denied => 'Denied',
        };
    }

    /**
     * Filament badge colour for the stage.
     */
    public function getColor(): string
    {
        return match ($this) {
            self::Intake => 'gray',
            self::Verification => 'warning',
            self::Submitted => 'info',
            self::Approved => 'success',
            self::Denied => 'danger',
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

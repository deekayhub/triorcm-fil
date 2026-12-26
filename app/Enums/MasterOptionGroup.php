<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Groups of configurable select options managed in the Master Options module.
 */
enum MasterOptionGroup: string implements HasLabel
{
    case LicenseType = 'license_type';

    case WorkHistoryType = 'work_history_type';

    case DocumentType = 'document_type';

    case Specialty = 'specialty';

    public function getLabel(): string
    {
        return match ($this) {
            self::LicenseType => 'License & ID Types',
            self::WorkHistoryType => 'Education & Work History Types',
            self::DocumentType => 'Document Types',
            self::Specialty => 'Specialties',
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

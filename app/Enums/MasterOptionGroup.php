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

    case PayerType = 'payer_type';

    case PracticeType = 'practice_type';

    case ReportType = 'report_type';

    case TaskPriority = 'task_priority';

    public function getLabel(): string
    {
        return match ($this) {
            self::LicenseType => 'License & ID Types',
            self::WorkHistoryType => 'Education & Work History Types',
            self::DocumentType => 'Document Types',
            self::Specialty => 'Specialties',
            self::PayerType => 'Payer Types',
            self::PracticeType => 'Practice Types',
            self::ReportType => 'Report Types',
            self::TaskPriority => 'Task Priorities',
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

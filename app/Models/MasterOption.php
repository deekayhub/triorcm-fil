<?php

namespace App\Models;

use App\Enums\MasterOptionGroup;
use Database\Factories\MasterOptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

#[Fillable([
    'group',
    'name',
    'value',
    'sort_order',
    'is_active',
])]
class MasterOption extends Model
{
    /** @use HasFactory<MasterOptionFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Default options per group, keyed by stored value => display label.
     *
     * @return array<string, array<string, string>>
     */
    public static function defaults(): array
    {
        return [
            MasterOptionGroup::LicenseType->value => [
                'state_license' => 'State License',
                'dea' => 'DEA',
                'cds' => 'CDS',
                'board_cert' => 'Board Cert',
                'other' => 'Other',
            ],
            MasterOptionGroup::WorkHistoryType->value => [
                'education' => 'Education',
                'training' => 'Training',
                'employment' => 'Employment',
            ],
            MasterOptionGroup::DocumentType->value => [
                'medical_license' => 'Medical License',
                'license_document' => 'License Document',
                'dea_certificate' => 'DEA Certificate',
                'cds_certificate' => 'CDS Certificate',
                'npi_certificate' => 'NPI Certificate',
                'board_certificate' => 'Board Certificate',
                'malpractice_insurance' => 'Malpractice Insurance',
                'w9' => 'W-9',
                'cv' => 'CV',
                'contract' => 'Contract',
                'certification' => 'Certification',
                'identifier' => 'Identifier',
                'other' => 'Other',
            ],
            MasterOptionGroup::Specialty->value => [
                'Family Medicine' => 'Family Medicine',
                'Internal Medicine' => 'Internal Medicine',
                'Pediatrics' => 'Pediatrics',
                'Cardiology' => 'Cardiology',
                'Orthopedics' => 'Orthopedics',
                'Dermatology' => 'Dermatology',
                'Psychiatry' => 'Psychiatry',
                'Neurology' => 'Neurology',
                'OB/GYN' => 'OB/GYN',
                'General Surgery' => 'General Surgery',
                'Emergency Medicine' => 'Emergency Medicine',
                'Geriatrics' => 'Geriatrics',
            ],
        ];
    }

    /**
     * Active options for a group keyed by stored value, in display order.
     *
     * @return array<string, string>
     */
    public static function optionsFor(MasterOptionGroup|string $group): array
    {
        $groupValue = $group instanceof MasterOptionGroup ? $group->value : $group;

        return static::query()
            ->where('group', $groupValue)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->pluck('name', 'value')
            ->all();
    }

    /**
     * All labels for a group (including inactive options) keyed by stored value.
     *
     * @return array<string, string>
     */
    public static function labelsFor(MasterOptionGroup|string $group): array
    {
        $groupValue = $group instanceof MasterOptionGroup ? $group->value : $group;

        return static::query()
            ->where('group', $groupValue)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->pluck('name', 'value')
            ->all();
    }

    /**
     * Resolve the display label for a stored option value.
     */
    public static function labelFor(MasterOptionGroup|string $group, ?string $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        return static::labelsFor($group)[$value] ?? Str::headline($value);
    }
}

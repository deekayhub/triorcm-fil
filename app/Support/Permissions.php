<?php

namespace App\Support;

/**
 * The permission catalog used by the seeder and the Roles & Permissions form.
 */
final class Permissions
{
    /**
     * Permissions grouped by module, keyed by permission name.
     *
     * @return array<string, array<string, string>>
     */
    public static function groups(): array
    {
        return [
            'Providers' => self::crud('providers'),
            'Practices' => self::crud('practices'),
            'Documents' => self::crud('documents'),
            'Enrollments' => self::crud('enrollments'),
            'Attestations' => self::crud('attestations'),
            'Tasks' => self::crud('tasks'),
            'Payers' => self::crud('payers'),
            'Master options' => self::crud('master-options'),
            'Users' => self::crud('users'),
            'Roles' => self::crud('roles'),
            'Reports' => [
                'reports.view_any' => 'View any',
                'reports.export' => 'Export',
            ],
            'Audit logs' => [
                'audit-logs.view_any' => 'View any',
            ],
            'Settings' => [
                'settings.view_any' => 'View any',
                'settings.update' => 'Update',
            ],
        ];
    }

    /**
     * Every permission with a human readable, grouped label.
     *
     * @return array<string, string> permission => label
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::groups() as $group => $groupPermissions) {
            foreach ($groupPermissions as $permission => $label) {
                $options[$permission] = "{$group}: {$label}";
            }
        }

        return $options;
    }

    /**
     * @return list<string>
     */
    public static function allNames(): array
    {
        return array_keys(self::options());
    }

    /**
     * @return array<string, string>
     */
    private static function crud(string $module): array
    {
        return [
            "{$module}.view_any" => 'View any',
            "{$module}.create" => 'Create',
            "{$module}.update" => 'Update',
            "{$module}.delete" => 'Delete',
        ];
    }
}

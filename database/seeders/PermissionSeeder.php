<?php

namespace Database\Seeders;

use App\Support\Permissions;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionSeeder extends Seeder
{
    /**
     * Create every permission and sync the module matrix onto each role.
     */
    public function run(): void
    {
        foreach (Permissions::allNames() as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $all = Permissions::allNames();

        $credentialing = array_values(array_filter(
            $all,
            fn (string $permission): bool => ! str_starts_with($permission, 'roles.')
                && ! str_starts_with($permission, 'users.')
                && ! str_starts_with($permission, 'reports.')
                && ! str_starts_with($permission, 'audit-logs.')
                && ! str_starts_with($permission, 'settings.'),
        ));

        $readOnly = array_values(array_filter($all, fn (string $permission): bool => str_ends_with($permission, '.view_any')));

        $matrix = [
            'Super Admin' => $all,
            'Admin' => $all,
            'Credentialing Manager' => array_values(array_filter(
                $all,
                fn (string $permission): bool => str_starts_with($permission, 'master-options.')
                    || str_starts_with($permission, 'reports.')
                    || str_starts_with($permission, 'audit-logs.')
                    || str_starts_with($permission, 'settings.')
                    || str_starts_with($permission, 'users.view_any')
                    || str_starts_with($permission, 'roles.view_any')
                    || in_array($permission, $credentialing, true),
            )),
            'Specialist' => array_values(array_filter(
                $all,
                fn (string $permission): bool => str_starts_with($permission, 'documents.')
                    || str_starts_with($permission, 'tasks.')
                    || str_starts_with($permission, 'providers.view_any')
                    || str_starts_with($permission, 'practices.view_any')
                    || str_starts_with($permission, 'enrollments.view_any')
                    || str_starts_with($permission, 'attestations.view_any')
                    || str_starts_with($permission, 'payers.view_any'),
            )),
            'Read-only' => $readOnly,
        ];

        foreach ($matrix as $roleName => $permissions) {
            $role = Role::findOrCreate($roleName, 'web');

            $role->syncPermissions($permissions);
        }
    }
}

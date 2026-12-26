<?php

namespace App\Policies;

use App\Models\User;
use Spatie\Permission\Models\Role;

/**
 * Role-based access for the Roles & Permissions module.
 */
class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canView($user);
    }

    public function view(User $user, Role $role): bool
    {
        return $this->canView($user);
    }

    public function create(User $user): bool
    {
        return $this->canManage($user);
    }

    public function update(User $user, Role $role): bool
    {
        return $this->canManage($user);
    }

    public function delete(User $user, Role $role): bool
    {
        return $this->canManage($user) && $role->name !== 'Super Admin';
    }

    public function deleteAny(User $user): bool
    {
        return $this->canManage($user);
    }

    public function restore(User $user, Role $role): bool
    {
        return false;
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    public function forceDelete(User $user, Role $role): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    /**
     * Every panel role may browse the role list.
     */
    private function canView(User $user): bool
    {
        return $user->hasAnyRole(['Super Admin', 'Admin', 'Credentialing Manager', 'Specialist', 'Read-only']);
    }

    /**
     * Only administrators may create, edit or remove roles.
     */
    private function canManage(User $user): bool
    {
        return $user->hasAnyRole(['Super Admin', 'Admin']);
    }
}

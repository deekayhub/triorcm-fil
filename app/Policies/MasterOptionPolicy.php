<?php

namespace App\Policies;

use App\Models\MasterOption;
use App\Models\User;

/**
 * Role-based access for the Master Options module.
 */
class MasterOptionPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canView($user);
    }

    public function view(User $user, MasterOption $model): bool
    {
        return $this->canView($user);
    }

    public function create(User $user): bool
    {
        return $this->canManage($user);
    }

    public function update(User $user, MasterOption $model): bool
    {
        return $this->canManage($user);
    }

    public function delete(User $user, MasterOption $model): bool
    {
        return $this->canManage($user);
    }

    public function deleteAny(User $user): bool
    {
        return $this->canManage($user);
    }

    public function restore(User $user, MasterOption $model): bool
    {
        return false;
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    public function forceDelete(User $user, MasterOption $model): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    /**
     * Every panel role may view the configured option lists.
     */
    private function canView(User $user): bool
    {
        return $user->hasAnyRole(['Super Admin', 'Admin', 'Credentialing Manager', 'Specialist', 'Read-only']);
    }

    /**
     * Only administrators may change the option lists.
     */
    private function canManage(User $user): bool
    {
        return $user->hasAnyRole(['Super Admin', 'Admin']);
    }
}

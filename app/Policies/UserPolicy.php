<?php

namespace App\Policies;

use App\Models\User;

/**
 * Solo il super admin gestisce gli utenti.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function view(User $user, User $model): bool
    {
        return $user->isSuperAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, User $model): bool
    {
        return $user->isSuperAdmin();
    }

    /** Nessuno può eliminare il proprio account dal pannello. */
    public function delete(User $user, User $model): bool
    {
        return $user->isSuperAdmin() && $user->isNot($model);
    }

    public function deleteAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }
}

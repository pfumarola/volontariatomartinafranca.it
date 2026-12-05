<?php

namespace App\Policies;

use App\Models\Association;
use App\Models\User;

class AssociationPolicy
{
    public function before(User $user): ?bool
    {
        return $user->isSuperAdmin() ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return false;
    }

    public function view(User $user, Association $association): bool
    {
        return $user->isEditorOf($association);
    }

    public function create(User $user): bool
    {
        return false;
    }

    /** Gli editor possono aggiornare la scheda della propria associazione. */
    public function update(User $user, Association $association): bool
    {
        return $user->isEditorOf($association);
    }

    public function delete(User $user, Association $association): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}

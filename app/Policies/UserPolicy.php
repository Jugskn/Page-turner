<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function manageDataTransfer(User $user): bool
    {
        return $user->isAdmin();
    }

    public function viewAudits(User $user): bool
    {
        return $user->isAdmin();
    }
}

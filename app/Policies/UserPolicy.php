<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->es_admin;
    }

    public function create(User $user): bool
    {
        return (bool) $user->es_admin;
    }

    public function update(User $user, User $target): bool
    {
        return (bool) $user->es_admin;
    }

    public function delete(User $user, User $target): bool
    {
        return (bool) $user->es_admin && ! $user->is($target);
    }
}

<?php

namespace App\Policies;

use App\Models\Feature;
use App\Models\User;

class FeaturePolicy
{
    /**
     * Puerta de entrada: solo los usuarios administrador
     * pueden realizar cualquier acción sobre las features.
     */
    public function before(User $user, string $ability): ?bool
    {
        return (bool) $user->es_admin;
    }

    public function viewAny(User $user): bool
    {
        return (bool) $user->es_admin;
    }

    public function view(User $user, Feature $feature): bool
    {
        return (bool) $user->es_admin;
    }

    public function create(User $user): bool
    {
        return (bool) $user->es_admin;
    }

    public function update(User $user, Feature $feature): bool
    {
        return (bool) $user->es_admin;
    }

    public function delete(User $user, Feature $feature): bool
    {
        return (bool) $user->es_admin;
    }
}

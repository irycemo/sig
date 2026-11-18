<?php

namespace App\Policies;

use App\Models\Capa;
use App\Models\User;

class CapaPolicy
{
    /**
     * Puerta de entrada: solo los usuarios administrador
     * pueden realizar cualquier acción sobre las capas.
     */
    public function before(User $user, string $ability): ?bool
    {
        return (bool) $user->es_admin;
    }

    public function viewAny(User $user): bool
    {
        return (bool) $user->es_admin;
    }

    public function view(User $user, Capa $capa): bool
    {
        return (bool) $user->es_admin;
    }

    public function create(User $user): bool
    {
        return (bool) $user->es_admin;
    }

    public function update(User $user, Capa $capa): bool
    {
        return (bool) $user->es_admin;
    }

    public function delete(User $user, Capa $capa): bool
    {
        return (bool) $user->es_admin;
    }
}

<?php

namespace App\Policies;

use App\Models\Consulta;
use App\Models\Mascota;
use App\Models\User;

class ConsultaPolicy
{
    public function viewAny(User $user, ?Mascota $mascota = null): bool
    {
        if ($user->hasAnyRole(['admin', 'veterinario'])) {
            return true;
        }

        if ($mascota) {
            return (int) $mascota->user_id === (int) $user->id;
        }

        return $user->hasRole('cliente');
    }

    public function view(User $user, Consulta $consulta): bool
    {
        if ($user->hasAnyRole(['admin', 'veterinario'])) {
            return true;
        }

        return (int) $consulta->mascota?->user_id === (int) $user->id;
    }

    public function create(User $user, ?Mascota $mascota = null): bool
    {
        return $user->hasAnyRole(['admin', 'veterinario']);
    }

    public function update(User $user, Consulta $consulta): bool
    {
        return $user->hasAnyRole(['admin', 'veterinario']);
    }

    public function delete(User $user, Consulta $consulta): bool
    {
        return $user->hasAnyRole(['admin', 'veterinario']);
    }
}
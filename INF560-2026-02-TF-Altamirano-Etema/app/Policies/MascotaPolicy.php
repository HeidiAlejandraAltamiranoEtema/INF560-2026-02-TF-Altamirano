<?php

namespace App\Policies;

use App\Models\Mascota;
use App\Models\User;

class MascotaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'veterinario', 'cliente']);
    }

    public function view(User $user, Mascota $mascota): bool
    {
        if ($user->hasAnyRole(['admin', 'veterinario'])) {
            return true;
        }

        return (int) $mascota->user_id === (int) $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'veterinario', 'cliente']);
    }

    public function update(User $user, Mascota $mascota): bool
    {
        if ($user->hasAnyRole(['admin', 'veterinario'])) {
            return true;
        }

        return (int) $mascota->user_id === (int) $user->id;
    }

    public function delete(User $user, Mascota $mascota): bool
    {
        if ($user->hasAnyRole(['admin', 'veterinario'])) {
            return true;
        }

        return (int) $mascota->user_id === (int) $user->id;
    }
}
<?php

namespace App\Services;

use App\Models\Mascota;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class MascotaService
{
    public function listar(array $filters, User $user): LengthAwarePaginator
    {
        $query = Mascota::query()->with(['propietario'])->withCount(['consultas', 'vacunas']);

        if ($user->hasRole('cliente')) {
            $query->where('user_id', $user->id);
        }

        if (! empty($filters['especie'])) {
            $query->where('especie', $filters['especie']);
        }

        if (! empty($filters['estado'])) {
            $query->where('estado', $filters['estado']);
        }

        if (! empty($filters['q'])) {
            $q = $filters['q'];
            $query->where(function ($sub) use ($q) {
                $sub->where('nombre', 'ILIKE', "%{$q}%")
                    ->orWhere('raza', 'ILIKE', "%{$q}%")
                    ->orWhere('especie', 'ILIKE', "%{$q}%");
            });
        }

        $sort = $filters['sort'] ?? '-created_at';
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = ltrim($sort, '-');

        $allowedSorts = ['id', 'nombre', 'especie', 'peso_kg', 'created_at', 'fecha'];
        if ($column === 'fecha') {
            $column = 'created_at';
        }
        if (! in_array($column, $allowedSorts, true)) {
            $column = 'created_at';
        }

        $perPage = min((int) ($filters['per_page'] ?? 15), 100);

        return $query->orderBy($column, $direction)->paginate($perPage);
    }

    public function subirFoto(Mascota $mascota, UploadedFile $file): string
    {
        if ($mascota->foto_url) {
            $oldPath = str_replace('/storage/', '', parse_url($mascota->foto_url, PHP_URL_PATH) ?? '');
            if ($oldPath && Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }
        }

        $path = $file->store('mascotas', 'public');
        $url = Storage::disk('public')->url($path);

        $mascota->update(['foto_url' => $url]);

        return $url;
    }
}
<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\MascotaResource;
use App\Models\Mascota;
use App\Services\MascotaService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class MascotaController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private readonly MascotaService $mascotaService)
    {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Mascota::class);

        $mascotas = $this->mascotaService->listar($request->all(), $request->user());

        return MascotaResource::collection($mascotas);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Mascota::class);

        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'especie' => ['required', 'string', 'max:60'],
            'raza' => ['nullable', 'string', 'max:100'],
            'edad_meses' => ['nullable', 'integer', 'min:0', 'max:360'],
            'peso_kg' => ['nullable', 'numeric', 'min:0.1', 'max:200'],
            'estado' => ['nullable', Rule::in(['activo', 'en_tratamiento', 'alta'])],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $ownerId = $request->user()->hasAnyRole(['admin', 'veterinario']) && ! empty($validated['user_id'])
            ? $validated['user_id']
            : $request->user()->id;

        $mascota = Mascota::create([
            ...$validated,
            'user_id' => $ownerId,
            'estado' => $validated['estado'] ?? 'activo',
        ]);

        return (new MascotaResource($mascota->load('propietario')))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Mascota $mascota): MascotaResource
    {
        $this->authorize('view', $mascota);

        return new MascotaResource($mascota->load(['propietario', 'consultas', 'vacunas']));
    }

    public function update(Request $request, Mascota $mascota): MascotaResource
    {
        $this->authorize('update', $mascota);

        $validated = $request->validate([
            'nombre' => ['sometimes', 'string', 'max:120'],
            'especie' => ['sometimes', 'string', 'max:60'],
            'raza' => ['nullable', 'string', 'max:100'],
            'edad_meses' => ['nullable', 'integer', 'min:0', 'max:360'],
            'peso_kg' => ['nullable', 'numeric', 'min:0.1', 'max:200'],
            'estado' => ['nullable', Rule::in(['activo', 'en_tratamiento', 'alta'])],
        ]);

        $mascota->update($validated);

        return new MascotaResource($mascota->fresh()->load('propietario'));
    }

    public function destroy(Mascota $mascota): Response
    {
        $this->authorize('delete', $mascota);

        $mascota->delete();

        return response()->noContent();
    }

    public function uploadFoto(Request $request, Mascota $mascota): JsonResponse
    {
        $this->authorize('update', $mascota);

        $request->validate([
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $url = $this->mascotaService->subirFoto($mascota, $request->file('foto'));

        return response()->json([
            'message' => 'Imagen subida correctamente.',
            'foto_url' => $url,
        ], 200);
    }
}
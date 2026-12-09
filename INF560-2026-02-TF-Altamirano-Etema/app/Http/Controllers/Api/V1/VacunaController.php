<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\VacunaResource;
use App\Models\Vacuna;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class VacunaController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Vacuna::query()->with('mascota');

        if ($request->user()->hasRole('cliente')) {
            $query->whereHas('mascota', fn ($q) => $q->where('user_id', $request->user()->id));
        }

        if (! empty($request->q)) {
            $query->where('nombre_vacuna', 'ILIKE', "%{$request->q}%");
        }

        return VacunaResource::collection($query->latest('fecha_aplicacion')->paginate(15));
    }

    public function store(Request $request): JsonResponse
    {
        if (! $request->user()->hasAnyRole(['admin', 'veterinario'])) {
            abort(403);
        }

        $validated = $request->validate([
            'mascota_id' => ['required', 'integer', 'exists:mascotas,id'],
            'nombre_vacuna' => ['required', 'string', 'max:120'],
            'lote' => ['nullable', 'string', 'max:60'],
            'fecha_aplicacion' => ['required', 'date'],
            'proxima_dosis' => ['nullable', 'date', 'after_or_equal:fecha_aplicacion'],
        ]);

        $vacuna = Vacuna::create($validated);

        return (new VacunaResource($vacuna->load('mascota')))->response()->setStatusCode(201);
    }

    public function show(Request $request, Vacuna $vacuna): VacunaResource
    {
        $vacuna->load('mascota');
        if ($request->user()->hasRole('cliente') && $vacuna->mascota?->user_id !== $request->user()->id) {
            abort(403);
        }

        return new VacunaResource($vacuna);
    }

    public function update(Request $request, Vacuna $vacuna): VacunaResource
    {
        if (! $request->user()->hasAnyRole(['admin', 'veterinario'])) {
            abort(403);
        }

        $validated = $request->validate([
            'nombre_vacuna' => ['sometimes', 'string', 'max:120'],
            'lote' => ['nullable', 'string', 'max:60'],
            'fecha_aplicacion' => ['sometimes', 'date'],
            'proxima_dosis' => ['nullable', 'date'],
        ]);

        $vacuna->update($validated);

        return new VacunaResource($vacuna->fresh()->load('mascota'));
    }

    public function destroy(Request $request, Vacuna $vacuna): Response
    {
        if (! $request->user()->hasRole('admin')) {
            abort(403);
        }

        $vacuna->delete();

        return response()->noContent();
    }
}
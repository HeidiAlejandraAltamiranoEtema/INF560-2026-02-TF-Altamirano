<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\ServicioResource;
use App\Models\Servicio;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ServicioController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Servicio::query();

        if (! empty($request->q)) {
            $query->where('nombre', 'ILIKE', "%{$request->q}%");
        }

        if ($request->has('activo')) {
            $query->where('activo', filter_var($request->activo, FILTER_VALIDATE_BOOLEAN));
        }

        return ServicioResource::collection($query->orderBy('nombre')->paginate(15));
    }

    public function store(Request $request): JsonResponse
    {
        if (! $request->user()->hasAnyRole(['admin', 'veterinario'])) {
            abort(403);
        }

        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'descripcion' => ['nullable', 'string'],
            'precio_base' => ['required', 'numeric', 'min:0'],
            'duracion_minutos' => ['nullable', 'integer', 'min:5', 'max:480'],
            'activo' => ['nullable', 'boolean'],
        ]);

        $servicio = Servicio::create($validated);

        return (new ServicioResource($servicio))->response()->setStatusCode(201);
    }

    public function show(Servicio $servicio): ServicioResource
    {
        return new ServicioResource($servicio);
    }

    public function update(Request $request, Servicio $servicio): ServicioResource
    {
        if (! $request->user()->hasAnyRole(['admin', 'veterinario'])) {
            abort(403);
        }

        $validated = $request->validate([
            'nombre' => ['sometimes', 'string', 'max:120'],
            'descripcion' => ['nullable', 'string'],
            'precio_base' => ['sometimes', 'numeric', 'min:0'],
            'duracion_minutos' => ['nullable', 'integer', 'min:5', 'max:480'],
            'activo' => ['nullable', 'boolean'],
        ]);

        $servicio->update($validated);

        return new ServicioResource($servicio->fresh());
    }

    public function destroy(Request $request, Servicio $servicio): Response
    {
        if (! $request->user()->hasRole('admin')) {
            abort(403);
        }

        $servicio->delete();

        return response()->noContent();
    }
}
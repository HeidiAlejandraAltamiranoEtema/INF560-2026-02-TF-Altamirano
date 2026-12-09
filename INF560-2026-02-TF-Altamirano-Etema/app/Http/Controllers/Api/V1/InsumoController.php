<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\InsumoResource;
use App\Models\Insumo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class InsumoController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        if (! $request->user()->hasAnyRole(['admin', 'veterinario'])) {
            abort(403);
        }

        $query = Insumo::query();

        if (! empty($request->q)) {
            $query->where('nombre', 'ILIKE', "%{$request->q}%");
        }

        if (! empty($request->categoria)) {
            $query->where('categoria', $request->categoria);
        }

        return InsumoResource::collection($query->orderBy('nombre')->paginate(15));
    }

    public function store(Request $request): JsonResponse
    {
        if (! $request->user()->hasAnyRole(['admin', 'veterinario'])) {
            abort(403);
        }

        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'categoria' => ['required', 'string', 'max:60'],
            'stock' => ['required', 'integer', 'min:0'],
            'precio_unitario' => ['required', 'numeric', 'min:0'],
            'fecha_vencimiento' => ['nullable', 'date'],
        ]);

        $insumo = Insumo::create($validated);

        return (new InsumoResource($insumo))->response()->setStatusCode(201);
    }

    public function show(Request $request, Insumo $insumo): InsumoResource
    {
        if (! $request->user()->hasAnyRole(['admin', 'veterinario'])) {
            abort(403);
        }

        return new InsumoResource($insumo);
    }

    public function update(Request $request, Insumo $insumo): InsumoResource
    {
        if (! $request->user()->hasAnyRole(['admin', 'veterinario'])) {
            abort(403);
        }

        $validated = $request->validate([
            'nombre' => ['sometimes', 'string', 'max:120'],
            'categoria' => ['sometimes', 'string', 'max:60'],
            'stock' => ['sometimes', 'integer', 'min:0'],
            'precio_unitario' => ['sometimes', 'numeric', 'min:0'],
            'fecha_vencimiento' => ['nullable', 'date'],
        ]);

        $insumo->update($validated);

        return new InsumoResource($insumo->fresh());
    }

    public function destroy(Request $request, Insumo $insumo): Response
    {
        if (! $request->user()->hasRole('admin')) {
            abort(403);
        }

        $insumo->delete();

        return response()->noContent();
    }
}
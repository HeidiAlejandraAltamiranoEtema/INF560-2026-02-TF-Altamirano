<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\ConsultaResource;
use App\Models\Consulta;
use App\Models\Mascota;
use App\Services\ConsultaService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class ConsultaController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private readonly ConsultaService $consultaService)
    {
    }

    public function index(Mascota $mascota): AnonymousResourceCollection
    {
        $this->authorize('viewAny', [Consulta::class, $mascota]);

        $consultas = $mascota->consultas()
            ->with(['servicios', 'veterinario'])
            ->latest('fecha_consulta')
            ->paginate(15);

        return ConsultaResource::collection($consultas);
    }

    public function store(Request $request, Mascota $mascota): JsonResponse
    {
        $this->authorize('create', [Consulta::class, $mascota]);

        $validated = $request->validate([
            'fecha_consulta' => ['required', 'date'],
            'motivo' => ['required', 'string', 'max:255'],
            'diagnostico' => ['nullable', 'string'],
            'estado' => ['nullable', Rule::in(['pendiente', 'atendida', 'cancelada'])],
            'servicios' => ['nullable', 'array'],
            'servicios.*.servicio_id' => ['required', 'integer', 'exists:servicios,id'],
            'servicios.*.cantidad' => ['nullable', 'integer', 'min:1', 'max:50'],
            'servicios.*.precio_aplicado' => ['nullable', 'numeric', 'min:0'],
            'servicios.*.observaciones' => ['nullable', 'string', 'max:255'],
        ]);

        $consulta = $this->consultaService->crearConServicios($mascota, $validated, $request->user());

        return (new ConsultaResource($consulta))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Mascota $mascota, Consulta $consulta): ConsultaResource
    {
        abort_if($consulta->mascota_id !== $mascota->id, 404, 'Consulta no encontrada para esta mascota.');
        $this->authorize('view', $consulta);

        return new ConsultaResource($consulta->load(['servicios', 'veterinario']));
    }

    public function update(Request $request, Mascota $mascota, Consulta $consulta): ConsultaResource
    {
        abort_if($consulta->mascota_id !== $mascota->id, 404, 'Consulta no encontrada para esta mascota.');
        $this->authorize('update', $consulta);

        $validated = $request->validate([
            'fecha_consulta' => ['sometimes', 'date'],
            'motivo' => ['sometimes', 'string', 'max:255'],
            'diagnostico' => ['nullable', 'string'],
            'estado' => ['nullable', Rule::in(['pendiente', 'atendida', 'cancelada'])],
        ]);

        $consulta->update($validated);

        return new ConsultaResource($consulta->fresh()->load(['servicios', 'veterinario']));
    }

    public function destroy(Mascota $mascota, Consulta $consulta): Response
    {
        abort_if($consulta->mascota_id !== $mascota->id, 404, 'Consulta no encontrada para esta mascota.');
        $this->authorize('delete', $consulta);

        $consulta->delete();

        return response()->noContent();
    }
}
<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Consulta;
use App\Models\Insumo;
use App\Models\Mascota;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class EstadisticaController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'data' => [
                'total_usuarios' => User::count(),
                'total_mascotas' => Mascota::count(),
                'mascotas_por_especie' => Mascota::selectRaw('especie, count(*) as total')
                    ->groupBy('especie')
                    ->pluck('total', 'especie'),
                'total_consultas' => Consulta::count(),
                'ingresos_consultas' => (float) Consulta::sum('costo_total'),
                'insumos_bajo_stock' => Insumo::where('stock', '<=', 15)->count(),
            ],
        ], 200);
    }
}


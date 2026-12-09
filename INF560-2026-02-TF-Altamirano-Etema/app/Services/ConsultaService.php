<?php

namespace App\Services;

use App\Models\Consulta;
use App\Models\Mascota;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ConsultaService
{
    public function crearConServicios(Mascota $mascota, array $data, ?User $veterinario = null): Consulta
    {
        return DB::transaction(function () use ($mascota, $data, $veterinario) {
            $consulta = Consulta::create([
                'mascota_id' => $mascota->id,
                'veterinario_id' => $veterinario?->id,
                'fecha_consulta' => $data['fecha_consulta'],
                'motivo' => $data['motivo'],
                'diagnostico' => $data['diagnostico'] ?? null,
                'costo_total' => 0,
                'estado' => $data['estado'] ?? 'pendiente',
            ]);

            $total = 0;

            if (! empty($data['servicios'])) {
                foreach ($data['servicios'] as $item) {
                    $servicio = Servicio::findOrFail($item['servicio_id']);
                    $cantidad = (int) ($item['cantidad'] ?? 1);
                    $precio = (float) ($item['precio_aplicado'] ?? $servicio->precio_base);

                    $consulta->servicios()->attach($servicio->id, [
                        'cantidad' => $cantidad,
                        'precio_aplicado' => $precio,
                        'observaciones' => $item['observaciones'] ?? null,
                    ]);

                    $total += $cantidad * $precio;
                }
            }

            $consulta->update(['costo_total' => $total]);

            return $consulta->load(['servicios', 'mascota']);
        });
    }
}
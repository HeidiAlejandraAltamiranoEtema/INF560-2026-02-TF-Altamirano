<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ConsultaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'mascota_id' => $this->mascota_id,
            'veterinario_id' => $this->veterinario_id,
            'fecha_consulta' => $this->fecha_consulta?->toDateString(),
            'motivo' => $this->motivo,
            'diagnostico' => $this->diagnostico,
            'costo_total' => $this->costo_total,
            'estado' => $this->estado,
            'servicios' => $this->whenLoaded('servicios', fn () => $this->servicios->map(fn ($s) => [
                'id' => $s->id,
                'nombre' => $s->nombre,
                'precio_base' => $s->precio_base,
                'pivot' => [
                    'cantidad' => $s->pivot->cantidad,
                    'precio_aplicado' => $s->pivot->precio_aplicado,
                    'observaciones' => $s->pivot->observaciones,
                ],
            ])),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

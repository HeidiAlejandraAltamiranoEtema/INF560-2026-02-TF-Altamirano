<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MascotaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'especie' => $this->especie,
            'raza' => $this->raza,
            'edad_meses' => $this->edad_meses,
            'peso_kg' => $this->peso_kg,
            'estado' => $this->estado,
            'foto_url' => $this->foto_url,
            'propietario' => $this->whenLoaded('propietario', fn () => [
                'id' => $this->propietario->id,
                'name' => $this->propietario->name,
                'email' => $this->propietario->email,
            ]),
            'consultas_count' => $this->whenCounted('consultas'),
            'vacunas_count' => $this->whenCounted('vacunas'),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

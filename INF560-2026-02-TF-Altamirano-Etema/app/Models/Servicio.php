<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Servicio extends Model
{
    use HasFactory;

    protected $table = 'servicios';

    protected $fillable = [
        'nombre',
        'descripcion',
        'precio_base',
        'duracion_minutos',
    ];

    protected function casts(): array
    {
        return [
            'precio_base' => 'decimal:2',
            'duracion_minutos' => 'integer',
        ];
    }

    public function consultas(): BelongsToMany
    {
        return $this->belongsToMany(Consulta::class, 'consulta_servicio')
            ->withPivot(['cantidad', 'precio_aplicado', 'observaciones'])
            ->withTimestamps();
    }
}
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Consulta extends Model
{
    use HasFactory;

    protected $table = 'consultas';

    protected $fillable = [
        'mascota_id',
        'veterinario_id',
        'fecha_consulta',
        'motivo',
        'diagnostico',
        'costo_total',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'fecha_consulta' => 'date',
            'costo_total' => 'decimal:2',
        ];
    }

    public function mascota(): BelongsTo
    {
        return $this->belongsTo(Mascota::class, 'mascota_id');
    }

    public function veterinario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'veterinario_id');
    }

    public function servicios(): BelongsToMany
    {
        return $this->belongsToMany(Servicio::class, 'consulta_servicio')
            ->withPivot(['cantidad', 'precio_aplicado', 'observaciones'])
            ->withTimestamps();
    }
}
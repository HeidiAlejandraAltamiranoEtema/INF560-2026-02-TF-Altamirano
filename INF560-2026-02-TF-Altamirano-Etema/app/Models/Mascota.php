<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Mascota extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'mascotas';

    protected $fillable = [
        'user_id',
        'nombre',
        'especie',
        'raza',
        'edad_meses',
        'peso_kg',
        'estado',
        'foto_url',
    ];

    protected function casts(): array
    {
        return [
            'edad_meses' => 'integer',
            'peso_kg' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function propietario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function consultas(): HasMany
    {
        return $this->hasMany(Consulta::class, 'mascota_id');
    }

    public function vacunas(): HasMany
    {
        return $this->hasMany(Vacuna::class, 'mascota_id');
    }
}
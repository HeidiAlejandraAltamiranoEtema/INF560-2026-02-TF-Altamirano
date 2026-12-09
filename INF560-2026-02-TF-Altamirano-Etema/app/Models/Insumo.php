<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Insumo extends Model
{
    use HasFactory;

    protected $table = 'insumos';

    protected $fillable = [
        'nombre',
        'categoria',
        'stock',
        'precio_unitario',
    ];

    protected function casts(): array
    {
        return [
            'stock' => 'integer',
            'precio_unitario' => 'decimal:2',
        ];
    }
}
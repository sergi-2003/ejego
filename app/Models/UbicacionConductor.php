<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UbicacionConductor extends Model
{
    protected $table = 'ubicaciones_conductores';

    public $timestamps = false;

    protected $fillable = [
        'usuario_id',
        'latitud',
        'longitud',
        'disponible',
        'ultima_actualizacion',
    ];

    protected function casts(): array
    {
        return [
            'latitud' => 'decimal:7',
            'longitud' => 'decimal:7',
            'disponible' => 'boolean',
            'ultima_actualizacion' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function conductor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}

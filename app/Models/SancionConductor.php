<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SancionConductor extends Model
{
    protected $table = 'sanciones_conductores';

    protected $fillable = [
        'usuario_id',
        'administrador_id',
        'tipo',
        'motivo',
        'fecha_inicio',
        'fecha_fin',
        'estado',
        'observaciones',
    ];

    protected $casts = [
        'fecha_inicio' => 'datetime',
        'fecha_fin' => 'datetime',
    ];

    public function conductor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function administrador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'administrador_id');
    }
}
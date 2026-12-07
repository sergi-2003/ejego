<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OfertaViaje extends Model
{
    protected $table = 'ofertas_viaje';

    public $timestamps = false;

    protected $fillable = [
        'viaje_id',
        'conductor_id',
        'tarifa_ofertada',
        'estado',
        'fecha_oferta',
        'fecha_respuesta',
    ];

    protected function casts(): array
    {
        return [
            'tarifa_ofertada' => 'decimal:2',
            'fecha_oferta' => 'datetime',
            'fecha_respuesta' => 'datetime',
        ];
    }

    public function viaje(): BelongsTo
    {
        return $this->belongsTo(Viaje::class, 'viaje_id');
    }

    public function conductor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'conductor_id');
    }
}

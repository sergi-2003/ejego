<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Viaje extends Model
{
    protected $table = 'viajes';

    public $timestamps = false;

    protected $fillable = [
        'pasajero_id',
        'conductor_id',
        'vehiculo_id',
        'origen_direccion',
        'origen_latitud',
        'origen_longitud',
        'destino_direccion',
        'destino_latitud',
        'destino_longitud',
        'tipo_vehiculo',
        'tarifa_propuesta',
        'estado',
        'fecha_solicitud',
        'fecha_aceptacion',
        'fecha_inicio',
        'fecha_finalizacion',
    ];

    protected function casts(): array
    {
        return [
            'origen_latitud' => 'decimal:7',
            'origen_longitud' => 'decimal:7',
            'destino_latitud' => 'decimal:7',
            'destino_longitud' => 'decimal:7',
            'tarifa_propuesta' => 'decimal:2',
            'fecha_solicitud' => 'datetime',
            'fecha_aceptacion' => 'datetime',
            'fecha_inicio' => 'datetime',
            'fecha_finalizacion' => 'datetime',
        ];
    }

    public function pasajero(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'pasajero_id');
    }

    public function conductor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'conductor_id');
    }

    public function vehiculo(): BelongsTo
    {
        return $this->belongsTo(Vehiculo::class, 'vehiculo_id');
    }

    public function ofertas(): HasMany
    {
        return $this->hasMany(OfertaViaje::class, 'viaje_id');
    }
}

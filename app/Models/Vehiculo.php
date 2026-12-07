<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vehiculo extends Model
{
    protected $table = 'vehiculos';

  protected $fillable = [
    'usuario_id',
    'tipo_vehiculo',
    'propiedad',
    'placa',
    'marca',
    'modelo',
    'anio',
    'color',
    'numero_puertas',
    'numero_asientos',
    'tipo_motocicleta',
    'cilindraje',
    'requiere_tecnomecanica',
    'activo',
    'verificado',
];
    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'verificado' => 'boolean',
        ];
    }

    public function conductor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PerfilConductor extends Model
{
    protected $table = 'perfiles_conductor';

    protected $fillable = [
        'usuario_id',
        'ciudad_servicio',
        'categoria_licencia',
        'numero_licencia',
        'contacto_emergencia',
        'celular_emergencia',
        'estado_verificacion',
        'observaciones',
    ];

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}

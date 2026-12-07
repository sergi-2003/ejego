<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConfiguracionTarifaUrbana extends Model
{
    protected $table = 'configuracion_tarifas_urbanas';

    protected $fillable = [
        'ciudad',
        'tipo_vehiculo',
        'minimo_inicial',
        'tipo_salario_minimo',
        'kilometros_incluidos',
        'minutos_incluidos',
        'costo_minimo',
        'precio_kilometro',
        'precio_minuto',
        'valor_distancia_por_turnos',
        'costo_incremental_tiempo',
        'velocidad_minima_kmh',
        'tipo_conteo',
        'configurado',
        'activo',
        'fecha_vigencia_desde',
        'fecha_vigencia_hasta',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'minimo_inicial' => 'decimal:2',
            'kilometros_incluidos' => 'decimal:2',
            'minutos_incluidos' => 'integer',
            'costo_minimo' => 'decimal:2',
            'precio_kilometro' => 'decimal:2',
            'precio_minuto' => 'decimal:2',
            'velocidad_minima_kmh' => 'decimal:2',
            'configurado' => 'boolean',
            'activo' => 'boolean',
            'fecha_vigencia_desde' => 'date',
            'fecha_vigencia_hasta' => 'date',
        ];
    }
}

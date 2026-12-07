<?php

namespace App\Services;

use App\Models\ConfiguracionTarifaUrbana;
use Illuminate\Support\Carbon;
use RuntimeException;

class CalculadoraTarifaUrbana
{
    public function calcular(
        string $ciudad,
        string $tipoVehiculo,
        float $kilometros,
        int $minutos
    ): array {

        if ($kilometros < 0 || $minutos < 0) {
            throw new RuntimeException(
                'La distancia y el tiempo no pueden ser negativos.'
            );
        }

        $hoy = Carbon::today()->toDateString();

        $config = ConfiguracionTarifaUrbana::query()
            ->where('ciudad', $ciudad)
            ->where('tipo_vehiculo', $tipoVehiculo)
            ->where('activo', true)
            ->where('configurado', true)
            ->whereDate('fecha_vigencia_desde', '<=', $hoy)
            ->where(function ($query) use ($hoy) {
                $query->whereNull('fecha_vigencia_hasta')
                    ->orWhereDate('fecha_vigencia_hasta', '>=', $hoy);
            })
            ->orderByDesc('fecha_vigencia_desde')
            ->first();

        if (!$config) {
            throw new RuntimeException(
                'No existe una tarifa configurada para esta ciudad y vehículo.'
            );
        }

        $kmIncluidos = (float) $config->kilometros_incluidos;
        $minIncluidos = (int) $config->minutos_incluidos;

        $kmCobrables = max(0, $kilometros - $kmIncluidos);
        $minCobrables = max(0, $minutos - $minIncluidos);

        $valorInicial = (float) $config->minimo_inicial;

        $valorDistancia =
            $kmCobrables * (float) $config->precio_kilometro;

        $valorTiempo =
            $minCobrables * (float) $config->precio_minuto;

        $subtotal = $valorInicial + $valorDistancia + $valorTiempo;

        $tarifa = max(
            (float) $config->costo_minimo,
            $subtotal
        );

        return [
            'ciudad' => $config->ciudad,
            'tipo_vehiculo' => $config->tipo_vehiculo,
            'distancia_km' => round($kilometros, 2),
            'duracion_minutos' => $minutos,
            'valor_inicial' => $valorInicial,
            'valor_distancia' => round($valorDistancia),
            'valor_tiempo' => round($valorTiempo),
            'subtotal' => round($subtotal),
            'costo_minimo' => (float) $config->costo_minimo,
            'tarifa_sugerida' => (int) round($tarifa),
            'moneda' => 'COP',
            'configuracion_id' => $config->id,
        ];
    }
}

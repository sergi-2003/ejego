<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CalculadoraTarifaUrbana;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

class TarifaController extends Controller
{
    public function cotizar(
        Request $request,
        CalculadoraTarifaUrbana $calculadora
    ) {
        $datos = $request->validate([
            'ciudad' => 'required|string|max:100',
            'tipo_vehiculo' => [
                'required',
                Rule::in(['automovil', 'motocicleta']),
            ],
            'kilometros' => 'required|numeric|min:0|max:1000',
            'minutos' => 'required|integer|min:0|max:1440',
        ]);

        try {
            $resultado = $calculadora->calcular(
                $datos['ciudad'],
                $datos['tipo_vehiculo'],
                (float) $datos['kilometros'],
                (int) $datos['minutos']
            );

            return response()->json([
                'message' => 'Tarifa calculada correctamente.',
                'cotizacion' => $resultado,
            ]);
        } catch (RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}

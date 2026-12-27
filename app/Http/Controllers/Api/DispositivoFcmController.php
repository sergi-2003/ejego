<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DispositivoFcm;
use Illuminate\Http\Request;

class DispositivoFcmController extends Controller
{
    public function index(Request $request)
    {
        return response()->json(
            $request->user()->dispositivosFcm()
                ->get(['id', 'plataforma', 'ultima_actividad_en'])
        );
    }

    // Registra o actualiza el token del usuario autenticado.
    public function store(Request $request)
    {
        $datos = $request->validate([
            'token' => ['required', 'string', 'max:1024'],
            'token_anterior' => ['nullable', 'string', 'max:1024'],
            'plataforma' => ['sometimes', 'in:android'],
        ]);

        if (!empty($datos['token_anterior']) && $datos['token_anterior'] !== $datos['token']) {
            $request->user()->dispositivosFcm()
                ->where('token_hash', DispositivoFcm::hashDe($datos['token_anterior']))
                ->delete();
        }

        // Si otra cuenta usó este teléfono, el token pasa al usuario actual.
        $dispositivo = DispositivoFcm::where('token_hash', DispositivoFcm::hashDe($datos['token']))
            ->first() ?? new DispositivoFcm();

        $dispositivo->fill([
            'usuario_id' => $request->user()->id,
            'token' => $datos['token'],
            'plataforma' => $datos['plataforma'] ?? 'android',
            'ultima_actividad_en' => now(),
        ])->save();

        return response()->json(['message' => 'Dispositivo registrado.', 'id' => $dispositivo->id]);
    }

    // Elimina el token al cerrar sesión.
    public function destroy(Request $request)
    {
        $datos = $request->validate(['token' => ['required', 'string', 'max:1024']]);

        $request->user()->dispositivosFcm()
            ->where('token_hash', DispositivoFcm::hashDe($datos['token']))
            ->delete();

        return response()->noContent();
    }
}
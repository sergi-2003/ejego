<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use App\Models\Rol;
use App\Http\Controllers\Admin\ConductorSolicitudController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $datos = $request->validate([
            'nombres' => 'required|string|max:150',
            'apellidos' => 'required|string|max:150',
            'fecha_nacimiento' => 'required|date_format:d/m/Y',
            'tipo_documento' => 'required|string|max:50',
            'numero_documento' => 'required|string|max:30|unique:usuarios,numero_documento',
            'correo' => 'required|email|max:150|unique:usuarios,correo',
            'celular' => 'required|string|max:20',
            'ciudad_residencia' => 'required|string|max:100',
            'direccion_residencia' => 'required|string|max:255',
            'password' => 'required|string|min:8',
        ]);

        $rol = Rol::where('nombre', 'pasajero')->first();

        if (!$rol) {
            return response()->json([
                'message' => 'No está configurado el rol pasajero.'
            ], 500);
        }

        $usuario = DB::transaction(function () use ($datos, $rol) {

            $usuario = Usuario::create([
                'nombres' => $datos['nombres'],
                'apellidos' => $datos['apellidos'],
                'fecha_nacimiento' => Carbon::createFromFormat(
                    'd/m/Y',
                    $datos['fecha_nacimiento']
                )->format('Y-m-d'),
                'tipo_documento' => $datos['tipo_documento'],
                'numero_documento' => $datos['numero_documento'],
                'correo' => $datos['correo'],
                'celular' => $datos['celular'],
                'ciudad_residencia' => $datos['ciudad_residencia'],
                'direccion_residencia' => $datos['direccion_residencia'],
                'password' => $datos['password'],
            ]);

            $usuario->roles()->attach($rol->id, [
                'fecha_asignacion' => now()
            ]);

            return $usuario;
        });

        $token = $usuario->createToken('android-ejego')->plainTextToken;

        return response()->json([
            'message' => 'Cuenta de pasajero creada correctamente.',
            'usuario' => [
                'id' => $usuario->id,
                'nombres' => $usuario->nombres,
                'apellidos' => $usuario->apellidos,
                'correo' => $usuario->correo,
                'celular' => $usuario->celular,
                'roles' => $usuario->roles()->pluck('nombre'),
            ],
            'token' => $token,
        ], 201);
    }


public function login(Request $request)
{
    $datos = $request->validate([
        'identificador' => 'required|string',
        'password' => 'required|string',
    ]);

    // Buscar por correo o número de celular
    $usuario = Usuario::where('correo', $datos['identificador'])
        ->orWhere('celular', $datos['identificador'])
        ->first();

    // Verificar que el usuario exista y esté activo
    if (!$usuario || !$usuario->activo) {
        return response()->json([
            'message' => 'Las credenciales son incorrectas o la cuenta está inactiva.'
        ], 401);
    }

    // Verificar contraseña
    if (!Hash::check($datos['password'], $usuario->password)) {
        return response()->json([
            'message' => 'Las credenciales son incorrectas o la cuenta está inactiva.'
        ], 401);
    }

    // Consultar roles asignados
    $roles = $usuario->roles()->pluck('nombre');

    // Crear token para Android
    $token = $usuario->createToken('android-ejego')->plainTextToken;

    return response()->json([
        'message' => 'Inicio de sesión exitoso.',
        'usuario' => [
            'id' => $usuario->id,
            'nombres' => $usuario->nombres,
            'apellidos' => $usuario->apellidos,
            'correo' => $usuario->correo,
            'celular' => $usuario->celular,
            'roles' => $roles,
        ],
        'token' => $token,
    ], 200);
}

}

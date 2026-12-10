<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PerfilConductor;
use App\Models\Rol;
use App\Models\Vehiculo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Models\DocumentoConductor;
use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\Api\ServicioController;

class ConductorController extends Controller
{
    public function registrarPerfil(Request $request)
    {
        $usuario = $request->user();

        if (!$usuario) {
            return response()->json([
                'message' => 'Debes iniciar sesión.'
            ], 401);
        }

        if (PerfilConductor::where('usuario_id', $usuario->id)->exists()) {
            return response()->json([
                'message' => 'Ya tienes un perfil de conductor registrado.'
            ], 409);
        }

        $datos = $request->validate([
            'ciudad_servicio' => 'required|string|max:100',
            'categoria_licencia' => 'required|string|max:20',
            'numero_licencia' => [
                'required',
                'string',
                'max:50',
                Rule::unique('perfiles_conductor', 'numero_licencia'),
            ],
            'contacto_emergencia' => 'required|string|max:120',
            'celular_emergencia' => 'required|string|max:20',
        ]);

        $rol = Rol::where('nombre', 'conductor')->first();

        if (!$rol) {
            return response()->json([
                'message' => 'El rol conductor no está configurado.'
            ], 500);
        }

        $perfil = DB::transaction(function () use ($usuario, $rol, $datos) {

            $perfil = PerfilConductor::create([
                'usuario_id' => $usuario->id,
                'ciudad_servicio' => $datos['ciudad_servicio'],
                'categoria_licencia' => $datos['categoria_licencia'],
                'numero_licencia' => $datos['numero_licencia'],
                'contacto_emergencia' => $datos['contacto_emergencia'],
                'celular_emergencia' => $datos['celular_emergencia'],
                'estado_verificacion' => 'pendiente',
            ]);

            // Conserva el rol pasajero y agrega el de conductor.
            $usuario->roles()->syncWithoutDetaching([
                $rol->id => [
                    'fecha_asignacion' => now()
                ]
            ]);

            return $perfil;
        });

        return response()->json([
            'message' => 'Perfil de conductor registrado. Está pendiente de verificación.',
            'perfil' => $perfil,
            'roles' => $usuario->fresh()->roles()->pluck('nombre'),
        ], 201);
    }



public function subirDocumento(Request $request)
{
    $usuario = $request->user();

    if (!$usuario) {
        return response()->json([
            'message' => 'Debes iniciar sesión.'
        ], 401);
    }

    if (!PerfilConductor::where('usuario_id', $usuario->id)->exists()) {
        return response()->json([
            'message' => 'Primero debes registrar tu perfil de conductor.'
        ], 403);
    }

    $datos = $request->validate([
        'tipo_documento' => [
            'required',
            'string',
            Rule::in([
                'identity_front',
                'identity_back',
                'license',
                'police',
                'property',
                'soat',
                'technical',
                'rental',
                'selfie',
                'vehicle_photo',
            ]),
        ],
        'archivo' => 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:10240',
    ]);

    $archivo = $request->file('archivo');

    // Guardar el archivo en el disco público privado del servidor.
    $ruta = $archivo->store(
        'documentos_conductor/' . $usuario->id,
        'public'
    );

    // DIAGNÓSTICO: comprobar dónde y cómo se guardó.
    \Illuminate\Support\Facades\Log::info(
        'EJEGO_DIAGNOSTICO_SUBIDA_DOCUMENTO',
        [
            'servidor' => gethostname(),
            'proceso' => getmypid(),
            'usuario_id' => $usuario->id,
            'tipo_documento' => $datos['tipo_documento'],
            'disco' => config('filesystems.disks.public.root'),
            'ruta_guardada' => $ruta,
            'archivo_temporal_existe' => is_file(
                $archivo->getRealPath()
            ),
            'archivo_guardado_existe' => $ruta
                ? Storage::disk('public')->exists($ruta)
                : false,
            'ruta_absoluta' => $ruta
                ? Storage::disk('public')->path($ruta)
                : null,
        ]
    );

    if (!$ruta) {
        return response()->json([
            'message' => 'No se pudo guardar el archivo.'
        ], 500);
    }

    try {
        $documento = DocumentoConductor::create([
            'usuario_id' => $usuario->id,
            'tipo_documento' => $datos['tipo_documento'],
            'nombre_archivo' => mb_substr(
                $archivo->getClientOriginalName(),
                0,
                255
            ),
            'ruta_archivo' => $ruta,
            'tipo_mime' => $archivo->getMimeType()
                ?? 'application/octet-stream',
            'tamano_bytes' => $archivo->getSize(),
            'estado_verificacion' => 'pendiente',
        ]);

    } catch (\Throwable $e) {
        Storage::disk('public')->delete($ruta);
        throw $e;
    }

    return response()->json([
        'message' => 'Documento cargado correctamente.',
        'documento' => $documento,
    ], 201);
}



    // CONSULTAR PERFIL Y ESTADO DE VERIFICACION
    public function consultarPerfil(Request $request)
    {
        $usuario = $request->user();

        if (!$usuario) {
            return response()->json([
                'message' => 'Debes iniciar sesión.'
            ], 401);
        }

        $perfil = PerfilConductor::where(
            'usuario_id',
            $usuario->id
        )->first();

        if (!$perfil) {
            return response()->json([
                'message' => 'No tienes un perfil de conductor registrado.',
                'perfil' => null
            ], 404);
        }

        return response()->json([
            'message' => 'Perfil de conductor consultado correctamente.',
            'perfil' => $perfil
        ]);
    }

    // CONSULTAR DOCUMENTOS Y MOTIVOS DE RECHAZO
    public function listarDocumentos(Request $request)
    {
        $usuario = $request->user();

        if (!$usuario) {
            return response()->json([
                'message' => 'Debes iniciar sesión.'
            ], 401);
        }

        $tienePerfil = PerfilConductor::where(
            'usuario_id',
            $usuario->id
        )->exists();

        if (!$tienePerfil) {
            return response()->json([
                'message' => 'No tienes un perfil de conductor registrado.',
                'documentos' => []
            ], 404);
        }

        $documentos = DocumentoConductor::where(
            'usuario_id',
            $usuario->id
        )
        ->orderBy('id')
        ->get([
            'id',
            'usuario_id',
            'tipo_documento',
            'nombre_archivo',
            'ruta_archivo',
            'tipo_mime',
            'estado_verificacion',
            'observaciones'
        ]);

        return response()->json([
            'message' => 'Documentos consultados correctamente.',
            'documentos' => $documentos
        ]);
    }

    // CORREGIR UN DOCUMENTO RECHAZADO
public function corregirDocumento(Request $request, $id)
{
    $usuario = $request->user();

    if (!$usuario) {
        return response()->json([
            'message' => 'Debes iniciar sesión.'
        ], 401);
    }

    // Solo permite modificar documentos que pertenezcan al conductor.
    $documento = DocumentoConductor::where('usuario_id', $usuario->id)
        ->find($id);

    if (!$documento) {
        return response()->json([
            'message' => 'No se encontró el documento.'
        ], 404);
    }

    // Solo se pueden corregir documentos rechazados.
    if ($documento->estado_verificacion !== 'rechazado') {
        return response()->json([
            'message' => 'Solo puedes corregir documentos que hayan sido rechazados.'
        ], 409);
    }

    $datos = $request->validate([
        'archivo' => 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:10240',
    ]);

    $archivo = $request->file('archivo');

    // Guardar primero el nuevo archivo.
    $nuevaRuta = $archivo->store(
        'documentos_conductor/' . $usuario->id,
        'public'
    );

    if (!$nuevaRuta) {
        return response()->json([
            'message' => 'No se pudo guardar el archivo corregido.'
        ], 500);
    }

    $rutaAnterior = $documento->ruta_archivo;

    try {
        $documento->nombre_archivo = mb_substr(
            $archivo->getClientOriginalName(),
            0,
            255
        );

        $documento->ruta_archivo = $nuevaRuta;
        $documento->tipo_mime = $archivo->getMimeType()
            ?? 'application/octet-stream';
        $documento->tamano_bytes = $archivo->getSize();

        // El administrador debe revisar nuevamente el documento.
        $documento->estado_verificacion = 'pendiente';
        $documento->observaciones = null;

        $documento->save();

    } catch (\Throwable $e) {
        // Si falla la actualización, eliminar el archivo nuevo.
        Storage::disk('public')->delete($nuevaRuta);
        throw $e;
    }

    // Eliminar el archivo anterior solamente después de guardar el nuevo.
    if ($rutaAnterior && $rutaAnterior !== $nuevaRuta) {
        Storage::disk('public')->delete($rutaAnterior);
    }

    return response()->json([
        'message' => 'Documento corregido y enviado nuevamente para revisión.',
        'documento' => $documento
    ]);
}


/**
 * Registrar el vehículo del conductor autenticado.
 */
public function registrarVehiculo(Request $request)
{
    $usuario = $request->user();

    if (!$usuario) {
        return response()->json([
            'message' => 'Debes iniciar sesión.'
        ], 401);
    }

    if (!$usuario->roles()->where('nombre', 'conductor')->exists()) {
        return response()->json([
            'message' => 'No tienes un perfil de conductor.'
        ], 403);
    }

    if (!$usuario->perfilConductor) {
        return response()->json([
            'message' => 'Primero debes registrar tu perfil de conductor.'
        ], 403);
    }

    if ($usuario->vehiculos()->exists()) {
        return response()->json([
            'message' => 'Ya tienes un vehículo registrado.'
        ], 409);
    }

    $datos = $request->validate([
        'tipo_vehiculo' => [
            'required',
            Rule::in(['automovil', 'motocicleta']),
        ],
        'propiedad' => 'required|string|max:20',
        'placa' => 'required|string|max:20|unique:vehiculos,placa',
        'marca' => 'required|string|max:80',
        'modelo' => 'required|string|max:80',
        'anio' => 'required|integer|min:1950|max:' . (date('Y') + 1),
        'color' => 'required|string|max:40',
        'numero_puertas' => 'nullable|integer|min:2|max:6',
        'numero_asientos' => 'required|integer|min:1|max:20',
        'tipo_motocicleta' => 'nullable|string|max:50',
        'cilindraje' => 'nullable|integer|min:1|max:3000',
        'requiere_tecnomecanica' => 'required|boolean',
    ]);

    if ($datos['tipo_vehiculo'] === 'automovil') {
        $datos['tipo_motocicleta'] = null;
        $datos['cilindraje'] = null;
    }

    if ($datos['tipo_vehiculo'] === 'motocicleta') {
        $datos['numero_puertas'] = null;
    }

    $vehiculo = DB::transaction(function () use ($usuario, $datos) {
        return Vehiculo::create([
            'usuario_id' => $usuario->id,
            'tipo_vehiculo' => $datos['tipo_vehiculo'],
            'propiedad' => $datos['propiedad'],
            'placa' => strtoupper($datos['placa']),
            'marca' => $datos['marca'],
            'modelo' => $datos['modelo'],
            'anio' => $datos['anio'],
            'color' => $datos['color'],
            'numero_puertas' => $datos['numero_puertas'],
            'numero_asientos' => $datos['numero_asientos'],
            'tipo_motocicleta' => $datos['tipo_motocicleta'],
            'cilindraje' => $datos['cilindraje'],
            'requiere_tecnomecanica' => $datos['requiere_tecnomecanica'],
            'activo' => true,
            'verificado' => false,
        ]);
    });

    return response()->json([
        'message' => 'Vehículo registrado correctamente. Está pendiente de verificación.',
        'vehiculo' => $vehiculo,
    ], 201);
}


}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use App\Models\PerfilConductor;
use App\Models\DocumentoConductor;
use App\Http\Controllers\Admin\ConductorSolicitudController;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ConductorSolicitudController extends Controller
{
    // Comprobar que el usuario tenga una sesión administrativa válida
    private function comprobarAdministrador(Request $request)
    {
        $adminId = $request->session()->get('admin_id');

        if (!$adminId) {
            return false;
        }

        $admin = Usuario::with('roles')->find($adminId);

        return $admin &&
            $admin->roles->contains('nombre', 'administrador');
    }

    // Mostrar solicitudes
    public function index(Request $request)
{
    if (!$this->comprobarAdministrador($request)) {
        return redirect()->route('admin.login');
    }

    $solicitudes = PerfilConductor::with([
        'usuario',
        'usuario.documentosConductor'
    ])->orderByDesc('id')->get();

    $vehiculosPorUsuario = DB::table('vehiculos')
        ->whereIn('usuario_id', $solicitudes->pluck('usuario_id'))
        ->get()
        ->groupBy('usuario_id');

    return view('admin.conductores.index', compact(
        'solicitudes',
        'vehiculosPorUsuario'
    ));
}
    // Mostrar detalle de un conductor
    public function show(Request $request, $id)
    {
        if (!$this->comprobarAdministrador($request)) {
            return redirect()->route('admin.login');
        }

        $solicitud = PerfilConductor::with([
            'usuario',
            'usuario.documentosConductor'
        ])->findOrFail($id);

        return view('admin.conductores.show', compact('solicitud'));
    }

    // Mostrar un documento privado
   public function verDocumento(Request $request, $id)
{
    if (!$this->comprobarAdministrador($request)) {
        abort(403, 'Sesión de administrador no válida.');
    }

    $documento = DocumentoConductor::findOrFail($id);
    $disco = Storage::disk('private');

    if (!$disco->exists($documento->ruta_archivo)) {
        abort(404, 'No se encontró el archivo.');
    }

    $ruta = $disco->path($documento->ruta_archivo);

    $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($ruta)
        ?: ($documento->tipo_mime ?: 'application/octet-stream');

    $permitidos = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'application/pdf'];

    if (!in_array($mime, $permitidos, true)) {
        logger()->warning('Documento con formato no permitido', [
            'documento_id' => $documento->id,
            'mime' => $mime,
            'ruta' => $documento->ruta_archivo,
        ]);
        abort(415, 'Formato de documento no permitido: ' . $mime);
    }

    return response()->file($ruta, [
        'Content-Type' => $mime,
        'X-Content-Type-Options' => 'nosniff',
        'Cache-Control' => 'private, no-store',
    ]);
}


public function aprobarDocumento(Request $request, $id)
{
    if (!$this->comprobarAdministrador($request)) {
        return redirect()->route('admin.login');
    }

    $documento = DocumentoConductor::findOrFail($id);

    if ($documento->estado_verificacion !== 'pendiente') {
        return back()->with('error', 'Este documento ya fue revisado.');
    }

    $documento->estado_verificacion = 'aprobado';
    $documento->observaciones = null;
    $documento->save();

    return back()->with(
        'success',
        'Documento aprobado correctamente.'
    );
}


// Aprobar y habilitar al conductor cuando todos sus documentos estén aprobados
public function aprobarTodosDocumentos(Request $request, $usuarioId)
{
    if (!$this->comprobarAdministrador($request)) {
        return redirect()->route('admin.login');
    }

    $resultado = DB::transaction(function () use ($usuarioId) {

        $perfil = PerfilConductor::where('usuario_id', $usuarioId)
            ->lockForUpdate()
            ->first();

        if (!$perfil) {
            return 'sin_perfil';
        }

        if ($perfil->documentos_aprobados_masivamente) {
            return 'ya_aprobados';
        }

        $documentos = DocumentoConductor::where('usuario_id', $usuarioId)
            ->lockForUpdate()
            ->get();

        if ($documentos->isEmpty()) {
            return 'sin_documentos';
        }

        DocumentoConductor::where('usuario_id', $usuarioId)
            ->update([
                'estado_verificacion' => 'aprobado',
                'observaciones' => null,
                'updated_at' => now(),
            ]);

        DB::table('perfiles_conductor')
            ->where('usuario_id', $usuarioId)
            ->update([
                'documentos_aprobados_masivamente' => true,
                'updated_at' => now(),
            ]);

        return 'ok';
    });

    if ($resultado === 'sin_perfil') {
        return back()->with('error', 'No se encontró el perfil del conductor.');
    }

    if ($resultado === 'sin_documentos') {
        return back()->with('error', 'Este conductor no tiene documentos para aprobar.');
    }

    if ($resultado === 'ya_aprobados') {
        return back()->with('success', 'Todos los documentos ya fueron aprobados.');
    }

    return back()->with(
        'success',
        '¡Todos los documentos han sido aprobados! Ya no se permite rechazarlos.'
    );
}


public function denegarTodosDocumentos(Request $request, $usuarioId)
{
    if (!$this->comprobarAdministrador($request)) {
        return redirect()->route('admin.login');
    }

    $request->validate([
        'observaciones' => 'required|string|max:500',
    ]);

    $resultado = DB::transaction(function () use ($usuarioId, $request) {

        $perfil = PerfilConductor::where('usuario_id', $usuarioId)
            ->lockForUpdate()
            ->first();

        if (!$perfil) {
            return 'sin_perfil';
        }

        if ($perfil->documentos_aprobados_masivamente) {
            return 'bloqueado';
        }

        $documentos = DocumentoConductor::where('usuario_id', $usuarioId)
            ->where('estado_verificacion', 'pendiente')
            ->lockForUpdate()
            ->get();

        if ($documentos->isEmpty()) {
            return 'sin_pendientes';
        }

        DocumentoConductor::where('usuario_id', $usuarioId)
            ->where('estado_verificacion', 'pendiente')
            ->update([
                'estado_verificacion' => 'rechazado',
                'observaciones' => $request->observaciones,
                'updated_at' => now(),
            ]);

        return 'ok';
    });

    if ($resultado === 'bloqueado') {
        return back()->with('error', 'No puedes rechazar documentos porque todos fueron aprobados masivamente.');
    }

    if ($resultado === 'sin_perfil') {
        return back()->with('error', 'No se encontró el perfil del conductor.');
    }

    if ($resultado === 'sin_pendientes') {
        return back()->with('error', 'No hay documentos pendientes para rechazar.');
    }

    return back()->with('success', 'Los documentos pendientes fueron rechazados correctamente.');
}


public function denegarDocumento(Request $request, $id)
{
    if (!$this->comprobarAdministrador($request)) {
        return redirect()->route('admin.login');
    }

    $request->validate([
        'observaciones' => 'required|string|max:500',
    ]);

    $documento = DocumentoConductor::findOrFail($id);

    if ($documento->estado_verificacion !== 'pendiente') {
        return back()->with(
            'error',
            'Este documento ya fue revisado.'
        );
    }

    $documento->estado_verificacion = 'rechazado';
    $documento->observaciones = $request->observaciones;
    $documento->save();

    return back()->with(
        'success',
        'Documento rechazado correctamente.'
    );
}



public function aprobarConductor(Request $request, $id)
{
    if (!$this->comprobarAdministrador($request)) {
        return redirect()->route('admin.login');
    }

    $resultado = DB::transaction(function () use ($id) {

        $perfil = PerfilConductor::where('usuario_id', $id)
            ->lockForUpdate()
            ->first();

        if (!$perfil) {
            return 'sin_perfil';
        }

        $documentos = DocumentoConductor::where('usuario_id', $id)
            ->lockForUpdate()
            ->get();

        if ($documentos->isEmpty()) {
            return 'sin_documentos';
        }

        $todosAprobados = $documentos->every(function ($documento) {
            return strtolower(trim($documento->estado_verificacion))
                === 'aprobado';
        });

        if (!$todosAprobados) {
            return 'documentos_pendientes';
        }

        $vehiculos = DB::table('vehiculos')
            ->where('usuario_id', $id)
            ->lockForUpdate()
            ->get();

        if ($vehiculos->isEmpty()) {
            return 'sin_vehiculo';
        }

        // Aprobar perfil
        $perfil->estado_verificacion = 'aprobado';
        $perfil->observaciones = null;
        $perfil->save();

        // Verificar todos los vehículos
        DB::table('vehiculos')
            ->where('usuario_id', $id)
            ->update([
                'verificado' => 1,
                'updated_at' => now(),
            ]);

        return 'ok';
    });

    if ($resultado === 'sin_perfil') {
        return back()->with('error', 'No se encontró el perfil del conductor.');
    }

    if ($resultado === 'sin_documentos') {
        return back()->with('error', 'El conductor no tiene documentos registrados.');
    }

    if ($resultado === 'documentos_pendientes') {
        return back()->with('error', 'No todos los documentos están aprobados.');
    }

    if ($resultado === 'sin_vehiculo') {
        return back()->with('error', 'El conductor no tiene vehículos registrados.');
    }

    return back()->with(
        'success',
        '¡Conductor aprobado y vehículos verificados correctamente!'
    );
}


}

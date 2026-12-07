<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PerfilConductor;
use App\Models\SancionConductor;
use App\Models\UbicacionConductor;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SancionConductorController extends Controller
{
    /**
     * Verificar que el usuario de la sesión sea administrador.
     */
    private function comprobarAdministrador(): int
    {
        $adminId = session('admin_id');

        if (!$adminId) {
            abort(403, 'Debes iniciar sesión como administrador.');
        }

        $admin = Usuario::with('roles')->find($adminId);

        if (!$admin || !$admin->roles->contains('nombre', 'administrador')) {
            abort(403, 'No tienes permisos para administrar sanciones.');
        }

        return (int) $admin->id;
    }

    /**
     * Actualizar suspensiones vencidas.
     */
    private function actualizarSancionesVencidas(): void
    {
        SancionConductor::where('tipo', 'suspension')
            ->where('estado', 'activa')
            ->whereNotNull('fecha_fin')
            ->where('fecha_fin', '<=', now())
            ->update(['estado' => 'cumplida']);
    }

    /**
     * Listar conductores e historial de sanciones.
     */
    public function index()
    {
        $this->comprobarAdministrador();

        $this->actualizarSancionesVencidas();

        $conductores = PerfilConductor::with('usuario')
            ->orderByDesc('id')
            ->get();

        $sanciones = SancionConductor::with([
            'conductor',
            'administrador',
        ])
            ->orderByDesc('created_at')
            ->paginate(15);

        return view('admin.sanciones.index', compact(
            'conductores',
            'sanciones'
        ));
    }

    /**
     * Registrar una sanción.
     */
    public function store(Request $request)
    {
        $adminId = $this->comprobarAdministrador();

        $datos = $request->validate([
            'usuario_id' => [
                'required',
                'integer',
                'exists:perfiles_conductor,usuario_id',
            ],
            'tipo' => [
                'required',
                Rule::in(['advertencia', 'suspension', 'inactivacion']),
            ],
            'motivo' => ['required', 'string', 'max:500'],
            'fecha_fin' => [
                Rule::requiredIf($request->tipo === 'suspension'),
                'nullable',
                'date',
                'after:now',
            ],
            'observaciones' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            DB::transaction(function () use ($datos, $adminId) {

                // Marcar como cumplidas las suspensiones vencidas
                // antes de comprobar si existe otra restricción.
                SancionConductor::where('usuario_id', $datos['usuario_id'])
                    ->where('tipo', 'suspension')
                    ->where('estado', 'activa')
                    ->whereNotNull('fecha_fin')
                    ->where('fecha_fin', '<=', now())
                    ->update(['estado' => 'cumplida']);

                // Evitar dos restricciones vigentes simultáneas.
                if (in_array($datos['tipo'], ['suspension', 'inactivacion'])) {
                    $restriccionActiva = SancionConductor::where(
                        'usuario_id',
                        $datos['usuario_id']
                    )
                        ->where('estado', 'activa')
                        ->where(function ($query) {
                            $query->where('tipo', 'inactivacion')
                                ->orWhere(function ($subquery) {
                                    $subquery->where('tipo', 'suspension')
                                        ->where(function ($fechas) {
                                            $fechas->whereNull('fecha_fin')
                                                ->orWhere('fecha_fin', '>', now());
                                        });
                                });
                        })
                        ->exists();

                    if ($restriccionActiva) {
                        throw new \RuntimeException(
                            'Este conductor ya tiene una suspensión o inactivación activa.'
                        );
                    }
                }

                SancionConductor::create([
                    'usuario_id' => $datos['usuario_id'],
                    'administrador_id' => $adminId,
                    'tipo' => $datos['tipo'],
                    'motivo' => $datos['motivo'],
                    'fecha_inicio' => now(),
                    'fecha_fin' => $datos['tipo'] === 'suspension'
                        ? $datos['fecha_fin']
                        : null,
                    'estado' => 'activa',
                    'observaciones' => $datos['observaciones'] ?? null,
                ]);

                // Advertencias no desconectan al conductor.
                // Suspensiones e inactivaciones sí.
                if (in_array($datos['tipo'], ['suspension', 'inactivacion'])) {
                    UbicacionConductor::where(
                        'usuario_id',
                        $datos['usuario_id']
                    )->update([
                        'disponible' => false,
                        'ultima_actualizacion' => now(),
                    ]);
                }
            });
        } catch (\RuntimeException $e) {
            return back()
                ->withInput()
                ->withErrors([
                    'tipo' => $e->getMessage(),
                ]);
        }

        return redirect()
            ->route('admin.sanciones.index')
            ->with('success', 'La sanción fue registrada correctamente.');
    }

    /**
     * Revocar una sanción activa.
     */
    public function revocar($id)
    {
        $this->comprobarAdministrador();

        $sancion = SancionConductor::findOrFail($id);

        if ($sancion->estado !== 'activa') {
            return back()->withErrors([
                'sancion' => 'Esta sanción ya no está activa.',
            ]);
        }

        $sancion->update([
            'estado' => 'revocada',
        ]);

        return back()->with(
            'success',
            'La sanción fue revocada correctamente. El conductor podrá conectarse nuevamente.'
        );
    }
}

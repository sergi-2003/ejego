<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use App\Models\PerfilConductor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminDashboardController extends Controller
{
    public function index(Request $request)
    {
        $admin = Usuario::with('roles')
            ->find($request->session()->get('admin_id'));

        if (!$admin || !$admin->roles->contains('nombre', 'administrador')) {
            $request->session()->forget('admin_id');

            return redirect()->route('admin.login');
        }

        // Conductores pendientes de aprobación.
        $pendientes = PerfilConductor::where(
            'estado_verificacion',
            'pendiente'
        )->count();

        // Conductores aprobados.
        $aprobados = PerfilConductor::where(
            'estado_verificacion',
            'aprobado'
        )->count();

        // Vehículos de conductores conectados y disponibles.
        $vehiculosEnLinea = DB::table('vehiculos as v')
            ->join(
                'ubicaciones_conductores as u',
                'u.usuario_id',
                '=',
                'v.usuario_id'
            )
            ->where('u.disponible', true)
            ->where('v.activo', true)
            ->where('v.verificado', true)
            ->distinct()
            ->count('v.id');

        // Servicios que ya tienen un conductor asignado.
        $serviciosTomados = DB::table('viajes')
            ->whereNotNull('conductor_id')
            ->count();

        // Servicios que todavía están buscando conductor.
        $serviciosPendientes = DB::table('viajes')
            ->where('estado', 'buscando')
            ->count();

        return view('admin.dashboard', compact(
            'admin',
            'pendientes',
            'aprobados',
            'vehiculosEnLinea',
            'serviciosTomados',
            'serviciosPendientes'
        ));
    }
}

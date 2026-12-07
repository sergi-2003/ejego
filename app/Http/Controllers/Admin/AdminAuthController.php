<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AdminAuthController extends Controller
{
    public function showLogin()
    {
        return view('admin.login');
    }

    public function login(Request $request)
    {
        $datos = $request->validate([
            'correo' => 'required|email',
            'password' => 'required|string',
        ]);

        $usuario = Usuario::where('correo', $datos['correo'])->first();

        if (!$usuario || !Hash::check($datos['password'], $usuario->password)) {
            return back()
                ->withErrors(['correo' => 'Credenciales incorrectas.'])
                ->onlyInput('correo');
        }

        $esAdministrador = $usuario->roles()
            ->where('nombre', 'administrador')
            ->exists();

        if (!$esAdministrador) {
            return back()->withErrors([
                'correo' => 'No tienes permisos de administrador.'
            ]);
        }

        if (isset($usuario->activo) && !$usuario->activo) {
            return back()->withErrors([
                'correo' => 'La cuenta está desactivada.'
            ]);
        }

        $request->session()->regenerate();

        $request->session()->put('admin_id', $usuario->id);

        return redirect()->route('admin.dashboard');
    }

 public function logout(Request $request)
{
    $request->session()->forget('admin_id');
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()
        ->route('admin.login')
        ->with('success', 'Sesión cerrada correctamente.');
}
}

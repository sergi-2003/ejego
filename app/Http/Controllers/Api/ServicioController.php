<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ViajeService;
use App\Services\NotificacionPushService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use App\Models\SancionConductor;
use App\Models\UbicacionConductor;
use Throwable;

class ServicioController extends Controller
{
    protected ViajeService $viajeService;

    public function __construct(ViajeService $viajeService)
    {
        $this->viajeService = $viajeService;
    }

    /**
     * Listar los viajes del usuario autenticado.
     */
    public function index(Request $request)
    {
        $viajes = $this->viajeService->listarViajes($request->user());

        return response()->json([
            'ok' => true,
            'mensaje' => 'Viajes consultados correctamente.',
            'viajes' => $viajes,
            // Conectados que reportaron ubicación en los últimos 2 minutos
            'conductores_en_linea' => UbicacionConductor::where('disponible', true)
                ->where('ultima_actualizacion', '>=', now()->subMinutes(2))
                ->where('usuario_id', '!=', $request->user()->id)
                ->count(),
        ], 200);
    }

    /**
     * Crear una solicitud de viaje.
     */
    public function store(Request $request)
    {
        $datos = $request->validate([
            'origen_direccion' => ['required', 'string', 'max:255'],
            'origen_latitud' => ['required', 'numeric', 'between:-90,90'],
            'origen_longitud' => ['required', 'numeric', 'between:-180,180'],

            'destino_direccion' => ['required', 'string', 'max:255'],
            'destino_latitud' => ['required', 'numeric', 'between:-90,90'],
            'destino_longitud' => ['required', 'numeric', 'between:-180,180'],

            'tipo_vehiculo' => [
                'required',
                Rule::in(['automovil', 'motocicleta']),
            ],

            'tarifa_propuesta' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            $viaje = $this->viajeService->solicitarViaje(
                $request->user(),
                $datos
            );

            return response()->json([
                'ok' => true,
                'mensaje' => 'Solicitud de viaje creada correctamente.',
                'viaje' => $viaje,
            ], 201);

        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;

        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'ok' => false,
                'mensaje' => 'No fue posible crear la solicitud de viaje.',
            ], 500);
        }
    }

    /**
     * Consultar un viaje específico.
     */
    public function show(Request $request, int $servicio)
    {
        // El conductor asignado puede consultar el estado (p. ej. si el pasajero cancela)
        $comoConductor = \App\Models\Viaje::where('id', $servicio)
            ->where('conductor_id', $request->user()->id)
            ->first();

        if ($comoConductor) {
            return response()->json([
                'ok' => true,
                'viaje' => $comoConductor,
            ], 200);
        }

        try {
            $viaje = $this->viajeService->obtenerViaje(
                $request->user(),
                $servicio
            );

            $datos = $viaje instanceof \Illuminate\Contracts\Support\Arrayable
                ? $viaje->toArray()
                : (array) $viaje;

            // Conductor, vehículo y posición: solo mientras el viaje está en marcha
            if (in_array($datos['estado'] ?? null, ['aceptado', 'en_curso'], true)
                && !empty($datos['conductor_id'])) {

                $conductor = $request->user()->newQuery()->find($datos['conductor_id']);

                if ($conductor) {
                    $vehiculo = $conductor->vehiculos()->where('activo', true)->first();

                    $datos['conductor'] = array_merge(
                        collect($datos['conductor'] ?? [])->toArray(),
                        [
                            'nombres' => $conductor->nombres,
                            'apellidos' => $conductor->apellidos,
                            'celular' => $conductor->celular,
                            'vehiculo' => $vehiculo?->only(['marca', 'modelo', 'color', 'placa']),
                        ]
                    );

                    $pos = UbicacionConductor::where('usuario_id', $datos['conductor_id'])->first();

                    if ($pos) {
                        $datos['conductor']['latitud'] = (float) $pos->latitud;
                        $datos['conductor']['longitud'] = (float) $pos->longitud;
                    }
                }
            }

            return response()->json([
                'ok' => true,
                'viaje' => $datos,
            ], 200);

        } catch (Throwable $e) {
            if ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpException) {
                throw $e;
            }

            if ($e instanceof \Illuminate\Database\Eloquent\ModelNotFoundException) {
                return response()->json([
                    'ok' => false,
                    'mensaje' => 'El viaje no existe.',
                ], 404);
            }

            report($e);

            return response()->json([
                'ok' => false,
                'mensaje' => 'No fue posible consultar el viaje.',
            ], 500);
        }
    }

    /** El conductor asignado avisa que llegó al punto de recogida. */
    public function llegue(Request $request, int $servicio)
    {
        $viaje = \App\Models\Viaje::where('id', $servicio)
            ->where('conductor_id', $request->user()->id)
            ->where('estado', 'aceptado')
            ->first();

        if (!$viaje) {
            return response()->json(['ok' => false], 409);
        }

        // Cache::add evita repetir el aviso del mismo viaje.
        if ($viaje->pasajero && Cache::add('llegue_viaje_' . $viaje->id, true, now()->addDay())) {
            app(NotificacionPushService::class)->enviarAUsuario(
                $viaje->pasajero,
                'Tu conductor llegó',
                'Te espera en el punto de recogida.',
                ['tipo' => 'conductor_llego', 'viaje_id' => (string) $viaje->id]
            );
        }

        return response()->json(['ok' => true]);
    }

    /** El conductor asignado inicia el recorrido (pasajero a bordo). */
    public function iniciar(Request $request, int $servicio)
    {
        return $this->cambiarEstado($request, $servicio, 'aceptado', 'en_curso');
    }

    /** El conductor asignado finaliza el recorrido. */
    public function finalizar(Request $request, int $servicio)
    {
        return $this->cambiarEstado($request, $servicio, 'en_curso', 'finalizado');
    }

    private function cambiarEstado(Request $request, int $id, string $desde, string $hasta)
    {
        $propio = fn () => \App\Models\Viaje::where('id', $id)
            ->where('conductor_id', $request->user()->id);

        $cambiado = $propio()->where('estado', $desde)->update(['estado' => $hasta]);

        // Avisar al pasajero solo cuando el estado realmente cambió.
        if ($cambiado > 0) {
            $this->avisarPasajero($id, $hasta);
        }

        $ok = $cambiado > 0 || $propio()->where('estado', $hasta)->exists();

        return response()->json(['ok' => $ok], $ok ? 200 : 409);
    }

    /** Notificación al pasajero cuando el viaje comienza o finaliza. */
    private function avisarPasajero(int $viajeId, string $estado): void
    {
        $viaje = \App\Models\Viaje::find($viajeId);

        if (!$viaje?->pasajero) {
            return;
        }

        [$titulo, $texto] = $estado === 'en_curso'
            ? ['Tu viaje comenzó', 'Vas camino a tu destino.']
            : ['Viaje finalizado', 'Gracias por viajar con EJEGO.'];

        app(NotificacionPushService::class)->enviarAUsuario(
            $viaje->pasajero,
            $titulo,
            $texto,
            [
                'tipo' => 'viaje_' . $estado,
                'viaje_id' => (string) $viajeId,
            ]
        );
    }

    /**
     * Cancelar un viaje.
     */
    public function cancelar(Request $request, int $servicio)
    {
        try {
            $viaje = $this->viajeService->cancelarViaje(
                $request->user(),
                $servicio
            );

            return response()->json([
                'ok' => true,
                'mensaje' => 'Viaje cancelado correctamente.',
                'viaje' => $viaje,
            ], 200);

        } catch (Throwable $e) {
            if ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpException) {
                throw $e;
            }

            if ($e instanceof \Illuminate\Database\Eloquent\ModelNotFoundException) {
                return response()->json([
                    'ok' => false,
                    'mensaje' => 'El viaje no existe.',
                ], 404);
            }

            if ($e instanceof \Illuminate\Validation\ValidationException) {
                throw $e;
            }

            report($e);

            return response()->json([
                'ok' => false,
                'mensaje' => 'No fue posible cancelar el viaje.',
            ], 500);
        }
    }

    /* =====================================================================
     |  OFERTAS DEL CONDUCTOR
     * ===================================================================== */

    /**
     * Ofertas vigentes del conductor autenticado.
     * GET /api/conductor/ofertas
     */
    public function ofertas(Request $request)
    {
        try {
            $ofertas = $this->viajeService->listarOfertasConductor(
                $request->user()
            );

            return response()->json([
                'ok' => true,
                'ofertas' => collect($ofertas)->map(function ($oferta) {
                    $fila = collect($oferta)->toArray();
                    $viaje = \App\Models\Viaje::find($fila['viaje_id'] ?? null);
                    if ($viaje) {
                        $fila['origen_latitud'] = (float) $viaje->origen_latitud;
                        $fila['origen_longitud'] = (float) $viaje->origen_longitud;
                        $fila['destino_latitud'] = (float) $viaje->destino_latitud;
                        $fila['destino_longitud'] = (float) $viaje->destino_longitud;
                    }
                    return $fila;
                })->values(),
            ], 200);

        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;

        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'ok' => false,
                'mensaje' => 'No fue posible consultar las ofertas.',
            ], 500);
        }
    }

    /**
     * El conductor acepta una oferta.
     * POST /api/ofertas/{oferta}/aceptar
     */
    public function aceptarOferta(Request $request, int $oferta)
    {
        try {
            $viaje = $this->viajeService->aceptarOferta(
                $request->user(),
                $oferta
            );

            // Datos de contacto del pasajero: solo se envían al aceptar
            $registro = \App\Models\Viaje::find(data_get($viaje, 'id'));
            $pasajeroId = data_get($registro, 'pasajero_id') ?? data_get($registro, 'usuario_id');
            $pasajero = $pasajeroId ? $request->user()->newQuery()->find($pasajeroId) : null;

            return response()->json([
                'ok' => true,
                'mensaje' => 'Servicio aceptado correctamente.',
                'viaje' => $viaje,
                'pasajero' => $pasajero?->only(['nombres', 'apellidos', 'celular']),
            ], 200);

        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'ok' => false,
                'mensaje' => 'La oferta no existe.',
            ], 404);

        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'ok' => false,
                'mensaje' => 'No fue posible aceptar la oferta.',
            ], 500);
        }
    }

    /**
     * El conductor rechaza una oferta.
     * POST /api/ofertas/{oferta}/rechazar
     */
    public function rechazarOferta(Request $request, int $oferta)
    {
        try {
            $this->viajeService->rechazarOferta(
                $request->user(),
                $oferta
            );

            return response()->json([
                'ok' => true,
                'mensaje' => 'Oferta rechazada.',
            ], 200);

        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'ok' => false,
                'mensaje' => 'La oferta no existe o ya fue respondida.',
            ], 404);

        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'ok' => false,
                'mensaje' => 'No fue posible rechazar la oferta.',
            ], 500);
        }
    }

    /**
     * Conectar al conductor y registrar su ubicación GPS.
     */
    public function conectar(Request $request)
    {
        $usuario = $request->user();

        // Comprobar que tenga el rol de conductor.
        if (!$usuario->roles()->where('nombre', 'conductor')->exists()) {
            return response()->json([
                'ok' => false,
                'mensaje' => 'No tienes un perfil de conductor habilitado.',
                'disponible' => false,
            ], 403);
        }

        // Comprobar si tiene una suspensión o inactivación vigente.
        if ($this->tieneRestriccionActiva((int) $usuario->id)) {

            // Desconectarlo si ya tenía ubicación registrada.
            UbicacionConductor::where('usuario_id', $usuario->id)
                ->update([
                    'disponible' => false,
                    'ultima_actualizacion' => now(),
                ]);

            return response()->json([
                'ok' => false,
                'codigo' => 'CUENTA_SUSPENDIDA',
                'mensaje' => 'Tu cuenta ha sido suspendida temporalmente. Verifica los motivos comunicándote con el área de soporte.',
                'disponible' => false,
            ], 403);
        }

        $datos = $request->validate([
            'latitud' => ['required', 'numeric', 'between:-90,90'],
            'longitud' => ['required', 'numeric', 'between:-180,180'],
        ]);

        try {
            $ubicacion = $this->viajeService->conectarConductor(
                $usuario,
                (float) $datos['latitud'],
                (float) $datos['longitud']
            );

            return response()->json([
                'ok' => true,
                'mensaje' => 'Conductor conectado correctamente.',
                'ubicacion' => $ubicacion,
            ], 200);

        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;

        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'ok' => false,
                'mensaje' => 'No fue posible conectar al conductor.',
            ], 500);
        }
    }

    /**
     * Desconectar al conductor.
     */
    public function desconectar(Request $request)
    {
        try {
            $this->viajeService->desconectarConductor(
                $request->user()
            );

            return response()->json([
                'ok' => true,
                'mensaje' => 'Conductor desconectado correctamente.',
            ], 200);

        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;

        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'ok' => false,
                'mensaje' => 'No fue posible desconectar al conductor.',
            ], 500);
        }
    }

    /**
     * Comprobar si el conductor tiene una sanción que le impide trabajar.
     */
    private function tieneRestriccionActiva(int $usuarioId): bool
    {
        // Finalizar suspensiones vencidas.
        SancionConductor::where('usuario_id', $usuarioId)
            ->where('tipo', 'suspension')
            ->where('estado', 'activa')
            ->whereNotNull('fecha_fin')
            ->where('fecha_fin', '<=', now())
            ->update([
                'estado' => 'cumplida',
            ]);

        return SancionConductor::where('usuario_id', $usuarioId)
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
    }
}
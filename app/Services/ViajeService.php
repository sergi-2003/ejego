<?php

namespace App\Services;

use App\Models\Viaje;
use App\Models\Usuario;
use App\Models\UbicacionConductor;
use App\Models\SancionConductor;
use App\Models\OfertaViaje;
use Illuminate\Support\Facades\DB;
use App\Services\NotificacionPushService;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class ViajeService
{

    public function __construct(
        private NotificacionPushService $notificacionPush
    ) {}
    /** Segundos que una oferta permanece vigente para el conductor. */
    private const OFERTA_VIGENCIA_SEGUNDOS = 600;

    /** Radio (km) para ofrecer viajes a un conductor. */
    private const RADIO_KM = 105;

    /** Tarifa provisional de la oferta (antes estaba escrita a mano en 2000). */
    private const TARIFA_OFERTADA = 2000;

    /** Estados de un viaje que ocupan al conductor. */
    private const ESTADOS_VIAJE_ACTIVO = ['aceptado', 'en_camino', 'en_curso'];

    /**
     * Crear una solicitud de viaje y distribuir ofertas
     * a los conductores cercanos disponibles.
     */
    public function solicitarViaje(Usuario $pasajero, array $datos): Viaje
    {
        return DB::transaction(function () use ($pasajero, $datos) {

            $esPasajero = $pasajero->roles()
                ->where('nombre', 'pasajero')
                ->exists();

            if (!$esPasajero) {
                throw ValidationException::withMessages([
                    'usuario' => 'Solo los usuarios con rol de pasajero pueden solicitar viajes.',
                ]);
            }

            // Crear el viaje.
            $viaje = Viaje::create([
                'pasajero_id' => $pasajero->id,
                'origen_direccion' => $datos['origen_direccion'],
                'origen_latitud' => $datos['origen_latitud'],
                'origen_longitud' => $datos['origen_longitud'],
                'destino_direccion' => $datos['destino_direccion'],
                'destino_latitud' => $datos['destino_latitud'],
                'destino_longitud' => $datos['destino_longitud'],
                'tipo_vehiculo' => $datos['tipo_vehiculo'],
                'tarifa_propuesta' => null,
                'estado' => 'buscando',
                'fecha_solicitud' => Carbon::now(),
            ]);

            // Buscar conductores cercanos al origen.
            $conductores = $this->buscarConductoresCercanos(
                (float) $viaje->origen_latitud,
                (float) $viaje->origen_longitud,
                $viaje->tipo_vehiculo,
                self::RADIO_KM
            );

            // Guardar los conductores que recibirán una notificación
            // después de que la transacción se confirme.
            $conductoresNotificar = [];

            // Generar una oferta para cada conductor elegible.
            foreach ($conductores as $ubicacion) {

                $conductor = $ubicacion->conductor;

                if (!$conductor) {
                    continue;
                }

                // Obtener el vehículo activo y verificado.
                $vehiculo = $conductor->vehiculos()
                    ->where('tipo_vehiculo', $viaje->tipo_vehiculo)
                    ->where('activo', true)
                    ->where('verificado', true)
                    ->first();

                if (!$vehiculo) {
                    continue;
                }

                // Registrar la oferta.
                OfertaViaje::create([
                    'viaje_id' => $viaje->id,
                    'conductor_id' => $conductor->id,
                    'tarifa_ofertada' => self::TARIFA_OFERTADA,
                    'estado' => 'pendiente',
                    'fecha_oferta' => Carbon::now(),
                    'fecha_respuesta' => null,
                ]);

                $conductoresNotificar[] = (int) $conductor->id;
            }

            // Enviar las notificaciones únicamente después de confirmar
            // la creación del viaje y sus ofertas.
            if ($conductoresNotificar !== []) {
                $idsConductores = array_values(array_unique($conductoresNotificar));

                DB::afterCommit(function () use ($idsConductores, $viaje) {
                    $destinatarios = Usuario::whereIn('id', $idsConductores)->get();

                    foreach ($destinatarios as $destinatario) {
                        $this->notificacionPush->enviarAUsuario(
                            $destinatario,
                            '¡Nuevo viaje disponible!',
                            'Hay un pasajero solicitando un servicio cerca de ti.',
                            [
                                'tipo' => 'nueva_oferta',
                                'viaje_id' => (string) $viaje->id,
                                'titulo' => '¡Nuevo viaje disponible!',
                                'mensaje' => 'Tienes una nueva oferta de viaje.',
                            ]
                        );
                    }
                });
            }

            return $viaje->load('pasajero');
        });
    }

    /**
     * Listar los viajes del usuario autenticado.
     */
    public function listarViajes(Usuario $usuario)
    {
        return Viaje::query()
            ->where(function ($query) use ($usuario) {
                $query->where('pasajero_id', $usuario->id)
                    ->orWhere('conductor_id', $usuario->id);
            })
            ->with(['pasajero', 'conductor', 'vehiculo'])
            ->orderByDesc('fecha_solicitud')
            ->get();
    }

    /**
     * Consultar un viaje específico.
     */
    public function obtenerViaje(Usuario $usuario, int $viajeId): Viaje
    {
        $viaje = Viaje::with([
            'pasajero',
            'conductor',
            'vehiculo',
            'ofertas',
        ])->findOrFail($viajeId);

        if (
            (int) $viaje->pasajero_id !== (int) $usuario->id &&
            (int) $viaje->conductor_id !== (int) $usuario->id
        ) {
            abort(403, 'No tienes permiso para consultar este viaje.');
        }

        return $viaje;
    }

    /* =====================================================================
     |  OFERTAS DEL CONDUCTOR  (NUEVO / MODIFICADO)
     * ===================================================================== */

    /**
     * Ofertas vigentes del conductor autenticado.
     *
     * Devuelve datos resumidos (no el modelo completo del pasajero)
     * para no exponer información personal al conductor antes de aceptar.
     */
    public function listarOfertasConductor(Usuario $conductor)
    {
        $this->exigirRolConductor($conductor);

        $ubicacion = UbicacionConductor::where('usuario_id', $conductor->id)->first();
        $ahora = Carbon::now();

        $ofertas = OfertaViaje::query()
            ->where('conductor_id', $conductor->id)
            ->where('estado', 'pendiente')
            ->where('fecha_oferta', '>=', $ahora->copy()->subSeconds(self::OFERTA_VIGENCIA_SEGUNDOS))
            ->whereHas('viaje', function ($q) {
                $q->where('estado', 'buscando')
                    ->whereNull('conductor_id');
            })
            ->with('viaje.pasajero')
            ->orderByDesc('fecha_oferta')
            ->get();

        return $ofertas->map(function ($oferta) use ($ubicacion, $ahora) {

            $viaje = $oferta->viaje;

            $distanciaViaje = $this->calcularDistancia(
                (float) $viaje->origen_latitud,
                (float) $viaje->origen_longitud,
                (float) $viaje->destino_latitud,
                (float) $viaje->destino_longitud
            );

            $distanciaAlPasajero = $ubicacion
                ? $this->calcularDistancia(
                    (float) $ubicacion->latitud,
                    (float) $ubicacion->longitud,
                    (float) $viaje->origen_latitud,
                    (float) $viaje->origen_longitud
                )
                : null;

            $transcurridos = $ahora->timestamp - $oferta->fecha_oferta->timestamp;

            return [
                'id' => $oferta->id,
                'viaje_id' => $viaje->id,
                'origen_direccion' => $viaje->origen_direccion,
                'destino_direccion' => $viaje->destino_direccion,
                'tipo_vehiculo' => $viaje->tipo_vehiculo,
                'tarifa_ofertada' => (float) $oferta->tarifa_ofertada,
                'distancia_viaje_km' => round($distanciaViaje, 2),
                'distancia_al_pasajero_km' => $distanciaAlPasajero !== null
                    ? round($distanciaAlPasajero, 2)
                    : null,
                'pasajero_nombre' => $viaje->pasajero->nombre ?? null,   // ← ajusta si tu columna se llama distinto
                'segundos_restantes' => max(0, self::OFERTA_VIGENCIA_SEGUNDOS - $transcurridos),
            ];
        })->values();
    }

    /**
     * El conductor acepta una oferta.
     *
     * El bloqueo de filas (lockForUpdate) garantiza que, si dos conductores
     * aceptan a la vez, solo uno se quede con el viaje.
     */
    public function aceptarOferta(Usuario $conductor, int $ofertaId): Viaje
    {
        $this->exigirRolConductor($conductor);

        $resultado = DB::transaction(function () use ($conductor, $ofertaId) {

            $oferta = OfertaViaje::whereKey($ofertaId)
                ->where('conductor_id', $conductor->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($oferta->estado !== 'pendiente') {
                return ['error' => 'Esta oferta ya no está disponible.'];
            }

            $vencimiento = Carbon::now()->subSeconds(self::OFERTA_VIGENCIA_SEGUNDOS);
            if ($oferta->fecha_oferta->lt($vencimiento)) {
                return ['error' => 'La oferta expiró.'];
            }

            if ($this->tieneViajeActivo((int) $conductor->id)) {
                return ['error' => 'Ya tienes un servicio en curso.'];
            }

            $viaje = Viaje::whereKey($oferta->viaje_id)
                ->lockForUpdate()
                ->firstOrFail();

            // Otro conductor se adelantó, o el pasajero canceló.
            if ($viaje->estado !== 'buscando' || !empty($viaje->conductor_id)) {
                $oferta->estado = 'retirada';
                $oferta->fecha_respuesta = Carbon::now();
                $oferta->save();

                return ['error' => 'Otro conductor ya tomó este servicio.'];
            }

            $vehiculo = $conductor->vehiculos()
                ->where('tipo_vehiculo', $viaje->tipo_vehiculo)
                ->where('activo', true)
                ->where('verificado', true)
                ->first();

            if (!$vehiculo) {
                return ['error' => 'No tienes un vehículo verificado para este tipo de servicio.'];
            }

            $viaje->conductor_id = $conductor->id;
            $viaje->vehiculo()->associate($vehiculo);
            $viaje->estado = 'aceptado';
            $viaje->save();

            $oferta->estado = 'aceptada';
            $oferta->fecha_respuesta = Carbon::now();
            $oferta->save();

            // Las ofertas de los demás conductores para este viaje dejan de valer.
            OfertaViaje::where('viaje_id', $viaje->id)
                ->where('id', '<>', $oferta->id)
                ->where('estado', 'pendiente')
                ->update([
                    'estado' => 'retirada',
                    'fecha_respuesta' => Carbon::now(),
                ]);

            return ['viaje' => $viaje->fresh(['pasajero', 'conductor', 'vehiculo'])];
        });

        // El error se lanza fuera de la transacción para que el cambio de la
        // oferta ("retirada") no se revierta.
        if (isset($resultado['error'])) {
            throw ValidationException::withMessages([
                'oferta' => $resultado['error'],
            ]);
        }

        $viaje = $resultado['viaje'];

        // La transacción ya terminó correctamente; ahora avisamos al pasajero.
        if ($viaje->pasajero) {
            $this->notificacionPush->enviarAUsuario(
                $viaje->pasajero,
                '¡Tu conductor está confirmado!',
                'Un conductor ha aceptado tu solicitud. Prepárate para tu viaje.',
                [
                    'tipo' => 'viaje_aceptado',
                    'viaje_id' => (string) $viaje->id,
                    'titulo' => '¡Tu conductor está confirmado!',
                    'mensaje' => 'Un conductor ha aceptado tu solicitud.',
                ]
            );
        }

        return $viaje;
    }

    /**
     * El conductor rechaza una oferta.
     */
    public function rechazarOferta(Usuario $conductor, int $ofertaId): OfertaViaje
    {
        $this->exigirRolConductor($conductor);

        $oferta = OfertaViaje::whereKey($ofertaId)
            ->where('conductor_id', $conductor->id)
            ->where('estado', 'pendiente')
            ->firstOrFail();

        $oferta->estado = 'rechazada';
        $oferta->fecha_respuesta = Carbon::now();
        $oferta->save();

        return $oferta;
    }

    /**
     * Cuando un conductor se conecta, genera ofertas para los viajes que
     * ya estaban buscando conductor cerca de él (antes solo se creaban
     * ofertas en el instante de pedir el viaje).
     */
    private function generarOfertasPendientes(
        Usuario $conductor,
        float $latitud,
        float $longitud
    ): void {

        if ($this->tieneViajeActivo((int) $conductor->id)) {
            return;
        }

        $tipos = $conductor->vehiculos()
            ->where('activo', true)
            ->where('verificado', true)
            ->pluck('tipo_vehiculo')
            ->unique()
            ->all();

        if (empty($tipos)) {
            return;
        }

        $tablaViajes = (new Viaje())->getTable();
        $tablaOfertas = (new OfertaViaje())->getTable();

        $viajes = Viaje::query()
            ->where('estado', 'buscando')
            ->whereNull('conductor_id')
            ->whereIn('tipo_vehiculo', $tipos)
            ->where(
                'fecha_solicitud',
                '>=',
                Carbon::now()->subSeconds(self::OFERTA_VIGENCIA_SEGUNDOS)
            )
            // No repetir si ya recibió (o rechazó) una oferta de ese viaje.
            ->whereNotExists(function ($q) use ($conductor, $tablaViajes, $tablaOfertas) {
                $q->select(DB::raw(1))
                    ->from($tablaOfertas . ' as o')
                    ->whereColumn('o.viaje_id', $tablaViajes . '.id')
                    ->where('o.conductor_id', $conductor->id);
            })
            ->get();

        foreach ($viajes as $viaje) {

            $distancia = $this->calcularDistancia(
                $latitud,
                $longitud,
                (float) $viaje->origen_latitud,
                (float) $viaje->origen_longitud
            );

            if ($distancia > self::RADIO_KM) {
                continue;
            }

            OfertaViaje::create([
                'viaje_id' => $viaje->id,
                'conductor_id' => $conductor->id,
                'tarifa_ofertada' => self::TARIFA_OFERTADA,
                'estado' => 'pendiente',
                'fecha_oferta' => Carbon::now(),
                'fecha_respuesta' => null,
            ]);

            // Este método se ejecuta al conectar el conductor, fuera
            // de una transacción de creación de viaje.
            $this->notificacionPush->enviarAUsuario(
                $conductor,
                '¡Nuevo viaje disponible!',
                'Hay un pasajero esperando un conductor cerca de ti.',
                [
                    'tipo' => 'nueva_oferta',
                    'viaje_id' => (string) $viaje->id,
                    'titulo' => '¡Nuevo viaje disponible!',
                    'mensaje' => 'Tienes una nueva oferta de viaje.',
                ]
            );
        }
    }

    /** ¿El conductor tiene un viaje aceptado o en marcha? */
    private function tieneViajeActivo(int $usuarioId): bool
    {
        return Viaje::where('conductor_id', $usuarioId)
            ->whereIn('estado', self::ESTADOS_VIAJE_ACTIVO)
            ->exists();
    }

    private function exigirRolConductor(Usuario $usuario): void
    {
        $esConductor = $usuario->roles()
            ->where('nombre', 'conductor')
            ->exists();

        if (!$esConductor) {
            throw ValidationException::withMessages([
                'usuario' => 'Solo los conductores pueden gestionar ofertas.',
            ]);
        }
    }

    /**
     * Cancelar un viaje.
     */
    public function cancelarViaje(Usuario $usuario, int $viajeId): Viaje
    {
        return DB::transaction(function () use ($usuario, $viajeId) {

            $viaje = Viaje::whereKey($viajeId)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                (int) $viaje->pasajero_id !== (int) $usuario->id &&
                (int) $viaje->conductor_id !== (int) $usuario->id
            ) {
                abort(403, 'No tienes permiso para cancelar este viaje.');
            }

            if (!in_array($viaje->estado, [
                'buscando',
                'negociando',
                'aceptado',
            ], true)) {
                throw ValidationException::withMessages([
                    'estado' => 'Este viaje ya no se puede cancelar.',
                ]);
            }

            $viaje->estado = 'cancelado';
            $viaje->save();

            // Conductores con oferta pendiente, antes de retirarla.
            $conOferta = $viaje->ofertas()
                ->where('estado', 'pendiente')
                ->pluck('conductor_id')
                ->all();

            $viaje->ofertas()
                ->where('estado', 'pendiente')
                ->update([
                    'estado' => 'retirada',
                    'fecha_respuesta' => Carbon::now(),
                ]);

            // Avisar al conductor asignado (o al pasajero) y a quienes tenían la oferta.
            $otroId = (int) $viaje->pasajero_id === (int) $usuario->id
                ? $viaje->conductor_id
                : $viaje->pasajero_id;

            $ids = array_values(array_unique(array_filter([...$conOferta, $otroId])));

            if ($ids !== []) {
                DB::afterCommit(function () use ($ids, $viaje) {
                    foreach (Usuario::whereIn('id', $ids)->get() as $destinatario) {
                        $this->notificacionPush->enviarAUsuario(
                            $destinatario,
                            'Servicio cancelado',
                            'El viaje fue cancelado.',
                            [
                                'tipo' => 'viaje_cancelado',
                                'viaje_id' => (string) $viaje->id,
                            ]
                        );
                    }
                });
            }

            return $viaje->fresh();
        });
    }

    /**
     * Buscar conductores cercanos y disponibles.
     *
     * Excluye conductores con suspensión o inactivación vigente
     * y conductores que ya tienen un servicio en marcha.
     */
    public function buscarConductoresCercanos(
        float $latitud,
        float $longitud,
        string $tipoVehiculo,
        float $radioKm = 5
    ) {
        $ahora = Carbon::now();
        $tablaViajes = (new Viaje())->getTable();

        $ubicaciones = UbicacionConductor::query()
            ->where('disponible', true)
            ->where(
                'ultima_actualizacion',
                '>=',
                $ahora->copy()->subMinutes(5)
            )

            // NUEVO: excluir conductores que ya tienen un servicio en marcha.
            ->whereNotExists(function ($query) use ($tablaViajes) {
                $query->select(DB::raw(1))
                    ->from($tablaViajes . ' as vi')
                    ->whereColumn('vi.conductor_id', 'ubicaciones_conductores.usuario_id')
                    ->whereIn('vi.estado', self::ESTADOS_VIAJE_ACTIVO);
            })

            // Excluir conductores sancionados.
            ->whereNotExists(function ($query) use ($ahora) {
                $query->select(DB::raw(1))
                    ->from('sanciones_conductores as sc')
                    ->whereColumn(
                        'sc.usuario_id',
                        'ubicaciones_conductores.usuario_id'
                    )
                    ->where('sc.estado', 'activa')
                    ->where(function ($restricciones) use ($ahora) {

                        $restricciones->where(
                            'sc.tipo',
                            'inactivacion'
                        );

                        $restricciones->orWhere(function ($suspension) use ($ahora) {
                            $suspension->where(
                                'sc.tipo',
                                'suspension'
                            )->where(function ($fechas) use ($ahora) {
                                $fechas->whereNull('sc.fecha_fin')
                                    ->orWhere('sc.fecha_fin', '>', $ahora);
                            });
                        });
                    });
            })

            // Verificar que el conductor cumpla los requisitos.
            ->whereHas('conductor', function ($query) use ($tipoVehiculo) {

                $query->where('activo', true)

                    ->whereHas('roles', function ($roles) {
                        $roles->where('nombre', 'conductor');
                    })

                    ->whereHas('perfilConductor', function ($perfil) {
                        $perfil->where('estado_verificacion', 'aprobado');
                    })

                    ->whereHas('vehiculos', function ($vehiculo) use ($tipoVehiculo) {
                        $vehiculo->where('tipo_vehiculo', $tipoVehiculo)
                            ->where('activo', true)
                            ->where('verificado', true);
                    });
            })
            ->get();

        // Calcular distancias y filtrar por radio.
        return $ubicaciones->map(function ($ubicacion) use (
            $latitud,
            $longitud,
            $radioKm
        ) {

            $distancia = $this->calcularDistancia(
                $latitud,
                $longitud,
                (float) $ubicacion->latitud,
                (float) $ubicacion->longitud
            );

            $ubicacion->distancia_km = round($distancia, 2);

            return $ubicacion;

        })
        ->filter(function ($ubicacion) use ($radioKm) {
            return $ubicacion->distancia_km <= $radioKm;
        })
        ->sortBy('distancia_km')
        ->values();
    }

    /**
     * Calcular distancia entre dos coordenadas mediante Haversine.
     */
    private function calcularDistancia(
        float $lat1,
        float $lon1,
        float $lat2,
        float $lon2
    ): float {

        $radioTierra = 6371;

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1))
            * cos(deg2rad($lat2))
            * sin($dLon / 2) ** 2;

        $c = 2 * atan2(
            sqrt($a),
            sqrt(1 - $a)
        );

        return $radioTierra * $c;
    }

    /**
     * Conectar un conductor y registrar su ubicación.
     */
    public function conectarConductor(
        Usuario $conductor,
        float $latitud,
        float $longitud
    ): UbicacionConductor {

        $esConductor = $conductor->roles()
            ->where('nombre', 'conductor')
            ->exists();

        if (!$esConductor) {
            throw ValidationException::withMessages([
                'usuario' => 'El usuario no tiene el rol de conductor.',
            ]);
        }

        if (!$conductor->activo) {
            throw ValidationException::withMessages([
                'usuario' => 'Tu cuenta no está activa.',
            ]);
        }

        // Impedir conexión si existe una sanción vigente.
        if ($this->tieneRestriccionActiva((int) $conductor->id)) {

            UbicacionConductor::where('usuario_id', $conductor->id)
                ->update([
                    'disponible' => false,
                    'ultima_actualizacion' => Carbon::now(),
                ]);

            throw ValidationException::withMessages([
                'sancion' => 'No puedes conectarte porque tienes una suspensión o inactivación activa.',
            ]);
        }

        $perfilAprobado = $conductor->perfilConductor()
            ->where('estado_verificacion', 'aprobado')
            ->exists();

        if (!$perfilAprobado) {
            throw ValidationException::withMessages([
                'perfil' => 'Tu perfil todavía no está aprobado.',
            ]);
        }

        $tieneVehiculo = $conductor->vehiculos()
            ->where('activo', true)
            ->where('verificado', true)
            ->exists();

        if (!$tieneVehiculo) {
            throw ValidationException::withMessages([
                'vehiculo' => 'Necesitas un vehículo activo y verificado.',
            ]);
        }

        $ubicacion = UbicacionConductor::updateOrCreate(
            ['usuario_id' => $conductor->id],
            [
                'latitud' => $latitud,
                'longitud' => $longitud,
                'disponible' => true,
                'ultima_actualizacion' => Carbon::now(),
            ]
        );

        // NUEVO: ofrecer los viajes que ya estaban esperando conductor.
        $this->generarOfertasPendientes($conductor, $latitud, $longitud);

        return $ubicacion;
    }

    /**
     * Desconectar un conductor.
     */
    public function desconectarConductor(
        Usuario $conductor
    ): void {

        $ubicacion = $conductor->ubicacionConductor;

        if ($ubicacion) {
            $ubicacion->update([
                'disponible' => false,
                'ultima_actualizacion' => Carbon::now(),
            ]);
        }
    }

    /**
     * Comprobar si un conductor tiene una suspensión
     * o inactivación vigente.
     */
    private function tieneRestriccionActiva(int $usuarioId): bool
    {
        // Marcar suspensiones vencidas como cumplidas.
        SancionConductor::where('usuario_id', $usuarioId)
            ->where('tipo', 'suspension')
            ->where('estado', 'activa')
            ->whereNotNull('fecha_fin')
            ->where('fecha_fin', '<=', Carbon::now())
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
                                    ->orWhere('fecha_fin', '>', Carbon::now());
                            });
                    });
            })
            ->exists();
    }
}
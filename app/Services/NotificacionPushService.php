<?php

namespace App\Services;

use App\Models\DispositivoFcm;
use App\Models\Usuario;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Messaging\CloudMessage;

class NotificacionPushService
{
    /** Canal de Android (y por tanto el audio) según el tipo de aviso. */
    private const CANALES = [
        'nueva_oferta' => 'ejego_nuevo_servicio',
        'viaje_aceptado' => 'ejego_conductor_asignado',
        'viaje_cancelado' => 'ejego_servicio_cancelado',
        'conductor_llego' => 'ejego_conductor_llego',
    ];

    public function __construct(private Messaging $messaging) {}

    public function enviarAUsuario(Usuario $usuario, string $titulo, string $mensaje, array $datos = []): array
    {
        $resultado = ['enviados' => 0, 'fallidos' => 0, 'eliminados' => 0];

        try {
            $tokens = $usuario->dispositivosFcm()->pluck('token')->all();

            if ($tokens === []) {
                return $resultado;
            }

            $payload = [
                'notification' => ['title' => $titulo, 'body' => $mensaje],
                'android' => [
                    'priority' => 'high',
                    'notification' => [
                        'channel_id' => self::CANALES[$datos['tipo'] ?? ''] ?? 'ejego_general',
                    ],
                ],
            ];

            if ($datos !== []) {
                // FCM exige que los datos sean texto.
                $payload['data'] = array_map('strval', $datos);
            }

            // FCM admite máximo 500 tokens por envío.
            foreach (array_chunk($tokens, 500) as $lote) {
                $reporte = $this->messaging->sendMulticast(CloudMessage::fromArray($payload), $lote);

                $resultado['enviados'] += $reporte->successes()->count();
                $resultado['fallidos'] += $reporte->failures()->count();

                foreach ($reporte->failures()->getItems() as $fallo) {
                    Log::warning('FCM: envío fallido', [
                        'usuario_id' => $usuario->id,
                        'error' => $fallo->error()?->getMessage(),
                    ]);
                }

                $obsoletos = array_merge($reporte->unknownTokens(), $reporte->invalidTokens());

                if ($obsoletos !== []) {
                    $hashes = array_map([DispositivoFcm::class, 'hashDe'], $obsoletos);
                    $resultado['eliminados'] += DispositivoFcm::whereIn('token_hash', $hashes)->delete();
                }
            }
        } catch (\Throwable $e) {
            // Una falla de notificaciones no debe romper la operación del viaje.
            Log::error('FCM: ' . $e->getMessage(), ['usuario_id' => $usuario->id]);
        }

        return $resultado;
    }
}
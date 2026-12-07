<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\ProcesarMensajeWhatsApp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WhatsAppWebhookController extends Controller
{
    // Verificación del webhook por parte de Meta.
    public function verificar(Request $request)
    {
        $query = $request->query->all();

        $modo = $query['hub_mode'] ?? $query['hub.mode'] ?? null;
        $token = $query['hub_verify_token'] ?? $query['hub.verify_token'] ?? null;
        $challenge = $query['hub_challenge'] ?? $query['hub.challenge'] ?? null;

        $tokenEsperado = config('services.whatsapp.verify_token');

        if (
            $modo === 'subscribe' &&
            $tokenEsperado &&
            is_string($token) &&
            hash_equals($tokenEsperado, $token)
        ) {
            return response($challenge, 200)
                ->header('Content-Type', 'text/plain');
        }

        Log::warning('Falló la verificación del webhook de WhatsApp');

        return response('Verificación no autorizada', 403);
    }

    // Recepción de mensajes y eventos enviados por Meta.
    public function recibir(Request $request)
    {
        // getContent() guarda el JSON crudo y evita el "Over 9 levels deep".
        Log::info('Webhook WhatsApp EJEGO', [
            'payload' => $request->getContent(),
        ]);

        $value   = $request->input('entry.0.changes.0.value', []);
        $message = $value['messages'][0] ?? null;
        $phoneNumberId = $value['metadata']['phone_number_id'] ?? null;

        // Ignora los eventos de ejemplo del botón "Test" de Meta.
        if ($phoneNumberId === '123456123') {
            return response('EVENT_RECEIVED', 200);
        }

        if ($message && $phoneNumberId && ($message['type'] ?? '') === 'text') {
            ProcesarMensajeWhatsApp::dispatch(
                $phoneNumberId,
                $message['from'],
                $message['text']['body'] ?? ''
            );
        }

        return response('EVENT_RECEIVED', 200);
    }
}
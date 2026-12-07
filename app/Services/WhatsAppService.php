<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    public function sendText(string $phoneNumberId, string $to, string $body): void
    {
        $version = config('services.whatsapp.version');
        $token = config('services.whatsapp.token');

        $response = Http::withToken($token)
            ->post("https://graph.facebook.com/{$version}/{$phoneNumberId}/messages", [
                'messaging_product' => 'whatsapp',
                'to' => $to,
                'type' => 'text',
                'text' => [
                    'body' => $body,
                ],
            ]);

        Log::info('WhatsApp envío', [
            'phone_number_id' => $phoneNumberId,
            'recipient' => $to,
            'status' => $response->status(),
            'body' => $response->json(),
        ]);

        $response->throw();
    }
}

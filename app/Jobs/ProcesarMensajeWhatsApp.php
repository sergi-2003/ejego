<?php

namespace App\Jobs;

use App\Services\WhatsAppService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcesarMensajeWhatsApp implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public string $phoneNumberId,
        public string $from,
        public string $texto
    ) {}

    public function handle(WhatsAppService $wa): void
    {
        $wa->sendText(
            $this->phoneNumberId,
            $this->from,
            "Hola, soy el asistente de EJEGO. Recibí tu mensaje: {$this->texto}"
        );
    }
}
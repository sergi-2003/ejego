<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dispositivos_fcm', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
            $table->string('token', 1024);
            $table->char('token_hash', 64)->unique();
            $table->string('plataforma', 20)->default('android');
            $table->dateTime('ultima_actividad_en')->nullable();
            $table->timestamps();
            $table->index('usuario_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dispositivos_fcm');
    }
};
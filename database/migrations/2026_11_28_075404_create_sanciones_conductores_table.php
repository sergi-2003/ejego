<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sanciones_conductores', function (Blueprint $table) {
            $table->bigIncrements('id');

            // Conductor que recibe la sanción
            $table->unsignedBigInteger('usuario_id');

            // Administrador que impone la sanción
            $table->unsignedBigInteger('administrador_id');

            // advertencia, suspension o inactivacion
            $table->string('tipo', 20);

            // Motivo de la sanción
            $table->string('motivo', 500);

            // Periodo de aplicación
            $table->dateTime('fecha_inicio');
            $table->dateTime('fecha_fin')->nullable();

            // activa, cumplida o revocada
            $table->string('estado', 20)->default('activa');

            $table->string('observaciones', 1000)->nullable();

            $table->timestamps();

            // Relaciones con usuarios
            $table->foreign('usuario_id')
                ->references('id')
                ->on('usuarios');

            $table->foreign('administrador_id')
                ->references('id')
                ->on('usuarios');

            // Índices para consultas
            $table->index(['usuario_id', 'estado']);
            $table->index('administrador_id');
            $table->index('fecha_fin');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sanciones_conductores');
    }
};
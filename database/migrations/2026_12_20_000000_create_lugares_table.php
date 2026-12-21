<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('lugares', function (Blueprint $t) {
            $t->id();
            $t->string('nombre');
            $t->string('nombre_norm')->index();      // sin tildes, minúsculas (lo llena el modelo)
            $t->string('alias')->nullable();         // "CAM", "Terminal", "El Edén"...
            $t->string('alias_norm')->nullable();
            $t->string('categoria', 60)->nullable(); // Barrio, Conjunto, Banco, IPS...
            $t->string('municipio', 80)->nullable();
            $t->decimal('lat', 10, 7);
            $t->decimal('lng', 10, 7);
            $t->decimal('lat_porteria', 10, 7)->nullable(); // punto de recogida real
            $t->decimal('lng_porteria', 10, 7)->nullable();
            $t->string('google_place_id')->nullable()->index(); // solo el ID (permitido guardar)
            $t->boolean('activo')->default(true);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lugares');
    }
};
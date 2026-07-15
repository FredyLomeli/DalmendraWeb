<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabla de "1 sola fila" que reemplaza al archivo
     * storage/app/private/dalmendra/reporte_categorias.json
     *
     * Se actualiza (updateOrCreate) en cada request de la API de Java.
     * El campo `checksum` permite detectar cambios de forma barata
     * para el auto-refresh de la vista web, sin comparar el JSON completo.
     */
    public function up(): void
    {
        Schema::create('reportes_categorias', function (Blueprint $table) {
            $table->id();
            $table->longText('payload'); // JSON completo tal cual llega de Java
            $table->string('checksum', 64)->index(); // sha256 del payload
            $table->timestamp('fecha_generacion')->nullable(); // viene del JSON (Java)
            $table->timestamps(); // updated_at = cuándo llegó el último reporte
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reportes_categorias');
    }
};

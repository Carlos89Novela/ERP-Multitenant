<?php

/**
 * ============================================================================
 * Migración de Slides y Destacados de Carrusel por Empresa — ERP Multitenant
 * ============================================================================
 * Crea de forma idempotente la tabla `empresa_carrusel_slides` para almacenar
 * diapositivas (`slide`) y elementos destacados (`destacado`) del portal o
 * vitrina de cada empresa, incluyendo contenido textual, precio, recursos
 * visuales, orden de presentación y estado activo.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // ------------------------------------------------------------------------
    // Creación de tabla `empresa_carrusel_slides` (up)
    // ------------------------------------------------------------------------

    /**
     * Ejecuta la migración creando la tabla `empresa_carrusel_slides` si aún
     * no existe.
     */
    public function up(): void
    {
        if (! Schema::hasTable('empresa_carrusel_slides')) {
            Schema::create('empresa_carrusel_slides', function (Blueprint $table) {
                $table->id();

                // Identificador de la empresa propietaria y tipo de elemento visual
                $table->unsignedBigInteger('empresa_id')->index();
                $table->string('tipo', 30)->default('slide'); // slide | destacado

                // Contenido editorial y comercial del elemento
                $table->string('titulo', 160);
                $table->string('subtitulo', 255)->nullable();
                $table->text('descripcion')->nullable();
                $table->decimal('precio', 12, 2)->nullable();

                // Recursos gráficos, orden de aparición y visibilidad
                $table->string('imagen_path', 255)->nullable();
                $table->string('icono_texto', 40)->nullable();
                $table->unsignedInteger('orden')->default(1);
                $table->boolean('activo')->default(true);
                $table->timestamps();
            });
        }
    }

    // ------------------------------------------------------------------------
    // Reversión de migración (down)
    // ------------------------------------------------------------------------

    /**
     * Revierte la migración eliminando la tabla `empresa_carrusel_slides` si
     * existe.
     */
    public function down(): void
    {
        Schema::dropIfExists('empresa_carrusel_slides');
    }
};

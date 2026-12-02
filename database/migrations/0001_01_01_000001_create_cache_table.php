<?php

/**
 * ============================================================================
 * Migración de Caché y Bloqueos Atómicos — ERP Multitenant
 * ============================================================================
 * Crea las tablas utilizadas por el driver de caché en base de datos:
 * - `cache`: almacén de pares clave/valor serializados con expiración.
 * - `cache_locks`: bloqueos atómicos (`Cache::lock`) para evitar condiciones
 *   de carrera en procesos concurrentes.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // ------------------------------------------------------------------------
    // Creación de tablas de caché (up)
    // ------------------------------------------------------------------------

    /**
     * Ejecuta la migración creando las tablas `cache` y `cache_locks`.
     */
    public function up(): void
    {
        // Almacén principal de entradas cacheadas
        Schema::create('cache', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->mediumText('value');
            $table->integer('expiration')->index();
        });

        // Bloqueos distribuidos/atómicos para sincronización de tareas
        Schema::create('cache_locks', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->string('owner');
            $table->integer('expiration')->index();
        });
    }

    // ------------------------------------------------------------------------
    // Reversión de migración (down)
    // ------------------------------------------------------------------------

    /**
     * Revierte la migración eliminando las tablas `cache` y `cache_locks`.
     */
    public function down(): void
    {
        Schema::dropIfExists('cache');
        Schema::dropIfExists('cache_locks');
    }
};

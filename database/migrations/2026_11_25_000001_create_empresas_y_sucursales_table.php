<?php

/**
 * ============================================================================
 * Migración de Empresas y Sucursales — ERP Multitenant
 * ============================================================================
 * Crea las tablas base de tenants y establecimientos operativos:
 * - `empresas`: datos generales, giro comercial, bloqueo de giro, estado de
 *   activación, saldo/umbral de timbres fiscales y páginas habilitadas.
 * - `sucursales`: puntos operativos vinculados a una empresa, con unicidad
 *   de código por empresa y eliminación en cascada.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // ------------------------------------------------------------------------
    // Creación de tablas `empresas` y `sucursales` (up)
    // ------------------------------------------------------------------------

    /**
     * Ejecuta la migración creando las tablas `empresas` y `sucursales`.
     */
    public function up(): void
    {
        // Tabla de empresas (tenants) del sistema
        Schema::create('empresas', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 160);
            $table->string('slug', 160)->unique();
            $table->string('rfc', 20)->nullable()->index();
            $table->string('giro_comercial', 60)->index();
            $table->boolean('giro_bloqueado')->default(true);
            $table->boolean('activa')->default(true)->index();
            $table->unsignedInteger('saldo_timbres')->default(0);
            $table->unsignedInteger('umbral_alerta_timbres')->default(25);
            $table->json('paginas_habilitadas')->nullable();
            $table->timestamps();
        });

        // Tabla de sucursales asociadas a cada empresa
        Schema::create('sucursales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->string('codigo', 30);
            $table->string('nombre', 150);
            $table->boolean('activa')->default(true);
            $table->timestamps();

            // Evita códigos de sucursal duplicados dentro de la misma empresa
            $table->unique(['empresa_id', 'codigo']);
        });
    }

    // ------------------------------------------------------------------------
    // Reversión de migración (down)
    // ------------------------------------------------------------------------

    /**
     * Revierte la migración eliminando `sucursales` antes que `empresas`
     * para respetar la restricción de clave foránea.
     */
    public function down(): void
    {
        Schema::dropIfExists('sucursales');
        Schema::dropIfExists('empresas');
    }
};

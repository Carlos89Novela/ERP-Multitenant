<?php

/**
 * ============================================================================
 * Migración de Bolsa de Timbres, Asignaciones y Monitoreo — ERP Multitenant
 * ============================================================================
 * Crea las tablas de control de inventario fiscal (timbres CFDI) y telemetría
 * operativa por empresa:
 * - `bolsa_timbres_lotes`: lotes comprados a proveedores con cantidades,
 *   disponibilidad, costo unitario y folio único.
 * - `asignaciones_timbres`: trazabilidad de timbres asignados desde un lote
 *   hacia una empresa, saldo posterior y operador responsable.
 * - `monitoreo_servicios_empresa`: telemetría técnica de disponibilidad,
 *   estado de timbres, latencia y latidos sin acceder a datos operativos del
 *   cliente.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // ------------------------------------------------------------------------
    // Creación de tablas de timbres y monitoreo (up)
    // ------------------------------------------------------------------------

    /**
     * Ejecuta la migración creando `bolsa_timbres_lotes`,
     * `asignaciones_timbres` y `monitoreo_servicios_empresa`.
     */
    public function up(): void
    {
        // Lotes de compra de timbres disponibles en la bolsa global de plataforma
        Schema::create('bolsa_timbres_lotes', function (Blueprint $table) {
            $table->id();
            $table->string('folio_compra', 80)->unique();
            $table->string('proveedor', 140)->nullable();
            $table->unsignedInteger('cantidad_comprada');
            $table->unsignedInteger('cantidad_disponible');
            $table->decimal('costo_unitario', 10, 4)->nullable();
            $table->timestamp('fecha_compra')->nullable();
            $table->text('notas')->nullable();
            $table->timestamps();
        });

        // Historial de asignaciones de timbres hacia cada empresa
        Schema::create('asignaciones_timbres', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignId('lote_id')->nullable()->constrained('bolsa_timbres_lotes')->nullOnDelete();
            $table->unsignedInteger('cantidad');
            $table->unsignedInteger('saldo_empresa_posterior');
            $table->string('motivo', 180)->nullable();
            $table->unsignedBigInteger('asignado_por_id')->nullable();
            $table->timestamps();
        });

        // Telemetría técnica y de servicio por empresa: sin acceso a datos operativos del cliente
        Schema::create('monitoreo_servicios_empresa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->unique()->constrained('empresas')->cascadeOnDelete();

            // Estados operativos de página y timbres
            $table->string('estado_pagina', 24)->default('activo'); // activo | degradado | inactivo
            $table->string('estado_timbres', 24)->default('ok'); // ok | bajo | agotado

            // Métricas de saldo, latencia, páginas activas y latidos
            $table->unsignedInteger('timbres_reportados')->default(0);
            $table->unsignedInteger('latencia_ms')->nullable();
            $table->unsignedSmallInteger('paginas_activas_count')->default(0);
            $table->timestamp('ultimo_latido_at')->nullable();
            $table->string('ultimo_evento_servicio', 200)->nullable();
            $table->timestamps();
        });
    }

    // ------------------------------------------------------------------------
    // Reversión de migración (down)
    // ------------------------------------------------------------------------

    /**
     * Revierte la migración eliminando las tablas en orden inverso a sus
     * dependencias de clave foránea.
     */
    public function down(): void
    {
        Schema::dropIfExists('monitoreo_servicios_empresa');
        Schema::dropIfExists('asignaciones_timbres');
        Schema::dropIfExists('bolsa_timbres_lotes');
    }
};

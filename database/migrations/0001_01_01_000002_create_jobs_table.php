<?php

/**
 * ============================================================================
 * Migración de Colas, Lotes y Trabajos Fallidos — ERP Multitenant
 * ============================================================================
 * Crea las tablas utilizadas por el sistema de colas en base de datos:
 * - `jobs`: trabajos en cola pendientes o en ejecución.
 * - `job_batches`: seguimiento agregado de lotes de trabajos (`Bus::batch`).
 * - `failed_jobs`: registro de trabajos que agotaron reintentos o fallaron.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // ------------------------------------------------------------------------
    // Creación de tablas de colas y lotes (up)
    // ------------------------------------------------------------------------

    /**
     * Ejecuta la migración creando las tablas `jobs`, `job_batches` y
     * `failed_jobs`.
     */
    public function up(): void
    {
        // Cola principal de trabajos asíncronos
        Schema::create('jobs', function (Blueprint $table) {
            $table->id();
            $table->string('queue')->index();
            $table->longText('payload');
            $table->unsignedTinyInteger('attempts');
            $table->unsignedInteger('reserved_at')->nullable();
            $table->unsignedInteger('available_at');
            $table->unsignedInteger('created_at');
        });

        // Control de lotes de trabajos y métricas de avance/fallos
        Schema::create('job_batches', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('name');
            $table->integer('total_jobs');
            $table->integer('pending_jobs');
            $table->integer('failed_jobs');
            $table->longText('failed_job_ids');
            $table->mediumText('options')->nullable();
            $table->integer('cancelled_at')->nullable();
            $table->integer('created_at');
            $table->integer('finished_at')->nullable();
        });

        // Registro de trabajos fallidos para inspección o reintento manual
        Schema::create('failed_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->text('connection');
            $table->text('queue');
            $table->longText('payload');
            $table->longText('exception');
            $table->timestamp('failed_at')->useCurrent();
        });
    }

    // ------------------------------------------------------------------------
    // Reversión de migración (down)
    // ------------------------------------------------------------------------

    /**
     * Revierte la migración eliminando las tablas creadas en `up()`.
     */
    public function down(): void
    {
        Schema::dropIfExists('jobs');
        Schema::dropIfExists('job_batches');
        Schema::dropIfExists('failed_jobs');
    }
};

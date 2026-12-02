<?php

/**
 * ============================================================================
 * Migración de Tabla `equipos_clientes_taller` — Giro Reparación de Computadoras
 * ============================================================================
 * Crea la tabla relacional para almacenar los equipos registrados por cada
 * cliente dentro de su empresa en la base de datos del giro:
 * - Relación directa con `clientes_taller` (`cliente_id`) y aislamiento por
 *   `empresa_id`.
 * - Conserva `codigo_externo` opcional para trazabilidad de IDs previos
 *   (`eq_...`) migrados desde JSON, junto con `tipo_equipo`, `marca`,
 *   `modelo`, `numero_serie`, `accesorios_recibidos` y `notas`.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection('taller_rep_db');

        if (! $schema->hasTable('equipos_clientes_taller')) {
            $schema->create('equipos_clientes_taller', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('empresa_id')->index();
                $table->unsignedBigInteger('cliente_id')->index();
                $table->string('codigo_externo', 60)->nullable()->index();

                $table->string('tipo_equipo', 70);
                $table->string('marca', 70);
                $table->string('modelo', 90);
                $table->string('numero_serie', 100)->nullable()->index();
                $table->text('accesorios_recibidos')->nullable();
                $table->text('notas')->nullable();

                $table->timestamps();

                $table->foreign('cliente_id')
                    ->references('id')
                    ->on('clientes_taller')
                    ->cascadeOnDelete();

                $table->index(['empresa_id', 'cliente_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::connection('taller_rep_db')->dropIfExists('equipos_clientes_taller');
    }
};

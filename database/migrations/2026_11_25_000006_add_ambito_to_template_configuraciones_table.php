<?php

/**
 * ============================================================================
 * Migración de Ámbito y Nulabilidad de Empresa en `template_configuraciones`
 * ============================================================================
 * Actualiza de forma idempotente la tabla `template_configuraciones` para
 * soportar configuraciones globales de plataforma además de las de empresa:
 * - Agrega la columna indexada `ambito` (por defecto `'empresa'`).
 * - Permite que `empresa_id` sea `nullable` para registros de ámbito
 *   `plataforma`.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // ------------------------------------------------------------------------
    // Aplicación de cambios en `template_configuraciones` (up)
    // ------------------------------------------------------------------------

    /**
     * Incorpora la columna `ambito` y ajusta `empresa_id` como nullable si
     * la tabla existe.
     */
    public function up(): void
    {
        if (Schema::hasTable('template_configuraciones')) {
            Schema::table('template_configuraciones', function (Blueprint $table) {
                // Definir ámbito de la configuración ('empresa' por defecto o 'plataforma')
                if (! Schema::hasColumn('template_configuraciones', 'ambito')) {
                    $table->string('ambito', 30)->default('empresa')->after('id')->index();
                }

                // Permitir empresa_id nulo cuando la configuración pertenece a la plataforma
                if (Schema::hasColumn('template_configuraciones', 'empresa_id')) {
                    $table->unsignedBigInteger('empresa_id')->nullable()->change();
                }
            });
        }
    }

    // ------------------------------------------------------------------------
    // Reversión de cambios en `template_configuraciones` (down)
    // ------------------------------------------------------------------------

    /**
     * Elimina la columna `ambito` si la tabla y la columna existen.
     */
    public function down(): void
    {
        if (Schema::hasTable('template_configuraciones') && Schema::hasColumn('template_configuraciones', 'ambito')) {
            Schema::table('template_configuraciones', function (Blueprint $table) {
                $table->dropColumn('ambito');
            });
        }
    }
};

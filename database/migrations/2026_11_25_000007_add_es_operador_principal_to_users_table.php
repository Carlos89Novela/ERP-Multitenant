<?php

/**
 * ============================================================================
 * Migración de Columna `es_operador_principal` en `users` — ERP Multitenant
 * ============================================================================
 * Agrega de forma idempotente la bandera booleana `es_operador_principal` a
 * la tabla `users` para distinguir la cuenta principal e inmutable del
 * operador de plataforma respecto a otros operadores o usuarios del sistema.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // ------------------------------------------------------------------------
    // Incorporación de `es_operador_principal` en `users` (up)
    // ------------------------------------------------------------------------

    /**
     * Agrega la columna `es_operador_principal` después de
     * `es_operador_plataforma` si la tabla existe y la columna aún no está
     * presente.
     */
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'es_operador_principal')) {
                $table->boolean('es_operador_principal')->default(false)->after('es_operador_plataforma');
            }
        });
    }

    // ------------------------------------------------------------------------
    // Reversión de `es_operador_principal` en `users` (down)
    // ------------------------------------------------------------------------

    /**
     * Elimina la columna `es_operador_principal` si la tabla y la columna
     * existen.
     */
    public function down(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'es_operador_principal')) {
                $table->dropColumn('es_operador_principal');
            }
        });
    }
};

<?php

/**
 * ============================================================================
 * Migración de Campos Multitenant y Roles en `users` — ERP Multitenant
 * ============================================================================
 * Amplía la tabla `users` (si existe) con la vinculación opcional hacia una
 * empresa (`empresa_id`) y las banderas de rol y capacidades del sistema:
 * - `empresa_id`: relación con `empresas` (`nullOnDelete`).
 * - `role`: rol base del usuario (por defecto `empleado`).
 * - `es_propietario`: marca de propietario empresarial.
 * - `puede_autogestionar_template`: permiso para personalizar apariencia.
 * - `es_operador_plataforma`: marca de operador de consola de plataforma.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // ------------------------------------------------------------------------
    // Incorporación de columnas en `users` (up)
    // ------------------------------------------------------------------------

    /**
     * Agrega de forma idempotente las columnas multitenant y de rol a la
     * tabla `users`.
     */
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            // Vinculación con empresa y rol base del usuario
            if (! Schema::hasColumn('users', 'empresa_id')) {
                $table->foreignId('empresa_id')->nullable()->after('id')->constrained('empresas')->nullOnDelete();
            }
            if (! Schema::hasColumn('users', 'role')) {
                $table->string('role', 40)->default('empleado')->after('password');
            }

            // Banderas de propiedad, autogestión visual y operación de plataforma
            if (! Schema::hasColumn('users', 'es_propietario')) {
                $table->boolean('es_propietario')->default(false)->after('role');
            }
            if (! Schema::hasColumn('users', 'puede_autogestionar_template')) {
                $table->boolean('puede_autogestionar_template')->default(false)->after('es_propietario');
            }
            if (! Schema::hasColumn('users', 'es_operador_plataforma')) {
                $table->boolean('es_operador_plataforma')->default(false)->after('puede_autogestionar_template');
            }
        });
    }

    // ------------------------------------------------------------------------
    // Reversión de columnas en `users` (down)
    // ------------------------------------------------------------------------

    /**
     * Elimina las columnas agregadas y la restricción de clave foránea en
     * `empresa_id` si la tabla `users` existe.
     */
    public function down(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            // Eliminar columnas de rol y permisos antes de quitar la FK de empresa
            foreach (['es_operador_plataforma', 'puede_autogestionar_template', 'es_propietario', 'role'] as $col) {
                if (Schema::hasColumn('users', $col)) {
                    $table->dropColumn($col);
                }
            }

            if (Schema::hasColumn('users', 'empresa_id')) {
                $table->dropConstrainedForeignId('empresa_id');
            }
        });
    }
};

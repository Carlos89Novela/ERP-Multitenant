<?php

/**
 * ============================================================================
 * Migración de `usuarios_empresa` en Conexión `giro_ferreteria` — ERP Multitenant
 * ============================================================================
 * Crea y revierte de forma idempotente la tabla `usuarios_empresa` dentro de
 * la base de datos asociada a la conexión `giro_ferreteria`, almacenando las
 * cuentas operativas de cada empresa del giro de ferretería, sus credenciales,
 * roles internos, control de contraseña temporal, estado activo y unicidad
 * por empresa y correo electrónico.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // ------------------------------------------------------------------------
    // Creación de tabla `usuarios_empresa` en `giro_ferreteria` (up)
    // ------------------------------------------------------------------------

    /**
     * Ejecuta la migración sobre la conexión `giro_ferreteria` creando la
     * tabla `usuarios_empresa` si aún no existe.
     */
    public function up(): void
    {
        $schema = Schema::connection('giro_ferreteria');

        if (! $schema->hasTable('usuarios_empresa')) {
            $schema->create('usuarios_empresa', function (Blueprint $table) {
                $table->id();

                // Vinculación con la empresa y datos de identidad/acceso
                $table->unsignedBigInteger('empresa_id')->index();
                $table->string('name', 150);
                $table->string('email', 160);
                $table->string('password');

                // Rol dentro de la empresa, políticas de contraseña y estado
                $table->string('rol_empresa', 40)->default('propietario')->index();
                $table->boolean('debe_cambiar_password')->default(false);
                $table->timestamp('password_temporal_generada_at')->nullable();
                $table->boolean('activo')->default(true);

                // Sesión persistente, auditoría de tiempo y unicidad por empresa
                $table->rememberToken();
                $table->timestamps();
                $table->unique(['empresa_id', 'email']);
            });
        }
    }

    // ------------------------------------------------------------------------
    // Reversión de migración en `giro_ferreteria` (down)
    // ------------------------------------------------------------------------

    /**
     * Revierte la migración eliminando la tabla `usuarios_empresa` de la
     * conexión `giro_ferreteria` si existe.
     */
    public function down(): void
    {
        Schema::connection('giro_ferreteria')->dropIfExists('usuarios_empresa');
    }
};

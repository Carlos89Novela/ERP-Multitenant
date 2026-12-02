<?php

/**
 * ============================================================================
 * Migración de Tabla `usuarios_empresa` — Giro Restaurante / Cafetería
 * ============================================================================
 * Define el esquema de cuentas de usuario asociadas a cada empresa en la
 * conexión dedicada `giro_restaurante_cafeteria`:
 * - Método `up`: creación idempotente de `usuarios_empresa` con credenciales,
 *   rol empresarial, control de contraseña temporal, estado activo, índice
 *   por `empresa_id` y unicidad compuesta `['empresa_id', 'email']`.
 * - Método `down`: eliminación segura de la tabla si existe.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // ------------------------------------------------------------------------
    // Creación de la tabla `usuarios_empresa` en el esquema del giro
    // ------------------------------------------------------------------------

    /**
     * Ejecuta la migración creando `usuarios_empresa` si aún no existe.
     */
    public function up(): void
    {
        $schema = Schema::connection('giro_restaurante_cafeteria');

        if (! $schema->hasTable('usuarios_empresa')) {
            $schema->create('usuarios_empresa', function (Blueprint $table) {
                // Identificador y pertenencia a la empresa
                $table->id();
                $table->unsignedBigInteger('empresa_id')->index();

                // Datos de identidad y autenticación
                $table->string('name', 150);
                $table->string('email', 160);
                $table->string('password');

                // Rol, política de contraseña temporal y estado de acceso
                $table->string('rol_empresa', 40)->default('propietario')->index();
                $table->boolean('debe_cambiar_password')->default(false);
                $table->timestamp('password_temporal_generada_at')->nullable();
                $table->boolean('activo')->default(true);

                // Sesión persistente, marcas de tiempo y unicidad por empresa
                $table->rememberToken();
                $table->timestamps();
                $table->unique(['empresa_id', 'email']);
            });
        }
    }

    // ------------------------------------------------------------------------
    // Reversión de la migración
    // ------------------------------------------------------------------------

    /**
     * Revierte la migración eliminando la tabla `usuarios_empresa` si existe.
     */
    public function down(): void
    {
        Schema::connection('giro_restaurante_cafeteria')->dropIfExists('usuarios_empresa');
    }
};

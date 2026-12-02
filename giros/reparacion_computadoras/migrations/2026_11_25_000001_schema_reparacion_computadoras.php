<?php

/**
 * ============================================================================
 * Migración de Tablas Base del Giro de Reparación de Computadoras
 * ============================================================================
 * Crea y revierte de forma idempotente las tablas operativas principales en la
 * conexión `giro_reparacion_computadoras`:
 * - `usuarios_empresa`: cuentas de usuarios del taller por empresa, roles,
 *   políticas de contraseña temporal y estado activo.
 * - `equipos_taller`: registro de equipos ingresados al taller y accesorios
 *   recibidos.
 * - `ordenes_reparacion`: órdenes de servicio vinculadas a equipos, folios
 *   únicos por empresa, estados, diagnósticos y costos estimados.
 * - `transferencias_taller`: movimientos de insumos/refacciones entre
 *   sucursales con folio único por empresa.
 * - `promociones_combos_taller`: promociones, combos y vigencias para el
 *   taller.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // ------------------------------------------------------------------------
    // Creación idempotente de tablas en `giro_reparacion_computadoras` (up)
    // ------------------------------------------------------------------------

    /**
     * Ejecuta la migración creando las tablas base del giro de reparación de
     * computadoras si aún no existen en la conexión correspondiente.
     */
    public function up(): void
    {
        $schema = Schema::connection('giro_reparacion_computadoras');

        // 1. Usuarios operativos del taller por empresa
        if (! $schema->hasTable('usuarios_empresa')) {
            $schema->create('usuarios_empresa', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('empresa_id')->index();
                $table->string('name', 150);
                $table->string('email', 160);
                $table->string('password');
                $table->string('rol_empresa', 40)->default('propietario')->index();
                $table->boolean('debe_cambiar_password')->default(false);
                $table->timestamp('password_temporal_generada_at')->nullable();
                $table->boolean('activo')->default(true);
                $table->rememberToken();
                $table->timestamps();
                $table->unique(['empresa_id', 'email']);
            });
        }

        // 2. Equipos de cómputo registrados en el taller
        if (! $schema->hasTable('equipos_taller')) {
            $schema->create('equipos_taller', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('empresa_id')->index();
                $table->string('tipo_equipo', 80);
                $table->string('marca', 80)->nullable();
                $table->string('modelo', 100)->nullable();
                $table->string('numero_serie', 120)->nullable();
                $table->text('accesorios_recibidos')->nullable();
                $table->timestamps();
            });
        }

        // 3. Órdenes de reparación vinculadas a equipos
        if (! $schema->hasTable('ordenes_reparacion')) {
            $schema->create('ordenes_reparacion', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('empresa_id')->index();
                $table->unsignedBigInteger('equipo_id')->index();
                $table->string('folio', 50);
                $table->string('estado', 30)->default('recibido');
                $table->text('falla_reportada')->nullable();
                $table->text('diagnostico_tecnico')->nullable();
                $table->decimal('costo_estimado', 12, 2)->default(0);
                $table->timestamps();
                $table->unique(['empresa_id', 'folio']);
            });
        }

        // 4. Transferencias de refacciones o artículos entre sucursales
        if (! $schema->hasTable('transferencias_taller')) {
            $schema->create('transferencias_taller', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('empresa_id')->index();
                $table->string('folio', 50);
                $table->string('origen_sucursal', 120);
                $table->string('destino_sucursal', 120);
                $table->string('concepto', 180);
                $table->decimal('cantidad', 12, 3)->default(1);
                $table->string('estado', 30)->default('pendiente');
                $table->text('notas')->nullable();
                $table->timestamps();
                $table->unique(['empresa_id', 'folio']);
            });
        }

        // 5. Promociones y combos de servicios del taller
        if (! $schema->hasTable('promociones_combos_taller')) {
            $schema->create('promociones_combos_taller', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('empresa_id')->index();
                $table->string('nombre', 140);
                $table->text('descripcion')->nullable();
                $table->decimal('precio_combo', 12, 2)->default(0);
                $table->decimal('descuento_porcentaje', 5, 2)->default(0);
                $table->boolean('activa')->default(true);
                $table->date('vigencia_inicio')->nullable();
                $table->date('vigencia_fin')->nullable();
                $table->timestamps();
            });
        }
    }

    // ------------------------------------------------------------------------
    // Reversión de migración en `giro_reparacion_computadoras` (down)
    // ------------------------------------------------------------------------

    /**
     * Revierte la migración eliminando las tablas creadas en orden inverso
     * sobre la conexión `giro_reparacion_computadoras`.
     */
    public function down(): void
    {
        $schema = Schema::connection('giro_reparacion_computadoras');
        $schema->dropIfExists('promociones_combos_taller');
        $schema->dropIfExists('transferencias_taller');
        $schema->dropIfExists('ordenes_reparacion');
        $schema->dropIfExists('equipos_taller');
        $schema->dropIfExists('usuarios_empresa');
    }
};

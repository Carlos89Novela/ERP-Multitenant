<?php

/**
 * ============================================================================
 * Migración de Columnas Operativas de Órdenes — Giro Reparación de Computadoras
 * ============================================================================
 * Verifica y agrega de forma idempotente en la conexión `taller_rep_db`
 * (`erp_reparacion_computadoras`) las columnas requeridas por el portal de
 * clientes y el tablero de órdenes para operar 100 % en base de datos.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const CONEXION = 'taller_rep_db';

    private function resolverTabla(): ?string
    {
        $schema = Schema::connection(self::CONEXION);
        foreach (['ordenes_reparacion', 'ordenes_taller', 'orden_servicios', 'ordenes'] as $tabla) {
            if ($schema->hasTable($tabla)) {
                return $tabla;
            }
        }

        return null;
    }

    public function up(): void
    {
        config(['database.connections.' . self::CONEXION . '.database' => 'erp_reparacion_computadoras']);
        $schema = Schema::connection(self::CONEXION);
        $tabla = $this->resolverTabla();

        if (! $tabla) {
            return;
        }

        $definiciones = [
            'empresa_id' => fn (Blueprint $t) => $t->unsignedBigInteger('empresa_id')->nullable()->index(),
            'cliente_id' => fn (Blueprint $t) => $t->unsignedBigInteger('cliente_id')->nullable()->index(),
            'cliente_nombre' => fn (Blueprint $t) => $t->string('cliente_nombre', 150)->nullable(),
            'cliente_correo' => fn (Blueprint $t) => $t->string('cliente_correo', 160)->nullable()->index(),
            'equipo_cliente_id' => fn (Blueprint $t) => $t->unsignedBigInteger('equipo_cliente_id')->nullable()->index(),
            'equipo' => fn (Blueprint $t) => $t->string('equipo', 180)->nullable(),
            'tipo_equipo' => fn (Blueprint $t) => $t->string('tipo_equipo', 70)->nullable(),
            'serie' => fn (Blueprint $t) => $t->string('serie', 100)->nullable()->index(),
            'servicio' => fn (Blueprint $t) => $t->string('servicio', 180)->nullable(),
            'falla' => fn (Blueprint $t) => $t->text('falla')->nullable(),
            'estado' => fn (Blueprint $t) => $t->string('estado', 60)->default('Recepción')->index(),
            'asignado_a_id' => fn (Blueprint $t) => $t->unsignedBigInteger('asignado_a_id')->nullable()->index(),
            'asignado_a_nombre' => fn (Blueprint $t) => $t->string('asignado_a_nombre', 150)->nullable(),
            'asignado_a_rol' => fn (Blueprint $t) => $t->string('asignado_a_rol', 60)->nullable(),
            'diagnostico' => fn (Blueprint $t) => $t->text('diagnostico')->nullable(),
            'costo_estimado' => fn (Blueprint $t) => $t->decimal('costo_estimado', 12, 2)->nullable(),
            'costo_final' => fn (Blueprint $t) => $t->decimal('costo_final', 12, 2)->nullable(),
            'fecha_entrega' => fn (Blueprint $t) => $t->string('fecha_entrega', 40)->nullable(),
            'estado_revision_cotizacion' => fn (Blueprint $t) => $t->string('estado_revision_cotizacion', 60)->default('Sin solicitar'),
            'observacion_revision_cotizacion' => fn (Blueprint $t) => $t->text('observacion_revision_cotizacion')->nullable(),
            'autorizacion' => fn (Blueprint $t) => $t->string('autorizacion', 40)->default('Pendiente'),
            'fecha_autorizacion' => fn (Blueprint $t) => $t->string('fecha_autorizacion', 40)->nullable(),
            'cotizacion_resumen' => fn (Blueprint $t) => $t->text('cotizacion_resumen')->nullable(),
            'servicios_sugeridos' => fn (Blueprint $t) => $t->longText('servicios_sugeridos')->nullable(),
            'motivos_servicios_sugeridos' => fn (Blueprint $t) => $t->longText('motivos_servicios_sugeridos')->nullable(),
            'cotizacion_items' => fn (Blueprint $t) => $t->longText('cotizacion_items')->nullable(),
            'articulos_sugeridos' => fn (Blueprint $t) => $t->longText('articulos_sugeridos')->nullable(),
            'cotizacion_opciones_inventario' => fn (Blueprint $t) => $t->longText('cotizacion_opciones_inventario')->nullable(),
            'partes_consumidas' => fn (Blueprint $t) => $t->longText('partes_consumidas')->nullable(),
            'bitacora_orden' => fn (Blueprint $t) => $t->longText('bitacora_orden')->nullable(),
            'bitacora_equipo' => fn (Blueprint $t) => $t->longText('bitacora_equipo')->nullable(),
            'historial' => fn (Blueprint $t) => $t->longText('historial')->nullable(),
            'actualizado_en' => fn (Blueprint $t) => $t->string('actualizado_en', 40)->nullable(),
        ];

        foreach ($definiciones as $columna => $agregar) {
            if (! $schema->hasColumn($tabla, $columna)) {
                $schema->table($tabla, function (Blueprint $table) use ($agregar) {
                    $agregar($table);
                });
            }
        }
    }

    public function down(): void
    {
        // Conserva columnas operativas para no perder datos en producción
    }
};

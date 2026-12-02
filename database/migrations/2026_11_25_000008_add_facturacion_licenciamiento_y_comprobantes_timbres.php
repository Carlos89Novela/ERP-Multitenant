<?php

/**
 * ============================================================================
 * Migración de Comprobantes en Lotes, Licenciamiento y Facturación — ERP Multitenant
 * ============================================================================
 * Amplía de forma idempotente el esquema de timbres y empresas, y crea la tabla
 * de facturación hacia clientes:
 * - `bolsa_timbres_lotes`: rutas de comprobantes `xml_path` y `pdf_path`.
 * - `empresas`: parámetros de licencia (`plazo_meses`, `monto_renta`,
 *   `fecha_vencimiento_licencia`, `dias_gracia_licencia`, `estado_licencia`).
 * - `facturas_clientes`: facturación de renta, paquetes de timbres o mixta,
 *   importes, estatus, fechas, archivos CFDI y notas por empresa.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // ------------------------------------------------------------------------
    // Aplicación de cambios y creación de tablas (up)
    // ------------------------------------------------------------------------

    /**
     * Ejecuta las modificaciones en `bolsa_timbres_lotes` y `empresas`, y crea
     * la tabla `facturas_clientes` si aún no existe.
     */
    public function up(): void
    {
        // Archivos XML y PDF de respaldo en lotes de compra de timbres
        if (Schema::hasTable('bolsa_timbres_lotes')) {
            Schema::table('bolsa_timbres_lotes', function (Blueprint $table) {
                if (! Schema::hasColumn('bolsa_timbres_lotes', 'xml_path')) {
                    $table->string('xml_path', 255)->nullable()->after('costo_unitario');
                }
                if (! Schema::hasColumn('bolsa_timbres_lotes', 'pdf_path')) {
                    $table->string('pdf_path', 255)->nullable()->after('xml_path');
                }
            });
        }

        // Configuración de plazo, renta, vencimiento, gracia y estado de licencia por empresa
        if (Schema::hasTable('empresas')) {
            Schema::table('empresas', function (Blueprint $table) {
                if (! Schema::hasColumn('empresas', 'plazo_meses')) {
                    $table->unsignedTinyInteger('plazo_meses')->default(1)->after('giro_bloqueado'); // 1, 3, 6, 9, 12
                }
                if (! Schema::hasColumn('empresas', 'monto_renta')) {
                    $table->decimal('monto_renta', 12, 2)->default(0)->after('plazo_meses');
                }
                if (! Schema::hasColumn('empresas', 'fecha_vencimiento_licencia')) {
                    $table->date('fecha_vencimiento_licencia')->nullable()->after('monto_renta');
                }
                if (! Schema::hasColumn('empresas', 'dias_gracia_licencia')) {
                    $table->unsignedSmallInteger('dias_gracia_licencia')->default(30)->after('fecha_vencimiento_licencia');
                }
                if (! Schema::hasColumn('empresas', 'estado_licencia')) {
                    $table->string('estado_licencia', 30)->default('activa')->after('dias_gracia_licencia'); // activa | gracia | suspendida_morosidad
                }
            });
        }

        // Facturas emitidas a empresas clientes por renta, timbres o concepto mixto
        if (! Schema::hasTable('facturas_clientes')) {
            Schema::create('facturas_clientes', function (Blueprint $table) {
                $table->id();

                // Vinculación con empresa y folio fiscal/interno único
                $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
                $table->string('folio', 60)->unique();

                // Concepto, vigencia y timbres incluidos
                $table->string('concepto_tipo', 30); // renta_plataforma | paquete_timbres | mixto
                $table->unsignedTinyInteger('plazo_meses')->nullable(); // 1, 3, 6, 9, 12 cuando aplica
                $table->unsignedInteger('timbres_incluidos')->default(0);

                // Desglose económico, estado y fechas clave
                $table->decimal('subtotal', 12, 2);
                $table->decimal('iva', 12, 2)->default(0);
                $table->decimal('total', 12, 2);
                $table->string('estatus', 25)->default('pendiente'); // pendiente | pagada | vencida | cancelada
                $table->date('fecha_emision');
                $table->date('fecha_vencimiento')->nullable();
                $table->timestamp('pagada_at')->nullable();

                // Comprobantes XML/PDF y observaciones adicionales
                $table->string('xml_path', 255)->nullable();
                $table->string('pdf_path', 255)->nullable();
                $table->text('notas')->nullable();
                $table->timestamps();
            });
        }
    }

    // ------------------------------------------------------------------------
    // Reversión de cambios y eliminación de tablas (down)
    // ------------------------------------------------------------------------

    /**
     * Revierte los cambios eliminando `facturas_clientes` y retirando las
     * columnas agregadas en `empresas` y `bolsa_timbres_lotes`.
     */
    public function down(): void
    {
        Schema::dropIfExists('facturas_clientes');

        if (Schema::hasTable('empresas')) {
            Schema::table('empresas', function (Blueprint $table) {
                foreach (['estado_licencia', 'dias_gracia_licencia', 'fecha_vencimiento_licencia', 'monto_renta', 'plazo_meses'] as $col) {
                    if (Schema::hasColumn('empresas', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('bolsa_timbres_lotes')) {
            Schema::table('bolsa_timbres_lotes', function (Blueprint $table) {
                foreach (['pdf_path', 'xml_path'] as $col) {
                    if (Schema::hasColumn('bolsa_timbres_lotes', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};

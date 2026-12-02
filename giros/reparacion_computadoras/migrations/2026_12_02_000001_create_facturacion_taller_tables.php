<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    private const CONEXION = 'taller_rep_db';

    private function asegurarConexion(): void
    {
        $dbCfg = config('database.connections.mysql', []);
        $dbCfg['database'] = 'erp_reparacion_computadoras';
        config(['database.connections.' . self::CONEXION => $dbCfg]);
        DB::purge(self::CONEXION);
    }

    public function up(): void
    {
        $this->asegurarConexion();
        $schema = Schema::connection(self::CONEXION);
        $conn = DB::connection(self::CONEXION);

        if ($schema->hasTable('ventas_pos_taller')) {
            if (! $schema->hasColumn('ventas_pos_taller', 'token_autofactura')) {
                $schema->table('ventas_pos_taller', function (Blueprint $table) {
                    $table->string('token_autofactura', 64)->nullable()->unique()->after('folio');
                });
            }

            if (! $schema->hasColumn('ventas_pos_taller', 'factura_id')) {
                $schema->table('ventas_pos_taller', function (Blueprint $table) {
                    $table->unsignedBigInteger('factura_id')->nullable()->index()->after('requiere_factura');
                });
            }

            // Generar token_autofactura para ventas existentes sin token
            $ventasSinToken = $conn->table('ventas_pos_taller')
                ->whereNull('token_autofactura')
                ->orWhere('token_autofactura', '')
                ->get(['id']);

            foreach ($ventasSinToken as $v) {
                $conn->table('ventas_pos_taller')
                    ->where('id', $v->id)
                    ->update(['token_autofactura' => Str::random(40)]);
            }
        }

        if (! $schema->hasTable('facturas_taller')) {
            $schema->create('facturas_taller', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('empresa_id')->index();
                $table->unsignedBigInteger('sucursal_id')->nullable()->index();
                $table->unsignedBigInteger('venta_pos_id')->nullable()->index();
                $table->string('folio_factura', 45)->unique();
                $table->string('folio_venta', 45)->index();
                $table->string('orden_folio', 45)->nullable()->index();
                $table->string('token_autofactura', 64)->nullable()->index();
                $table->string('canal', 20)->default('pos')->index(); // pos | portal | qr
                $table->string('rfc', 13)->index();
                $table->string('razon_social', 220);
                $table->string('codigo_postal', 10);
                $table->string('regimen_fiscal', 10)->default('616');
                $table->string('uso_cfdi', 10)->default('G03');
                $table->string('correo', 160)->nullable();
                $table->string('metodo_pago_sat', 10)->default('PUE');
                $table->string('forma_pago_sat', 10)->default('01');
                $table->decimal('subtotal', 12, 2)->default(0);
                $table->decimal('iva', 12, 2)->default(0);
                $table->decimal('total', 12, 2)->default(0);
                $table->string('uuid_fiscal', 64)->unique();
                $table->string('estado', 25)->default('emitida')->index(); // emitida | cancelada
                $table->text('conceptos_json')->nullable();
                $table->text('observaciones')->nullable();
                $table->timestamp('emitida_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        $this->asegurarConexion();
        $schema = Schema::connection(self::CONEXION);
        $schema->dropIfExists('facturas_taller');
    }
};
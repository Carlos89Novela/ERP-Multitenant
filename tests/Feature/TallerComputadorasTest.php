<?php

namespace Tests\Feature;

use Giros\ReparacionComputadoras\Controllers\FacturacionTallerController;
use Giros\ReparacionComputadoras\Controllers\ReportesTallerController;
use Giros\ReparacionComputadoras\Controllers\TurnosCajaTallerController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use ReflectionClass;
use Tests\TestCase;

class TallerComputadorasTest extends TestCase
{
protected function setUp(): void
{
    parent::setUp();

    Config::set('database.connections.taller_rep_runtime', [
        'driver' => 'sqlite',
        'database' => ':memory:',
        'prefix' => '',
        'foreign_key_constraints' => false,
    ]);
    DB::purge('taller_rep_runtime');

    $schema = Schema::connection('taller_rep_runtime');

    $schema->create('turnos_caja_taller', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('empresa_id')->default(1);
        $table->unsignedBigInteger('sucursal_id')->nullable();
        $table->unsignedBigInteger('almacen_id')->nullable();
        $table->string('folio_turno', 60)->nullable();
        $table->string('nombre_turno', 80)->nullable();
        $table->string('estado', 40)->default('abierto');
        $table->unsignedBigInteger('usuario_apertura_id')->nullable();
        $table->string('usuario_apertura_nombre', 120)->nullable();
        $table->string('usuario_cierre_nombre', 120)->nullable();
        $table->decimal('fondo_inicial', 12, 2)->default(0);
        $table->decimal('efectivo_esperado_cierre', 12, 2)->nullable();
        $table->decimal('efectivo_contado_cierre', 12, 2)->nullable();
        $table->decimal('diferencia_cierre', 12, 2)->nullable();
        $table->text('observaciones_cierre')->nullable();
        $table->dateTime('abierto_at')->nullable();
        $table->dateTime('vence_at')->nullable();
        $table->dateTime('cerrado_at')->nullable();
        $table->timestamps();
    });

    $schema->create('cortes_caja_taller', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('empresa_id')->default(1);
        $table->unsignedBigInteger('sucursal_id')->nullable();
        $table->unsignedBigInteger('almacen_id')->nullable();
        $table->unsignedBigInteger('turno_caja_id')->nullable();
        $table->unsignedBigInteger('usuario_id')->nullable();
        $table->string('usuario_nombre', 120)->nullable();
        $table->string('tipo_corte', 10)->default('Z');
        $table->string('folio_corte', 60)->nullable();
        $table->dateTime('emitido_at')->nullable();
        $table->decimal('fondo_inicial', 12, 2)->default(0);
        $table->decimal('ventas_efectivo', 12, 2)->default(0);
        $table->decimal('ventas_tarjeta', 12, 2)->default(0);
        $table->decimal('ventas_transferencia', 12, 2)->default(0);
        $table->decimal('ventas_otros', 12, 2)->default(0);
        $table->decimal('total_bruto', 12, 2)->default(0);
        $table->decimal('total_descuentos_promociones', 12, 2)->default(0);
        $table->decimal('total_neto_vendido', 12, 2)->default(0);
        $table->integer('total_ventas_count')->default(0);
        $table->integer('ventas_con_descuento_count')->default(0);
        $table->text('desglose_categorias_json')->nullable();
        $table->decimal('efectivo_esperado', 12, 2)->default(0);
        $table->decimal('efectivo_contado', 12, 2)->default(0);
        $table->decimal('diferencia', 12, 2)->default(0);
        $table->text('denominaciones_json')->nullable();
        $table->text('observaciones')->nullable();
        $table->timestamps();
    });

    $schema->create('ventas_pos_taller', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('empresa_id')->default(1);
        $table->unsignedBigInteger('sucursal_id')->nullable();
        $table->unsignedBigInteger('almacen_id')->nullable();
        $table->unsignedBigInteger('turno_caja_id')->nullable();
        $table->string('folio', 60)->nullable();
        $table->string('estado', 40)->default('completada');
        $table->string('metodo_pago', 40)->default('efectivo');
        $table->decimal('total', 12, 2)->default(0);
        $table->decimal('descuento', 12, 2)->default(0);
        $table->dateTime('vendido_at')->nullable();
        $table->timestamps();
    });

    foreach ([
        'giros/reparacion_computadoras/controllers/TurnosCajaTallerController.php',
        'giros/reparacion_computadoras/controllers/ReportesTallerController.php',
        'giros/reparacion_computadoras/controllers/FacturacionTallerController.php',
    ] as $archivo) {
        $full = base_path($archivo);
        if (file_exists($full)) {
            require_once $full;
        }
    }
}

public function test_cierre_automatico_de_turnos_marca_vencidos_y_lista_pendientes(): void
{
    $db = TurnosCajaTallerController::dbTaller();
    $hace17Horas = now()->subHours(17);

    $turnoId = $db->table('turnos_caja_taller')->insertGetId([
        'empresa_id' => 999001,
        'sucursal_id' => 1,
        'almacen_id' => 1,
        'folio_turno' => 'TRN-TEST-' . uniqid(),
        'nombre_turno' => 'Turno Prueba',
        'estado' => 'abierto',
        'usuario_apertura_id' => 1,
        'usuario_apertura_nombre' => 'Cajero Prueba',
        'fondo_inicial' => 500.00,
        'abierto_at' => $hace17Horas,
        'vence_at' => $hace17Horas->copy()->addHours(12),
        'created_at' => $hace17Horas,
        'updated_at' => $hace17Horas,
    ]);

    TurnosCajaTallerController::cerrarTurnosVencidosEnAutomatico(999001, 1);

    $turnoActualizado = $db->table('turnos_caja_taller')->where('id', $turnoId)->first();
    $this->assertNotNull($turnoActualizado);
    $this->assertSame('cerrado_sin_conteo', $turnoActualizado->estado);

    $pendientes = TurnosCajaTallerController::turnosPendientesConteo(999001, 1);
    $this->assertTrue($pendientes->pluck('id')->contains($turnoId));
}

public function test_comando_artisan_cerrar_turnos_vencidos_ejecuta_sin_error(): void
{
    $exitCode = Artisan::call('taller:cerrar-turnos-vencidos', ['--empresa' => '999001']);
    $this->assertSame(0, $exitCode);
}

public function test_alcance_de_sucursal_aisla_usuarios_asignados_frente_a_propietario_global(): void
{
    $ref = new ReflectionClass(ReportesTallerController::class);
    $method = $ref->getMethod('resolverAlcanceSucursal');
    $method->setAccessible(true);

    $usuarioSucursal = new class {
        public int $empresa_id = 1;
        public int $sucursal_id = 7;

        public function esPropietarioGlobal(): bool
        {
            return false;
        }

        public function sucursalAsignadaId(): ?int
        {
            return 7;
        }
    };

    $usuarioGlobal = new class {
        public int $empresa_id = 1;
        public int $sucursal_id = 1;

        public function esPropietarioGlobal(): bool
        {
            return true;
        }
    };

    $this->assertSame(7, $method->invoke(null, $usuarioSucursal));
    $this->assertNull($method->invoke(null, $usuarioGlobal));
}

public function test_facturacion_global_diaria_y_nota_credito_existen(): void
{
    $this->assertTrue(method_exists(FacturacionTallerController::class, 'emitirFacturaGlobalDiaria'));
    $this->assertTrue(method_exists(FacturacionTallerController::class, 'emitirNotaCreditoPorDevolucion'));
}
}
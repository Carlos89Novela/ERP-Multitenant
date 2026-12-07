<?php

/*
 * ============================================================================
 * Comandos de Consola (Artisan)
 * ============================================================================
 * Archivo encargado de registrar comandos CLI personalizados de la aplicación
 * o definir cierres de comandos ejecutables mediante `php artisan`.
 */

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\Console\Input\ArrayInput;

// ----------------------------------------------------------------------------
// Comandos informativos y de utilidad
// ----------------------------------------------------------------------------

/*
 * Imprime en consola una cita inspiradora generada por Laravel.
 * Uso: `php artisan inspire`
 */
Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// ----------------------------------------------------------------------------
// Comandos del módulo / proyecto (migración JSON a base de datos)
// ----------------------------------------------------------------------------

/*
 * Importa clientes, equipos y órdenes desde archivos JSON del giro hacia la
 * base de datos `erp_reparacion_computadoras`.
 * Uso: `php artisan taller:importar-json-bd [--empresa=ID]`
 */
Artisan::command('taller:importar-json-bd {--empresa=}', function (?string $empresa = null) {
    $baseDir = base_path('giros/reparacion_computadoras');

    foreach (['ClienteTaller.php', 'EquipoClienteTaller.php'] as $modeloFile) {
        foreach (['models', 'Models'] as $carpeta) {
            $rutaModelo = "{$baseDir}/{$carpeta}/{$modeloFile}";
            if (file_exists($rutaModelo)) {
                require_once $rutaModelo;
                break;
            }
        }
    }

    foreach (['commands', 'Commands'] as $carpetaComando) {
        $rutaComando = "{$baseDir}/{$carpetaComando}/ImportarJsonTallerABdCommand.php";
        if (file_exists($rutaComando)) {
            require_once $rutaComando;
            break;
        }
    }

    $claseComando = \Giros\ReparacionComputadoras\Commands\ImportarJsonTallerABdCommand::class;
    if (! class_exists($claseComando)) {
        $this->error('No se encontró la clase ImportarJsonTallerABdCommand.');

        return 1;
    }

    $instancia = new class extends \Giros\ReparacionComputadoras\Commands\ImportarJsonTallerABdCommand {
        public ?string $empresaOverride = null;

        public function option($key = null)
        {
            if ($key === 'empresa') {
                return $this->empresaOverride;
            }

            return parent::option($key);
        }
    };

    $instancia->empresaOverride = $empresa;
    $instancia->setLaravel($this->getLaravel());
    $instancia->setOutput($this->output);
    $instancia->setInput($this->input);

    return $instancia->handle();
})->purpose('Importa clientes, equipos y órdenes desde JSON hacia la base de datos del giro');

\Illuminate\Support\Facades\Artisan::command('taller:facturar-publico-general', function () {
    $n = \Giros\ReparacionComputadoras\Controllers\FacturacionTallerController::facturarPendientesPublicoGeneralTresDias();
    $this->info("Facturas emitidas al Público en General (ventas >= 3 días): {$n}");
})->purpose('Factura automáticamente al Público en General las ventas del taller no facturadas tras 3 días.');

\Illuminate\Support\Facades\Schedule::command('taller:facturar-publico-general')->dailyAt('23:55');

\Illuminate\Support\Facades\Artisan::command('taller:cerrar-turnos-vencidos {--empresa=} {--almacen=}', function (?string $empresa = null, ?string $almacen = null) {
    require_once base_path('giros/reparacion_computadoras/controllers/TurnosCajaTallerController.php');

    $almacenId = ($almacen !== null && $almacen !== '') ? (int) $almacen : null;

    if ($empresa !== null && $empresa !== '') {
        \Giros\ReparacionComputadoras\Controllers\TurnosCajaTallerController::cerrarTurnosVencidosEnAutomatico(
            (int) $empresa,
            $almacenId
        );
        $this->info("Revisión de turnos vencidos completada para empresa {$empresa}.");
        return 0;
    }

    $empresasIds = [];
    try {
        $schema = \Illuminate\Support\Facades\Schema::connection('taller_rep_runtime');
        if ($schema->hasTable('turnos_caja_taller')) {
            $empresasIds = \Giros\ReparacionComputadoras\Controllers\TurnosCajaTallerController::dbTaller()
                ->table('turnos_caja_taller')
                ->where('estado', 'abierto')
                ->distinct()
                ->pluck('empresa_id')
                ->map(fn ($id) => (int) $id)
                ->filter(fn ($id) => $id > 0)
                ->values()
                ->all();
        }
    } catch (\Throwable) {
        $empresasIds = [];
    }

    if (empty($empresasIds)) {
        $empresasIds = [1];
    }

    foreach ($empresasIds as $empId) {
        \Giros\ReparacionComputadoras\Controllers\TurnosCajaTallerController::cerrarTurnosVencidosEnAutomatico(
            $empId,
            $almacenId
        );
    }

    $this->info('Revisión de turnos vencidos completada para empresas: ' . implode(', ', $empresasIds));
    return 0;
})->purpose('Cierra automáticamente los turnos de caja vencidos sin conteo y genera su corte Z.');

\Illuminate\Support\Facades\Schedule::command('taller:cerrar-turnos-vencidos')
    ->everyFifteenMinutes()
    ->withoutOverlapping();

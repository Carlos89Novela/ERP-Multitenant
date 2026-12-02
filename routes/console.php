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

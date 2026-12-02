<?php

/**
 * ============================================================================
 * Punto de Entrada HTTP de la Aplicación (public/index.php) — ERP Multitenant
 * ============================================================================
 * Recibe todas las peticiones web dirigidas al servidor y orquesta el
 * arranque de Laravel hasta devolver la respuesta HTTP:
 * - Marca de tiempo inicial (`LARAVEL_START`) para métricas de rendimiento.
 * - Verificación de modo de mantenimiento mediante `maintenance.php`.
 * - Carga del autoloader de Composer (`vendor/autoload.php`).
 * - Inicialización de la instancia de aplicación (`bootstrap/app.php`) y
 *   procesamiento de la petición entrante (`handleRequest`).
 */

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

// ----------------------------------------------------------------------------
// Marca de inicio para medición de tiempos de ejecución
// ----------------------------------------------------------------------------

define('LARAVEL_START', microtime(true));

// ----------------------------------------------------------------------------
// Verificación de modo de mantenimiento
// ----------------------------------------------------------------------------

// Detener la ejecución normal y mostrar vista de mantenimiento si existe el archivo
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// ----------------------------------------------------------------------------
// Carga del autoloader de Composer e inicialización de Laravel
// ----------------------------------------------------------------------------

// Registrar el autocargador de dependencias de Composer
require __DIR__.'/../vendor/autoload.php';

// Instanciar la aplicación y despachar la petición HTTP actual
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());

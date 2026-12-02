<?php

/**
 * ============================================================================
 * Bootstrap de la Aplicación (bootstrap/app.php) — ERP Multitenant
 * ============================================================================
 * Configura la instancia base de Laravel mediante `Application::configure`:
 * - Registro de rutas web, comandos de consola, endpoint de salud (`/up`) y
 *   archivos de rutas por giro comercial (`giros/.../routes/web.php`).
 * - Alias de middleware, anexos al grupo `web` y prioridad de ejecución para
 *   configurar dinámicamente la conexión de base de datos del giro en sesión.
 * - Configuración centralizada del manejo de excepciones.
 */

use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

// ----------------------------------------------------------------------------
// Configuración principal de la aplicación
// ----------------------------------------------------------------------------

return Application::configure(basePath: dirname(__DIR__))
    // ------------------------------------------------------------------------
    // 1. Enrutamiento web, consola, healthcheck y rutas por giro
    // ------------------------------------------------------------------------
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // Cargar rutas específicas de cada giro comercial registrado
            foreach (glob(base_path('giros/*/routes/web.php')) as $giroRouteFile) {
                require $giroRouteFile;
            }
        },
    )

    // ------------------------------------------------------------------------
    // 2. Middlewares, alias y prioridad de conexión por giro
    // ------------------------------------------------------------------------
    ->withMiddleware(function (Middleware $middleware) {
        // Alias para restringir el acceso a la consola de plataforma
        $middleware->alias([
            'operador.plataforma' => \App\Http\Middleware\AsegurarOperadorPlataforma::class,
        ]);

        // Hidratar la conexión de giro de sesión en las peticiones web
        $middleware->web(append: [
            \App\Http\Middleware\ConfigurarConexionGiroSesion::class,
        ]);

        // Ejecutar antes de la autenticación para tener lista la conexión del giro activo
        $middleware->prependToPriorityList(
            AuthenticatesRequests::class,
            \App\Http\Middleware\ConfigurarConexionGiroSesion::class
        );
    })

    // ------------------------------------------------------------------------
    // 3. Manejo de excepciones
    // ------------------------------------------------------------------------
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();

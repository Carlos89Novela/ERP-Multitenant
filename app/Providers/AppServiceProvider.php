<?php

/**
 * ============================================================================
 * Proveedor de Servicios Principal (AppServiceProvider) — ERP Multitenant
 * ============================================================================
 * Configura el registro y arranque de la aplicación: carga `UsuarioGiro`,
 * incluye controladores y rutas web de cada giro comercial (`giros/*`),
 * aplica dinámicamente la conexión de giro desde la sesión al resolver
 * servicios en el contenedor y define la redirección de autenticación
 * según el slug de empresa activo.
 */

namespace App\Providers;

use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    // ------------------------------------------------------------------------
    // Resolución dinámica de conexión de giro por sesión
    // ------------------------------------------------------------------------

    /**
     * Si existe una conexión de giro activa en sesión y está definida en la
     * configuración de bases de datos, la asigna a `usuario_giro_runtime`
     * y purga la conexión previa para refrescarla.
     */
    public static function aplicarConexionGiroDesdeSesion(): void
    {
        if (session()->has('giro_conexion_activa')) {
            $connActiva = (string) session('giro_conexion_activa');

            if ($connActiva !== '' && config()->has("database.connections.{$connActiva}")) {
                Config::set('database.connections.usuario_giro_runtime', config("database.connections.{$connActiva}"));
                DB::purge('usuario_giro_runtime');
            }
        }
    }

    // ------------------------------------------------------------------------
    // Registro y arranque de la aplicación
    // ------------------------------------------------------------------------

    /**
     * Registra dependencias iniciales en el contenedor de servicios, cargando
     * explícitamente el modelo `UsuarioGiro` si existe.
     */
    public function register(): void
    {
        if (file_exists(app_path('Models/UsuarioGiro.php'))) {
            require_once app_path('Models/UsuarioGiro.php');
        }
    }

    /**
     * Inicializa controladores y rutas por giro, sincroniza la conexión de
     * giro en resoluciones del contenedor y configura la redirección hacia el
     * inicio de sesión correspondiente cuando un usuario no está autenticado.
     */
    public function boot(): void
    {
        // Cargar controladores específicos de cada giro comercial
        foreach (glob(base_path('giros/*/controllers/*.php')) as $controllerFile) {
            require_once $controllerFile;
        }

        // Registrar rutas web específicas de cada giro comercial
        foreach (glob(base_path('giros/*/routes/web.php')) as $giroRouteFile) {
            require_once $giroRouteFile;
        }

        // Aplicar conexión de giro en cada resolución del contenedor para que Auth::guard('empresa') la tenga lista
        $this->app->resolving(function ($object) {
            static::aplicarConexionGiroDesdeSesion();
        });

        // Redirigir al login de empresa si hay slug en sesión o al login general en caso contrario
        Authenticate::redirectUsing(function ($request) {
            $slugSesion = (string) session('empresa_slug_activa', '');
            if ($slugSesion !== '') {
                return route('empresa.login', ['slug' => $slugSesion]);
            }

            return route('login');
        });
    }
}

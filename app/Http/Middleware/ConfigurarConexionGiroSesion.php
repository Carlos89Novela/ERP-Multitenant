<?php

/**
 * ============================================================================
 * Middleware ConfigurarConexionGiroSesion — ERP Multitenant
 * ============================================================================
 * Restaura en cada petición HTTP la conexión dinámica `usuario_giro_runtime`
 * a partir del nombre de conexión almacenado en la sesión del usuario
 * (`giro_conexion_activa`), asegurando que las consultas posteriores usen
 * la base de datos correspondiente al giro activo.
 */

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class ConfigurarConexionGiroSesion
{
    // ------------------------------------------------------------------------
    // Hidratación dinámica de conexión por giro desde la sesión
    // ------------------------------------------------------------------------

    /**
     * Verifica si la sesión contiene una conexión de giro activa y válida,
     * reconfigura `usuario_giro_runtime` y purga la conexión previa para
     * forzar que se abra con los parámetros actualizados.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->hasSession() && $request->session()->has('giro_conexion_activa')) {
            $connActiva = (string) $request->session()->get('giro_conexion_activa');

            // Validar que el nombre de conexión exista en la configuración antes de aplicarlo
            if ($connActiva !== '' && config()->has("database.connections.{$connActiva}")) {
                Config::set('database.connections.usuario_giro_runtime', config("database.connections.{$connActiva}"));
                DB::purge('usuario_giro_runtime');
            }
        }

        return $next($request);
    }
}

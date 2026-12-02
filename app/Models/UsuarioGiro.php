<?php

/**
 * ============================================================================
 * Modelo UsuarioGiro — ERP Multitenant
 * ============================================================================
 * Modelo autenticable para usuarios operativos de empresa (`usuarios_empresa`),
 * resuelto dinámicamente sobre la conexión `usuario_giro_runtime` a partir de
 * la conexión de giro activa en sesión o el mapeo por giro comercial.
 */

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

class UsuarioGiro extends Authenticatable
{
    // ------------------------------------------------------------------------
    // Configuración de conexión dinámica, tabla, asignación masiva y casts
    // ------------------------------------------------------------------------

    /**
     * Conexión runtime utilizada para consultar la base de datos del giro activo.
     *
     * @var string
     */
    protected $connection = 'usuario_giro_runtime';

    /**
     * Tabla de usuarios dentro de la base de datos de cada giro.
     *
     * @var string
     */
    protected $table = 'usuarios_empresa';

    /**
     * Atributos permitidos para asignación masiva.
     *
     * @var list<string>
     */
    protected $fillable = [
        'empresa_id',
        'name',
        'email',
        'password',
        'rol_empresa',
        'debe_cambiar_password',
        'password_temporal_generada_at',
        'activo',
    ];

    /**
     * Atributos sensibles ocultos en serializaciones del modelo.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Conversión de tipos para banderas de estado y contraseña hasheada.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'debe_cambiar_password' => 'boolean',
            'password' => 'hashed',
        ];
    }

    // ------------------------------------------------------------------------
    // Resolución dinámica de conexión por sesión y giro comercial
    // ------------------------------------------------------------------------

    /**
     * Sincroniza la conexión `usuario_giro_runtime` con la conexión activa en
     * sesión (si difiere en base de datos) y devuelve el nombre de conexión.
     */
    public function getConnectionName()
    {
        if (function_exists('session') && session()->isStarted() && session()->has('giro_conexion_activa')) {
            $connActiva = (string) session('giro_conexion_activa');

            if ($connActiva !== '' && config()->has("database.connections.{$connActiva}")) {
                // Reconfigurar y purgar solo si la base de datos destino cambió
                if (config('database.connections.usuario_giro_runtime.database') !== config("database.connections.{$connActiva}.database")) {
                    Config::set('database.connections.usuario_giro_runtime', config("database.connections.{$connActiva}"));
                    DB::purge('usuario_giro_runtime');
                }
            }
        }

        return 'usuario_giro_runtime';
    }

    /**
     * Mapea un identificador de giro comercial hacia el nombre de conexión de
     * base de datos correspondiente en `config/database.php`.
     */
    public static function conexionPorGiro(string $giro): string
    {
        return match ($giro) {
            'reparacion_computadoras' => 'giro_reparacion_computadoras',
            'restaurante_cafeteria' => 'giro_restaurante_cafeteria',
            'abarrotes' => 'giro_abarrotes',
            'ferreteria' => 'giro_ferreteria',
            'reparacion_celulares' => 'giro_reparacion_celulares',
            default => 'mysql',
        };
    }
}

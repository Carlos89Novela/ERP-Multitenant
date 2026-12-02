<?php

/**
 * ============================================================================
 * Modelo de Usuario del Taller de Computadoras
 * (UsuarioTaller) — ERP Multitenant
 * ============================================================================
 * Representa a un usuario operativo o administrativo vinculado a una empresa
 * en el giro de reparación de computadoras:
 * - Conexión `giro_reparacion_computadoras`, tabla `usuarios_empresa`,
 *   asignación masiva (`$fillable`), atributos ocultos (`$hidden`) y
 *   casts booleanos.
 * - Verificación de alcance global de propietario (`esPropietarioGlobal`).
 * - Resolución de sucursal asignada (`sucursalAsignadaId`), con respaldo a la
 *   sucursal matriz en `taller_rep_db` cuando no es propietario global.
 */

namespace Giros\ReparacionComputadoras\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UsuarioTaller extends Model
{
    // ------------------------------------------------------------------------
    // Configuración de conexión, tabla, atributos y casts
    // ------------------------------------------------------------------------

    protected $connection = 'giro_reparacion_computadoras';

    protected $table = 'usuarios_empresa';

    protected $fillable = [
        'empresa_id',
        'name',
        'email',
        'password',
        'rol_empresa',
        'sucursal_id',
        'debe_cambiar_password',
        'password_temporal_generada_at',
        'activo',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'debe_cambiar_password' => 'boolean',
        ];
    }

    // ------------------------------------------------------------------------
    // Alcance de rol y resolución de sucursal asignada
    // ------------------------------------------------------------------------

    /**
     * Indica si el usuario cuenta con el rol de `propietario` con alcance
     * global dentro del taller.
     */
    public function esPropietarioGlobal(): bool
    {
        return mb_strtolower(trim((string) $this->rol_empresa)) === 'propietario';
    }

    /**
     * Resuelve el identificador de sucursal asignado al usuario; retorna
     * `null` para propietarios globales y, para otros roles sin sucursal
     * explícita, intenta recuperar la sucursal matriz en `taller_rep_db`.
     */
    public function sucursalAsignadaId(): ?int
    {
        if ($this->esPropietarioGlobal()) {
            return null;
        }

        if ($this->sucursal_id !== null && (int) $this->sucursal_id > 0) {
            return (int) $this->sucursal_id;
        }

        // Consultar sucursal matriz como respaldo en la base de datos del taller
        $conn = DB::connection('taller_rep_db');
        if (Schema::connection('taller_rep_db')->hasTable('sucursales_taller')) {
            $matrizId = $conn->table('sucursales_taller')
                ->where('es_matriz', true)
                ->value('id');
            if ($matrizId !== null) {
                return (int) $matrizId;
            }
        }

        return null;
    }
}

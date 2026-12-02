<?php

/**
 * ============================================================================
 * Trait de Conexión Dinámica y Alcance por Sucursal del Taller
 * (UsaConexionTallerReparacion) — ERP Multitenant
 * ============================================================================
 * Proporciona a los modelos Eloquent del giro de reparación de computadoras:
 * - Resolución dinámica de la conexión `taller_rep_db` mediante
 *   `ContextoPropietarioTaller::conexion()` al obtener el nombre de conexión.
 * - Scope local `scopeDeSucursal` para filtrar consultas por `sucursal_id`
 *   calificada con el nombre de tabla del modelo.
 */

namespace Giros\ReparacionComputadoras\Models;

use Giros\ReparacionComputadoras\Services\ContextoPropietarioTaller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @mixin Model
 */
trait UsaConexionTallerReparacion
{
    // ------------------------------------------------------------------------
    // Resolución dinámica de conexión de base de datos
    // ------------------------------------------------------------------------

    /**
     * Sincroniza el contexto de conexión del taller y devuelve el nombre de
     * conexión `taller_rep_db`.
     */
    public function getConnectionName(): ?string
    {
        ContextoPropietarioTaller::conexion();

        return 'taller_rep_db';
    }

    // ------------------------------------------------------------------------
    // Query scopes compartidos
    // ------------------------------------------------------------------------

    /**
     * Filtra la consulta por el identificador de sucursal indicado sobre la
     * tabla actual del modelo.
     */
    public function scopeDeSucursal(Builder $query, int $sucursalId): Builder
    {
        return $query->where($this->getTable() . '.sucursal_id', $sucursalId);
    }
}

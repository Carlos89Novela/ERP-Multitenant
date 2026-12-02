<?php

/**
 * ============================================================================
 * Modelo de Sucursal del Taller de Computadoras
 * (SucursalTaller) — ERP Multitenant
 * ============================================================================
 * Representa una sucursal o matriz del giro de reparación de computadoras
 * dentro de una empresa:
 * - Conexión dinámica mediante el trait `UsaConexionTallerReparacion`,
 *   asignación masiva (`$fillable`) y casts enteros y booleanos.
 * - Relación Eloquent hacia los almacenes asociados a la sucursal
 *   (`almacenes`).
 */

namespace Giros\ReparacionComputadoras\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SucursalTaller extends Model
{
    use UsaConexionTallerReparacion;

    // ------------------------------------------------------------------------
    // Configuración de tabla, asignación masiva y casts
    // ------------------------------------------------------------------------

    protected $table = 'sucursales_taller';

    protected $fillable = [
        'empresa_id',
        'codigo',
        'nombre',
        'es_matriz',
        'activa',
    ];

    protected function casts(): array
    {
        return [
            'empresa_id' => 'integer',
            'es_matriz' => 'boolean',
            'activa' => 'boolean',
        ];
    }

    // ------------------------------------------------------------------------
    // Relaciones Eloquent
    // ------------------------------------------------------------------------

    /**
     * Obtiene los almacenes vinculados a esta sucursal.
     */
    public function almacenes(): HasMany
    {
        return $this->hasMany(AlmacenTaller::class, 'sucursal_id');
    }
}

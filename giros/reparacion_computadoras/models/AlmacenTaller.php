<?php

/**
 * ============================================================================
 * Modelo de Almacén del Taller de Computadoras (AlmacenTaller)
 * ============================================================================
 * Representa un almacén físico o virtual (como almacenes principales,
 * secundarios o en tránsito) dentro del giro de reparación de computadoras:
 * - Constantes de tipos de almacén (`TIPO_PRINCIPAL`, `TIPO_SECUNDARIO`,
 *   `TIPO_TRANSITO`).
 * - Conexión dinámica mediante el trait `UsaConexionTallerReparacion`,
 *   asignación masiva (`$fillable`) y tipado de atributos (`casts`).
 * - Relaciones Eloquent hacia la sucursal (`sucursal`) y las existencias
 *   registradas (`existencias`).
 */

namespace Giros\ReparacionComputadoras\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AlmacenTaller extends Model
{
    use UsaConexionTallerReparacion;

    // ------------------------------------------------------------------------
    // Constantes de tipo de almacén
    // ------------------------------------------------------------------------

    public const TIPO_PRINCIPAL = 'principal';

    public const TIPO_SECUNDARIO = 'secundario';

    public const TIPO_TRANSITO = 'transito';

    // ------------------------------------------------------------------------
    // Configuración de tabla, asignación masiva y casts
    // ------------------------------------------------------------------------

    protected $table = 'almacenes_taller';

    protected $fillable = [
        'empresa_id',
        'sucursal_id',
        'codigo',
        'nombre',
        'tipo',
        'es_virtual',
        'permite_existencias',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'empresa_id' => 'integer',
            'sucursal_id' => 'integer',
            'es_virtual' => 'boolean',
            'permite_existencias' => 'boolean',
            'activo' => 'boolean',
        ];
    }

    // ------------------------------------------------------------------------
    // Relaciones Eloquent
    // ------------------------------------------------------------------------

    /**
     * Obtiene la sucursal a la que pertenece el almacén (si aplica).
     */
    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(SucursalTaller::class, 'sucursal_id');
    }

    /**
     * Obtiene las existencias de productos/refacciones asociadas al almacén.
     */
    public function existencias(): HasMany
    {
        return $this->hasMany(ExistenciaAlmacenTaller::class, 'almacen_id');
    }
}

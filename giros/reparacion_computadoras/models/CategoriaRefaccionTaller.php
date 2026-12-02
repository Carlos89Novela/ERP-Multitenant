<?php

/**
 * ============================================================================
 * Modelo de Categoría de Refacción del Taller
 * (CategoriaRefaccionTaller) — ERP Multitenant
 * ============================================================================
 * Representa una categoría para clasificar refacciones, componentes y
 * artículos del giro de reparación de computadoras:
 * - Conexión dinámica mediante el trait `UsaConexionTallerReparacion`,
 *   asignación masiva (`$fillable`) y tipado de atributos (`casts`).
 * - Relación Eloquent hacia los productos/refacciones asociados (`productos`).
 */

namespace Giros\ReparacionComputadoras\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CategoriaRefaccionTaller extends Model
{
    use UsaConexionTallerReparacion;

    // ------------------------------------------------------------------------
    // Configuración de tabla, asignación masiva y casts
    // ------------------------------------------------------------------------

    protected $table = 'categorias_refaccion_taller';

    protected $fillable = [
        'empresa_id',
        'nombre',
        'descripcion',
        'activa',
    ];

    protected function casts(): array
    {
        return [
            'empresa_id' => 'integer',
            'activa' => 'boolean',
        ];
    }

    // ------------------------------------------------------------------------
    // Relaciones Eloquent
    // ------------------------------------------------------------------------

    /**
     * Obtiene los productos o refacciones que pertenecen a esta categoría.
     */
    public function productos(): HasMany
    {
        return $this->hasMany(ProductoTaller::class, 'categoria_id');
    }
}

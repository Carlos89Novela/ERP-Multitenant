<?php

/**
 * ============================================================================
 * Modelo de Producto / Refacción del Taller
 * (ProductoTaller) — ERP Multitenant
 * ============================================================================
 * Representa una refacción, componente o artículo comercializable/consumible
 * dentro del catálogo del giro de reparación de computadoras:
 * - Conexión dinámica mediante `UsaConexionTallerReparacion`, asignación masiva
 *   (`$fillable`) y casts enteros, decimales y booleanos.
 * - Relaciones Eloquent hacia su categoría (`categoria`) y las existencias
 *   registradas por almacén (`existencias`).
 */

namespace Giros\ReparacionComputadoras\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductoTaller extends Model
{
    use UsaConexionTallerReparacion;

    // ------------------------------------------------------------------------
    // Configuración de tabla, asignación masiva y casts
    // ------------------------------------------------------------------------

    protected $table = 'productos_taller';

    protected $fillable = [
        'empresa_id',
        'categoria_id',
        'sku',
        'nombre',
        'unidad_medida',
        'costo_referencia',
        'precio_venta',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'empresa_id' => 'integer',
            'categoria_id' => 'integer',
            'costo_referencia' => 'decimal:4',
            'precio_venta' => 'decimal:4',
            'activo' => 'boolean',
        ];
    }

    // ------------------------------------------------------------------------
    // Relaciones Eloquent
    // ------------------------------------------------------------------------

    /**
     * Obtiene la categoría de refacción a la que pertenece el producto.
     */
    public function categoria(): BelongsTo
    {
        return $this->belongsTo(CategoriaRefaccionTaller::class, 'categoria_id');
    }

    /**
     * Obtiene los registros de existencia de este producto en los almacenes.
     */
    public function existencias(): HasMany
    {
        return $this->hasMany(ExistenciaAlmacenTaller::class, 'producto_id');
    }
}

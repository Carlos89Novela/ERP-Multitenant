<?php

/**
 * ============================================================================
 * Modelo de Detalle de Recepción de Inventario del Taller
 * (RecepcionInventarioTallerDetalle) — ERP Multitenant
 * ============================================================================
 * Representa una partida o línea individual dentro de una recepción o entrada
 * de inventario en el giro de reparación de computadoras:
 * - Conexión dinámica mediante `UsaConexionTallerReparacion`, asignación masiva
 *   (`$fillable`) y casts enteros y decimales.
 * - Relaciones Eloquent hacia la recepción padre (`recepcion`) y el producto
 *   o refacción recibido (`producto`).
 */

namespace Giros\ReparacionComputadoras\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecepcionInventarioTallerDetalle extends Model
{
    use UsaConexionTallerReparacion;

    // ------------------------------------------------------------------------
    // Configuración de tabla, asignación masiva y casts
    // ------------------------------------------------------------------------

    protected $table = 'recepcion_inventario_taller_detalles';

    protected $fillable = [
        'recepcion_inventario_taller_id',
        'producto_id',
        'cantidad',
        'costo_unitario',
        'subtotal',
    ];

    protected function casts(): array
    {
        return [
            'recepcion_inventario_taller_id' => 'integer',
            'producto_id' => 'integer',
            'cantidad' => 'decimal:4',
            'costo_unitario' => 'decimal:4',
            'subtotal' => 'decimal:4',
        ];
    }

    // ------------------------------------------------------------------------
    // Relaciones Eloquent
    // ------------------------------------------------------------------------

    /**
     * Obtiene la recepción de inventario a la que pertenece esta partida.
     */
    public function recepcion(): BelongsTo
    {
        return $this->belongsTo(RecepcionInventarioTaller::class, 'recepcion_inventario_taller_id');
    }

    /**
     * Obtiene el producto o refacción asociado a esta línea de recepción.
     */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(ProductoTaller::class, 'producto_id');
    }
}

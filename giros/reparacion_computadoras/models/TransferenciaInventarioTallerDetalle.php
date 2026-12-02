<?php

/**
 * ============================================================================
 * Modelo de Detalle de Transferencia de Inventario del Taller
 * (TransferenciaInventarioTallerDetalle) — ERP Multitenant
 * ============================================================================
 * Representa una línea o partida individual dentro de una transferencia de
 * inventario, registrando cantidades solicitadas, despachadas y recibidas, así
 * como costo unitario y subtotal en el giro de reparación de computadoras:
 * - Conexión dinámica mediante `UsaConexionTallerReparacion`, asignación masiva
 *   (`$fillable`) y casts enteros y decimales.
 * - Relaciones Eloquent hacia la transferencia padre (`transferencia`) y el
 *   producto o refacción transferido (`producto`).
 */

namespace Giros\ReparacionComputadoras\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransferenciaInventarioTallerDetalle extends Model
{
    use UsaConexionTallerReparacion;

    // ------------------------------------------------------------------------
    // Configuración de tabla, asignación masiva y casts
    // ------------------------------------------------------------------------

    protected $table = 'transferencia_inventario_taller_detalles';

    protected $fillable = [
        'transferencia_inventario_taller_id',
        'producto_id',
        'cantidad',
        'cantidad_solicitada',
        'cantidad_despachada',
        'cantidad_recibida',
        'costo_unitario',
        'subtotal',
    ];

    protected function casts(): array
    {
        return [
            'transferencia_inventario_taller_id' => 'integer',
            'producto_id' => 'integer',
            'cantidad' => 'decimal:4',
            'cantidad_solicitada' => 'decimal:4',
            'cantidad_despachada' => 'decimal:4',
            'cantidad_recibida' => 'decimal:4',
            'costo_unitario' => 'decimal:4',
            'subtotal' => 'decimal:4',
        ];
    }

    // ------------------------------------------------------------------------
    // Relaciones Eloquent
    // ------------------------------------------------------------------------

    /**
     * Obtiene la transferencia de inventario a la que pertenece este detalle.
     */
    public function transferencia(): BelongsTo
    {
        return $this->belongsTo(TransferenciaInventarioTaller::class, 'transferencia_inventario_taller_id');
    }

    /**
     * Obtiene el producto o refacción asociado a esta línea de transferencia.
     */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(ProductoTaller::class, 'producto_id');
    }
}

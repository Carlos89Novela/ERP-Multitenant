<?php

/**
 * ============================================================================
 * Modelo de Existencia por Almacén del Taller
 * (ExistenciaAlmacenTaller) — ERP Multitenant
 * ============================================================================
 * Representa el saldo físico, cantidad reservada y costo promedio de un
 * producto o refacción dentro de un almacén específico del giro de
 * reparación de computadoras:
 * - Conexión dinámica mediante el trait `UsaConexionTallerReparacion`,
 *   asignación masiva (`$fillable`) y casts decimales/enteros.
 * - Relaciones Eloquent hacia el almacén (`almacen`) y el producto
 *   (`producto`).
 * - Cálculo de existencia disponible con precisión decimal mediante
 *   `cantidadDisponible()`.
 */

namespace Giros\ReparacionComputadoras\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExistenciaAlmacenTaller extends Model
{
    use UsaConexionTallerReparacion;

    // ------------------------------------------------------------------------
    // Configuración de tabla, asignación masiva y casts
    // ------------------------------------------------------------------------

    protected $table = 'existencias_almacen_taller';

    protected $fillable = [
        'empresa_id',
        'almacen_id',
        'producto_id',
        'cantidad',
        'cantidad_reservada',
        'costo_promedio',
    ];

    protected function casts(): array
    {
        return [
            'empresa_id' => 'integer',
            'almacen_id' => 'integer',
            'producto_id' => 'integer',
            'cantidad' => 'decimal:4',
            'cantidad_reservada' => 'decimal:4',
            'costo_promedio' => 'decimal:4',
        ];
    }

    // ------------------------------------------------------------------------
    // Relaciones Eloquent
    // ------------------------------------------------------------------------

    /**
     * Obtiene el almacén al que corresponde este registro de existencia.
     */
    public function almacen(): BelongsTo
    {
        return $this->belongsTo(AlmacenTaller::class, 'almacen_id');
    }

    /**
     * Obtiene el producto o refacción asociado a esta existencia.
     */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(ProductoTaller::class, 'producto_id');
    }

    // ------------------------------------------------------------------------
    // Cálculo de disponibilidad
    // ------------------------------------------------------------------------

    /**
     * Calcula la existencia neta disponible (`cantidad - cantidad_reservada`)
     * con precisión de 4 decimales.
     */
    public function cantidadDisponible(): string
    {
        return bcsub((string) $this->cantidad, (string) $this->cantidad_reservada, 4);
    }
}

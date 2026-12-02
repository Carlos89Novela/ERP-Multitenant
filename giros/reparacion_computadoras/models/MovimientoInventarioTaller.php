<?php

/**
 * ============================================================================
 * Modelo de Movimiento de Inventario del Taller
 * (MovimientoInventarioTaller) — ERP Multitenant
 * ============================================================================
 * Representa un asiento histórico e inmutable en el kárdex de inventario del
 * giro de reparación de computadoras:
 * - Constantes de tipos de movimiento (`TIPO_ENTRADA`, `TIPO_SALIDA`,
 *   `TIPO_CONSUMO`, `TIPO_AJUSTE_POSITIVO`, `TIPO_AJUSTE_NEGATIVO`,
 *   `TIPO_TRANSFERENCIA_SALIDA`, `TIPO_TRANSFERENCIA_TRANSITO`,
 *   `TIPO_TRANSFERENCIA_ENTRADA`).
 * - Conexión dinámica mediante `UsaConexionTallerReparacion`, desactivación
 *   de `UPDATED_AT`, asignación masiva (`$fillable`) y casts decimales/fecha.
 * - Relaciones Eloquent hacia `almacen` y `producto`.
 * - Protección de integridad e inmutabilidad en `booted()`, impidiendo
 *   modificar o eliminar registros históricos mediante `LogicException`.
 */

namespace Giros\ReparacionComputadoras\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class MovimientoInventarioTaller extends Model
{
    use UsaConexionTallerReparacion;

    // ------------------------------------------------------------------------
    // Constantes de clasificación de movimientos y marcas de tiempo
    // ------------------------------------------------------------------------

    public const TIPO_ENTRADA = 'entrada';

    public const TIPO_SALIDA = 'salida';

    public const TIPO_CONSUMO = 'consumo';

    public const TIPO_AJUSTE_POSITIVO = 'ajuste_positivo';

    public const TIPO_AJUSTE_NEGATIVO = 'ajuste_negativo';

    public const TIPO_TRANSFERENCIA_SALIDA = 'transferencia_salida';

    public const TIPO_TRANSFERENCIA_TRANSITO = 'transferencia_transito';

    public const TIPO_TRANSFERENCIA_ENTRADA = 'transferencia_entrada';

    public const UPDATED_AT = null;

    // ------------------------------------------------------------------------
    // Configuración de tabla, asignación masiva y casts
    // ------------------------------------------------------------------------

    protected $table = 'movimientos_inventario_taller';

    protected $fillable = [
        'empresa_id',
        'almacen_id',
        'producto_id',
        'grupo_id',
        'folio',
        'tipo',
        'cantidad',
        'existencia_anterior',
        'existencia_nueva',
        'costo_unitario',
        'referencia_tipo',
        'referencia_id',
        'motivo',
        'usuario_id',
        'ocurrido_at',
    ];

    protected function casts(): array
    {
        return [
            'empresa_id' => 'integer',
            'almacen_id' => 'integer',
            'producto_id' => 'integer',
            'cantidad' => 'decimal:4',
            'existencia_anterior' => 'decimal:4',
            'existencia_nueva' => 'decimal:4',
            'costo_unitario' => 'decimal:4',
            'referencia_id' => 'integer',
            'usuario_id' => 'integer',
            'ocurrido_at' => 'datetime',
        ];
    }

    // ------------------------------------------------------------------------
    // Relaciones Eloquent
    // ------------------------------------------------------------------------

    /**
     * Obtiene el almacén donde ocurrió el movimiento de inventario.
     */
    public function almacen(): BelongsTo
    {
        return $this->belongsTo(AlmacenTaller::class, 'almacen_id');
    }

    /**
     * Obtiene el producto o refacción involucrado en el movimiento.
     */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(ProductoTaller::class, 'producto_id');
    }

    // ------------------------------------------------------------------------
    // Protección de inmutabilidad de registros del kárdex
    // ------------------------------------------------------------------------

    /**
     * Bloquea cualquier intento de actualización o borrado sobre registros de
     * movimientos de inventario para preservar la trazabilidad histórica.
     */
    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('Los movimientos de inventario no pueden modificarse.');
        });

        static::deleting(function (): never {
            throw new LogicException('Los movimientos de inventario no pueden eliminarse.');
        });
    }
}

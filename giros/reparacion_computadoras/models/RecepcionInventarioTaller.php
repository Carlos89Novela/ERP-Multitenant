<?php

/**
 * ============================================================================
 * Modelo de Recepción de Inventario del Taller
 * (RecepcionInventarioTaller) — ERP Multitenant
 * ============================================================================
 * Representa el encabezado de una entrada o recepción de inventario (compra,
 * recepción general, devolución o ajuste positivo) en el giro de reparación
 * de computadoras:
 * - Constantes de tipos de recepción (`TIPO_COMPRA`, `TIPO_RECEPCION`,
 *   `TIPO_DEVOLUCION`, `TIPO_AJUSTE_POSITIVO`) y helper `tiposPermitidos()`.
 * - Conexión dinámica mediante `UsaConexionTallerReparacion`, asignación masiva
 *   (`$fillable`) y casts enteros, decimales y de fecha/hora.
 * - Relaciones Eloquent hacia el almacén receptor (`almacen`) y las líneas o
 *   partidas detalladas (`detalles`).
 */

namespace Giros\ReparacionComputadoras\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RecepcionInventarioTaller extends Model
{
    use UsaConexionTallerReparacion;

    // ------------------------------------------------------------------------
    // Constantes de tipos de recepción de inventario
    // ------------------------------------------------------------------------

    public const TIPO_COMPRA = 'compra';

    public const TIPO_RECEPCION = 'recepcion';

    public const TIPO_DEVOLUCION = 'devolucion';

    public const TIPO_AJUSTE_POSITIVO = 'ajuste_positivo';

    // ------------------------------------------------------------------------
    // Configuración de tabla, asignación masiva y casts
    // ------------------------------------------------------------------------

    protected $table = 'recepciones_inventario_taller';

    protected $fillable = [
        'empresa_id',
        'almacen_id',
        'grupo_id',
        'folio',
        'tipo',
        'referencia_externa',
        'motivo',
        'total_lineas',
        'importe_total',
        'recibido_por_id',
        'recibido_at',
    ];

    protected function casts(): array
    {
        return [
            'empresa_id' => 'integer',
            'almacen_id' => 'integer',
            'total_lineas' => 'integer',
            'importe_total' => 'decimal:4',
            'recibido_por_id' => 'integer',
            'recibido_at' => 'datetime',
        ];
    }

    // ------------------------------------------------------------------------
    // Catálogo de tipos permitidos y relaciones Eloquent
    // ------------------------------------------------------------------------

    /**
     * Devuelve la lista de tipos de recepción válidos para este modelo.
     *
     * @return list<string>
     */
    public static function tiposPermitidos(): array
    {
        return [
            self::TIPO_COMPRA,
            self::TIPO_RECEPCION,
            self::TIPO_DEVOLUCION,
            self::TIPO_AJUSTE_POSITIVO,
        ];
    }

    /**
     * Obtiene el almacén donde se registró la recepción de inventario.
     */
    public function almacen(): BelongsTo
    {
        return $this->belongsTo(AlmacenTaller::class, 'almacen_id');
    }

    /**
     * Obtiene las líneas o partidas de productos asociadas a la recepción.
     */
    public function detalles(): HasMany
    {
        return $this->hasMany(RecepcionInventarioTallerDetalle::class, 'recepcion_inventario_taller_id');
    }
}

<?php

/**
 * ============================================================================
 * Modelo de Reserva de Inventario del Taller
 * (ReservaInventarioTaller) — ERP Multitenant
 * ============================================================================
 * Representa la reserva de refacciones o productos de un almacén vinculada a
 * una orden de reparación en el giro de reparación de computadoras:
 * - Constantes de estado (`ESTADO_ACTIVA`, `ESTADO_PARCIAL`,
 *   `ESTADO_CONSUMIDA`, `ESTADO_LIBERADA`) y catálogo `estadosValidos()`.
 * - Conexión dinámica mediante `UsaConexionTallerReparacion`, asignación masiva
 *   (`$fillable`) y casts enteros, decimales y de fecha/hora.
 * - Relaciones Eloquent hacia `almacen` y `producto`.
 * - Cálculo de cantidad pendiente (`cantidadPendiente`), verificación de
 *   cierre (`estaFinalizada`) o vigencia (`estaActiva`) y validaciones de
 *   consistencia decimal en el hook `saving`.
 */

namespace Giros\ReparacionComputadoras\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class ReservaInventarioTaller extends Model
{
    use UsaConexionTallerReparacion;

    // ------------------------------------------------------------------------
    // Constantes de estados de reserva de inventario
    // ------------------------------------------------------------------------

    public const ESTADO_ACTIVA = 'activa';

    public const ESTADO_PARCIAL = 'parcial';

    public const ESTADO_CONSUMIDA = 'consumida';

    public const ESTADO_LIBERADA = 'liberada';

    // ------------------------------------------------------------------------
    // Configuración de tabla, asignación masiva y casts
    // ------------------------------------------------------------------------

    protected $table = 'reservas_inventario_taller';

    protected $fillable = [
        'empresa_id',
        'almacen_id',
        'producto_id',
        'orden_reparacion_id',
        'orden_folio',
        'cantidad_reservada',
        'cantidad_consumida',
        'cantidad_liberada',
        'estado',
        'motivo',
        'reservado_por_id',
        'actualizado_por_id',
        'reservado_at',
        'finalizado_at',
    ];

    protected function casts(): array
    {
        return [
            'empresa_id' => 'integer',
            'almacen_id' => 'integer',
            'producto_id' => 'integer',
            'orden_reparacion_id' => 'integer',
            'cantidad_reservada' => 'decimal:4',
            'cantidad_consumida' => 'decimal:4',
            'cantidad_liberada' => 'decimal:4',
            'reservado_por_id' => 'integer',
            'actualizado_por_id' => 'integer',
            'reservado_at' => 'datetime',
            'finalizado_at' => 'datetime',
        ];
    }

    // ------------------------------------------------------------------------
    // Estados válidos, relaciones Eloquent y cálculo de cantidades
    // ------------------------------------------------------------------------

    /**
     * Devuelve la lista de estados permitidos para una reserva de inventario.
     *
     * @return list<string>
     */
    public static function estadosValidos(): array
    {
        return [
            self::ESTADO_ACTIVA,
            self::ESTADO_PARCIAL,
            self::ESTADO_CONSUMIDA,
            self::ESTADO_LIBERADA,
        ];
    }

    /**
     * Obtiene el almacén donde se realiza la reserva de existencia.
     */
    public function almacen(): BelongsTo
    {
        return $this->belongsTo(AlmacenTaller::class, 'almacen_id');
    }

    /**
     * Obtiene el producto o refacción reservado.
     */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(ProductoTaller::class, 'producto_id');
    }

    /**
     * Calcula la cantidad pendiente por consumir o liberar con precisión de 4
     * decimales (`cantidad_reservada - (cantidad_consumida + cantidad_liberada)`).
     */
    public function cantidadPendiente(): string
    {
        $finalizada = bcadd((string) $this->cantidad_consumida, (string) $this->cantidad_liberada, 4);

        return bcsub((string) $this->cantidad_reservada, $finalizada, 4);
    }

    /**
     * Indica si la reserva ya no tiene unidades pendientes.
     */
    public function estaFinalizada(): bool
    {
        return bccomp($this->cantidadPendiente(), '0.0000', 4) === 0;
    }

    /**
     * Indica si la reserva se encuentra activa o parcial y aún tiene saldo
     * pendiente por resolver.
     */
    public function estaActiva(): bool
    {
        return in_array($this->estado, [self::ESTADO_ACTIVA, self::ESTADO_PARCIAL], true)
            && ! $this->estaFinalizada();
    }

    // ------------------------------------------------------------------------
    // Validaciones de integridad antes de persistir
    // ------------------------------------------------------------------------

    /**
     * Valida estado, signos y topes de cantidades reservadas, consumidas y
     * liberadas antes de guardar el modelo.
     */
    protected static function booted(): void
    {
        static::saving(function (ReservaInventarioTaller $reserva): void {
            if (! in_array($reserva->estado, self::estadosValidos(), true)) {
                throw new LogicException('El estado de la reserva de inventario no es válido.');
            }
            if (bccomp((string) $reserva->cantidad_reservada, '0.0000', 4) !== 1) {
                throw new LogicException('La cantidad reservada debe ser mayor que cero.');
            }
            if (bccomp((string) $reserva->cantidad_consumida, '0.0000', 4) === -1) {
                throw new LogicException('La cantidad consumida no puede ser negativa.');
            }
            if (bccomp((string) $reserva->cantidad_liberada, '0.0000', 4) === -1) {
                throw new LogicException('La cantidad liberada no puede ser negativa.');
            }
            $finalizada = bcadd((string) $reserva->cantidad_consumida, (string) $reserva->cantidad_liberada, 4);
            if (bccomp($finalizada, (string) $reserva->cantidad_reservada, 4) === 1) {
                throw new LogicException('La cantidad consumida y liberada no puede superar la cantidad reservada.');
            }
        });
    }
}

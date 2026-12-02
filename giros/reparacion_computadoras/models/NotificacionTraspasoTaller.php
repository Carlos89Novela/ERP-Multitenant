<?php

/**
 * ============================================================================
 * Modelo de Notificación de Traspaso del Taller
 * (NotificacionTraspasoTaller) — ERP Multitenant
 * ============================================================================
 * Representa las alertas y avisos operativos generados alrededor del ciclo de
 * vida de un traspaso de inventario en el giro de reparación de computadoras:
 * - Conexión dinámica mediante `UsaConexionTallerReparacion`, asignación masiva
 *   (`$fillable`) y casts de estado de lectura y marca de tiempo.
 * - Relaciones Eloquent hacia la transferencia asociada (`transferencia`) y el
 *   almacén destinatario (`almacenDestinatario`).
 */

namespace Giros\ReparacionComputadoras\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificacionTraspasoTaller extends Model
{
    use UsaConexionTallerReparacion;

    // ------------------------------------------------------------------------
    // Configuración de tabla, asignación masiva y casts
    // ------------------------------------------------------------------------

    protected $table = 'notificaciones_traspaso_taller';

    protected $fillable = [
        'empresa_id',
        'transferencia_id',
        'almacen_destinatario_id',
        'evento',
        'titulo',
        'mensaje',
        'leida',
        'leida_at',
    ];

    protected $casts = [
        'leida' => 'boolean',
        'leida_at' => 'datetime',
    ];

    // ------------------------------------------------------------------------
    // Relaciones Eloquent
    // ------------------------------------------------------------------------

    /**
     * Obtiene la transferencia de inventario vinculada a la notificación.
     */
    public function transferencia(): BelongsTo
    {
        return $this->belongsTo(TransferenciaInventarioTaller::class, 'transferencia_id');
    }

    /**
     * Obtiene el almacén destinatario al que está dirigida la notificación.
     */
    public function almacenDestinatario(): BelongsTo
    {
        return $this->belongsTo(AlmacenTaller::class, 'almacen_destinatario_id');
    }
}

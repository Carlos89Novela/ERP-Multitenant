<?php

/**
 * ============================================================================
 * Modelo AsignacionTimbres — ERP Multitenant
 * ============================================================================
 * Representa el registro de auditoría de cada asignación de timbres fiscales
 * realizada desde un lote de la bolsa mayorista hacia una empresa cliente,
 * conservando el saldo resultante de la empresa y el lote de origen.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AsignacionTimbres extends Model
{
    // ------------------------------------------------------------------------
    // Configuración de tabla, asignación masiva y casts
    // ------------------------------------------------------------------------

    /**
     * Tabla asociada al modelo en la base de datos.
     *
     * @var string
     */
    protected $table = 'asignaciones_timbres';

    /**
     * Atributos permitidos para asignación masiva.
     *
     * @var list<string>
     */
    protected $fillable = [
        'empresa_id',
        'lote_id',
        'cantidad',
        'saldo_empresa_posterior',
        'motivo',
        'asignado_por_id',
    ];

    /**
     * Conversión de tipos para cantidades y saldos numéricos.
     *
     * @return array<string, string>
     */
    protected $casts = [
        'cantidad' => 'integer',
        'saldo_empresa_posterior' => 'integer',
    ];

    // ------------------------------------------------------------------------
    // Relaciones Eloquent
    // ------------------------------------------------------------------------

    /**
     * Empresa receptora a la que se asignaron los timbres.
     */
    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

    /**
     * Lote mayorista de origen desde el cual se descontaron los timbres.
     */
    public function lote(): BelongsTo
    {
        return $this->belongsTo(BolsaTimbresLote::class, 'lote_id');
    }
}

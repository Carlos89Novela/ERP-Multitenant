<?php

/**
 * ============================================================================
 * Modelo BolsaTimbresLote — ERP Multitenant
 * ============================================================================
 * Representa un lote de timbres fiscales adquirido a nivel mayorista/PAC,
 * controlando su cantidad comprada, saldo disponible, costo unitario,
 * comprobantes fiscales asociados (XML/PDF) y asignaciones hacia empresas.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BolsaTimbresLote extends Model
{
    // ------------------------------------------------------------------------
    // Configuración de tabla, asignación masiva y casts
    // ------------------------------------------------------------------------

    /**
     * Tabla asociada al modelo en la base de datos.
     *
     * @var string
     */
    protected $table = 'bolsa_timbres_lotes';

    /**
     * Atributos permitidos para asignación masiva.
     *
     * @var list<string>
     */
    protected $fillable = [
        'folio_compra',
        'proveedor',
        'cantidad_comprada',
        'cantidad_disponible',
        'costo_unitario',
        'xml_path',
        'pdf_path',
        'fecha_compra',
        'notas',
    ];

    /**
     * Conversión de tipos para cantidades, costo unitario y fecha de compra.
     *
     * @return array<string, string>
     */
    protected $casts = [
        'cantidad_comprada' => 'integer',
        'cantidad_disponible' => 'integer',
        'costo_unitario' => 'decimal:4',
        'fecha_compra' => 'datetime',
    ];

    // ------------------------------------------------------------------------
    // Relaciones Eloquent
    // ------------------------------------------------------------------------

    /**
     * Asignaciones de timbres originadas a partir de este lote mayorista.
     */
    public function asignaciones(): HasMany
    {
        return $this->hasMany(AsignacionTimbres::class, 'lote_id');
    }
}

<?php

/**
 * ============================================================================
 * Modelo FacturaCliente — ERP Multitenant
 * ============================================================================
 * Representa una factura emitida desde la consola de plataforma hacia una
 * empresa cliente por concepto de renta de plataforma, paquete de timbres o
 * combinación de ambos, registrando montos, fechas, estatus de pago y
 * rutas de comprobantes fiscales (XML/PDF).
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FacturaCliente extends Model
{
    // ------------------------------------------------------------------------
    // Configuración de tabla, asignación masiva y casts
    // ------------------------------------------------------------------------

    /**
     * Tabla asociada al modelo en la base de datos.
     *
     * @var string
     */
    protected $table = 'facturas_clientes';

    /**
     * Atributos permitidos para asignación masiva.
     *
     * @var list<string>
     */
    protected $fillable = [
        'empresa_id',
        'folio',
        'concepto_tipo',
        'plazo_meses',
        'timbres_incluidos',
        'subtotal',
        'iva',
        'total',
        'estatus',
        'fecha_emision',
        'fecha_vencimiento',
        'pagada_at',
        'xml_path',
        'pdf_path',
        'notas',
    ];

    /**
     * Conversión de tipos para plazos, timbres, importes y fechas.
     *
     * @return array<string, string>
     */
    protected $casts = [
        'plazo_meses' => 'integer',
        'timbres_incluidos' => 'integer',
        'subtotal' => 'decimal:2',
        'iva' => 'decimal:2',
        'total' => 'decimal:2',
        'fecha_emision' => 'date',
        'fecha_vencimiento' => 'date',
        'pagada_at' => 'datetime',
    ];

    // ------------------------------------------------------------------------
    // Relaciones Eloquent
    // ------------------------------------------------------------------------

    /**
     * Empresa cliente a la que pertenece la factura.
     */
    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }
}

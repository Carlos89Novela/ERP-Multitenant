<?php

/**
 * ============================================================================
 * Modelo Sucursal — ERP Multitenant
 * ============================================================================
 * Representa una sucursal o establecimiento (por ejemplo, matriz o punto
 * operativo) perteneciente a una empresa registrada en la plataforma,
 * controlando su código identificador, nombre y estado de activación.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sucursal extends Model
{
    // ------------------------------------------------------------------------
    // Configuración de tabla, asignación masiva y casts
    // ------------------------------------------------------------------------

    /**
     * Tabla asociada al modelo en la base de datos.
     *
     * @var string
     */
    protected $table = 'sucursales';

    /**
     * Atributos permitidos para asignación masiva.
     *
     * @var list<string>
     */
    protected $fillable = [
        'empresa_id',
        'codigo',
        'nombre',
        'activa',
    ];

    /**
     * Conversión de tipos para el indicador de sucursal activa.
     *
     * @return array<string, string>
     */
    protected $casts = [
        'activa' => 'boolean',
    ];

    // ------------------------------------------------------------------------
    // Relaciones Eloquent
    // ------------------------------------------------------------------------

    /**
     * Empresa propietaria a la que pertenece la sucursal.
     */
    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }
}

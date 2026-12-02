<?php

/**
 * ============================================================================
 * Modelo MonitoreoServicioEmpresa — ERP Multitenant
 * ============================================================================
 * Registra el estado operativo y de telemetría de cada empresa en la
 * consola de plataforma: disponibilidad de su página/servicio, estado de
 * timbres, saldo reportado, latencia de respuesta, cantidad de páginas
 * activas, marca de tiempo del último latido y último evento registrado.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MonitoreoServicioEmpresa extends Model
{
    // ------------------------------------------------------------------------
    // Configuración de tabla, asignación masiva y casts
    // ------------------------------------------------------------------------

    /**
     * Tabla asociada al modelo en la base de datos.
     *
     * @var string
     */
    protected $table = 'monitoreo_servicios_empresa';

    /**
     * Atributos permitidos para asignación masiva.
     *
     * @var list<string>
     */
    protected $fillable = [
        'empresa_id',
        'estado_pagina',
        'estado_timbres',
        'timbres_reportados',
        'latencia_ms',
        'paginas_activas_count',
        'ultimo_latido_at',
        'ultimo_evento_servicio',
    ];

    /**
     * Conversión de tipos para métricas numéricas y fecha del último latido.
     *
     * @return array<string, string>
     */
    protected $casts = [
        'timbres_reportados' => 'integer',
        'latencia_ms' => 'integer',
        'paginas_activas_count' => 'integer',
        'ultimo_latido_at' => 'datetime',
    ];

    // ------------------------------------------------------------------------
    // Relaciones Eloquent
    // ------------------------------------------------------------------------

    /**
     * Empresa a la que pertenece este registro de monitoreo.
     */
    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }
}

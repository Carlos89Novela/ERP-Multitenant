<?php

/**
 * ============================================================================
 * Modelo Eloquent `EquipoClienteTaller` — Giro Reparación de Computadoras
 * ============================================================================
 * Representa un equipo registrado por un cliente dentro de la tabla
 * `equipos_clientes_taller` en la base de datos del giro.
 */

namespace Giros\ReparacionComputadoras\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EquipoClienteTaller extends Model
{
    protected $connection = 'taller_rep_db';

    protected $table = 'equipos_clientes_taller';

    protected $fillable = [
        'empresa_id',
        'cliente_id',
        'codigo_externo',
        'tipo_equipo',
        'marca',
        'modelo',
        'numero_serie',
        'accesorios_recibidos',
        'notas',
    ];

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(ClienteTaller::class, 'cliente_id');
    }

    public function getNombreCompletoAttribute(): string
    {
        return trim("{$this->tipo_equipo} {$this->marca} {$this->modelo}");
    }
}

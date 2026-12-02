<?php

/**
 * ============================================================================
 * Modelo Eloquent `ClienteTaller` — Giro Reparación de Computadoras
 * ============================================================================
 * Representa a los clientes registrados en el portal del taller dentro de la
 * tabla `clientes_taller` en la base de datos del giro.
 */

namespace Giros\ReparacionComputadoras\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClienteTaller extends Model
{
    protected $connection = 'taller_rep_db';

    protected $table = 'clientes_taller';

    protected $fillable = [
        'empresa_id',
        'codigo_externo',
        'nombre',
        'email',
        'telefono',
        'password',
        'equipos_json',
        'activo',
        'creado_en_origen',
    ];

    protected $casts = [
        'equipos_json' => 'array',
        'activo' => 'boolean',
    ];

    public function equiposClientes(): HasMany
    {
        return $this->hasMany(EquipoClienteTaller::class, 'cliente_id');
    }
}

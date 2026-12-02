<?php

/**
 * ============================================================================
 * Modelo PaginaBloque — ERP Multitenant
 * ============================================================================
 * Representa un bloque o tarjeta configurable dentro de una vista/contexto
 * de ruta, definiendo su alcance por empresa y giro comercial, textos, ícono,
 * ruta y etiqueta de acción, orden de presentación, visibilidad y roles con
 * permiso para visualizarlo.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaginaBloque extends Model
{
    // ------------------------------------------------------------------------
    // Configuración de tabla, asignación masiva y casts
    // ------------------------------------------------------------------------

    /**
     * Tabla asociada al modelo en la base de datos.
     *
     * @var string
     */
    protected $table = 'pagina_bloques';

    /**
     * Atributos permitidos para asignación masiva.
     *
     * @var list<string>
     */
    protected $fillable = [
        'empresa_id',
        'giro_comercial',
        'contexto_ruta',
        'clave_bloque',
        'titulo',
        'subtitulo',
        'icono',
        'ruta_destino',
        'texto_accion',
        'orden',
        'visible',
        'roles_permitidos',
    ];

    /**
     * Conversión de tipos para orden numérico, visibilidad y lista de roles.
     *
     * @return array<string, string>
     */
    protected $casts = [
        'orden' => 'integer',
        'visible' => 'boolean',
        'roles_permitidos' => 'array',
    ];
}

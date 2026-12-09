<?php

/**
 * ============================================================================
 * Modelo Empresa — ERP Multitenant
 * ============================================================================
 * Representa una organización/tenant registrada en la plataforma, controlando
 * su giro comercial, vigencia y periodo de gracia de licencia, saldo de
 * timbres, módulos/páginas habilitadas y relaciones con sucursales,
 * monitoreo, asignaciones de timbres y facturación.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Empresa extends Model
{
    // ------------------------------------------------------------------------
    // Configuración de tabla, asignación masiva y casts
    // ------------------------------------------------------------------------

    /**
     * Tabla asociada al modelo en la base de datos.
     *
     * @var string
     */
    protected $table = 'empresas';

    /**
     * Atributos permitidos para asignación masiva.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nombre',
        'slug',
        'rfc',
        'giro_comercial',
        'giro_bloqueado',
        'plazo_meses',
        'monto_renta',
        'fecha_vencimiento_licencia',
        'dias_gracia_licencia',
        'estado_licencia',
        'activa',
        'saldo_timbres',
        'umbral_alerta_timbres',
        'paginas_habilitadas',
    ];

    /**
     * Conversión de tipos de atributos de la empresa.
     *
     * @return array<string, string>
     */
    protected $casts = [
        'giro_bloqueado' => 'boolean',
        'plazo_meses' => 'integer',
        'monto_renta' => 'decimal:2',
        'fecha_vencimiento_licencia' => 'date',
        'dias_gracia_licencia' => 'integer',
        'activa' => 'boolean',
        'saldo_timbres' => 'integer',
        'umbral_alerta_timbres' => 'integer',
        'paginas_habilitadas' => 'array',
    ];

    // ------------------------------------------------------------------------
    // Catálogos y constantes de negocio (plazos, giros y páginas)
    // ------------------------------------------------------------------------

    /**
     * Plazos de renta disponibles para licenciamiento y facturación.
     *
     * @var array<int, string>
     */
    public const PLAZOS_RENTA_MESES = [
        1 => '1 Mes',
        3 => '3 Meses',
        6 => '6 Meses',
        9 => '9 Meses',
        12 => '12 Meses (Anual)',
    ];

    /**
     * Giros comerciales soportados por el ERP multitenant.
     *
     * @var array<string, string>
     */
    public const GIROS_DISPONIBLES = [
        'reparacion_computadoras' => 'Reparación de Computadoras',
        'restaurante_cafeteria' => 'Restaurante / Cafetería',
        'abarrotes' => 'Abarrotes',
        'ferreteria' => 'Ferretería',
        'reparacion_celulares' => 'Reparación de Celulares',
    ];

    /**
     * Catálogo general de páginas/módulos habilitables por empresa.
     *
     * @var array<string, string>
     */
    public const PAGINAS_CATALOGO = [
        'dashboard' => 'Dashboard Principal',
        'pos' => 'Punto de Venta (POS)',
        'inventario' => 'Inventario y Existencias',
        'compras' => 'Compras y Proveedores',
        'facturacion' => 'Facturación CFDI (Timbres)',
        'ordenes_taller' => 'Órdenes de Reparación (Cómputo/Celulares)',
        'taller_promociones' => 'Promociones y Combos (Reparaciones)',
        'garantias_devoluciones' => 'Garantías y Devoluciones',
        'notas_credito' => 'Notas de Crédito',
        'reportes_cortes' => 'Reportes, Cortes y Kardex',
        'portal_cliente_publica' => 'Portal de Clientes y Página Pública',
        'correos_sucursales' => 'Correos por Sucursal',
        'autogestion_promociones' => 'Autogestión: Promociones y Descuentos',
        'autogestion_publica' => 'Autogestión: Página Pública',
        'inventario_kardex' => 'Inventario: Existencias y Kardex',
        'inventario_movimientos' => 'Inventario: Salidas, Consumos y Traspasos',
        'inventario_entradas' => 'Inventario: Entradas y Catálogo',
        'inventario_sucursales' => 'Inventario: Sucursales y Almacenes',
        'restaurante_comandas' => 'Comandero, Mesas y KDS',
        'restaurante_recetas' => 'Recetas y Platillos (Alta / Activar-Desactivar)',
        'restaurante_promociones' => 'Promociones y Combos (Restaurante)',
        'abarrotes_promociones' => 'Promociones y Descuentos (Abarrotes)',
        'ferreteria_promociones' => 'Promociones y Descuentos (Ferretería)',
        'autogestion_apariencia' => 'Autogestión Visual del Propietario',
    ];

    /**
     * Matriz de páginas permitidas según el giro comercial de la empresa.
     *
     * @var array<string, list<string>>
     */
    public const PAGINAS_POR_GIRO = [
        'reparacion_computadoras' => [
            'dashboard',
            'pos',
            'inventario',
            'compras',
            'facturacion',
            'ordenes_taller',
            'taller_promociones',
            'correos_sucursales',
            'autogestion_promociones',
            'autogestion_publica',
            'inventario_kardex',
            'inventario_movimientos',
            'inventario_entradas',
            'inventario_sucursales',
            'portal_cliente_publica',
            'reportes_cortes',
            'notas_credito',
            'garantias_devoluciones',
            'autogestion_apariencia',
        ],
        'reparacion_celulares' => [
            'dashboard',
            'pos',
            'inventario',
            'compras',
            'facturacion',
            'ordenes_taller',
            'taller_promociones',
            'correos_sucursales',
            'autogestion_promociones',
            'autogestion_publica',
            'inventario_kardex',
            'inventario_movimientos',
            'inventario_entradas',
            'inventario_sucursales',
            'portal_cliente_publica',
            'reportes_cortes',
            'notas_credito',
            'garantias_devoluciones',
            'autogestion_apariencia',
        ],
        'restaurante_cafeteria' => [
            'dashboard',
            'pos',
            'inventario',
            'compras',
            'facturacion',
            'restaurante_comandas',
            'restaurante_recetas',
            'restaurante_promociones',
            'autogestion_apariencia',
        ],
        'abarrotes' => [
            'dashboard',
            'pos',
            'inventario',
            'compras',
            'facturacion',
            'abarrotes_promociones',
            'autogestion_apariencia',
        ],
        'ferreteria' => [
            'dashboard',
            'pos',
            'inventario',
            'compras',
            'facturacion',
            'ferreteria_promociones',
            'autogestion_apariencia',
        ],
    ];

    // ------------------------------------------------------------------------
    // Reglas de negocio de páginas por giro y estado efectivo de licencia
    // ------------------------------------------------------------------------

    /**
     * Devuelve el arreglo asociativo `clave => etiqueta` de páginas válidas
     * para el giro indicado.
     *
     * @return array<string, string>
     */
    public static function paginasPermitidasParaGiro(string $giro): array
    {
        $claves = self::PAGINAS_POR_GIRO[$giro] ?? array_keys(self::PAGINAS_CATALOGO);
        $resultado = [];

        foreach ($claves as $clave) {
            if (isset(self::PAGINAS_CATALOGO[$clave])) {
                $resultado[$clave] = self::PAGINAS_CATALOGO[$clave];
            }
        }

        return $resultado;
    }

    /**
     * Evalúa el estado efectivo de la licencia (`activa`, `gracia` o
     * `suspendida_morosidad`) comparando la fecha actual contra el
     * vencimiento y los días de tolerancia configurados.
     */
    public function evaluarEstadoLicenciaEfectivo(): string
    {
        if (! $this->fecha_vencimiento_licencia) {
            return $this->estado_licencia ?: 'activa';
        }

        $hoy = Carbon::today();
        $vencimiento = Carbon::parse($this->fecha_vencimiento_licencia)->startOfDay();

        // Aún dentro del periodo vigente
        if ($hoy->lte($vencimiento)) {
            return 'activa';
        }

        $diasVencidos = $vencimiento->diffInDays($hoy);
        $limiteGracia = max(1, (int) ($this->dias_gracia_licencia ?: 30));

        // Suspender automáticamente solo si se supera el periodo de tolerancia
        if ($diasVencidos > $limiteGracia) {
            return 'suspendida_morosidad';
        }

        return 'gracia';
    }

    // ------------------------------------------------------------------------
    // Relaciones Eloquent
    // ------------------------------------------------------------------------

    /**
     * Sucursales registradas para la empresa.
     */
    public function sucursales(): HasMany
    {
        return $this->hasMany(Sucursal::class, 'empresa_id');
    }

    /**
     * Registro de monitoreo de servicio y estado de timbres de la empresa.
     */
    public function monitoreo(): HasOne
    {
        return $this->hasOne(MonitoreoServicioEmpresa::class, 'empresa_id');
    }

    /**
     * Historial de asignaciones de timbres recibidas por la empresa.
     */
    public function asignacionesTimbres(): HasMany
    {
        return $this->hasMany(AsignacionTimbres::class, 'empresa_id');
    }

    /**
     * Facturas emitidas hacia la empresa cliente.
     */
    public function facturas(): HasMany
    {
        return $this->hasMany(FacturaCliente::class, 'empresa_id');
    }
}

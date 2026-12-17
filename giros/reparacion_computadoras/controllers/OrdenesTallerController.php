<?php

/**
 * ============================================================================
 * Controlador de Órdenes del Taller de Computadoras
 * (OrdenesTallerController) — ERP Multitenant (Persistencia en BD)
 * ============================================================================
 * Administra el listado, consulta detallada y actualización transaccional de
 * órdenes de reparación directamente en la base de datos del giro
 * (`erp_reparacion_computadoras`), eliminando la dependencia de archivos JSON:
 * - Validación de roles operativos permitidos (`propietario`, `gerente`,
 *   `subgerente`, `admin`, `administrador`).
 * - Resolución de empresa activa, conexión de BD del giro y lectura/
 *   normalización de órdenes desde base de datos.
 * - Consulta del listado filtrado (`index`) y detalle con equipo de trabajo y
 *   catálogo de refacciones/existencias (`ver`).
 * - Validación de reglas de negocio, transición de estados, autorización de
 *   cotizaciones, consumo de refacciones reservadas y registro en bitácoras e
 *   historial dentro de una transacción (`actualizar`).
 */

namespace Giros\ReparacionComputadoras\Controllers;

use Giros\ReparacionComputadoras\Models\UsuarioTaller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\View\View as ViewContract;

class OrdenesTallerController extends Controller
{
    // ------------------------------------------------------------------------
    // Constantes de roles, conexión y reglas de negocio
    // ------------------------------------------------------------------------

    private const CONEXION_GIRO = 'taller_rep_db';

    private const ROLES_PERMITIDOS = [
        'propietario',
        'gerente',
        'subgerente',
        'tecnico',
        'técnico',
        'admin',
        'administrador',
    ];

    /**
     * Determina si el rol indicado tiene permiso para consultar o gestionar
     * órdenes de reparación.
     */
    protected function rolPermitido(?string $rol): bool
    {
        $limpio = mb_strtolower(trim((string) $rol));
        if ($limpio === '') {
            return false;
        }
        foreach (self::ROLES_PERMITIDOS as $permitido) {
            if ($limpio === $permitido || str_contains($limpio, $permitido)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Obtiene el registro de la empresa vinculada al usuario desde la conexión
     * `mysql`.
     */
    protected function resolverEmpresa($usuario)
    {
        return DB::connection('mysql')
            ->table('empresas')
            ->where('id', $usuario->empresa_id)
            ->first();
    }

    /**
     * Configura y devuelve la conexión de base de datos del giro de
     * reparación de computadoras (`erp_reparacion_computadoras`).
     */
    protected function conexionGiro()
    {
        $dbCfg = config('database.connections.mysql', []);
        $dbCfg['database'] = 'erp_reparacion_computadoras';
        config(['database.connections.' . self::CONEXION_GIRO => $dbCfg]);
        DB::purge(self::CONEXION_GIRO);

        return DB::connection(self::CONEXION_GIRO);
    }

    /**
     * Detecta el nombre de tabla de órdenes existente en la base de datos del giro.
     */
    protected function resolverTablaOrdenes(): string
    {
        $this->conexionGiro();
        $schema = Schema::connection(self::CONEXION_GIRO);

        foreach (['ordenes_reparacion', 'ordenes_taller', 'orden_servicios', 'ordenes'] as $candidata) {
            if ($schema->hasTable($candidata)) {
                return $candidata;
            }
        }

        return 'ordenes_reparacion';
    }

    /**
     * Decodifica de forma segura un arreglo o JSON almacenado en una columna de BD.
     */
    protected function decodificarArreglo(mixed $valor): array
    {
        if (is_array($valor)) {
            return $valor;
        }
        if (! is_string($valor) || trim($valor) === '') {
            return [];
        }
        $decoded = json_decode($valor, true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Normaliza un registro de orden proveniente de BD al formato esperado por
     * las vistas de administración del taller.
     */
    protected function normalizarOrdenFila(object $fila): array
    {
        $id = (int) ($fila->id ?? 0);
        $folio = (string) ($fila->folio ?? ('#' . ($id > 0 ? $id : 'ORD')));

        return [
            'id' => $id,
            'folio' => $folio,
            'cliente_id' => $fila->cliente_id ?? null,
            'cliente_nombre' => (string) ($fila->cliente_nombre ?? $fila->cliente ?? 'Cliente'),
            'cliente_correo' => (string) ($fila->cliente_correo ?? $fila->email ?? ''),
            'equipo_cliente_id' => $fila->equipo_cliente_id ?? null,
            'equipo' => (string) ($fila->equipo ?? $fila->equipo_tipo ?? 'Equipo'),
            'tipo_equipo' => (string) ($fila->tipo_equipo ?? ''),
            'serie' => (string) ($fila->serie ?? $fila->numero_serie ?? ''),
            'servicio' => (string) ($fila->servicio ?? ''),
            'falla' => (string) ($fila->falla ?? $fila->falla_reportada ?? ''),
            'estado' => (string) ($fila->estado ?? 'Recepción'),
            'sucursal_id' => isset($fila->sucursal_id) && $fila->sucursal_id !== '' && $fila->sucursal_id !== null ? (int) $fila->sucursal_id : null,
            'asignado_a_id' => isset($fila->asignado_a_id) && $fila->asignado_a_id !== '' && $fila->asignado_a_id !== null
                ? (int) $fila->asignado_a_id
                : null,
            'asignado_a_nombre' => isset($fila->asignado_a_nombre) && $fila->asignado_a_nombre !== ''
                ? (string) $fila->asignado_a_nombre
                : null,
            'asignado_a_rol' => isset($fila->asignado_a_rol) && $fila->asignado_a_rol !== ''
                ? (string) $fila->asignado_a_rol
                : null,
            'diagnostico' => (string) ($fila->diagnostico ?? ''),
            'costo_estimado' => $fila->costo_estimado ?? null,
            'costo_final' => $fila->costo_final ?? null,
            'fecha_entrega' => $fila->fecha_entrega ?? null,
            'actualizado_en' => (string) ($fila->actualizado_en ?? $fila->updated_at ?? $fila->creado_en ?? now()->format('Y-m-d H:i')),
            'estado_revision_cotizacion' => (string) ($fila->estado_revision_cotizacion ?? 'Sin solicitar'),
            'observacion_revision_cotizacion' => (string) ($fila->observacion_revision_cotizacion ?? ''),
            'autorizacion' => (string) ($fila->autorizacion ?? 'Pendiente'),
            'fecha_autorizacion' => $fila->fecha_autorizacion ?? null,
            'cotizacion_resumen' => (string) ($fila->cotizacion_resumen ?? ''),
            'servicios_sugeridos' => $this->decodificarArreglo($fila->servicios_sugeridos ?? null),
            'motivos_servicios_sugeridos' => $this->decodificarArreglo($fila->motivos_servicios_sugeridos ?? null),
            'cotizacion_items' => $this->decodificarArreglo($fila->cotizacion_items ?? null),
            'articulos_sugeridos' => $this->decodificarArreglo($fila->articulos_sugeridos ?? null),
            'cotizacion_opciones_inventario' => $this->decodificarArreglo($fila->cotizacion_opciones_inventario ?? null),
            'partes_consumidas' => $this->decodificarArreglo($fila->partes_consumidas ?? null),
            'bitacora_orden' => $this->decodificarArreglo($fila->bitacora_orden ?? null),
            'bitacora_equipo' => $this->decodificarArreglo($fila->bitacora_equipo ?? null),
            'historial' => $this->decodificarArreglo($fila->historial ?? null),
        ];
    }

    /**
     * Consulta, deduplica y ordena cronológicamente de forma descendente las
     * órdenes registradas para la empresa desde la base de datos del giro.
     */
    protected function obtenerOrdenesBd(int $empresaId): array
    {
        $conn = $this->conexionGiro();
        $tablaOrdenes = $this->resolverTablaOrdenes();
        $schema = Schema::connection(self::CONEXION_GIRO);

        if (! $schema->hasTable($tablaOrdenes)) {
            return [];
        }

        $query = $conn->table($tablaOrdenes);
        if ($schema->hasColumn($tablaOrdenes, 'empresa_id')) {
            $query->where('empresa_id', $empresaId);
        }

        $filas = $query->orderByDesc('id')->get();
        $ordenes = [];
        $vistos = [];

        foreach ($filas as $fila) {
            $item = $this->normalizarOrdenFila($fila);
            $clave = (string) ($item['folio'] !== '' ? $item['folio'] : $item['id']);
            if (isset($vistos[$clave])) {
                continue;
            }
            $vistos[$clave] = true;
            $ordenes[] = $item;
        }

        usort($ordenes, fn ($a, $b) => strcmp((string) ($b['actualizado_en'] ?? ''), (string) ($a['actualizado_en'] ?? '')));

        return $ordenes;
    }

    /**
     * Carga los usuarios activos del equipo de trabajo de la empresa en la BD
     * del giro.
     */
    protected function obtenerEquipoTrabajo(int $empresaId): array
    {
        $equipoTrabajo = [];

        try {
            $conn = $this->conexionGiro();
            $schema = Schema::connection(self::CONEXION_GIRO);

            if ($schema->hasTable('usuarios_empresa')) {
                $filasEq = $conn->table('usuarios_empresa')
                    ->where('empresa_id', $empresaId)
                    ->where('activo', 1)
                    ->orderBy('id')
                    ->get();

                foreach ($filasEq as $uEq) {
                    $uSucId = isset($uEq->sucursal_id) && $uEq->sucursal_id !== '' && $uEq->sucursal_id !== null
                        ? (int) $uEq->sucursal_id
                        : null;

                    $equipoTrabajo[] = [
                        'id' => (int) ($uEq->id ?? 0),
                        'name' => (string) ($uEq->name ?? $uEq->nombre ?? 'Usuario'),
                        'email' => (string) ($uEq->email ?? ''),
                        'rol_empresa' => (string) ($uEq->rol_empresa ?? $uEq->rol ?? 'usuario'),
                        'sucursal_id' => $uSucId,
                    ];
                }
            }
        } catch (\Throwable $e) {
        }

        return $equipoTrabajo;
    }

    // ------------------------------------------------------------------------
    // Listado y consulta detallada de órdenes
    // ------------------------------------------------------------------------

    /**
     * Muestra el detalle de una orden por folio o identificador desde BD,
     * cargando el equipo de trabajo y el catálogo de refacciones con
     * existencias disponibles.
     */
    public function ver(Request $request, string $folio, ?string $folioReal = null): ViewContract|RedirectResponse
    {
        if ($folioReal !== null && $folioReal !== '') {
            $folio = $folioReal;
        }
        View::addNamespace('taller_computadoras', base_path('giros/reparacion_computadoras/views'));

        /** @var UsuarioTaller $usuario */
        $usuario = $request->attributes->get('usuario_taller');

        if (! $this->rolPermitido($usuario->rol_empresa ?? '')) {
            return redirect()->route('taller.computadoras.dashboard')
                ->with('error', 'Solo propietario, gerente o subgerente pueden administrar órdenes.');
        }

        $empresa = $this->resolverEmpresa($usuario);
        require_once __DIR__ . '/AutogestionTallerController.php';
        $configInternas = AutogestionTallerController::cargarConfiguracionPorAmbitoUsuario((int) $usuario->empresa_id, 'internas', (int) $usuario->id);

        $todas = $this->obtenerOrdenesBd((int) $usuario->empresa_id);
        $orden = null;
        foreach ($todas as $item) {
            if ((string) ($item['folio'] ?? '') === $folio || (string) ($item['id'] ?? '') === $folio) {
                $orden = $item;
                break;
            }
        }

        if (! $orden) {
            return redirect()->route('taller.computadoras.ordenes')
                ->with('error', "No se encontró la orden {$folio}.");
        }

        $equipoTrabajo = $this->obtenerEquipoTrabajo((int) $usuario->empresa_id);

        // Cargar productos de inventario con stock disponible y categoría inferida
        $productosInventario = [];
        try {
            $connTaller = $this->conexionGiro();
            $schemaTaller = Schema::connection(self::CONEXION_GIRO);

            $stockPorProd = [];
            if ($schemaTaller->hasTable('existencias_almacen_taller')) {
                foreach ($connTaller->table('existencias_almacen_taller')->get() as $ex) {
                    $pid = (int) ($ex->producto_id ?? 0);
                    $disp = max(0.0, (float) ($ex->cantidad_actual ?? 0) - (float) ($ex->cantidad_reservada ?? 0));
                    $stockPorProd[$pid] = ($stockPorProd[$pid] ?? 0.0) + $disp;
                }
            }

            $catsPorId = [];
            $tablaCats = $schemaTaller->hasTable('categorias_taller')
                ? 'categorias_taller'
                : ($schemaTaller->hasTable('categorias_refacciones') ? 'categorias_refacciones' : null);

            if ($tablaCats !== null) {
                foreach ($connTaller->table($tablaCats)->get() as $c) {
                    $catsPorId[(int) ($c->id ?? 0)] = (string) ($c->nombre ?? 'General');
                }
            }

            if ($schemaTaller->hasTable('productos_taller')) {
                $qProds = $connTaller->table('productos_taller')->where('activo', 1);
                if ($schemaTaller->hasColumn('productos_taller', 'empresa_id')) {
                    $qProds->where('empresa_id', (int) $usuario->empresa_id);
                }
                foreach ($qProds->orderBy('nombre')->get() as $pr) {
                    $pid = (int) $pr->id;
                    $catId = (int) ($pr->categoria_id ?? 0);
                    $catNom = trim((string) ($catsPorId[$catId] ?? ''));
                    if ($catNom === '') {
                        $nomLower = mb_strtolower((string) ($pr->nombre ?? ''));
                        if (str_contains($nomLower, 'ram') || str_contains($nomLower, 'ddr')) {
                            $catNom = 'Memorias RAM';
                        } elseif (str_contains($nomLower, 'ssd') || str_contains($nomLower, 'hdd') || str_contains($nomLower, 'disco') || str_contains($nomLower, 'nvme')) {
                            $catNom = 'Discos Duros y Almacenamiento';
                        } elseif (str_contains($nomLower, 'cargador') || str_contains($nomLower, 'bater') || str_contains($nomLower, 'pasta') || str_contains($nomLower, 'cooler') || str_contains($nomLower, 'ventilador')) {
                            $catNom = 'Energía, Enfriamiento y Accesorios';
                        } elseif (str_contains($nomLower, 'pantalla') || str_contains($nomLower, 'display') || str_contains($nomLower, 'lcd')) {
                            $catNom = 'Pantallas y Display';
                        } else {
                            $catNom = 'General / Otros';
                        }
                    }
                    $productosInventario[] = [
                        'id' => $pid,
                        'sku' => (string) ($pr->sku ?? ''),
                        'nombre' => (string) ($pr->nombre ?? ''),
                        'categoria' => $catNom,
                        'precio_venta' => round((float) ($pr->precio_venta ?? 0), 2),
                        'stock_disponible' => round((float) ($stockPorProd[$pid] ?? 0), 2),
                    ];
                }
            }
        } catch (\Throwable $e) {
        }

        $esGarantiaDetalle = str_contains(mb_strtolower((string) ($orden['servicio'] ?? '')), 'garantía')
            || str_contains(mb_strtolower((string) ($orden['servicio'] ?? '')), 'garantia')
            || str_contains(mb_strtolower((string) ($orden['falla_reportada'] ?? '')), '[garantía')
            || str_contains(mb_strtolower((string) ($orden['falla_reportada'] ?? '')), '[garantia')
            || str_starts_with(strtoupper((string) ($orden['folio'] ?? '')), 'ORD-GAR-');

        $estadosGarantiaExclusivos = [
            'Recepción por garantía',
            'Diagnóstico por garantía',
            'En reparación por garantía',
            'Listo para entrega por garantía',
            'Entregado por garantía',
        ];

        $estadosDisponibles = $esGarantiaDetalle
            ? $estadosGarantiaExclusivos
            : ['Recepción', 'Diagnóstico', 'En reparación', 'Listo para entrega', 'Entregada'];

        return view('taller_computadoras::orden_detalle', [
            'configInternas' => $configInternas,
            'usuario' => $usuario,
            'empresa' => $empresa,
            'orden' => $orden,
            'equipoTrabajo' => $equipoTrabajo,
            'productosInventario' => $productosInventario,
            'estadosDisponibles' => $estadosDisponibles,
            'esGarantiaDetalle' => $esGarantiaDetalle,
        ]);
    }

    /**
     * Lista las órdenes de la empresa desde BD aplicando filtros de estado y
     * búsqueda textual, junto con los miembros activos del equipo de trabajo.
     */
    public function index(Request $request): ViewContract|RedirectResponse
    {
        View::addNamespace('taller_computadoras', base_path('giros/reparacion_computadoras/views'));

        /** @var UsuarioTaller $usuario */
        $usuario = $request->attributes->get('usuario_taller');

        if (! $this->rolPermitido($usuario->rol_empresa ?? '')) {
            return redirect()->route('taller.computadoras.dashboard')
                ->with('error', 'Solo propietario, gerente o subgerente pueden gestionar las órdenes solicitadas.');
        }

        $empresa = $this->resolverEmpresa($usuario);

        require_once __DIR__ . '/AutogestionTallerController.php';
        $configInternas = AutogestionTallerController::cargarConfiguracionPorAmbitoUsuario((int) $usuario->empresa_id, 'internas', (int) $usuario->id);

        $todas = $this->obtenerOrdenesBd((int) $usuario->empresa_id);
        $filtroEstado = trim((string) $request->query('estado', ''));
        $busqueda = mb_strtolower(trim((string) $request->query('q', '')));

        $hoyFecha = now()->toDateString();
        $turnoAbierto = \Giros\ReparacionComputadoras\Controllers\TurnosCajaTallerController::turnoAbiertoParaAlmacen(null, (int) $usuario->empresa_id);
        $inicioTurno = $turnoAbierto && !empty($turnoAbierto->abierto_en) ? substr((string)$turnoAbierto->abierto_en, 0, 10) : $hoyFecha;

        $ordenesFiltradas = array_values(array_filter($todas, function ($o) use ($filtroEstado, $busqueda, $hoyFecha, $inicioTurno, $turnoAbierto) {
            $estadoNorm = mb_strtolower(trim((string) ($o['estado'] ?? '')));

            if ($filtroEstado !== '') {
                $filtroNorm = str_replace('_', ' ', mb_strtolower(trim($filtroEstado)));
                $estadoEspacio = str_replace('_', ' ', $estadoNorm);
                if ($estadoNorm !== mb_strtolower($filtroEstado) && $estadoEspacio !== $filtroNorm) {
                    return false;
                }
            }
            if ($busqueda !== '') {
                $texto = mb_strtolower(
                    ($o['folio'] ?? '') . ' ' .
                    ($o['cliente_nombre'] ?? '') . ' ' .
                    ($o['equipo'] ?? '') . ' ' .
                    ($o['servicio'] ?? '') . ' ' .
                    ($o['falla'] ?? '')
                );
                if (! str_contains($texto, $busqueda)) {
                    return false;
                }
            }

            return true;
        }));

        $equipoTrabajo = $this->obtenerEquipoTrabajo((int) $usuario->empresa_id);

                $esPropietarioOrdenes = strtoupper(trim((string) ($usuario->rol_empresa ?? ''))) === 'PROPIETARIO';
        $sucursalesOrdenes = $this->obtenerSucursalesOrdenes((int) $usuario->empresa_id);
        $mapaSucursales = [];
        foreach ($sucursalesOrdenes as $sItem) {
            $mapaSucursales[(int) $sItem['id']] = (string) $sItem['nombre'];
        }
        $sucursalDefaultId = $sucursalesOrdenes[0]['id'] ?? 5;

        foreach ($todas as &$ordItem) {
            $sid = isset($ordItem['sucursal_id']) && $ordItem['sucursal_id'] !== null && $ordItem['sucursal_id'] !== ''
                ? (int) $ordItem['sucursal_id']
                : (int) $sucursalDefaultId;
            $ordItem['sucursal_id'] = $sid;
            $ordItem['sucursal_nombre'] = $mapaSucursales[$sid] ?? 'Sucursal Matriz';
        }
        unset($ordItem);

        $sucursalUsuarioOrdenes = ! empty($usuario->sucursal_id)
            ? (string) ((int) $usuario->sucursal_id)
            : (string) $sucursalDefaultId;
        $filtroSucursal = $esPropietarioOrdenes
            ? trim((string) $request->query('sucursal_id', ''))
            : $sucursalUsuarioOrdenes;

        foreach ($ordenesFiltradas as &$ordFilt) {
            $sid = isset($ordFilt['sucursal_id']) && $ordFilt['sucursal_id'] !== null && $ordFilt['sucursal_id'] !== ''
                ? (int) $ordFilt['sucursal_id']
                : $sucursalDefaultId;
            $ordFilt['sucursal_id'] = $sid;
            $ordFilt['sucursal_nombre'] = $mapaSucursales[$sid] ?? ($sid === 7 ? 'Sucursal Norte' : 'Sucursal Matriz');
        }
        unset($ordFilt);

        if ($filtroSucursal !== '') {
            $ordenesFiltradas = array_values(array_filter($ordenesFiltradas, function ($o) use ($filtroSucursal) {
                return (string) ($o['sucursal_id'] ?? '') === $filtroSucursal;
            }));
        }

        return view('taller_computadoras::ordenes', [
            'configInternas' => $configInternas,
            'usuario' => $usuario,
            'empresa' => $empresa,
            'ordenes' => $ordenesFiltradas,
            'totalOrdenes' => count($todas),
            'filtroEstado' => $filtroEstado,
            'filtroSucursal' => $filtroSucursal,
            'sucursales' => $sucursalesOrdenes,
            'esPropietario' => $esPropietarioOrdenes,
            'busqueda' => $request->query('q', ''),
            'equipoTrabajo' => $equipoTrabajo,
        ]);
    }

    // ------------------------------------------------------------------------
    // Reglas de validación y actualización transaccional en BD
    // ------------------------------------------------------------------------

    /**
     * Indica si el costo estimado/final cambió respecto al valor anterior.
     */
    private function costoCambio(mixed $actual, mixed $nuevo): bool
    {
        if ($actual === null || $actual === '') {
            return $nuevo !== null && $nuevo !== '';
        }
        if ($nuevo === null || $nuevo === '') {
            return true;
        }

        return round((float) $actual, 2) !== round((float) $nuevo, 2);
    }

    /**
     * Valida las reglas de negocio y actualiza una orden en base de datos de
     * forma transaccional (asignación de responsable, estado, diagnóstico,
     * costo, cotización, servicios y artículos sugeridos, consumo de
     * inventario y bitácoras/historial).
     */
    public function actualizar(Request $request, string $folio): RedirectResponse
    {
        /** @var UsuarioTaller $usuario */
        $usuario = $request->attributes->get('usuario_taller');

        if (! $this->rolPermitido($usuario->rol_empresa ?? '')) {
            return ['tipo' => 'error', 'mensaje' => 'No tienes permiso para actualizar órdenes.'];
        }

        $datos = $request->validate([
            'estado' => ['required', 'string', 'max:60'],
            'asignado_a_id' => ['nullable'],
            'estado_revision_cotizacion' => ['nullable', 'string', 'max:60'],
            'observacion_revision_cotizacion' => ['nullable', 'string', 'max:1000'],
            'diagnostico' => ['nullable', 'string', 'max:1500'],
            'costo_estimado' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'accion_orden' => ['nullable', 'string', 'max:500'],
            'accion_equipo' => ['nullable', 'string', 'max:500'],
            'nota' => ['nullable', 'string', 'max:500'],
        ]);

        $empresaId = (int) $usuario->empresa_id;
        $ahora = now()->format('Y-m-d H:i');
        $conn = $this->conexionGiro();
        $tablaOrdenes = $this->resolverTablaOrdenes();
        $schema = Schema::connection(self::CONEXION_GIRO);

        if (! $schema->hasTable($tablaOrdenes)) {
            return ['tipo' => 'error', 'mensaje' => 'No existe la tabla de órdenes en la base de datos del giro.'];
        }

        $equipoTrabajo = $this->obtenerEquipoTrabajo($empresaId);
        $columnasValidas = array_flip($schema->getColumnListing($tablaOrdenes));

        $resultado = $conn->transaction(function () use (
            $conn,
            $schema,
            $tablaOrdenes,
            $columnasValidas,
            $request,
            $datos,
            $usuario,
            $empresaId,
            $folio,
            $ahora,
            $equipoTrabajo
        ) {
            $query = $conn->table($tablaOrdenes);
            if ($schema->hasColumn($tablaOrdenes, 'empresa_id')) {
                $query->where('empresa_id', $empresaId);
            }

            $fila = $query->where(function ($q) use ($folio) {
                $q->where('folio', $folio);
                if (ctype_digit($folio)) {
                    $q->orWhere('id', (int) $folio);
                }
            })->lockForUpdate()->first();

            if (! $fila) {
                return ['tipo' => 'error', 'mensaje' => "No se encontró la orden {$folio} para actualizar."];
            }

            $ord = $this->normalizarOrdenFila($fila);
            $huboCambios = false;
            $partesHistorial = [];

            // 1. Actualización de responsable asignado (o asignación exclusiva)
            if ($request->exists('asignado_a_id') || $request->boolean('solo_asignacion')) {
                $rawAsig = $request->input('asignado_a_id');
                $nuevoAsigId = ($rawAsig !== null && $rawAsig !== '') ? (int) $rawAsig : null;
                $asigActualId = $ord['asignado_a_id'];

                if ($nuevoAsigId !== $asigActualId || $request->boolean('solo_asignacion')) {
                    $nomAsig = null;
                    $rolAsig = null;
                    if ($nuevoAsigId !== null) {
                        foreach ($equipoTrabajo as $mEq) {
                            if ((int) ($mEq['id'] ?? 0) === $nuevoAsigId) {
                                $nomAsig = (string) ($mEq['name'] ?? '');
                                $rolAsig = (string) ($mEq['rol_empresa'] ?? '');
                                break;
                            }
                        }
                    }

                    $ord['asignado_a_id'] = $nuevoAsigId;
                    $ord['asignado_a_nombre'] = $nomAsig;
                    $ord['asignado_a_rol'] = $rolAsig;
                    $ord['actualizado_en'] = $ahora;

                    if ($request->boolean('solo_asignacion')) {
                        $ord['historial'][] = [
                            'estado' => $ord['estado'] ?? 'Recepción',
                            'nota' => 'Responsable asignado: ' . ($nomAsig ?: 'Sin asignar') . ' (' . ($usuario->name ?? 'Taller') . ')',
                            'fecha' => $ahora,
                        ];

                        $payloadSoloAsig = array_intersect_key([
                            'asignado_a_id' => $ord['asignado_a_id'],
                            'asignado_a_nombre' => $ord['asignado_a_nombre'],
                            'asignado_a_rol' => $ord['asignado_a_rol'],
                            'evidencias_entrega' => json_encode($ord['evidencias_entrega'] ?? [], JSON_UNESCAPED_UNICODE),
                'evidencias_fotos' => json_encode($ord['evidencias_fotos'] ?? [], JSON_UNESCAPED_UNICODE),
                'actualizado_en' => $ord['actualizado_en'],
                            'historial' => json_encode($ord['historial'], JSON_UNESCAPED_UNICODE),
                            'updated_at' => now(),
                        ], $columnasValidas);

                        $conn->table($tablaOrdenes)->where('id', (int) $fila->id)->update($payloadSoloAsig);

                        return ['tipo' => 'status', 'mensaje' => 'Responsable actualizado: ' . ($nomAsig ?: 'Sin asignar') . '.'];
                    }

                    $huboCambios = true;
                }
            }

            // 2. Validación de transiciones de estado y reglas de cotización
            $estadoActual = (string) ($ord['estado'] ?? 'Recepción');
            $estadoActualNorm = mb_strtolower(trim($estadoActual));
            $estadoNuevo = trim((string) $datos['estado']);
            $estadoNuevoNorm = mb_strtolower($estadoNuevo);

            if (in_array($estadoActualNorm, ['entregado', 'entregada', 'cancelado', 'cancelada'], true)) {
                return ['tipo' => 'error', 'mensaje' => 'No se puede modificar una orden en estado final (' . $estadoActual . ').'];
            }

            $diagnosticoNuevo = array_key_exists('diagnostico', $datos)
                ? trim((string) ($datos['diagnostico'] ?? ''))
                : trim((string) ($ord['diagnostico'] ?? ''));

            $costoNuevo = (array_key_exists('costo_estimado', $datos) && $datos['costo_estimado'] !== null && $datos['costo_estimado'] !== '')
                ? round((float) $datos['costo_estimado'], 2)
                : ($ord['costo_estimado'] ?? null);

            $esListo = str_contains($estadoNuevoNorm, 'listo') || str_contains($estadoNuevoNorm, 'lista');
        if ($esListo && ! str_contains($estadoActualNorm, 'listo') && ! str_contains($estadoActualNorm, 'lista')) {
                        $fotosNuevas = static::contarFotosSubidasEnRequest($request);
            $folioLimpioVal = preg_replace('/[^A-Za-z0-9_-]/', '_', $folio) ?: 'orden';
            $dirVal = storage_path("app/giros/reparacion_computadoras/evidencias/{$folioLimpioVal}");
            $fotosPreviasCount = 0;
            if (is_dir($dirVal)) {
                $itVal = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dirVal, \RecursiveDirectoryIterator::SKIP_DOTS));
                foreach ($itVal as $fVal) {
                    if ($fVal->isFile() && preg_match('/\.(jpe?g|png|webp|gif)$/i', $fVal->getFilename())) {
                        $fotosPreviasCount++;
                    }
                }
            }
            $totalFotosDisponibles = $fotosPreviasCount + $fotosNuevas;
            if ($totalFotosDisponibles < 4) {
                return back()->with('error', 'Debes contar con al menos 4 fotografías de evidencia antes de pasarlo a "Listo para entrega" (guardadas: ' . $fotosPreviasCount . ', nuevas en este envío: ' . $fotosNuevas . ').');
            }
        }
            $esEntregado = ! $esListo && str_contains($estadoNuevoNorm, 'entreg');
            $esCancelada = str_contains($estadoNuevoNorm, 'cancel');
            $esReparacion = str_contains($estadoNuevoNorm, 'repar');
            $esEsperaAut = str_contains($estadoNuevoNorm, 'espera de autorizaci');
            $esPruebas = str_contains($estadoNuevoNorm, 'prueba');
            $esRecepcionODiag = str_contains($estadoActualNorm, 'recep') || str_contains($estadoActualNorm, 'diagn');

            $revActual = (string) ($ord['estado_revision_cotizacion'] ?? 'Sin solicitar');
            $revNueva = trim((string) ($datos['estado_revision_cotizacion'] ?? $revActual));
            $revNuevaNorm = mb_strtolower($revNueva);
            $obsRevNueva = trim((string) ($datos['observacion_revision_cotizacion'] ?? ($ord['observacion_revision_cotizacion'] ?? '')));

            if ($revNuevaNorm === 'rechazada' && $obsRevNueva === '') {
                return ['tipo' => 'error', 'mensaje' => 'Debes indicar la observación al rechazar la revisión de cotización.'];
            }

            if (in_array($revNuevaNorm, ['pendiente', 'aprobada'], true)) {
                if ($diagnosticoNuevo === '' || mb_strtolower($diagnosticoNuevo) === 'pendiente de revisión técnica en taller.') {
                    return ['tipo' => 'error', 'mensaje' => 'Debes registrar el diagnóstico antes de enviar o aprobar la revisión de cotización.'];
                }
                if ($costoNuevo === null || $costoNuevo === '') {
                    return ['tipo' => 'error', 'mensaje' => 'Debes registrar el costo estimado antes de enviar o aprobar la revisión de cotización.'];
                }
            }

            $accionOrdenTxt = trim((string) ($datos['accion_orden'] ?? ''));
            $accionEquipoTxt = trim((string) ($datos['accion_equipo'] ?? ''));
            $notaTxt = trim((string) ($datos['nota'] ?? ''));
            $tieneTexto = ($accionOrdenTxt !== '' || $accionEquipoTxt !== '' || $notaTxt !== '');

            if ($esCancelada && ! $tieneTexto) {
                return ['tipo' => 'error', 'mensaje' => 'Debes indicar el motivo de la cancelación (en acción de orden, equipo o nota) antes de cancelar la orden.'];
            }

            $esOrdenGarantiaFlujo = str_contains(mb_strtolower((string) ($ord['servicio'] ?? '')), 'garantía')
                || str_contains(mb_strtolower((string) ($ord['servicio'] ?? '')), 'garantia')
                || str_contains(mb_strtolower((string) ($ord['falla_reportada'] ?? '')), '[garantía')
                || str_contains(mb_strtolower((string) ($ord['falla_reportada'] ?? '')), '[garantia')
                || str_starts_with(strtoupper((string) ($folio ?? ($ord['folio'] ?? ''))), 'ORD-GAR-');

            if ($esOrdenGarantiaFlujo && ($esReparacion || $esListo || $esEntregado)) {
                $ord['autorizacion'] = 'Garantía';
            }

            if (($esReparacion || $esListo || $esEntregado) && ! $esOrdenGarantiaFlujo && isset($ord['autorizacion'])) {
                $resCotNorm = mb_strtolower(trim((string) ($ord['cotizacion_resumen'] ?? '')));
                if (str_starts_with($resCotNorm, 'aceptados:')) {
                    $ord['autorizacion'] = 'Autorizada';
                }
                $autNorm = mb_strtolower(trim((string) $ord['autorizacion']));
                if (in_array($autNorm, ['rechazada', 'rechazado', 'pendiente'], true)) {
                    return ['tipo' => 'error', 'mensaje' => 'La orden requiere autorización vigente del cliente antes de pasar a "' . $estadoNuevo . '" (estado de autorización: ' . $ord['autorizacion'] . ').'];
                }
            }

            if ($esListo || $esEntregado) {
                if ($diagnosticoNuevo === '' || mb_strtolower($diagnosticoNuevo) === 'pendiente de revisión técnica en taller.') {
                    return ['tipo' => 'error', 'mensaje' => 'Debes registrar un diagnóstico técnico antes de marcar la orden como "' . $estadoNuevo . '".'];
                }
                if ($costoNuevo === null || $costoNuevo === '') {
                    return ['tipo' => 'error', 'mensaje' => 'Debes registrar el costo estimado/final antes de marcar la orden como "' . $estadoNuevo . '".'];
                }
            }

            if ($esEntregado) {
                $estActualEsListo = str_contains($estadoActualNorm, 'listo') || str_contains($estadoActualNorm, 'lista');
                if (! $estActualEsListo) {
                    return ['tipo' => 'error', 'mensaje' => 'Solo una orden en estado "Listo para entrega" puede marcarse como "' . $estadoNuevo . '".'];
                }
            }

            // 3. Servicios y artículos sugeridos para cotización
            $cambioEstado = $estadoActualNorm !== $estadoNuevoNorm;
            $cambioDiag = (string) ($ord['diagnostico'] ?? '') !== $diagnosticoNuevo;
            $cambioCosto = $this->costoCambio($ord['costo_estimado'] ?? null, $costoNuevo);
            $cambioRev = mb_strtolower($revActual) !== $revNuevaNorm || (string) ($ord['observacion_revision_cotizacion'] ?? '') !== $obsRevNueva;

            $rawSrvInput = $request->has('servicios_sugeridos') ? $request->input('servicios_sugeridos', []) : ($datos['servicios_sugeridos'] ?? []);
            $sugeridosSel = array_values(array_unique(array_filter(array_map('trim', (array) $rawSrvInput))));
            $sugeridosPrev = array_values(array_unique(array_filter(array_map('trim', (array) ($ord['servicios_sugeridos'] ?? [])))));

            $motivosRaw = is_array($datos['motivos_servicios_sugeridos'] ?? null) ? $datos['motivos_servicios_sugeridos'] : [];
            $motivosLimpios = [];
            foreach ($motivosRaw as $kSrv => $mTxt) {
                $mTrim = trim((string) $mTxt);
                if ($mTrim !== '') {
                    $motivosLimpios[(string) $kSrv] = $mTrim;
                }
            }
            $motivosPrev = is_array($ord['motivos_servicios_sugeridos'] ?? null) ? $ord['motivos_servicios_sugeridos'] : [];
            $cambioSugeridos = ($sugeridosSel !== $sugeridosPrev) || ($motivosLimpios !== $motivosPrev);

            $articulosSelRaw = is_array($request->input('articulos_sugeridos')) ? $request->input('articulos_sugeridos') : [];
            $motivosArtRaw = is_array($request->input('motivos_articulos_sugeridos')) ? $request->input('motivos_articulos_sugeridos') : [];
            $articulosLimpios = [];
            $totalArticulosSugeridos = 0.0;

            foreach ($articulosSelRaw as $kArt => $valArt) {
                if (! $valArt) {
                    continue;
                }
                $partes = explode('|', (string) $valArt);
                $artId = (int) ($partes[0] ?? $kArt);
                $artNom = trim((string) ($partes[1] ?? 'Artículo de inventario'));
                $artPrecio = round((float) ($partes[2] ?? 0), 2);
                $artCant = max(1, (int) ($request->input("cant_articulo_{$artId}", 1)));
                $artMot = trim((string) ($motivosArtRaw[$artId] ?? ''));
                $subArt = round($artPrecio * $artCant, 2);

                if ($artNom !== '') {
                    $articulosLimpios[] = [
                        'producto_id' => $artId,
                        'nombre' => $artNom,
                        'precio' => $artPrecio,
                        'cantidad' => $artCant,
                        'subtotal' => $subArt,
                        'motivo' => $artMot,
                    ];
                    $totalArticulosSugeridos = round($totalArticulosSugeridos + $subArt, 2);
                }
            }

            $articulosPrev = is_array($ord['articulos_sugeridos'] ?? null) ? $ord['articulos_sugeridos'] : [];
            if ($articulosLimpios !== $articulosPrev) {
                $ord['articulos_sugeridos'] = $articulosLimpios;
                $huboCambios = true;
            }
            if ($totalArticulosSugeridos > 0 && ($costoNuevo === null || (float) $costoNuevo <= 0)) {
                $costoNuevo = $totalArticulosSugeridos;
                $cambioCosto = true;
            }

            if (! empty($sugeridosSel) && ($sugeridosSel !== $sugeridosPrev || empty($ord['cotizacion_items']))) {
                $cambioSugeridos = true;
                $huboCambios = true;
            }
            if (! empty($articulosLimpios) && $articulosLimpios !== $articulosPrev) {
                $huboCambios = true;
            }

            if ($cambioSugeridos) {
                $ord['servicios_sugeridos'] = $sugeridosSel;
                $ord['motivos_servicios_sugeridos'] = $motivosLimpios;
                $itemsCot = [];
                foreach ($sugeridosSel as $srvLabel) {
                    $precioParse = 0.0;
                    if (preg_match('/\(\$([0-9]+(?:\.[0-9]{1,2})?)\)/', $srvLabel, $mPr)) {
                        $precioParse = (float) $mPr[1];
                    }
                    $itemsCot[] = [
                        'servicio' => $srvLabel,
                        'precio' => $precioParse,
                        'motivo' => $motivosLimpios[$srvLabel] ?? '',
                        'decision' => 'pendiente',
                    ];
                }
                $ord['cotizacion_items'] = $itemsCot;
                $ord['cotizacion_resumen'] = '';

                $resumenSrv = [];
                foreach ($sugeridosSel as $srvLabel) {
                    $mDet = $motivosLimpios[$srvLabel] ?? '';
                    $resumenSrv[] = $mDet !== '' ? "{$srvLabel} [Motivo: {$mDet}]" : $srvLabel;
                }
                $partesHistorial[] = 'Servicios sugeridos: ' . (! empty($resumenSrv) ? implode(' | ', $resumenSrv) : 'ninguno');
                $huboCambios = true;
            }

            $fotosSubidasCount = static::contarFotosSubidasEnRequest($request);
            $tieneCroquisB64 = trim((string) $request->input('croquis_evidencia_b64', '')) !== '';
            if ($fotosSubidasCount > 0 || $tieneCroquisB64) {
                $huboCambios = true;
            }

            if (! $cambioEstado && ! $cambioDiag && ! $cambioCosto && ! $cambioRev && ! $tieneTexto && ! $huboCambios) {
                return ['tipo' => 'status', 'mensaje' => 'Sin cambios detectados en la orden ' . $folio . '.'];
            }

            // 4. Aplicación de revisión de cotización, espera de autorización y consumo de inventario
            if ($cambioRev) {
                $ord['estado_revision_cotizacion'] = $revNueva;
                $ord['observacion_revision_cotizacion'] = $obsRevNueva;
                if ($revNuevaNorm === 'aprobada' && ! $cambioEstado && ! $esEntregado && ! $esCancelada) {
                    $estadoNuevo = 'En espera de autorización';
                    $estadoNuevoNorm = mb_strtolower($estadoNuevo);
                    $ord['estado'] = $estadoNuevo;
                    $ord['autorizacion'] = 'Pendiente';
                    $cambioEstado = true;
                }
                $huboCambios = true;
            }

            if ($esEsperaAut && ($ord['autorizacion'] ?? '') !== 'Autorizada') {
                $ord['autorizacion'] = 'Pendiente';
                $huboCambios = true;
            }

            $tieneCostoSugerido = ($costoNuevo !== null && $costoNuevo !== '' && (float) $costoNuevo > 0);
            $disparaEsperaAut = $esRecepcionODiag
                && ! $esCancelada
                && ! $esEntregado
                && ! $esListo
                && ! $esReparacion
                && ! $esPruebas
                && (! empty($sugeridosSel) || ($cambioCosto && $tieneCostoSugerido));

            if ($disparaEsperaAut) {
                if (! empty($sugeridosSel)) {
                    $itemsTmp = [];
                    foreach ($sugeridosSel as $sLbl) {
                        $prTmp = 0.0;
                        if (preg_match('/\(\$([0-9]+(?:\.[0-9]{1,2})?)\)/', $sLbl, $mTmp)) {
                            $prTmp = (float) $mTmp[1];
                        }
                        $itemsTmp[] = [
                            'servicio' => $sLbl,
                            'precio' => $prTmp,
                            'motivo' => $motivosLimpios[$sLbl] ?? '',
                            'decision' => 'pendiente',
                        ];
                    }
                    $ord['servicios_sugeridos'] = $sugeridosSel;
                    $ord['motivos_servicios_sugeridos'] = $motivosLimpios;
                    $ord['cotizacion_items'] = $itemsTmp;
                } elseif (empty($ord['cotizacion_items']) && $tieneCostoSugerido) {
                    $ord['cotizacion_items'] = [[
                        'servicio' => 'Servicio técnico sugerido ($' . number_format((float) $costoNuevo, 2) . ')',
                        'precio' => round((float) $costoNuevo, 2),
                        'motivo' => $diagnosticoNuevo !== '' ? $diagnosticoNuevo : 'Cotización sugerida tras diagnóstico técnico',
                        'decision' => 'pendiente',
                    ]];
                }

                $estadoNuevo = 'En espera de autorización';
                $estadoNuevoNorm = mb_strtolower($estadoNuevo);
                $cambioEstado = ($estadoActualNorm !== $estadoNuevoNorm);
                $ord['estado'] = $estadoNuevo;
                $ord['autorizacion'] = 'Pendiente';
                $ord['cotizacion_resumen'] = '';
                $huboCambios = true;
            }

            $esAvanceTecnico = $esReparacion || $esPruebas || $esListo || $esEntregado;
            if ($esAvanceTecnico && ! empty($ord['cotizacion_opciones_inventario']) && is_array($ord['cotizacion_opciones_inventario'])) {
                require_once __DIR__ . '/../services/CotizacionReservaInventarioTallerService.php';
                $srvRes = new \Giros\ReparacionComputadoras\Services\CotizacionReservaInventarioTallerService();
                $resConsumo = $srvRes->consumirOpcionElegidaAlAvanzarOrden(
                    (string) ($ord['folio'] ?? $folio),
                    $ord['cotizacion_opciones_inventario'],
                    $usuario,
                    $empresaId
                );
                $ord['cotizacion_opciones_inventario'] = $resConsumo['opciones'];
                if (! empty($resConsumo['consumidos'])) {
                    $ord['partes_consumidas'] = array_merge(
                        is_array($ord['partes_consumidas'] ?? null) ? $ord['partes_consumidas'] : [],
                        $resConsumo['consumidos']
                    );
                    $partesHistorial[] = 'Refacciones consumidas: ' . implode(', ', array_map(
                        fn ($c) => ($c['producto_nombre'] ?? 'Refacción') . ' x' . ($c['cantidad'] ?? '1'),
                        $resConsumo['consumidos']
                    ));
                }
            }

            if ($cambioEstado) {
                $ord['estado'] = $estadoNuevo;
                $huboCambios = true;
            }
            if ($cambioDiag) {
                $ord['diagnostico'] = $diagnosticoNuevo;
                $huboCambios = true;
            }
            if ($cambioCosto) {
                $ord['costo_estimado'] = $costoNuevo;
                if ($esListo || $esEntregado) {
                    $ord['costo_final'] = $costoNuevo;
                }
                $huboCambios = true;
            }
            if ($esEntregado && empty($ord['fecha_entrega'])) {
                $ord['fecha_entrega'] = now()->format('Y-m-d H:i');
                $huboCambios = true;
            }

            // 5. Registro en bitácoras de orden y equipo e historial general
            $responsable = (string) ($usuario->name ?? $usuario->rol_empresa ?? 'Usuario');

            if ($accionOrdenTxt !== '') {
                $ord['bitacora_orden'][] = [
                    'detalle' => $accionOrdenTxt,
                    'estado' => $ord['estado'],
                    'usuario' => $responsable,
                    'fecha' => $ahora,
                ];
                $huboCambios = true;
            }

            if ($accionEquipoTxt !== '') {
                $ord['bitacora_equipo'][] = [
                    'detalle' => $accionEquipoTxt,
                    'estado' => $ord['estado'],
                    'usuario' => $responsable,
                    'fecha' => $ahora,
                ];
                $huboCambios = true;
            }

            if ($cambioEstado) {
                $partesHistorial[] = 'Estado: ' . $estadoActual . ' → ' . $estadoNuevo;
            }
            if ($cambioDiag) {
                $partesHistorial[] = 'Diagnóstico actualizado';
            }
            if ($cambioCosto) {
                $partesHistorial[] = 'Costo: $' . number_format((float) $costoNuevo, 2);
            }
            if ($accionOrdenTxt !== '') {
                $partesHistorial[] = 'Orden: ' . $accionOrdenTxt;
            }
            if ($accionEquipoTxt !== '') {
                $partesHistorial[] = 'Equipo: ' . $accionEquipoTxt;
            }
            if ($notaTxt !== '') {
                $partesHistorial[] = 'Nota: ' . $notaTxt;
            }

            $notaFinal = ! empty($partesHistorial)
                ? implode(' · ', $partesHistorial) . ' (' . $responsable . ')'
                : 'Seguimiento registrado por ' . $responsable . '.';

            $ord['actualizado_en'] = $ahora;
            $ord['historial'][] = [
                'estado' => $ord['estado'],
                'nota' => $notaFinal,
                'fecha' => $ahora,
            ];

            $evidenciasGuardadasHoy = static::guardarEvidenciasOrden($request, $folio, $estadoNuevo);
            $evPrevEntrega = is_array($ord['evidencias_entrega'] ?? null) ? $ord['evidencias_entrega'] : [];
            $evPrevFotos = is_array($ord['evidencias_fotos'] ?? null) ? $ord['evidencias_fotos'] : [];
            if (! empty($evidenciasGuardadasHoy)) {
                foreach ($evidenciasGuardadasHoy as $evItem) {
                    $evPrevEntrega[] = $evItem;
                    $evPrevFotos[] = $evItem;
                }
                $ord['evidencias_entrega'] = $evPrevEntrega;
                $ord['evidencias_fotos'] = $evPrevFotos;
                $partesHistorial[] = 'Evidencias adjuntas: ' . count($evidenciasGuardadasHoy);
                $huboCambios = true;
            }

            $camposGuardar = [
                'estado' => $ord['estado'],
                'asignado_a_id' => $ord['asignado_a_id'],
                'asignado_a_nombre' => $ord['asignado_a_nombre'],
                'asignado_a_rol' => $ord['asignado_a_rol'],
                'diagnostico' => $ord['diagnostico'],
                'costo_estimado' => $ord['costo_estimado'],
                'costo_final' => $ord['costo_final'],
                'fecha_entrega' => $ord['fecha_entrega'],
                'estado_revision_cotizacion' => $ord['estado_revision_cotizacion'],
                'observacion_revision_cotizacion' => $ord['observacion_revision_cotizacion'],
                'autorizacion' => $ord['autorizacion'],
                'cotizacion_resumen' => $ord['cotizacion_resumen'],
                'servicios_sugeridos' => json_encode($ord['servicios_sugeridos'], JSON_UNESCAPED_UNICODE),
                'motivos_servicios_sugeridos' => json_encode($ord['motivos_servicios_sugeridos'], JSON_UNESCAPED_UNICODE),
                'cotizacion_items' => json_encode($ord['cotizacion_items'], JSON_UNESCAPED_UNICODE),
                'articulos_sugeridos' => json_encode($ord['articulos_sugeridos'], JSON_UNESCAPED_UNICODE),
                'cotizacion_opciones_inventario' => json_encode($ord['cotizacion_opciones_inventario'], JSON_UNESCAPED_UNICODE),
                'partes_consumidas' => json_encode($ord['partes_consumidas'], JSON_UNESCAPED_UNICODE),
                'bitacora_orden' => json_encode($ord['bitacora_orden'], JSON_UNESCAPED_UNICODE),
                'bitacora_equipo' => json_encode($ord['bitacora_equipo'], JSON_UNESCAPED_UNICODE),
                'historial' => json_encode($ord['historial'], JSON_UNESCAPED_UNICODE),
                'evidencias_entrega' => json_encode($ord['evidencias_entrega'] ?? [], JSON_UNESCAPED_UNICODE),
                'evidencias_fotos' => json_encode($ord['evidencias_fotos'] ?? [], JSON_UNESCAPED_UNICODE),
                'actualizado_en' => $ord['actualizado_en'],
                'updated_at' => now(),
            ];

            if ($huboCambios) {
                $payloadUpdate = array_intersect_key($camposGuardar, $columnasValidas);
                $conn->table($tablaOrdenes)->where('id', (int) $fila->id)->update($payloadUpdate);
            }

            return ['tipo' => 'status', 'mensaje' => "Seguimiento guardado para la orden {$folio}."];
        });

        if (($resultado['tipo'] ?? 'status') === 'error') {
            return back()->with('error', $resultado['mensaje']);
        }

        try {
            $filaOrdSync = $conn->table($tablaOrdenes)
                ->where('empresa_id', $empresaId)
                ->where('folio', $folio)
                ->first();

            if ($filaOrdSync) {
                $esGarSync = str_contains(mb_strtolower((string) ($filaOrdSync->servicio ?? '')), 'garantía')
                    || str_contains(mb_strtolower((string) ($filaOrdSync->servicio ?? '')), 'garantia')
                    || str_contains(mb_strtolower((string) ($filaOrdSync->falla_reportada ?? '')), '[garantía')
                    || str_contains(mb_strtolower((string) ($filaOrdSync->falla_reportada ?? '')), '[garantia')
                    || str_starts_with(strtoupper((string) $folio), 'ORD-GAR-');

                if ($esGarSync) {
                    $estadoOrdActual = (string) ($filaOrdSync->estado ?? $datos['estado']);
                    $mGar = [];
                    if (preg_match('/\[GARANT[IÍ]A\s+([A-Z0-9\-]+)/iu', (string) ($filaOrdSync->falla_reportada ?? ''), $mGar)
                        || preg_match('/\(([A-Z0-9\-]+)\)/u', (string) ($filaOrdSync->servicio ?? ''), $mGar)) {
                        $folioGarRef = trim((string) $mGar[1]);
                        $garRow = $conn->table('garantias_servicio_taller')
                            ->where('empresa_id', $empresaId)
                            ->where('folio_garantia', $folioGarRef)
                            ->first();

                        if ($garRow) {
                            $lineaGar = $ahora . ' - ' . $estadoOrdActual . ' (' . ($usuario->name ?? 'Taller') . ')';
                            $bitacoraGar = trim((string) ($garRow->seguimiento_garantia ?? ''));
                            $bitacoraGar = $bitacoraGar !== '' ? ($bitacoraGar . "\n" . $lineaGar) : $lineaGar;

                            $conn->table('garantias_servicio_taller')
                                ->where('id', $garRow->id)
                                ->update([
                                    'estado_garantia' => $estadoOrdActual,
                                    'seguimiento_garantia' => $bitacoraGar,
                                    'updated_at' => now(),
                                ]);
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
        }

        return back()->with('status', $resultado['mensaje']);
    }
    private function obtenerSucursalesOrdenes(int $empresaId): array
    {
        $baseConfig = config('database.connections.' . config('database.default'));
        $baseConfig['database'] = 'erp_reparacion_computadoras';
        config(['database.connections.taller_ord_suc_tmp' => $baseConfig]);

        try {
            $sc = \Illuminate\Support\Facades\Schema::connection('taller_ord_suc_tmp');
            if ($sc->hasTable('sucursales_taller')) {
                $db = \Illuminate\Support\Facades\DB::connection('taller_ord_suc_tmp');
                $q = $db->table('sucursales_taller');
                if ($sc->hasColumn('sucursales_taller', 'empresa_id') && $empresaId > 0) {
                    $q->where('empresa_id', $empresaId);
                }
                if ($sc->hasColumn('sucursales_taller', 'activa')) {
                    $q->where('activa', 1);
                }
                return $q->orderByDesc('es_matriz')->orderBy('id')->get()->map(fn($r) => [
                    'id' => (int) $r->id,
                    'nombre' => (string) ($r->nombre ?? ('Sucursal #' . $r->id)),
                    'codigo' => (string) ($r->codigo ?? ''),
                ])->all();
            }
        } catch (\Throwable $e) {
            // Ignorar si no existe tabla
        }

        return [];
    }
    public function tomarServicio(Request $request, string $folio): RedirectResponse
    {
        $usuario = $this->resolverUsuario($request);
        if (! $usuario || ! $this->rolPermitido($usuario->rol_empresa ?? null)) {
            return redirect()->route('taller.computadoras.login');
        }

        $empresaId = (int) $usuario->empresa_id;
        $this->configurarConexionGiro();
        $conn = DB::connection(self::CONEXION_GIRO);
        $schema = Schema::connection(self::CONEXION_GIRO);

        if ($schema->hasTable('ordenes_reparacion')) {
            $orden = $conn->table('ordenes_reparacion')
                ->where('empresa_id', $empresaId)
                ->where('folio', $folio)
                ->first();

            if ($orden) {
                $update = [
                    'asignado_a_id' => (int) $usuario->id,
                    'asignado_a_nombre' => (string) ($usuario->name ?? 'Técnico'),
                ];
                if ($schema->hasColumn('ordenes_reparacion', 'estado')) {
                    $estActual = mb_strtolower(trim((string) ($orden->estado ?? '')));
                    if (in_array($estActual, ['', 'recibida', 'recibido', 'pendiente', 'en_espera', 'en espera'], true)) {
                        $update['estado'] = 'en_reparacion';
                    }
                }
                if ($schema->hasColumn('ordenes_reparacion', 'updated_at')) {
                    $update['updated_at'] = now();
                }
                $conn->table('ordenes_reparacion')->where('id', (int) $orden->id)->update($update);
            }
        }

        $rutaJson = storage_path("app/giros/reparacion_computadoras/empresa_{$empresaId}_ordenes.json");
        if (file_exists($rutaJson)) {
            $lista = json_decode((string) file_get_contents($rutaJson), true);
            if (is_array($lista)) {
                foreach ($lista as &$item) {
                    if (is_array($item) && (string) ($item['folio'] ?? '') === $folio) {
                        $item['asignado_a_id'] = (int) $usuario->id;
                        $item['asignado_a_nombre'] = (string) ($usuario->name ?? 'Técnico');
                        $estItem = mb_strtolower(trim((string) ($item['estado'] ?? '')));
                        if (in_array($estItem, ['', 'recibida', 'recibido', 'pendiente', 'en_espera', 'en espera'], true)) {
                            $item['estado'] = 'en_reparacion';
                        }
                    }
                }
                unset($item);
                file_put_contents($rutaJson, json_encode(array_values($lista), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            }
        }

        return back()->with('success', "Servicio {$folio} tomado y asignado a " . ($usuario->name ?? 'tu estación') . '.');
    }

    /**
     * Guarda croquis base64 y archivos de evidencia fotográfica para una orden (ingreso / entrega).
     * @return array<int, array<string, string>>
     */
    private static function guardarEvidenciasOrden(\Illuminate\Http\Request $request, string $folio, string $etapa): array
    {
        $guardadas = [];
        $folioLimpio = preg_replace('/[^A-Za-z0-9_-]/', '_', $folio) ?: 'ORDEN';
        $etapaLimpia = preg_replace('/[^a-z0-9_-]/', '_', strtolower($etapa)) ?: 'evidencia';
        $dirRel = "giros/reparacion_computadoras/evidencias/{$folioLimpio}/{$etapaLimpia}";
        $dirAbs = storage_path("app/{$dirRel}");

        if (! is_dir($dirAbs)) {
            @mkdir($dirAbs, 0775, true);
        }

        $croquisRaw = trim((string) $request->input('croquis_evidencia_b64', ''));
        if ($croquisRaw !== '' && preg_match('/^data:image\/(png|jpeg|jpg|webp);base64,(.+)$/is', $croquisRaw, $m)) {
            $ext = strtolower($m[1]) === 'jpeg' ? 'jpg' : strtolower($m[1]);
            $bin = base64_decode($m[2], true);
            if ($bin !== false && strlen($bin) > 200 && strlen($bin) < 6000000) {
                $nombre = "croquis_{$etapaLimpia}_" . date('Ymd_His') . '_' . substr(md5(uniqid('', true)), 0, 6) . ".{$ext}";
                if (@file_put_contents($dirAbs . DIRECTORY_SEPARATOR . $nombre, $bin) !== false) {
                    $guardadas[] = [
                        'tipo' => 'croquis',
                        'etapa' => $etapaLimpia,
                        'ruta' => "{$dirRel}/{$nombre}",
                        'url' => '/giros/reparacion-computadoras/evidencias/' . "{$folioLimpio}/{$etapaLimpia}/{$nombre}",
                        'fecha' => now()->format('Y-m-d H:i'),
                    ];
                }
            }
        }

        foreach (['evidencias_fotos', 'evidencias_recepcion', 'evidencias_entrega'] as $campo) {
            $archivos = $request->file($campo);
            if (! $archivos) {
                continue;
            }
            $lista = is_array($archivos) ? $archivos : [$archivos];
            foreach ($lista as $idx => $file) {
                if (! $file || ! $file->isValid()) {
                    continue;
                }
                $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
                if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
                    $ext = 'jpg';
                }
                $nombre = "foto_{$etapaLimpia}_" . date('Ymd_His') . "_{$idx}_" . substr(md5(uniqid('', true)), 0, 6) . ".{$ext}";
                $file->move($dirAbs, $nombre);
                $guardadas[] = [
                    'tipo' => 'foto',
                    'etapa' => $etapaLimpia,
                    'ruta' => "{$dirRel}/{$nombre}",
                    'url' => '/giros/reparacion-computadoras/evidencias/' . "{$folioLimpio}/{$etapaLimpia}/{$nombre}",
                    'fecha' => now()->format('Y-m-d H:i'),
                ];
            }
        }

        return $guardadas;
    }

    private static function guardarFirmaConformidad(\Illuminate\Http\Request $request, string $folio, string $etapa, string $campoInput): ?string
    {
        $raw = trim((string) $request->input($campoInput, ''));
        if ($raw === '' || ! preg_match('/^data:image\/(png|jpeg|jpg|webp);base64,(.+)$/is', $raw, $m)) {
            return null;
        }
        $ext = strtolower($m[1]) === 'jpeg' ? 'jpg' : strtolower($m[1]);
        $bin = base64_decode($m[2], true);
        if ($bin === false || strlen($bin) < 300 || strlen($bin) > 4000000) {
            return null;
        }
        $folioLimpio = preg_replace('/[^A-Za-z0-9_-]/', '_', $folio) ?: 'ORDEN';
        $etapaLimpia = preg_replace('/[^a-z0-9_-]/', '_', strtolower($etapa)) ?: 'conformidad';
        $dirRel = "giros/reparacion_computadoras/evidencias/{$folioLimpio}/{$etapaLimpia}";
        $dirAbs = storage_path("app/{$dirRel}");
        if (! is_dir($dirAbs)) {
            @mkdir($dirAbs, 0775, true);
        }
        $nombre = "firma_{$etapaLimpia}_" . date('Ymd_His') . '_' . substr(md5(uniqid('', true)), 0, 6) . ".{$ext}";
        if (@file_put_contents($dirAbs . DIRECTORY_SEPARATOR . $nombre, $bin) !== false) {
            return '/giros/reparacion-computadoras/evidencias/' . "{$folioLimpio}/{$etapaLimpia}/{$nombre}";
        }
        return null;
    }

    private static function contarFotosSubidasEnRequest(\Illuminate\Http\Request $request): int
    {
        $total = 0;
        foreach (['evidencias_fotos', 'evidencias_recepcion', 'evidencias_entrega'] as $campo) {
            $archivos = $request->file($campo);
            if (! $archivos) {
                continue;
            }
            $lista = is_array($archivos) ? $archivos : [$archivos];
            foreach ($lista as $f) {
                if ($f && $f->isValid()) {
                    $total++;
                }
            }
        }
        return $total;
    }
}

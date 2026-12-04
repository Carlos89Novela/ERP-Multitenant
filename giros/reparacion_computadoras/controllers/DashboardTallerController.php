<?php

/**
 * ============================================================================
 * Controlador del Tablero Principal del Taller de Computadoras
 * (DashboardTallerController) — ERP Multitenant
 * ============================================================================
 */

namespace Giros\ReparacionComputadoras\Controllers;

use Carbon\Carbon;
use Giros\ReparacionComputadoras\Models\UsuarioTaller;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;

class DashboardTallerController extends Controller
{
    public function index(Request $request)
    {
        View::addNamespace('taller_computadoras', base_path('giros/reparacion_computadoras/views'));

        /** @var UsuarioTaller $usuario */
        $usuario = $request->attributes->get('usuario_taller');

        $rolMostradorCheck = str_replace(['-', ' '], '_', mb_strtolower(trim((string) ($usuario->rol_empresa ?? ''))));
        if (str_contains($rolMostradorCheck, 'mostrador') || $rolMostradorCheck === 'cajero') {
            return redirect()->route('taller.computadoras.pos');
        }

        $empresa = DB::connection('mysql')
            ->table('empresas')
            ->where('id', $usuario->empresa_id)
            ->first();

        $template = $empresa
            ? DB::connection('mysql')
                ->table('template_configuraciones')
                ->where('empresa_id', $empresa->id)
                ->where('activo', true)
                ->orderByDesc('id')
                ->first()
            : null;

        $conn = DB::connection('giro_reparacion_computadoras');
        $schema = Schema::connection('giro_reparacion_computadoras');

        $esPropietario = method_exists($usuario, 'esPropietarioGlobal')
            ? (bool) $usuario->esPropietarioGlobal()
            : (str_replace(['-', ' '], '_', mb_strtolower(trim((string) ($usuario->rol_empresa ?? '')))) === 'propietario');

        $sucursales = $schema->hasTable('sucursales_taller')
            ? $conn->table('sucursales_taller')->where('empresa_id', $usuario->empresa_id)->orderBy('id')->get()
            : collect();

        $sucursalFijaId = null;
        if (! $esPropietario) {
            $sucursalFijaId = method_exists($usuario, 'sucursalAsignadaId') && $usuario->sucursalAsignadaId() !== null
                ? (int) $usuario->sucursalAsignadaId()
                : (! empty($usuario->sucursal_id) ? (int) $usuario->sucursal_id : null);
            if (! $sucursalFijaId && $sucursales->isNotEmpty()) {
                $sucursalFijaId = (int) $sucursales->first()->id;
            }
        }

        $filtroSucursal = $esPropietario
            ? trim((string) $request->query('sucursal_id', ''))
            : (string) ($sucursalFijaId ?? '');

        $sucursalRestringida = $esPropietario
            ? ($filtroSucursal !== '' ? (int) $filtroSucursal : null)
            : $sucursalFijaId;

        // Filtros de periodo: año en curso por defecto, mes, día o rango de fechas
        $hoy = Carbon::now();
        $anioActual = (int) $hoy->year;
        $anioFiltro = (int) ($request->query('anio', $anioActual) ?: $anioActual);
        $mesFiltro = trim((string) $request->query('mes', ''));
        $diaFiltro = trim((string) $request->query('dia', ''));
        $fechaInicio = trim((string) $request->query('fecha_inicio', ''));
        $fechaFin = trim((string) $request->query('fecha_fin', ''));

        $rangoDesde = null;
        $rangoHasta = null;
        if ($fechaInicio !== '' || $fechaFin !== '') {
            try {
                $rangoDesde = $fechaInicio !== '' ? Carbon::parse($fechaInicio)->startOfDay() : Carbon::create($anioFiltro, 1, 1)->startOfDay();
                $rangoHasta = $fechaFin !== '' ? Carbon::parse($fechaFin)->endOfDay() : Carbon::create($anioFiltro, 12, 31)->endOfDay();
            } catch (\Throwable $e) {
                $rangoDesde = Carbon::create($anioFiltro, 1, 1)->startOfDay();
                $rangoHasta = Carbon::create($anioFiltro, 12, 31)->endOfDay();
            }
        } elseif ($diaFiltro !== '') {
            try {
                $d = Carbon::parse($diaFiltro);
                $rangoDesde = $d->copy()->startOfDay();
                $rangoHasta = $d->copy()->endOfDay();
            } catch (\Throwable $e) {
                $rangoDesde = Carbon::create($anioFiltro, 1, 1)->startOfDay();
                $rangoHasta = Carbon::create($anioFiltro, 12, 31)->endOfDay();
            }
        } elseif ($mesFiltro !== '' && (int) $mesFiltro >= 1 && (int) $mesFiltro <= 12) {
            $mInt = (int) $mesFiltro;
            $rangoDesde = Carbon::create($anioFiltro, $mInt, 1)->startOfMonth()->startOfDay();
            $rangoHasta = Carbon::create($anioFiltro, $mInt, 1)->endOfMonth()->endOfDay();
        } else {
            $rangoDesde = Carbon::create($anioFiltro, 1, 1)->startOfDay();
            $rangoHasta = Carbon::create($anioFiltro, 12, 31)->endOfDay();
        }

        $ordenesAbiertas = 0;
        $ordenesListas = 0;
        $ultimasOrdenes = collect();
        $refaccionesBajas = 0;
        $queryUsuarios = UsuarioTaller::query()
            ->where('empresa_id', $usuario->empresa_id)
            ->where('activo', true);
        if ($sucursalRestringida !== null) {
            $queryUsuarios->where('sucursal_id', $sucursalRestringida);
        }
        $totalUsuarios = $queryUsuarios->count();

        $rutaJsonOrdenes = storage_path("app/giros/reparacion_computadoras/empresa_{$usuario->empresa_id}_ordenes.json");
        $ordenesJson = [];
        if (file_exists($rutaJsonOrdenes)) {
            $decoded = json_decode((string) file_get_contents($rutaJsonOrdenes), true);
            if (is_array($decoded)) {
                $ordenesJson = array_values(array_filter($decoded, fn ($item) => is_array($item)));
            }
        }

        if ($sucursalRestringida !== null && ! empty($ordenesJson)) {
            $ordenesJson = array_values(array_filter($ordenesJson, function ($ord) use ($sucursalRestringida) {
                $sucOrden = isset($ord['sucursal_id']) ? (int) $ord['sucursal_id'] : 0;

                return $sucOrden === $sucursalRestringida;
            }));
        }

        $ordenesPeriodo = collect();
        if ($schema->hasTable('ordenes_reparacion')) {
            $qOrdenes = $conn->table('ordenes_reparacion')
                ->where('empresa_id', $usuario->empresa_id);
            if ($sucursalRestringida !== null && $schema->hasColumn('ordenes_reparacion', 'sucursal_id')) {
                $qOrdenes->where('sucursal_id', $sucursalRestringida);
            }
            $todasBd = $qOrdenes->orderByDesc('id')->get();

            $ordenesPeriodo = $todasBd->filter(function ($row) use ($rangoDesde, $rangoHasta) {
                $rawFecha = $row->created_at ?? $row->actualizado_en ?? null;
                if (! $rawFecha) {
                    return true;
                }
                try {
                    $dt = Carbon::parse((string) $rawFecha);

                    return $dt->betweenIncluded($rangoDesde, $rangoHasta);
                } catch (\Throwable $e) {
                    return true;
                }
            })->values();
        }

        if (! empty($ordenesJson)) {
            $abiertas = 0;
            $listas = 0;

            foreach ($ordenesJson as $ord) {
                $est = mb_strtolower(trim((string) ($ord['estado'] ?? '')));
                if (! in_array($est, ['entregada', 'entregado', 'cancelada', 'cancelado'], true)) {
                    $abiertas++;
                }
                if (str_contains($est, 'lista') || str_contains($est, 'listo')) {
                    $listas++;
                }
            }

            $ordenesAbiertas = $abiertas;
            $ordenesListas = $listas;
            $ultimasOrdenes = collect(array_slice($ordenesJson, 0, 8))->map(fn ($o) => (object) $o);
            if ($ordenesPeriodo->isEmpty()) {
                $ordenesPeriodo = collect($ordenesJson)->map(fn ($o) => (object) $o);
            }
        } elseif ($schema->hasTable('ordenes_reparacion')) {
            $qAbiertas = $conn->table('ordenes_reparacion')
                ->where('empresa_id', $usuario->empresa_id)
                ->whereNotIn('estado', ['entregada', 'cancelada', 'entregado', 'cancelado']);
            if ($sucursalRestringida !== null && $schema->hasColumn('ordenes_reparacion', 'sucursal_id')) {
                $qAbiertas->where('sucursal_id', $sucursalRestringida);
            }
            $ordenesAbiertas = $qAbiertas->count();

            $qListas = $conn->table('ordenes_reparacion')
                ->where('empresa_id', $usuario->empresa_id)
                ->whereIn('estado', ['lista', 'Listo para entrega']);
            if ($sucursalRestringida !== null && $schema->hasColumn('ordenes_reparacion', 'sucursal_id')) {
                $qListas->where('sucursal_id', $sucursalRestringida);
            }
            $ordenesListas = $qListas->count();

            $qUltimas = $conn->table('ordenes_reparacion')
                ->where('empresa_id', $usuario->empresa_id);
            if ($sucursalRestringida !== null && $schema->hasColumn('ordenes_reparacion', 'sucursal_id')) {
                $qUltimas->where('sucursal_id', $sucursalRestringida);
            }
            $ultimasOrdenes = $qUltimas
                ->orderByDesc('id')
                ->limit(8)
                ->get();
        }

        if ($schema->hasTable('inventario_items')) {
            $refaccionesBajas = $conn->table('inventario_items')
                ->where('empresa_id', $usuario->empresa_id)
                ->whereColumn('stock_actual', '<=', 'stock_minimo')
                ->count();
        }

        // 1. Servicios más y menos solicitados + 3. Técnicos + 4. Tiempos de solución
        $conteoServicios = [];
        $conteoTecnicos = [];
        $tiemposPorServicio = [];
        $duracionesHoras = [];
        $detalleTiemposOrdenes = [];

        foreach ($ordenesPeriodo as $ord) {
            $srvNombre = trim((string) ($ord->servicio ?? 'Sin especificar'));
            if ($srvNombre === '') {
                $srvNombre = 'Sin especificar';
            }
            $conteoServicios[$srvNombre] = ($conteoServicios[$srvNombre] ?? 0) + 1;

            $tecNombre = trim((string) ($ord->asignado_a_nombre ?? 'Sin asignar'));
            if ($tecNombre === '') {
                $tecNombre = 'Sin asignar';
            }
            $conteoTecnicos[$tecNombre] = ($conteoTecnicos[$tecNombre] ?? 0) + 1;

            $fInicioRaw = $ord->created_at ?? null;
            $fFinRaw = $ord->fecha_entrega ?? null;
            $estNorm = mb_strtolower(trim((string) ($ord->estado ?? '')));
            if (! $fFinRaw && in_array($estNorm, ['entregado', 'entregada', 'listo para entrega', 'lista'], true)) {
                $fFinRaw = $ord->actualizado_en ?? $ord->updated_at ?? null;
            }

            if ($fInicioRaw && $fFinRaw) {
                try {
                    $cIni = Carbon::parse((string) $fInicioRaw);
                    $cFin = Carbon::parse((string) $fFinRaw);
                    if ($cFin->greaterThanOrEqualTo($cIni)) {
                        $horas = round($cIni->diffInMinutes($cFin) / 60, 1);
                        $duracionesHoras[] = $horas;
                        $tiemposPorServicio[$srvNombre][] = $horas;
                        $detalleTiemposOrdenes[] = [
                            'folio' => (string) ($ord->folio ?? ('#' . ($ord->id ?? ''))),
                            'servicio' => $srvNombre,
                            'tecnico' => $tecNombre,
                            'horas' => $horas,
                        ];
                    }
                } catch (\Throwable $e) {
                }
            }
        }

        arsort($conteoServicios);
        $serviciosMasSolicitados = array_slice($conteoServicios, 0, 6, true);
        $serviciosAsc = $conteoServicios;
        asort($serviciosAsc);
        $serviciosMenosSolicitados = array_slice($serviciosAsc, 0, 6, true);

        arsort($conteoTecnicos);

        $promedioHorasSolucion = ! empty($duracionesHoras)
            ? round(array_sum($duracionesHoras) / count($duracionesHoras), 1)
            : 0.0;

        $promediosPorServicio = [];
        foreach ($tiemposPorServicio as $sNom => $arrHrs) {
            $promediosPorServicio[$sNom] = round(array_sum($arrHrs) / count($arrHrs), 1);
        }
        arsort($promediosPorServicio);

        // 2. Productos más y menos solicitados desde ventas POS de la sucursal y periodo
        $conteoProductos = [];
        if ($schema->hasTable('detalle_ventas_pos_taller') && $schema->hasTable('ventas_pos_taller')) {
            $qDet = $conn->table('detalle_ventas_pos_taller as det')
                ->join('ventas_pos_taller as v', 'det.venta_pos_id', '=', 'v.id')
                ->where('v.empresa_id', $usuario->empresa_id)
                ->where('det.tipo_item', 'producto');

            if ($sucursalRestringida !== null) {
                $qDet->where('v.sucursal_id', $sucursalRestringida);
            }

            $filasProd = $qDet->select([
                'det.descripcion',
                'det.codigo_sku',
                'det.cantidad',
                'v.vendido_at',
                'v.created_at',
            ])->get();

            foreach ($filasProd as $fp) {
                $fVenta = $fp->vendido_at ?? $fp->created_at ?? null;
                if ($fVenta) {
                    try {
                        $cv = Carbon::parse((string) $fVenta);
                        if (! $cv->betweenIncluded($rangoDesde, $rangoHasta)) {
                            continue;
                        }
                    } catch (\Throwable $e) {
                    }
                }
                $nombreProd = trim((string) ($fp->descripcion ?? 'Producto'));
                $nombreProd = preg_replace('/\s*\(ORD-[^)]+\)\s*$/i', '', $nombreProd) ?: $nombreProd;
                $cant = (float) ($fp->cantidad ?? 1);
                $conteoProductos[$nombreProd] = ($conteoProductos[$nombreProd] ?? 0.0) + $cant;
            }
        }

        arsort($conteoProductos);
        $productosMasSolicitados = array_slice($conteoProductos, 0, 6, true);
        $productosAsc = $conteoProductos;
        asort($productosAsc);
        $productosMenosSolicitados = array_slice($productosAsc, 0, 6, true);

        require_once __DIR__ . '/AutogestionTallerController.php';
        $configInternas = AutogestionTallerController::cargarConfiguracionPorAmbitoUsuario((int) $usuario->empresa_id, 'internas', (int) $usuario->id);

        return view('taller_computadoras::dashboard', [
            'configInternas' => $configInternas,
            'usuario' => $usuario,
            'empresa' => $empresa,
            'template' => $template,
            'metricas' => [
                'ordenes_abiertas' => $ordenesAbiertas,
                'ordenes_listas' => $ordenesListas,
                'refacciones_bajas' => $refaccionesBajas,
                'equipo_activo' => $totalUsuarios,
            ],
            'ultimasOrdenes' => $ultimasOrdenes->filter(function ($ord) use ($rangoDesde, $rangoHasta) {
                $rawFecha = is_array($ord)
                    ? ($ord['created_at'] ?? $ord['actualizado_en'] ?? null)
                    : ($ord->created_at ?? $ord->actualizado_en ?? null);
                if (! $rawFecha) {
                    return true;
                }
                try {
                    return Carbon::parse((string) $rawFecha)->betweenIncluded($rangoDesde, $rangoHasta);
                } catch (\Throwable) {
                    return true;
                }
            })->values(),
            'sucursales' => $sucursales,
            'esPropietario' => $esPropietario,
            'sucursalFijaId' => $sucursalFijaId,
            'filtroSucursal' => $filtroSucursal,
            'filtrosPeriodo' => [
                'anio' => $anioFiltro,
                'anio_actual' => $anioActual,
                'mes' => $mesFiltro,
                'dia' => $diaFiltro,
                'fecha_inicio' => $fechaInicio,
                'fecha_fin' => $fechaFin,
                'etiqueta' => $rangoDesde->format('d/m/Y') . ' — ' . $rangoHasta->format('d/m/Y'),
            ],
            'analitica' => (function () use ($conn, $schema, $usuario, $sucursalRestringida, $rangoDesde, $rangoHasta, $ordenesPeriodo, $serviciosMasSolicitados, $serviciosMenosSolicitados, $productosMasSolicitados, $productosMenosSolicitados, $conteoTecnicos, $promedioHorasSolucion, $promediosPorServicio, $detalleTiemposOrdenes) {
                $cntGarServicio = 0;
                $cntGarDefecto = 0;
                $cntDevSinAbrir = 0;

                if ($schema->hasTable('garantias_servicio_taller')) {
                    $qGs = $conn->table('garantias_servicio_taller')->where('empresa_id', $usuario->empresa_id);
                    if ($sucursalRestringida !== null && $schema->hasColumn('garantias_servicio_taller', 'sucursal_id')) {
                        $qGs->where('sucursal_id', $sucursalRestringida);
                    }
                    foreach ($qGs->get() as $gs) {
                        $rawF = $gs->created_at ?? null;
                        if ($rawF) {
                            try {
                                if (! Carbon::parse((string) $rawF)->betweenIncluded($rangoDesde, $rangoHasta)) {
                                    continue;
                                }
                            } catch (\Throwable) {
                            }
                        }
                        $cntGarServicio++;
                    }
                }

                if ($schema->hasTable('devoluciones_garantias_accesorios_taller')) {
                    $qGa = $conn->table('devoluciones_garantias_accesorios_taller')->where('empresa_id', $usuario->empresa_id);
                    if ($sucursalRestringida !== null && $schema->hasColumn('devoluciones_garantias_accesorios_taller', 'sucursal_id')) {
                        $qGa->where('sucursal_id', $sucursalRestringida);
                    }
                    foreach ($qGa->get() as $ga) {
                        $rawF = $ga->created_at ?? null;
                        if ($rawF) {
                            try {
                                if (! Carbon::parse((string) $rawF)->betweenIncluded($rangoDesde, $rangoHasta)) {
                                    continue;
                                }
                            } catch (\Throwable) {
                            }
                        }
                        if (($ga->tipo_recepcion ?? '') === 'devolucion_sin_abrir') {
                            $cntDevSinAbrir++;
                        } else {
                            $cntGarDefecto++;
                        }
                    }
                }

                return [
                    'total_ordenes_periodo' => $ordenesPeriodo->count(),
                    'servicios_mas' => $serviciosMasSolicitados,
                    'servicios_menos' => $serviciosMenosSolicitados,
                    'productos_mas' => $productosMasSolicitados,
                    'productos_menos' => $productosMenosSolicitados,
                    'tecnicos_conteo' => $conteoTecnicos,
                    'promedio_horas_solucion' => $promedioHorasSolucion,
                    'promedios_por_servicio' => $promediosPorServicio,
                    'detalle_tiempos_ordenes' => array_slice($detalleTiemposOrdenes, 0, 8),
                    'garantias_devoluciones' => [
                        'Garantías de servicio' => $cntGarServicio,
                        'Garantías por defecto' => $cntGarDefecto,
                        'Devoluciones sin abrir' => $cntDevSinAbrir,
                    ],
                    'total_garantias_devoluciones' => $cntGarServicio + $cntGarDefecto + $cntDevSinAbrir,
                ];
            })(),
        ]);
    }
}
<?php

namespace Giros\ReparacionComputadoras\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class TurnosCajaTallerController extends Controller
{
    public static function denominacionesMx(): array
    {
        return [
            ['clave' => 'b_1000', 'tipo' => 'Billete', 'valor' => 1000.00, 'etiqueta' => '$1,000.00'],
            ['clave' => 'b_500',  'tipo' => 'Billete', 'valor' => 500.00,  'etiqueta' => '$500.00'],
            ['clave' => 'b_200',  'tipo' => 'Billete', 'valor' => 200.00,  'etiqueta' => '$200.00'],
            ['clave' => 'b_100',  'tipo' => 'Billete', 'valor' => 100.00,  'etiqueta' => '$100.00'],
            ['clave' => 'b_50',   'tipo' => 'Billete', 'valor' => 50.00,   'etiqueta' => '$50.00'],
            ['clave' => 'b_20',   'tipo' => 'Billete', 'valor' => 20.00,   'etiqueta' => '$20.00'],
            ['clave' => 'm_20',   'tipo' => 'Moneda',  'valor' => 20.00,   'etiqueta' => '$20.00 (Moneda)'],
            ['clave' => 'm_10',   'tipo' => 'Moneda',  'valor' => 10.00,   'etiqueta' => '$10.00'],
            ['clave' => 'm_5',    'tipo' => 'Moneda',  'valor' => 5.00,    'etiqueta' => '$5.00'],
            ['clave' => 'm_2',    'tipo' => 'Moneda',  'valor' => 2.00,    'etiqueta' => '$2.00'],
            ['clave' => 'm_1',    'tipo' => 'Moneda',  'valor' => 1.00,    'etiqueta' => '$1.00'],
            ['clave' => 'm_050',  'tipo' => 'Moneda',  'valor' => 0.50,    'etiqueta' => '$0.50'],
        ];
    }

    public static function dbTaller()
    {
        $baseConfig = config('database.connections.' . config('database.default'));
        $baseConfig['database'] = 'erp_reparacion_computadoras';
        config(['database.connections.taller_rep_runtime' => $baseConfig]);
        return DB::connection('taller_rep_runtime');
    }

    public static function parsearDenominaciones(array $input): array
    {
        $detalle = [];
        $total = 0.0;
        foreach (self::denominacionesMx() as $den) {
            $clave = $den['clave'];
            $cantidad = max(0, (int) ($input[$clave] ?? 0));
            $subtotal = round($cantidad * (float) $den['valor'], 2);
            $total = round($total + $subtotal, 2);
            $detalle[] = [
                'clave' => $clave,
                'tipo' => $den['tipo'],
                'valor' => $den['valor'],
                'etiqueta' => $den['etiqueta'],
                'cantidad' => $cantidad,
                'subtotal' => $subtotal,
            ];
        }
        return ['total' => $total, 'detalle' => $detalle];
    }

    public static function turnoAbiertoParaAlmacen(?int $almacenId, int $empresaId = 1): ?object
    {
        self::cerrarTurnosVencidosEnAutomatico($empresaId, $almacenId);
        $db = self::dbTaller();
        $schema = Schema::connection('taller_rep_runtime');
        if (! $schema->hasTable('turnos_caja_taller')) {
            return null;
        }
        $q = $db->table('turnos_caja_taller')
            ->where('empresa_id', $empresaId)
            ->where('estado', 'abierto');
        if ($almacenId) {
            $q->where('almacen_id', $almacenId);
        }
        return $q->orderByDesc('id')->first();
    }

    public function abrirTurno(Request $request)
    {
        $db = self::dbTaller();
        $user = Auth::user();
        $empresaId = (int) ($user->empresa_id ?? 1);
        $almacenId = $request->filled('almacen_id') ? (int) $request->input('almacen_id') : null;

        $pendientesConteo = self::turnosPendientesConteo($empresaId, $almacenId);
        if ($pendientesConteo->isNotEmpty()) {
            $primeroPend = $pendientesConteo->first();
            return redirect()
                ->route('taller.computadoras.pos', ['almacen_id' => $almacenId])
                ->with('error', 'No se puede abrir el siguiente turno: el turno ' . $primeroPend->folio_turno . ' se cerró automáticamente sin conteo de dinero y requiere realizar el conteo primero.');
        }

        $existente = self::turnoAbiertoParaAlmacen($almacenId, $empresaId);
        if ($existente) {
            return redirect()
                ->route('taller.computadoras.pos', ['almacen_id' => $almacenId])
                ->with('error', 'Ya existe un turno abierto (' . $existente->folio_turno . ') en esta caja.');
        }

        $almacen = $almacenId ? $db->table('almacenes_taller')->where('id', $almacenId)->first() : null;
        $sucursalId = $almacen->sucursal_id ?? null;

        $arqueo = self::parsearDenominaciones((array) $request->input('denominaciones', []));
        $fondoManual = (float) $request->input('fondo_manual', 0);
        $fondoInicial = $arqueo['total'] > 0 ? $arqueo['total'] : max(0, round($fondoManual, 2));

        $hora = (int) now()->format('G');
        $turnoSugerido = $hora < 14 ? 'Matutino' : ($hora < 22 ? 'Vespertino' : 'Nocturno');
        $nombreTurno = trim((string) $request->input('nombre_turno', '')) ?: $turnoSugerido;
        $folioTurno = 'TUR-' . now()->format('Ymd-His') . '-' . strtoupper(Str::random(4));

        $db->table('turnos_caja_taller')->insert([
            'empresa_id' => $empresaId,
            'sucursal_id' => $sucursalId,
            'almacen_id' => $almacenId,
            'usuario_apertura_id' => $user->id ?? null,
            'usuario_apertura_nombre' => $user->name ?? 'Cajero POS',
            'folio_turno' => $folioTurno,
            'nombre_turno' => $nombreTurno,
            'estado' => 'abierto',
            'abierto_at' => now(),
            'fondo_inicial' => $fondoInicial,
            'fondo_denominaciones_json' => json_encode($arqueo['detalle'], JSON_UNESCAPED_UNICODE),
            'observaciones_apertura' => trim((string) $request->input('observaciones_apertura', '')) ?: null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()
            ->route('taller.computadoras.pos', ['almacen_id' => $almacenId])
            ->with('success', "Turno {$folioTurno} ({$nombreTurno}) abierto con fondo inicial de $" . number_format($fondoInicial, 2) . ".");
    }

    public static function calcularResumenTurno(object $turno): array
    {
        $db = self::dbTaller();
        $schema = Schema::connection('taller_rep_runtime');

        $ventasQ = $db->table('ventas_pos_taller')
            ->where('empresa_id', $turno->empresa_id);

        if ($schema->hasColumn('ventas_pos_taller', 'turno_caja_id')) {
            $ventasQ->where(function ($q) use ($turno) {
                $q->where('turno_caja_id', $turno->id)
                  ->orWhere(function ($q2) use ($turno) {
                      $q2->whereNull('turno_caja_id')
                         ->where('almacen_id', $turno->almacen_id)
                         ->where('vendido_at', '>=', $turno->abierto_at);
                      if ($turno->cerrado_at) {
                          $q2->where('vendido_at', '<=', $turno->cerrado_at);
                      }
                  });
            });
        } else {
            $ventasQ->where('almacen_id', $turno->almacen_id)
                    ->where('vendido_at', '>=', $turno->abierto_at);
            if ($turno->cerrado_at) {
                $ventasQ->where('vendido_at', '<=', $turno->cerrado_at);
            }
        }

        $ventas = $ventasQ->orderBy('id')->get();
        $ventaIds = $ventas->pluck('id')->all();

        $ventasEfectivo = 0.0;
        $ventasTarjeta = 0.0;
        $ventasTransferencia = 0.0;
        $ventasOtros = 0.0;
        $totalBruto = 0.0;
        $totalDescuentos = 0.0;
        $totalNeto = 0.0;
        $ventasConDescuentoCount = 0;

        foreach ($ventas as $v) {
            $mp = strtoupper((string) ($v->metodo_pago ?? 'EFECTIVO'));
            $tot = (float) ($v->total ?? 0);
            $sub = (float) ($v->subtotal ?? $tot);
            $desc = (float) ($v->descuento ?? 0);

            $totalBruto += $sub;
            $totalDescuentos += $desc;
            $totalNeto += $tot;
            if ($desc > 0) {
                $ventasConDescuentoCount++;
            }

            $pagosArr = !empty($v->pagos_json) ? json_decode((string) $v->pagos_json, true) : null;
            if (is_array($pagosArr) && !empty($pagosArr)) {
                foreach ($pagosArr as $p) {
                    $mItem = strtoupper((string) ($p['metodo'] ?? $p['metodo_pago'] ?? ''));
                    $montoItem = (float) ($p['monto'] ?? 0);
                    if (str_contains($mItem, 'EFECTIVO') || $mItem === '01') {
                        $ventasEfectivo += $montoItem;
                    } elseif (str_contains($mItem, 'TARJETA') || str_contains($mItem, 'DEBITO') || str_contains($mItem, 'CREDITO') || in_array($mItem, ['04', '28'], true)) {
                        $ventasTarjeta += $montoItem;
                    } elseif (str_contains($mItem, 'TRANSFER') || $mItem === '03') {
                        $ventasTransferencia += $montoItem;
                    } else {
                        $ventasOtros += $montoItem;
                    }
                }
            } elseif (str_contains($mp, 'EFECTIVO') || $mp === '01') {
                $ventasEfectivo += $tot;
            } elseif (str_contains($mp, 'TARJETA') || str_contains($mp, 'DEBITO') || str_contains($mp, 'CREDITO') || in_array($mp, ['04', '28'], true)) {
                $ventasTarjeta += $tot;
            } elseif (str_contains($mp, 'TRANSFER') || $mp === '03') {
                $ventasTransferencia += $tot;
            } else {
                $ventasOtros += $tot;
            }
        }
// Categorizar detalles vendidos: Servicios vs Accesorios/Productos
        $detalles = !empty($ventaIds)
            ? $db->table('detalle_ventas_pos_taller')->whereIn('venta_pos_id', $ventaIds)->get()
            : collect();

        $productosMap = [];
        if ($schema->hasTable('productos_taller')) {
            $skus = $detalles->pluck('codigo_sku')->filter()->unique()->all();
            if (!empty($skus)) {
                $prods = $db->table('productos_taller')->whereIn('sku', $skus)->get();
                foreach ($prods as $p) {
                    $productosMap[$p->sku] = $p;
                }
            }
        }

        $resumenServicios = ['cantidad' => 0.0, 'subtotal' => 0.0, 'items' => []];
        $resumenAccesorios = ['cantidad' => 0.0, 'subtotal' => 0.0, 'por_subcategoria' => []];

        foreach ($detalles as $det) {
            $sku = strtoupper((string) ($det->codigo_sku ?? $det->sku ?? ''));
            $tipoDet = strtolower((string) ($det->tipo_item ?? ''));
            $desc = (string) ($det->descripcion ?? 'Concepto');
            $cant = (float) ($det->cantidad ?? 1);
            $sub = (float) ($det->subtotal ?? 0);

            $prod = $productosMap[$det->codigo_sku ?? ($det->sku ?? '')] ?? null;
            $tipoItem = strtolower((string) ($prod->tipo ?? ''));
            $categoriaProd = trim((string) ($prod->categoria ?? ''));

            $esServicio = $tipoDet === 'servicio' || $sku === 'SERVICIO'
                || str_starts_with($sku, 'SRV')
                || $tipoItem === 'servicio'
                || str_contains(strtolower($categoriaProd), 'servicio');

            if ($esServicio) {
                $resumenServicios['cantidad'] += $cant;
                $resumenServicios['subtotal'] += $sub;
                $keySrv = $desc;
                if (!isset($resumenServicios['items'][$keySrv])) {
                    $resumenServicios['items'][$keySrv] = ['descripcion' => $desc, 'cantidad' => 0.0, 'subtotal' => 0.0];
                }
                $resumenServicios['items'][$keySrv]['cantidad'] += $cant;
                $resumenServicios['items'][$keySrv]['subtotal'] += $sub;
            } else {
                $resumenAccesorios['cantidad'] += $cant;
                $resumenAccesorios['subtotal'] += $sub;
                $catNombre = $categoriaProd !== '' ? $categoriaProd : 'Accesorios y Refacciones';
                if (!isset($resumenAccesorios['por_subcategoria'][$catNombre])) {
                    $resumenAccesorios['por_subcategoria'][$catNombre] = ['categoria' => $catNombre, 'cantidad' => 0.0, 'subtotal' => 0.0];
                }
                $resumenAccesorios['por_subcategoria'][$catNombre]['cantidad'] += $cant;
                $resumenAccesorios['por_subcategoria'][$catNombre]['subtotal'] += $sub;
            }
        }

        $resumenServicios['items'] = array_values($resumenServicios['items']);
        $resumenAccesorios['por_subcategoria'] = array_values($resumenAccesorios['por_subcategoria']);

        $efectivoEsperado = round((float) $turno->fondo_inicial + $ventasEfectivo, 2);

        return [
            'ventas_count' => $ventas->count(),
            'ventas_con_descuento_count' => $ventasConDescuentoCount,
            'fondo_inicial' => round((float) $turno->fondo_inicial, 2),
            'ventas_efectivo' => round($ventasEfectivo, 2),
            'ventas_tarjeta' => round($ventasTarjeta, 2),
            'ventas_transferencia' => round($ventasTransferencia, 2),
            'ventas_otros' => round($ventasOtros, 2),
            'total_bruto' => round($totalBruto, 2),
            'total_descuentos_promociones' => round($totalDescuentos, 2),
            'total_neto_vendido' => round($totalNeto, 2),
            'efectivo_esperado' => $efectivoEsperado,
            'servicios' => $resumenServicios,
            'accesorios' => $resumenAccesorios,
        ];
    }

    public function generarCorte(Request $request)
    {
        $db = self::dbTaller();
        $user = Auth::user();
        $empresaId = (int) ($user->empresa_id ?? 1);
        $almacenId = $request->filled('almacen_id') ? (int) $request->input('almacen_id') : null;
        $tipoCorte = strtoupper((string) $request->input('tipo_corte', 'X')) === 'Z' ? 'Z' : 'X';

        $turno = self::turnoAbiertoParaAlmacen($almacenId, $empresaId);
        if (! $turno) {
            return redirect()
                ->route('taller.computadoras.pos', ['almacen_id' => $almacenId])
                ->with('error', 'No hay ningún turno abierto en esta caja para generar un corte.');
        }

        $resumen = self::calcularResumenTurno($turno);
        $arqueo = self::parsearDenominaciones((array) $request->input('denominaciones', []));
        $efectivoContado = $arqueo['total'];
        $diferencia = round($efectivoContado - $resumen['efectivo_esperado'], 2);

        $folioCorte = ($tipoCorte === 'Z' ? 'CZ-' : 'CX-') . now()->format('Ymd-His') . '-' . strtoupper(Str::random(4));
        $ahora = now();

        $corteId = $db->table('cortes_caja_taller')->insertGetId([
            'empresa_id' => $empresaId,
            'sucursal_id' => $turno->sucursal_id,
            'almacen_id' => $turno->almacen_id,
            'turno_caja_id' => $turno->id,
            'usuario_id' => $user->id ?? null,
            'usuario_nombre' => $user->name ?? 'Cajero POS',
            'tipo_corte' => $tipoCorte,
            'folio_corte' => $folioCorte,
            'emitido_at' => $ahora,
            'fondo_inicial' => $resumen['fondo_inicial'],
            'ventas_efectivo' => $resumen['ventas_efectivo'],
            'ventas_tarjeta' => $resumen['ventas_tarjeta'],
            'ventas_transferencia' => $resumen['ventas_transferencia'],
            'ventas_otros' => $resumen['ventas_otros'],
            'total_bruto' => $resumen['total_bruto'],
            'total_descuentos_promociones' => $resumen['total_descuentos_promociones'],
            'total_neto_vendido' => $resumen['total_neto_vendido'],
            'total_ventas_count' => $resumen['ventas_count'],
            'ventas_con_descuento_count' => $resumen['ventas_con_descuento_count'],
            'desglose_categorias_json' => json_encode([
                'servicios' => $resumen['servicios'],
                'accesorios' => $resumen['accesorios'],
            ], JSON_UNESCAPED_UNICODE),
            'efectivo_esperado' => $resumen['efectivo_esperado'],
            'efectivo_contado' => $efectivoContado,
            'diferencia' => $diferencia,
            'denominaciones_json' => json_encode($arqueo['detalle'], JSON_UNESCAPED_UNICODE),
            'observaciones' => trim((string) $request->input('observaciones', '')) ?: null,
            'created_at' => $ahora,
            'updated_at' => $ahora,
        ]);

        if ($tipoCorte === 'Z') {
            $db->table('turnos_caja_taller')
                ->where('id', $turno->id)
                ->update([
                    'estado' => 'cerrado',
                    'cerrado_at' => $ahora,
                    'usuario_cierre_id' => $user->id ?? null,
                    'usuario_cierre_nombre' => $user->name ?? 'Cajero POS',
                    'efectivo_esperado_cierre' => $resumen['efectivo_esperado'],
                    'efectivo_contado_cierre' => $efectivoContado,
                    'diferencia_cierre' => $diferencia,
                    'cierre_denominaciones_json' => json_encode($arqueo['detalle'], JSON_UNESCAPED_UNICODE),
                    'observaciones_cierre' => trim((string) $request->input('observaciones', '')) ?: null,
                    'updated_at' => $ahora,
                ]);
        }

        return redirect()
            ->route('taller.computadoras.pos.corte.ticket', ['corteId' => $corteId]);
    }

    public function ticketCorte(int $corteId)
    {
        $db = self::dbTaller();
        $schema = Schema::connection('taller_rep_runtime');
        $corte = $db->table('cortes_caja_taller')->where('id', $corteId)->first();
        abort_if(! $corte, 404, 'Corte de caja no encontrado.');

        $turno = $db->table('turnos_caja_taller')->where('id', $corte->turno_caja_id)->first();
        $empresaNombre = 'Taller CanoDevsOps';
        $empresaRfc = null;
        if ($schema->hasTable('configuraciones_taller')) {
            $cfg = $db->table('configuraciones_taller')->where('empresa_id', $corte->empresa_id)->first();
            if ($cfg) {
                $empresaNombre = $cfg->nombre_comercial ?? $cfg->razon_social ?? $cfg->nombre ?? $empresaNombre;
                $empresaRfc = $cfg->rfc ?? null;
            }
        }

        $sucursalNombre = null;
        if ($corte->sucursal_id && $schema->hasTable('sucursales_taller')) {
            $suc = $db->table('sucursales_taller')->where('id', $corte->sucursal_id)->first();
            $sucursalNombre = $suc->nombre ?? null;
        }
        if (! $sucursalNombre && $corte->almacen_id && $schema->hasTable('almacenes_taller')) {
            $alm = $db->table('almacenes_taller')->where('id', $corte->almacen_id)->first();
            if ($alm) {
                $raw = (string) ($alm->nombre ?? '');
                $sucursalNombre = str_contains($raw, ' - ') ? trim(last(explode(' - ', $raw))) : $raw;
            }
        }

        return view('taller_computadoras::pos.ticket_corte', [
            'corte' => $corte,
            'turno' => $turno,
            'empresaNombre' => $empresaNombre,
            'empresaRfc' => $empresaRfc,
            'sucursalNombre' => $sucursalNombre,
            'categorias' => json_decode((string) ($corte->desglose_categorias_json ?? '{}'), true) ?: [],
            'denominaciones' => json_decode((string) ($corte->denominaciones_json ?? '[]'), true) ?: [],
        ]);
    }
    public function asignarTurnoVenta(\Illuminate\Http\Request $request, int $ventaId)
    {
        $db = self::dbTaller();
        $schema = Schema::connection('taller_rep_runtime');
        $user = \Illuminate\Support\Facades\Auth::user();
        $empresaId = (int) ($user->empresa_id ?? 1);

        $venta = $db->table('ventas_pos_taller')->where('id', $ventaId)->first();
        abort_if(! $venta, 404, 'Ticket de venta no encontrado.');

        $almacenId = $request->filled('almacen_id') ? (int) $request->input('almacen_id') : ($venta->almacen_id ? (int) $venta->almacen_id : null);
        $turno = self::turnoAbiertoParaAlmacen($almacenId, $empresaId);

        if (! $turno) {
            return redirect()
                ->route('taller.computadoras.pos', ['almacen_id' => $almacenId])
                ->with('error', 'No hay un turno abierto en este almacén para asignar el ticket ' . $venta->folio . '.');
        }

        if ($schema->hasColumn('ventas_pos_taller', 'turno_caja_id')) {
            $db->table('ventas_pos_taller')
                ->where('id', $venta->id)
                ->update([
                    'turno_caja_id' => $turno->id,
                    'updated_at' => now(),
                ]);
        }

        return redirect()
            ->route('taller.computadoras.pos', ['almacen_id' => $almacenId])
            ->with('success', "Ticket {$venta->folio} asignado al turno {$turno->folio_turno} ({$turno->nombre_turno}).");
    }
    public static function cerrarTurnosVencidosEnAutomatico(int $empresaId = 1, ?int $almacenId = null): void
    {
        $db = self::dbTaller();
        $schema = Schema::connection('taller_rep_runtime');
        if (! $schema->hasTable('turnos_caja_taller') || ! $schema->hasTable('cortes_caja_taller')) {
            return;
        }

        $q = $db->table('turnos_caja_taller')
            ->where('empresa_id', $empresaId)
            ->where('estado', 'abierto');
        if ($almacenId) {
            $q->where('almacen_id', $almacenId);
        }

        $abiertos = $q->orderBy('id')->get();
        $hoy = now()->toDateString();

        foreach ($abiertos as $turno) {
            $abiertoAt = $turno->abierto_at ? \Illuminate\Support\Carbon::parse($turno->abierto_at) : null;
            $esVencido = $abiertoAt
                ? ($abiertoAt->toDateString() < $hoy || $abiertoAt->diffInHours(now()) >= 16)
                : false;

            if (! $esVencido) {
                continue;
            }

            $resumen = self::calcularResumenTurno($turno);
            $ahora = now();
            $folioCorte = 'CZA-' . $ahora->format('Ymd-His') . '-' . strtoupper(Str::random(4));
            $obsAuto = '[CORTE AUTOMÁTICO - PENDIENTE DE CONTEO DE DINERO] Turno cerrado automáticamente por no realizar corte a tiempo.';

            $db->table('cortes_caja_taller')->insert([
                'empresa_id' => (int) $turno->empresa_id,
                'sucursal_id' => $turno->sucursal_id,
                'almacen_id' => $turno->almacen_id,
                'turno_caja_id' => $turno->id,
                'usuario_id' => $turno->usuario_apertura_id ?? null,
                'usuario_nombre' => 'Sistema (Corte Automático)',
                'tipo_corte' => 'Z',
                'folio_corte' => $folioCorte,
                'emitido_at' => $ahora,
                'fondo_inicial' => $resumen['fondo_inicial'],
                'ventas_efectivo' => $resumen['ventas_efectivo'],
                'ventas_tarjeta' => $resumen['ventas_tarjeta'],
                'ventas_transferencia' => $resumen['ventas_transferencia'],
                'ventas_otros' => $resumen['ventas_otros'],
                'total_bruto' => $resumen['total_bruto'],
                'total_descuentos_promociones' => $resumen['total_descuentos_promociones'],
                'total_neto_vendido' => $resumen['total_neto_vendido'],
                'total_ventas_count' => $resumen['ventas_count'],
                'ventas_con_descuento_count' => $resumen['ventas_con_descuento_count'],
                'desglose_categorias_json' => json_encode([
                    'servicios' => $resumen['servicios'],
                    'accesorios' => $resumen['accesorios'],
                ], JSON_UNESCAPED_UNICODE),
                'efectivo_esperado' => $resumen['efectivo_esperado'],
                'efectivo_contado' => 0.00,
                'diferencia' => round(0.00 - $resumen['efectivo_esperado'], 2),
                'denominaciones_json' => json_encode([], JSON_UNESCAPED_UNICODE),
                'observaciones' => $obsAuto,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ]);

            $db->table('turnos_caja_taller')
                ->where('id', $turno->id)
                ->update([
                    'estado' => 'cerrado_sin_conteo',
                    'cerrado_at' => $ahora,
                    'usuario_cierre_nombre' => 'Sistema (Automático sin conteo)',
                    'efectivo_esperado_cierre' => $resumen['efectivo_esperado'],
                    'efectivo_contado_cierre' => null,
                    'diferencia_cierre' => null,
                    'observaciones_cierre' => $obsAuto,
                    'updated_at' => $ahora,
                ]);
        }
    }

    public static function turnosPendientesConteo(int $empresaId = 1, ?int $almacenId = null)
    {
        self::cerrarTurnosVencidosEnAutomatico($empresaId, $almacenId);
        $db = self::dbTaller();
        $schema = Schema::connection('taller_rep_runtime');
        if (! $schema->hasTable('turnos_caja_taller')) {
            return collect();
        }

        $q = $db->table('turnos_caja_taller')
            ->where('empresa_id', $empresaId)
            ->where('estado', 'cerrado_sin_conteo');
        if ($almacenId) {
            $q->where('almacen_id', $almacenId);
        }

        return $q->orderByDesc('id')->get();
    }

    public function completarConteoTurno(Request $request, int $turnoId)
    {
        $db = self::dbTaller();
        $user = Auth::user();
        $turno = $db->table('turnos_caja_taller')->where('id', $turnoId)->first();
        abort_if(! $turno, 404, 'Turno no encontrado.');

        $arqueo = self::parsearDenominaciones((array) $request->input('denominaciones', []));
        $conteoManual = $request->input('efectivo_contado');
        $efectivoContado = $arqueo['total'] > 0
            ? $arqueo['total']
            : max(0, round((float) ($conteoManual ?? 0), 2));

        $esperado = (float) ($turno->efectivo_esperado_cierre ?? 0);
        $diferencia = round($efectivoContado - $esperado, 2);
        $ahora = now();

        $db->table('turnos_caja_taller')
            ->where('id', $turno->id)
            ->update([
                'estado' => 'cerrado',
                'usuario_cierre_id' => $user->id ?? null,
                'usuario_cierre_nombre' => $user->name ?? 'Gerencia / Auditoría',
                'efectivo_contado_cierre' => $efectivoContado,
                'diferencia_cierre' => $diferencia,
                'cierre_denominaciones_json' => json_encode($arqueo['detalle'], JSON_UNESCAPED_UNICODE),
                'observaciones_cierre' => 'Conteo de dinero completado por ' . ($user->name ?? 'usuario autorizado') . '. ' . trim((string) $request->input('observaciones', '')),
                'updated_at' => $ahora,
            ]);

        $corteAuto = $db->table('cortes_caja_taller')
            ->where('turno_caja_id', $turno->id)
            ->orderByDesc('id')
            ->first();

        if ($corteAuto) {
            $db->table('cortes_caja_taller')
                ->where('id', $corteAuto->id)
                ->update([
                    'efectivo_contado' => $efectivoContado,
                    'diferencia' => $diferencia,
                    'denominaciones_json' => json_encode($arqueo['detalle'], JSON_UNESCAPED_UNICODE),
                    'observaciones' => str_replace('[CORTE AUTOMÁTICO - PENDIENTE DE CONTEO DE DINERO]', '[CONTEO REGISTRADO]', (string) ($corteAuto->observaciones ?? '')),
                    'updated_at' => $ahora,
                ]);
        }

        return back()->with('success', "Conteo de dinero registrado para el turno {$turno->folio_turno} ($" . number_format($efectivoContado, 2) . "). Ya puede abrirse el siguiente turno.");
    }
}

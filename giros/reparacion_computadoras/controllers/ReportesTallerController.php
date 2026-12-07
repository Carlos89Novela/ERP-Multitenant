<?php

namespace Giros\ReparacionComputadoras\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportesTallerController
{
private static function resolverAlcanceSucursal(object $usuario): ?int
{
    if (method_exists($usuario, 'esPropietarioGlobal') && $usuario->esPropietarioGlobal()) {
        return null;
    }
    if (method_exists($usuario, 'sucursalAsignadaId')) {
        $sid = $usuario->sucursalAsignadaId();

        return $sid ? (int) $sid : null;
    }

    return ! empty($usuario->sucursal_id) ? (int) $usuario->sucursal_id : null;
}

public function cortesCsv(Request $request): StreamedResponse
{
    $usuario = $request->attributes->get('usuario_taller');
    $empresaId = (int) ($usuario->empresa_id ?? 1);
    $sucursalFija = $usuario ? self::resolverAlcanceSucursal($usuario) : null;
    $desde = (string) $request->query('desde', '');
    $hasta = (string) $request->query('hasta', '');

    $db = TurnosCajaTallerController::dbTaller();
    $schema = Schema::connection('taller_rep_runtime');
    $filas = collect();

    if ($schema->hasTable('cortes_caja_taller')) {
        $q = $db->table('cortes_caja_taller')->where('empresa_id', $empresaId);
        if ($sucursalFija) {
            $q->where('sucursal_id', $sucursalFija);
        } elseif ($request->filled('sucursal_id')) {
            $q->where('sucursal_id', (int) $request->query('sucursal_id'));
        }
        if ($desde !== '') {
            $q->whereDate('emitido_at', '>=', $desde);
        }
        if ($hasta !== '') {
            $q->whereDate('emitido_at', '<=', $hasta);
        }
        $filas = $q->orderByDesc('id')->limit(2000)->get();
    }

    $nombreArchivo = 'reporte_cortes_caja_' . now()->format('Ymd_His') . '.csv';

    return response()->streamDownload(function () use ($filas) {
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, [
            'Folio Corte', 'Tipo', 'Emitido At', 'Sucursal ID', 'Almacen ID',
            'Usuario', 'Fondo Inicial', 'Efectivo', 'Tarjeta', 'Transferencia',
            'Otros', 'Total Bruto', 'Descuentos', 'Total Neto', 'Efectivo Esperado',
            'Efectivo Contado', 'Diferencia', 'Observaciones',
        ]);
        foreach ($filas as $c) {
            fputcsv($out, [
                $c->folio_corte ?? '',
                $c->tipo_corte ?? '',
                $c->emitido_at ?? '',
                $c->sucursal_id ?? '',
                $c->almacen_id ?? '',
                $c->usuario_nombre ?? '',
                number_format((float) ($c->fondo_inicial ?? 0), 2, '.', ''),
                number_format((float) ($c->ventas_efectivo ?? 0), 2, '.', ''),
                number_format((float) ($c->ventas_tarjeta ?? 0), 2, '.', ''),
                number_format((float) ($c->ventas_transferencia ?? 0), 2, '.', ''),
                number_format((float) ($c->ventas_otros ?? 0), 2, '.', ''),
                number_format((float) ($c->total_bruto ?? 0), 2, '.', ''),
                number_format((float) ($c->total_descuentos_promociones ?? 0), 2, '.', ''),
                number_format((float) ($c->total_neto_vendido ?? 0), 2, '.', ''),
                number_format((float) ($c->efectivo_esperado ?? 0), 2, '.', ''),
                number_format((float) ($c->efectivo_contado ?? 0), 2, '.', ''),
                number_format((float) ($c->diferencia ?? 0), 2, '.', ''),
                (string) ($c->observaciones ?? ''),
            ]);
        }
        fclose($out);
    }, $nombreArchivo, ['Content-Type' => 'text/csv; charset=UTF-8']);
}

public function cortesPdf(Request $request)
{
    $usuario = $request->attributes->get('usuario_taller');
    $empresaId = (int) ($usuario->empresa_id ?? 1);
    $sucursalFija = $usuario ? self::resolverAlcanceSucursal($usuario) : null;
    $desde = (string) $request->query('desde', '');
    $hasta = (string) $request->query('hasta', '');

    $db = TurnosCajaTallerController::dbTaller();
    $schema = Schema::connection('taller_rep_runtime');
    $filas = collect();

    if ($schema->hasTable('cortes_caja_taller')) {
        $q = $db->table('cortes_caja_taller')->where('empresa_id', $empresaId);
        if ($sucursalFija) {
            $q->where('sucursal_id', $sucursalFija);
        } elseif ($request->filled('sucursal_id')) {
            $q->where('sucursal_id', (int) $request->query('sucursal_id'));
        }
        if ($desde !== '') {
            $q->whereDate('emitido_at', '>=', $desde);
        }
        if ($hasta !== '') {
            $q->whereDate('emitido_at', '<=', $hasta);
        }
        $filas = $q->orderByDesc('id')->limit(500)->get();
    }

    return response()->view('taller_computadoras::reportes.imprimible', [
        'titulo' => 'Reporte de Cortes de Caja',
        'subtitulo' => 'Generado el ' . now()->format('Y-m-d H:i'),
        'encabezados' => ['Folio', 'Tipo', 'Fecha', 'Usuario', 'Neto Vendido', 'Esperado', 'Contado', 'Diferencia'],
        'filas' => $filas->map(fn ($c) => [
            (string) ($c->folio_corte ?? ''),
            (string) ($c->tipo_corte ?? ''),
            (string) ($c->emitido_at ?? ''),
            (string) ($c->usuario_nombre ?? ''),
            '$' . number_format((float) ($c->total_neto_vendido ?? 0), 2),
            '$' . number_format((float) ($c->efectivo_esperado ?? 0), 2),
            '$' . number_format((float) ($c->efectivo_contado ?? 0), 2),
            '$' . number_format((float) ($c->diferencia ?? 0), 2),
        ])->all(),
    ]);
}

public function kardexCsv(Request $request): StreamedResponse
{
    $usuario = $request->attributes->get('usuario_taller');
    $empresaId = (int) ($usuario->empresa_id ?? 1);
    $desde = (string) $request->query('desde', '');
    $hasta = (string) $request->query('hasta', '');

    $db = TurnosCajaTallerController::dbTaller();
    $schema = Schema::connection('taller_rep_runtime');
    $filas = collect();

    if ($schema->hasTable('movimientos_inventario_taller')) {
        $q = $db->table('movimientos_inventario_taller');
        if ($schema->hasColumn('movimientos_inventario_taller', 'empresa_id')) {
            $q->where('empresa_id', $empresaId);
        }
        if ($request->filled('almacen_id') && $schema->hasColumn('movimientos_inventario_taller', 'almacen_id')) {
            $q->where('almacen_id', (int) $request->query('almacen_id'));
        }
        if ($desde !== '' && $schema->hasColumn('movimientos_inventario_taller', 'created_at')) {
            $q->whereDate('created_at', '>=', $desde);
        }
        if ($hasta !== '' && $schema->hasColumn('movimientos_inventario_taller', 'created_at')) {
            $q->whereDate('created_at', '<=', $hasta);
        }
        $filas = $q->orderByDesc('id')->limit(3000)->get();
    }

    $nombreArchivo = 'reporte_kardex_inventario_' . now()->format('Ymd_His') . '.csv';

    return response()->streamDownload(function () use ($filas) {
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['ID', 'Fecha', 'Almacen ID', 'Producto ID', 'Tipo Movimiento', 'Cantidad', 'Costo Unitario', 'Referencia / Folio']);
        foreach ($filas as $m) {
            fputcsv($out, [
                $m->id ?? '',
                $m->created_at ?? ($m->fecha ?? ''),
                $m->almacen_id ?? '',
                $m->producto_id ?? ($m->item_id ?? ''),
                $m->tipo_movimiento ?? ($m->tipo ?? ''),
                $m->cantidad ?? 0,
                number_format((float) ($m->costo_unitario ?? 0), 2, '.', ''),
                (string) ($m->folio ?? ($m->referencia ?? '')),
            ]);
        }
        fclose($out);
    }, $nombreArchivo, ['Content-Type' => 'text/csv; charset=UTF-8']);
}

public function kardexPdf(Request $request)
{
    $usuario = $request->attributes->get('usuario_taller');
    $empresaId = (int) ($usuario->empresa_id ?? 1);
    $desde = (string) $request->query('desde', '');
    $hasta = (string) $request->query('hasta', '');

    $db = TurnosCajaTallerController::dbTaller();
    $schema = Schema::connection('taller_rep_runtime');
    $filas = collect();

    if ($schema->hasTable('movimientos_inventario_taller')) {
        $q = $db->table('movimientos_inventario_taller');
        if ($schema->hasColumn('movimientos_inventario_taller', 'empresa_id')) {
            $q->where('empresa_id', $empresaId);
        }
        if ($request->filled('almacen_id') && $schema->hasColumn('movimientos_inventario_taller', 'almacen_id')) {
            $q->where('almacen_id', (int) $request->query('almacen_id'));
        }
        if ($desde !== '' && $schema->hasColumn('movimientos_inventario_taller', 'created_at')) {
            $q->whereDate('created_at', '>=', $desde);
        }
        if ($hasta !== '' && $schema->hasColumn('movimientos_inventario_taller', 'created_at')) {
            $q->whereDate('created_at', '<=', $hasta);
        }
        $filas = $q->orderByDesc('id')->limit(500)->get();
    }

    return response()->view('taller_computadoras::reportes.imprimible', [
        'titulo' => 'Reporte de Kardex de Inventario',
        'subtitulo' => 'Generado el ' . now()->format('Y-m-d H:i'),
        'encabezados' => ['ID', 'Fecha', 'Almacén', 'Producto', 'Tipo', 'Cantidad', 'Costo Unit.', 'Referencia'],
        'filas' => $filas->map(fn ($m) => [
            (string) ($m->id ?? ''),
            (string) ($m->created_at ?? ($m->fecha ?? '')),
            (string) ($m->almacen_id ?? ''),
            (string) ($m->producto_id ?? ($m->item_id ?? '')),
            (string) ($m->tipo_movimiento ?? ($m->tipo ?? '')),
            (string) ($m->cantidad ?? 0),
            '$' . number_format((float) ($m->costo_unitario ?? 0), 2),
            (string) ($m->folio ?? ($m->referencia ?? '')),
        ])->all(),
    ]);
}
}
<?php

namespace Giros\ReparacionComputadoras\Controllers;

use Giros\ReparacionComputadoras\Models\AlmacenTaller;
use Giros\ReparacionComputadoras\Models\ExistenciaAlmacenTaller;
use Giros\ReparacionComputadoras\Models\ProductoTaller;
use Giros\ReparacionComputadoras\Models\UsuarioTaller;
use Giros\ReparacionComputadoras\Services\ContextoPropietarioTaller;
use Giros\ReparacionComputadoras\Services\SalidasYConsumosTallerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PosTallerController
{
    public function index(Request $request, SalidasYConsumosTallerService $salidasService): View
    {
        /** @var UsuarioTaller $usuario */
        $usuario = $request->attributes->get('usuario_taller');
        $conn = ContextoPropietarioTaller::conexion();
        $db = is_string($conn) ? DB::connection($conn) : $conn;

        $empresaId = (int) ($usuario->empresa_id ?? 1);
        $empresa = $this->obtenerEmpresaActual($empresaId);
        $dominio = $this->obtenerDominioActual($empresa);
        $configInternas = $this->obtenerConfigInternas($empresaId);

        $esPropietario = $usuario->esPropietarioGlobal();
        $sucursalFijaId = $usuario->sucursalAsignadaId();

        $almacenesQuery = AlmacenTaller::query()
            ->with('sucursal')
            ->where('activo', true)
            ->where('permite_existencias', true)
            ->where('es_virtual', false)
            ->orderBy('id');

        if (! $esPropietario && $sucursalFijaId !== null) {
            $almacenesQuery->where('sucursal_id', $sucursalFijaId);
        }

        $almacenes = $almacenesQuery->get();

        $almacenSeleccionadoId = (int) ($request->input('almacen_id') ?? $almacenes->first()?->id ?? 0);
        if ($almacenSeleccionadoId <= 0 || ! $almacenes->pluck('id')->contains($almacenSeleccionadoId)) {
            $almacenSeleccionadoId = (int) ($almacenes->first()?->id ?? 0);
        }

        $existencias = $almacenSeleccionadoId > 0
            ? ExistenciaAlmacenTaller::query()
                ->where('almacen_id', $almacenSeleccionadoId)
                ->get()
                ->keyBy('producto_id')
            : collect();

        $productos = ProductoTaller::query()
            ->with('categoria')
            ->where('activo', true)
            ->orderBy('nombre')
            ->get()
            ->map(function (ProductoTaller $p) use ($existencias) {
                $ex = $existencias->get($p->id);
                $disponible = $ex ? max(0.0, (float) $ex->cantidadDisponible()) : 0.0;
                return [
                    'id' => (int) $p->id,
                    'sku' => (string) ($p->sku ?? ''),
                    'nombre' => (string) $p->nombre,
                    'categoria' => (string) ($p->categoria->nombre ?? 'General'),
                    'unidad' => (string) ($p->unidad_medida ?? 'PZA'),
                    'precio_venta' => round((float) ($p->precio_venta ?? 0), 2),
                    'disponible' => $disponible,
                ];
            })
            ->values();

        $ventasRecientes = $db->table('ventas_pos_taller as v')
            ->leftJoin('almacenes_taller as a', 'a.id', '=', 'v.almacen_id')
            ->leftJoin('sucursales_taller as s', 's.id', '=', 'v.sucursal_id')
            ->select([
                'v.*',
                'a.nombre as almacen_nombre',
                's.nombre as sucursal_nombre',
            ])
            ->when(! $esPropietario && $sucursalFijaId !== null, fn ($q) => $q->where('v.sucursal_id', $sucursalFijaId))
            ->orderByDesc('v.id')
            ->limit(25)
            ->get();

        $ventaActiva = null;
        $ventaActivaDetalles = collect();
        $ticketId = (int) $request->query('ticket', 0);
        if ($ticketId > 0) {
            $ventaActiva = $db->table('ventas_pos_taller as v')
                ->leftJoin('almacenes_taller as a', 'a.id', '=', 'v.almacen_id')
                ->leftJoin('sucursales_taller as s', 's.id', '=', 'v.sucursal_id')
                ->select(['v.*', 'a.nombre as almacen_nombre', 's.nombre as sucursal_nombre'])
                ->where('v.id', $ticketId)
                ->first();
            if ($ventaActiva) {
                $ventaActivaDetalles = $db->table('detalle_ventas_pos_taller')
                    ->where('venta_pos_id', $ventaActiva->id)
                    ->orderBy('id')
                    ->get();
            }
        }

        $ordenesDisponibles = $this->obtenerOrdenesTaller($empresaId);
        $ordenesPendientesRecepcion = array_values(array_filter($ordenesDisponibles, function ($o) {
            $est = mb_strtolower(trim((string) ($o['estado'] ?? '')));
            return str_contains($est, 'pendiente de recep');
        }));
        $ordenesListasParaEntrega = array_values(array_filter($ordenesDisponibles, function ($o) {
            $est = mb_strtolower(trim((string) ($o['estado'] ?? '')));
            return (str_contains($est, 'listo para entrega') || str_contains($est, 'lista para entrega') || str_contains($est, 'listo') || str_contains($est, 'lista')) && ! str_contains($est, 'entregad');
        }));

        return view('taller_computadoras::pos.panel', [
            'usuario' => $usuario,
            'empresa' => $empresa,
            'dominio' => $dominio,
            'configInternas' => $configInternas,
            'almacenes' => $almacenes,
            'almacenSeleccionadoId' => $almacenSeleccionadoId,
            'productos' => $productos,
            'ventasRecientes' => $ventasRecientes,
            'ventaActiva' => $ventaActiva,
            'ventaActivaDetalles' => $ventaActivaDetalles,
            'ordenesDisponibles' => $ordenesDisponibles,
            'ordenesPendientesRecepcion' => $ordenesPendientesRecepcion,
            'ordenesListasParaEntrega' => $ordenesListasParaEntrega,
            'esPropietario' => $esPropietario,
        ]);
    }

    public function store(Request $request, SalidasYConsumosTallerService $salidasService): RedirectResponse
    {
        /** @var UsuarioTaller $usuario */
        $usuario = $request->attributes->get('usuario_taller');
        $conn = ContextoPropietarioTaller::conexion();
        $db = is_string($conn) ? DB::connection($conn) : $conn;

        $datos = $request->validate([
            'almacen_id' => ['required', 'integer', 'min:1'],
            'cliente_nombre' => ['nullable', 'string', 'max:150'],
            'cliente_telefono' => ['nullable', 'string', 'max:40'],
            'orden_folio' => ['nullable', 'string', 'max:40'],
            'modo_pago' => ['required', 'in:efectivo,tarjeta_debito,tarjeta_credito,transferencia,mixto_efectivo,mixto_digital'],
            'pago_1_metodo' => ['nullable', 'in:efectivo,tarjeta_debito,tarjeta_credito,transferencia'],
            'pago_1_monto' => ['nullable', 'numeric', 'min:0'],
            'pago_1_ref' => ['nullable', 'string', 'max:80'],
            'pago_2_metodo' => ['nullable', 'in:tarjeta_debito,tarjeta_credito,transferencia'],
            'pago_2_monto' => ['nullable', 'numeric', 'min:0'],
            'pago_2_ref' => ['nullable', 'string', 'max:80'],
            'descuento' => ['nullable', 'numeric', 'min:0'],
            'notas' => ['nullable', 'string', 'max:500'],
            'items_json' => ['required', 'string'],
            'requiere_factura' => ['nullable', 'boolean'],
            'fiscal_rfc' => ['nullable', 'string', 'max:20'],
            'fiscal_razon_social' => ['nullable', 'string', 'max:200'],
            'fiscal_regimen' => ['nullable', 'string', 'max:120'],
            'fiscal_cp' => ['nullable', 'string', 'max:10'],
            'fiscal_uso_cfdi' => ['nullable', 'string', 'max:120'],
            'fiscal_correo' => ['nullable', 'string', 'max:150'],
        ]);

        $items = json_decode((string) $datos['items_json'], true);
        if (! is_array($items) || count($items) === 0) {
            throw ValidationException::withMessages([
                'items_json' => 'Agrega al menos un producto o servicio al carrito antes de cobrar.',
            ]);
        }

        $requiereFactura = $request->boolean('requiere_factura');
        $datosFiscales = null;
        if ($requiereFactura) {
            $rfc = mb_strtoupper(trim((string) ($datos['fiscal_rfc'] ?? '')));
            $razon = trim((string) ($datos['fiscal_razon_social'] ?? ''));
            $cp = trim((string) ($datos['fiscal_cp'] ?? ''));
            $regimen = trim((string) ($datos['fiscal_regimen'] ?? ''));
            $usoCfdi = trim((string) ($datos['fiscal_uso_cfdi'] ?? ''));
            $correo = trim((string) ($datos['fiscal_correo'] ?? ''));

            if ($rfc === '' || $razon === '' || $cp === '' || $regimen === '' || $usoCfdi === '') {
                throw ValidationException::withMessages([
                    'fiscal_rfc' => 'Para facturación completa RFC, Razón Social, Código Postal, Régimen Fiscal y Uso de CFDI.',
                ]);
            }

            $datosFiscales = [
                'rfc' => $rfc,
                'razon_social' => $razon,
                'regimen_fiscal' => $regimen,
                'codigo_postal' => $cp,
                'uso_cfdi' => $usoCfdi,
                'correo' => $correo,
            ];
        }

        /** @var AlmacenTaller $almacen */
        $almacen = AlmacenTaller::query()
            ->with('sucursal')
            ->where('activo', true)
            ->where('permite_existencias', true)
            ->where('es_virtual', false)
            ->findOrFail((int) $datos['almacen_id']);

        if (! $usuario->esPropietarioGlobal() && $usuario->sucursalAsignadaId() !== null) {
            if ((int) $almacen->sucursal_id !== (int) $usuario->sucursalAsignadaId()) {
                throw ValidationException::withMessages([
                    'almacen_id' => 'No tienes permiso para operar ventas en el almacén de otra sucursal.',
                ]);
            }
        }

        $itemsNormalizados = [];
        $subtotal = 0.0;

        foreach ($items as $rawItem) {
            if (! is_array($rawItem)) {
                continue;
            }
            $tipo = (($rawItem['tipo'] ?? 'producto') === 'servicio') ? 'servicio' : 'producto';
            $cantidad = round((float) ($rawItem['cantidad'] ?? 0), 4);
            $precio = round((float) ($rawItem['precio'] ?? 0), 2);
            $descripcion = trim((string) ($rawItem['nombre'] ?? ''));

            if ($cantidad <= 0 || $precio < 0) {
                throw ValidationException::withMessages([
                    'items_json' => 'Cada ítem del carrito debe tener cantidad mayor a cero y precio válido.',
                ]);
            }

            if ($tipo === 'producto') {
                $productoId = (int) ($rawItem['producto_id'] ?? 0);
                /** @var ProductoTaller|null $producto */
                $producto = ProductoTaller::query()->where('activo', true)->find($productoId);
                if (! $producto) {
                    throw ValidationException::withMessages([
                        'items_json' => 'Uno de los productos seleccionados no existe o está inactivo.',
                    ]);
                }
                $precioUnitario = $precio > 0 ? $precio : round((float) $producto->precio_venta, 2);
                $lineaSubtotal = round($cantidad * $precioUnitario, 2);
                $subtotal += $lineaSubtotal;

                $itemsNormalizados[] = [
                    'tipo_item' => 'producto',
                    'producto' => $producto,
                    'producto_id' => (int) $producto->id,
                    'codigo_sku' => (string) ($producto->sku ?? ''),
                    'descripcion' => $descripcion !== '' ? $descripcion : (string) $producto->nombre,
                    'cantidad' => $cantidad,
                    'precio_unitario' => $precioUnitario,
                    'subtotal' => $lineaSubtotal,
                ];
            } else {
                if ($descripcion === '' || $precio <= 0) {
                    throw ValidationException::withMessages([
                        'items_json' => 'Los conceptos o servicios manuales requieren descripción y precio mayor a cero.',
                    ]);
                }
                $lineaSubtotal = round($cantidad * $precio, 2);
                $subtotal += $lineaSubtotal;

                $itemsNormalizados[] = [
                    'tipo_item' => 'servicio',
                    'producto' => null,
                    'producto_id' => null,
                    'codigo_sku' => 'SERVICIO',
                    'descripcion' => $descripcion,
                    'cantidad' => $cantidad,
                    'precio_unitario' => $precio,
                    'subtotal' => $lineaSubtotal,
                ];
            }
        }

        if (count($itemsNormalizados) === 0) {
            throw ValidationException::withMessages([
                'items_json' => 'El carrito no contiene ítems válidos.',
            ]);
        }

        $subtotal = round($subtotal, 2);
        $descuento = min($subtotal, round((float) ($datos['descuento'] ?? 0), 2));
        $total = round(max(0.0, $subtotal - $descuento), 2);

        $catalogoMetodos = [
            'efectivo' => ['etiqueta' => 'Efectivo', 'sat' => '01'],
            'tarjeta_debito' => ['etiqueta' => 'Tarjeta de Débito', 'sat' => '28'],
            'tarjeta_credito' => ['etiqueta' => 'Tarjeta de Crédito', 'sat' => '04'],
            'transferencia' => ['etiqueta' => 'Transferencia Electrónica', 'sat' => '03'],
        ];
        $metodosDigitales = ['tarjeta_debito', 'tarjeta_credito', 'transferencia'];

        $modoPago = (string) $datos['modo_pago'];
        $m1 = round((float) ($datos['pago_1_monto'] ?? 0), 2);
        $ref1 = trim((string) ($datos['pago_1_ref'] ?? ''));
        $m2 = round((float) ($datos['pago_2_monto'] ?? 0), 2);
        $ref2 = trim((string) ($datos['pago_2_ref'] ?? ''));

        $pagosNormalizados = [];

        if (in_array($modoPago, ['efectivo', 'tarjeta_debito', 'tarjeta_credito', 'transferencia'], true)) {
            $montoUnico = $m1 > 0 ? $m1 : $total;
            if ($modoPago === 'efectivo') {
                if ($montoUnico < $total) {
                    throw ValidationException::withMessages([
                        'pago_1_monto' => 'El efectivo recibido ($' . number_format($montoUnico, 2) . ') no puede ser menor al total ($' . number_format($total, 2) . ').',
                    ]);
                }
            } else {
                $montoUnico = $total;
            }

            $pagosNormalizados[] = [
                'metodo' => $modoPago,
                'etiqueta' => $catalogoMetodos[$modoPago]['etiqueta'],
                'clave_sat' => $catalogoMetodos[$modoPago]['sat'],
                'monto' => $montoUnico,
                'referencia' => ($modoPago !== 'efectivo' && $ref1 !== '') ? $ref1 : null,
            ];
        } elseif ($modoPago === 'mixto_efectivo') {
            $met2 = (string) ($datos['pago_2_metodo'] ?? '');
            if (! in_array($met2, $metodosDigitales, true)) {
                throw ValidationException::withMessages([
                    'pago_2_metodo' => 'En mixto con efectivo solo puedes elegir entre Tarjeta de débito, Tarjeta de crédito o Transferencia.',
                ]);
            }
            if ($m1 <= 0 || $m2 <= 0) {
                throw ValidationException::withMessages([
                    'pago_1_monto' => 'Ingresa montos mayores a cero tanto en Efectivo como en la segunda forma de pago.',
                ]);
            }
            if ($m2 > $total) {
                throw ValidationException::withMessages([
                    'pago_2_monto' => 'El monto de ' . $catalogoMetodos[$met2]['etiqueta'] . ' no puede exceder el total a cobrar.',
                ]);
            }
            if (round($m1 + $m2, 2) < $total) {
                throw ValidationException::withMessages([
                    'pago_1_monto' => 'La suma de Efectivo + ' . $catalogoMetodos[$met2]['etiqueta'] . ' es menor al total ($' . number_format($total, 2) . ').',
                ]);
            }
            $pagosNormalizados[] = [
                'metodo' => 'efectivo',
                'etiqueta' => $catalogoMetodos['efectivo']['etiqueta'],
                'clave_sat' => $catalogoMetodos['efectivo']['sat'],
                'monto' => $m1,
                'referencia' => null,
            ];
            $pagosNormalizados[] = [
                'metodo' => $met2,
                'etiqueta' => $catalogoMetodos[$met2]['etiqueta'],
                'clave_sat' => $catalogoMetodos[$met2]['sat'],
                'monto' => $m2,
                'referencia' => $ref2 !== '' ? $ref2 : null,
            ];
        } elseif ($modoPago === 'mixto_digital') {
            $met1 = (string) ($datos['pago_1_metodo'] ?? '');
            $met2 = (string) ($datos['pago_2_metodo'] ?? '');
            if (! in_array($met1, $metodosDigitales, true) || ! in_array($met2, $metodosDigitales, true)) {
                throw ValidationException::withMessages([
                    'pago_1_metodo' => 'En este modo mixto solo puedes elegir entre Tarjeta de débito, Tarjeta de crédito y Transferencia (máximo 2 partes).',
                ]);
            }
            if ($m1 <= 0 || $m2 <= 0) {
                throw ValidationException::withMessages([
                    'pago_1_monto' => 'Ingresa un monto mayor a cero en ambas partes del pago mixto.',
                ]);
            }
            if (round($m1 + $m2, 2) < $total) {
                throw ValidationException::withMessages([
                    'pago_1_monto' => 'La suma de ambas partes es menor al total a cobrar ($' . number_format($total, 2) . ').',
                ]);
            }
            $pagosNormalizados[] = [
                'metodo' => $met1,
                'etiqueta' => $catalogoMetodos[$met1]['etiqueta'],
                'clave_sat' => $catalogoMetodos[$met1]['sat'],
                'monto' => $m1,
                'referencia' => $ref1 !== '' ? $ref1 : null,
            ];
            $pagosNormalizados[] = [
                'metodo' => $met2,
                'etiqueta' => $catalogoMetodos[$met2]['etiqueta'],
                'clave_sat' => $catalogoMetodos[$met2]['sat'],
                'monto' => $m2,
                'referencia' => $ref2 !== '' ? $ref2 : null,
            ];
        }

        $sumaPagos = round(array_sum(array_column($pagosNormalizados, 'monto')), 2);
        $sumaEfectivo = round(array_sum(array_map(
            fn ($p) => $p['metodo'] === 'efectivo' ? (float) $p['monto'] : 0.0,
            $pagosNormalizados
        )), 2);

        $montoRecibido = $sumaPagos;
        $cambio = round(max(0.0, min($sumaEfectivo, $sumaPagos - $total)), 2);
        $metodoPagoResumen = count($pagosNormalizados) === 1 ? $pagosNormalizados[0]['metodo'] : $modoPago;

        $partesDesglose = array_map(function ($p) {
            $txt = "{$p['etiqueta']} (SAT {$p['clave_sat']}): $" . number_format($p['monto'], 2);
            if (! empty($p['referencia'])) {
                $txt .= " [Ref: {$p['referencia']}]";
            }
            return $txt;
        }, $pagosNormalizados);

        $desgloseTexto = implode(' + ', $partesDesglose);
        if ($requiereFactura && $datosFiscales !== null) {
            $desgloseTexto .= " | FACTURA SOLICITADA — RFC: {$datosFiscales['rfc']} · {$datosFiscales['razon_social']} · CP: {$datosFiscales['codigo_postal']} · Régimen: {$datosFiscales['regimen_fiscal']} · Uso CFDI: {$datosFiscales['uso_cfdi']}";
        }

        $folio = 'POS-' . now()->format('Ymd-His') . '-' . Str::upper(Str::random(4));
        $clienteNombre = trim((string) ($datos['cliente_nombre'] ?? '')) !== ''
            ? trim((string) ($datos['cliente_nombre'] ?? ''))
            : 'Cliente Mostrador';
        $clienteTelefono = trim((string) ($datos['cliente_telefono'] ?? '')) ?: null;
        $ordenFolio = trim((string) ($datos['orden_folio'] ?? '')) ?: null;
        $notasBase = trim((string) ($datos['notas'] ?? ''));
        $notas = trim(implode(' | ', array_filter([$desgloseTexto, $notasBase]))) ?: null;

        $ventaId = $db->transaction(function () use (
            $db,
            $salidasService,
            $almacen,
            $usuario,
            $folio,
            $clienteNombre,
            $clienteTelefono,
            $ordenFolio,
            $metodoPagoResumen,
            $pagosNormalizados,
            $subtotal,
            $descuento,
            $total,
            $montoRecibido,
            $cambio,
            $notas,
            $requiereFactura,
            $datosFiscales,
            $itemsNormalizados
        ): int {
            $id = (int) $db->table('ventas_pos_taller')->insertGetId([
                'empresa_id' => (int) ($usuario->empresa_id ?? 1),
                'sucursal_id' => $almacen->sucursal_id ? (int) $almacen->sucursal_id : null,
                'almacen_id' => (int) $almacen->id,
                'usuario_id' => (int) $usuario->id,
                'folio' => $folio,
                'cliente_nombre' => $clienteNombre,
                'cliente_telefono' => $clienteTelefono,
                'orden_folio' => $ordenFolio,
                'metodo_pago' => $metodoPagoResumen,
                'pagos_json' => json_encode($pagosNormalizados, JSON_UNESCAPED_UNICODE),
                'subtotal' => $subtotal,
                'descuento' => $descuento,
                'total' => $total,
                'monto_recibido' => $montoRecibido,
                'cambio' => $cambio,
                'estado' => 'completada',
                'notas' => $notas,
                'requiere_factura' => $requiereFactura ? 1 : 0,
                'datos_fiscales_json' => $datosFiscales ? json_encode($datosFiscales, JSON_UNESCAPED_UNICODE) : null,
                'vendido_at' => now()->format('Y-m-d H:i:s'),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($itemsNormalizados as $item) {
                if ($item['tipo_item'] === 'producto' && $item['producto'] instanceof ProductoTaller) {
                    $salidasService->registrarSalidaDirecta(
                        $almacen,
                        $item['producto'],
                        $usuario,
                        [
                            'cantidad' => $item['cantidad'],
                            'motivo' => "Venta POS {$folio} — {$item['descripcion']}",
                            'referencia_tipo' => 'venta_pos',
                            'referencia_id' => $id,
                        ]
                    );
                }

                $db->table('detalle_ventas_pos_taller')->insert([
                    'venta_pos_id' => $id,
                    'tipo_item' => $item['tipo_item'],
                    'producto_id' => $item['producto_id'],
                    'codigo_sku' => $item['codigo_sku'],
                    'descripcion' => $item['descripcion'],
                    'cantidad' => $item['cantidad'],
                    'precio_unitario' => $item['precio_unitario'],
                    'subtotal' => $item['subtotal'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            if ($ordenFolio !== null) {
                $this->cerrarOrdenAlCobrarEnPos(
                    (int) ($usuario->empresa_id ?? 1),
                    $ordenFolio,
                    $folio,
                    $total,
                    (string) ($usuario->name ?? 'Mostrador')
                );
            }

            return $id;
        }, 3);

        return redirect()
            ->route('taller.computadoras.pos', ['almacen_id' => $almacen->id, 'ticket' => $ventaId])
            ->with('success', "Venta {$folio} registrada por $" . number_format($total, 2) . ($cambio > 0 ? ' · Cambio: $' . number_format($cambio, 2) : '') . ($requiereFactura ? ' · Factura solicitada' : ''));
    }

    private function obtenerEmpresaActual(int $empresaId): object
    {
        try {
            $emp = DB::connection()->table('empresas')->where('id', $empresaId)->first();
            if ($emp) {
                return $emp;
            }
        } catch (\Throwable) {
        }

        return (object) [
            'id' => $empresaId,
            'nombre' => 'Taller de Cómputo',
            'dominio' => 'canodevops.local',
        ];
    }

    private function obtenerDominioActual(object $empresa): string
    {
        foreach (['dominio', 'domain', 'subdominio'] as $prop) {
            if (! empty($empresa->{$prop}) && is_string($empresa->{$prop})) {
                $val = trim($empresa->{$prop});
                return str_contains($val, '.') ? $val : ($val . '.local');
            }
        }

        return 'canodevops.local';
    }

    private function obtenerConfigInternas(int $empresaId): array
    {
        $jsonPath = storage_path("app/giros/reparacion_computadoras/empresa_{$empresaId}_publica.json");
        $cfg = [];
        if (is_file($jsonPath)) {
            $decoded = json_decode((string) file_get_contents($jsonPath), true);
            if (is_array($decoded)) {
                $cfg = $decoded;
            }
        }

        return array_merge([
            'fuente_familia' => 'Inter, system-ui, -apple-system, sans-serif',
            'color_primario' => '#161c6f',
            'color_acento' => '#1fbbdb',
            'color_fondo' => '#09090b',
            'color_tarjeta' => '#111115',
            'icono_predeterminado' => '💻',
        ], $cfg);
    }

    private function obtenerOrdenesTaller(int $empresaId): array
    {
        $jsonPath = storage_path("app/giros/reparacion_computadoras/empresa_{$empresaId}_ordenes.json");
        if (! is_file($jsonPath)) {
            return [];
        }
        $decoded = json_decode((string) file_get_contents($jsonPath), true);
        if (! is_array($decoded)) {
            return [];
        }
        $lista = array_is_list($decoded) ? $decoded : ($decoded['ordenes'] ?? []);
        return is_array($lista) ? array_values($lista) : [];
    }

    public function recibirOrden(Request $request, string $folio): RedirectResponse
    {
        /** @var UsuarioTaller $usuario */
        $usuario = $request->attributes->get('usuario_taller');
        $empresaId = (int) ($usuario->empresa_id ?? 1);

        $datos = $request->validate([
            'notas_recepcion' => ['nullable', 'string', 'max:500'],
            'almacen_id' => ['nullable', 'integer'],
        ]);

        $rutaOrdenes = storage_path("app/giros/reparacion_computadoras/empresa_{$empresaId}_ordenes.json");
        if (! is_file($rutaOrdenes)) {
            return back()->withErrors(['orden' => 'No se encontró el archivo de órdenes del taller.']);
        }

        $ordenes = json_decode((string) file_get_contents($rutaOrdenes), true);
        if (! is_array($ordenes)) {
            $ordenes = [];
        }

        $encontrada = false;
        $ahora = now()->format('Y-m-d H:i');
        $notas = trim((string) ($datos['notas_recepcion'] ?? ''));

        foreach ($ordenes as &$ord) {
            if (strcasecmp((string) ($ord['folio'] ?? ''), trim($folio)) !== 0) {
                continue;
            }

            $estadoActualNorm = mb_strtolower(trim((string) ($ord['estado'] ?? '')));
            if (! str_contains($estadoActualNorm, 'pendiente de recep')) {
                return back()->withErrors(['orden' => "La orden {$folio} ya no está pendiente de recepción (estado actual: " . ($ord['estado'] ?? '') . ').']);
            }

            $ord['estado'] = 'Recepción';
            if (empty($ord['diagnostico']) || str_contains(mb_strtolower((string) $ord['diagnostico']), 'pendiente de recepción')) {
                $ord['diagnostico'] = 'Pendiente de revisión técnica en taller.';
            }
            $ord['recibido_en_mostrador_at'] = $ahora;
            $ord['recibido_por'] = $usuario->name ?? 'Mostrador';
            $ord['updated_at'] = $ahora;

            if (! isset($ord['historial']) || ! is_array($ord['historial'])) {
                $ord['historial'] = [];
            }

            $detalleHist = 'Equipo recibido físicamente en mostrador por ' . ($usuario->name ?? 'Mostrador') . ' y turnado a taller.';
            if ($notas !== '') {
                $detalleHist .= ' Notas de recepción: ' . $notas;
            }

            $ord['historial'][] = [
                'fecha' => $ahora,
                'estado' => 'Recepción',
                'autor' => $usuario->name ?? 'Mostrador',
                'detalle' => $detalleHist,
            ];

            $encontrada = true;
            break;
        }
        unset($ord);

        if (! $encontrada) {
            return back()->withErrors(['orden' => "No se encontró la orden con folio {$folio}."]);
        }

        file_put_contents($rutaOrdenes, json_encode($ordenes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return redirect()
            ->route('taller.computadoras.pos', ['almacen_id' => $datos['almacen_id'] ?? null])
            ->with('success', "Equipo de la orden {$folio} recibido en mostrador y turnado a taller (estado: Recepción).");
    }

    private function cerrarOrdenAlCobrarEnPos(
        int $empresaId,
        string $ordenFolio,
        string $folioPos,
        float $montoCobrado,
        string $usuarioNombre
    ): void {
        $rutaOrdenes = storage_path("app/giros/reparacion_computadoras/empresa_{$empresaId}_ordenes.json");
        if (! is_file($rutaOrdenes)) {
            return;
        }

        $decoded = json_decode((string) file_get_contents($rutaOrdenes), true);
        if (! is_array($decoded)) {
            return;
        }

        $esListaRaiz = array_is_list($decoded);
        $lista = $esListaRaiz ? $decoded : ($decoded['ordenes'] ?? []);
        if (! is_array($lista)) {
            return;
        }

        $ahora = now()->format('Y-m-d H:i');
        $modificada = false;

        foreach ($lista as &$ord) {
            if (! is_array($ord)) {
                continue;
            }
            if (strcasecmp((string) ($ord['folio'] ?? ''), trim($ordenFolio)) !== 0) {
                continue;
            }

            $estadoActual = (string) ($ord['estado'] ?? '');
            $estadoNorm = mb_strtolower(trim($estadoActual));
            if (in_array($estadoNorm, ['entregado', 'entregada', 'cancelado', 'cancelada'], true)) {
                continue;
            }

            $ord['estado'] = 'Entregado';
            $ord['fecha_entrega'] = $ahora;
            $ord['actualizado_en'] = $ahora;
            $ord['cobrado_en_pos_folio'] = $folioPos;
            $ord['cobrado_por'] = $usuarioNombre;
            if (! isset($ord['costo_final']) || (float) $ord['costo_final'] <= 0) {
                $ord['costo_final'] = $montoCobrado;
            }

            $ord['historial'] = is_array($ord['historial'] ?? null) ? $ord['historial'] : [];
            $ord['historial'][] = [
                'estado' => 'Entregado',
                'nota' => "Orden cobrada en POS ({$folioPos}) por $" . number_format($montoCobrado, 2) . " y entregada al cliente por {$usuarioNombre}.",
                'fecha' => $ahora,
            ];

            $modificada = true;
            break;
        }
        unset($ord);

        if ($modificada) {
            $payload = $esListaRaiz ? array_values($lista) : array_merge($decoded, ['ordenes' => array_values($lista)]);
            file_put_contents($rutaOrdenes, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }
    }
}
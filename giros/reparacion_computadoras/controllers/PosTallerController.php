<?php

/**
 * ============================================================================
 * Controlador de Punto de Venta (POS) del Taller de Computadoras
 * (PosTallerController) — ERP Multitenant
 * ============================================================================
 * Administra la operación de mostrador, cobro, recepción de equipos y cierre
 * de órdenes en el punto de venta del giro de reparación de computadoras:
 * - Renderizado del panel POS (`index`) con almacenes filtrados por
 *   sucursal/rol, productos y existencias disponibles, ventas recientes,
 *   consulta de ticket activo y órdenes pendientes de recepción o listas para
 *   entrega.
 * - Registro transaccional de ventas (`store`), validación de carrito,
 *   datos fiscales, pagos simples o mixtos (máximo 2 partes y claves SAT),
 *   descuento de inventario (`SalidasYConsumosTallerService`), registro de
 *   detalles y cierre automático de orden vinculada.
 * - Recepción física de equipos en mostrador (`recibirOrden`) y cierre de
 *   órdenes al cobrar en POS (`cerrarOrdenAlCobrarEnPos`).
 * - Resolución de empresa, dominio, configuración interna y órdenes desde
 *   almacenamiento/base de datos.
 */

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
    // ------------------------------------------------------------------------
    // Vista principal del punto de venta (POS)
    // ------------------------------------------------------------------------

    /**
     * Carga los catálogos, existencias, ventas recientes, ticket activo y
     * órdenes relevantes para renderizar el panel POS del taller.
     */
    public function index(Request $request, SalidasYConsumosTallerService $salidasService): View
    {
        /** @var UsuarioTaller $usuario */
        $usuario = $request->attributes->get('usuario_taller');
        $conn = ContextoPropietarioTaller::conexion();
        $db = is_string($conn) ? DB::connection($conn) : $conn;

        $empresaId = (int) ($usuario->empresa_id ?? 1);
        $empresa = $this->obtenerEmpresaActual($empresaId);
        $dominio = $this->obtenerDominioActual($empresa);
        $usrPos = $request->attributes->get('usuario_taller') ?? \Illuminate\Support\Facades\Auth::user();
        $configInternas = $this->obtenerConfigInternas($empresaId, isset($usrPos->id) ? (int) $usrPos->id : null);

        $esPropietario = $usuario->esPropietarioGlobal();
        $sucursalFijaId = $usuario->sucursalAsignadaId();

        // Consultar almacenes físicos activos habilitados para existencias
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

        // Mapear existencias disponibles por producto para el almacén seleccionado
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

        // Consultar ventas POS recientes filtradas por sucursal si aplica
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

        // Cargar detalle de ticket consultado si se especifica `?ticket=`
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

        // Clasificar órdenes del taller pendientes de recepción o listas para entrega filtradas por sucursal del almacén
        $almActualObj = $almacenes->firstWhere('id', $almacenSeleccionadoId) ?? $almacenes->first();
        $sucursalFiltroPos = $almActualObj && !empty($almActualObj->sucursal_id) ? (int) $almActualObj->sucursal_id : $sucursalFijaId;

        $ordenesDisponibles = $this->obtenerOrdenesTaller($empresaId);
        $ordenesPorSucursal = array_values(array_filter($ordenesDisponibles, function ($o) use ($sucursalFiltroPos, $almacenSeleccionadoId) {
            $ordSuc = isset($o['sucursal_id']) && $o['sucursal_id'] !== null && $o['sucursal_id'] !== '' ? (int) $o['sucursal_id'] : null;
            $ordAlm = isset($o['almacen_id']) && $o['almacen_id'] !== null && $o['almacen_id'] !== '' ? (int) $o['almacen_id'] : null;

            if ($sucursalFiltroPos === null) {
                return true;
            }
            if ($ordSuc !== null) {
                return $ordSuc === (int) $sucursalFiltroPos;
            }
            if ($ordAlm !== null && $almacenSeleccionadoId > 0) {
                return $ordAlm === (int) $almacenSeleccionadoId;
            }
            return (int) $sucursalFiltroPos === 5;
        }));

        $ordenesPendientesRecepcion = array_values(array_filter($ordenesPorSucursal, function ($o) {
            $est = mb_strtolower(trim((string) ($o['estado'] ?? '')));

            return str_contains($est, 'pendiente de recep');
        }));
        $ordenesListasParaEntrega = array_values(array_filter($ordenesPorSucursal, function ($o) {
            $est = mb_strtolower(trim((string) ($o['estado'] ?? '')));

            return (str_contains($est, 'listo para entrega') || str_contains($est, 'lista para entrega') || str_contains($est, 'listo') || str_contains($est, 'lista')) && ! str_contains($est, 'entregad');
        }));

        
        $turnoActivo = \Giros\ReparacionComputadoras\Controllers\TurnosCajaTallerController::turnoAbiertoParaAlmacen(
            $almacenSeleccionadoId ?? null,
            (int) ($empresa->id ?? 1)
        );
        $resumenTurnoActivo = $turnoActivo
            ? \Giros\ReparacionComputadoras\Controllers\TurnosCajaTallerController::calcularResumenTurno($turnoActivo)
            : null;
        $denominacionesMx = \Giros\ReparacionComputadoras\Controllers\TurnosCajaTallerController::denominacionesMx();
        return view('taller_computadoras::pos.panel', [
            'turnoActivo' => $turnoActivo,
            'resumenTurnoActivo' => $resumenTurnoActivo,
            'denominacionesMx' => $denominacionesMx,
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

    // ------------------------------------------------------------------------
    // Procesamiento y cobro de ventas en el punto de venta
    // ------------------------------------------------------------------------

    /**
     * Valida el carrito, datos fiscales, almacén y formas de pago, y
     * registra de forma atómica la venta, sus partidas, las salidas de
     * inventario y el cierre de la orden vinculada si aplica.
     */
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

        // 1. Validar partidas del carrito
        $items = json_decode((string) $datos['items_json'], true);
        if (! is_array($items) || count($items) === 0) {
            throw ValidationException::withMessages([
                'items_json' => 'Agrega al menos un producto o servicio al carrito antes de cobrar.',
            ]);
        }

        // 2. Validar requisitos fiscales si se solicita factura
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

        // 3. Validar almacén y permisos por sucursal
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

        $folioOrdenVinculada = trim((string) ($datos['orden_folio'] ?? ($request->input('orden_folio') ?? '')));
        $esEntregaGarantiaPos = $folioOrdenVinculada !== '' && str_starts_with(strtoupper($folioOrdenVinculada), 'ORD-GAR-');

        // 4. Normalizar productos y servicios manuales y calcular importes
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
                if ($descripcion === '' || ($precio <= 0 && ! $esEntregaGarantiaPos)) {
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
                $creditoAplicadoPos = 0.0;
        if ($aplicarCreditoPos && $clienteNombre !== '') {
            try {
                $infoCred = FacturacionTallerController::obtenerSaldoCreditoCliente((int) ($usuario->empresa_id ?? 1), $clienteNombre);
                $dispCred = round((float) ($infoCred['saldo_disponible'] ?? 0), 2);
                if ($dispCred > 0) {
                    $baseCobro = max(0.0, $subtotal - $descuento);
                    $creditoAplicadoPos = min($dispCred, $baseCobro);
                    $descuento = round($descuento + $creditoAplicadoPos, 2);
                }
            } catch (\Throwable) {
            }
        }
        $total = round(max(0.0, $subtotal - $descuento), 2);

        // 5. Validar y normalizar formas de pago (simple o mixto de 2 partes)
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

        // Calcular cambio sobre el componente de efectivo (si aplica)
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
        $aplicarCreditoPos = $request->boolean('aplicar_credito_tienda');
        $notasBase = trim((string) ($datos['notas'] ?? ''));
        $notas = trim(implode(' | ', array_filter([$desgloseTexto, $notasBase]))) ?: null;

        // 6. Persistir venta, salidas de inventario, detalle y cierre de orden en transacción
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
            if (class_exists(\Giros\ReparacionComputadoras\Controllers\FacturacionTallerController::class)) { \Giros\ReparacionComputadoras\Controllers\FacturacionTallerController::asegurarTokenVenta((int) $id); }
            if ($requiereFactura && is_array($datosFiscales) && class_exists(\Giros\ReparacionComputadoras\Controllers\FacturacionTallerController::class)) {
                $ventaInsertada = $db->table('ventas_pos_taller')->where('id', $id)->first();
                if ($ventaInsertada) {
                    \Giros\ReparacionComputadoras\Controllers\FacturacionTallerController::emitirDesdePosVenta($ventaInsertada, $datosFiscales);
                }
            }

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

            if ($creditoAplicadoPos > 0) {
                try {
                    FacturacionTallerController::aplicarSaldoCreditoCliente((int) ($usuario->empresa_id ?? 1), $clienteNombre, $creditoAplicadoPos, $folio);
                } catch (\Throwable) {
                }
            }

            return $id;
        }, 3);

        return redirect()
            ->route('taller.computadoras.pos', ['almacen_id' => $almacen->id, 'ticket' => $ventaId])
            ->with('success', "Venta {$folio} registrada por $" . number_format($total, 2) . ($cambio > 0 ? ' · Cambio: $' . number_format($cambio, 2) : '') . ($requiereFactura ? ' · Factura solicitada' : ''));
    }

    // ------------------------------------------------------------------------
    // Recepción física y cierre de órdenes vinculadas a POS
    // ------------------------------------------------------------------------

    /**
     * Marca una orden pendiente de recepción como recibida en mostrador y la
     * turna a taller en estado `Recepción`.
     */
    public function recibirOrden(Request $request, string $folio): RedirectResponse
    {
        /** @var UsuarioTaller $usuario */
        $usuario = $request->attributes->get('usuario_taller');
        $empresaId = (int) ($usuario->empresa_id ?? 1);

        $datos = $request->validate([
            'notas_recepcion' => ['nullable', 'string', 'max:500'],
            'almacen_id' => ['nullable', 'integer'],
        ]);

        $folioLimpio = strtoupper(trim($folio));
        $ahora = now()->format('Y-m-d H:i');
        $notas = trim((string) ($datos['notas_recepcion'] ?? ''));
        $autor = (string) ($usuario->name ?? 'Mostrador');

        $baseConfig = config('database.connections.' . config('database.default'));
        $baseConfig['database'] = 'erp_reparacion_computadoras';
        config(['database.connections.taller_recibir_bd_tmp' => $baseConfig]);

        $db = \Illuminate\Support\Facades\DB::connection('taller_recibir_bd_tmp');
        $sc = \Illuminate\Support\Facades\Schema::connection('taller_recibir_bd_tmp');

        if (! $sc->hasTable('ordenes_reparacion')) {
            return back()->withErrors(['orden' => 'No se encontró la tabla de órdenes en base de datos.']);
        }

        $query = $db->table('ordenes_reparacion')
            ->whereRaw('UPPER(TRIM(folio)) = ?', [$folioLimpio]);
        if ($sc->hasColumn('ordenes_reparacion', 'empresa_id') && $empresaId > 0) {
            $query->where('empresa_id', $empresaId);
        }

        $orden = $query->first();
        if (! $orden) {
            return back()->withErrors(['orden' => "No se encontró la orden con folio {$folio}."]);
        }

        $estadoActualNorm = mb_strtolower(trim((string) ($orden->estado ?? '')));
        if (! str_contains($estadoActualNorm, 'pendiente de recep')) {
            return back()->withErrors(['orden' => "La orden {$folio} ya no está pendiente de recepción (estado actual: " . ($orden->estado ?? '') . ').']);
        }

        $historial = [];
        if (! empty($orden->historial)) {
            $dec = json_decode((string) $orden->historial, true);
            if (is_array($dec)) {
                $historial = $dec;
            }
        }

        $detalleHist = "Equipo recibido físicamente en mostrador por {$autor} y turnado a taller.";
        if ($notas !== '') {
            $detalleHist .= " Notas de recepción: {$notas}";
        }

        $historial[] = [
            'fecha' => $ahora,
            'estado' => 'Recepción',
            'autor' => $autor,
            'detalle' => $detalleHist,
        ];

        $updateData = [
            'estado' => 'Recepción',
            'updated_at' => now(),
        ];

        if ($sc->hasColumn('ordenes_reparacion', 'diagnostico')) {
            $diagActual = trim((string) ($orden->diagnostico ?? ''));
            if ($diagActual === '' || str_contains(mb_strtolower($diagActual), 'pendiente de recepción')) {
                $updateData['diagnostico'] = 'Pendiente de revisión técnica en taller.';
            }
        }
        if ($sc->hasColumn('ordenes_reparacion', 'actualizado_en')) {
            $updateData['actualizado_en'] = $ahora;
        }
        if ($sc->hasColumn('ordenes_reparacion', 'historial')) {
            $updateData['historial'] = json_encode($historial, JSON_UNESCAPED_UNICODE);
        }
        if (! empty($datos['almacen_id']) && $sc->hasColumn('ordenes_reparacion', 'almacen_id')) {
            $updateData['almacen_id'] = (int) $datos['almacen_id'];
        }

        $db->table('ordenes_reparacion')
            ->where('id', $orden->id)
            ->update($updateData);

        return redirect()
            ->route('taller.computadoras.pos', ['almacen_id' => $datos['almacen_id'] ?? null])
            ->with('success', "Equipo de la orden {$folio} recibido en mostrador y turnado a taller (estado: Recepción).");
    }

    /**
     * Cierra y marca como `Entregado` una orden de reparación cuando es
     * cobrada en POS, registrando folio de venta, monto y usuario.
     */
    private function cerrarOrdenAlCobrarEnPos(
        int $empresaId,
        string $ordenFolio,
        string $folioPos,
        float $montoCobrado,
        string $usuarioNombre
    ): void {
        $rutaOrdenes = storage_path("app/giros/reparacion_computadoras/empresa_{$empresaId}_ordenes.json");
        $lista = [];
        $esListaRaiz = true;
        $decoded = [];
        $tieneJson = false;

        if (is_file($rutaOrdenes)) {
            $decodedTmp = json_decode((string) file_get_contents($rutaOrdenes), true);
            if (is_array($decodedTmp)) {
                $decoded = $decodedTmp;
                $esListaRaiz = array_is_list($decoded);
                $listaTmp = $esListaRaiz ? $decoded : ($decoded['ordenes'] ?? []);
                if (is_array($listaTmp)) {
                    $lista = $listaTmp;
                    $tieneJson = true;
                }
            }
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

            $esGarCierre = str_starts_with(strtoupper(trim((string) ($ord['folio'] ?? $ordenFolio))), 'ORD-GAR-')
                || str_contains(mb_strtolower((string) ($ord['servicio'] ?? '')), 'garantía')
                || str_contains(mb_strtolower((string) ($ord['servicio'] ?? '')), 'garantia')
                || str_contains(mb_strtolower((string) ($ord['falla_reportada'] ?? '')), '[garantía')
                || str_contains(mb_strtolower((string) ($ord['falla_reportada'] ?? '')), '[garantia');

            $estadoFinalPos = $esGarCierre ? 'Entregado por garantía' : 'Entregado';

            $ord['estado'] = $estadoFinalPos;
            $ord['fecha_entrega'] = $ahora;
            $ord['actualizado_en'] = $ahora;
            $ord['cobrado_en_pos_folio'] = $folioPos;
            $ord['cobrado_por'] = $usuarioNombre;
            if (! isset($ord['costo_final']) || (float) $ord['costo_final'] <= 0) {
                $ord['costo_final'] = $montoCobrado;
            }

            $ord['historial'] = is_array($ord['historial'] ?? null) ? $ord['historial'] : [];
            $ord['historial'][] = [
                'estado' => $estadoFinalPos,
                'nota' => $esGarCierre
                    ? "Equipo entregado por garantía en mostrador/POS ({$folioPos}, sin cobro) por {$usuarioNombre}."
                    : "Orden cobrada en POS ({$folioPos}) por $" . number_format($montoCobrado, 2) . " y entregada al cliente por {$usuarioNombre}.",
                'fecha' => $ahora,
            ];

            try {
                $dbCfg = config('database.connections.' . config('database.default'));
                $dbCfg['database'] = 'erp_reparacion_computadoras';
                config(['database.connections.taller_pos_gar_sync' => $dbCfg]);
                $dbG = \Illuminate\Support\Facades\DB::connection('taller_pos_gar_sync');
                $scG = \Illuminate\Support\Facades\Schema::connection('taller_pos_gar_sync');

                if ($scG->hasTable('ordenes_reparacion')) {
                    $filaOrdBd = $dbG->table('ordenes_reparacion')
                        ->where('empresa_id', $empresaId)
                        ->where('folio', $ordenFolio)
                        ->first();
                    if ($filaOrdBd) {
                        $dbG->table('ordenes_reparacion')
                            ->where('id', $filaOrdBd->id)
                            ->update([
                                'estado' => $estadoFinalPos,
                                'actualizado_en' => $ahora,
                                'updated_at' => now(),
                            ]);

                        if ($scG->hasTable('garantias_servicio_taller')) {
                            $mG = [];
                            if (preg_match('/\[GARANT[IÍ]A\s+([A-Z0-9\-]+)/iu', (string) ($filaOrdBd->falla_reportada ?? ''), $mG)
                                || preg_match('/\(([A-Z0-9\-]+)\)/u', (string) ($filaOrdBd->servicio ?? ''), $mG)) {
                                $dbG->table('garantias_servicio_taller')
                                    ->where('empresa_id', $empresaId)
                                    ->where('folio_garantia', trim((string) $mG[1]))
                                    ->update([
                                        'estado_garantia' => $estadoFinalPos,
                                        'updated_at' => now(),
                                    ]);
                            }
                        }
                    }
                }
            } catch (\Throwable) {
            }

            $modificada = true;
            break;
        }
        unset($ord);

        if ($modificada && $tieneJson) {
            $payload = $esListaRaiz ? array_values($lista) : array_merge($decoded, ['ordenes' => array_values($lista)]);
            file_put_contents($rutaOrdenes, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }

        try {
            $dbCfg = config('database.connections.' . config('database.default'));
            $dbCfg['database'] = 'erp_reparacion_computadoras';
            config(['database.connections.taller_pos_cierre_bd' => $dbCfg]);
            $dbC = DB::connection('taller_pos_cierre_bd');
            $scC = Schema::connection('taller_pos_cierre_bd');

            if ($scC->hasTable('ordenes_reparacion')) {
                $filaOrdC = $dbC->table('ordenes_reparacion')
                    ->where('empresa_id', $empresaId)
                    ->where('folio', $ordenFolio)
                    ->first();

                if ($filaOrdC) {
                    $esGarC = str_starts_with(strtoupper(trim((string) ($filaOrdC->folio ?? $ordenFolio))), 'ORD-GAR-')
                        || str_contains(mb_strtolower((string) ($filaOrdC->servicio ?? '')), 'garantía')
                        || str_contains(mb_strtolower((string) ($filaOrdC->servicio ?? '')), 'garantia')
                        || str_contains(mb_strtolower((string) ($filaOrdC->falla_reportada ?? '')), '[garantía')
                        || str_contains(mb_strtolower((string) ($filaOrdC->falla_reportada ?? '')), '[garantia');

                    $estadoCierreBd = $esGarC ? 'Entregado por garantía' : 'Entregado';

                    $dbC->table('ordenes_reparacion')
                        ->where('id', $filaOrdC->id)
                        ->update([
                            'estado' => $estadoCierreBd,
                            'actualizado_en' => $ahora,
                            'updated_at' => now(),
                        ]);

                    if ($esGarC && $scC->hasTable('garantias_servicio_taller')) {
                        $mG = [];
                        if (preg_match('/\[GARANT[IÍ]A\s+([A-Z0-9\-]+)/iu', (string) ($filaOrdC->falla_reportada ?? ''), $mG)
                            || preg_match('/\(([A-Z0-9\-]+)\)/u', (string) ($filaOrdC->servicio ?? ''), $mG)) {
                            $dbC->table('garantias_servicio_taller')
                                ->where('empresa_id', $empresaId)
                                ->where('folio_garantia', trim((string) $mG[1]))
                                ->update([
                                    'estado_garantia' => $estadoCierreBd,
                                    'updated_at' => now(),
                                ]);
                        }
                    }
                }
            }
        } catch (\Throwable) {
        }
    }

    // ------------------------------------------------------------------------
    // Helpers de resolución de empresa, dominio, configuración y órdenes
    // ------------------------------------------------------------------------

    /**
     * Obtiene el registro de la empresa actual o un objeto de respaldo si no
     * existe en base de datos.
     */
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

    /**
     * Resuelve el dominio asociado a la empresa o el dominio predeterminado.
     */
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

    /**
     * Carga la configuración visual interna de la empresa desde JSON,
     * combinada con los valores predeterminados.
     */
    private function obtenerConfigInternas(int $empresaId, ?int $usuarioId = null): array
    {
        require_once __DIR__ . '/AutogestionTallerController.php';

        $uid = $usuarioId;
        if (! $uid) {
            $authUsr = request()->attributes->get('usuario_taller') ?? \Illuminate\Support\Facades\Auth::user();
            if (isset($authUsr->id)) {
                $uid = (int) $authUsr->id;
            }
        }

        return \Giros\ReparacionComputadoras\Controllers\AutogestionTallerController::cargarConfiguracionPorAmbitoUsuario(
            $empresaId,
            'internas',
            $uid
        );
    }

    /**
     * Lee el arreglo de órdenes del taller para la empresa desde JSON.
     */
    private function obtenerOrdenesTaller(int $empresaId): array
    {
        $baseConfig = config('database.connections.' . config('database.default'));
        $baseConfig['database'] = 'erp_reparacion_computadoras';
        config(['database.connections.taller_pos_ord_tmp' => $baseConfig]);

        try {
            $sc = \Illuminate\Support\Facades\Schema::connection('taller_pos_ord_tmp');
            if ($sc->hasTable('ordenes_reparacion')) {
                $db = \Illuminate\Support\Facades\DB::connection('taller_pos_ord_tmp');
                $q = $db->table('ordenes_reparacion');
                if ($sc->hasColumn('ordenes_reparacion', 'empresa_id') && $empresaId > 0) {
                    $q->where('empresa_id', $empresaId);
                }
                $rows = $q->orderByDesc('id')->get();
                $out = [];
                foreach ($rows as $r) {
                    $out[] = [
                        'id' => $r->id ?? null,
                        'folio' => (string) ($r->folio ?? ''),
                        'cliente_id' => $r->cliente_id ?? null,
                        'cliente_nombre' => (string) ($r->cliente_nombre ?? 'Cliente Mostrador'),
                        'cliente_correo' => (string) ($r->cliente_correo ?? ''),
                        'equipo' => (string) ($r->equipo ?? trim(($r->tipo_equipo ?? '') . ' ' . ($r->falla_reportada ?? ''))),
                        'tipo_equipo' => (string) ($r->tipo_equipo ?? ''),
                        'serie' => (string) ($r->serie ?? ''),
                        'servicio' => (string) ($r->servicio ?? ''),
                        'falla' => (string) ($r->falla ?? ($r->falla_reportada ?? '')),
                        'diagnostico' => (string) ($r->diagnostico ?? ($r->diagnostico_tecnico ?? '')),
                        'costo_estimado' => (float) ($r->costo_estimado ?? 0),
                        'costo_final' => (float) ($r->costo_final ?? ($r->costo_estimado ?? 0)),
                        'estado' => (string) ($r->estado ?? ''),
                        'sucursal_id' => isset($r->sucursal_id) && $r->sucursal_id !== null ? (int) $r->sucursal_id : null,
                        'almacen_id' => isset($r->almacen_id) && $r->almacen_id !== null ? (int) $r->almacen_id : null,
                        'actualizado_en' => (string) ($r->actualizado_en ?? ($r->updated_at ?? ($r->created_at ?? ''))),
                    ];
                }
                return $out;
            }
        } catch (\Throwable $e) {
            // Continuar a fallback
        }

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
    public function ticketTermico(\Illuminate\Http\Request $request, int $ventaId)
    {
        $baseConfig = config('database.connections.' . config('database.default'));
        $baseConfig['database'] = 'erp_reparacion_computadoras';
        config(['database.connections.taller_rep_runtime' => $baseConfig]);
        $db = \Illuminate\Support\Facades\DB::connection('taller_rep_runtime');
        $schema = \Illuminate\Support\Facades\Schema::connection('taller_rep_runtime');

        $venta = $db->table('ventas_pos_taller')->where('id', $ventaId)->first();
        abort_if(! $venta, 404, 'Ticket no encontrado.');

        $detalles = $db->table('detalle_ventas_pos_taller')
            ->where('venta_pos_id', $venta->id)
            ->orderBy('id')
            ->get();

        $empresaNombre = 'Taller CanoDevsOps';
        $empresaRfc = null;

        if ($schema->hasTable('configuraciones_taller')) {
            $cfg = $db->table('configuraciones_taller')
                ->where('empresa_id', $venta->empresa_id ?? 1)
                ->first();
            if ($cfg) {
                $empresaNombre = $cfg->nombre_comercial ?? $cfg->razon_social ?? $cfg->nombre ?? $empresaNombre;
                $empresaRfc = $cfg->rfc ?? null;
            }
        }

        // Intentar obtener nombre/RFC desde base principal si existe tabla empresas
        try {
            $mainDb = \Illuminate\Support\Facades\DB::connection();
            $mainSchema = \Illuminate\Support\Facades\Schema::connection();
            if ($mainSchema->hasTable('empresas')) {
                $empRow = $mainDb->table('empresas')->where('id', $venta->empresa_id ?? 1)->first();
                if ($empRow) {
                    $empresaNombre = $empRow->nombre_comercial ?? $empRow->razon_social ?? $empRow->nombre ?? $empresaNombre;
                    $empresaRfc = $empRow->rfc ?? $empresaRfc;
                }
            }
        } catch (\Throwable $e) {
            // Ignorar si no existe en conexión principal
        }

        $almacen = $venta->almacen_id
            ? $db->table('almacenes_taller')->where('id', $venta->almacen_id)->first()
            : null;

        $sucursalNombre = null;
        $sucursalDireccion = null;

        if (!empty($venta->sucursal_id) && $schema->hasTable('sucursales_taller')) {
            $suc = $db->table('sucursales_taller')->where('id', $venta->sucursal_id)->first();
            if ($suc) {
                $sucursalNombre = $suc->nombre ?? null;
                $sucursalDireccion = $suc->direccion ?? $suc->domicilio ?? null;
            }
        }

        if (! $sucursalNombre && $almacen) {
            $rawAlm = (string) ($almacen->nombre ?? '');
            if (str_contains($rawAlm, ' - ')) {
                $partes = explode(' - ', $rawAlm);
                $sucursalNombre = trim(end($partes));
            } else {
                $sucursalNombre = $rawAlm !== '' ? $rawAlm : null;
            }
            $sucursalDireccion = $sucursalDireccion ?? ($almacen->direccion ?? null);
        }

        // Resolver turno de la venta
        $turnoLabel = null;
        if (!empty($venta->turno_nombre)) {
            $turnoLabel = $venta->turno_nombre;
        } elseif (!empty($venta->turno)) {
            $turnoLabel = $venta->turno;
        } elseif (!empty($venta->turno_id) && $schema->hasTable('turnos_pos_taller')) {
            $tRow = $db->table('turnos_pos_taller')->where('id', $venta->turno_id)->first();
            if ($tRow) {
                $turnoLabel = $tRow->nombre ?? $tRow->turno ?? null;
            }
        }

        if (! $turnoLabel && !empty($venta->vendido_at)) {
            $hora = (int) date('G', strtotime((string) $venta->vendido_at));
            if ($hora >= 6 && $hora < 14) {
                $turnoLabel = 'Matutino';
            } elseif ($hora >= 14 && $hora < 22) {
                $turnoLabel = 'Vespertino';
            } else {
                $turnoLabel = 'Nocturno';
            }
        }

        return view('taller_computadoras::pos.ticket_termico', [
            'venta' => $venta,
            'detalles' => $detalles,
            'empresaNombre' => $empresaNombre,
            'empresaRfc' => $empresaRfc,
            'sucursalNombre' => $sucursalNombre,
            'sucursalDireccion' => $sucursalDireccion,
            'turnoLabel' => $turnoLabel,
        ]);
    }

    public function sincronizarOffline(Request $request, SalidasYConsumosTallerService $salidasService)
    {
        $ventas = $request->input('ventas', []);
        if (! is_array($ventas) || count($ventas) === 0) {
            return response()->json([
                'ok' => true,
                'sincronizadas' => 0,
                'errores' => [],
            ]);
        }

        $sincronizadas = 0;
        $errores = [];

        foreach ($ventas as $idx => $payload) {
            if (! is_array($payload)) {
                $errores[] = ['indice' => $idx, 'error' => 'Estructura de venta inválida'];
                continue;
            }

            $folioOffline = (string) ($payload['folio_offline'] ?? ('OFFLINE-' . ($idx + 1)));
            $notaOriginal = trim((string) ($payload['notas'] ?? ''));
            $payload['notas'] = trim($notaOriginal . ' [Sincronizada desde modo offline: ' . $folioOffline . ']');
            if (empty($payload['items_json']) && isset($payload['items']) && is_array($payload['items'])) {
                $payload['items_json'] = json_encode($payload['items'], JSON_UNESCAPED_UNICODE);
            }

            try {
                $subRequest = Request::create(
                    $request->getUri(),
                    'POST',
                    $payload,
                    $request->cookies->all(),
                    [],
                    $request->server->all()
                );
                $subRequest->setLaravelSession($request->session());
                $subRequest->attributes->set('usuario_taller', $request->attributes->get('usuario_taller'));

                $this->store($subRequest, $salidasService);
                $sincronizadas++;
            } catch (\Illuminate\Validation\ValidationException $ve) {
                $errores[] = [
                    'folio_offline' => $folioOffline,
                    'error' => collect($ve->errors())->flatten()->implode(' | '),
                ];
            } catch (\Throwable $th) {
                $errores[] = [
                    'folio_offline' => $folioOffline,
                    'error' => $th->getMessage(),
                ];
            }
        }

        return response()->json([
            'ok' => count($errores) === 0,
            'sincronizadas' => $sincronizadas,
            'errores' => $errores,
        ]);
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
        $dirRel = "taller/evidencias/{$folioLimpio}/{$etapaLimpia}";
        $dirAbs = storage_path("app/public/{$dirRel}");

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
                        'url' => '/storage/' . "{$dirRel}/{$nombre}",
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
                    'url' => '/storage/' . "{$dirRel}/{$nombre}",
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
        $dirRel = "taller/evidencias/{$folioLimpio}/{$etapaLimpia}";
        $dirAbs = storage_path("app/public/{$dirRel}");
        if (! is_dir($dirAbs)) {
            @mkdir($dirAbs, 0775, true);
        }
        $nombre = "firma_{$etapaLimpia}_" . date('Ymd_His') . '_' . substr(md5(uniqid('', true)), 0, 6) . ".{$ext}";
        if (@file_put_contents($dirAbs . DIRECTORY_SEPARATOR . $nombre, $bin) !== false) {
            return '/storage/' . "{$dirRel}/{$nombre}";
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

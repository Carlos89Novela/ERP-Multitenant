<?php

namespace Giros\ReparacionComputadoras\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;

class FacturacionTallerController extends Controller
{
    public static function conexion(): \Illuminate\Database\Connection
    {
        $dbCfg = config('database.connections.mysql', []);
        $dbCfg['database'] = 'erp_reparacion_computadoras';
        config(['database.connections.taller_rep_db' => $dbCfg]);
        DB::purge('taller_rep_db');

        return DB::connection('taller_rep_db');
    }

        public static function regimenesFiscalesSat(): array
    {
        return [
            '601' => '601 - General de Ley Personas Morales',
            '603' => '603 - Personas Morales con Fines no Lucrativos',
            '605' => '605 - Sueldos y Salarios e Ingresos Asimilados a Salarios',
            '606' => '606 - Arrendamiento',
            '607' => '607 - Régimen de Enajenación o Adquisición de Bienes',
            '608' => '608 - Demás ingresos',
            '610' => '610 - Residentes en el Extranjero sin Establecimiento Permanente en México',
            '611' => '611 - Ingresos por Dividendos (socios y accionistas)',
            '612' => '612 - Personas Físicas con Actividades Empresariales y Profesionales',
            '614' => '614 - Ingresos por intereses',
            '615' => '615 - Régimen de los ingresos por obtención de premios',
            '616' => '616 - Sin obligaciones fiscales',
            '620' => '620 - Sociedades Cooperativas de Producción que optan por diferir sus ingresos',
            '621' => '621 - Incorporación Fiscal',
            '622' => '622 - Actividades Agrícolas, Ganaderas, Silvícolas y Pesqueras',
            '623' => '623 - Opcional para Grupos de Sociedades',
            '624' => '624 - Coordinados',
            '625' => '625 - Régimen de las Actividades Empresariales con ingresos a través de Plataformas Tecnológicas',
            '626' => '626 - Régimen Simplificado de Confianza (RESICO)',
        ];
    }

    public static function usosCfdiSat(): array
    {
        return [
            'G01' => 'G01 - Adquisición de mercancías',
            'G02' => 'G02 - Devoluciones, descuentos o bonificaciones',
            'G03' => 'G03 - Gastos en general',
            'I01' => 'I01 - Construcciones',
            'I02' => 'I02 - Mobiliario y equipo de inversión por cámaras',
            'I03' => 'I03 - Equipo de transporte',
            'I04' => 'I04 - Equipo de cómputo y accesorios',
            'I05' => 'I05 - Dados, troqueles, moldes, matrices y herramental',
            'I06' => 'I06 - Comunicaciones telefónicas',
            'I07' => 'I07 - Comunicaciones satelitales',
            'I08' => 'I08 - Otra maquinaria y equipo',
            'D01' => 'D01 - Honorarios médicos, dentales y gastos hospitalarios',
            'D02' => 'D02 - Gastos médicos por incapacidad o discapacidad',
            'D03' => 'D03 - Gastos funerales',
            'D04' => 'D04 - Donativos',
            'D05' => 'D05 - Intereses reales efectivamente pagados por créditos hipotecarios (casa habitación)',
            'D06' => 'D06 - Aportaciones complementarias de retiro / SAR',
            'D07' => 'D07 - Primas por seguros de gastos médicos',
            'D08' => 'D08 - Gastos de transportación escolar obligatoria',
            'D09' => 'D09 - Depósitos en cuentas para el ahorro, primas que tengan como base planes de pensiones',
            'D10' => 'D10 - Pagos por servicios educativos (colegiaturas)',
            'CPS01' => 'CPS01 - Pagos',
            'S01' => 'S01 - Sin efectos fiscales',
            'CP01' => 'CP01 - Pagos',
            'CN01' => 'CN01 - Nómina',
        ];
    }

    public static function mapearFormaPagoSat(?string $metodoPos): string
    {
        $m = mb_strtolower(trim((string) $metodoPos));
        return match (true) {
            str_contains($m, 'efectivo') => '01',
            str_contains($m, 'cheque') => '02',
            str_contains($m, 'transfer') => '03',
            str_contains($m, 'credito') || str_contains($m, 'crédito') => '04',
            str_contains($m, 'debito') || str_contains($m, 'débito') || str_contains($m, 'tarjeta') => '28',
            default => '99',
        };
    }

    /**
     * Genera o recupera el token_autofactura de una venta POS en base de datos.
     */
    public static function asegurarTokenVenta(int $ventaId): string
    {
        $conn = static::conexion();
        $venta = $conn->table('ventas_pos_taller')->where('id', $ventaId)->first();
        if (! $venta) {
            return '';
        }

        if (! empty($venta->token_autofactura)) {
            return (string) $venta->token_autofactura;
        }

        $token = Str::random(40);
        $conn->table('ventas_pos_taller')
            ->where('id', $ventaId)
            ->update(['token_autofactura' => $token, 'updated_at' => now()]);

        return $token;
    }

    /**
     * CANAL 1: Emisión / timbrado directo desde el POS (AJAX o Form).
     */
    public function facturarDesdePos(Request $request)
    {
        $validated = $request->validate([
            'venta_id' => ['nullable', 'integer'],
            'folio_venta' => ['nullable', 'string', 'max:45'],
            'rfc' => ['required', 'string', 'min:12', 'max:13'],
            'razon_social' => ['required', 'string', 'max:220'],
            'codigo_postal' => ['required', 'string', 'size:5'],
            'regimen_fiscal' => ['required', 'string', 'max:10'],
            'uso_cfdi' => ['required', 'string', 'max:10'],
            'correo' => ['nullable', 'email', 'max:160'],
            'observaciones' => ['nullable', 'string', 'max:500'],
        ]);

        $conn = static::conexion();
        $usuario = Auth::user();
        $empresaId = (int) ($usuario->empresa_id ?? $request->session()->get('taller_empresa_id', 1) ?: 1);

        $queryVenta = $conn->table('ventas_pos_taller')->where('empresa_id', $empresaId);
        if (! empty($validated['venta_id'])) {
            $queryVenta->where('id', (int) $validated['venta_id']);
        } elseif (! empty($validated['folio_venta'])) {
            $queryVenta->where('folio', trim((string) $validated['folio_venta']));
        } else {
            return $this->responderError($request, 'Debes indicar la venta o el folio del ticket a facturar.');
        }

        $venta = $queryVenta->first();
        if (! $venta) {
            return $this->responderError($request, 'No se encontró la venta seleccionada en el POS.');
        }

        $factura = $this->emitirFacturaParaVenta($venta, $validated, 'pos');

        $urlComprobante = route('taller.computadoras.facturacion.comprobante', ['uuid' => $factura->uuid_fiscal]);
        $urlQr = route('taller.computadoras.autofactura.qr', ['token' => $factura->token_autofactura]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok' => true,
                'message' => 'Factura emitida correctamente desde POS.',
                'factura' => $factura,
                'comprobante_url' => $urlComprobante,
                'autofactura_url' => $urlQr,
            ]);
        }

        return redirect()
            ->route('taller.computadoras.pos.index')
            ->with('status', "Factura {$factura->folio_factura} generada correctamente (UUID: {$factura->uuid_fiscal}).");
    }

    /**
     * CANAL 2: Portal público de facturación desde la página principal del giro.
     */
    public function portalPublico(Request $request)
    {
        try { static::facturarPendientesPublicoGeneralTresDias(); } catch (\Throwable) {}

        $empresaId = (int) ($request->query('empresa_id') ?: $request->session()->get('taller_empresa_id', 1) ?: 1);
        $config = class_exists(AutogestionTallerController::class)
            ? AutogestionTallerController::cargarConfiguracionPublica($empresaId)
            : [];

        $folioBuscado = strtoupper(trim((string) $request->query('folio', '')));
        $ventaEncontrada = null;
        $detallesVenta = [];
        $facturaExistente = null;
        $errorBusqueda = null;

        if ($folioBuscado !== '') {
            $conn = static::conexion();
            $ventaEncontrada = $conn->table('ventas_pos_taller')
                ->where(function ($q) use ($folioBuscado) {
                    $q->where('folio', $folioBuscado)
                      ->orWhere('orden_folio', $folioBuscado);
                })
                ->orderByDesc('id')
                ->first();

            if (! $ventaEncontrada) {
                $errorBusqueda = "No encontramos ningún ticket o venta con el folio «{$folioBuscado}». Verifica tu comprobante.";
            } else {
                static::asegurarTokenVenta((int) $ventaEncontrada->id);
                $ventaEncontrada = $conn->table('ventas_pos_taller')->where('id', $ventaEncontrada->id)->first();
                $detallesVenta = $conn->table('detalle_ventas_pos_taller')
                    ->where('venta_pos_id', $ventaEncontrada->id)
                    ->get()
                    ->all();
                $facturaExistente = $conn->table('facturas_taller')
                    ->where('venta_pos_id', $ventaEncontrada->id)
                    ->where('estado', 'emitida')
                    ->first();
            }
        }

        $datosFiscalesCliente = null;
        if ($ventaEncontrada) {
            try {
                $connCli = static::conexion();
                $schCli = Schema::connection($connCli->getName());
                if ($schCli->hasTable('clientes_taller')) {
                    $qCli = $connCli->table('clientes_taller');
                    if (! empty($ventaEncontrada->cliente_id)) {
                        $qCli->where('id', (int) $ventaEncontrada->cliente_id);
                    } elseif (! empty($ventaEncontrada->cliente_nombre)) {
                        $qCli->where('nombre', trim((string) $ventaEncontrada->cliente_nombre));
                    }
                    $cliRow = $qCli->first();
                    if ($cliRow) {
                        $datosFiscalesCliente = [
                            'rfc' => $cliRow->rfc ?? '',
                            'razon_social' => $cliRow->razon_social ?? '',
                            'codigo_postal' => $cliRow->codigo_postal ?? '',
                            'regimen_fiscal' => $cliRow->regimen_fiscal ?? '616',
                            'uso_cfdi' => $cliRow->uso_cfdi ?? 'G03',
                            'correo' => $cliRow->correo_facturacion ?? ($cliRow->email ?? ''),
                        ];
                    }
                }
            } catch (\Throwable) {
            }
        }

        return View::make('taller_computadoras::publica.facturacion', [
            'empresaId' => $empresaId,
            'config' => $config,
            'folioBuscado' => $folioBuscado,
            'venta' => $ventaEncontrada,
            'detalles' => $detallesVenta,
            'factura' => $facturaExistente,
            'errorBusqueda' => $errorBusqueda,
            'regimenes' => static::regimenesFiscalesSat(),
            'usosCfdi' => static::usosCfdiSat(),
            'datosFiscalesCliente' => $datosFiscalesCliente,
            'canal' => 'portal',
        ]);
    }

    /**
     * CANAL 2 (POST): Procesa solicitud de factura enviada desde la página principal / portal.
     */
    public function procesarDesdePortal(Request $request)
    {
        $validated = $request->validate([
            'folio' => ['required', 'string', 'max:45'],
            'total_verificacion' => ['required', 'numeric', 'min:0'],
            'rfc' => ['required', 'string', 'min:12', 'max:13'],
            'razon_social' => ['required', 'string', 'max:220'],
            'codigo_postal' => ['required', 'string', 'size:5'],
            'regimen_fiscal' => ['required', 'string', 'max:10'],
            'uso_cfdi' => ['required', 'string', 'max:10'],
            'correo' => ['required', 'email', 'max:160'],
        ]);

        $conn = static::conexion();
        $folio = strtoupper(trim((string) $validated['folio']));

        $venta = $conn->table('ventas_pos_taller')
            ->where(function ($q) use ($folio) {
                $q->where('folio', $folio)
                  ->orWhere('orden_folio', $folio);
            })
            ->orderByDesc('id')
            ->first();

        if (! $venta) {
            return back()->withInput()->withErrors(['folio' => 'No se encontró una venta con ese folio.']);
        }

        if (abs((float) $venta->total - (float) $validated['total_verificacion']) > 0.05) {
            return back()->withInput()->withErrors([
                'total_verificacion' => 'El monto total capturado no coincide con el ticket registrado ($' . number_format((float) $venta->total, 2) . ').',
            ]);
        }

        $factura = $this->emitirFacturaParaVenta($venta, $validated, 'portal');

        return redirect()
            ->route('taller.computadoras.facturacion.comprobante', ['uuid' => $factura->uuid_fiscal])
            ->with('status', '¡Tu factura fue generada exitosamente!');
    }

    /**
     * CANAL 3 (GET): Entrada directa al escanear el Código QR del ticket/venta.
     */
    public function showPorQr(string $token)
    {
        $conn = static::conexion();
        $venta = $conn->table('ventas_pos_taller')
            ->where('token_autofactura', trim($token))
            ->first();

        abort_if(! $venta, 404, 'El código QR de autofacturación no es válido o no existe.');

        $empresaId = (int) ($venta->empresa_id ?? 1);
        $config = class_exists(AutogestionTallerController::class)
            ? AutogestionTallerController::cargarConfiguracionPublica($empresaId)
            : [];

        $detallesVenta = $conn->table('detalle_ventas_pos_taller')
            ->where('venta_pos_id', $venta->id)
            ->get()
            ->all();

        $facturaExistente = $conn->table('facturas_taller')
            ->where('venta_pos_id', $venta->id)
            ->where('estado', 'emitida')
            ->first();

        return View::make('taller_computadoras::publica.facturacion', [
            'empresaId' => $empresaId,
            'config' => $config,
            'folioBuscado' => $venta->folio,
            'venta' => $venta,
            'detalles' => $detallesVenta,
            'factura' => $facturaExistente,
            'errorBusqueda' => null,
            'regimenes' => static::regimenesFiscalesSat(),
            'usosCfdi' => static::usosCfdiSat(),
            'canal' => 'qr',
            'tokenQr' => $token,
        ]);
    }

    /**
     * CANAL 3 (POST): Emite la factura directamente desde el enlace/QR con token.
     */
    public function procesarPorQr(Request $request, string $token)
    {
        $conn = static::conexion();
        $venta = $conn->table('ventas_pos_taller')
            ->where('token_autofactura', trim($token))
            ->first();

        abort_if(! $venta, 404, 'El código QR de autofacturación no es válido.');

        $validated = $request->validate([
            'rfc' => ['required', 'string', 'min:12', 'max:13'],
            'razon_social' => ['required', 'string', 'max:220'],
            'codigo_postal' => ['required', 'string', 'size:5'],
            'regimen_fiscal' => ['required', 'string', 'max:10'],
            'uso_cfdi' => ['required', 'string', 'max:10'],
            'correo' => ['required', 'email', 'max:160'],
        ]);

        $factura = $this->emitirFacturaParaVenta($venta, $validated, 'qr');

        return redirect()
            ->route('taller.computadoras.facturacion.comprobante', ['uuid' => $factura->uuid_fiscal])
            ->with('status', '¡Factura timbrada mediante QR correctamente!');
    }

    /**
     * Vista imprimible / PDF del comprobante fiscal emitido y su QR de verificación.
     */
    public function verComprobante(string $uuid)
    {
        $conn = static::conexion();
        $factura = $conn->table('facturas_taller')
            ->where('uuid_fiscal', trim($uuid))
            ->first();

        abort_if(! $factura, 404, 'Comprobante fiscal no encontrado.');

        $venta = $factura->venta_pos_id
            ? $conn->table('ventas_pos_taller')->where('id', $factura->venta_pos_id)->first()
            : null;

        $conceptos = json_decode((string) ($factura->conceptos_json ?? '[]'), true) ?: [];
        $config = class_exists(AutogestionTallerController::class)
            ? AutogestionTallerController::cargarConfiguracionPublica((int) $factura->empresa_id)
            : [];

        return View::make('taller_computadoras::publica.comprobante_factura', [
            'factura' => $factura,
            'venta' => $venta,
            'conceptos' => $conceptos,
            'config' => $config,
        ]);
    }

    /**
     * Lógica central transaccional en base de datos para emitir/recuperar factura.
     */
    protected function emitirFacturaParaVenta(object $venta, array $datos, string $canal): object
    {
        $conn = static::conexion();

        return DB::connection('taller_rep_db')->transaction(function () use ($conn, $venta, $datos, $canal) {
            $yaEmitida = $conn->table('facturas_taller')
                ->where('venta_pos_id', $venta->id)
                ->where('estado', 'emitida')
                ->lockForUpdate()
                ->first();

            if ($yaEmitida) {
                return $yaEmitida;
            }

            $token = ! empty($venta->token_autofactura)
                ? (string) $venta->token_autofactura
                : Str::random(40);

            $total = round((float) $venta->total, 2);
            $subtotal = round($total / 1.16, 2);
            $iva = round($total - $subtotal, 2);

            $detalles = $conn->table('detalle_ventas_pos_taller')
                ->where('venta_pos_id', $venta->id)
                ->get()
                ->map(fn ($d) => [
                    'descripcion' => $d->descripcion ?? $d->nombre ?? 'Servicio / Producto técnico',
                    'cantidad' => (float) ($d->cantidad ?? 1),
                    'precio_unitario' => (float) ($d->precio_unitario ?? $d->precio ?? 0),
                    'importe' => (float) ($d->subtotal ?? $d->importe ?? 0),
                ])
                ->values()
                ->all();

            $consecutivo = (int) $conn->table('facturas_taller')
                ->where('empresa_id', (int) $venta->empresa_id)
                ->count() + 1;

            $folioFactura = 'FAC-' . date('Y') . '-' . str_pad((string) $consecutivo, 5, '0', STR_PAD_LEFT);
            $uuidFiscal = (string) Str::uuid();

            $rfc = strtoupper(trim((string) $datos['rfc']));
            $razonSocial = strtoupper(trim((string) $datos['razon_social']));
            $cp = trim((string) $datos['codigo_postal']);
            $regimen = trim((string) $datos['regimen_fiscal']);
            $uso = trim((string) $datos['uso_cfdi']);
            $correo = trim((string) ($datos['correo'] ?? ''));

            $facturaId = $conn->table('facturas_taller')->insertGetId([
                'empresa_id' => (int) $venta->empresa_id,
                'sucursal_id' => $venta->sucursal_id,
                'venta_pos_id' => (int) $venta->id,
                'folio_factura' => $folioFactura,
                'folio_venta' => (string) $venta->folio,
                'orden_folio' => $venta->orden_folio,
                'token_autofactura' => $token,
                'canal' => $canal,
                'rfc' => $rfc,
                'razon_social' => $razonSocial,
                'codigo_postal' => $cp,
                'regimen_fiscal' => $regimen,
                'uso_cfdi' => $uso,
                'correo' => $correo !== '' ? $correo : null,
                'metodo_pago_sat' => 'PUE',
                'forma_pago_sat' => static::mapearFormaPagoSat($venta->metodo_pago ?? null),
                'subtotal' => $subtotal,
                'iva' => $iva,
                'total' => $total,
                'uuid_fiscal' => $uuidFiscal,
                'estado' => 'emitida',
                'conceptos_json' => json_encode($detalles, JSON_UNESCAPED_UNICODE),
                'observaciones' => $datos['observaciones'] ?? null,
                'emitida_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $conn->table('ventas_pos_taller')
                ->where('id', $venta->id)
                ->update([
                    'token_autofactura' => $token,
                    'requiere_factura' => 1,
                    'factura_id' => $facturaId,
                    'datos_fiscales_json' => json_encode([
                        'rfc' => $rfc,
                        'razon_social' => $razonSocial,
                        'codigo_postal' => $cp,
                        'regimen_fiscal' => $regimen,
                        'uso_cfdi' => $uso,
                        'correo' => $correo,
                        'folio_factura' => $folioFactura,
                        'uuid_fiscal' => $uuidFiscal,
                        'canal' => $canal,
                    ], JSON_UNESCAPED_UNICODE),
                    'updated_at' => now(),
                ]);

            return $conn->table('facturas_taller')->where('id', $facturaId)->first();
        });
    }

    protected function responderError(Request $request, string $mensaje)
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['ok' => false, 'message' => $mensaje], 422);
        }

        return back()->withErrors(['facturacion' => $mensaje]);
    }
    public static function emitirDesdePosVenta(object $venta, array $datosFiscales): ?object
    {
        $ctrl = new static();
        $regimenRaw = trim((string) ($datosFiscales['regimen_fiscal'] ?? '616'));
        $usoRaw = trim((string) ($datosFiscales['uso_cfdi'] ?? 'G03'));

        $regimenClave = preg_match('/^([A-Z0-9]+)/', $regimenRaw, $m1) ? $m1[1] : '616';
        $usoClave = preg_match('/^([A-Z0-9]+)/', $usoRaw, $m2) ? $m2[1] : 'G03';

        $factura = $ctrl->emitirFacturaParaVenta($venta, [
            'rfc' => $datosFiscales['rfc'] ?? '',
            'razon_social' => $datosFiscales['razon_social'] ?? '',
            'codigo_postal' => $datosFiscales['codigo_postal'] ?? '00000',
            'regimen_fiscal' => $regimenClave,
            'uso_cfdi' => $usoClave,
            'correo' => $datosFiscales['correo'] ?? null,
        ], 'pos');

        static::enviarComprobanteCorreo($factura);

        return $factura;
    }

    public static function enviarComprobanteCorreo(object $factura): void
    {
        $correo = trim((string) ($factura->correo ?? ''));
        if ($correo === '' || ! filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        try {
            $urlComprobante = route('taller.computadoras.facturacion.comprobante', ['uuid' => $factura->uuid_fiscal]);
            $cuerpo = "Factura emitida: {$factura->folio_factura}\n"
                . "UUID: {$factura->uuid_fiscal}\n"
                . "Ticket de origen: {$factura->folio_venta}\n"
                . "Receptor: {$factura->razon_social} ({$factura->rfc})\n"
                . "Total: $" . number_format((float) $factura->total, 2) . "\n"
                . "Consultar / Imprimir comprobante: {$urlComprobante}\n";

            Mail::raw($cuerpo, function ($message) use ($correo, $factura) {
                $message->to($correo)
                    ->subject("Factura {$factura->folio_factura} — Ticket {$factura->folio_venta}");
            });
        } catch (\Throwable $e) {
            Log::warning('No se pudo enviar correo de factura ' . ($factura->folio_factura ?? '') . ': ' . $e->getMessage());
        }
    }

    /**
     * Emite automáticamente una Nota de Crédito (CFDI Egreso, relación 01, uso G02)
     * vinculada a una devolución o garantía de accesorio y a su venta/factura de origen.
     */
    public static function emitirNotaCreditoPorDevolucion(array $params): ?object
    {
        $conn = static::conexion();
        $schema = Schema::connection('taller_rep_db');
        if (! $schema->hasTable('notas_credito_taller')) {
            return null;
        }

        $empresaId = (int) ($params['empresa_id'] ?? 1);
        $sucursalId = isset($params['sucursal_id']) ? (int) $params['sucursal_id'] : null;
        $devolucionId = isset($params['devolucion_accesorio_id']) ? (int) $params['devolucion_accesorio_id'] : null;
        $folioDevolucion = trim((string) ($params['folio_devolucion'] ?? ''));
        $folioVenta = trim((string) ($params['folio_venta'] ?? ''));
        $sku = trim((string) ($params['sku'] ?? ''));
        $concepto = trim((string) ($params['concepto'] ?? 'Devolución / Garantía de artículo'));
        $cantidad = max(1, (float) ($params['cantidad'] ?? 1));
        $clienteNombre = trim((string) ($params['cliente_nombre'] ?? ''));

        if ($folioVenta === '') {
            return null;
        }

        return $conn->transaction(function () use (
            $conn,
            $schema,
            $empresaId,
            $sucursalId,
            $devolucionId,
            $folioDevolucion,
            $folioVenta,
            $sku,
            $concepto,
            $cantidad,
            $clienteNombre
        ) {
            if ($devolucionId) {
                $existente = $conn->table('notas_credito_taller')
                    ->where('devolucion_accesorio_id', $devolucionId)
                    ->where('estado', 'emitida')
                    ->first();
                if ($existente) {
                    return $existente;
                }
            }

            $venta = $schema->hasTable('ventas_pos_taller')
                ? $conn->table('ventas_pos_taller')
                    ->where('empresa_id', $empresaId)
                    ->where('folio', $folioVenta)
                    ->first()
                : null;

            $facturaOrigen = null;
            if ($schema->hasTable('facturas_taller')) {
                $qFac = $conn->table('facturas_taller')
                    ->where('empresa_id', $empresaId)
                    ->where('estado', 'emitida');
                if ($venta && ! empty($venta->factura_id)) {
                    $facturaOrigen = (clone $qFac)->where('id', (int) $venta->factura_id)->first();
                }
                if (! $facturaOrigen && $venta) {
                    $facturaOrigen = (clone $qFac)->where('venta_pos_id', (int) $venta->id)->first();
                }
                if (! $facturaOrigen) {
                    $facturaOrigen = (clone $qFac)->where('folio_venta', $folioVenta)->first();
                }
                if (! $facturaOrigen && $venta) {
                    $candidatasGlobales = (clone $qFac)
                        ->where(function ($q) {
                            $q->where('canal', 'global_diaria')
                                ->orWhere('folio_factura', 'like', 'FGL-%')
                                ->orWhere('folio_venta', 'like', 'GLOBAL-%');
                        })
                        ->when(! empty($venta->sucursal_id), function ($q) use ($venta) {
                            $q->where('sucursal_id', (int) $venta->sucursal_id);
                        })
                        ->orderByDesc('id')
                        ->limit(25)
                        ->get();

                    foreach ($candidatasGlobales as $fg) {
                        $conceptosRaw = (string) ($fg->conceptos_json ?? '');
                        $matchVenta = false;
                        if ($conceptosRaw !== '') {
                            $decoded = json_decode($conceptosRaw, true);
                            if (is_array($decoded)) {
                                foreach ($decoded as $c) {
                                    if (! is_array($c)) {
                                        continue;
                                    }
                                    if ((int) ($c['venta_pos_id'] ?? 0) === (int) $venta->id) {
                                        $matchVenta = true;
                                        break;
                                    }
                                    if (str_contains((string) ($c['descripcion'] ?? ''), $folioVenta)) {
                                        $matchVenta = true;
                                        break;
                                    }
                                }
                            }
                        }
                        if ($matchVenta) {
                            $facturaOrigen = $fg;
                            break;
                        }
                    }
                }
            }

            $precioUnitario = 0.0;
            $esServicioConcepto = (bool) preg_match('/\b(servicio|mano de obra|instalaci[oó]n|reparaci[oó]n|diagn[oó]stico|mantenimiento)\b/i', $concepto);

            if (! $esServicioConcepto && $venta && $schema->hasTable('detalle_ventas_pos_taller')) {
                $itemsProducto = $conn->table('detalle_ventas_pos_taller')
                    ->where('venta_pos_id', (int) $venta->id)
                    ->where(function ($q) {
                        $q->whereNull('tipo_item')->orWhere('tipo_item', '!=', 'servicio');
                    })
                    ->get();

                $det = null;
                if ($sku !== '') {
                    $det = $itemsProducto->first(fn ($it) => strcasecmp(trim((string) ($it->codigo_sku ?? '')), $sku) === 0);
                }
                if (! $det && $concepto !== '') {
                    $det = $itemsProducto->first(fn ($it) => mb_stripos((string) ($it->descripcion ?? ''), $concepto) !== false);
                }
                if ($det) {
                    $precioUnitario = (float) ($det->precio_unitario ?? 0);
                }
            }

            if (! $esServicioConcepto && $precioUnitario <= 0 && $schema->hasTable('productos_taller')) {
                $qProd = $conn->table('productos_taller')->where('empresa_id', $empresaId);
                $prod = $sku !== ''
                    ? (clone $qProd)->where('sku', $sku)->first()
                    : (clone $qProd)->where('nombre', $concepto)->first();
                if ($prod) {
                    $precioUnitario = (float) ($prod->precio_venta ?? 0);
                }
            }

            // Los servicios no tienen devolución: si no se identifica el producto, el importe devuelto es $0.00 (nunca el total del ticket con servicio)
            $total = $esServicioConcepto ? 0.0 : round(max(0.0, $precioUnitario) * max(1.0, $cantidad), 2);
            $subtotal = round($total / 1.16, 2);
            $iva = round($total - $subtotal, 2);

            $rfc = $facturaOrigen->rfc ?? 'XAXX010101000';
            $razonSocial = $facturaOrigen->razon_social
                ?? ($clienteNombre !== '' ? mb_strtoupper($clienteNombre) : (! empty($venta->cliente_nombre) ? mb_strtoupper((string) $venta->cliente_nombre) : 'PÚBLICO EN GENERAL'));

            $consecutivo = (int) $conn->table('notas_credito_taller')
                ->where('empresa_id', $empresaId)
                ->count() + 1;

            $folioNc = 'NC-' . date('Y') . '-' . str_pad((string) $consecutivo, 5, '0', STR_PAD_LEFT);
            $uuidNc = (string) Str::uuid();

            $obs = $facturaOrigen
                ? "Nota de crédito relacionada (01) a factura {$facturaOrigen->folio_factura} (UUID {$facturaOrigen->uuid_fiscal}) por devolución {$folioDevolucion}."
                : "Nota de crédito emitida por devolución {$folioDevolucion} sobre ticket {$folioVenta} (sin factura individual previa).";

            $ncId = $conn->table('notas_credito_taller')->insertGetId([
                'empresa_id' => $empresaId,
                'sucursal_id' => $sucursalId ?? ($venta->sucursal_id ?? null),
                'devolucion_accesorio_id' => $devolucionId,
                'venta_pos_id' => $venta->id ?? null,
                'factura_origen_id' => $facturaOrigen->id ?? null,
                'folio_nota_credito' => $folioNc,
                'folio_devolucion' => $folioDevolucion !== '' ? $folioDevolucion : null,
                'folio_venta' => $folioVenta,
                'folio_factura_origen' => $facturaOrigen->folio_factura ?? null,
                'uuid_factura_origen' => $facturaOrigen->uuid_fiscal ?? null,
                'tipo_relacion_sat' => '01',
                'rfc' => $rfc,
                'razon_social' => $razonSocial,
                'uso_cfdi' => 'G02',
                'sku' => $sku !== '' ? $sku : null,
                'concepto' => $concepto,
                'cantidad' => $cantidad,
                'subtotal' => $subtotal,
                'iva' => $iva,
                'total' => $total,
                'uuid_fiscal' => $uuidNc,
                'estado' => 'emitida',
                'observaciones' => $obs,
                'emitida_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($devolucionId && $schema->hasTable('devoluciones_garantias_accesorios_taller')) {
                $conn->table('devoluciones_garantias_accesorios_taller')
                    ->where('id', $devolucionId)
                    ->update([
                        'nota_credito_id' => $ncId,
                        'nota_credito_folio' => $folioNc,
                        'updated_at' => now(),
                    ]);
            }

            return $conn->table('notas_credito_taller')->where('id', $ncId)->first();
        });
    }

    /**
     * Factura automáticamente al Público en General (XAXX010101000, Régimen 616, Uso S01)
     * todas las ventas completadas que hayan cumplido 3 días naturales sin facturarse
     * (por ejemplo, si hubo 10 ventas y 3 se facturaron, al final del día 3 factura las 7 restantes).
     */

    /**
     * Emite una Factura Global Diaria (CFDI 4.0 Público en General XAXX010101000)
     * consolidando las ventas completadas y no facturadas de la fecha y sucursal indicadas.
     */
    public static function emitirFacturaGlobalDiaria(int $empresaId = 1, ?int $sucursalId = null, ?string $fecha = null): ?object
    {
        $conn = static::conexion();
        $schema = Schema::connection('taller_rep_db');
        if (! $schema->hasTable('ventas_pos_taller') || ! $schema->hasTable('facturas_taller')) {
            return null;
        }

        $fechaObj = $fecha ? \Illuminate\Support\Carbon::parse($fecha) : now();
        $fechaStr = $fechaObj->toDateString();

        return DB::connection('taller_rep_db')->transaction(function () use ($conn, $schema, $empresaId, $sucursalId, $fechaObj, $fechaStr) {
            $qVentas = $conn->table('ventas_pos_taller as v')
                ->leftJoin('facturas_taller as f', function ($join) {
                    $join->on('f.venta_pos_id', '=', 'v.id')
                        ->where('f.estado', '=', 'emitida');
                })
                ->whereNull('f.id')
                ->where(function ($q) {
                    $q->whereNull('v.factura_id')->orWhere('v.factura_id', 0);
                })
                ->where('v.empresa_id', $empresaId)
                ->where('v.estado', 'completada')
                ->where('v.total', '>', 0)
                ->whereDate(\Illuminate\Support\Facades\DB::raw('COALESCE(v.vendido_at, v.created_at)'), '=', $fechaStr);

            if ($sucursalId) {
                $qVentas->where('v.sucursal_id', $sucursalId);
            }

            $ventas = $qVentas->select('v.*')->orderBy('v.id')->lockForUpdate()->get();
            if ($ventas->isEmpty()) {
                return null;
            }

            $totalGlobal = round((float) $ventas->sum(fn ($v) => (float) ($v->total ?? 0)), 2);
            if ($totalGlobal <= 0) {
                return null;
            }

            $subtotalGlobal = round($totalGlobal / 1.16, 2);
            $ivaGlobal = round($totalGlobal - $subtotalGlobal, 2);

            $cpSucursal = '00000';
            if ($sucursalId && $schema->hasTable('sucursales_taller')) {
                $suc = $conn->table('sucursales_taller')->where('id', $sucursalId)->first();
                if ($suc && ! empty($suc->codigo_postal)) {
                    $cpSucursal = trim((string) $suc->codigo_postal);
                }
            }

            $consecutivo = (int) $conn->table('facturas_taller')
                ->where('empresa_id', $empresaId)
                ->count() + 1;

            $folioGlobal = 'FGL-' . $fechaObj->format('Ymd') . '-' . str_pad((string) $consecutivo, 4, '0', STR_PAD_LEFT);
            $uuidFiscal = (string) Str::uuid();
            $primeraVenta = $ventas->first();

            $conceptosGlobal = $ventas->map(function ($v) {
                return [
                    'descripcion' => 'Venta de mostrador folio ' . ($v->folio ?? $v->id) . ' (Público en General)',
                    'cantidad' => 1,
                    'precio_unitario' => round((float) ($v->total ?? 0), 2),
                    'importe' => round((float) ($v->total ?? 0), 2),
                    'venta_pos_id' => (int) $v->id,
                ];
            })->values()->all();

            $mesCfdi = $fechaObj->format('m');
            $anioCfdi = $fechaObj->format('Y');

            $facturaId = $conn->table('facturas_taller')->insertGetId([
                'empresa_id' => $empresaId,
                'sucursal_id' => $sucursalId ?? ($primeraVenta->sucursal_id ?? null),
                'venta_pos_id' => (int) $primeraVenta->id,
                'folio_factura' => $folioGlobal,
                'folio_venta' => 'GLOBAL-' . $fechaObj->format('Ymd'),
                'orden_folio' => null,
                'token_autofactura' => Str::random(40),
                'canal' => 'global_diaria',
                'rfc' => 'XAXX010101000',
                'razon_social' => 'PÚBLICO EN GENERAL',
                'codigo_postal' => $cpSucursal,
                'regimen_fiscal' => '616',
                'uso_cfdi' => 'S01',
                'correo' => null,
                'metodo_pago_sat' => 'PUE',
                'forma_pago_sat' => static::mapearFormaPagoSat($primeraVenta->metodo_pago ?? 'efectivo'),
                'subtotal' => $subtotalGlobal,
                'iva' => $ivaGlobal,
                'total' => $totalGlobal,
                'uuid_fiscal' => $uuidFiscal,
                'estado' => 'emitida',
                'conceptos_json' => json_encode($conceptosGlobal, JSON_UNESCAPED_UNICODE),
                'observaciones' => "Factura Global Diaria CFDI 4.0 (Periodicidad 04 - Diaria, Mes {$mesCfdi}, Año {$anioCfdi}) con " . $ventas->count() . ' venta(s) del ' . $fechaStr . '.',
                'emitida_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $ventaIds = $ventas->pluck('id')->map(fn ($id) => (int) $id)->all();
            $conn->table('ventas_pos_taller')
                ->whereIn('id', $ventaIds)
                ->update([
                    'requiere_factura' => 1,
                    'factura_id' => $facturaId,
                    'updated_at' => now(),
                ]);

            return $conn->table('facturas_taller')->where('id', $facturaId)->first();
        });
    }

    public static function facturarPendientesPublicoGeneralTresDias(?int $empresaId = null): int
    {
        $conn = static::conexion();
        $schema = Schema::connection('taller_rep_db');
        if (! $schema->hasTable('ventas_pos_taller') || ! $schema->hasTable('facturas_taller')) {
            return 0;
        }

        $limiteFecha = now()->subDays(3)->endOfDay();

        $qVentas = $conn->table('ventas_pos_taller as v')
            ->leftJoin('facturas_taller as f', function ($join) {
                $join->on('f.venta_pos_id', '=', 'v.id')
                    ->where('f.estado', '=', 'emitida');
            })
            ->whereNull('f.id')
            ->where(function ($q) {
                $q->whereNull('v.factura_id')->orWhere('v.factura_id', 0);
            })
            ->where('v.estado', 'completada')
            ->where('v.total', '>', 0)
            ->whereRaw('COALESCE(v.vendido_at, v.created_at) <= ?', [$limiteFecha->toDateTimeString()])
            ->select('v.*')
            ->orderBy('v.id');

        if ($empresaId !== null) {
            $qVentas->where('v.empresa_id', $empresaId);
        }

        $pendientes = $qVentas->get();
        if ($pendientes->isEmpty()) {
            return 0;
        }

        $ctrl = new static();
        $emitidas = 0;

        foreach ($pendientes as $venta) {
            $cpSucursal = '00000';
            try {
                if (! empty($venta->sucursal_id) && $schema->hasTable('sucursales_taller')) {
                    $suc = $conn->table('sucursales_taller')->where('id', (int) $venta->sucursal_id)->first();
                    if ($suc && ! empty($suc->codigo_postal)) {
                        $cpSucursal = trim((string) $suc->codigo_postal);
                    }
                }
            } catch (\Throwable) {
            }

            $ctrl->emitirFacturaParaVenta($venta, [
                'rfc' => 'XAXX010101000',
                'razon_social' => 'PÚBLICO EN GENERAL',
                'codigo_postal' => $cpSucursal,
                'regimen_fiscal' => '616',
                'uso_cfdi' => 'S01',
                'correo' => null,
                'observaciones' => 'Factura automática al Público en General tras cumplirse 3 días sin solicitud de factura individual.',
            ], 'auto_publico_general');

            $emitidas++;
        }

        return $emitidas;
    }

    /**
     * Registra en auditoría la resolución de devolución/garantía y vincula saldo a favor al cliente
     * SOLO si el cliente tiene registro en clientes_taller. Si no está registrado (público en general),
     * no acumula crédito en tienda y deja constancia en auditoría.
     */
    public static function registrarResolucionCreditoDevolucion(array $params): array
    {
        $conn = static::conexion();
        $schema = Schema::connection('taller_rep_db');
        if (! $schema->hasTable('creditos_cliente_taller')) {
            return ['credito_guardado' => false, 'motivo' => 'Sin tabla de créditos'];
        }

        $empresaId = (int) ($params['empresa_id'] ?? 1);
        $clienteNombre = trim((string) ($params['cliente_nombre'] ?? ''));
        $folioNc = trim((string) ($params['folio_nota_credito'] ?? ''));
        $folioDev = trim((string) ($params['folio_devolucion'] ?? ''));
        $folioVenta = trim((string) ($params['folio_venta'] ?? ''));
        $modalidad = trim((string) ($params['modalidad'] ?? 'reembolso_efectivo'));
        $destinoDif = trim((string) ($params['destino_diferencia'] ?? ''));
        $montoBase = round((float) ($params['monto_base'] ?? 0), 2);
        $montoDif = round((float) ($params['monto_diferencia'] ?? 0), 2);

        $quiereCredito = ($modalidad === 'credito_tienda')
            || ($modalidad === 'cambio_menor_valor' && $destinoDif === 'credito_tienda');

        $montoCredito = 0.0;
        if ($modalidad === 'credito_tienda') {
            $montoCredito = $montoBase;
        } elseif ($modalidad === 'cambio_menor_valor' && $destinoDif === 'credito_tienda') {
            $montoCredito = $montoDif > 0 ? $montoDif : $montoBase;
        }

        $clienteReg = null;
        if ($clienteNombre !== '' && $schema->hasTable('clientes_taller')) {
            $clienteReg = $conn->table('clientes_taller')
                ->where('empresa_id', $empresaId)
                ->where(function ($q) use ($clienteNombre) {
                    $q->whereRaw('LOWER(TRIM(nombre)) = ?', [mb_strtolower($clienteNombre)])
                      ->orWhere('nombre', 'like', '%' . $clienteNombre . '%');
                })
                ->first();
        }

        $ahora = now()->format('Y-m-d H:i');
        $lineaAuditoria = "[{$ahora}] Dev {$folioDev} | Ticket {$folioVenta} | NC {$folioNc} | Modalidad: {$modalidad}"
            . ($montoDif > 0 ? " | Diferencia: $" . number_format($montoDif, 2) . " ({$destinoDif})" : '');

        if ($quiereCredito && ! $clienteReg) {
            // Cliente sin registro: no se guarda crédito en tienda (asimilable a público en general)
            $conn->table('creditos_cliente_taller')->insert([
                'empresa_id' => $empresaId,
                'cliente_id' => 0,
                'cliente_nombre' => $clienteNombre !== '' ? $clienteNombre : 'PÚBLICO EN GENERAL (SIN REGISTRO)',
                'folio_nota_credito' => $folioNc,
                'folio_devolucion' => $folioDev ?: null,
                'folio_venta' => $folioVenta ?: null,
                'modalidad_resolucion' => $modalidad,
                'monto_original' => 0,
                'saldo_disponible' => 0,
                'estado' => 'sin_credito_publico_general',
                'bitacora_auditoria' => $lineaAuditoria . ' | SIN REGISTRO: no se acumula crédito en tienda; debe resolver con artículo en el acto.',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return [
                'credito_guardado' => false,
                'sin_registro' => true,
                'mensaje' => 'Cliente sin registro previo: no se guarda crédito en tienda (público en general). Resuelva con artículo en el momento; queda respaldo en auditoría.',
            ];
        }

        if ($clienteReg) {
            $saldoAsignar = $quiereCredito ? max(0, $montoCredito) : 0.0;
            $conn->table('creditos_cliente_taller')->insert([
                'empresa_id' => $empresaId,
                'cliente_id' => (int) $clienteReg->id,
                'cliente_nombre' => (string) $clienteReg->nombre,
                'folio_nota_credito' => $folioNc,
                'folio_devolucion' => $folioDev ?: null,
                'folio_venta' => $folioVenta ?: null,
                'modalidad_resolucion' => $modalidad,
                'monto_original' => $saldoAsignar,
                'saldo_disponible' => $saldoAsignar,
                'estado' => $saldoAsignar > 0 ? 'disponible' : 'respaldo_auditoria',
                'bitacora_auditoria' => $lineaAuditoria . ($saldoAsignar > 0
                    ? ' | Crédito en tienda abonado: $' . number_format($saldoAsignar, 2)
                    : ' | Respaldo de devolución/cambio auditado.'),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return [
                'credito_guardado' => $saldoAsignar > 0,
                'sin_registro' => false,
                'saldo_abonado' => $saldoAsignar,
            ];
        }

        $conn->table('creditos_cliente_taller')->insert([
            'empresa_id' => $empresaId,
            'cliente_id' => 0,
            'cliente_nombre' => $clienteNombre !== '' ? $clienteNombre : 'PÚBLICO EN GENERAL',
            'folio_nota_credito' => $folioNc,
            'folio_devolucion' => $folioDev ?: null,
            'folio_venta' => $folioVenta ?: null,
            'modalidad_resolucion' => $modalidad,
            'monto_original' => 0,
            'saldo_disponible' => 0,
            'estado' => 'respaldo_auditoria',
            'bitacora_auditoria' => $lineaAuditoria . ' | Respaldo de devolución/cambio en auditoría.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return ['credito_guardado' => false, 'sin_registro' => true];
    }

    /**
     * Consulta el saldo a favor disponible de un cliente registrado en clientes_taller.
     */
    public static function obtenerSaldoCreditoCliente(int $empresaId, string $clienteNombre): array
    {
        $nombreLimpio = trim($clienteNombre);
        if ($nombreLimpio === '' || mb_strtolower($nombreLimpio) === 'cliente mostrador') {
            return ['saldo_disponible' => 0.0, 'notas' => []];
        }

        $conn = static::conexion();
        $schema = Schema::connection('taller_rep_db');
        if (! $schema->hasTable('creditos_cliente_taller') || ! $schema->hasTable('clientes_taller')) {
            return ['saldo_disponible' => 0.0, 'notas' => []];
        }

        $cliente = $conn->table('clientes_taller')
            ->where('empresa_id', $empresaId)
            ->where(function ($q) use ($nombreLimpio) {
                $q->whereRaw('LOWER(TRIM(nombre)) = ?', [mb_strtolower($nombreLimpio)])
                  ->orWhere('nombre', 'like', '%' . $nombreLimpio . '%');
            })
            ->first();

        if (! $cliente) {
            return ['saldo_disponible' => 0.0, 'notas' => []];
        }

        $filas = $conn->table('creditos_cliente_taller')
            ->where('empresa_id', $empresaId)
            ->where('cliente_id', (int) $cliente->id)
            ->where('saldo_disponible', '>', 0)
            ->orderBy('id')
            ->get();

        $total = round((float) $filas->sum('saldo_disponible'), 2);
        $notas = $filas->map(fn ($r) => [
            'id' => (int) $r->id,
            'folio_nota_credito' => (string) $r->folio_nota_credito,
            'saldo_disponible' => round((float) $r->saldo_disponible, 2),
        ])->values()->all();

        return [
            'cliente_id' => (int) $cliente->id,
            'cliente_nombre' => (string) $cliente->nombre,
            'saldo_disponible' => $total,
            'notas' => $notas,
        ];
    }

    /**
     * Aplica un monto de saldo a favor de un cliente registrado al cobrar en el POS
     * y deja registro en la bitácora de auditoría.
     */
    public static function aplicarSaldoCreditoCliente(int $empresaId, string $clienteNombre, float $montoAplicar, string $folioVenta): float
    {
        $montoRestante = round(max(0.0, $montoAplicar), 2);
        if ($montoRestante <= 0) {
            return 0.0;
        }

        $info = static::obtenerSaldoCreditoCliente($empresaId, $clienteNombre);
        if (empty($info['cliente_id']) || $info['saldo_disponible'] <= 0) {
            return 0.0;
        }

        $conn = static::conexion();
        $aplicadoTotal = 0.0;
        $ahora = now()->format('Y-m-d H:i');

        $filas = $conn->table('creditos_cliente_taller')
            ->where('empresa_id', $empresaId)
            ->where('cliente_id', (int) $info['cliente_id'])
            ->where('saldo_disponible', '>', 0)
            ->orderBy('id')
            ->get();

        foreach ($filas as $f) {
            if ($montoRestante <= 0) {
                break;
            }
            $disp = round((float) $f->saldo_disponible, 2);
            $tomar = min($disp, $montoRestante);
            $nuevoSaldo = round($disp - $tomar, 2);
            $bit = trim((string) ($f->bitacora_auditoria ?? ''));
            $bit .= ($bit !== '' ? "\n" : '') . "[{$ahora}] Aplicado $" . number_format($tomar, 2) . " en venta POS {$folioVenta}. Saldo restante: $" . number_format($nuevoSaldo, 2);

            $conn->table('creditos_cliente_taller')
                ->where('id', (int) $f->id)
                ->update([
                    'saldo_disponible' => $nuevoSaldo,
                    'estado' => $nuevoSaldo > 0 ? 'disponible' : 'aplicado',
                    'bitacora_auditoria' => $bit,
                    'updated_at' => now(),
                ]);

            $aplicadoTotal = round($aplicadoTotal + $tomar, 2);
            $montoRestante = round($montoRestante - $tomar, 2);
        }

        return $aplicadoTotal;
    }

    /**
     * Muestra el historial de notas de crédito emitidas y la tabla de saldos a favor / créditos en tienda.
     */
    public function historialNotasCredito(\Illuminate\Http\Request $request)
    {
        $usuario = $request->attributes->get('usuario_taller');
        if (! $usuario) {
            $uid = $request->session()->get('taller_computadoras.usuario_id');
            if ($uid && class_exists(\Giros\ReparacionComputadoras\Models\UsuarioTaller::class)) {
                $usuario = \Giros\ReparacionComputadoras\Models\UsuarioTaller::query()->find($uid);
            }
        }
        if (! $usuario || empty($usuario->empresa_id)) {
            return redirect()->route('taller.computadoras.login');
        }

        $empresaId = (int) $usuario->empresa_id;
        $conn = static::conexion();
        $schema = \Illuminate\Support\Facades\Schema::connection('taller_rep_db');

        $empresa = $schema->hasTable('empresas')
            ? $conn->table('empresas')->where('id', $empresaId)->first()
            : (object) ['id' => $empresaId, 'nombre' => 'Taller de Cómputo'];

        $notasCredito = $schema->hasTable('notas_credito_taller')
            ? $conn->table('notas_credito_taller')->where('empresa_id', $empresaId)->orderByDesc('id')->get()
            : collect();

        $creditosClientes = $schema->hasTable('creditos_cliente_taller')
            ? $conn->table('creditos_cliente_taller')->where('empresa_id', $empresaId)->orderByDesc('id')->get()
            : collect();

        require_once __DIR__ . '/AutogestionTallerController.php';
        $configInternas = \Giros\ReparacionComputadoras\Controllers\AutogestionTallerController::cargarConfiguracionPorAmbitoUsuario(
            $empresaId,
            'internas',
            isset($usuario->id) ? (int) $usuario->id : null
        );

        return view('taller_computadoras::notas_credito', [
            'usuario' => $usuario,
            'empresa' => $empresa,
            'notasCredito' => $notasCredito,
            'creditosClientes' => $creditosClientes,
            'configInternas' => $configInternas,
        ]);
    }

    /**
     * Consulta pública por RFC para autocompletar datos fiscales existentes
     * en clientes_taller o facturas_taller.
     */
    public function buscarRfcPublico(Request $request)
    {
        $rfc = strtoupper(trim((string) $request->query('rfc', '')));
        if (strlen($rfc) < 12 || strlen($rfc) > 13 || $rfc === 'XAXX010101000' || $rfc === 'XEXX010101000') {
            return response()->json(['existe' => false]);
        }

        $conn = static::conexion();
        $schema = \Illuminate\Support\Facades\Schema::connection($conn->getName());

        if ($schema->hasTable('datos_fiscales_taller')) {
            $df = $conn->table('datos_fiscales_taller')
                ->whereRaw('UPPER(TRIM(rfc)) = ?', [$rfc])
                ->orderByDesc('updated_at')
                ->first();

            if ($df) {
                return response()->json([
                    'existe' => true,
                    'rfc' => $rfc,
                    'razon_social' => (string) ($df->razon_social ?? ''),
                    'codigo_postal' => (string) ($df->codigo_postal ?? ''),
                    'regimen_fiscal' => (string) ($df->regimen_fiscal ?? '616'),
                    'uso_cfdi' => (string) ($df->uso_cfdi ?? 'G03'),
                    'correo' => (string) ($df->correo_facturacion ?? ''),
                ]);
            }
        }

        if ($schema->hasTable('facturas_taller')) {
            $fac = $conn->table('facturas_taller')
                ->whereRaw('UPPER(TRIM(rfc)) = ?', [$rfc])
                ->where('estado', 'emitida')
                ->orderByDesc('id')
                ->first();

            if ($fac) {
                return response()->json([
                    'existe' => true,
                    'rfc' => $rfc,
                    'razon_social' => (string) ($fac->razon_social ?? ''),
                    'codigo_postal' => (string) ($fac->codigo_postal ?? ''),
                    'regimen_fiscal' => (string) ($fac->regimen_fiscal ?? '616'),
                    'uso_cfdi' => (string) ($fac->uso_cfdi ?? 'G03'),
                    'correo' => (string) ($fac->correo ?? ''),
                ]);
            }
        }

        return response()->json(['existe' => false]);
    }
}

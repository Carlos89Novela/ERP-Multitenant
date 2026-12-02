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
}

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket {{ $venta->folio }}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            background: #e5e7eb;
            color: #000000;
            font-family: "Courier New", Courier, monospace;
            font-size: 12px;
            line-height: 1.35;
            padding: 12px;
        }
        .ticket {
            width: 80mm;
            max-width: 100%;
            margin: 0 auto;
            background: #ffffff;
            padding: 10px 8px;
            border: 1px dashed #9ca3af;
        }
        .centro { text-align: center; }
        .negrita { font-weight: bold; }
        .titulo { font-size: 15px; font-weight: bold; margin-bottom: 2px; }
        .sub { font-size: 11px; }
        .sep {
            border-top: 1px dashed #000000;
            margin: 7px 0;
        }
        table { width: 100%; border-collapse: collapse; font-size: 11px; }
        th { text-align: left; padding-bottom: 3px; border-bottom: 1px dashed #000000; }
        th.num, td.num { text-align: right; }
        td { padding: 3px 0; vertical-align: top; }
        .totales { font-size: 12px; margin-top: 4px; }
        .totales div { display: flex; justify-content: space-between; margin: 2px 0; }
        .totales .gran-total { font-size: 14px; font-weight: bold; border-top: 1px dashed #000000; padding-top: 3px; margin-top: 4px; }
        .fact-box { margin-top: 6px; text-align: center; font-size: 10px; }
        .fact-liga { word-break: break-all; font-size: 10px; margin: 4px 0 6px; }
        .fact-box img { width: 96px; height: 96px; display: block; margin: 0 auto; }
        .acciones {
            width: 80mm;
            max-width: 100%;
            margin: 10px auto 0;
            display: flex;
            gap: 8px;
            justify-content: center;
        }
        .acciones button, .acciones a {
            font-family: system-ui, -apple-system, sans-serif;
            font-size: 12px;
            padding: 6px 12px;
            border-radius: 6px;
            border: 1px solid #374151;
            background: #111827;
            color: #ffffff;
            text-decoration: none;
            cursor: pointer;
        }
        @media print {
            @page { margin: 2mm; }
            body { background: #ffffff; padding: 0; }
            .ticket { width: 76mm; border: none; padding: 2px; }
            .acciones { display: none !important; }
        }
    </style>
</head>
<body>
    @php
        $urlPortal = route('taller.computadoras.facturacion.portal', ['folio' => $venta->folio]);
        $urlQr = !empty($venta->token_autofactura)
            ? route('taller.computadoras.autofactura.qr', ['token' => $venta->token_autofactura])
            : $urlPortal;
    @endphp

    <div class="ticket">
        <div class="centro">
            <div class="titulo">{{ $empresaNombre ?? 'Taller CanoDevsOps' }}</div>
            @if(!empty($empresaRfc))
                <div class="sub">RFC: {{ $empresaRfc }}</div>
            @endif
            @if(!empty($sucursalNombre))
                <div class="sub">Sucursal: {{ $sucursalNombre }}</div>
            @endif
            @if(!empty($sucursalDireccion))
                <div class="sub">{{ $sucursalDireccion }}</div>
            @endif
        </div>

        <div class="sep"></div>

        <div class="centro sub">
            <div class="negrita">FOLIO: {{ $venta->folio }}</div>
            <div>Fecha: {{ $venta->vendido_at }}</div>
            @if(!empty($turnoLabel))
                <div>Turno: {{ $turnoLabel }}</div>
            @endif
            <div>Cliente: {{ $venta->cliente_nombre }}</div>
            @if(!empty($venta->orden_folio))
                <div>Orden: {{ $venta->orden_folio }}</div>
            @endif
        </div>

        <div class="sep"></div>

        <table>
            <thead>
                <tr>
                    <th>Cant. Desc.</th>
                    <th class="num">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($detalles as $det)
                    <tr>
                        <td>
                            <span class="negrita">{{ rtrim(rtrim(number_format((float)$det->cantidad, 2, '.', ''), '0'), '.') }}</span>
                            {{ $det->descripcion }}
                        </td>
                        <td class="num">${{ number_format((float)$det->subtotal, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="sep"></div>

        <div class="totales">
            <div><span>Subtotal:</span><span>${{ number_format((float)$venta->subtotal, 2) }}</span></div>
            @if((float)$venta->descuento > 0)
                <div><span>Descuento:</span><span>-${{ number_format((float)$venta->descuento, 2) }}</span></div>
            @endif
            <div class="gran-total"><span>TOTAL:</span><span>${{ number_format((float)$venta->total, 2) }}</span></div>
        </div>

        <div class="sep"></div>

        <div class="sub">
            <div>Pago: {{ strtoupper((string)$venta->metodo_pago) }}</div>
            @if((float)$venta->monto_recibido > 0)
                <div>Recibido: ${{ number_format((float)$venta->monto_recibido, 2) }}</div>
            @endif
            @if((float)$venta->cambio > 0)
                <div>Cambio: ${{ number_format((float)$venta->cambio, 2) }}</div>
            @endif
        </div>

        <div class="sep"></div>

        <div class="fact-box">
            <div class="negrita">FACTURACIÓN EN LÍNEA</div>
            <div>Ingresa a la liga o escanea el QR:</div>
            <div class="fact-liga">{{ $urlPortal }}</div>
            <img src="https://api.qrserver.com/v1/create-qr-code/?size=120x120&data={{ urlencode($urlQr) }}"
                 alt="QR {{ $venta->folio }}" width="96" height="96">
            <div class="sub" style="margin-top: 6px;">¡Gracias por su compra!</div>
        </div>
    </div>

    <div class="acciones">
        <button type="button" onclick="window.print()">Imprimir ticket</button>
        <a href="{{ route('taller.computadoras.pos', ['almacen_id' => $venta->almacen_id, 'ticket' => $venta->id]) }}">Volver al POS</a>
    </div>

    <script>
        window.addEventListener('load', function () {
            setTimeout(function () { window.print(); }, 250);
        });
    </script>
</body>
</html>
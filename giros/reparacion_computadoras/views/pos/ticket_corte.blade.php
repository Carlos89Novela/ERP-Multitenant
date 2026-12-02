<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Corte {{ $corte->tipo_corte }} — {{ $corte->folio_corte }}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            background: #e5e7eb;
            color: #000000;
            font-family: "Courier New", Courier, monospace;
            font-size: 11px;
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
        .titulo { font-size: 14px; font-weight: bold; }
        .sep { border-top: 1px dashed #000000; margin: 6px 0; }
        .fila { display: flex; justify-content: space-between; margin: 2px 0; gap: 6px; }
        .gran-total { font-size: 13px; font-weight: bold; border-top: 1px dashed #000000; padding-top: 3px; margin-top: 3px; }
        .sec-titulo { font-weight: bold; text-transform: uppercase; margin: 4px 0 2px; text-decoration: underline; }
        .acciones {
            width: 80mm;
            max-width: 100%;
            margin: 10px auto 0;
            display: flex;
            gap: 8px;
            justify-content: center;
        }
        .acciones button, .acciones a {
            font-family: system-ui, sans-serif;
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
    <div class="ticket">
        <div class="centro">
            <div class="titulo">{{ $empresaNombre }}</div>
            @if(!empty($empresaRfc))
                <div>RFC: {{ $empresaRfc }}</div>
            @endif
            @if(!empty($sucursalNombre))
                <div>Sucursal: {{ $sucursalNombre }}</div>
            @endif
            <div class="negrita" style="margin-top: 4px; font-size: 13px;">
                CORTE DE CAJA "{{ $corte->tipo_corte }}" {{ $corte->tipo_corte === 'Z' ? '(CIERRE DE TURNO)' : '(PARCIAL)' }}
            </div>
        </div>

        <div class="sep"></div>

        <div>
            <div><span class="negrita">Folio Corte:</span> {{ $corte->folio_corte }}</div>
            @if($turno)
                <div><span class="negrita">Turno:</span> {{ $turno->folio_turno }} ({{ $turno->nombre_turno }})</div>
                <div><span class="negrita">Apertura:</span> {{ $turno->abierto_at }}</div>
            @endif
            <div><span class="negrita">Emisión:</span> {{ $corte->emitido_at }}</div>
            <div><span class="negrita">Cajero:</span> {{ $corte->usuario_nombre }}</div>
        </div>

        <div class="sep"></div>

                @php
            $totTarjetasTransf = round((float)$corte->ventas_tarjeta + (float)$corte->ventas_transferencia, 2);
            $totalSinTarjetasTransf = round((float)$corte->total_neto_vendido - $totTarjetasTransf, 2);
            $totalEfectivoCaja = round((float)$corte->fondo_inicial + (float)$corte->ventas_efectivo, 2);
        @endphp
        <div class="sec-titulo">Resumen de Ventas ({{ $corte->total_ventas_count }} tickets)</div>
        <div class="fila"><span>Fondo Inicial:</span><span>${{ number_format((float)$corte->fondo_inicial, 2) }}</span></div>
        <div class="fila"><span>Ventas Efectivo:</span><span>${{ number_format((float)$corte->ventas_efectivo, 2) }}</span></div>
        <div class="fila negrita"><span>Total Efectivo (Fondo + Efec.):</span><span>${{ number_format($totalEfectivoCaja, 2) }}</span></div>
        <div class="fila"><span>Ventas Tarjeta:</span><span>${{ number_format((float)$corte->ventas_tarjeta, 2) }}</span></div>
        <div class="fila"><span>Transferencias:</span><span>${{ number_format((float)$corte->ventas_transferencia, 2) }}</span></div>
        <div class="fila negrita"><span>Total Tarjetas y Transferencias:</span><span>${{ number_format($totTarjetasTransf, 2) }}</span></div>
        @if((float)$corte->ventas_otros > 0)
            <div class="fila"><span>Otros métodos:</span><span>${{ number_format((float)$corte->ventas_otros, 2) }}</span></div>
        @endif
        <div class="fila"><span>Venta Bruta:</span><span>${{ number_format((float)$corte->total_bruto, 2) }}</span></div>
        <div class="fila negrita">
            <span>Promos/Descuentos ({{ $corte->ventas_con_descuento_count }}):</span>
            <span>-${{ number_format((float)$corte->total_descuentos_promociones, 2) }}</span>
        </div>
        <div class="fila"><span>TOTAL NETO VENDIDO:</span><span>${{ number_format((float)$corte->total_neto_vendido, 2) }}</span></div>
        <div class="fila gran-total"><span>TOTAL (- TARJETAS / TRANSF.):</span><span>${{ number_format($totalSinTarjetasTransf, 2) }}</span></div>

        @if($corte->tipo_corte === 'Z')
            <div class="sep"></div>
            <div class="sec-titulo">Desglose Categorizado (Corte Z)</div>

            @php
                $srv = $categorias['servicios'] ?? ['cantidad' => 0, 'subtotal' => 0, 'items' => []];
                $acc = $categorias['accesorios'] ?? ['cantidad' => 0, 'subtotal' => 0, 'por_subcategoria' => []];
            @endphp

            <div class="fila negrita">
                <span>1. SERVICIOS ({{ rtrim(rtrim(number_format((float)$srv['cantidad'], 2, '.', ''), '0'), '.') }}):</span>
                <span>${{ number_format((float)$srv['subtotal'], 2) }}</span>
            </div>
            @foreach(($srv['items'] ?? []) as $it)
                <div class="fila" style="padding-left: 8px; font-size: 10px;">
                    <span>• {{ $it['descripcion'] }} (x{{ rtrim(rtrim(number_format((float)$it['cantidad'], 2, '.', ''), '0'), '.') }})</span>
                    <span>${{ number_format((float)$it['subtotal'], 2) }}</span>
                </div>
            @endforeach

            <div class="fila negrita" style="margin-top: 4px;">
                <span>2. ACCESORIOS / PROD. ({{ rtrim(rtrim(number_format((float)$acc['cantidad'], 2, '.', ''), '0'), '.') }}):</span>
                <span>${{ number_format((float)$acc['subtotal'], 2) }}</span>
            </div>
            @foreach(($acc['por_subcategoria'] ?? []) as $subCat)
                <div class="fila" style="padding-left: 8px; font-size: 10px;">
                    <span>• {{ $subCat['categoria'] }} (x{{ rtrim(rtrim(number_format((float)$subCat['cantidad'], 2, '.', ''), '0'), '.') }})</span>
                    <span>${{ number_format((float)$subCat['subtotal'], 2) }}</span>
                </div>
            @endforeach

            <div class="fila negrita" style="margin-top: 4px;">
                <span>3. PROMOCIONES / DESCUENTOS:</span>
                <span>-${{ number_format((float)$corte->total_descuentos_promociones, 2) }}</span>
            </div>
        @endif

        <div class="sep"></div>

        <div class="sec-titulo">Arqueo de Efectivo</div>
        <div class="fila"><span>Efectivo Esperado:</span><span>${{ number_format((float)$corte->efectivo_esperado, 2) }}</span></div>
        <div class="fila"><span>Efectivo Contado:</span><span>${{ number_format((float)$corte->efectivo_contado, 2) }}</span></div>
        @php $dif = (float)$corte->diferencia; @endphp
        <div class="fila gran-total">
            <span>{{ $dif === 0.0 ? 'DIFERENCIA (CUADRADO):' : ($dif > 0 ? 'SOBRANTE:' : 'FALTANTE:') }}</span>
            <span>{{ $dif > 0 ? '+' : '' }}${{ number_format($dif, 2) }}</span>
        </div>

        @php
            $denCapturadas = array_filter($denominaciones, fn($d) => (int)($d['cantidad'] ?? 0) > 0);
        @endphp
        @if(!empty($denCapturadas))
            <div style="margin-top: 4px; font-size: 10px;">
                <div class="negrita">Conteo Billetes y Monedas:</div>
                @foreach($denCapturadas as $d)
                    <div class="fila">
                        <span>{{ $d['etiqueta'] }} x {{ $d['cantidad'] }}</span>
                        <span>${{ number_format((float)$d['subtotal'], 2) }}</span>
                    </div>
                @endforeach
            </div>
        @endif

        @if(!empty($corte->observaciones))
            <div class="sep"></div>
            <div style="font-size: 10px;"><span class="negrita">Obs:</span> {{ $corte->observaciones }}</div>
        @endif
    </div>

    <div class="acciones">
        <button type="button" onclick="window.print()">Imprimir Corte {{ $corte->tipo_corte }}</button>
        <a href="{{ route('taller.computadoras.pos', ['almacen_id' => $corte->almacen_id]) }}">Volver al POS</a>
    </div>
</body>
</html>
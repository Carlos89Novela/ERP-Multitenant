<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comprobante {{ $factura->folio_factura }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print { .no-print { display: none !important; } body { background: #fff !important; color: #000 !important; } }
    </style>
</head>
<body class="bg-zinc-950 text-zinc-100 min-h-screen p-4 sm:p-8">
    <div class="max-w-3xl mx-auto bg-zinc-900 border border-zinc-800 rounded-2xl p-6 sm:p-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4 no-print">
            <a href="{{ route('taller.computadoras.facturacion.portal') }}"
               class="text-sm px-4 py-2 rounded-lg bg-zinc-800 hover:bg-zinc-700 text-zinc-200">
                ← Portal de Facturación
            </a>
            <button type="button" onclick="window.print()"
                    class="text-sm px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-semibold">
                Imprimir / Guardar PDF
            </button>
        </div>

        @if (session('status'))
            <div class="p-3.5 rounded-xl bg-emerald-950/60 border border-emerald-700 text-emerald-200 text-sm no-print">
                {{ session('status') }}
            </div>
        @endif

        <div class="flex flex-wrap justify-between gap-4 border-b border-zinc-800 pb-5">
            <div>
                <span class="text-xs uppercase font-bold text-emerald-400">Comprobante Fiscal · Canal {{ strtoupper((string) $factura->canal) }}</span>
                <h1 class="text-2xl font-bold text-white mt-1">{{ $factura->folio_factura }}</h1>
                <p class="text-xs text-zinc-400 mt-1">Ticket de origen: <strong class="text-zinc-200">{{ $factura->folio_venta }}</strong></p>
                <p class="text-xs text-zinc-400 font-mono mt-0.5">UUID: {{ $factura->uuid_fiscal }}</p>
            </div>
            <div class="text-right text-xs text-zinc-400 space-y-1">
                <div>Fecha emisión: <strong class="text-zinc-200">{{ $factura->emitida_at }}</strong></div>
                <div>Método / Forma: <strong class="text-zinc-200">{{ $factura->metodo_pago_sat }} / {{ $factura->forma_pago_sat }}</strong></div>
                <div>Estado: <span class="px-2 py-0.5 rounded bg-emerald-900/60 text-emerald-300 font-semibold">{{ strtoupper((string) $factura->estado) }}</span></div>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm bg-zinc-950/70 p-4 rounded-xl border border-zinc-800">
            <div><span class="text-zinc-400 text-xs block">RFC Receptor</span><strong class="text-white">{{ $factura->rfc }}</strong></div>
            <div><span class="text-zinc-400 text-xs block">Código Postal</span><strong class="text-white">{{ $factura->codigo_postal }}</strong></div>
            <div class="sm:col-span-2"><span class="text-zinc-400 text-xs block">Razón Social</span><strong class="text-white">{{ $factura->razon_social }}</strong></div>
            <div><span class="text-zinc-400 text-xs block">Régimen Fiscal</span><strong class="text-white">{{ $factura->regimen_fiscal }}</strong></div>
            <div><span class="text-zinc-400 text-xs block">Uso CFDI</span><strong class="text-white">{{ $factura->uso_cfdi }}</strong></div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left border-collapse">
                <thead>
                    <tr class="border-b border-zinc-800 text-xs uppercase text-zinc-400">
                        <th class="py-2">Concepto</th>
                        <th class="py-2 text-right">Cant.</th>
                        <th class="py-2 text-right">P. Unit.</th>
                        <th class="py-2 text-right">Importe</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-800/70">
                    @forelse ($conceptos as $c)
                        <tr>
                            <td class="py-2.5 text-zinc-200">{{ $c['descripcion'] ?? 'Concepto' }}</td>
                            <td class="py-2.5 text-right text-zinc-300">{{ $c['cantidad'] ?? 1 }}</td>
                            <td class="py-2.5 text-right text-zinc-300">${{ number_format((float) ($c['precio_unitario'] ?? 0), 2) }}</td>
                            <td class="py-2.5 text-right text-white font-medium">${{ number_format((float) ($c['importe'] ?? 0), 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-3 text-zinc-400">Venta POS folio {{ $factura->folio_venta }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="flex justify-end">
            <div class="w-full sm:w-64 space-y-1.5 text-sm border-t border-zinc-800 pt-4">
                <div class="flex justify-between text-zinc-400"><span>Subtotal:</span><span>${{ number_format((float) $factura->subtotal, 2) }}</span></div>
                <div class="flex justify-between text-zinc-400"><span>IVA (16%):</span><span>${{ number_format((float) $factura->iva, 2) }}</span></div>
                <div class="flex justify-between text-base font-bold text-emerald-400 pt-1 border-t border-zinc-800">
                    <span>Total:</span><span>${{ number_format((float) $factura->total, 2) }}</span>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Facturación Electrónica — {{ $config['hero_titulo'] ?? 'Taller de Computadoras' }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-zinc-950 text-zinc-100 min-h-screen antialiased">
    @php
        $primario = $config['color_primario'] ?? '#6366f1';
        $acento = $config['color_acento'] ?? '#10b981';
        $esQr = ($canal ?? 'portal') === 'qr';
    @endphp

    <div class="max-w-4xl mx-auto px-4 py-10">
        <div class="flex flex-wrap items-center justify-between gap-4 mb-8 border-b border-zinc-800 pb-5">
            <div>
                <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wider px-3 py-1 rounded-full bg-zinc-900 border border-zinc-700 text-zinc-300">
                    {{ $esQr ? 'Autofacturación vía Código QR' : 'Portal de Facturación en Línea' }}
                </span>
                <h1 class="text-2xl sm:text-3xl font-bold mt-2 text-white">
                    Facturación de Tickets y Órdenes
                </h1>
                <p class="text-sm text-zinc-400 mt-1">
                    {{ $config['hero_titulo'] ?? 'Servicio técnico y tienda de cómputo' }}
                </p>
            </div>
            <a href="{{ url('/giros/reparacion-computadoras/publica') }}"
               class="text-sm px-4 py-2 rounded-lg bg-zinc-900 hover:bg-zinc-800 border border-zinc-700 text-zinc-200 transition">
                ← Volver a la página principal
            </a>
        </div>

        @if (session('status'))
            <div class="mb-6 p-4 rounded-xl bg-emerald-950/60 border border-emerald-700 text-emerald-200 text-sm">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-6 p-4 rounded-xl bg-rose-950/60 border border-rose-700 text-rose-200 text-sm space-y-1">
                @foreach ($errors->all() as $err)
                    <div>• {{ $err }}</div>
                @endforeach
            </div>
        @endif

        @if ($factura)
            <div class="mb-8 p-6 rounded-2xl bg-zinc-900 border border-emerald-700/60 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <span class="text-xs uppercase font-bold text-emerald-400">Factura emitida</span>
                        <h2 class="text-xl font-bold text-white mt-0.5">Folio {{ $factura->folio_factura }}</h2>
                        <p class="text-xs text-zinc-400 font-mono mt-1">UUID: {{ $factura->uuid_fiscal }}</p>
                    </div>
                    <a href="{{ route('taller.computadoras.facturacion.comprobante', ['uuid' => $factura->uuid_fiscal]) }}"
                       class="px-4 py-2.5 rounded-xl font-semibold text-sm text-white shadow"
                       style="background-color: {{ $acento }};">
                        Ver / Imprimir Comprobante
                    </a>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-3 border-t border-zinc-800 text-sm">
                    <div><span class="text-zinc-400 block text-xs">RFC Receptor</span><strong class="text-white">{{ $factura->rfc }}</strong></div>
                    <div><span class="text-zinc-400 block text-xs">Razón Social</span><strong class="text-white">{{ $factura->razon_social }}</strong></div>
                    <div><span class="text-zinc-400 block text-xs">Total Facturado</span><strong class="text-emerald-400">${{ number_format((float) $factura->total, 2) }}</strong></div>
                </div>
            </div>
        @endif

        @if (! $esQr)
            <form method="GET" action="{{ route('taller.computadoras.facturacion.portal') }}"
                  class="mb-8 p-6 rounded-2xl bg-zinc-900 border border-zinc-800 space-y-4">
                <h2 class="text-lg font-semibold text-white">1. Buscar ticket o comprobante</h2>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-zinc-400 mb-1">Folio de venta / ticket u orden</label>
                        <input type="text" name="folio" value="{{ old('folio', $folioBuscado ?? '') }}"
                               placeholder="Ej. VTA-2026-0001 o ORD-2026-..."
                               class="w-full rounded-xl bg-zinc-950 border border-zinc-700 px-4 py-2.5 text-sm text-white uppercase focus:outline-none focus:border-indigo-500"
                               required>
                    </div>
                    <div class="flex items-end">
                        <button type="submit"
                                class="w-full py-2.5 px-4 rounded-xl font-semibold text-sm text-white transition"
                                style="background-color: {{ $primario }};">
                            Buscar comprobante
                        </button>
                    </div>
                </div>
                @if (! empty($errorBusqueda))
                    <p class="text-sm text-rose-400">{{ $errorBusqueda }}</p>
                @endif
            </form>
        @endif

        @if ($venta && ! $factura)
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="p-5 rounded-2xl bg-zinc-900 border border-zinc-800 space-y-3">
                    <h3 class="text-sm font-bold uppercase tracking-wider text-zinc-400">Resumen del Ticket</h3>
                    <div class="text-sm space-y-1.5">
                        <div class="flex justify-between"><span class="text-zinc-400">Folio:</span><strong class="text-white">{{ $venta->folio }}</strong></div>
                        @if (! empty($venta->orden_folio))
                            <div class="flex justify-between"><span class="text-zinc-400">Orden:</span><strong class="text-zinc-200">{{ $venta->orden_folio }}</strong></div>
                        @endif
                        <div class="flex justify-between"><span class="text-zinc-400">Cliente:</span><span class="text-zinc-200">{{ $venta->cliente_nombre }}</span></div>
                        <div class="flex justify-between"><span class="text-zinc-400">Total:</span><strong class="text-emerald-400">${{ number_format((float) $venta->total, 2) }}</strong></div>
                    </div>
                    @if (! empty($detalles))
                        <div class="pt-3 border-t border-zinc-800 space-y-2 text-xs">
                            <span class="text-zinc-400 font-semibold block">Conceptos</span>
                            @foreach ($detalles as $det)
                                <div class="flex justify-between text-zinc-300">
                                    <span>{{ $det->cantidad ?? 1 }}x {{ $det->descripcion ?? $det->nombre ?? 'Concepto' }}</span>
                                    <span>${{ number_format((float) ($det->subtotal ?? $det->importe ?? 0), 2) }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <form method="POST"
                      action="{{ $esQr ? route('taller.computadoras.autofactura.qr.store', ['token' => $tokenQr]) : route('taller.computadoras.facturacion.portal.store') }}"
                      class="lg:col-span-2 p-6 rounded-2xl bg-zinc-900 border border-zinc-800 space-y-4">
                    @csrf
                    <h3 class="text-lg font-semibold text-white">Datos Fiscales para Factura</h3>

                    @if (! $esQr)
                        <input type="hidden" name="folio" value="{{ $venta->folio }}">
                        <div>
                            <label class="block text-xs font-medium text-zinc-400 mb-1">Confirma el monto total del ticket ($)</label>
                            <input type="number" step="0.01" name="total_verificacion"
                                   value="{{ old('total_verificacion') }}"
                                   placeholder="{{ number_format((float) $venta->total, 2, '.', '') }}"
                                   class="w-full rounded-xl bg-zinc-950 border border-zinc-700 px-3.5 py-2 text-sm text-white"
                                   required>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-zinc-400 mb-1">RFC</label>
                            <input type="text" name="rfc" maxlength="13" value="{{ old('rfc', $datosFiscalesCliente['rfc'] ?? '') }}"
                                   placeholder="XAXX010101000"
                                   class="w-full rounded-xl bg-zinc-950 border border-zinc-700 px-3.5 py-2 text-sm text-white uppercase"
                                   required>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-zinc-400 mb-1">Código Postal</label>
                            <input type="text" name="codigo_postal" maxlength="5" value="{{ old('codigo_postal', $datosFiscalesCliente['codigo_postal'] ?? '') }}"
                                   placeholder="83000"
                                   class="w-full rounded-xl bg-zinc-950 border border-zinc-700 px-3.5 py-2 text-sm text-white"
                                   required>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-zinc-400 mb-1">Razón Social / Nombre Fiscal</label>
                        <input type="text" name="razon_social" value="{{ old('razon_social', $datosFiscalesCliente['razon_social'] ?? '') }}"
                               class="w-full rounded-xl bg-zinc-950 border border-zinc-700 px-3.5 py-2 text-sm text-white uppercase"
                               required>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-zinc-400 mb-1">Régimen Fiscal</label>
                            <select name="regimen_fiscal" class="w-full rounded-xl bg-zinc-950 border border-zinc-700 px-3.5 py-2 text-sm text-white" required>
                                @foreach ($regimenes as $clave => $desc)
                                    <option value="{{ $clave }}" @selected(old('regimen_fiscal', $datosFiscalesCliente['regimen_fiscal'] ?? '616') === $clave)>{{ $desc }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-zinc-400 mb-1">Uso de CFDI</label>
                            <select name="uso_cfdi" class="w-full rounded-xl bg-zinc-950 border border-zinc-700 px-3.5 py-2 text-sm text-white" required>
                                @foreach ($usosCfdi as $clave => $desc)
                                    <option value="{{ $clave }}" @selected(old('uso_cfdi', $datosFiscalesCliente['uso_cfdi'] ?? 'G03') === $clave)>{{ $desc }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-zinc-400 mb-1">Correo electrónico para envío</label>
                        <input type="email" name="correo" value="{{ old('correo') }}"
                               placeholder="cliente@correo.com"
                               class="w-full rounded-xl bg-zinc-950 border border-zinc-700 px-3.5 py-2 text-sm text-white"
                               required>
                    </div>

                    <button type="submit"
                            class="w-full py-3 px-5 rounded-xl font-semibold text-sm text-white shadow transition"
                            style="background-color: {{ $acento }};">
                        Generar Factura Electrónica
                    </button>
                </form>
            </div>
        @endif
    </div>
<script>
(function () {
    const urlBuscarRfc = @json(route('taller.computadoras.publica.facturacion.buscar_rfc'));
    const inpRfc = document.querySelector('input[name="rfc"]');
    const inpCp = document.querySelector('input[name="codigo_postal"]');
    const inpRazon = document.querySelector('input[name="razon_social"]');
    const selReg = document.querySelector('select[name="regimen_fiscal"]');
    const selUso = document.querySelector('select[name="uso_cfdi"]');
    const inpCorreo = document.querySelector('input[name="correo"], input[name="correo_receptor"], input[type="email"]');

    if (!inpRfc) return;

    let avisoRfc = document.getElementById('avisoRfcExistente');
    if (!avisoRfc) {
        avisoRfc = document.createElement('p');
        avisoRfc.id = 'avisoRfcExistente';
        avisoRfc.className = 'text-[11px] mt-1 hidden';
        inpRfc.parentNode.appendChild(avisoRfc);
    }

    function aplicarModoExistente(existe, datos) {
        const camposBloqueables = [inpCp, inpRazon, inpCorreo].filter(Boolean);

        if (existe && datos) {
            if (inpCp && datos.codigo_postal) inpCp.value = datos.codigo_postal;
            if (inpRazon && datos.razon_social) inpRazon.value = datos.razon_social;
            if (inpCorreo && datos.correo) inpCorreo.value = datos.correo;
            if (selReg && datos.regimen_fiscal) selReg.value = datos.regimen_fiscal;
            if (selUso && datos.uso_cfdi) selUso.value = datos.uso_cfdi;

            camposBloqueables.forEach(function (el) {
                el.readOnly = true;
                el.classList.add('opacity-70', 'cursor-not-allowed', 'bg-zinc-900');
            });

            if (selReg) selReg.disabled = false;
            if (selUso) selUso.disabled = false;

            avisoRfc.textContent = 'RFC registrado encontrado: datos fiscales cargados. Solo puedes modificar Régimen Fiscal y Uso de CFDI.';
            avisoRfc.className = 'text-[11px] mt-1 text-emerald-400';
        } else {
            camposBloqueables.forEach(function (el) {
                el.readOnly = false;
                el.classList.remove('opacity-70', 'cursor-not-allowed', 'bg-zinc-900');
            });

            if (selReg) selReg.disabled = false;
            if (selUso) selUso.disabled = false;

            if (inpRfc.value.trim().length >= 12) {
                avisoRfc.textContent = 'RFC nuevo: captura tus datos fiscales completos.';
                avisoRfc.className = 'text-[11px] mt-1 text-sky-400';
            } else {
                avisoRfc.className = 'text-[11px] mt-1 hidden';
            }
        }
    }

    let ultimoRfcConsultado = '';
    async function consultarRfcFacturacionPublica() {
        const rfc = (inpRfc.value || '').trim().toUpperCase();
        inpRfc.value = rfc;

        if (rfc.length < 12) {
            ultimoRfcConsultado = '';
            aplicarModoExistente(false, null);
            return;
        }
        if (rfc === ultimoRfcConsultado) return;
        ultimoRfcConsultado = rfc;

        try {
            const resp = await fetch(urlBuscarRfc + '?rfc=' + encodeURIComponent(rfc), {
                headers: { 'Accept': 'application/json' }
            });
            if (!resp.ok) return;
            const data = await resp.json();
            aplicarModoExistente(Boolean(data && data.existe), data);
        } catch (e) {
            aplicarModoExistente(false, null);
        }
    }

    inpRfc.addEventListener('blur', consultarRfcFacturacionPublica);
    inpRfc.addEventListener('input', function () {
        const val = (inpRfc.value || '').trim().toUpperCase();
        if (val.length === 12 || val.length === 13) {
            consultarRfcFacturacionPublica();
        } else if (val.length < 12) {
            ultimoRfcConsultado = '';
            aplicarModoExistente(false, null);
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        if ((inpRfc.value || '').trim().length >= 12) {
            consultarRfcFacturacionPublica();
        }
    });
})();
</script>
</body>
</html>
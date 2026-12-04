<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notas de Crédito y Saldo en Tienda — {{ $empresa->nombre ?? 'Taller' }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root {
            --taller-font: {{ $configInternas['fuente_familia'] ?? 'Inter, system-ui, -apple-system, sans-serif' }};
            --taller-primary: {{ $configInternas['color_primario'] ?? '#4f46e5' }};
            --taller-accent: {{ $configInternas['color_acento'] ?? '#10b981' }};
            --taller-bg: {{ $configInternas['color_fondo'] ?? '#09090b' }};
            --taller-card: {{ $configInternas['color_tarjeta'] ?? '#111115' }};
            --taller-surface: #18181b;
            --taller-border: #27272a;
            --taller-text: #f4f4f5;
            --taller-muted: #a1a1aa;
        }
        body { font-family: var(--taller-font); background-color: var(--taller-bg); color: var(--taller-text); }
        .taller-card { background-color: var(--taller-card); border: 1px solid var(--taller-border); border-radius: 0.75rem; }
        .taller-surface { background-color: var(--taller-surface); border: 1px solid var(--taller-border); border-radius: 0.5rem; }
    </style>
@php
    $bgTemaHex = ltrim((string) ($configInternas['color_fondo'] ?? '#09090b'), '#');
    $esTemaClaroDyn = false;
    if (preg_match('/^[0-9a-fA-F]{6}$/', $bgTemaHex)) {
        $rT = hexdec(substr($bgTemaHex, 0, 2));
        $gT = hexdec(substr($bgTemaHex, 2, 2));
        $bT = hexdec(substr($bgTemaHex, 4, 2));
        $esTemaClaroDyn = ((0.299 * $rT + 0.587 * $gT + 0.114 * $bT) > 150);
    }
@endphp
<style id="taller-tema-dinamico-presets">
    :root {
        --taller-font: {{ $configInternas['fuente_familia'] ?? 'Inter, system-ui, -apple-system, sans-serif' }};
        --taller-primary: {{ $configInternas['color_primario'] ?? '#6366f1' }};
        --taller-accent: {{ $configInternas['color_acento'] ?? '#10b981' }};
        --taller-bg: {{ $configInternas['color_fondo'] ?? '#09090b' }};
        --taller-card: {{ $configInternas['color_tarjeta'] ?? '#111115' }};
        @if($esTemaClaroDyn)
        --taller-surface: #e2e8f0;
        --taller-text: #0f172a;
        --taller-muted: #475569;
        --taller-border: #cbd5e1;
        @else
        --taller-surface: rgba(255, 255, 255, 0.05);
        --taller-text: #f4f4f5;
        --taller-muted: #a1a1aa;
        --taller-border: rgba(255, 255, 255, 0.12);
        @endif
    }
    html, body {
        font-family: var(--taller-font);
        background-color: var(--taller-bg) !important;
        color: var(--taller-text) !important;
        color-scheme: {{ $esTemaClaroDyn ? 'light' : 'dark' }};
    }
    aside {
        background-color: var(--taller-card) !important;
        border-color: var(--taller-border) !important;
        color: var(--taller-text) !important;
    }
    .taller-card {
        background-color: var(--taller-card) !important;
        border-color: var(--taller-border) !important;
        color: var(--taller-text) !important;
    }
    .taller-surface {
        background-color: var(--taller-surface) !important;
        border-color: var(--taller-border) !important;
        color: var(--taller-text) !important;
    }
    .taller-input, input, select, textarea {
        background-color: var(--taller-surface);
        border-color: var(--taller-border);
        color: var(--taller-text);
    }
    @if($esTemaClaroDyn)
    aside a:not(.bg-indigo-600):not(.taller-sublink-activo),
    aside summary,
    aside button,
    aside h2,
    aside p,
    main a:not([style*="var(--taller-primary)"]):not(.bg-indigo-600):not(.bg-emerald-600),
    main h1, main h2, main h3, main h4, main label, main td, main th, main span, main p, main div {
        color: #0f172a;
    }
    main .text-zinc-400,
    main .text-zinc-500,
    main .text-slate-400,
    main .text-gray-400 {
        color: #475569 !important;
    }
    main .text-white:not([style*="var(--taller-primary)"]):not(.bg-indigo-600):not(.bg-emerald-600),
    main .text-zinc-100,
    main .text-zinc-200,
    main .text-zinc-300 {
        color: #0f172a !important;
    }
    main .bg-amber-500\/10,
    main .bg-amber-500\/15,
    main .bg-amber-500\/20 {
        background-color: #fef3c7 !important;
        border-color: #f59e0b !important;
    }
    main .text-amber-200,
    main .text-amber-300,
    main .text-amber-400,
    main .text-yellow-300 {
        color: #92400e !important;
    }
    main .bg-emerald-500\/10,
    main .bg-emerald-500\/15,
    main .bg-emerald-500\/20 {
        background-color: #d1fae5 !important;
        border-color: #10b981 !important;
    }
    main .text-emerald-200,
    main .text-emerald-300,
    main .text-emerald-400,
    main .text-green-300 {
        color: #065f46 !important;
    }
    main .bg-sky-500\/10,
    main .bg-sky-500\/15,
    main .bg-sky-500\/20 {
        background-color: #e0f2fe !important;
        border-color: #0284c7 !important;
    }
    main .text-sky-200,
    main .text-sky-300,
    main .text-sky-400 {
        color: #075985 !important;
    }
    main .bg-fuchsia-500\/10,
    main .bg-fuchsia-500\/20 {
        background-color: #fae8ff !important;
        border-color: #d946ef !important;
    }
    main .text-fuchsia-200,
    main .text-fuchsia-300 {
        color: #701a75 !important;
    }
    main .bg-rose-500\/10,
    main .bg-rose-500\/20 {
        background-color: #ffe4e6 !important;
        border-color: #f43f5e !important;
    }
    main .text-rose-200,
    main .text-rose-300 {
        color: #9f1239 !important;
    }
    @endif
</style>
<script>
    document.documentElement.classList.toggle('tema-claro-taller', {{ $esTemaClaroDyn ? 'true' : 'false' }});
</script>
</head>
<body class="min-h-screen flex flex-col md:flex-row">
    @include('taller_computadoras::partials.sidebar_taller')

    <main class="flex-1 p-5 md:p-7 space-y-6 overflow-y-auto">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider" style="color: var(--taller-accent);">AUDITORÍA Y RESGUARDO</p>
                <h1 class="text-xl font-bold">Notas de Crédito y Saldo a Favor en Tienda</h1>
                <p class="text-xs" style="color: var(--taller-muted);">Historial de notas de crédito emitidas, vinculación a ventas/facturas y saldos disponibles por cliente registrado.</p>
            </div>
        </div>

        <section class="taller-card p-4 space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-bold">Historial de Notas de Crédito ({{ $notasCredito->count() }})</h2>
                <span class="text-[11px]" style="color: var(--taller-muted);">CFDI Egreso / Relación 01</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left border-collapse">
                    <thead>
                        <tr class="border-b" style="border-color: var(--taller-border); color: var(--taller-muted);">
                            <th class="py-2 pr-3">Folio NC / Fecha</th>
                            <th class="py-2 px-3">Devolución / Ticket</th>
                            <th class="py-2 px-3">Cliente / RFC</th>
                            <th class="py-2 px-3">SKU / Concepto</th>
                            <th class="py-2 px-3 text-right">Subtotal / IVA / Total</th>
                            <th class="py-2 pl-3 text-right">Respaldo</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y" style="border-color: var(--taller-border);">
                        @forelse($notasCredito as $nc)
                            <tr>
                                <td class="py-2.5 pr-3 font-mono">
                                    <div class="font-bold text-amber-300">{{ $nc->folio_nota_credito }}</div>
                                    <div class="text-[10px]" style="color: var(--taller-muted);">{{ $nc->emitida_at ?? $nc->created_at }}</div>
                                </td>
                                <td class="py-2.5 px-3 font-mono">
                                    <div>Dev: {{ $nc->folio_devolucion ?: '—' }}</div>
                                    <div>Ticket: {{ $nc->folio_venta ?: '—' }}</div>
                                    @if(!empty($nc->folio_factura_origen))
                                        <div class="text-[10px] text-emerald-300">Fac: {{ $nc->folio_factura_origen }}</div>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3">
                                    <div class="font-semibold">{{ $nc->razon_social ?: 'PÚBLICO EN GENERAL' }}</div>
                                    <div class="font-mono text-[10px]" style="color: var(--taller-muted);">{{ $nc->rfc ?: 'XAXX010101000' }}</div>
                                </td>
                                <td class="py-2.5 px-3">
                                    <div class="font-mono text-[10px]" style="color: var(--taller-muted);">{{ $nc->sku ?: 'N/A' }}</div>
                                    <div>{{ $nc->concepto }} <span class="font-mono">x{{ rtrim(rtrim((string)$nc->cantidad, '0'), '.') }}</span></div>
                                </td>
                                <td class="py-2.5 px-3 text-right font-mono">
    <div class="font-bold text-zinc-100">${{ number_format((float)$nc->total, 2) }}</div>
    <div class="text-[10px]" style="color: var(--taller-muted);">Sub: ${{ number_format((float)$nc->subtotal, 2) }} · IVA: ${{ number_format((float)$nc->iva, 2) }}</div>
</td>
                                <td class="py-2.5 pl-3 text-right">
                                    <button type="button"
                                        data-folio-nc="{{ $nc->folio_nota_credito }}"
                                        data-folio-dev="{{ $nc->folio_devolucion }}"
                                        data-folio-venta="{{ $nc->folio_venta }}"
                                        data-folio-fac="{{ $nc->folio_factura_origen }}"
                                        data-cliente="{{ $nc->razon_social }}"
                                        data-sku="{{ $nc->sku }}"
                                        data-concepto="{{ $nc->concepto }}"
                                        data-subtotal="{{ number_format((float)$nc->subtotal, 2) }}" data-iva="{{ number_format((float)$nc->iva, 2) }}" data-total="{{ number_format((float)$nc->total, 2) }}"
                                        data-uuid="{{ $nc->uuid_fiscal }}"
                                        data-obs="{{ $nc->observaciones }}"
                                        onclick="imprimirNcHistorial(this)"
                                        class="px-2.5 py-1 rounded text-[11px] font-semibold bg-amber-500/20 text-amber-200 border border-amber-500/40 hover:bg-amber-500/30">
                                        Imprimir NC
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-4 text-center" style="color: var(--taller-muted);">No hay notas de crédito registradas todavía.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="taller-card p-4 space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-bold">Saldos a Favor y Bitácora de Auditoría ({{ $creditosClientes->count() }})</h2>
                <span class="text-[11px]" style="color: var(--taller-muted);">Crédito en tienda exclusivo para clientes registrados</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left border-collapse">
                    <thead>
                        <tr class="border-b" style="border-color: var(--taller-border); color: var(--taller-muted);">
                            <th class="py-2 pr-3">Cliente / Registro</th>
                            <th class="py-2 px-3">Nota de Crédito</th>
                            <th class="py-2 px-3 text-right">Saldo Disponible</th>
                            <th class="py-2 px-3">Estado</th>
                            <th class="py-2 pl-3">Bitácora de Auditoría</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y" style="border-color: var(--taller-border);">
                        @forelse($creditosClientes as $cr)
                            <tr>
                                <td class="py-2.5 pr-3">
                                    <div class="font-semibold">{{ $cr->cliente_nombre }}</div>
                                    <div class="text-[10px] font-mono" style="color: var(--taller-muted);">
                                        {{ (int)$cr->cliente_id > 0 ? 'Cliente registrado #' . $cr->cliente_id : 'Sin registro / Público en general' }}
                                    </div>
                                </td>
                                <td class="py-2.5 px-3 font-mono">
                                    <div>{{ $cr->folio_nota_credito }}</div>
                                    <div class="text-[10px]" style="color: var(--taller-muted);">Ticket: {{ $cr->folio_venta ?: '—' }}</div>
                                </td>
                                <td class="py-2.5 px-3 text-right font-mono font-bold {{ (float)$cr->saldo_disponible > 0 ? 'text-emerald-300' : '' }}">
                                    ${{ number_format((float)$cr->saldo_disponible, 2) }}
                                </td>
                                <td class="py-2.5 px-3">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-white/10">{{ $cr->estado }}</span>
                                </td>
                                <td class="py-2.5 pl-3 text-[11px] whitespace-pre-line" style="color: var(--taller-muted);">{{ $cr->bitacora_auditoria ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-4 text-center" style="color: var(--taller-muted);">No hay movimientos de saldo a favor o auditoría registrados.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </main>

        <script>
    function escapeHtmlNc(str) {
        return String(str || '').replace(/[&<>"']/g, function (m) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[m];
        });
    }
    function imprimirNcHistorial(btn) {
        if (!btn) return;
        const d = btn.dataset;
        const w = window.open('', 'ncHistorialImp', 'width=760,height=840');
        if (!w) return;

        const html = `<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Nota de Crédito ${escapeHtmlNc(d.folioNc)}</title>
<style>
  * { box-sizing: border-box; }
  body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; color: #18181b; margin: 0; padding: 28px; background: #fff; }
  .sheet { max-width: 700px; margin: 0 auto; border: 1px solid #d4d4d8; border-radius: 10px; padding: 24px 28px; }
  .top { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #18181b; padding-bottom: 14px; margin-bottom: 18px; }
  .brand { font-size: 11px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #52525b; }
  .title { font-size: 22px; font-weight: 800; margin: 2px 0 0; }
  .folio-box { text-align: right; background: #f4f4f5; border: 1px solid #e4e4e7; border-radius: 8px; padding: 8px 12px; }
  .folio-label { font-size: 10px; text-transform: uppercase; color: #71717a; font-weight: 700; }
  .folio-val { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 14px; font-weight: 700; color: #18181b; }
  .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px 20px; font-size: 12px; margin-bottom: 18px; }
  .field-k { color: #71717a; font-size: 10px; text-transform: uppercase; font-weight: 700; display: block; margin-bottom: 2px; }
  .field-v { font-weight: 600; color: #18181b; word-break: break-word; }
  .mono { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; }
  table { width: 100%; border-collapse: collapse; margin-bottom: 16px; font-size: 12px; }
  th { background: #f4f4f5; color: #3f3f46; text-align: left; padding: 8px 10px; border-top: 1px solid #d4d4d8; border-bottom: 1px solid #d4d4d8; font-size: 11px; text-transform: uppercase; }
  td { padding: 10px; border-bottom: 1px solid #e4e4e7; vertical-align: top; }
  .right { text-align: right; }
  .totals { margin-left: auto; width: 260px; font-size: 12px; margin-bottom: 18px; }
  .tot-row { display: flex; justify-content: space-between; padding: 5px 0; border-bottom: 1px solid #f4f4f5; }
  .tot-final { display: flex; justify-content: space-between; padding: 8px 0; border-top: 2px solid #18181b; font-size: 14px; font-weight: 800; }
  .audit { background: #fafafa; border: 1px solid #e4e4e7; border-radius: 8px; padding: 10px 12px; font-size: 11px; color: #3f3f46; line-height: 1.45; }
  .footer { margin-top: 16px; text-align: center; font-size: 11px; color: #71717a; }
  @media print { body { padding: 0; } .sheet { border: none; padding: 12px; } }
</style>
</head>
<body>
  <div class="sheet">
    <div class="top">
      <div>
        <div class="brand">Comprobante de Egreso / Devolución Parcial</div>
        <h1 class="title">NOTA DE CRÉDITO</h1>
      </div>
      <div class="folio-box">
        <span class="folio-label">Folio de Nota</span>
        <div class="folio-val">${escapeHtmlNc(d.folioNc || 'N/A')}</div>
      </div>
    </div>

    <div class="grid">
      <div><span class="field-k">Cliente</span><span class="field-v">${escapeHtmlNc(d.cliente || 'PÚBLICO EN GENERAL')}</span></div>
      <div><span class="field-k">Ticket de Venta / Devolución</span><span class="field-v mono">${escapeHtmlNc(d.folioVenta || 'N/A')} · ${escapeHtmlNc(d.folioDev || 'N/A')}</span></div>
      <div><span class="field-k">Factura Relacionada (Tipo 01)</span><span class="field-v mono">${escapeHtmlNc(d.folioFac || 'No facturada / Pendiente')}</span></div>
      <div><span class="field-k">UUID Fiscal</span><span class="field-v mono">${escapeHtmlNc(d.uuid || 'N/A')}</span></div>
    </div>

    <table>
      <thead>
        <tr>
          <th>SKU</th>
          <th>Producto / Concepto Devuelto</th>
          <th class="right">Importe</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td class="mono">${escapeHtmlNc(d.sku || 'N/A')}</td>
          <td>${escapeHtmlNc(d.concepto || 'Producto devuelto')}</td>
          <td class="right mono"><strong>$${escapeHtmlNc(d.total || '0.00')}</strong></td>
        </tr>
      </tbody>
    </table>

    <div class="totals">
      <div class="tot-row"><span>Subtotal</span><span class="mono">$${escapeHtmlNc(d.subtotal || '0.00')}</span></div>
      <div class="tot-row"><span>IVA</span><span class="mono">$${escapeHtmlNc(d.iva || '0.00')}</span></div>
      <div class="tot-final"><span>Total Nota de Crédito</span><span class="mono">$${escapeHtmlNc(d.total || '0.00')}</span></div>
    </div>

    <div class="audit">
      <strong>Respaldo y Auditoría:</strong> ${escapeHtmlNc(d.obs || 'Nota de crédito emitida por devolución de producto; los servicios no son objeto de devolución.')}
    </div>

    <div class="footer">Documento de control interno y respaldo fiscal para auditoría.</div>
  </div>
  <script>window.print();<\/script>
</body>
</html>`;

        w.document.open();
        w.document.write(html);
        w.document.close();
    }
    </script>
</body>
</html>
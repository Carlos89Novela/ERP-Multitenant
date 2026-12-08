<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>POS / Mostrador — {{ $empresa->nombre ?? 'Taller de Cómputo' }}</title>
<style>
        :root {
            --taller-font: {{ $configInternas['fuente_familia'] ?? 'Inter, system-ui, -apple-system, sans-serif' }};
            --taller-primary: {{ $configInternas['color_primario'] ?? '#161c6f' }};
            --taller-accent: {{ $configInternas['color_acento'] ?? '#1fbbdb' }};
            --taller-bg: {{ $configInternas['color_fondo'] ?? '#09090b' }};
            --taller-card: {{ $configInternas['color_tarjeta'] ?? '#111115' }};
            --taller-surface: #18181b;
            --taller-text: #f4f4f5;
            --taller-muted: #a1a1aa;
            --taller-border: #27272a;
            --taller-radius: 0.75rem;
        }
        body {
            font-family: var(--taller-font);
            background-color: var(--taller-bg);
            color: var(--taller-text);
        }
        .taller-card {
            background-color: var(--taller-card);
            border: 1px solid var(--taller-border);
            border-radius: var(--taller-radius);
        }
        .taller-surface {
            background-color: var(--taller-surface);
            border: 1px solid var(--taller-border);
            border-radius: var(--taller-radius);
        }
        .taller-input {
            background-color: var(--taller-surface);
            border: 1px solid var(--taller-border);
            border-radius: 0.5rem;
            color: var(--taller-text);
        }
        @media print {
            aside, .no-print { display: none !important; }
            body { background: #fff !important; color: #000 !important; }
            .taller-card, .taller-surface { background: #fff !important; color: #000 !important; border-color: #ccc !important; }
        }
    </style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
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
<body class="min-h-screen antialiased">
<div class="min-h-screen flex flex-col md:flex-row">
    @include('taller_computadoras::partials.sidebar_taller')

    <main class="flex-1 min-w-0 p-4 md:p-6 space-y-5 overflow-y-auto">

@php
    $turnoAct = $turnoActivo ?? null;
    $resumenAct = $resumenTurnoActivo ?? null;
    $denoms = $denominacionesMx ?? [];
    $almActual = $almacenSeleccionadoId ?? ($almacenId ?? null);
@endphp

<div class="taller-card p-3 mb-4 flex flex-wrap items-center justify-between gap-3 no-print" style="border-color: var(--taller-border);">
    <div class="flex flex-wrap items-center gap-3 text-xs">
        @if($turnoAct)
            <span class="px-2.5 py-1 rounded-full font-semibold bg-emerald-500/20 text-emerald-300 border border-emerald-500/40">
                Turno Abierto: {{ $turnoAct->folio_turno }} ({{ $turnoAct->nombre_turno }})
            </span>
            <span style="color: var(--taller-muted);">
                Fondo: <strong class="text-zinc-200">${{ number_format((float)$turnoAct->fondo_inicial, 2) }}</strong>
            </span>
            @if($resumenAct)
                <span style="color: var(--taller-muted);">
                    Efectivo esperado: <strong class="text-zinc-200">${{ number_format((float)$resumenAct['efectivo_esperado'], 2) }}</strong>
                </span>
                <span style="color: var(--taller-muted);">
                    Ventas turno: <strong class="text-zinc-200">{{ $resumenAct['ventas_count'] }}</strong> (${{ number_format((float)$resumenAct['total_neto_vendido'], 2) }})
                </span>
            @endif
        @else
            <span class="px-2.5 py-1 rounded-full font-semibold bg-amber-500/20 text-amber-300 border border-amber-500/40">
                Sin turno abierto en esta caja
            </span>
            <span style="color: var(--taller-muted);">Abre el turno e ingresa el fondo inicial para operar.</span>
        @endif
    </div>

    <div class="flex flex-wrap items-center gap-2 text-xs">
        @if(! $turnoAct)
            <button type="button" onclick="abrirModalTurno('abrir')" class="px-3 py-1.5 rounded-lg font-semibold text-white" style="background-color: var(--taller-primary);">
                Abrir turno / Ingresar fondo
            </button>
        @else
            <button type="button" onclick="abrirModalTurno('X')" class="px-3 py-1.5 rounded-lg font-semibold taller-surface hover:opacity-90">
                Corte X (Parcial)
            </button>
            <button type="button" onclick="abrirModalTurno('Z')" class="px-3 py-1.5 rounded-lg font-semibold bg-rose-600 text-white hover:bg-rose-500">
                Corte Z (Cierre de turno)
            </button>
        @endif
    </div>
</div>

{{-- Modal Apertura de Turno / Fondo --}}
<div id="modalAbrirTurnoPos" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/75 p-4 no-print">
    <div class="taller-card w-full max-w-2xl p-5 max-h-[90vh] overflow-y-auto space-y-4">
        <div class="flex items-center justify-between border-b pb-3" style="border-color: var(--taller-border);">
            <div>
                <h3 class="text-base font-bold">Apertura de Turno e Ingreso de Fondo</h3>
                <p class="text-xs" style="color: var(--taller-muted);">Captura billetes y monedas del fondo inicial en caja.</p>
            </div>
            <button type="button" onclick="cerrarModalesTurno()" class="text-xs px-2.5 py-1 rounded taller-surface">Cerrar</button>
        </div>

        <form method="POST" action="{{ route('taller.computadoras.pos.turnos.abrir') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="almacen_id" value="{{ $almActual }}">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                <div>
                    <label class="block mb-1 font-medium">Turno</label>
                    <select name="nombre_turno" class="taller-input w-full px-2.5 py-1.5">
                        <option value="Matutino">Matutino</option>
                        <option value="Vespertino">Vespertino</option>
                        <option value="Nocturno">Nocturno</option>
                        <option value="General">General</option>
                    </select>
                </div>
                <div>
                    <label class="block mb-1 font-medium">Total Fondo Contado ($)</label>
                    <input type="text" id="totalFondoCalculado" readonly value="$0.00" class="taller-input w-full px-2.5 py-1.5 font-mono font-bold text-emerald-400">
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs">
                @foreach($denoms as $d)
                    <div class="p-2 rounded taller-surface">
                        <div class="font-medium mb-1">{{ $d['etiqueta'] }}</div>
                        <input type="number" min="0" step="1" value="0"
                               name="denominaciones[{{ $d['clave'] }}]"
                               data-valor="{{ $d['valor'] }}"
                               data-group="abrir"
                               oninput="recalcularArqueo('abrir')"
                               class="taller-input w-full px-2 py-1 font-mono text-right">
                    </div>
                @endforeach
            </div>

            <div class="text-xs">
                <label class="block mb-1 font-medium">Observaciones de apertura (opcional)</label>
                <input type="text" name="observaciones_apertura" placeholder="Ej. Cambio inicial en caja" class="taller-input w-full px-2.5 py-1.5">
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="cerrarModalesTurno()" class="px-3 py-1.5 rounded-lg text-xs taller-surface">Cancelar</button>
                <button type="submit" class="px-4 py-1.5 rounded-lg text-xs font-semibold text-white" style="background-color: var(--taller-primary);">
                    Confirmar apertura y fondo
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Corte X y Corte Z --}}
<div id="modalCorteTurnoPos" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/75 p-4 no-print">
    <div class="taller-card w-full max-w-2xl p-5 max-h-[90vh] overflow-y-auto space-y-4">
        <div class="flex items-center justify-between border-b pb-3" style="border-color: var(--taller-border);">
            <div>
                <h3 id="tituloModalCorte" class="text-base font-bold">Corte de Caja</h3>
                <p id="subtituloModalCorte" class="text-xs" style="color: var(--taller-muted);"></p>
            </div>
            <button type="button" onclick="cerrarModalesTurno()" class="text-xs px-2.5 py-1 rounded taller-surface">Cerrar</button>
        </div>

        @if($resumenAct)
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs">
                <div class="p-2.5 rounded taller-surface">
                    <div style="color: var(--taller-muted);">Fondo Inicial</div>
                    <div class="font-mono font-bold mt-0.5">${{ number_format((float)$resumenAct['fondo_inicial'], 2) }}</div>
                </div>
                <div class="p-2.5 rounded taller-surface">
                    <div style="color: var(--taller-muted);">Ventas Efectivo</div>
                    <div class="font-mono font-bold mt-0.5">${{ number_format((float)$resumenAct['ventas_efectivo'], 2) }}</div>
                </div>
                <div class="p-2.5 rounded taller-surface">
                    <div style="color: var(--taller-muted);">Servicios / Accesorios</div>
                    <div class="font-mono font-bold mt-0.5">
                        ${{ number_format((float)$resumenAct['servicios']['subtotal'], 2) }} / ${{ number_format((float)$resumenAct['accesorios']['subtotal'], 2) }}
                    </div>
                </div>
                <div class="p-2.5 rounded taller-surface">
                    <div style="color: var(--taller-muted);">Promos / Descuentos</div>
                    <div class="font-mono font-bold text-amber-300 mt-0.5">-${{ number_format((float)$resumenAct['total_descuentos_promociones'], 2) }}</div>
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('taller.computadoras.pos.cortes.store') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="almacen_id" value="{{ $almActual }}">
            <input type="hidden" id="inputTipoCorte" name="tipo_corte" value="X">

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs">
                <div class="p-2.5 rounded taller-surface">
                    <div style="color: var(--taller-muted);">Efectivo Esperado</div>
                    <div id="lblEfectivoEsperadoCorte" class="font-mono font-bold text-sm mt-0.5"
                         data-esperado="{{ $resumenAct['efectivo_esperado'] ?? 0 }}">
                        ${{ number_format((float)($resumenAct['efectivo_esperado'] ?? 0), 2) }}
                    </div>
                </div>
                <div class="p-2.5 rounded taller-surface">
                    <div style="color: var(--taller-muted);">Efectivo Contado</div>
                    <div id="lblEfectivoContadoCorte" class="font-mono font-bold text-sm text-sky-400 mt-0.5">$0.00</div>
                </div>
                <div class="p-2.5 rounded taller-surface">
                    <div style="color: var(--taller-muted);">Diferencia</div>
                    <div id="lblDiferenciaCorte" class="font-mono font-bold text-sm mt-0.5">-$0.00</div>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs">
                @foreach($denoms as $d)
                    <div class="p-2 rounded taller-surface">
                        <div class="font-medium mb-1">{{ $d['etiqueta'] }}</div>
                        <input type="number" min="0" step="1" value="0"
                               name="denominaciones[{{ $d['clave'] }}]"
                               data-valor="{{ $d['valor'] }}"
                               data-group="corte"
                               oninput="recalcularArqueo('corte')"
                               class="taller-input w-full px-2 py-1 font-mono text-right">
                    </div>
                @endforeach
            </div>

            <div class="text-xs">
                <label class="block mb-1 font-medium">Observaciones del corte (opcional)</label>
                <input type="text" name="observaciones" placeholder="Notas de arqueo o cierre" class="taller-input w-full px-2.5 py-1.5">
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="cerrarModalesTurno()" class="px-3 py-1.5 rounded-lg text-xs taller-surface">Cancelar</button>
                <button type="submit" id="btnSubmitCorte" class="px-4 py-1.5 rounded-lg text-xs font-semibold text-white" style="background-color: var(--taller-primary);">Emitir corte y ver ticket</button>
                <a href="{{ route('taller.computadoras.reportes.cortes.csv') }}" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold taller-surface hover:opacity-90">Cortes CSV</a>
                <a href="{{ route('taller.computadoras.reportes.cortes.pdf') }}" target="_blank" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold taller-surface hover:opacity-90">Cortes PDF</a>
                    Emitir corte y ver ticket
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function abrirModalTurno(modo) {
    cerrarModalesTurno();
    if (modo === 'abrir') {
        const m = document.getElementById('modalAbrirTurnoPos');
        if (m) { m.classList.remove('hidden'); m.classList.add('flex'); }
        recalcularArqueo('abrir');
        return;
    }
    const mc = document.getElementById('modalCorteTurnoPos');
    const inpTipo = document.getElementById('inputTipoCorte');
    const tit = document.getElementById('tituloModalCorte');
    const sub = document.getElementById('subtituloModalCorte');
    if (inpTipo) inpTipo.value = modo;
    if (tit) tit.textContent = modo === 'Z' ? 'Corte Z — Cierre Definitivo de Turno' : 'Corte X — Arqueo Parcial de Turno';
    if (sub) sub.textContent = modo === 'Z'
        ? 'Cierra el turno e imprime desglose por servicios, accesorios y promociones.'
        : 'Consulta parcial sin cerrar el turno actual.';
    if (mc) { mc.classList.remove('hidden'); mc.classList.add('flex'); }
    recalcularArqueo('corte');
}

function cerrarModalesTurno() {
    ['modalAbrirTurnoPos', 'modalCorteTurnoPos'].forEach(function(id) {
        const el = document.getElementById(id);
        if (el) { el.classList.add('hidden'); el.classList.remove('flex'); }
    });
}

function recalcularArqueo(grupo) {
    const inputs = document.querySelectorAll('input[data-group="' + grupo + '"]');
    let total = 0;
    inputs.forEach(function(inp) {
        const cant = Math.max(0, parseInt(inp.value || '0', 10) || 0);
        const val = parseFloat(inp.dataset.valor || '0') || 0;
        total += cant * val;
    });
    total = Math.round(total * 100) / 100;
    const fmt = '$' + total.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    if (grupo === 'abrir') {
        const out = document.getElementById('totalFondoCalculado');
        if (out) out.value = fmt;
    } else if (grupo === 'corte') {
        const espEl = document.getElementById('lblEfectivoEsperadoCorte');
        const contEl = document.getElementById('lblEfectivoContadoCorte');
        const difEl = document.getElementById('lblDiferenciaCorte');
        const esperado = parseFloat(espEl ? (espEl.dataset.esperado || '0') : '0') || 0;
        const dif = Math.round((total - esperado) * 100) / 100;
        if (contEl) contEl.textContent = fmt;
        if (difEl) {
            const sign = dif > 0 ? '+' : (dif < 0 ? '-' : '');
            difEl.textContent = sign + '$' + Math.abs(dif).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            difEl.className = 'font-mono font-bold text-sm mt-0.5 ' + (dif === 0 ? 'text-emerald-400' : (dif > 0 ? 'text-sky-400' : 'text-rose-400'));
        }
    }
}
</script>
        @php
            $cntPorRecibir = count($ordenesPendientesRecepcion ?? []);
            $cntPorEntregar = count($ordenesListasParaEntrega ?? []);
            $cntProductos = count($productos ?? []);
        @endphp

        <div class="flex flex-wrap items-center justify-between gap-3 border-b pb-3" style="border-color: var(--taller-border);">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider" style="color: var(--taller-accent);">
                    PUNTO DE VENTA Y CAJA — {{ $empresa->nombre ?? 'TALLER' }}
                </p>
                <h1 class="text-xl font-bold">POS / Mostrador</h1>
            </div>

            <div class="flex flex-wrap items-center gap-3 no-print">
                <div class="flex items-center gap-2 text-xs">
                    <span class="px-2.5 py-1 rounded-full bg-amber-500/15 text-amber-300 border border-amber-500/30 font-semibold">
                        Por recibir: <span id="badgeContadorRecibir">{{ $cntPorRecibir }}</span>
                    </span>
                    <span class="px-2.5 py-1 rounded-full bg-emerald-500/15 text-emerald-300 border border-emerald-500/30 font-semibold">
                        Por entregar: <span id="badgeContadorEntregar">{{ $cntPorEntregar }}</span>
                    </span>
                </div>

                <form method="GET" action="{{ route('taller.computadoras.pos') }}" class="flex items-center gap-2">
                    <label for="almacen_id_top" class="text-xs" style="color: var(--taller-muted);">Almacén:</label>
                    <select id="almacen_id_top" name="almacen_id" onchange="this.form.submit()" class="taller-input px-3 py-1.5 text-xs">
                        @forelse($almacenes as $alm)
                            <option value="{{ $alm->id }}" {{ (int) $almacenSeleccionadoId === (int) $alm->id ? 'selected' : '' }}>
                                {{ $alm->nombre }}{{ $alm->sucursal ? ' (' . $alm->sucursal->nombre . ')' : '' }}
                            </option>
                        @empty
                            <option value="">Sin almacén físico activo</option>
                        @endforelse
                    </select>
                </form>
            </div>
        </div>

        @if (session('success'))
            <div class="rounded-lg border border-emerald-500/50 bg-emerald-950/40 px-4 py-2.5 text-xs text-emerald-200 flex flex-wrap items-center justify-between gap-2 no-print">
                <span>{{ session('success') }}</span>
                @if ($ventaActiva)
                    <button type="button" onclick="window.open('{{ route('taller.computadoras.pos.ticket.termico', ['ventaId' => $ventaActiva->id]) }}', 'ticketTermico', 'width=420,height=680')" class="px-3 py-1 rounded bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-500">
                        Imprimir ticket {{ $ventaActiva->folio }}
                    </button>
                @endif
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-lg border border-rose-500/50 bg-rose-950/40 px-4 py-2.5 text-xs text-rose-200 space-y-1 no-print">
                @foreach ($errors->all() as $err)
                    <p>• {{ $err }}</p>
                @endforeach
            </div>
        @endif

        @if ($ventaActiva)
            <section class="taller-card p-4 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b pb-2.5" style="border-color: var(--taller-border);">
                    <div>
                        <span class="text-[11px] font-semibold uppercase" style="color: var(--taller-accent);">COMPROBANTE DE VENTA</span>
                        <h2 class="text-base font-bold font-mono">{{ $ventaActiva->folio }}</h2>
                        <p class="text-xs" style="color: var(--taller-muted);">
                            Fecha: {{ $ventaActiva->vendido_at }} · Cliente: {{ $ventaActiva->cliente_nombre }} · Pago: {{ strtoupper($ventaActiva->metodo_pago) }}
                            @if($ventaActiva->orden_folio) · Orden: {{ $ventaActiva->orden_folio }} @endif
                            @if($ventaActiva->notas) <br><span class="text-zinc-300">{{ $ventaActiva->notas }}</span> @endif
                        </p>
                    </div>
                    <div class="flex items-center gap-2 no-print">
                        <button type="button" onclick="window.open('{{ route('taller.computadoras.pos.ticket.termico', ['ventaId' => $ventaActiva->id]) }}', 'ticketTermico', 'width=420,height=680')" class="px-3 py-1.5 rounded-lg text-xs font-semibold text-white" style="background-color: var(--taller-primary);">
                            Imprimir
                        </button>
                        <a href="{{ route('taller.computadoras.pos', ['almacen_id' => $almacenSeleccionadoId]) }}" class="px-3 py-1.5 rounded-lg text-xs taller-surface">
                            Cerrar ticket
                        </a>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead>
                            <tr class="border-b" style="border-color: var(--taller-border); color: var(--taller-muted);">
                                <th class="py-1.5 pr-3">Concepto / SKU</th>
                                <th class="py-1.5 px-3 text-right">Cant.</th>
                                <th class="py-1.5 px-3 text-right">P. Unit.</th>
                                <th class="py-1.5 pl-3 text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($ventaActivaDetalles as $det)
                                <tr class="border-b" style="border-color: var(--taller-border);">
                                    <td class="py-1.5 pr-3">
                                        <span class="font-mono text-[11px] px-1.5 py-0.5 rounded taller-surface mr-1">{{ $det->codigo_sku }}</span>
                                        {{ $det->descripcion }}
                                    </td>
                                    <td class="py-1.5 px-3 text-right font-mono">{{ rtrim(rtrim(number_format((float)$det->cantidad, 4, '.', ''), '0'), '.') }}</td>
                                    <td class="py-1.5 px-3 text-right font-mono">${{ number_format((float)$det->precio_unitario, 2) }}</td>
                                    <td class="py-1.5 pl-3 text-right font-mono font-semibold">${{ number_format((float)$det->subtotal, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="flex flex-wrap justify-end gap-6 pt-1 text-xs">
                    <span>Subtotal: <strong class="font-mono">${{ number_format((float)$ventaActiva->subtotal, 2) }}</strong></span>
                    @if((float)$ventaActiva->descuento > 0)
                        <span>Descuento: <strong class="font-mono">-${{ number_format((float)$ventaActiva->descuento, 2) }}</strong></span>
                    @endif
                    <span>Total: <strong class="font-mono text-sm" style="color: var(--taller-accent);">${{ number_format((float)$ventaActiva->total, 2) }}</strong></span>
                    @if((float)$ventaActiva->cambio > 0)
                        <span>Cambio: <strong class="font-mono text-emerald-400">${{ number_format((float)$ventaActiva->cambio, 2) }}</strong></span>
                    @endif
                </div>
            
                
            </section>
        @endif

        <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 no-print items-start">
            <section class="xl:col-span-7 taller-card p-4 space-y-4">
                <div class="flex flex-wrap gap-2 border-b pb-3" style="border-color: var(--taller-border);" role="tablist">
                    <button type="button" id="tabBtnProductos" onclick="cambiarPestanaMostrador('productos')"
                            class="px-3.5 py-2 rounded-lg text-xs font-semibold transition flex items-center gap-2 text-white"
                            style="background-color: var(--taller-primary);">
                        <span>Refacciones y productos</span>
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] bg-white/15 font-mono">{{ $cntProductos }}</span>
                    </button>

                    <button type="button" id="tabBtnRecibir" onclick="cambiarPestanaMostrador('recibir')"
                            class="px-3.5 py-2 rounded-lg text-xs font-semibold transition flex items-center gap-2 taller-surface text-zinc-300 hover:text-white">
                        <span>Equipos por recibir</span>
                        <span id="tabCntRecibir" class="px-1.5 py-0.5 rounded-full text-[10px] font-mono bg-amber-500/20 text-amber-300">{{ $cntPorRecibir }}</span>
                    </button>

                    <button type="button" id="tabBtnEntregar" onclick="cambiarPestanaMostrador('entregar')"
                            class="px-3.5 py-2 rounded-lg text-xs font-semibold transition flex items-center gap-2 taller-surface text-zinc-300 hover:text-white">
                        <span>Equipos por Entregar</span>
                        <span id="tabCntEntregar" class="px-1.5 py-0.5 rounded-full text-[10px] font-mono bg-emerald-500/20 text-emerald-300">{{ $cntPorEntregar }}</span>
                    </button>
                </div>

                <div id="pestanaProductos" class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-sm font-bold">Catálogo disponible en almacén</h2>
                        <input id="buscadorPos" type="text" placeholder="Buscar por nombre, SKU o categoría..." class="taller-input px-3 py-1.5 text-xs w-full sm:w-64" oninput="filtrarProductosPos()">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5" id="gridProductosPos">
                        @forelse($productos as $prod)
                            <div class="pos-item-card taller-surface p-3 flex flex-col justify-between gap-2"
                                 data-buscar="{{ mb_strtolower($prod['nombre'] . ' ' . $prod['sku'] . ' ' . $prod['categoria']) }}">
                                <div>
                                    <div class="flex items-center justify-between gap-1">
                                        <span class="text-[10px] font-mono px-1.5 py-0.5 rounded bg-white/5 truncate">{{ $prod['sku'] ?: 'SIN-SKU' }}</span>
                                        <span class="text-[10px] font-mono shrink-0 {{ $prod['disponible'] > 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                                            Stock: {{ rtrim(rtrim(number_format($prod['disponible'], 4, '.', ''), '0'), '.') ?: '0' }}
                                        </span>
                                    </div>
                                    <p class="font-semibold text-xs mt-1.5 leading-snug">{{ $prod['nombre'] }}</p>
                                    <p class="text-[10px]" style="color: var(--taller-muted);">{{ $prod['categoria'] }}</p>
                                </div>
                                <div class="flex items-center justify-between pt-2 border-t gap-2" style="border-color: var(--taller-border);">
                                    <span class="font-mono font-bold text-xs" style="color: var(--taller-accent);">${{ number_format($prod['precio_venta'], 2) }}</span>
                                    <button type="button"
                                            onclick='agregarProductoAlCarrito(@json($prod))'
                                            {{ $prod['disponible'] <= 0 ? 'disabled' : '' }}
                                            class="px-2.5 py-1 rounded text-[11px] font-semibold text-white transition {{ $prod['disponible'] > 0 ? 'hover:opacity-90' : 'opacity-40 cursor-not-allowed' }}"
                                            style="background-color: var(--taller-primary);">
                                        + Agregar
                                    </button>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs col-span-full py-6 text-center" style="color: var(--taller-muted);">No hay productos activos registrados en el catálogo.</p>
                        @endforelse
                    </div>

                    <div class="pt-3 border-t space-y-2" style="border-color: var(--taller-border);">
                        <h3 class="text-xs font-bold uppercase tracking-wider" style="color: var(--taller-muted);">Servicio técnico / cargo manual rápido</h3>
                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2">
                            <input id="srvDescripcion" type="text" placeholder="Ej. Diagnóstico, limpieza interna, mano de obra..." class="taller-input px-3 py-1.5 text-xs sm:col-span-6">
                            <input id="srvPrecio" type="number" step="0.01" min="0.01" placeholder="Precio ($)" class="taller-input px-3 py-1.5 text-xs sm:col-span-3">
                            <button type="button" onclick="agregarServicioAlCarrito()" class="px-3 py-1.5 rounded-lg text-xs font-semibold text-white sm:col-span-3" style="background-color: var(--taller-surface); border: 1px solid var(--taller-accent);">
                                + Servicio
                            </button>
                        </div>
                    </div>
                </div>

                <div id="pestanaRecibir" class="hidden space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-sm font-bold">Equipos pendientes de recibir en mostrador (<span id="cntListaRecibir">{{ $cntPorRecibir }}</span>)</h2>
                            <p class="text-[11px]" style="color: var(--taller-muted);">Solicitudes reservadas que aún no ingresan físicamente al taller.</p>
                        </div>
                        <input id="buscarOrdenRecibir" type="text" placeholder="Buscar por # de orden, cliente o equipo..." class="taller-input px-3 py-1.5 text-xs w-full sm:w-64" oninput="filtrarOrdenesPestana('recibir')">
                    </div>

                    <div class="space-y-2.5" id="listaOrdenesRecibir">
                        @forelse($ordenesPendientesRecepcion as $ordPend)
                            @php
                                $folPend = (string) ($ordPend['folio'] ?? '');
                                $cliPend = (string) ($ordPend['cliente_nombre'] ?? 'Cliente');
                                $eqPend = (string) ($ordPend['equipo_nombre'] ?? ($ordPend['equipo'] ?? 'Equipo'));
                            @endphp
                            <form enctype="multipart/form-data" method="POST" action="{{ route('taller.computadoras.pos.ordenes.recibir', ['folio' => $folPend]) }}"
                                  class="orden-recibir-card taller-surface p-4 flex flex-col gap-3"
                                  data-buscar="{{ mb_strtolower($folPend . ' ' . $cliPend . ' ' . $eqPend . ' ' . ($ordPend['servicio'] ?? '')) }}">
                                @csrf
                                <input type="hidden" name="almacen_id" value="{{ $almacenSeleccionadoId }}">
                                <div class="space-y-1 min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono text-xs font-bold px-2 py-0.5 rounded bg-amber-500/20 text-amber-300">{{ $folPend }}</span>
                                        <span class="text-xs font-semibold truncate">{{ $eqPend }}</span>
                                    </div>
                                    <p class="text-[11px]" style="color: var(--taller-muted);">
                                        Cliente: <strong>{{ $cliPend }}</strong> · {{ $ordPend['servicio'] ?? 'General' }}
                                    </p>
                                </div>
                                <div class="flex flex-wrap sm:flex-nowrap items-center gap-2 shrink-0">
                                <div class="w-full space-y-2.5 text-[11px]">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <input type="text" name="notas_recepcion" placeholder="Notas físicas..." class="taller-input px-2.5 py-1.5 text-xs flex-1 min-w-[180px]">
                                        <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold text-white hover:opacity-90 shrink-0" style="background-color: var(--taller-primary);">
                                            Recibir a taller
                                        </button>
                                    </div>

                                    @php
                                        $rawTipoEq = strtolower((string) (($ordPend['tipo_equipo'] ?? '') . ' ' . ($ordPend['equipo'] ?? '')));
                                        $esEscritorioOrd = str_contains($rawTipoEq, 'escritorio') || str_contains($rawTipoEq, 'pc') || str_contains($rawTipoEq, 'cpu') || str_contains($rawTipoEq, 'gabinete');
                                    @endphp

                                    <div class="pt-2 border-t space-y-2" style="border-color: var(--taller-border);">
                                        <div class="font-bold">Checklist y evidencia fotográfica ({{ $esEscritorioOrd ? 'Escritorio' : 'Laptop' }})</div>

                                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-1.5" id="checklist-{{ $folPend }}">
                                            @if($esEscritorioOrd)
                                                <label class="flex items-center gap-1.5 px-2 py-1 rounded bg-white/5 cursor-pointer">
                                                    <input type="checkbox" name="checklist_recepcion[]" value="CPU / Gabinete" checked onchange="actualizarChecklistFotos('{{ $folPend }}')">
                                                    <span>CPU / Gabinete</span>
                                                </label>
                                                <label class="flex items-center gap-1.5 px-2 py-1 rounded bg-white/5 cursor-pointer">
                                                    <input type="checkbox" name="checklist_recepcion[]" value="Monitor" checked onchange="actualizarChecklistFotos('{{ $folPend }}')">
                                                    <span>Monitor</span>
                                                </label>
                                                <label class="flex items-center gap-1.5 px-2 py-1 rounded bg-white/5 cursor-pointer">
                                                    <input type="checkbox" name="checklist_recepcion[]" value="Teclado" onchange="actualizarChecklistFotos('{{ $folPend }}')">
                                                    <span>Teclado</span>
                                                </label>
                                                <label class="flex items-center gap-1.5 px-2 py-1 rounded bg-white/5 cursor-pointer">
                                                    <input type="checkbox" name="checklist_recepcion[]" value="Mouse" onchange="actualizarChecklistFotos('{{ $folPend }}')">
                                                    <span>Mouse</span>
                                                </label>
                                                <label class="flex items-center gap-1.5 px-2 py-1 rounded bg-white/5 cursor-pointer">
                                                    <input type="checkbox" name="checklist_recepcion[]" value="Cable corriente" onchange="actualizarChecklistFotos('{{ $folPend }}')">
                                                    <span>Cable corriente</span>
                                                </label>
                                                <label class="flex items-center gap-1.5 px-2 py-1 rounded bg-white/5 cursor-pointer">
                                                    <input type="checkbox" name="checklist_recepcion[]" value="Lectora CD/DVD" onchange="actualizarChecklistFotos('{{ $folPend }}')">
                                                    <span>Lectora CD/DVD</span>
                                                </label>
                                                <label class="flex items-center gap-1.5 px-2 py-1 rounded bg-white/5 cursor-pointer">
                                                    <input type="checkbox" name="checklist_recepcion[]" value="Cable video" onchange="actualizarChecklistFotos('{{ $folPend }}')">
                                                    <span>Cable video</span>
                                                </label>
                                            @else
                                                <label class="flex items-center gap-1.5 px-2 py-1 rounded bg-white/5 cursor-pointer">
                                                    <input type="checkbox" name="checklist_recepcion[]" value="Laptop / Tapas" checked onchange="actualizarChecklistFotos('{{ $folPend }}')">
                                                    <span>Laptop / Tapas</span>
                                                </label>
                                                <label class="flex items-center gap-1.5 px-2 py-1 rounded bg-white/5 cursor-pointer">
                                                    <input type="checkbox" name="checklist_recepcion[]" value="Cargador" onchange="actualizarChecklistFotos('{{ $folPend }}')">
                                                    <span>Cargador</span>
                                                </label>
                                                <label class="flex items-center gap-1.5 px-2 py-1 rounded bg-white/5 cursor-pointer">
                                                    <input type="checkbox" name="checklist_recepcion[]" value="Batería" checked onchange="actualizarChecklistFotos('{{ $folPend }}')">
                                                    <span>Batería</span>
                                                </label>
                                                <label class="flex items-center gap-1.5 px-2 py-1 rounded bg-white/5 cursor-pointer">
                                                    <input type="checkbox" name="checklist_recepcion[]" value="Funda / Mochila" onchange="actualizarChecklistFotos('{{ $folPend }}')">
                                                    <span>Funda / Mochila</span>
                                                </label>
                                            @endif
                                        </div>

                                        <p id="resumenChecklist-{{ $folPend }}" class="text-[11px] font-mono text-sky-300"></p>

                                        <div>
                                            <label class="block mb-1" style="color: var(--taller-muted);">Fotografías de ingreso del equipo (múltiples)</label>
                                            <input type="file" name="evidencias_fotos[]" id="inputFotos-{{ $folPend }}" accept="image/*" capture="environment" multiple onchange="actualizarContadorFotos('{{ $folPend }}')" class="block w-full text-xs cursor-pointer file:mr-3 file:px-3.5 file:py-1.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-sky-500 file:text-white hover:file:bg-sky-400 file:cursor-pointer">
                                        </div>
                                            <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                                                <span class="text-[10px]" style="color: var(--taller-muted);">La firma del cliente se recaba en físico sobre la hoja impresa (incluye fotos y checklist).</span>
                                                <button type="button" onclick="imprimirHojaRecepcionConFotos('{{ $folPend }}', @json($cliPend), @json($eqPend), @json($ordPend['serie'] ?? ''), @json($ordPend['falla'] ?? $ordPend['servicio'] ?? ''))" class="px-3 py-1 rounded-lg bg-sky-500/20 text-sky-300 font-semibold text-xs hover:bg-sky-500/30">
                                                    Imprimir hoja de recepción
                                                </button>
                                            </div>
                                            </div>
                                                <canvas id="firmaRecepcion-{{ $folPend }}" width="460" height="105" class="w-full max-w-md rounded border bg-slate-950 cursor-crosshair" style="border-color: var(--taller-border);"></canvas>
                                                <p class="text-[10px]" style="color: var(--taller-muted);">Al firmar, el cliente declara conformidad con los accesorios marcados y estado físico reportado al ingresar.</p>
                                            </div>
                                    </div>
                                </div>
                            </form>
                        @empty
                            <p class="text-xs py-6 text-center" style="color: var(--taller-muted);">No hay equipos pendientes de recibir en mostrador.</p>
                        @endforelse
                    </div>
                </div>

                <div id="pestanaEntregar" class="hidden space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-sm font-bold">Equipos listos para cobrar y entregar (<span id="cntListaEntregar">{{ $cntPorEntregar }}</span>)</h2>
                            <p class="text-[11px]" style="color: var(--taller-muted);">Órdenes terminadas en taller listas para cobrar en caja y cerrar como entregadas.</p>
                        </div>
                        <input id="buscarOrdenEntregar" type="text" placeholder="Buscar por # de orden, cliente o equipo..." class="taller-input px-3 py-1.5 text-xs w-full sm:w-64" oninput="filtrarOrdenesPestana('entregar')">
                    </div>

                    <div class="space-y-2.5" id="listaOrdenesEntregar">
                        @forelse($ordenesListasParaEntrega as $ordLista)
                            @php
                                $folLista = (string) ($ordLista['folio'] ?? '');
                                $cliLista = (string) ($ordLista['cliente_nombre'] ?? 'Cliente');
                                $eqLista = (string) ($ordLista['equipo_nombre'] ?? ($ordLista['equipo'] ?? 'Equipo'));
                                $montoLista = (float) ($ordLista['costo_final'] ?? ($ordLista['costo_estimado'] ?? 0));
                            @endphp
                            <div class="orden-entregar-card taller-surface p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
                                 data-buscar="{{ mb_strtolower($folLista . ' ' . $cliLista . ' ' . $eqLista . ' ' . ($ordLista['servicio'] ?? '')) }}">
                                <div class="space-y-1 min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono text-xs font-bold px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-300">{{ $folLista }}</span>
                                        <span class="text-xs font-semibold truncate">{{ $eqLista }}</span>
                                    </div>
                                    <p class="text-[11px]" style="color: var(--taller-muted);">
                                        Cliente: <strong>{{ $cliLista }}</strong> · {{ $ordLista['servicio'] ?? 'Reparación' }}
                                    </p>
                                </div>
                                <div class="flex items-center gap-3 shrink-0">
                                    <span class="font-mono text-sm font-bold" style="color: var(--taller-accent);">${{ number_format($montoLista, 2) }}</span>
                                    @php
    $desgloseLista = [];
    $catalogoPosLista = is_array($productos ?? null) ? $productos : (is_object($productos ?? null) ? $productos->all() : []);
    $buscarProdId = function (string $nombreArt) use ($catalogoPosLista): ?int {
        $nBus = mb_strtolower(trim(preg_replace('/\s+x\d+$/i', '', $nombreArt) ?: $nombreArt));
        if ($nBus === '') {
            return null;
        }
        foreach ($catalogoPosLista as $pItem) {
            $pNom = mb_strtolower(trim((string) (is_array($pItem) ? ($pItem['nombre'] ?? '') : ($pItem->nombre ?? ''))));
            if ($pNom !== '' && ($pNom === $nBus || str_contains($pNom, $nBus) || str_contains($nBus, $pNom))) {
                $pid = (int) (is_array($pItem) ? ($pItem['id'] ?? 0) : ($pItem->id ?? 0));
                if ($pid > 0) {
                    return $pid;
                }
            }
        }
        return null;
    };

    $resumenTexto = (string) ($ordLista['cotizacion_resumen'] ?? '');
    $aceptadosDesdeResumen = [];
    if ($resumenTexto !== '' && preg_match('/Aceptados:\s*([^|]+)/u', $resumenTexto, $mAcc)) {
        $parteAcc = trim($mAcc[1]);
        $partes = preg_split('/,\s*(?![^()]*\))/', $parteAcc) ?: [];
        foreach ($partes as $pStr) {
            $pStr = trim($pStr);
            if ($pStr === '') {
                continue;
            }
            $precioExtraido = null;
            $nombreLimpio = $pStr;
            // Extraer último ($monto) al final de la cadena (incluso si hay dos paréntesis seguidos)
            while (preg_match('/^(.*?)\s*\(\$([0-9,\.]+)\)\s*$/u', $nombreLimpio, $mP)) {
                if ($precioExtraido === null) {
                    $precioExtraido = (float) str_replace(',', '', $mP[2]);
                }
                $nombreLimpio = trim($mP[1]);
            }
            $cantExtraida = 1;
            if (preg_match('/\bx(\d+)\b/i', $nombreLimpio, $mC)) {
                $cantExtraida = max(1, (int) $mC[1]);
            }
            $aceptadosDesdeResumen[] = [
                'nombre' => $nombreLimpio,
                'cantidad' => $cantExtraida,
                'precio' => $precioExtraido,
            ];
        }
    }

    $tieneReparacionOArticulo = false;
    foreach ($aceptadosDesdeResumen as $accItem) {
        $nLow = mb_strtolower($accItem['nombre']);
        $esDiag = str_contains($nLow, 'diagnóstico') || str_contains($nLow, 'diagnostico') || str_starts_with($nLow, 'servicio técnico sugerido') || str_starts_with($nLow, 'servicio tecnico sugerido');
        if (! $esDiag) {
            $tieneReparacionOArticulo = true;
            break;
        }
    }

    if (count($aceptadosDesdeResumen) > 0) {
        foreach ($aceptadosDesdeResumen as $accItem) {
            $nLow = mb_strtolower($accItem['nombre']);
            $esDiag = str_contains($nLow, 'diagnóstico') || str_contains($nLow, 'diagnostico');
            if ($esDiag && ($tieneReparacionOArticulo || $montoLista > 0)) {
                continue;
            }
            $nomMostrar = $accItem['nombre'];
            if (str_starts_with($nLow, 'servicio técnico sugerido') || str_starts_with($nLow, 'servicio tecnico sugerido')) {
                $srvSugeridoReal = trim((string) ($ordLista['servicios_sugeridos'][0] ?? ''));
                if ($srvSugeridoReal !== '' && stripos($srvSugeridoReal, 'diagnóstico') === false && stripos($srvSugeridoReal, 'diagnostico') === false) {
                    $nomMostrar = $srvSugeridoReal;
                } else {
                    $nomMostrar = 'Servicio de reparación / actualización';
                }
            }
            $pid = $buscarProdId($nomMostrar);
            $cant = max(1, (int) $accItem['cantidad']);
            $preUnit = $accItem['precio'] !== null ? round((float) $accItem['precio'] / $cant, 2) : round((float) $montoLista, 2);
            $desgloseLista[] = [
                'tipo' => $pid ? 'producto' : 'servicio',
                'producto_id' => $pid,
                'nombre' => $nomMostrar . ' (' . $folLista . ')',
                'cantidad' => $cant,
                'precio' => $preUnit,
            ];
        }
    }

    if (count($desgloseLista) === 0 && $montoLista > 0) {
        $srvBaseNom = trim((string) ($ordLista['servicio'] ?? ''));
        $esDiagBase = stripos($srvBaseNom, 'diagnóstico') !== false || stripos($srvBaseNom, 'diagnostico') !== false;
        $nomFinal = (! $esDiagBase && $srvBaseNom !== '')
            ? $srvBaseNom
            : 'Servicio de reparación / actualización';
        $desgloseLista[] = [
            'tipo' => 'servicio',
            'producto_id' => null,
            'nombre' => $nomFinal . ' (' . $folLista . ')',
            'cantidad' => 1,
            'precio' => round((float) $montoLista, 2),
        ];
    }
@endphp
                                            <button type="button" onclick='cargarOrdenListaAlTicket(@json($folLista), @json($cliLista), @json($eqLista), {{ $montoLista }}, @json($desgloseLista))''
                                            class="px-3 py-1.5 rounded-lg text-xs font-semibold text-white hover:opacity-90"
                                            style="background-color: var(--taller-primary);">
                                        Cobrar y entregar
                                    </button>
                                    <button type="button" onclick="abrirHojaConformidadPos('{{ $folLista }}')" class="px-3 py-1.5 rounded-lg bg-amber-500/20 text-amber-300 text-xs font-semibold hover:bg-amber-500/30">Hoja de conformidad</button>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs py-6 text-center" style="color: var(--taller-muted);">No hay equipos listos para entrega pendientes de cobro.</p>
                        @endforelse
                    </div>
                </div>
            </section>

            <section class="xl:col-span-5 taller-card p-4 space-y-3.5">
                <form id="formCobroPos" method="POST" action="{{ route('taller.computadoras.pos.store') }}" class="space-y-3.5">
                    @csrf
                    <input type="hidden" name="almacen_id" id="posAlmacenId" value="{{ $almacenSeleccionadoId }}">
                    <input type="hidden" name="items_json" id="posItemsJson" value="[]">

                    <div class="flex items-center justify-between border-b pb-2.5" style="border-color: var(--taller-border);">
                        <h2 class="text-sm font-bold">Ticket / Carrito</h2>
                        <button type="button" onclick="limpiarCarritoPos()" class="text-xs text-rose-400 hover:underline">Limpiar</button>
                    </div>

                    <div id="listaCarritoPos" class="space-y-2 text-xs">
                        <p id="carritoVacioMsg" class="py-4 text-center" style="color: var(--taller-muted);">El carrito está vacío. Selecciona un producto, servicio u orden.</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-2 border-t text-xs" style="border-color: var(--taller-border);">
                        <div>
                            <label class="block mb-1" style="color: var(--taller-muted);">Cliente</label>
                            <input type="text" name="cliente_nombre" id="posClienteNombreInput" oninput="evaluarSaldoFavorClientePos()" onchange="evaluarSaldoFavorClientePos()" value="{{ old('cliente_nombre', 'Cliente Mostrador') }}" class="taller-input w-full px-2.5 py-1.5">
<div id="posAvisoSaldoFavor" class="hidden mt-1.5 rounded-lg px-2.5 py-2 text-[11px] border border-emerald-500/40 bg-emerald-500/10 text-emerald-200">
    <div><strong>Saldo a favor / Nota de crédito disponible:</strong> <span id="posSaldoFavorMonto" class="font-mono font-bold">$0.00</span></div>
    <label class="mt-1 inline-flex items-center gap-1.5 cursor-pointer">
        <input type="checkbox" name="aplicar_credito_tienda" id="posAplicarCreditoCheck" value="1" onchange="recalcularTotalesPos()">
        <span>Aplicar saldo a favor de la tienda a este cobro</span>
    </label>
</div>
<script>
const saldosClientesPosMapa = @json($saldosClientesPos ?? []);
function obtenerSaldoClientePosActual() {
    const cli = (document.getElementById('posClienteNombreInput')?.value || '').trim().toLowerCase();
    if (!cli || cli === 'cliente mostrador') return 0;
    if (saldosClientesPosMapa[cli]) return parseFloat(saldosClientesPosMapa[cli]) || 0;
    for (const [k, v] of Object.entries(saldosClientesPosMapa)) {
        if (k.includes(cli) || cli.includes(k)) return parseFloat(v) || 0;
    }
    return 0;
}
function evaluarSaldoFavorClientePos() {
    const saldo = obtenerSaldoClientePosActual();
    const box = document.getElementById('posAvisoSaldoFavor');
    const lbl = document.getElementById('posSaldoFavorMonto');
    const chk = document.getElementById('posAplicarCreditoCheck');
    if (!box || !lbl) return;
    if (saldo > 0) {
        lbl.textContent = '$' + saldo.toFixed(2);
        box.classList.remove('hidden');
    } else {
        box.classList.add('hidden');
        if (chk) chk.checked = false;
    }
}
document.addEventListener('DOMContentLoaded', evaluarSaldoFavorClientePos);
</script>
                        </div>
                        <div>
                            <label class="block mb-1" style="color: var(--taller-muted);">Teléfono (opcional)</label>
                            <input type="text" name="cliente_telefono" value="{{ old('cliente_telefono') }}" placeholder="Ej. 6621234567" class="taller-input w-full px-2.5 py-1.5">
                        </div>
                        <div>
                            <label class="block mb-1" style="color: var(--taller-muted);">Orden vinculada (opcional)</label>
                            <select name="orden_folio" class="taller-input w-full px-2.5 py-1.5">
                                <option value="">— Ninguna —</option>
                                @foreach($ordenesDisponibles as $ord)
                                    @php $fol = $ord['folio'] ?? ''; @endphp
                                    @if($fol !== '')
                                        <option value="{{ $fol }}">{{ $fol }} — {{ $ord['cliente_nombre'] ?? '' }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block mb-1" style="color: var(--taller-muted);">Descuento ($)</label>
                            <input type="number" step="0.01" min="0" name="descuento" id="posDescuento" value="0" oninput="recalcularTotalesPos()" class="taller-input w-full px-2.5 py-1.5 font-mono">
                        </div>
                    </div>

                    {{-- Selector de método con reglas estrictas de máximo 2 partes --}}
                    <div class="taller-surface p-3 space-y-2.5 text-xs">
                        <div>
                            <label class="block mb-1 font-bold text-zinc-200">Método de pago (SAT / CFDI)</label>
                            <select name="modo_pago" id="posModoPago" onchange="cambiarModoPagoPos()" class="taller-input w-full px-2.5 py-1.5">
                                <option value="efectivo">Efectivo (01)</option>
                                <option value="tarjeta_debito">Tarjeta de débito (28)</option>
                                <option value="tarjeta_credito">Tarjeta de crédito (04)</option>
                                <option value="transferencia">Transferencia (03)</option>
                                <option value="mixto_efectivo">Mixto: Efectivo + Débito / Crédito / Transferencia</option>
                                <option value="mixto_digital">Mixto: 2 Tarjetas y/o Transferencia (máx. 2)</option>
                            </select>
                        </div>

                        {{-- Fila 1 de pago --}}
                        <div id="bloquePago1" class="p-2.5 rounded-lg border space-y-1.5" style="border-color: var(--taller-border); background-color: var(--taller-card);">
                            <div class="flex items-center gap-2">
                                <span id="etiquetaPago1Fijo" class="text-[11px] font-semibold px-2 py-1 rounded bg-white/10 shrink-0">Efectivo (01)</span>
                                <select name="pago_1_metodo" id="pago1Metodo" onchange="recalcularTotalesPos()" class="hidden taller-input px-2 py-1 text-xs flex-1">
                                    <option value="tarjeta_debito">Tarjeta de débito (28)</option>
                                    <option value="tarjeta_credito">Tarjeta de crédito (04)</option>
                                    <option value="transferencia">Transferencia (03)</option>
                                </select>
                                <input type="number" step="0.01" min="0" name="pago_1_monto" id="pago1Monto" value="0" oninput="recalcularTotalesPos()" class="taller-input px-2 py-1 text-xs w-28 text-right font-mono ml-auto">
                            </div>
                            <input type="text" name="pago_1_ref" id="pago1Ref" placeholder="Ref / últimos 4 dígitos (opc.)" class="hidden taller-input w-full px-2 py-1 text-[11px] font-mono">
                        </div>

                        {{-- Fila 2 de pago (solo en modos mixtos, máximo 2 partes en total) --}}
                        <div id="bloquePago2" class="hidden p-2.5 rounded-lg border space-y-1.5" style="border-color: var(--taller-border); background-color: var(--taller-card);">
                            <div class="flex items-center gap-2">
                                <select name="pago_2_metodo" id="pago2Metodo" onchange="recalcularTotalesPos()" class="taller-input px-2 py-1 text-xs flex-1">
                                    <option value="tarjeta_debito">Tarjeta de débito (28)</option>
                                    <option value="tarjeta_credito">Tarjeta de crédito (04)</option>
                                    <option value="transferencia">Transferencia (03)</option>
                                </select>
                                <input type="number" step="0.01" min="0" name="pago_2_monto" id="pago2Monto" value="0" oninput="recalcularTotalesPos()" class="taller-input px-2 py-1 text-xs w-28 text-right font-mono">
                            </div>
                            <input type="text" name="pago_2_ref" id="pago2Ref" placeholder="Ref / últimos 4 dígitos (opc.)" class="taller-input w-full px-2 py-1 text-[11px] font-mono">
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 pt-1 text-[11px]">
                            <span style="color: var(--taller-muted);">Cubierto: <strong id="posCubiertoTxt" class="font-mono text-zinc-200">$0.00</strong></span>
                            <span id="posRestanteBadge" class="font-mono font-semibold text-amber-300">Falta: $0.00</span>
                        </div>
                    </div>

                    <div class="taller-surface p-3 space-y-2.5 text-xs">
                        <label class="inline-flex items-center gap-2 cursor-pointer select-none font-semibold">
                            <input type="checkbox" name="requiere_factura" id="chkRequiereFactura" value="1" onchange="togglePanelFacturacionPos()" class="rounded border-zinc-600 bg-zinc-900 text-cyan-500">
                            <span>Cliente requiere factura (CFDI)</span>
                        </label>

                        <div id="panelDatosFiscalesPos" class="hidden grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1">
                            <div>
                                <label class="block mb-1 text-[11px]" style="color: var(--taller-muted);">RFC *</label>
                                <input type="text" name="fiscal_rfc" placeholder="XAXX010101000" maxlength="13" class="taller-input w-full px-2.5 py-1.5 uppercase font-mono">
                            </div>
                            <div>
                                <label class="block mb-1 text-[11px]" style="color: var(--taller-muted);">Código Postal *</label>
                                <input type="text" name="fiscal_cp" placeholder="83000" maxlength="5" class="taller-input w-full px-2.5 py-1.5 font-mono">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block mb-1 text-[11px]" style="color: var(--taller-muted);">Razón Social / Nombre Fiscal *</label>
                                <input type="text" name="fiscal_razon_social" placeholder="Nombre o razón social sin régimen societario" class="taller-input w-full px-2.5 py-1.5">
                            </div>
                            <div>
                                <label class="block mb-1 text-[11px]" style="color: var(--taller-muted);">Régimen Fiscal *</label>
                                                                <select name="fiscal_regimen" class="taller-input w-full px-2 py-1.5">
                                    <option value="601 - General de Ley Personas Morales">601 - General de Ley Personas Morales</option>
                                    <option value="603 - Personas Morales con Fines no Lucrativos">603 - Personas Morales con Fines no Lucrativos</option>
                                    <option value="605 - Sueldos y Salarios">605 - Sueldos y Salarios e Ingresos Asimilados</option>
                                    <option value="606 - Arrendamiento">606 - Arrendamiento</option>
                                    <option value="607 - Enajenación o Adquisición de Bienes">607 - Enajenación o Adquisición de Bienes</option>
                                    <option value="608 - Demás ingresos">608 - Demás ingresos</option>
                                    <option value="610 - Residentes en el Extranjero">610 - Residentes en el Extranjero sin Estab. Perm.</option>
                                    <option value="611 - Ingresos por Dividendos">611 - Ingresos por Dividendos</option>
                                    <option value="612 - Personas Físicas con Actividades Empresariales">612 - Act. Empresariales y Profesionales</option>
                                    <option value="614 - Ingresos por intereses">614 - Ingresos por intereses</option>
                                    <option value="615 - Obtención de premios">615 - Ingresos por obtención de premios</option>
                                    <option value="616 - Sin obligaciones fiscales">616 - Sin obligaciones fiscales</option>
                                    <option value="620 - Sociedades Cooperativas de Producción">620 - Sociedades Cooperativas de Producción</option>
                                    <option value="621 - Incorporación Fiscal">621 - Incorporación Fiscal</option>
                                    <option value="622 - Actividades Agrícolas, Ganaderas, Silvícolas y Pesqueras">622 - Actividades Agrícolas, Ganaderas, Silvícolas y Pesqueras</option>
                                    <option value="623 - Opcional para Grupos de Sociedades">623 - Opcional para Grupos de Sociedades</option>
                                    <option value="624 - Coordinados">624 - Coordinados</option>
                                    <option value="625 - Plataformas Tecnológicas">625 - Plataformas Tecnológicas</option>
                                    <option value="626 - Régimen Simplificado de Confianza">626 - RESICO</option>
                                </select>
                            </div>
                            <div>
                                <label class="block mb-1 text-[11px]" style="color: var(--taller-muted);">Uso de CFDI *</label>
                                                                <select name="fiscal_uso_cfdi" class="taller-input w-full px-2 py-1.5">
                                    <option value="G01 - Adquisición de mercancías">G01 - Adquisición de mercancías</option>
                                    <option value="G02 - Devoluciones, descuentos o bonificaciones">G02 - Devoluciones, descuentos o bonificaciones</option>
                                    <option value="G03 - Gastos en general" selected>G03 - Gastos en general</option>
                                    <option value="I01 - Construcciones">I01 - Construcciones</option>
                                    <option value="I02 - Mobiliario y equipo de inversión">I02 - Mobiliario y equipo de inversión</option>
                                    <option value="I03 - Equipo de transporte">I03 - Equipo de transporte</option>
                                    <option value="I04 - Equipo de cómputo y accesorios">I04 - Equipo de cómputo y accesorios</option>
                                    <option value="I05 - Dados, troqueles, moldes, matrices y herramental">I05 - Dados, troqueles, moldes, matrices y herramental</option>
                                    <option value="I06 - Comunicaciones telefónicas">I06 - Comunicaciones telefónicas</option>
                                    <option value="I07 - Comunicaciones satelitales">I07 - Comunicaciones satelitales</option>
                                    <option value="I08 - Otra maquinaria y equipo">I08 - Otra maquinaria y equipo</option>
                                    <option value="D01 - Honorarios médicos, dentales y gastos hospitalarios">D01 - Honorarios médicos, dentales y gastos hospitalarios</option>
                                    <option value="D02 - Gastos médicos por incapacidad o discapacidad">D02 - Gastos médicos por incapacidad o discapacidad</option>
                                    <option value="D03 - Gastos funerales">D03 - Gastos funerales</option>
                                    <option value="D04 - Donativos">D04 - Donativos</option>
                                    <option value="D05 - Intereses reales por créditos hipotecarios">D05 - Intereses reales por créditos hipotecarios</option>
                                    <option value="D06 - Aportaciones complementarias de retiro / SAR">D06 - Aportaciones complementarias de retiro / SAR</option>
                                    <option value="D07 - Primas por seguros de gastos médicos">D07 - Primas por seguros de gastos médicos</option>
                                    <option value="D08 - Gastos de transportación escolar obligatoria">D08 - Gastos de transportación escolar obligatoria</option>
                                    <option value="D09 - Depósitos en cuentas para el ahorro / pensiones">D09 - Depósitos en cuentas para el ahorro / pensiones</option>
                                    <option value="D10 - Pagos por servicios educativos">D10 - Pagos por servicios educativos</option>
                                    <option value="S01 - Sin efectos fiscales">S01 - Sin efectos fiscales</option>
                                    <option value="CP01 - Pagos">CP01 - Pagos</option>
                                    <option value="CN01 - Nómina">CN01 - Nómina</option>
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block mb-1 text-[11px]" style="color: var(--taller-muted);">Correo para envío de CFDI (opcional)</label>
                                <input type="email" name="fiscal_correo" placeholder="facturacion@cliente.com" class="taller-input w-full px-2.5 py-1.5">
                            </div>
                        </div>
                    </div>

                    <div class="taller-surface p-3 space-y-1 text-xs">
                        <div class="flex justify-between">
                            <span style="color: var(--taller-muted);">Subtotal:</span>
                            <span id="posSubtotalTxt" class="font-mono">$0.00</span>
                        </div>
                        <div class="flex justify-between">
                            <span style="color: var(--taller-muted);">Descuento:</span>
                            <span id="posDescuentoTxt" class="font-mono">-$0.00</span>
                        </div>
                        <div class="flex justify-between text-sm font-bold pt-1 border-t" style="border-color: var(--taller-border);">
                            <span>Total a cobrar:</span>
                            <span id="posTotalTxt" class="font-mono" style="color: var(--taller-accent);">$0.00</span>
                        </div>
                        <div id="posFilaCambio" class="flex justify-between text-xs font-semibold text-emerald-400">
                            <span>Cambio (efectivo):</span>
                            <span id="posCambioTxt" class="font-mono">$0.00</span>
                        </div>
                    </div>

                    <button type="submit" id="btnCobrarPos" class="w-full py-2.5 rounded-lg text-xs font-bold text-white transition hover:opacity-95" style="background-color: var(--taller-primary);">
                        Cobrar y Registrar Venta
                    </button>
                </form>
            </section>
        </div>

        <section class="taller-card p-4 space-y-2.5 no-print">
            <h2 class="text-sm font-bold">Tickets Recientes del Mostrador</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead>
                        <tr class="border-b" style="border-color: var(--taller-border); color: var(--taller-muted);">
                            <th class="py-1.5 pr-3">Folio</th>
                            <th class="py-1.5 px-3">Fecha</th>
                            <th class="py-1.5 px-3">Cliente</th>
                            <th class="py-1.5 px-3">Sucursal / Almacén</th>
                            <th class="py-1.5 px-3">Pago</th>
                            <th class="py-1.5 px-3 text-right">Total</th>
                            <th class="py-1.5 pl-3 text-right">Ticket</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($ventasRecientes as $v)
                            <tr class="border-b" style="border-color: var(--taller-border);">
                                <td class="py-1.5 pr-3 font-mono font-semibold">{{ $v->folio }}</td>
                                <td class="py-1.5 px-3" style="color: var(--taller-muted);">{{ $v->vendido_at }}</td>
                                <td class="py-1.5 px-3">
                                    {{ $v->cliente_nombre }}
                                    @if($v->orden_folio)
                                        <span class="ml-1 text-[10px] px-1.5 py-0.5 rounded bg-white/10 font-mono">{{ $v->orden_folio }}</span>
                                    @endif
                                </td>
                                <td class="py-1.5 px-3">{{ $v->sucursal_nombre ?? 'Matriz' }} · {{ $v->almacen_nombre }}</td>
                                <td class="py-1.5 px-3 uppercase">{{ $v->metodo_pago }}</td>
                                <td class="py-1.5 px-3 text-right font-mono font-bold" style="color: var(--taller-accent);">${{ number_format((float)$v->total, 2) }}</td>
                                <td class="py-1.5 pl-3 text-right">
                                    <a href="{{ route('taller.computadoras.pos', ['almacen_id' => $almacenSeleccionadoId, 'ticket' => $v->id]) }}" class="px-2.5 py-1 rounded taller-surface hover:opacity-90">
                                        Ver ticket
                                    </a>
<form method="POST" action="{{ route('taller.computadoras.pos.ventas.asignar.turno', ['ventaId' => $v->id]) }}" class="inline">
    @csrf
    <input type="hidden" name="almacen_id" value="{{ $almacenSeleccionadoId ?? ($almacenId ?? '') }}">
    <button type="submit" class="px-2 py-1 rounded text-[11px] font-medium border border-cyan-500/40 text-cyan-300 hover:bg-cyan-500/10">
        Pasar a turno
    </button>
</form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-4 text-center" style="color: var(--taller-muted);">Aún no hay ventas registradas en el POS.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>

<script>
let carritoPos = [];

function cambiarPestanaMostrador(pestana) {
    const mapa = {
        productos: { panel: 'pestanaProductos', btn: 'tabBtnProductos' },
        recibir: { panel: 'pestanaRecibir', btn: 'tabBtnRecibir' },
        entregar: { panel: 'pestanaEntregar', btn: 'tabBtnEntregar' },
    };

    Object.entries(mapa).forEach(([key, cfg]) => {
        const panelEl = document.getElementById(cfg.panel);
        const btnEl = document.getElementById(cfg.btn);
        const activa = key === pestana;
        if (panelEl) panelEl.classList.toggle('hidden', !activa);
        if (btnEl) {
            if (activa) {
                btnEl.style.backgroundColor = 'var(--taller-primary)';
                btnEl.classList.remove('taller-surface', 'text-zinc-300');
                btnEl.classList.add('text-white');
            } else {
                btnEl.style.backgroundColor = '';
                btnEl.classList.add('taller-surface', 'text-zinc-300');
            }
        }
    });
}

function filtrarProductosPos() {
    const q = (document.getElementById('buscadorPos')?.value || '').trim().toLowerCase();
    document.querySelectorAll('.pos-item-card').forEach(card => {
        const txt = card.getAttribute('data-buscar') || '';
        card.style.display = (!q || txt.includes(q)) ? '' : 'none';
    });
}

function filtrarOrdenesPestana(tipo) {
    const inputId = tipo === 'recibir' ? 'buscarOrdenRecibir' : 'buscarOrdenEntregar';
    const cardClass = tipo === 'recibir' ? '.orden-recibir-card' : '.orden-entregar-card';
    const cntId = tipo === 'recibir' ? 'cntListaRecibir' : 'cntListaEntregar';

    const q = (document.getElementById(inputId)?.value || '').trim().toLowerCase();
    let visibles = 0;

    document.querySelectorAll(cardClass).forEach(card => {
        const txt = card.getAttribute('data-buscar') || '';
        const coincide = !q || txt.includes(q);
        card.style.display = coincide ? '' : 'none';
        if (coincide) visibles++;
    });

    const cntEl = document.getElementById(cntId);
    if (cntEl) cntEl.textContent = String(visibles);
}

function togglePanelFacturacionPos() {
    const chk = document.getElementById('chkRequiereFactura');
    const panel = document.getElementById('panelDatosFiscalesPos');
    if (panel) panel.classList.toggle('hidden', !chk?.checked);
}

function cambiarModoPagoPos() {
    const modo = document.getElementById('posModoPago')?.value || 'efectivo';
    const total = obtenerTotalActualPos();

    const lblFijo = document.getElementById('etiquetaPago1Fijo');
    const sel1 = document.getElementById('pago1Metodo');
    const m1El = document.getElementById('pago1Monto');
    const ref1El = document.getElementById('pago1Ref');

    const blk2 = document.getElementById('bloquePago2');
    const m2El = document.getElementById('pago2Monto');
    const ref2El = document.getElementById('pago2Ref');

    const etiquetasSimples = {
        efectivo: 'Efectivo (01)',
        tarjeta_debito: 'Tarjeta de débito (28)',
        tarjeta_credito: 'Tarjeta de crédito (04)',
        transferencia: 'Transferencia (03)',
    };

    if (modo === 'mixto_efectivo') {
        if (lblFijo) {
            lblFijo.textContent = 'Efectivo (01)';
            lblFijo.classList.remove('hidden');
        }
        if (sel1) sel1.classList.add('hidden');
        if (ref1El) ref1El.classList.add('hidden');
        if (blk2) blk2.classList.remove('hidden');
        if (ref2El) ref2El.classList.remove('hidden');
        if (m1El && parseFloat(m1El.value || '0') === 0 && total > 0) {
            m1El.value = (total / 2).toFixed(2);
            if (m2El) m2El.value = (total - parseFloat(m1El.value)).toFixed(2);
        }
    } else if (modo === 'mixto_digital') {
        if (lblFijo) lblFijo.classList.add('hidden');
        if (sel1) sel1.classList.remove('hidden');
        if (ref1El) ref1El.classList.remove('hidden');
        if (blk2) blk2.classList.remove('hidden');
        if (ref2El) ref2El.classList.remove('hidden');
        if (m1El && parseFloat(m1El.value || '0') === 0 && total > 0) {
            m1El.value = (total / 2).toFixed(2);
            if (m2El) m2El.value = (total - parseFloat(m1El.value)).toFixed(2);
        }
    } else {
        if (lblFijo) {
            lblFijo.textContent = etiquetasSimples[modo] || 'Efectivo (01)';
            lblFijo.classList.remove('hidden');
        }
        if (sel1) sel1.classList.add('hidden');
        if (ref1El) ref1El.classList.toggle('hidden', modo === 'efectivo');
        if (blk2) blk2.classList.add('hidden');
        if (m1El) m1El.value = total.toFixed(2);
        if (m2El) m2El.value = '0';
    }

    recalcularTotalesPos();
}

function agregarProductoAlCarrito(prod) {
    if (!prod || prod.disponible <= 0) return;
    const idx = carritoPos.findIndex(i => i.tipo === 'producto' && Number(i.producto_id) === Number(prod.id));
    if (idx >= 0) {
        const nuevaCant = Number((carritoPos[idx].cantidad + 1).toFixed(4));
        if (nuevaCant > Number(prod.disponible)) {
            alert('No hay más existencia disponible de este producto en el almacén.');
            return;
        }
        carritoPos[idx].cantidad = nuevaCant;
    } else {
        carritoPos.push({
            tipo: 'producto',
            producto_id: Number(prod.id),
            nombre: prod.nombre,
            precio: Number(prod.precio_venta || 0),
            cantidad: 1,
            max_stock: Number(prod.disponible),
        });
    }
    renderCarritoPos();
    if (typeof evaluarDescuentoAutomaticoPos === 'function') evaluarDescuentoAutomaticoPos();
}

function agregarServicioAlCarrito() {
    const descEl = document.getElementById('srvDescripcion');
    const precEl = document.getElementById('srvPrecio');
    const desc = (descEl?.value || '').trim();
    const precio = parseFloat(precEl?.value || '0');
    if (!desc || isNaN(precio) || precio <= 0) {
        alert('Ingresa la descripción y un precio mayor a cero para el servicio.');
        return;
    }
    carritoPos.push({
        tipo: 'servicio',
        producto_id: null,
        nombre: desc,
        precio: Number(precio.toFixed(2)),
        cantidad: 1,
        max_stock: null,
    });
    descEl.value = '';
    precEl.value = '';
    renderCarritoPos();
    if (typeof evaluarDescuentoAutomaticoPos === 'function') evaluarDescuentoAutomaticoPos();
}

function cargarOrdenListaAlTicket(folio, cliente, equipo, monto, desglose = []) {
    const inpDescReset = document.querySelector('input[name="descuento"], #posDescuento');
    if (inpDescReset) delete inpDescReset.dataset.editadoManual;
    carritoPos = [];
    const inpClientePos = document.querySelector('input[name="cliente_nombre"], input[name="cliente"], #posClienteNombre');
    if (inpClientePos && cliente) { inpClientePos.value = cliente; }

    let listaConceptos = Array.isArray(desglose) && desglose.length > 0
        ? desglose.map(c => ({ ...c }))
        : [{
            tipo: 'servicio',
            producto_id: null,
            nombre: 'Servicio de reparación / actualización (' + folio + ')',
            cantidad: 1,
            precio: Number(monto || 0)
        }];

    const hayNoDiag = listaConceptos.some(c => {
        const n = String(c.nombre || '').toLowerCase();
        return !n.includes('diagnóstico') && !n.includes('diagnostico');
    });
    if (hayNoDiag) {
        listaConceptos = listaConceptos.filter(c => {
            const n = String(c.nombre || '').toLowerCase();
            return !n.includes('diagnóstico') && !n.includes('diagnostico');
        });
    }

    listaConceptos.forEach(c => {
        const cant = Math.max(1, Number(c.cantidad || 1));
        const pre = Number(c.precio || 0);
        carritoPos.push({
            tipo: c.tipo === 'producto' && c.producto_id ? 'producto' : 'servicio',
            producto_id: c.producto_id || null,
            nombre: c.nombre || ('Concepto ' + folio),
            cantidad: cant,
            precio: Number(pre.toFixed(2)),
            orden_folio: folio
        });
    });

    if (cliente) {
        const inpCli = document.querySelector('input[name="cliente_nombre"], #posClienteNombre');
        if (inpCli && !inpCli.value.trim()) {
            inpCli.value = cliente;
        }
    }

    const selOrden = document.querySelector('select[name="orden_folio"], #posOrdenFolio');
    if (selOrden) {
        const opt = Array.from(selOrden.options).find(o => o.value === folio);
        if (opt) selOrden.value = folio;
    }

    renderCarritoPos();
    if (typeof evaluarDescuentoAutomaticoPos === 'function') evaluarDescuentoAutomaticoPos();
}

function cambiarCantidadCarrito(index, delta) {
    const item = carritoPos[index];
    if (!item) return;
    const next = Number((item.cantidad + delta).toFixed(4));
    if (next <= 0) {
        carritoPos.splice(index, 1);
    } else if (item.max_stock !== null && next > item.max_stock) {
        alert('Cantidad supera el stock disponible (' + item.max_stock + ').');
        return;
    } else {
        item.cantidad = next;
    }
    renderCarritoPos();
    if (typeof evaluarDescuentoAutomaticoPos === 'function') evaluarDescuentoAutomaticoPos();
}

function eliminarItemCarrito(index) {
    carritoPos.splice(index, 1);
    renderCarritoPos();
    if (typeof evaluarDescuentoAutomaticoPos === 'function') evaluarDescuentoAutomaticoPos();
}

function limpiarCarritoPos() {
    carritoPos = [];
    renderCarritoPos();
    if (typeof evaluarDescuentoAutomaticoPos === 'function') evaluarDescuentoAutomaticoPos();
}

function renderCarritoPos() {
    const cont = document.getElementById('listaCarritoPos');
    const inputJson = document.getElementById('posItemsJson');
    if (!cont || !inputJson) return;

    inputJson.value = JSON.stringify(carritoPos);

    if (carritoPos.length === 0) {
        cont.innerHTML = '<p class="py-4 text-center" style="color: var(--taller-muted);">El carrito está vacío. Selecciona un producto, servicio u orden.</p>';
        recalcularTotalesPos();
        return;
    }

    cont.innerHTML = carritoPos.map((item, i) => {
        const sub = (Number(item.cantidad) * Number(item.precio)).toFixed(2);
        return `
            <div class="taller-surface p-2.5 flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <p class="font-semibold truncate">${item.nombre}</p>
                    <p class="text-[11px] font-mono" style="color: var(--taller-muted);">$${Number(item.precio).toFixed(2)} c/u · Sub: $${sub}</p>
                </div>
                <div class="flex items-center gap-1 shrink-0">
                    <button type="button" onclick="cambiarCantidadCarrito(${i}, -1)" class="px-2 py-0.5 rounded bg-white/10 font-bold">-</button>
                    <span class="px-1.5 font-mono">${item.cantidad}</span>
                    <button type="button" onclick="cambiarCantidadCarrito(${i}, 1)" class="px-2 py-0.5 rounded bg-white/10 font-bold">+</button>
                    <button type="button" onclick="eliminarItemCarrito(${i})" class="px-2 py-0.5 rounded text-rose-400 hover:bg-rose-500/10">✕</button>
                </div>
            </div>
        `;
    }).join('');

    recalcularTotalesPos();
}

function obtenerTotalActualPos() {
    const subtotal = carritoPos.reduce((acc, item) => acc + (Number(item.cantidad) * Number(item.precio)), 0);
    const descRaw = parseFloat(document.getElementById('posDescuento')?.value || '0');
    const descuento = Math.min(subtotal, isNaN(descRaw) || descRaw < 0 ? 0 : descRaw);
    return Math.max(0, Number((subtotal - descuento).toFixed(2)));
}

function recalcularTotalesPos() {
        
    const subtotal = carritoPos.reduce((acc, item) => acc + (Number(item.cantidad) * Number(item.precio)), 0);
    const descRaw = parseFloat(document.getElementById('posDescuento')?.value || '0');
    const descuento = Math.min(subtotal, isNaN(descRaw) || descRaw < 0 ? 0 : descRaw);
    const total = Math.max(0, Number((subtotal - descuento).toFixed(2)));

    const modo = document.getElementById('posModoPago')?.value || 'efectivo';
    const m1El = document.getElementById('pago1Monto');
    const m2El = document.getElementById('pago2Monto');
        const _modoMixto = String(document.getElementById('posModoPago')?.value || document.querySelector('select[name="metodo_pago"]')?.value || '').toLowerCase();
        const _m1Input = document.getElementById('pago1Monto');
        const _m2Input = document.getElementById('pago2Monto');
        if (_modoMixto.includes('mixto') && _m1Input && _m2Input && document.activeElement !== _m2Input) {
            const _subVal = typeof subtotal !== 'undefined' ? Number(subtotal) : 0;
            const _descVal = typeof descuento !== 'undefined' ? Number(descuento) : 0;
            const _totVal = typeof total !== 'undefined' ? Number(total) : Math.max(0, Number((_subVal - _descVal).toFixed(2)));
            const _m1Val = Math.max(0, parseFloat(_m1Input.value || '0') || 0);
            const _restante = Math.max(0, Number((_totVal - _m1Val).toFixed(2)));
            if (Math.abs((parseFloat(_m2Input.value || '0') || 0) - _restante) > 0.001) {
                _m2Input.value = _restante.toFixed(2);
            }
        }

    if (['efectivo', 'tarjeta_debito', 'tarjeta_credito', 'transferencia'].includes(modo)) {
        if (m1El && modo !== 'efectivo') {
            m1El.value = total.toFixed(2);
        }
    }

    const m1 = parseFloat(m1El?.value || '0') || 0;
    const m2 = (modo === 'mixto_efectivo' || modo === 'mixto_digital') ? (parseFloat(m2El?.value || '0') || 0) : 0;

    const cubierto = Number((m1 + m2).toFixed(2));
    const efectivo = (modo === 'efectivo' || modo === 'mixto_efectivo') ? m1 : 0;
    const cambio = cubierto > total ? Math.min(efectivo, Number((cubierto - total).toFixed(2))) : 0;
    const falta = Math.max(0, Number((total - cubierto).toFixed(2)));

    document.getElementById('posSubtotalTxt').textContent = '$' + subtotal.toFixed(2);
    document.getElementById('posDescuentoTxt').textContent = '-$' + descuento.toFixed(2);
    document.getElementById('posTotalTxt').textContent = '$' + total.toFixed(2);
    document.getElementById('posCambioTxt').textContent = '$' + cambio.toFixed(2);

    const cubiertoEl = document.getElementById('posCubiertoTxt');
    const restanteEl = document.getElementById('posRestanteBadge');
    const filaCambio = document.getElementById('posFilaCambio');

    if (cubiertoEl) cubiertoEl.textContent = '$' + cubierto.toFixed(2);
    if (restanteEl) {
        if (falta > 0) {
            restanteEl.textContent = 'Falta: $' + falta.toFixed(2);
            restanteEl.className = 'font-mono font-semibold text-amber-300';
        } else {
            restanteEl.textContent = 'Cubierto ✓';
            restanteEl.className = 'font-mono font-semibold text-emerald-400';
        }
    }
    if (filaCambio) filaCambio.style.display = cambio > 0 ? '' : 'none';
}

document.getElementById('formCobroPos')?.addEventListener('submit', function (e) {
    recalcularTotalesPos();
    document.getElementById('posItemsJson').value = JSON.stringify(carritoPos);
    if (carritoPos.length === 0) {
        e.preventDefault();
        alert('Agrega al menos un producto o servicio al carrito.');
        return;
    }
    const total = obtenerTotalActualPos();
    const modo = document.getElementById('posModoPago')?.value || 'efectivo';
    const m1 = parseFloat(document.getElementById('pago1Monto')?.value || '0') || 0;
    const m2 = (modo === 'mixto_efectivo' || modo === 'mixto_digital') ? (parseFloat(document.getElementById('pago2Monto')?.value || '0') || 0) : 0;
    if ((m1 + m2) + 0.001 < total) {
        e.preventDefault();
        alert('El monto cubierto ($' + (m1 + m2).toFixed(2) + ') es menor al total a cobrar ($' + total.toFixed(2) + ').');
    }
});


// =========================================================================
// Cola Offline-First en IndexedDB para cobros sin conexión
// =========================================================================
const TALLER_POS_OFFLINE_DB = 'taller_pos_offline_db_v1';
const TALLER_POS_OFFLINE_STORE = 'ventas_pendientes';
const URL_SYNC_OFFLINE_POS = "{{ route('taller.computadoras.pos.sincronizar.offline') }}";
const CSRF_TOKEN_POS_OFFLINE = "{{ csrf_token() }}";

function abrirDbOfflinePos() {
    return new Promise((resolve, reject) => {
        if (!('indexedDB' in window)) {
            reject(new Error('IndexedDB no disponible'));
            return;
        }
        const req = indexedDB.open(TALLER_POS_OFFLINE_DB, 1);
        req.onupgradeneeded = function (ev) {
            const db = ev.target.result;
            if (!db.objectStoreNames.contains(TALLER_POS_OFFLINE_STORE)) {
                db.createObjectStore(TALLER_POS_OFFLINE_STORE, { keyPath: 'folio_offline' });
            }
        };
        req.onsuccess = function (ev) { resolve(ev.target.result); };
        req.onerror = function (ev) { reject(ev.target.error); };
    });
}

async function encolarVentaOfflinePos(payloadVenta) {
    const db = await abrirDbOfflinePos();
    return new Promise((resolve, reject) => {
        const tx = db.transaction(TALLER_POS_OFFLINE_STORE, 'readwrite');
        const store = tx.objectStore(TALLER_POS_OFFLINE_STORE);
        store.put(payloadVenta);
        tx.oncomplete = function () { resolve(payloadVenta); };
        tx.onerror = function (ev) { reject(ev.target.error); };
    });
}

async function obtenerVentasOfflinePos() {
    const db = await abrirDbOfflinePos();
    return new Promise((resolve, reject) => {
        const tx = db.transaction(TALLER_POS_OFFLINE_STORE, 'readonly');
        const store = tx.objectStore(TALLER_POS_OFFLINE_STORE);
        const req = store.getAll();
        req.onsuccess = function () { resolve(req.result || []); };
        req.onerror = function (ev) { reject(ev.target.error); };
    });
}

async function eliminarVentaOfflinePos(folioOffline) {
    const db = await abrirDbOfflinePos();
    return new Promise((resolve, reject) => {
        const tx = db.transaction(TALLER_POS_OFFLINE_STORE, 'readwrite');
        tx.objectStore(TALLER_POS_OFFLINE_STORE).delete(folioOffline);
        tx.oncomplete = function () { resolve(true); };
        tx.onerror = function (ev) { reject(ev.target.error); };
    });
}

let sincronizandoColaPos = false;

async function renderizarBadgeColaOfflinePos() {
    try {
        const pendientes = await obtenerVentasOfflinePos();
        let badge = document.getElementById('badgeColaOfflinePos');
        if (!badge) {
            const headerPos = document.querySelector('main');
            if (!headerPos) return;
            badge = document.createElement('div');
            badge.id = 'badgeColaOfflinePos';
            badge.className = 'fixed bottom-4 right-4 z-50 flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold shadow-lg border';
            badge.style.backgroundColor = 'var(--taller-card)';
            badge.style.borderColor = 'var(--taller-border)';
            badge.style.color = 'var(--taller-text)';
            headerPos.appendChild(badge);
        }
        if (pendientes.length === 0 && navigator.onLine) {
            badge.style.display = 'none';
            return;
        }
        badge.style.display = 'flex';
        const estadoRed = navigator.onLine ? 'En línea' : 'Sin conexión';
        badge.innerHTML = '<span>' + estadoRed + ' · Pendientes offline: <strong>' + pendientes.length + '</strong></span>' +
            (pendientes.length > 0 && navigator.onLine
                ? '<button type="button" id="btnSyncOfflineAhora" class="px-2.5 py-1 rounded-lg text-[11px] font-bold text-white" style="background-color: var(--taller-primary);">Sincronizar</button>'
                : '');
        document.getElementById('btnSyncOfflineAhora')?.addEventListener('click', function () {
            sincronizarColaOfflinePos(true);
        });
    } catch (_) {}
}

function imprimirComprobanteOfflinePos(ventaOffline) {
    const w = window.open('', '_blank', 'width=380,height=600');
    if (!w) return;
    const filas = (ventaOffline.items || []).map(it =>
        '<tr><td>' + (it.nombre || 'Ítem') + ' x' + (it.cantidad || 1) + '</td><td style="text-align:right;">$' + ((Number(it.precio || 0) * Number(it.cantidad || 1)).toFixed(2)) + '</td></tr>'
    ).join('');
    w.document.write('<!DOCTYPE html><html><head><title>' + ventaOffline.folio_offline + '</title><style>body{font-family:monospace;padding:12px;font-size:12px;}table{width:100%;border-collapse:collapse;}td{padding:4px 0;}</style></head><body>' +
        '<h3>VENTA OFFLINE (RESPALDO LOCAL)</h3>' +
        '<div>Folio local: <strong>' + ventaOffline.folio_offline + '</strong></div>' +
        '<div>Cliente: ' + (ventaOffline.cliente_nombre || 'Cliente Mostrador') + '</div>' +
        '<div>Fecha: ' + ventaOffline.creado_local_en + '</div><hr>' +
        '<table>' + filas + '</table><hr>' +
        '<div><strong>Total: $' + Number(ventaOffline.total_estimado || 0).toFixed(2) + '</strong></div>' +
        '<p style="margin-top:10px;font-size:11px;">Pendiente de sincronizar con el servidor al restablecer red.</p>' +
        '<script>window.print();<\/script></body></html>');
    w.document.close();
}

async function sincronizarColaOfflinePos(manual = false) {
    if (sincronizandoColaPos || !navigator.onLine) {
        await renderizarBadgeColaOfflinePos();
        return;
    }
    const pendientes = await obtenerVentasOfflinePos();
    if (pendientes.length === 0) {
        await renderizarBadgeColaOfflinePos();
        return;
    }

    sincronizandoColaPos = true;
    try {
        const resp = await fetch(URL_SYNC_OFFLINE_POS, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN_POS_OFFLINE,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({ ventas: pendientes }),
        });
        if (!resp.ok) return;
        const data = await resp.json();
        const foliosError = new Set((data.errores || []).map(e => e.folio_offline));
        for (const p of pendientes) {
            if (!foliosError.has(p.folio_offline)) {
                await eliminarVentaOfflinePos(p.folio_offline);
            }
        }
        await renderizarBadgeColaOfflinePos();
        if ((data.sincronizadas || 0) > 0 && manual) {
            alert('Se sincronizaron ' + data.sincronizadas + ' venta(s) offline con el servidor.');
        }
    } catch (_) {
    } finally {
        sincronizandoColaPos = false;
    }
}

const formPosEl = document.getElementById('formCobroPos');
if (formPosEl) {
    formPosEl.addEventListener('submit', async function (e) {
        recalcularTotalesPos();
        document.getElementById('posItemsJson').value = JSON.stringify(carritoPos);
        if (carritoPos.length === 0) {
            e.preventDefault();
            alert('Agrega al menos un producto o servicio al carrito.');
            return;
        }
        const total = obtenerTotalActualPos();
        const modo = document.getElementById('posModoPago')?.value || 'efectivo';
        const m1 = parseFloat(document.getElementById('pago1Monto')?.value || '0') || 0;
        const m2 = (modo === 'mixto_efectivo' || modo === 'mixto_digital') ? (parseFloat(document.getElementById('pago2Monto')?.value || '0') || 0) : 0;
        if ((m1 + m2) + 0.001 < total) {
            e.preventDefault();
            alert('El monto cubierto ($' + (m1 + m2).toFixed(2) + ') es menor al total a cobrar ($' + total.toFixed(2) + ').');
            return;
        }

        // Si no hay conexión, guardar en IndexedDB y emitir ticket local temporal
        if (!navigator.onLine) {
            e.preventDefault();
            const fd = new FormData(formPosEl);
            const payload = {};
            fd.forEach((val, key) => { payload[key] = val; });
            payload.folio_offline = 'OFFLINE-' + Date.now() + '-' + Math.random().toString(36).slice(2, 6).toUpperCase();
            payload.creado_local_en = new Date().toISOString();
            payload.items = JSON.parse(JSON.stringify(carritoPos));
            payload.total_estimado = total;

            await encolarVentaOfflinePos(payload);
            carritoPos.length = 0;
            if (typeof renderizarCarritoPos === 'function') renderizarCarritoPos();
            recalcularTotalesPos();
            await renderizarBadgeColaOfflinePos();
            imprimirComprobanteOfflinePos(payload);
            alert('Sin conexión: venta guardada localmente con folio ' + payload.folio_offline + '. Se sincronizará automáticamente al volver el internet.');
        }
    });
}

window.addEventListener('online', function () {
    renderizarBadgeColaOfflinePos();
    sincronizarColaOfflinePos(false);
});
window.addEventListener('offline', function () {
    renderizarBadgeColaOfflinePos();
});
renderizarBadgeColaOfflinePos();
if (navigator.onLine) {
    sincronizarColaOfflinePos(false);
}
cambiarModoPagoPos();
recalcularTotalesPos();
</script>



</body>
</html>
@php
    $empIdPosReal = (int) ($usuario->empresa_id ?? ($empresa->id ?? 1));
    $rutaPromoPos = storage_path('app/taller_computadoras/promos_descuentos_' . $empIdPosReal . '.json');
    $cfgPromoPos = file_exists($rutaPromoPos) ? (json_decode(file_get_contents($rutaPromoPos), true) ?: []) : [];

    $clientesConHistorialPos = [];
    $primeraOrdenPorClientePos = [];

    foreach (($ordenesDisponibles ?? []) as $idxOrd => $ordH) {
        $estH = mb_strtolower(trim((string) ($ordH['estado'] ?? '')));
        $cliH = mb_strtolower(trim((string) ($ordH['cliente_nombre'] ?? $ordH['cliente'] ?? '')));
        $folH = trim((string) ($ordH['folio'] ?? ''));

        if ($cliH !== '' && $cliH !== 'cliente mostrador' && (str_contains($estH, 'entregad') || str_contains($estH, 'cobrad'))) {
            $clientesConHistorialPos[$cliH] = ($clientesConHistorialPos[$cliH] ?? 0) + 1;
        }

        $candidatasFecha = [];
        if (!empty($ordH['historial']) && is_array($ordH['historial'])) {
            $primerHist = $ordH['historial'][0] ?? null;
            if (is_array($primerHist) && !empty($primerHist['fecha'])) {
                $candidatasFecha[] = (string) $primerHist['fecha'];
            }
        }
        foreach (['fecha_creacion', 'creado_en', 'fecha_recepcion', 'created_at', 'fecha', 'actualizado_en'] as $campoF) {
            if (!empty($ordH[$campoF])) {
                $candidatasFecha[] = (string) $ordH[$campoF];
            }
        }

        $ts = PHP_INT_MAX;
        foreach ($candidatasFecha as $fStr) {
            $parsed = strtotime($fStr);
            if ($parsed !== false && $parsed > 0 && $parsed < $ts) {
                $ts = $parsed;
            }
        }
        if ($ts === PHP_INT_MAX) {
            $ts = 9000000000 + $idxOrd;
        }

        if ($cliH !== '' && $folH !== '') {
            if (! isset($primeraOrdenPorClientePos[$cliH]) || $ts < $primeraOrdenPorClientePos[$cliH]['ts']) {
                $primeraOrdenPorClientePos[$cliH] = [
                    'ts' => $ts,
                    'folio' => strtoupper($folH),
                ];
            }
        }
    }

    foreach (($ventasRecientes ?? []) as $vRec) {
        $cliV = mb_strtolower(trim((string) ($vRec->cliente_nombre ?? '')));
        if ($cliV !== '' && $cliV !== 'cliente mostrador') {
            $clientesConHistorialPos[$cliV] = ($clientesConHistorialPos[$cliV] ?? 0) + 1;
        }
    }

    $mapaPrimeraOrdenFolio = [];
    foreach ($primeraOrdenPorClientePos as $cliKey => $infoOrd) {
        $mapaPrimeraOrdenFolio[$cliKey] = $infoOrd['folio'];
    }

    $mapaAlmacenSucursalPos = [];
    foreach (($almacenes ?? []) as $almItem) {
        $aId = is_array($almItem) ? ($almItem['id'] ?? null) : ($almItem->id ?? null);
        $sId = is_array($almItem) ? ($almItem['sucursal_id'] ?? null) : ($almItem->sucursal_id ?? null);
        if ($aId !== null) {
            $mapaAlmacenSucursalPos[(string) $aId] = $sId !== null ? (string) $sId : '';
        }
    }
@endphp

<script>
const CFG_PROMOS_POS = @json($cfgPromoPos);
const CLIENTES_HISTORIAL_POS = @json($clientesConHistorialPos);
const PRIMERA_ORDEN_FOLIO_POS = @json($mapaPrimeraOrdenFolio);
const MAPA_ALMACEN_SUCURSAL_POS = @json($mapaAlmacenSucursalPos);

function obtenerSucursalActivaPos() {
    const selAlm = document.querySelector('select[name="almacen_id"]');
    if (!selAlm) return '';
    return String(MAPA_ALMACEN_SUCURSAL_POS[String(selAlm.value)] || '');
}

function obtenerFolioOrdenActualPos() {
    const selOrd = document.querySelector('select[name="orden_folio"], #posOrdenFolio');
    if (selOrd && selOrd.value) {
        return String(selOrd.value).trim().toUpperCase();
    }
    const itemConFolio = Array.isArray(carritoPos) ? carritoPos.find(i => i && i.orden_folio) : null;
    return itemConFolio ? String(itemConFolio.orden_folio).trim().toUpperCase() : '';
}

function cumpleVigenciaReglaPos(regla, sucursalActiva) {
    if (!regla || regla.activo === false) return false;

    const ahora = new Date();
    const yyyy = ahora.getFullYear();
    const mm = String(ahora.getMonth() + 1).padStart(2, '0');
    const dd = String(ahora.getDate()).padStart(2, '0');
    const hoy = `${yyyy}-${mm}-${dd}`;

    if (regla.fecha_inicio && hoy < regla.fecha_inicio) return false;
    if (regla.fecha_fin && hoy > regla.fecha_fin) return false;

    const dias = Array.isArray(regla.dias_semana) ? regla.dias_semana.map(Number) : [];
    if (dias.length > 0 && !dias.includes(ahora.getDay())) return false;

    const hhmm = String(ahora.getHours()).padStart(2, '0') + ':' + String(ahora.getMinutes()).padStart(2, '0');
    if (regla.hora_inicio && hhmm < regla.hora_inicio) return false;
    if (regla.hora_fin && hhmm > regla.hora_fin) return false;

    const sucs = Array.isArray(regla.sucursales) ? regla.sucursales.map(String).filter(Boolean) : [];
    if (sucs.length > 0 && sucursalActiva !== '' && !sucs.includes(sucursalActiva)) {
        return false;
    }

    return true;
}

function calcularDescuentoReglasPos(clienteNombre, subtotalActual) {
    const sub = Number(subtotalActual || 0);
    if (sub <= 0) return { monto: 0, etiqueta: '' };

    const sucursalActiva = obtenerSucursalActivaPos();
    const cliNorm = String(clienteNombre || '').trim().toLowerCase();
    const esClienteIdentificado = cliNorm !== '' && cliNorm !== 'cliente mostrador' && cliNorm !== 'publico general' && cliNorm !== 'público general';
    const ordenesPrevias = esClienteIdentificado ? Number(CLIENTES_HISTORIAL_POS[cliNorm] || 0) : -1;
    const folioActual = obtenerFolioOrdenActualPos();
    const folioMasAntiguo = esClienteIdentificado ? String(PRIMERA_ORDEN_FOLIO_POS[cliNorm] || '') : '';
    const esOrdenMasAntigua = folioMasAntiguo === '' || (folioActual !== '' && folioActual === folioMasAntiguo);
    const esPrimeraOrden = esClienteIdentificado && ordenesPrevias === 0 && esOrdenMasAntigua;

    let mejorDescuento = 0;
    let mejorEtiqueta = '';

    const combos = Array.isArray(CFG_PROMOS_POS.combos) ? CFG_PROMOS_POS.combos : [];

    combos.forEach(function (regla) {
        if (!cumpleVigenciaReglaPos(regla, sucursalActiva)) return;

        const tipo = String(regla.tipo || '');
        const itemsRegla = Array.isArray(regla.items) ? regla.items.map(s => String(s).toLowerCase().trim()).filter(Boolean) : [];

        let subAplicable = 0;
        let unidadesAplicables = [];
        carritoPos.forEach(function (it) {
            const nomIt = String(it.nombre || it.descripcion || '').toLowerCase().trim();
            const cantIt = Number(it.cantidad || 1);
            const preIt = Number(it.precio || 0);
            const coincideItem = itemsRegla.length === 0 || itemsRegla.some(r => nomIt.includes(r) || r.includes(nomIt));
            if (coincideItem) {
                subAplicable += cantIt * preIt;
                for (let u = 0; u < Math.floor(cantIt); u++) {
                    unidadesAplicables.push(preIt);
                }
            }
        });

        if (subAplicable <= 0) return;

        let descCalculado = 0;

        if (tipo === 'primera_orden') {
            if (!esPrimeraOrden) return;
            const modo = String(regla.primera_modo || 'porcentaje');
            const val = Number(regla.valor || 0);
            descCalculado = modo === 'monto_fijo' ? val : (sub * (val / 100));
            const tope = regla.tope !== null && regla.tope !== '' && regla.tope !== undefined ? Number(regla.tope) : null;
            if (tope !== null && tope > 0) descCalculado = Math.min(descCalculado, tope);
        } else if (tipo === 'descuento_porcentaje') {
            descCalculado = subAplicable * (Number(regla.valor || 0) / 100);
        } else if (tipo === 'descuento_monto_fijo') {
            descCalculado = Number(regla.valor || 0);
        } else if (tipo === 'precio_fijo_combo') {
            const precioCombo = Number(regla.precio_combo ?? regla.valor ?? 0);
            if (precioCombo > 0 && subAplicable > precioCombo) {
                descCalculado = subAplicable - precioCombo;
            }
        } else if (tipo === '2x1' || tipo === 'segundo_al_porcentaje') {
            const pct = tipo === '2x1' ? 100 : Number(regla.valor || 0);
            if (unidadesAplicables.length >= 2 && pct > 0) {
                unidadesAplicables.sort((a, b) => a - b);
                const pares = Math.floor(unidadesAplicables.length / 2);
                for (let p = 0; p < pares; p++) {
                    descCalculado += unidadesAplicables[p] * (pct / 100);
                }
            }
        }

        descCalculado = Math.min(sub, Math.max(0, Number(descCalculado.toFixed(2))));
        if (descCalculado > mejorDescuento) {
            mejorDescuento = descCalculado;
            mejorEtiqueta = regla.nombre || 'Promoción aplicada';
        }
    });

    if (mejorDescuento === 0 && esPrimeraOrden && CFG_PROMOS_POS.primera_orden_activa) {
        const sucsLeg = Array.isArray(CFG_PROMOS_POS.primera_orden_sucursales) ? CFG_PROMOS_POS.primera_orden_sucursales.map(String).filter(Boolean) : [];
        if (sucsLeg.length === 0 || sucursalActiva === '' || sucsLeg.includes(sucursalActiva)) {
            const valLeg = Number(CFG_PROMOS_POS.primera_orden_valor || 0);
            let dLeg = CFG_PROMOS_POS.primera_orden_tipo === 'monto_fijo' ? valLeg : (sub * (valLeg / 100));
            const topeLeg = CFG_PROMOS_POS.primera_orden_tope ? Number(CFG_PROMOS_POS.primera_orden_tope) : null;
            if (topeLeg && topeLeg > 0) dLeg = Math.min(dLeg, topeLeg);
            mejorDescuento = Math.min(sub, Math.max(0, Number(dLeg.toFixed(2))));
            mejorEtiqueta = 'Descuento 1.ª Orden';
        }
    }

    return { monto: mejorDescuento, etiqueta: mejorEtiqueta };
}

function evaluarDescuentoAutomaticoPos() {
    const inpDesc = document.querySelector('input[name="descuento"], #posDescuento');
    if (!inpDesc) return;
    if (inpDesc.dataset.editadoManual === '1') return;

    const inpCli = document.querySelector('input[name="cliente_nombre"], input[name="cliente"], #posClienteNombre');
    const cli = inpCli ? inpCli.value : '';
    const sub = carritoPos.reduce((acc, i) => acc + (Number(i.cantidad || 1) * Number(i.precio || 0)), 0);
    const res = calcularDescuentoReglasPos(cli, sub);

    inpDesc.value = res.monto > 0 ? res.monto.toFixed(2) : '0';

    let badgePromo = document.getElementById('badgePromoAplicadaPos');
    if (!badgePromo) {
        badgePromo = document.createElement('div');
        badgePromo.id = 'badgePromoAplicadaPos';
        badgePromo.className = 'text-[11px] font-semibold text-emerald-400 mt-1';
        inpDesc.parentNode.appendChild(badgePromo);
    }
    badgePromo.textContent = res.monto > 0 ? ('✓ ' + res.etiqueta + ' (-$' + res.monto.toFixed(2) + ')') : '';

    if (typeof recalcularTotalesPos === 'function') {
        recalcularTotalesPos();
    }
}

document.addEventListener('DOMContentLoaded', function () {
    const inpDesc = document.querySelector('input[name="descuento"], #posDescuento');
    const inpCli = document.querySelector('input[name="cliente_nombre"], input[name="cliente"], #posClienteNombre');
    const selOrden = document.querySelector('select[name="orden_folio"], #posOrdenFolio');

    if (inpDesc) {
        inpDesc.addEventListener('input', function () {
            inpDesc.dataset.editadoManual = '1';
        });
    }
    if (inpCli) {
        inpCli.addEventListener('input', function () {
            if (inpDesc) delete inpDesc.dataset.editadoManual;
            evaluarDescuentoAutomaticoPos();
        });
        inpCli.addEventListener('change', function () {
            if (inpDesc) delete inpDesc.dataset.editadoManual;
            evaluarDescuentoAutomaticoPos();
        });
    }
    if (selOrden) {
        selOrden.addEventListener('change', function () {
            if (inpDesc) delete inpDesc.dataset.editadoManual;
            setTimeout(evaluarDescuentoAutomaticoPos, 50);
        });
    }

    const btnLimpiar = document.querySelector('button[onclick*="limpiarCarritoPos"]');
    if (btnLimpiar) {
        btnLimpiar.addEventListener('click', function () {
            if (inpDesc) {
                delete inpDesc.dataset.editadoManual;
                inpDesc.value = '0';
            }
            const badgePromo = document.getElementById('badgePromoAplicadaPos');
            if (badgePromo) badgePromo.textContent = '';
        });
    }

    setTimeout(evaluarDescuentoAutomaticoPos, 150);
});
</script>


<script>
(function () {
    window.actualizarChecklistFotos = function (folio) {
        const cont = document.getElementById('checklist-' + folio);
        const out = document.getElementById('resumenChecklist-' + folio);
        if (!cont) return;
        const checks = Array.from(cont.querySelectorAll('input[type="checkbox"]'));
        const incluidos = checks.filter(c => c.checked).map(c => c.value);
        const noIncluidos = checks.filter(c => !c.checked).map(c => c.value);
        if (out) {
            out.textContent = 'Recibe: ' + (incluidos.length ? incluidos.join(', ') : 'ninguno')
                + (noIncluidos.length ? ' · No viene: ' + noIncluidos.join(', ') : '');
        }
        const form = cont.closest('form');
        const notaInput = form ? form.querySelector('input[name="notas_recepcion"]') : null;
        if (notaInput && out) {
            const baseNota = (notaInput.dataset.notaBase ?? notaInput.value ?? '').split(' | Recibe:')[0];
            notaInput.dataset.notaBase = baseNota;
            notaInput.value = (baseNota ? baseNota + ' | ' : '') + out.textContent;
        }
    };

    document.querySelectorAll('[id^="checklist-"]').forEach(function (el) {
        const folio = el.id.replace('checklist-', '');
        window.actualizarChecklistFotos(folio);
    });
})();
</script>

<script>
(function () {
    function iniciarFirmaPad(canvasId, inputId) {
        const canvas = document.getElementById(canvasId);
        const input = document.getElementById(inputId);
        if (!canvas || !input || canvas.dataset.initFirma === '1') return;
        canvas.dataset.initFirma = '1';
        const ctx = canvas.getContext('2d');
        let dibujando = false;

        function pt(ev) {
            const r = canvas.getBoundingClientRect();
            const cx = ev.touches ? ev.touches[0].clientX : ev.clientX;
            const cy = ev.touches ? ev.touches[0].clientY : ev.clientY;
            return {
                x: ((cx - r.left) / r.width) * canvas.width,
                y: ((cy - r.top) / r.height) * canvas.height
            };
        }

        canvas.addEventListener('pointerdown', function (ev) {
            dibujando = true;
            const p = pt(ev);
            ctx.strokeStyle = '#38bdf8';
            ctx.lineWidth = 2.5;
            ctx.lineCap = 'round';
            ctx.beginPath();
            ctx.moveTo(p.x, p.y);
        });

        canvas.addEventListener('pointermove', function (ev) {
            if (!dibujando) return;
            const p = pt(ev);
            ctx.lineTo(p.x, p.y);
            ctx.stroke();
        });

        ['pointerup', 'pointerleave', 'pointercancel'].forEach(function (evt) {
            canvas.addEventListener(evt, function () {
                if (!dibujando) return;
                dibujando = false;
                input.value = canvas.toDataURL('image/png');
            });
        });
    }

    window.limpiarFirmaPad = function (canvasId, inputId) {
        const canvas = document.getElementById(canvasId);
        const input = document.getElementById(inputId);
        if (!canvas) return;
        canvas.getContext('2d').clearRect(0, 0, canvas.width, canvas.height);
        if (input) input.value = '';
    };

        window.imprimirHojaConformidad = function (folio, cliente, equipo, serie, falla, tipoDoc) {
        const resumenEl = document.getElementById('resumenChecklist-' + folio);
        const checklistTxt = resumenEl ? resumenEl.textContent : '';
        const form = resumenEl ? resumenEl.closest('form') : null;
        const notasTxt = form ? (form.querySelector('input[name="notas_recepcion"]')?.value || '') : '';
        const firmaCanvas = document.getElementById(tipoDoc === 'entrega' ? 'firmaEntregaPad' : ('firmaRecepcion-' + folio));
        const firmaImg = firmaCanvas ? firmaCanvas.toDataURL('image/png') : '';
        const titulo = tipoDoc === 'entrega' ? 'HOJA DE CONFORMIDAD DE ENTREGA DE EQUIPO' : 'HOJA DE CONFORMIDAD DE RECEPCIÓN DE EQUIPO';

        const htmlDoc = '<!doctype html><html><head><meta charset="utf-8"><title>' + titulo + ' - ' + folio + '</title>'
            + '<style>body{font-family:Arial,sans-serif;padding:24px;color:#111}h2{margin:0 0 12px}p{margin:6px 0;font-size:13px}.box{border:1px solid #ccc;padding:12px;border-radius:6px;margin-top:12px}img{max-height:120px;border:1px solid #ddd}</style></head><body>'
            + '<h2>' + titulo + '</h2>'
            + '<p><strong>Folio:</strong> ' + folio + ' &nbsp;|&nbsp; <strong>Fecha:</strong> ' + new Date().toLocaleString() + '</p>'
            + '<p><strong>Cliente:</strong> ' + (cliente || 'Cliente') + '</p>'
            + '<p><strong>Equipo:</strong> ' + (equipo || '') + (serie ? ' (Serie: ' + serie + ')' : '') + '</p>'
            + '<p><strong>Falla / Servicio:</strong> ' + (falla || '') + '</p>'
            + (checklistTxt ? '<div class="box"><strong>Checklist / Accesorios:</strong><br>' + checklistTxt + '</div>' : '')
            + (notasTxt ? '<div class="box"><strong>Observaciones físicas:</strong><br>' + notasTxt + '</div>' : '')
            + '<div class="box"><strong>Firma de conformidad del cliente:</strong><br>'
            + (firmaImg ? '<img src="' + firmaImg + '" alt="Firma"><br>' : '')
            + '<small>Acepto de conformidad las condiciones físicas del equipo y componentes registrados.</small></div>'
            + '</body></html>';

        const w = window.open('', '_blank', 'width=800,height=660');
        if (w && w.document) {
            w.document.open();
            w.document.write(htmlDoc);
            w.document.close();
            w.focus();
            setTimeout(function () { try { w.print(); } catch (e) {} }, 250);
            return;
        }

        // Respaldo si el navegador bloquea ventanas emergentes
        let iframe = document.getElementById('iframeImpresionConformidad');
        if (!iframe) {
            iframe = document.createElement('iframe');
            iframe.id = 'iframeImpresionConformidad';
            iframe.style.position = 'fixed';
            iframe.style.right = '0';
            iframe.style.bottom = '0';
            iframe.style.width = '0';
            iframe.style.height = '0';
            iframe.style.border = '0';
            document.body.appendChild(iframe);
        }
        const idoc = iframe.contentWindow || iframe.contentDocument;
        const docTarget = idoc.document || idoc;
        docTarget.open();
        docTarget.write(htmlDoc);
        docTarget.close();
        setTimeout(function () {
            try {
                (iframe.contentWindow || window).focus();
                (iframe.contentWindow || window).print();
            } catch (e) {}
        }, 250);
    };

    document.querySelectorAll('canvas[id^="firmaRecepcion-"]').forEach(function (c) {
        const folio = c.id.replace('firmaRecepcion-', '');
        iniciarFirmaPad(c.id, 'inputFirmaRecepcion-' + folio);
    });
    iniciarFirmaPad('firmaEntregaPad', 'inputFirmaEntregaB64');
})();
</script>


<div id="modalHojaConformidadPos" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,0.75);overflow-y:auto;padding:24px;">
    <div id="contenidoHojaConformidadPos" style="background:#ffffff;color:#0f172a;border-radius:12px;max-width:920px;width:100%;margin:auto;padding:24px;box-shadow:0 20px 50px rgba(0,0,0,0.45);font-family:Inter,system-ui,sans-serif;">
        <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;border-bottom:1px solid #cbd5e1;padding-bottom:14px;margin-bottom:18px;">
            <div>
                <h2 style="margin:0;font-size:20px;font-weight:700;color:#0f172a;">Hoja de Conformidad de Entrega — Taller de Cómputo</h2>
                <p id="hcFolioEstado" style="margin:4px 0 0;font-size:12px;color:#475569;"></p>
            </div>
            <div style="display:flex;gap:8px;" class="no-print">
                <button type="button" onclick="window.print()" style="padding:7px 14px;border-radius:8px;border:0;background:#0f172a;color:#ffffff;font-size:12px;font-weight:600;cursor:pointer;">
                    Imprimir / Guardar PDF
                </button>
                <button type="button" onclick="cerrarHojaConformidadPos()" style="padding:7px 14px;border-radius:8px;border:1px solid #cbd5e1;background:#f1f5f9;color:#0f172a;font-size:12px;font-weight:600;cursor:pointer;">
                    Cerrar
                </button>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:14px;margin-bottom:18px;">
            <div style="border:1px solid #cbd5e1;border-radius:10px;padding:12px;background:#f8fafc;">
                <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:#475569;margin-bottom:4px;">Datos del Cliente</div>
                <div id="hcClienteNombre" style="font-size:14px;font-weight:700;color:#0f172a;"></div>
                <div id="hcClienteContacto" style="font-size:12px;color:#334155;margin-top:2px;"></div>
            </div>
            <div style="border:1px solid #cbd5e1;border-radius:10px;padding:12px;background:#f8fafc;">
                <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:#475569;margin-bottom:4px;">Detalle del Equipo y Servicio</div>
                <div id="hcEquipoDetalle" style="font-size:14px;font-weight:700;color:#0f172a;"></div>
                <div id="hcDiagnostico" style="font-size:12px;color:#334155;margin-top:2px;"></div>
            </div>
        </div>

        <div style="margin-bottom:18px;">
            <div style="font-size:12px;font-weight:700;text-transform:uppercase;color:#0f172a;margin-bottom:8px;">Imágenes de cómo llegó el equipo (Recepción)</div>
            <div id="hcFotosLlegada" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:10px;"></div>
        </div>

        <div style="margin-bottom:20px;">
            <div style="font-size:12px;font-weight:700;text-transform:uppercase;color:#0f172a;margin-bottom:8px;">Imágenes después de la reparación (Entrega)</div>
            <div id="hcFotosReparacion" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:10px;"></div>
        </div>

        <div style="border-top:1px solid #cbd5e1;padding-top:16px;margin-top:14px;color:#0f172a;">
            <p style="margin:0 0 18px;font-size:12px;color:#334155;">Recibo el equipo descrito en buen estado y conforme con el servicio realizado.</p>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:32px;padding-top:18px;">
                <div style="text-align:center;">
                    <div style="border-bottom:1.5px solid #0f172a;height:42px;margin-bottom:6px;"></div>
                    <div id="hcFirmaClienteNombre" style="font-size:12px;font-weight:700;color:#0f172a;">Firma de conformidad del cliente</div>
                    <div style="font-size:11px;color:#475569;">Nombre y firma de conformidad</div>
                </div>
                <div style="text-align:center;">
                    <div style="border-bottom:1.5px solid #0f172a;height:42px;margin-bottom:6px;"></div>
                    <div style="font-size:12px;font-weight:700;color:#0f172a;">Entrega en mostrador / taller</div>
                    <div style="font-size:11px;color:#475569;">Nombre y firma de quien entrega</div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
@media print {
    body > *:not(#modalHojaConformidadPos) { display: none !important; }
    #modalHojaConformidadPos {
        display: block !important;
        position: static !important;
        background: #ffffff !important;
        padding: 0 !important;
    }
    #contenidoHojaConformidadPos {
        box-shadow: none !important;
        max-width: 100% !important;
        width: 100% !important;
        padding: 8px !important;
    }
    .no-print { display: none !important; }
}
</style>

<script>
window.ordenesConformidadPos = @json($ordenesListasParaEntrega ?? []);
@php
    $evidPorFolio = [];
    $dirBaseEvidPos = storage_path('app/giros/reparacion_computadoras/evidencias');
    if (is_dir($dirBaseEvidPos)) {
        $itEvPos = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dirBaseEvidPos, \RecursiveDirectoryIterator::SKIP_DOTS));
        foreach ($itEvPos as $fEvPos) {
            if ($fEvPos->isFile() && preg_match('/\.(jpe?g|png|webp|gif)$/i', $fEvPos->getFilename())) {
                $etapaDirPos = basename(dirname($fEvPos->getPathname()));
                $folioDirPos = basename(dirname(dirname($fEvPos->getPathname())));
                $urlPos = '/giros/reparacion-computadoras/evidencias/' . rawurlencode($folioDirPos) . '/' . rawurlencode($etapaDirPos) . '/' . rawurlencode($fEvPos->getFilename());
                $evidPorFolio[$folioDirPos][] = ['etapa' => strtolower($etapaDirPos), 'url' => $urlPos];
            }
        }
    }
@endphp
window.evidenciasDiscoPorFolio = @json($evidPorFolio);

window.abrirHojaConformidadPos = function (folio) {
    const ord = (window.ordenesConformidadPos || []).find(o => String(o.folio || '') === String(folio || '')) || { folio: folio };
    const modal = document.getElementById('modalHojaConformidadPos');
    if (!modal) return;

    const folioLimpio = String(ord.folio || folio || '').replace(/[^A-Za-z0-9_-]/g, '_');
    const clienteNombre = ord.cliente_nombre || ord.cliente || 'Cliente Mostrador';
    const clienteTel = ord.cliente_telefono || ord.telefono || '';
    const equipoTxt = [ord.tipo_equipo, ord.marca, ord.modelo, ord.serie ? ('S/N: ' + ord.serie) : ''].filter(Boolean).join(' · ') || (ord.equipo_nombre || ord.equipo || 'Equipo de cómputo');
    const diagTxt = ord.diagnostico || ord.falla_reportada || ord.observaciones || 'Servicio de taller completado.';

    document.getElementById('hcFolioEstado').textContent = 'Folio: ' + (ord.folio || folio) + ' · Estado: ' + (ord.estado || 'Listo para entrega');
    document.getElementById('hcClienteNombre').textContent = 'Cliente: ' + clienteNombre;
    document.getElementById('hcClienteContacto').textContent = clienteTel ? ('Teléfono: ' + clienteTel) : 'Cliente de mostrador';
    document.getElementById('hcEquipoDetalle').textContent = equipoTxt;
    document.getElementById('hcDiagnostico').textContent = 'Diagnóstico / servicio: ' + diagTxt;
    document.getElementById('hcFirmaClienteNombre').textContent = 'Firma de conformidad — ' + clienteNombre;

    const extraerUrls = (fuente) => {
        if (!fuente) return [];
        let arr = fuente;
        if (typeof arr === 'string') {
            try { arr = JSON.parse(arr); } catch (e) { arr = [arr]; }
        }
        if (!Array.isArray(arr)) return [];
        return arr.map(item => {
            let u = typeof item === 'string' ? item : (item && (item.url || item.ruta || item.path || ''));
            if (!u || typeof u !== 'string') return '';
            u = u.trim();
            if (!u.startsWith('/')) u = '/' + u;
            return u.replace(/^\/storage\/taller\/evidencias\//i, '/giros/reparacion-computadoras/evidencias/');
        }).filter(Boolean);
    };

    const discoItems = (window.evidenciasDiscoPorFolio && window.evidenciasDiscoPorFolio[folioLimpio]) ? window.evidenciasDiscoPorFolio[folioLimpio] : [];
    const discoLlegada = discoItems.filter(x => x.etapa.includes('recep') || x.etapa.includes('ingres') || x.etapa.includes('llegad')).map(x => x.url);
    const discoReparacion = discoItems.filter(x => !discoLlegada.includes(x.url)).map(x => x.url);

    const llegadaUrls = [...extraerUrls(ord.evidencias_recepcion), ...extraerUrls(ord.fotos_recepcion), ...discoLlegada]
        .filter((u, i, a) => a.indexOf(u) === i && !String(u).includes('/entrega/'));
    const reparacionUrls = [...extraerUrls(ord.evidencias_entrega), ...extraerUrls(ord.evidencias_fotos), ...extraerUrls(ord.fotos_entrega), ...discoReparacion]
        .filter((u, i, a) => a.indexOf(u) === i);

    const pintarGrid = (elId, urls, vacioMsg) => {
        const cont = document.getElementById(elId);
        if (!cont) return;
        cont.innerHTML = '';
        if (!urls.length) {
            cont.innerHTML = '<div style="grid-column:1/-1;font-size:12px;color:#475569;font-style:italic;">' + vacioMsg + '</div>';
            return;
        }
        urls.forEach((src, i) => {
            const wrap = document.createElement('div');
            wrap.style.cssText = 'border:1px solid #cbd5e1;border-radius:8px;padding:6px;background:#ffffff;';
            const img = document.createElement('img');
            img.src = src;
            img.alt = 'Evidencia ' + (i + 1);
            img.style.cssText = 'width:100%;height:125px;object-fit:cover;border-radius:6px;display:block;';
            wrap.appendChild(img);
            cont.appendChild(wrap);
        });
    };

    pintarGrid('hcFotosLlegada', llegadaUrls, 'Sin fotografías de recepción registradas.');
    pintarGrid('hcFotosReparacion', reparacionUrls, 'Sin fotografías posteriores a la reparación registradas.');

    modal.style.display = 'block';
    const imgs = Array.from(modal.querySelectorAll('img'));
    const esperas = imgs.map(img => new Promise(resolve => {
        if (img.complete && img.naturalWidth > 0) return resolve();
        img.addEventListener('load', () => resolve(), { once: true });
        img.addEventListener('error', () => resolve(), { once: true });
        setTimeout(resolve, 1200);
    }));
    Promise.all(esperas).then(() => {
        setTimeout(() => {
            try { window.print(); } catch (e) {}
        }, 150);
    });
};

window.cerrarHojaConformidadPos = function () {
    const modal = document.getElementById('modalHojaConformidadPos');
    if (modal) modal.style.display = 'none';
};
</script>

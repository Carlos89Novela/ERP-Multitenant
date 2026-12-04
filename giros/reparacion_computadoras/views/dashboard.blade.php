<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $configInternas['titulo_panel'] ?? 'Dashboard' }} — {{ $empresa->nombre ?? 'Taller' }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <style>
        :root {
            --taller-font: {{ $configInternas['fuente_familia'] ?? 'Inter, system-ui, -apple-system, sans-serif' }};
            --taller-primary: {{ $configInternas['color_primario'] ?? '#6366f1' }};
            --taller-accent: {{ $configInternas['color_acento'] ?? '#10b981' }};
            --taller-bg: {{ $configInternas['color_fondo'] ?? '#09090b' }};
            --taller-card: {{ $configInternas['color_tarjeta'] ?? '#111115' }};
            --taller-surface: #18181b;
            --taller-text: #f4f4f5;
            --taller-muted: #a1a1aa;
            --taller-border: #27272a;
            --taller-radius: 0.75rem;
        }
        body { font-family: var(--taller-font); background-color: var(--taller-bg); color: var(--taller-text); }
        .taller-card { background-color: var(--taller-card); border: 1px solid var(--taller-border); border-radius: var(--taller-radius); }
        .taller-surface { background-color: var(--taller-surface); border: 1px solid var(--taller-border); border-radius: var(--taller-radius); }
        .taller-input { background-color: var(--taller-surface); border: 1px solid var(--taller-border); border-radius: 0.5rem; color: var(--taller-text); }
        html, body { color-scheme: dark; }
        ::-webkit-scrollbar { width: 10px; height: 10px; }
        ::-webkit-scrollbar-track { background: var(--taller-bg); }
        ::-webkit-scrollbar-thumb {
            background: var(--taller-border);
            border-radius: 9999px;
            border: 2px solid var(--taller-bg);
        }
        ::-webkit-scrollbar-thumb:hover {
            background: var(--taller-primary);
        }
        * { scrollbar-width: thin; scrollbar-color: var(--taller-border) var(--taller-bg); }
        html, main, section, .taller-card, .taller-input { scroll-behavior: smooth; }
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
<body class="min-h-screen md:h-screen md:overflow-hidden flex flex-col md:flex-row antialiased">
    @include('taller_computadoras::partials.sidebar_taller')

    <main class="flex-1 md:h-screen md:overflow-y-auto p-6 md:p-8 space-y-6">
        @php
            $rolNotifDash = str_replace(['-', ' '], '_', mb_strtolower(trim((string) ($usuario->rol_empresa ?? ''))));
            $esGerenciaNotifDash = in_array($rolNotifDash, ['propietario', 'gerente', 'subgerente', 'sub_gerente'], true);
            $turnosSinConteoDash = $esGerenciaNotifDash
                ? \Giros\ReparacionComputadoras\Controllers\TurnosCajaTallerController::turnosPendientesConteo((int) ($usuario->empresa_id ?? 1))
                : collect();
        @endphp
        @if($esGerenciaNotifDash && $turnosSinConteoDash->isNotEmpty())
            <section class="p-4 rounded-xl border border-amber-500/50 bg-amber-950/30 text-amber-100 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-amber-300">Notificación de Control de Caja — Corte Automático sin Conteo</p>
                        <p class="text-xs mt-1">
                            Se cerró automáticamente el turno sin corte a tiempo y quedó <strong>sin conteo de dinero</strong>. Debe realizarse el conteo antes de poder abrir el siguiente turno.
                        </p>
                    </div>
                </div>
                <div class="space-y-2">
                    @foreach($turnosSinConteoDash as $tPend)
                        <form method="POST" action="{{ route('taller.computadoras.pos.turnos.conteo', ['turnoId' => $tPend->id]) }}" class="flex flex-wrap items-center justify-between gap-3 p-3 rounded-lg bg-black/30 border border-amber-500/30 text-xs">
                            @csrf
                            <div>
                                <span class="font-mono font-bold text-amber-300">{{ $tPend->folio_turno }}</span>
                                <span class="mx-1">·</span>
                                <span>{{ $tPend->nombre_turno }}</span>
                                <span class="mx-1">·</span>
                                <span>Esperado: <strong>${{ number_format((float) ($tPend->efectivo_esperado_cierre ?? 0), 2) }}</strong></span>
                            </div>
                            <div class="flex items-center gap-2">
                                <input type="number" step="0.01" min="0" name="efectivo_contado" required placeholder="Efectivo contado ($)" class="taller-input px-2.5 py-1.5 w-40 font-mono">
                                <button type="submit" class="px-3 py-1.5 rounded-lg font-semibold text-black bg-amber-400 hover:bg-amber-300 transition">
                                    Registrar conteo
                                </button>
                            </div>
                        </form>
                    @endforeach
                </div>
            </section>
        @endif
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold">{{ $configInternas['titulo_panel'] ?? 'Panel de Control — Reparación de Computadoras' }}</h1>
                <p class="text-xs mt-1" style="color: var(--taller-muted);">
                    {{ ($configInternas['subtitulo_panel'] ?? '') !== '' ? $configInternas['subtitulo_panel'] : ('Sesión activa como ' . $usuario->email . ' (' . $usuario->rol_empresa . ')') }}
                </p>
            </div>
            <div class="text-xs font-mono px-3 py-1.5 rounded-lg taller-surface" style="color: var(--taller-accent);">
                Periodo: {{ $filtrosPeriodo['etiqueta'] }}
            </div>
        </header>

        @if(($configInternas['mostrar_metricas'] ?? true))
            <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="taller-card p-5">
                    <p class="text-xs" style="color: var(--taller-muted);">Órdenes en proceso</p>
                    <p class="text-3xl font-bold mt-2">{{ $metricas['ordenes_abiertas'] }}</p>
                </div>
                <div class="taller-card p-5">
                    <p class="text-xs" style="color: var(--taller-muted);">Listas para entrega</p>
                    <p class="text-3xl font-bold mt-2" style="color: var(--taller-accent);">{{ $metricas['ordenes_listas'] }}</p>
                </div>
                <div class="taller-card p-5">
                    <p class="text-xs" style="color: var(--taller-muted);">Tiempo prom. solución</p>
                    <p class="text-3xl font-bold mt-2">{{ $analitica['promedio_horas_solucion'] }}<span class="text-sm font-normal ml-1" style="color: var(--taller-muted);">hrs</span></p>
                </div>
                <div class="taller-card p-5">
                    <p class="text-xs" style="color: var(--taller-muted);">Equipo de trabajo activo</p>
                    <p class="text-3xl font-bold mt-2">{{ $metricas['equipo_activo'] }}</p>
                </div>
            </section>
        @endif

        {{-- Filtro de sucursal (solo propietario) y periodo --}}
        

        @php
    $rolLimpioDash = str_replace(['-', ' '], '_', mb_strtolower(trim((string) ($usuario->rol_empresa ?? ''))));
    $puedeVerGraficasDash = in_array($rolLimpioDash, ['propietario', 'gerente', 'subgerente', 'sub_gerente', 'admin', 'administrador'], true);
@endphp
        {{-- Pestañas de navegación interna del Dashboard: Gráficos y Órdenes --}}
        <div class="flex flex-wrap items-center gap-2 text-xs">
            @if($puedeVerGraficasDash)
                <button type="button" id="btnTabDashGraficos" onclick="cambiarTabDashboard('graficos')" class="px-4 py-2 rounded-lg font-semibold text-white transition" style="background-color: var(--taller-primary);">
                    Gráficos y Métricas
                </button>
            @endif
            @if(($configInternas['mostrar_ultimas_ordenes'] ?? true))
                <button type="button" id="btnTabDashOrdenes" onclick="cambiarTabDashboard('ordenes')" class="px-4 py-2 rounded-lg font-semibold transition taller-surface border" style="border-color: var(--taller-border);">
                    Órdenes ({{ $ultimasOrdenes->count() }})
                </button>
            @endif
        </div>

        @if($puedeVerGraficasDash)
        {{-- Pestaña 1: Gráficas operativas (Servicios, Productos, Técnicos, Tiempos y Garantías/Devoluciones) --}}
        <section id="panelTabDashGraficos" class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="taller-card p-4 lg:col-span-2">
                <form method="GET" action="{{ route('taller.computadoras.dashboard') }}" class="flex flex-wrap items-end gap-3">
                    @if($esPropietario)
                        <div>
                            <label class="block text-xs mb-1" style="color: var(--taller-muted);">Sucursal</label>
                            <select name="sucursal_id" class="rounded-lg border px-3 py-1.5 text-xs taller-surface" style="border-color: var(--taller-border);">
                                <option value="">Todas las sucursales</option>
                                @foreach($sucursales as $suc)
                                    <option value="{{ $suc->id }}" @selected((string) ($filtroSucursal ?? '') === (string) $suc->id)>
                                        {{ $suc->nombre ?? ('Sucursal #' . $suc->id) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div>
                        <label class="block text-xs mb-1" style="color: var(--taller-muted);">Rango desde</label>
                        <input type="date" name="fecha_inicio" value="{{ $filtrosPeriodo['fecha_inicio'] ?? '' }}" class="rounded-lg border px-3 py-1.5 text-xs taller-surface" style="border-color: var(--taller-border);">
                    </div>
                    <div>
                        <label class="block text-xs mb-1" style="color: var(--taller-muted);">Rango hasta</label>
                        <input type="date" name="fecha_fin" value="{{ $filtrosPeriodo['fecha_fin'] ?? '' }}" class="rounded-lg border px-3 py-1.5 text-xs taller-surface" style="border-color: var(--taller-border);">
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="submit" class="px-4 py-1.5 rounded-lg text-xs font-semibold text-white transition hover:opacity-90" style="background-color: var(--taller-primary);">
                            Aplicar
                        </button>
                        <a href="{{ route('taller.computadoras.dashboard') }}" class="px-3 py-1.5 rounded-lg text-xs font-medium taller-surface border hover:opacity-90" style="border-color: var(--taller-border);">
                            Limpiar
                        </a>
                    </div>
                </form>
            </div>
            <div class="taller-card p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold">Servicios más y menos solicitados</h2>
                    <span class="text-[11px] font-mono" style="color: var(--taller-muted);">{{ $analitica['total_ordenes_periodo'] }} órdenes</span>
                </div>
                <div class="h-56">
                    <canvas id="chartServicios"></canvas>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs pt-1 border-t" style="border-color: var(--taller-border);">
                    <div>
                        <span class="font-semibold" style="color: var(--taller-accent);">Más solicitados:</span>
                        @forelse ($analitica['servicios_mas'] as $sName => $sCnt)
                            <div class="truncate">{{ $sName }} <span class="font-mono">({{ $sCnt }})</span></div>
                        @empty
                            <div style="color: var(--taller-muted);">Sin datos</div>
                        @endforelse
                    </div>
                    <div>
                        <span class="font-semibold text-amber-300">Menos solicitados:</span>
                        @forelse ($analitica['servicios_menos'] as $sName => $sCnt)
                            <div class="truncate">{{ $sName }} <span class="font-mono">({{ $sCnt }})</span></div>
                        @empty
                            <div style="color: var(--taller-muted);">Sin datos</div>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="taller-card p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold">Productos más y menos solicitados (POS)</h2>
                    <span class="text-[11px] font-mono" style="color: var(--taller-muted);">Unidades</span>
                </div>
                <div class="h-56">
                    <canvas id="chartProductos"></canvas>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs pt-1 border-t" style="border-color: var(--taller-border);">
                    <div>
                        <span class="font-semibold" style="color: var(--taller-accent);">Más solicitados:</span>
                        @forelse ($analitica['productos_mas'] as $pName => $pCnt)
                            <div class="truncate">{{ $pName }} <span class="font-mono">({{ $pCnt }})</span></div>
                        @empty
                            <div style="color: var(--taller-muted);">Sin ventas en el periodo</div>
                        @endforelse
                    </div>
                    <div>
                        <span class="font-semibold text-amber-300">Menos solicitados:</span>
                        @forelse ($analitica['productos_menos'] as $pName => $pCnt)
                            <div class="truncate">{{ $pName }} <span class="font-mono">({{ $pCnt }})</span></div>
                        @empty
                            <div style="color: var(--taller-muted);">Sin ventas en el periodo</div>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="taller-card p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold">Servicios por técnico en el periodo</h2>
                    <span class="text-[11px] font-mono" style="color: var(--taller-muted);">Órdenes asignadas</span>
                </div>
                <div class="h-56">
                    <canvas id="chartTecnicos"></canvas>
                </div>
            </div>

            <div class="taller-card p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold">Tiempos de solución de servicios (horas)</h2>
                    <span class="text-[11px] font-mono" style="color: var(--taller-accent);">Prom: {{ $analitica['promedio_horas_solucion'] }} hrs</span>
                </div>
                <div class="h-56">
                    <canvas id="chartTiempos"></canvas>
                </div>
            </div>

            <div class="taller-card p-5 space-y-3 lg:col-span-2">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold">Garantías y devoluciones en el periodo</h2>
                    <span class="text-[11px] font-mono" style="color: var(--taller-accent);">Total: {{ $analitica['total_garantias_devoluciones'] ?? 0 }}</span>
                </div>
                <div class="h-56">
                    <canvas id="chartGarantiasDevoluciones"></canvas>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs pt-1 border-t" style="border-color: var(--taller-border);">
                    @foreach (($analitica['garantias_devoluciones'] ?? []) as $gdLabel => $gdVal)
                        <div class="flex items-center justify-between px-2 py-1 rounded taller-surface">
                            <span style="color: var(--taller-muted);">{{ $gdLabel }}</span>
                            <span class="font-mono font-bold">{{ $gdVal }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
        @endif

        {{-- Pestaña 2: Órdenes de servicio --}}
        @if(($configInternas['mostrar_ultimas_ordenes'] ?? true))
            <section id="panelTabDashOrdenes" class="space-y-4 hidden">
                <div class="taller-card p-4">
                    <form method="GET" action="{{ route('taller.computadoras.dashboard') }}" class="flex flex-wrap items-end gap-3">
                        <input type="hidden" name="tab" value="ordenes">
                        @if($esPropietario)
                            <div>
                                <label class="block text-xs mb-1" style="color: var(--taller-muted);">Sucursal</label>
                                <select name="sucursal_id" class="rounded-lg border px-3 py-1.5 text-xs taller-surface" style="border-color: var(--taller-border);">
                                    <option value="">Todas las sucursales</option>
                                    @foreach($sucursales as $suc)
                                        <option value="{{ $suc->id }}" @selected((string) ($filtroSucursal ?? '') === (string) $suc->id)>
                                            {{ $suc->nombre ?? ('Sucursal #' . $suc->id) }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        <div>
                            <label class="block text-xs mb-1" style="color: var(--taller-muted);">Rango desde</label>
                            <input type="date" name="fecha_inicio" value="{{ $filtrosPeriodo['fecha_inicio'] ?? '' }}" class="rounded-lg border px-3 py-1.5 text-xs taller-surface" style="border-color: var(--taller-border);">
                        </div>
                        <div>
                            <label class="block text-xs mb-1" style="color: var(--taller-muted);">Rango hasta</label>
                            <input type="date" name="fecha_fin" value="{{ $filtrosPeriodo['fecha_fin'] ?? '' }}" class="rounded-lg border px-3 py-1.5 text-xs taller-surface" style="border-color: var(--taller-border);">
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="submit" class="px-4 py-1.5 rounded-lg text-xs font-semibold text-white transition hover:opacity-90" style="background-color: var(--taller-primary);">
                                Aplicar
                            </button>
                            <a href="{{ route('taller.computadoras.dashboard', ['tab' => 'ordenes']) }}" class="px-3 py-1.5 rounded-lg text-xs font-medium taller-surface border hover:opacity-90" style="border-color: var(--taller-border);">
                                Limpiar
                            </a>
                        </div>
                    </form>
                </div>
                <div class="taller-card p-5 space-y-4">
                <h2 class="text-base font-semibold">Últimas órdenes de servicio</h2>
                @if($ultimasOrdenes->isEmpty())
                    <p class="text-xs" style="color: var(--taller-muted);">
                        Aún no hay órdenes registradas en este taller.
                    </p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b" style="border-color: var(--taller-border); color: var(--taller-muted);">
                                    <th class="py-2 pr-3">Folio</th>
                                    <th class="py-2 pr-3">Cliente</th>
                                    <th class="py-2 pr-3">Equipo</th>
                                    <th class="py-2 pr-3">Estado</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y" style="border-color: var(--taller-border);">
                                @php
                                    $badgeEstado = function (?string $est): array {
                                        $k = mb_strtolower(trim((string) $est));
                                        return match (true) {
                                            str_contains($k, 'recep') || str_contains($k, 'recibid') => ['bg' => 'rgba(59, 130, 246, 0.16)', 'border' => 'rgba(59, 130, 246, 0.45)', 'text' => '#93c5fd'],
                                            str_contains($k, 'diagn') => ['bg' => 'rgba(245, 158, 11, 0.16)', 'border' => 'rgba(245, 158, 11, 0.45)', 'text' => '#fcd34d'],
                                            str_contains($k, 'repar') || str_contains($k, 'proceso') => ['bg' => 'rgba(139, 92, 246, 0.16)', 'border' => 'rgba(139, 92, 246, 0.45)', 'text' => '#c4b5fd'],
                                            str_contains($k, 'listo') || str_contains($k, 'lista') => ['bg' => 'rgba(16, 185, 129, 0.16)', 'border' => 'rgba(16, 185, 129, 0.45)', 'text' => '#6ee7b7'],
                                            str_contains($k, 'entreg') => ['bg' => 'rgba(100, 116, 139, 0.18)', 'border' => 'rgba(148, 163, 184, 0.45)', 'text' => '#cbd5e1'],
                                            str_contains($k, 'cancel') => ['bg' => 'rgba(239, 68, 68, 0.16)', 'border' => 'rgba(239, 68, 68, 0.45)', 'text' => '#fca5a5'],
                                            default => ['bg' => 'rgba(99, 102, 241, 0.16)', 'border' => 'rgba(99, 102, 241, 0.45)', 'text' => '#a5b4fc'],
                                        };
                                    };
                                @endphp
                                @foreach($ultimasOrdenes as $orden)
                                    <tr>
                                        <td class="py-2.5 pr-3 font-mono">{{ $orden->folio ?? ('#' . $orden->id) }}</td>
                                        <td class="py-2.5 pr-3">{{ $orden->cliente_nombre ?? '—' }}</td>
                                        <td class="py-2.5 pr-3">{{ $orden->equipo_tipo ?? $orden->equipo ?? '—' }}</td>
                                        <td class="py-2.5 pr-3">@php $stDash = $badgeEstado($orden->estado ?? 'recibida'); @endphp<span class="inline-block text-[11px] font-semibold uppercase px-2 py-0.5 rounded border" style="background-color: {{ $stDash['bg'] }}; border-color: {{ $stDash['border'] }}; color: {{ $stDash['text'] }};">{{ $orden->estado ?? 'recibida' }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
                </div>
            </section>
        @endif
    </main>

    <script>
    function cambiarTabDashboard(tab) {
        const panelGraf = document.getElementById('panelTabDashGraficos');
        const panelOrd = document.getElementById('panelTabDashOrdenes');
        const btnGraf = document.getElementById('btnTabDashGraficos');
        const btnOrd = document.getElementById('btnTabDashOrdenes');
        const rootStyle = getComputedStyle(document.documentElement);
        const primary = (rootStyle.getPropertyValue('--taller-primary') || '#6366f1').trim();

        const esOrdenes = tab === 'ordenes' && panelOrd;
        if (panelGraf) panelGraf.classList.toggle('hidden', Boolean(esOrdenes));
        if (panelOrd) panelOrd.classList.toggle('hidden', !esOrdenes);

        if (btnGraf) {
            btnGraf.style.backgroundColor = !esOrdenes ? primary : '';
            btnGraf.classList.toggle('text-white', !esOrdenes);
            btnGraf.classList.toggle('taller-surface', Boolean(esOrdenes));
        }
        if (btnOrd) {
            btnOrd.style.backgroundColor = esOrdenes ? primary : '';
            btnOrd.classList.toggle('text-white', Boolean(esOrdenes));
            btnOrd.classList.toggle('taller-surface', !esOrdenes);
        }
    }

    (function () {
        const puedeVerGraficas = @json($puedeVerGraficasDash);
            const paramsTab = new URLSearchParams(window.location.search);
            if (!puedeVerGraficas && typeof cambiarTabDashboard === 'function') {
                cambiarTabDashboard('ordenes');
            }
        if (paramsTab.get('tab') === 'ordenes' && typeof cambiarTabDashboard === 'function') {
            cambiarTabDashboard('ordenes');
        }

        if (typeof Chart === 'undefined') return;

        const rootStyle = getComputedStyle(document.documentElement);
        const primaryColor = (rootStyle.getPropertyValue('--taller-primary') || '#6366f1').trim();
        const accentColor = (rootStyle.getPropertyValue('--taller-accent') || '#10b981').trim();
        const mutedColor = '#a1a1aa';
        const gridColor = 'rgba(161, 161, 170, 0.14)';

        const paletaBase = [
            primaryColor,
            accentColor,
            '#f59e0b',
            '#38bdf8',
            '#ec4899',
            '#a855f7',
            '#14b8a6',
            '#fb7185',
            '#eab308',
            '#60a5fa'
        ];

        function paletaDinamica(cantidad) {
            const total = Math.max(1, Number(cantidad) || 1);
            const colores = [];
            for (let i = 0; i < total; i++) {
                if (i < paletaBase.length) {
                    colores.push(paletaBase[i]);
                } else {
                    const hue = (i * 137.508) % 360;
                    colores.push('hsl(' + Math.round(hue) + ', 72%, 56%)');
                }
            }
            return colores;
        }

        const baseOpts = {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                x: { ticks: { color: mutedColor, font: { size: 10 } }, grid: { color: gridColor } },
                y: { beginAtZero: true, ticks: { color: mutedColor, font: { size: 10 } }, grid: { color: gridColor } }
            }
        };

        function crearGraficaBarras(canvasId, mapaDatos, etiquetaFallback, labelSerie) {
            const canvas = document.getElementById(canvasId);
            if (!canvas) return;
            const keys = Object.keys(mapaDatos || {});
            const labels = keys.length ? keys : [etiquetaFallback];
            const valores = keys.length ? keys.map(k => Number(mapaDatos[k] ?? 0)) : [0];

            new Chart(canvas, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: labelSerie,
                        data: valores,
                        backgroundColor: paletaDinamica(labels.length),
                        borderRadius: 6
                    }]
                },
                options: baseOpts
            });
        }

        const srvMas = @json($analitica['servicios_mas'] ?? []);
        const srvMenos = @json($analitica['servicios_menos'] ?? []);
        const srvMapa = {};
        Object.keys(srvMas).forEach(k => { srvMapa[k] = srvMas[k]; });
        Object.keys(srvMenos).forEach(k => { if (!(k in srvMapa)) srvMapa[k] = srvMenos[k]; });
        crearGraficaBarras('chartServicios', srvMapa, 'Sin datos', 'Solicitudes');

        const prodMas = @json($analitica['productos_mas'] ?? []);
        const prodMenos = @json($analitica['productos_menos'] ?? []);
        const prodMapa = {};
        Object.keys(prodMas).forEach(k => { prodMapa[k] = prodMas[k]; });
        Object.keys(prodMenos).forEach(k => { if (!(k in prodMapa)) prodMapa[k] = prodMenos[k]; });
        crearGraficaBarras('chartProductos', prodMapa, 'Sin ventas', 'Unidades');

        crearGraficaBarras('chartTecnicos', @json($analitica['tecnicos_conteo'] ?? []), 'Sin asignar', 'Servicios asignados');
        crearGraficaBarras('chartTiempos', @json($analitica['promedios_por_servicio'] ?? []), 'Sin entregas con fecha', 'Promedio horas solución');
        crearGraficaBarras('chartGarantiasDevoluciones', @json($analitica['garantias_devoluciones'] ?? []), 'Garantías de servicio', 'Registros en periodo');
    })();
</script>
</body>
</html>
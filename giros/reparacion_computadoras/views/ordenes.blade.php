<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Órdenes solicitadas — {{ $empresa->nombre ?? 'Taller' }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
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
        body { font-family: var(--taller-font); background-color: var(--taller-bg); color: var(--taller-text); color-scheme: dark; }
        .taller-card { background-color: var(--taller-card); border: 1px solid var(--taller-border); border-radius: var(--taller-radius); }
        .taller-surface { background-color: var(--taller-surface); border: 1px solid var(--taller-border); border-radius: var(--taller-radius); }
        .taller-input { background-color: var(--taller-surface); border: 1px solid var(--taller-border); border-radius: 0.5rem; color: var(--taller-text); }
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
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold">Órdenes solicitadas ({{ count($ordenes) }})</h1>
                <p class="text-xs mt-1" style="color: var(--taller-muted);">
                    Selecciona una orden o usa <strong>Administrar / Seguir</strong> para documentar el seguimiento de la orden y del equipo · Rol: <strong class="uppercase">{{ $usuario->rol_empresa }}</strong>
                </p>
            </div>
        </header>

        @if(session('status'))
            <div class="taller-card p-4 text-xs font-medium" style="border-color: var(--taller-accent); color: var(--taller-accent);">
                {{ session('status') }}
            </div>
        @endif

        @if(session('error'))
            <div class="taller-card p-4 text-xs font-medium border-red-500 text-red-400">
                {{ session('error') }}
            </div>
        @endif

        <form method="GET" action="{{ route('taller.computadoras.ordenes') }}" class="taller-card p-4 grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
                <label class="block text-xs mb-1" style="color: var(--taller-muted);">Buscar folio, cliente, equipo o servicio</label>
                <input type="text" name="q" value="{{ $busqueda }}" placeholder="Ej. ORD-, Laptop, Dell..." class="w-full px-3 py-2 taller-input text-xs">
            </div>
            <div>
                <label class="block text-xs mb-1" style="color: var(--taller-muted);">Filtrar por estado</label>
                <select name="estado" class="w-full px-3 py-2 taller-input text-xs">
                    <option value="">Todos los estados</option>
                    <option value="Recepción" {{ $filtroEstado === 'Recepción' ? 'selected' : '' }}>Recepción</option>
                    <option value="Diagnóstico" {{ $filtroEstado === 'Diagnóstico' ? 'selected' : '' }}>Diagnóstico</option>
                    <option value="En espera de autorización" {{ $filtroEstado === 'En espera de autorización' ? 'selected' : '' }}>En espera de autorización</option>
                    <option value="En reparación" {{ $filtroEstado === 'En reparación' ? 'selected' : '' }}>En reparación</option>
                    <option value="En pruebas" {{ $filtroEstado === 'En pruebas' ? 'selected' : '' }}>En pruebas</option>
                    <option value="Listo para entrega" {{ $filtroEstado === 'Listo para entrega' ? 'selected' : '' }}>Listo para entrega</option>
                    <option value="Entregado" {{ $filtroEstado === 'Entregado' ? 'selected' : '' }}>Entregado</option>
                    <option value="Cancelada" {{ $filtroEstado === 'Cancelada' ? 'selected' : '' }}>Cancelada</option>
                                            <option value="en_garantia" @selected(($filtroEstado ?? '') === 'en_garantia')>En garantía</option>
                            <option value="entregado_por_garantia" @selected(($filtroEstado ?? '') === 'entregado_por_garantia')>Entregado por garantía</option>
                            </select>
            </div>
            <div class="flex items-end gap-2">
                @if(!empty($esPropietario) && !empty($sucursales))
    <div>
        <label class="block text-xs mb-1" style="color: var(--taller-muted);">Sucursal</label>
        <select name="sucursal_id" class="px-3 py-2 rounded-lg text-sm" style="background: rgba(15, 23, 42, 0.85); border: 1px solid rgba(148, 163, 184, 0.25); color: #e2e8f0;">
            <option value="">Todas las sucursales</option>
            @foreach($sucursales as $suc)
                <option value="{{ $suc['id'] }}" {{ (string)($filtroSucursal ?? '') === (string)$suc['id'] ? 'selected' : '' }}>
                    {{ $suc['nombre'] }}
                </option>
            @endforeach
        </select>
    </div>
@endif
<button type="submit" class="px-4 py-2 text-xs font-semibold rounded-lg" style="background-color: var(--taller-primary); color: #fff;">
                    Filtrar
                </button>
                <a href="{{ route('taller.computadoras.ordenes') }}" class="px-4 py-2 text-xs font-medium taller-surface">
                    Limpiar
                </a>
            
                            
                        </div>
        </form>

        @if(empty($ordenes))
            <div class="taller-card p-6 text-sm" style="color: var(--taller-muted);">
                No hay órdenes solicitadas que coincidan con el filtro actual.
            </div>
        @else
            @php
                $badgeEstado = function (?string $est): array {
                    $k = mb_strtolower(trim((string) $est));
                    return match (true) {
                        str_contains($k, 'recep') || str_contains($k, 'recibid') => ['bg' => 'rgba(59, 130, 246, 0.16)', 'border' => 'rgba(59, 130, 246, 0.45)', 'text' => '#93c5fd'],
                        str_contains($k, 'diagn') => ['bg' => 'rgba(245, 158, 11, 0.16)', 'border' => 'rgba(245, 158, 11, 0.45)', 'text' => '#fcd34d'],
                        str_contains($k, 'espera') => ['bg' => 'rgba(14, 165, 233, 0.16)', 'border' => 'rgba(14, 165, 233, 0.45)', 'text' => '#7dd3fc'],
                        str_contains($k, 'repar') || str_contains($k, 'proceso') => ['bg' => 'rgba(139, 92, 246, 0.16)', 'border' => 'rgba(139, 92, 246, 0.45)', 'text' => '#c4b5fd'],
                        str_contains($k, 'listo') || str_contains($k, 'lista') => ['bg' => 'rgba(16, 185, 129, 0.16)', 'border' => 'rgba(16, 185, 129, 0.45)', 'text' => '#6ee7b7'],
                        str_contains($k, 'entreg') => ['bg' => 'rgba(100, 116, 139, 0.18)', 'border' => 'rgba(148, 163, 184, 0.45)', 'text' => '#cbd5e1'],
                        str_contains($k, 'cancel') => ['bg' => 'rgba(239, 68, 68, 0.16)', 'border' => 'rgba(239, 68, 68, 0.45)', 'text' => '#fca5a5'],
                        default => ['bg' => 'rgba(99, 102, 241, 0.16)', 'border' => 'rgba(99, 102, 241, 0.45)', 'text' => '#a5b4fc'],
                    };
                };
            @endphp

            <div class="space-y-3">
                @foreach($ordenes as $orden)
                    @php
                        $stStyle = $badgeEstado($orden['estado'] ?? '');
                        $slugRuta = request()->route('slug') ?? ($orden['empresa_slug'] ?? ($orden['slug'] ?? null));
                        $urlDetalle = $slugRuta
                            ? route('taller.computadoras.slug.ordenes.ver', ['slug' => $slugRuta, 'folio' => $orden['folio']])
                            : route('taller.computadoras.ordenes.ver', ['folio' => $orden['folio']]);
                        $asigListaActual = $orden['asignado_a_id'] ?? null;
                    @endphp
                    <div class="taller-card p-5 space-y-3 hover:border-indigo-500/50 transition">
                        <div class="flex flex-wrap items-center justify-between gap-4">
                            <a href="{{ $urlDetalle }}" class="flex-1 min-w-[260px] space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-xs px-2 py-0.5 rounded" style="background-color: var(--taller-surface); color: var(--taller-accent);">
                                        {{ $orden['folio'] }}
                                    </span>
                                    <span class="text-xs font-semibold uppercase px-2.5 py-0.5 rounded border" style="background-color: {{ $stStyle['bg'] }}; border-color: {{ $stStyle['border'] }}; color: {{ $stStyle['text'] }};">
                                        {{ $orden['estado'] }}
                                    </span>
                                    @if(!empty($orden['servicio']))
                                        <span class="text-xs" style="color: var(--taller-muted);">· {{ $orden['servicio'] }}</span>
                                    @endif
                                </div>
                                <h2 class="text-base font-bold pt-1">{{ $orden['equipo'] }}</h2>
                                <p class="text-xs" style="color: var(--taller-muted);">
                                    Cliente: <strong style="color: var(--taller-text);">{{ $orden['cliente_nombre'] }}</strong> <span class="text-xs px-2 py-0.5 rounded" style="background: rgba(56, 189, 248, 0.14); color: #7dd3fc;">Sucursal: {{ $orden['sucursal_nombre'] ?? 'Sucursal Matriz' }}</span>
                                    @if(!empty($orden['falla'])) · {{ $orden['falla'] }} @endif
                                    · Actualizado: {{ $orden['actualizado_en'] }}
                                </p>
                            </a>

                            @php
                                $fechaRegOrd = (string) ($orden['creado_en'] ?? ($orden['fecha_creacion'] ?? ($orden['created_at'] ?? ($orden['fecha'] ?? ''))));
                                if ($fechaRegOrd === '' && !empty($orden['historial'][0]['fecha'])) {
                                    $fechaRegOrd = (string) $orden['historial'][0]['fecha'];
                                }
                                if ($fechaRegOrd === '') {
                                    $fechaRegOrd = (string) ($orden['actualizado_en'] ?? '');
                                }
                            @endphp
                            <div class="flex flex-col items-end gap-1 shrink-0">
                                @if($fechaRegOrd !== '')
                                    <span class="text-[11px]" style="color: var(--taller-muted);">Registrada: {{ $fechaRegOrd }}</span>
                                @endif
                                <div class="flex items-center gap-3">
                                    @if(isset($orden['costo_estimado']) && $orden['costo_estimado'] !== null && $orden['costo_estimado'] !== '')
                                        <span class="text-xs font-semibold px-2.5 py-1 rounded taller-surface">
                                            ${{ number_format((float) $orden['costo_estimado'], 2) }}
                                        </span>
                                    @endif
                                    <a href="{{ $urlDetalle }}" class="px-4 py-2 text-xs font-semibold rounded-lg" style="background-color: var(--taller-primary); color: #fff;">
                                        Administrar / Seguir
                                    </a>
                                </div>
                            </div>
                        </div>

                        <div class="pt-3 flex flex-wrap items-center justify-between gap-3" style="border-top: 1px solid rgba(255,255,255,0.08);">
                            <div class="text-xs flex items-center gap-2" style="color: var(--taller-muted);">
                                <span>Responsable asignado:</span>
                                <span class="px-2 py-0.5 rounded font-medium" style="background-color: var(--taller-surface); color: var(--taller-text);">
                                    {{ $orden['asignado_a_nombre'] ?? 'Sin asignar' }}
                                </span>
                            </div>

                            <form method="POST" action="{{ route('taller.computadoras.ordenes.actualizar', $orden['folio']) }}" class="flex items-center gap-2">
                                @csrf
                                <input type="hidden" name="estado" value="{{ $orden['estado'] ?? 'Recepción' }}">
                                <input type="hidden" name="solo_asignacion" value="1">
                                <select name="asignado_a_id" class="px-3 py-1.5 taller-input text-xs min-w-[230px]">
                                    <option value="">Sin asignar</option>
                                    @php
                                        $sucOrdActual = $orden['sucursal_id'] ?? null;
                                        $personalMismaSucursal = array_values(array_filter(($equipoTrabajo ?? []), function ($m) use ($sucOrdActual) {
                                            $sucM = $m['sucursal_id'] ?? null;
                                            if ($sucOrdActual === null) {
                                                return true;
                                            }
                                            return $sucM !== null && (int) $sucM === (int) $sucOrdActual;
                                        }));
                                    @endphp
                                    @foreach($personalMismaSucursal as $miembro)
                                        <option value="{{ $miembro['id'] }}" {{ (int) $asigListaActual === (int) $miembro['id'] ? 'selected' : '' }}>
                                            {{ $miembro['name'] }} ({{ strtoupper($miembro['rol_empresa']) }})
                                        </option>
                                    @endforeach
                                </select>
                                <button type="submit" class="px-3.5 py-1.5 rounded-lg text-xs font-semibold text-white cursor-pointer" style="background-color: var(--taller-accent);">
                                    Asignar
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

    </main>
</body>
</html>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Personalizar Correos por Sucursal — {{ $empresa->nombre ?? 'Taller' }}</title>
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
        body { font-family: var(--taller-font); background-color: var(--taller-bg); color: var(--taller-text); }
        .taller-card { background-color: var(--taller-card); border: 1px solid var(--taller-border); border-radius: var(--taller-radius); }
        .taller-surface { background-color: var(--taller-surface); border: 1px solid var(--taller-border); border-radius: var(--taller-radius); }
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
<body class="min-h-screen antialiased">
<div class="min-h-screen flex flex-col md:flex-row">
    @include('taller_computadoras::partials.sidebar_taller')
    <main class="flex-1 min-w-0 p-5 md:p-8 overflow-y-auto">
    <div class="max-w-6xl mx-auto space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4 border-b pb-4" style="border-color: var(--taller-border);">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-wider" style="color: var(--taller-accent);">
                EXCLUSIVO PROPIETARIO — DOMINIO FIJO {{ $dominio ?? "canodevops.local" }}
            </p>
            <h1 class="text-2xl font-bold">Personalizar Correos de Usuarios por Sucursal</h1>
            <p class="text-xs mt-1" style="color: var(--taller-muted);">
                Puedes personalizar el correo de cada usuario sin modificar su rol ni el dominio {{ $dominio ?? "canodevops.local" }}.
            </p>
        </div>
        <a href="{{ route('taller.computadoras.dashboard') }}" class="px-3 py-2 rounded-lg text-xs taller-surface hover:opacity-90">← Dashboard</a>
    </div>

    @if (session('success'))
        <div class="rounded-lg border border-emerald-500/50 bg-emerald-950/40 px-4 py-3 text-sm text-emerald-200">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-lg border border-rose-500/50 bg-rose-950/40 px-4 py-3 text-sm text-rose-200">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

        <div class="taller-card p-4">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
            <div class="md:col-span-6">
                <label for="filtroPrefijoCorreo" class="block text-xs mb-1" style="color: var(--taller-muted);">
                    Buscar por antes del &#64; (o nombre / correo / rol)
                </label>
                <input
                    type="text"
                    id="filtroPrefijoCorreo"
                    placeholder="Ej. gerente.taller, tecnico.suc-norte, Carlos..."
                    class="w-full px-3 py-2 rounded-lg text-xs font-mono focus:outline-none"
                    style="background-color: var(--taller-surface); border: 1px solid var(--taller-border); color: var(--taller-text);"
                >
            </div>
            <div class="md:col-span-4">
                <label for="filtroSucursalCorreo" class="block text-xs mb-1" style="color: var(--taller-muted);">
                    Sucursal
                </label>
                <select
                    id="filtroSucursalCorreo"
                    class="w-full px-3 py-2 rounded-lg text-xs focus:outline-none"
                    style="background-color: var(--taller-surface); border: 1px solid var(--taller-border); color: var(--taller-text);"
                >
                    <option value="">Todas las sucursales</option>
                    @foreach (($sucursales ?? []) as $sucFiltro)
                        <option value="{{ $sucFiltro->id }}">#{{ $sucFiltro->id }} — {{ $sucFiltro->nombre }}</option>
                    @endforeach
                    <option value="sin_sucursal">Matriz / General</option>
                </select>
            </div>
            <div class="md:col-span-2 flex items-center justify-between md:justify-end gap-2">
                <button
                    type="button"
                    id="btnLimpiarFiltroCorreo"
                    class="px-3 py-2 rounded-lg text-xs font-semibold taller-surface hover:opacity-90"
                >
                    Limpiar
                </button>
                <span id="contadorCorreosVisibles" class="text-xs font-mono" style="color: var(--taller-muted);"></span>
            </div>
        </div>
    </div>
<div id="cardTablaCorreos" class="taller-card p-5">
        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-xs">
                <thead class="border-b uppercase" style="border-color: var(--taller-border); color: var(--taller-muted);">
                    <tr>
                        <th class="py-2.5 pr-3">Sucursal (ID)</th>
                        <th class="py-2.5 px-3">Usuario</th>
                        <th class="py-2.5 px-3">Rol (fijo)</th>
                        <th class="py-2.5 px-3">Correo actual</th>
                        <th class="py-2.5 pl-3">Nuevo correo ({{ $dominio ?? "canodevops.local" }})</th>
                    </tr>
                </thead>
                <tbody id="tbodyCorreosSucursales" class="divide-y" style="border-color: var(--taller-border);">
                    @foreach ($usuarios as $u)
                        @php
                            $suc = $u->sucursal_id ? ($sucursales[$u->sucursal_id] ?? null) : null;
                            $localActual = str_contains((string) $u->email, '@') ? explode('@', (string) $u->email, 2)[0] : $u->email;
                        @endphp
                        <tr class="fila-correo-sucursal" data-sucursal-id="{{ $u->sucursal_id ? (string) $u->sucursal_id : 'sin_sucursal' }}" data-prefijo="{{ strtolower((string) $localActual) }}" data-buscar="{{ strtolower(trim((string) $u->name . ' ' . (string) $u->email . ' ' . (string) $u->rol_empresa)) }}">
                            <td class="py-3 pr-3 font-mono">
                                @if ($u->sucursal_id)
                                    #{{ $u->sucursal_id }} — {{ $suc?->nombre ?? 'Sucursal' }}
                                @else
                                    Matriz / General
                                @endif
                            </td>
                            <td class="py-3 px-3 font-medium">{{ $u->name }}</td>
                            <td class="py-3 px-3 uppercase font-semibold" style="color: var(--taller-accent);">{{ $u->rol_empresa }}</td>
                            <td class="py-3 px-3 font-mono">{{ $u->email }}</td>
                            <td class="py-3 pl-3">
                                <form method="POST" action="{{ route('taller.computadoras.correos.actualizar', $u->id) }}" class="flex items-center gap-2">
                                    @csrf
                                    <div class="flex items-center rounded-lg overflow-hidden border" style="border-color: var(--taller-border); background-color: var(--taller-surface);">
                                        <input
                                            type="text"
                                            name="correo_o_usuario"
                                            value="{{ $localActual }}"
                                            required
                                            class="px-2.5 py-1.5 bg-transparent text-xs font-mono w-44 focus:outline-none"
                                        >
                                        <span class="px-2 py-1.5 text-xs font-mono border-l" style="border-color: var(--taller-border); color: var(--taller-muted);">{{ $dominio ?? "canodevops.local" }}</span>
                                    </div>
                                    <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold" style="background-color: var(--taller-primary); color: #fff;">
                                        Guardar
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
    </div>
</div>
<script>
(function () {
    const inputPrefijo = document.getElementById('filtroPrefijoCorreo');
    const selectSucursal = document.getElementById('filtroSucursalCorreo');
    const btnLimpiar = document.getElementById('btnLimpiarFiltroCorreo');
    const contador = document.getElementById('contadorCorreosVisibles');
    const filas = Array.from(document.querySelectorAll('#tbodyCorreosSucursales .fila-correo-sucursal'));

    function aplicarFiltros() {
        const q = (inputPrefijo ? inputPrefijo.value : '').trim().toLowerCase();
        const qSinArroba = q.includes('@') ? q.split('@')[0] : q;
        const suc = selectSucursal ? selectSucursal.value : '';

        let visibles = 0;
        filas.forEach((tr) => {
            const prefijo = (tr.dataset.prefijo || '').toLowerCase();
            const extra = (tr.dataset.buscar || '').toLowerCase();
            const rowSuc = tr.dataset.sucursalId || '';

            const coincideTexto = !qSinArroba || prefijo.includes(qSinArroba) || extra.includes(qSinArroba);
            const coincideSuc = !suc || rowSuc === suc;

            const mostrar = coincideTexto && coincideSuc;
            tr.style.display = mostrar ? '' : 'none';
            if (mostrar) visibles++;
        });

        if (contador) {
            contador.textContent = visibles + '/' + filas.length;
        }
    }

    if (inputPrefijo) inputPrefijo.addEventListener('input', aplicarFiltros);
    if (selectSucursal) selectSucursal.addEventListener('change', aplicarFiltros);
    if (btnLimpiar) {
        btnLimpiar.addEventListener('click', function () {
            if (inputPrefijo) inputPrefijo.value = '';
            if (selectSucursal) selectSucursal.value = '';
            aplicarFiltros();
        });
    }

    aplicarFiltros();
})();
</script>
</body>
</html>
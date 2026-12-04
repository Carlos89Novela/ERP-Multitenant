<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Devoluciones y Garantías — {{ $empresa->nombre ?? 'Taller' }}</title>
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
        .taller-input { background-color: var(--taller-surface); border: 1px solid var(--taller-border); color: var(--taller-text); }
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
        <div class="max-w-7xl mx-auto space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b pb-4" style="border-color: var(--taller-border);">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider" style="color: var(--taller-accent);">
                        CONTROL DE GARANTÍAS Y DEVOLUCIONES
                    </p>
                    <h1 class="text-2xl font-bold">Devoluciones y Garantías</h1>
                    <p class="text-xs mt-1" style="color: var(--taller-muted);">
                        Garantía por servicio con estados exclusivos por garantía y recepción de accesorios por defecto o sin abrir.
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

            <form method="GET" action="{{ route('taller.computadoras.garantias') }}" class="taller-card p-4">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                    <div class="md:col-span-4">
                        <label class="block text-xs mb-1" style="color: var(--taller-muted);">Sucursal</label>
                        @if ($esPropietario)
                            <select name="sucursal_id" class="w-full px-3 py-2 rounded-lg text-xs taller-input">
                                <option value="">Todas las sucursales</option>
                                @foreach ($sucursales as $s)
                                    <option value="{{ $s->id }}" {{ $filtroSucursal === (string) $s->id ? 'selected' : '' }}>
                                        #{{ $s->id }} — {{ $s->nombre }}
                                    </option>
                                @endforeach
                            </select>
                        @else
                            <input type="hidden" name="sucursal_id" value="{{ $sucursalFijaId }}">
                            <div class="w-full px-3 py-2 rounded-lg text-xs taller-input font-medium">
                                {{ $mapaSucursales[(int) $sucursalFijaId] ?? ('Sucursal #' . $sucursalFijaId) }}
                            </div>
                        @endif
                    </div>
                    <div class="md:col-span-4">
                        <label class="block text-xs mb-1" style="color: var(--taller-muted);">Estado garantía servicio</label>
                        <select name="estado_garantia" class="w-full px-3 py-2 rounded-lg text-xs taller-input">
                            <option value="">Todos los estados de garantía</option>
                            @foreach ($estadosGarantiaServicio as $estG)
                                <option value="{{ $estG }}" {{ $filtroEstadoGarantia === $estG ? 'selected' : '' }}>{{ $estG }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-4 flex items-center gap-2">
                        <button type="submit" class="px-4 py-2 rounded-lg text-xs font-semibold" style="background-color: var(--taller-primary); color: #fff;">
                            Filtrar
                        </button>
                        <a href="{{ route('taller.computadoras.garantias') }}" class="px-3 py-2 rounded-lg text-xs taller-surface">
                            Limpiar
                        </a>
                    </div>
                </div>
            </form>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="taller-card p-5 space-y-4">
                    <div class="border-b pb-2" style="border-color: var(--taller-border);">
                        <span class="inline-block text-[10px] font-bold uppercase px-2 py-0.5 rounded bg-amber-500/20 text-amber-300 border border-amber-500/40">
                            SERVICIO / EQUIPO
                        </span>
                        <h2 class="text-base font-bold mt-1">Recepción por Garantía de Servicio</h2>
                        <p class="text-xs" style="color: var(--taller-muted);">
                            Recibe el equipo con estados exclusivos que indican explícitamente que es por garantía.
                        </p>
                    </div>

                    <form method="POST" action="{{ route('taller.computadoras.garantias.servicio.store') }}" class="space-y-3 text-xs">
                        @csrf
                        <input type="hidden" name="filtro_sucursal" value="{{ $filtroSucursal }}">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block mb-1" style="color: var(--taller-muted);">Sucursal</label>
                                @if ($esPropietario)
                                    <select name="sucursal_id" class="w-full px-3 py-2 rounded-lg taller-input">
                                        @foreach ($sucursales as $s)
                                            <option value="{{ $s->id }}" {{ ($filtroSucursal ?: (string) ($usuario->sucursal_id ?? 5)) === (string) $s->id ? 'selected' : '' }}>
                                                {{ $s->nombre }}
                                            </option>
                                        @endforeach
                                    </select>
                                @else
                                    <input type="hidden" name="sucursal_id" value="{{ $sucursalFijaId }}">
                                    <div class="w-full px-3 py-2 rounded-lg taller-input font-medium">
                                        {{ $mapaSucursales[(int) $sucursalFijaId] ?? ('Sucursal #' . $sucursalFijaId) }}
                                    </div>
                                @endif
                            </div>
                            <div>
                                <label class="block mb-1" style="color: var(--taller-muted);">Estado por garantía</label>
                                <select name="estado_garantia" required class="w-full px-3 py-2 rounded-lg taller-input">
                                    @foreach ($estadosGarantiaServicio as $estG)
                                        <option value="{{ $estG }}">{{ $estG }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="p-3 rounded-lg space-y-2" style="background: rgba(255,255,255,0.02); border: 1px solid var(--taller-border);">
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                                <label class="text-xs font-medium" style="color: var(--taller-muted);">
                                    Buscar orden por ticket/folio, fecha o nombre de cliente
                                </label>
                                <input
                                    type="text"
                                    id="buscar-orden-garantia"
                                    placeholder="Ej. Carlos Romo, 2026-12-02 o ORD-..."
                                    class="w-full sm:w-72 px-2.5 py-1.5 rounded-lg text-xs taller-input"
                                >
                            </div>
                            <select
                                id="selector-orden-garantia"
                                class="w-full px-3 py-2 rounded-lg text-xs taller-input"
                            >
                                <option value="">— Selecciona una orden encontrada (opcional) —</option>
                                @foreach ($ordenesPrevias as $op)
                                    @php
                                        $fechaOrd = substr((string) ($op->created_at ?? ''), 0, 10);
                                        $sucOrdNombre = $mapaSucursales[(int) ($op->sucursal_id ?? 0)] ?? '';
                                    @endphp
                                    <option
                                        value="{{ $op->folio }}"
                                        data-cliente="{{ $op->cliente_nombre }}"
                                        data-equipo="{{ $op->equipo }}"
                                        data-serie="{{ $op->serie }}"
                                        data-buscar="{{ strtolower(trim(($op->folio ?? '') . ' ' . ($op->cliente_nombre ?? '') . ' ' . ($op->equipo ?? '') . ' ' . $fechaOrd . ' ' . $sucOrdNombre)) }}"
                                    >
                                        {{ $op->folio }} · {{ $op->cliente_nombre ?? 'Sin cliente' }} · {{ $op->equipo ?? 'Equipo' }}{{ $fechaOrd ? ' (' . $fechaOrd . ')' : '' }}{{ $sucOrdNombre ? ' [' . $sucOrdNombre . ']' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block mb-1" style="color: var(--taller-muted);">Folio orden origen (opcional)</label>
                                <input type="text" id="campo-folio-orden-origen" name="folio_orden_origen" placeholder="Ej. ORD-2026-J8ZQL" class="w-full px-3 py-2 rounded-lg taller-input font-mono">
                            </div>
                            <div>
                                <label class="block mb-1" style="color: var(--taller-muted);">Cliente *</label>
                                <input type="text" id="campo-cliente-garantia" name="cliente_nombre" required placeholder="Nombre del cliente" class="w-full px-3 py-2 rounded-lg taller-input">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block mb-1" style="color: var(--taller-muted);">Equipo recibido por garantía *</label>
                                <input type="text" name="equipo" required placeholder="Ej. Laptop HP Victus 15" class="w-full px-3 py-2 rounded-lg taller-input">
                            </div>
                            <div>
                                <label class="block mb-1" style="color: var(--taller-muted);">Número de serie (opcional)</label>
                                <input type="text" name="serie" placeholder="Serie / etiqueta" class="w-full px-3 py-2 rounded-lg taller-input font-mono">
                            </div>
                        </div>

                        <div>
                            <label class="block mb-1" style="color: var(--taller-muted);">Motivo de garantía de servicio *</label>
                            <textarea name="motivo_garantia" rows="2" required placeholder="Describe la falla presentada en garantía..." class="w-full px-3 py-2 rounded-lg taller-input"></textarea>
                        </div>

                        <button type="submit" class="px-4 py-2 rounded-lg font-semibold" style="background-color: var(--taller-primary); color: #fff;">
                            Registrar recepción por garantía
                        </button>
                    </form>
                </div>

                <div class="taller-card p-5 space-y-4">
                    <div class="border-b pb-2" style="border-color: var(--taller-border);">
                        <span class="inline-block text-[10px] font-bold uppercase px-2 py-0.5 rounded bg-fuchsia-500/20 text-fuchsia-300 border border-fuchsia-500/40">
                            ACCESORIOS
                        </span>
                        <h2 class="text-base font-bold mt-1">Devolución / Garantía de Accesorios</h2>
                        <p class="text-xs" style="color: var(--taller-muted);">
                            Recepción de accesorio por garantía por defecto o devolución sin abrir, diferenciada de accesorios nuevos.
                        </p>
                    </div>

                    <form method="POST" action="{{ route('taller.computadoras.garantias.accesorio.store') }}" class="space-y-3 text-xs">
                        @csrf
                        <input type="hidden" name="filtro_sucursal" value="{{ $filtroSucursal }}">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block mb-1" style="color: var(--taller-muted);">Tipo de recepción de accesorio *</label>
                                <select name="tipo_recepcion" required class="w-full px-3 py-2 rounded-lg taller-input">
                                    <option value="garantia_defecto">Garantía por defecto</option>
                                    <option value="devolucion_sin_abrir">Devolución sin abrir</option>
                                </select>
                            </div>
                            <div>
                                <label class="block mb-1" style="color: var(--taller-muted);">Sucursal</label>
                                @if ($esPropietario)
                                    <select name="sucursal_id" class="w-full px-3 py-2 rounded-lg taller-input">
                                        @foreach ($sucursales as $s)
                                            <option value="{{ $s->id }}" {{ ($filtroSucursal ?: (string) ($usuario->sucursal_id ?? 5)) === (string) $s->id ? 'selected' : '' }}>
                                                {{ $s->nombre }}
                                            </option>
                                        @endforeach
                                    </select>
                                @else
                                    <input type="hidden" name="sucursal_id" value="{{ $sucursalFijaId }}">
                                    <div class="w-full px-3 py-2 rounded-lg taller-input font-medium">
                                        {{ $mapaSucursales[(int) $sucursalFijaId] ?? ('Sucursal #' . $sucursalFijaId) }}
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="sm:col-span-2">
                                <label class="block mb-1" style="color: var(--taller-muted);">Accesorio recibido *</label>
                                <input type="hidden" name="producto_id" id="accProductoId" value="{{ old('producto_id') }}">
                                <input type="text" name="accesorio_nombre" id="accNombreInput" value="{{ old('accesorio_nombre') }}" list="listaCatalogoAccesorios" required autocomplete="off" placeholder="Ej. Cable HDMI 2.0, Mouse inalámbrico..." class="w-full px-3 py-2 rounded-lg taller-input">
                                <datalist id="listaCatalogoAccesorios">
                                    @foreach ($productos as $pr)
                                        <option value="{{ $pr->nombre }}" data-sku="{{ $pr->sku ?? '' }}" data-id="{{ $pr->id }}">{{ $pr->sku ? '[' . $pr->sku . '] ' : '' }}{{ $pr->nombre }}</option>
                                    @endforeach
                                </datalist>
                            </div>
                            <div>
                                <label class="block mb-1" style="color: var(--taller-muted);">Cantidad *</label>
                                <input type="number" name="cantidad" min="1" max="9999" value="{{ old('cantidad', 1) }}" required class="w-full px-3 py-2 rounded-lg taller-input font-mono">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block mb-1" style="color: var(--taller-muted);">SKU *</label>
                                <input type="text" name="sku" id="accSkuInput" value="{{ old('sku') }}" required placeholder="Se llena al elegir accesorio" class="w-full px-3 py-2 rounded-lg taller-input font-mono">
                            </div>
                            <div>
                                <label class="block mb-1" style="color: var(--taller-muted);">Folio venta / ticket *</label>
                                <input type="text" name="folio_referencia" id="accFolioVentaInput" value="{{ old('folio_referencia') }}" required placeholder="Ej. POS-2026..." class="w-full px-3 py-2 rounded-lg taller-input font-mono">
                            </div>
                            <div>
                                <label class="block mb-1" style="color: var(--taller-muted);">Cliente</label>
                                <input type="text" name="cliente_nombre" value="{{ old('cliente_nombre') }}" placeholder="Opcional" class="w-full px-3 py-2 rounded-lg taller-input">
                            </div>
                        </div>

                        <div id="accNotaCreditoAviso" class="rounded-lg px-3 py-2 text-[11px] border border-amber-500/40 bg-amber-500/10 text-amber-200">
                            Si el folio de venta cuenta con factura emitida, se aplicará <strong>Nota de crédito por defecto</strong> al registrar la devolución o garantía.
                        </div>
                        <label class="inline-flex items-center gap-2 text-[11px] cursor-pointer" style="color: var(--taller-text);">
                            <input type="checkbox" name="emitir_nota_credito" id="accEmitirNotaCredito" value="1" {{ old('emitir_nota_credito', '1') ? 'checked' : '' }} class="rounded">
                            <span>Emitir nota de crédito por defecto si la venta tiene factura</span>
                        </label>

                        <script>
                        (function() {
                            const nomInput = document.getElementById('accNombreInput');
                            const skuInput = document.getElementById('accSkuInput');
                            const prodIdInput = document.getElementById('accProductoId');
                            const listOpts = Array.from(document.querySelectorAll('#listaCatalogoAccesorios option'));

                            function sincronizarSkuAccesorio() {
                                if (!nomInput || !skuInput) return;
                                const val = (nomInput.value || '').trim().toLowerCase();
                                if (!val) return;
                                const match = listOpts.find(opt => {
                                    const v = (opt.value || '').trim().toLowerCase();
                                    const t = (opt.textContent || '').trim().toLowerCase();
                                    return v === val || t === val;
                                });
                                if (match) {
                                    const sku = (match.getAttribute('data-sku') || '').trim();
                                    const pid = (match.getAttribute('data-id') || '').trim();
                                    if (sku) skuInput.value = sku;
                                    if (prodIdInput && pid) prodIdInput.value = pid;
                                }
                            }

                            if (nomInput) {
                                nomInput.addEventListener('input', sincronizarSkuAccesorio);
                                nomInput.addEventListener('change', sincronizarSkuAccesorio);
                            }
                        })();
                        </script>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block mb-1" style="color: var(--taller-muted);">Resolución de devolución / cambio *</label>
                                <select name="modalidad_resolucion" id="accModalidadResolucion" onchange="toggleCamposResolucionAcc()" class="w-full px-3 py-2 rounded-lg taller-input">
                                    <option value="reembolso_efectivo">Reembolso en efectivo</option>
                                    <option value="credito_tienda">Crédito en la tienda (solo clientes registrados)</option>
                                    <option value="cambio_mismo_articulo">Cambio por el mismo artículo</option>
                                    <option value="cambio_menor_valor">Artículo de menor valor (regresar diferencia)</option>
                                    <option value="cambio_mayor_valor">Artículo de mayor valor (cobrar faltante)</option>
                                </select>
                            </div>
                            <div id="accBoxDestinoDif" class="hidden">
                                <label class="block mb-1" style="color: var(--taller-muted);">Diferencia a favor del cliente en</label>
                                <select name="destino_diferencia" class="w-full px-3 py-2 rounded-lg taller-input">
                                    <option value="efectivo">Efectivo</option>
                                    <option value="credito_tienda">Crédito en la tienda (si está registrado)</option>
                                </select>
                            </div>
                        </div>

                        <div id="accBoxCambioDetalle" class="hidden grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block mb-1" style="color: var(--taller-muted);">Artículo de reemplazo / nuevo</label>
                                <input type="text" name="articulo_reemplazo" placeholder="Nombre o SKU del artículo" class="w-full px-3 py-2 rounded-lg taller-input">
                            </div>
                            <div>
                                <label class="block mb-1" style="color: var(--taller-muted);">Monto diferencia / faltante ($)</label>
                                <input type="number" step="0.01" min="0" name="monto_diferencia" value="0" class="w-full px-3 py-2 rounded-lg taller-input font-mono">
                            </div>
                        </div>

                        <p class="text-[11px]" style="color: var(--taller-muted);">
                            Nota: toda devolución emite <strong>Nota de crédito</strong> imprimible para auditoría. El crédito en tienda solo se guarda si el cliente ya está registrado; si no tiene registro (público en general), debe llevarse el artículo en el momento.
                        </p>

                        <div>
                            <label class="block mb-1" style="color: var(--taller-muted);">Observaciones / motivo</label>
                            <input type="text" name="motivo" placeholder="Ej. No enciende al conectar / empaque sellado sin abrir" class="w-full px-3 py-2 rounded-lg taller-input">
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button type="submit" class="px-4 py-2 rounded-lg font-semibold" style="background-color: var(--taller-accent); color: #09090b;">
                                Recepcionar y emitir Nota de Crédito
                            </button>
                            <button type="button" onclick="imprimirUltimaNotaCredito()" class="px-3 py-2 rounded-lg text-xs font-semibold border" style="border-color: var(--taller-border); color: var(--taller-text);">
                                Imprimir Nota de Crédito
                            </button>
                        </div>

                        <script>
                        function toggleCamposResolucionAcc() {
                            const mod = document.getElementById('accModalidadResolucion')?.value || '';
                            const boxDif = document.getElementById('accBoxDestinoDif');
                            const boxCam = document.getElementById('accBoxCambioDetalle');
                            if (boxDif) boxDif.classList.toggle('hidden', mod !== 'cambio_menor_valor');
                            if (boxCam) boxCam.classList.toggle('hidden', !['cambio_menor_valor', 'cambio_mayor_valor', 'cambio_mismo_articulo'].includes(mod));
                        }
                        function imprimirUltimaNotaCredito() {
                            const w = window.open('', 'notaCreditoImp', 'width=560,height=680');
                            if (!w) return;
                            const folio = document.getElementById('accFolioVentaInput')?.value || 'N/A';
                            const sku = document.getElementById('accSkuInput')?.value || 'N/A';
                            const acc = document.getElementById('accNombreInput')?.value || 'Accesorio';
                            const mod = document.getElementById('accModalidadResolucion')?.value || 'reembolso_efectivo';
                            w.document.write('<html><body style="font-family:monospace;padding:20px;"><h2>NOTA DE CRÉDITO - TALLER</h2><p><b>Ticket/Venta:</b> ' + folio + '</p><p><b>SKU:</b> ' + sku + '</p><p><b>Artículo:</b> ' + acc + '</p><p><b>Resolución:</b> ' + mod + '</p><p><b>Respaldo:</b> Auditoría / CFDI Egreso (Relación 01)</p><script>window.print();<\/script></body></html>');
                            w.document.close();
                        }
                        </script>
                    </form>
                </div>
            </div>

            <div class="taller-card p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-bold">Equipos en Garantía por Servicio ({{ $garantiasServicio->count() }})</h2>
                    <span class="text-xs px-2.5 py-1 rounded bg-amber-500/15 text-amber-300 font-semibold">
                        Estados exclusivos por garantía
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-left text-xs">
                        <thead class="border-b uppercase" style="border-color: var(--taller-border); color: var(--taller-muted);">
                            <tr>
                                <th class="py-2 pr-3">Folio / Sucursal</th>
                                <th class="py-2 px-3">Equipo / Serie</th>
                                <th class="py-2 px-3">Cliente / Orden</th>
                                <th class="py-2 px-3">Estado actual (garantía)</th>
                                <th class="py-2 pl-3">Actualizar estado</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y" style="border-color: var(--taller-border);">
                            @forelse ($garantiasServicio as $g)
                                <tr>
                                    <td class="py-3 pr-3">
                                        <div class="font-mono font-bold">{{ $g->folio_garantia }}</div>
                                        <div class="text-[11px]" style="color: var(--taller-muted);">{{ $mapaSucursales[(int) $g->sucursal_id] ?? 'Sucursal' }}</div>
                                    </td>
                                    <td class="py-3 px-3">
                                        <div class="font-semibold">{{ $g->equipo }}</div>
                                        @if ($g->serie)
                                            <div class="font-mono text-[11px]" style="color: var(--taller-muted);">Serie: {{ $g->serie }}</div>
                                        @endif
                                        <div class="text-[11px] mt-0.5" style="color: var(--taller-muted);">{{ $g->motivo_garantia }}</div>
                                    </td>
                                    <td class="py-3 px-3">
                                        <div>{{ $g->cliente_nombre }}</div>
                                        @if ($g->folio_orden_origen)
                                            <div class="font-mono text-[11px]" style="color: var(--taller-muted);">Origen: {{ $g->folio_orden_origen }}</div>
                                        @endif
                                    </td>
                                    <td class="py-3 px-3">
                                        <span class="inline-block px-2.5 py-1 rounded font-semibold bg-amber-500/20 text-amber-200 border border-amber-500/40">
                                            {{ $g->estado_garantia }}
                                        </span>
                                    </td>
                                    <td class="py-3 pl-3">
                                        <form method="POST" action="{{ route('taller.computadoras.garantias.servicio.estado', $g->id) }}" class="flex flex-wrap items-center gap-2">
                                            @csrf
                                            <select name="estado_garantia" class="px-2.5 py-1.5 rounded-lg taller-input text-xs">
                                                @foreach ($estadosGarantiaServicio as $estG)
                                                    <option value="{{ $estG }}" {{ $g->estado_garantia === $estG ? 'selected' : '' }}>{{ $estG }}</option>
                                                @endforeach
                                            </select>
                                            <input type="text" name="nota_seguimiento" placeholder="Nota..." class="px-2.5 py-1.5 rounded-lg taller-input text-xs w-36">
                                            <button type="submit" class="px-3 py-1.5 rounded-lg font-semibold" style="background-color: var(--taller-primary); color: #fff;">
                                                Actualizar
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-6 text-center" style="color: var(--taller-muted);">
                                        No hay garantías por servicio registradas con los filtros actuales.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="taller-card p-5 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-bold">Accesorios en Garantía / Devolución ({{ $recepcionesAccesorios->count() }})</h2>
                    <div class="flex items-center gap-2 text-xs">
                        <a href="{{ route('taller.computadoras.garantias', array_filter(['sucursal_id' => $filtroSucursal, 'tipo_accesorio' => 'garantia_defecto'])) }}" class="px-2.5 py-1 rounded bg-rose-500/20 text-rose-200 border border-rose-500/40 font-semibold">
                            Garantía por defecto
                        </a>
                        <a href="{{ route('taller.computadoras.garantias', array_filter(['sucursal_id' => $filtroSucursal, 'tipo_accesorio' => 'devolucion_sin_abrir'])) }}" class="px-2.5 py-1 rounded bg-cyan-500/20 text-cyan-200 border border-cyan-500/40 font-semibold">
                            Devolución sin abrir
                        </a>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-left text-xs">
                        <thead class="border-b uppercase" style="border-color: var(--taller-border); color: var(--taller-muted);">
                            <tr>
                                <th class="py-2 pr-3">Folio / Sucursal</th>
                                <th class="py-2 px-3">Tipo / Condición</th>
                                <th class="py-2 px-3">Accesorio / Cant.</th>
                                <th class="py-2 px-3">Aceptación</th>
                                <th class="py-2 pl-3">Referencia / Motivo</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y" style="border-color: var(--taller-border);">
                            @forelse ($recepcionesAccesorios as $acc)
                                @php
                                    $esDef = $acc->tipo_recepcion === 'garantia_defecto';
                                    $estApr = $acc->estado_aprobacion ?? ($acc->estado_recepcion ?? 'Aceptada');
                                    $estaAceptada = mb_strtolower((string) $estApr) === 'aceptada';
                                @endphp
                                <tr>
                                    <td class="py-3 pr-3">
                                        <div class="font-mono font-bold">{{ $acc->folio_recepcion }}</div>
                                        <div class="text-[11px]" style="color: var(--taller-muted);">{{ $mapaSucursales[(int) $acc->sucursal_id] ?? 'Sucursal' }}</div>
                                    </td>
                                    <td class="py-3 px-3">
                                        <span class="inline-block px-2.5 py-1 rounded font-bold {{ $esDef ? 'bg-rose-500/20 text-rose-200 border border-rose-500/40' : 'bg-cyan-500/20 text-cyan-200 border border-cyan-500/40' }}">
                                            {{ $acc->bandera_item }}
                                        </span>
                                        <div class="text-[10px] mt-1 font-mono" style="color: var(--taller-muted);">NO NUEVO</div>
                                    </td>
                                    <td class="py-3 px-3">
                                        <div class="font-semibold">{{ $acc->accesorio_nombre }} <span class="font-mono">x{{ $acc->cantidad }}</span></div>
                                        @if ($acc->sku)
                                            <div class="font-mono text-[11px]" style="color: var(--taller-muted);">SKU: {{ $acc->sku }}</div>
                                        @endif
                                    </td>
                                    <td class="py-3 px-3">
                                        @if ($estaAceptada)
                                            <span class="inline-block px-2.5 py-1 rounded font-semibold bg-emerald-500/20 text-emerald-200 border border-emerald-500/40">
                                                Aceptada
                                            </span>
                                            @if (! empty($acc->aprobado_por_nombre))
                                                <div class="text-[10px] mt-1" style="color: var(--taller-muted);">Por: {{ $acc->aprobado_por_nombre }}</div>
                                            @endif
                                        @else
                                            <span class="inline-block px-2.5 py-1 rounded font-semibold bg-amber-500/20 text-amber-200 border border-amber-500/40">
                                                Pendiente de aceptación
                                            </span>
                                            @if ($puedeAprobarAccesorio)
                                                <form method="POST" action="{{ route('taller.computadoras.garantias.accesorios.aceptar', $acc->id) }}" class="mt-1.5">
                                                    @csrf
                                                    <button type="submit" class="px-2.5 py-1 rounded text-[11px] font-semibold bg-emerald-600 text-white hover:bg-emerald-500">
                                                        Aceptar devolución
                                                    </button>
                                                </form>
                                            @else
                                                <div class="text-[10px] mt-1" style="color: var(--taller-muted);">Requiere Subgerente/Sub-Gerente, Gerente o Propietario</div>
                                            @endif
                                        @endif
                                    </td>
                                    <td class="py-3 pl-3">
                                        @if ($acc->cliente_nombre || $acc->folio_referencia)
                                            <div class="text-[11px]">
                                                {{ $acc->cliente_nombre ?: 'Cliente general' }}
                                                @if ($acc->folio_referencia) · <span class="font-mono">{{ $acc->folio_referencia }}</span> @endif
                                            </div>
                                        @endif
                                        @if ($acc->motivo)
                                            <div class="text-[11px]" style="color: var(--taller-muted);">{{ $acc->motivo }}</div>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-6 text-center" style="color: var(--taller-muted);">
                                        No hay accesorios recepcionados por garantía o devolución con los filtros actuales.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</div>
</body>
</html>

<script>
(function () {
    const inputBuscar = document.getElementById('buscar-orden-garantia');
    const selectOrden = document.getElementById('selector-orden-garantia');
    const inputFolio = document.getElementById('campo-folio-orden-origen');
    const inputCliente = document.getElementById('campo-cliente-garantia');
    const inputEquipo = document.querySelector('input[name="equipo"]');
    const inputSerie = document.querySelector('input[name="serie"]');

    if (!inputBuscar || !selectOrden) return;

    const opcionesOriginales = Array.from(selectOrden.options).slice(1);

    inputBuscar.addEventListener('input', function () {
        const termino = this.value.trim().toLowerCase();
        const opcionVacia = selectOrden.options[0];
        selectOrden.innerHTML = '';
        selectOrden.appendChild(opcionVacia);

        let coincidencias = 0;
        opcionesOriginales.forEach(opt => {
            const texto = opt.getAttribute('data-buscar') || opt.textContent.toLowerCase();
            if (!termino || texto.includes(termino)) {
                selectOrden.appendChild(opt);
                coincidencias++;
            }
        });

        opcionVacia.textContent = termino
            ? `— ${coincidencias} orden(es) encontrada(s) para "${this.value.trim()}" —`
            : '— Selecciona una orden encontrada (opcional) —';
    });

    selectOrden.addEventListener('change', function () {
        const opt = this.options[this.selectedIndex];
        if (!opt || !opt.value) return;

        if (inputFolio) inputFolio.value = opt.value;
        if (inputCliente && opt.getAttribute('data-cliente')) {
            inputCliente.value = opt.getAttribute('data-cliente');
        }
        if (inputEquipo && opt.getAttribute('data-equipo')) {
            inputEquipo.value = opt.getAttribute('data-equipo');
        }
        if (inputSerie && opt.getAttribute('data-serie') !== null) {
            inputSerie.value = opt.getAttribute('data-serie');
        }
    });
})();
</script>

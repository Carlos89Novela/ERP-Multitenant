<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seguimiento {{ $orden['folio'] ?? 'Orden' }} — {{ $empresa->nombre ?? 'Taller' }}</title>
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
        body {
            font-family: var(--taller-font);
            background-color: var(--taller-bg);
            color: var(--taller-text);
            color-scheme: dark;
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
                <div class="flex items-center gap-2">
                    <span class="font-mono text-xs px-2.5 py-0.5 rounded" style="background-color: var(--taller-surface); color: var(--taller-accent);">
                        {{ $orden['folio'] ?? '' }}
                    </span>
                    <span class="text-xs font-semibold uppercase px-2.5 py-0.5 rounded" style="background-color: var(--taller-primary); color: #fff;">
                        {{ $orden['estado'] ?? '' }}
                    </span>
                </div>
                <h1 class="text-2xl font-bold mt-1">{{ $orden['equipo'] ?? 'Orden de taller' }}</h1>
                <p class="text-xs mt-1" style="color: var(--taller-muted);">
                    Cliente: <strong>{{ $orden['cliente_nombre'] ?? 'Cliente' }}</strong>
                    @if(!empty($orden['serie'])) · Serie: <strong>{{ $orden['serie'] }}</strong> @endif
                    @if(!empty($orden['actualizado_en'])) · Última actualización: {{ $orden['actualizado_en'] }} @endif
                </p>
            </div>

            <a href="{{ route('taller.computadoras.ordenes') }}" class="px-4 py-2 text-xs font-medium taller-surface">
                ← Volver a Órdenes solicitadas
            </a>
        </header>

        @if(session('error'))
            <div class="taller-card p-4 text-xs font-medium border-red-500 text-red-400">
                {{ session('error') }}
            </div>
        @endif

        @if($errors->any())
            <div class="taller-card p-4 text-xs font-medium border-red-500 text-red-400 space-y-1">
                @foreach($errors->all() as $err)
                    <p>{{ $err }}</p>
                @endforeach
            </div>
        @endif

        @if(session('status'))
            <div class="taller-card p-4 text-xs font-medium border-emerald-500 text-emerald-400">
                {{ session('status') }}
            </div>
        @endif

        <div class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-2" style="border-bottom: 1px solid var(--taller-border);">
                <div class="flex items-center gap-2" role="tablist">
                    <button type="button" id="tab-btn-cotizacion" onclick="activarPestanaOrden('cotizacion')" class="px-4 py-2 rounded-lg text-xs font-semibold text-white cursor-pointer" style="background: #0ea5e9;">
                        Cotización y seguimiento
                    </button>
                    <button type="button" id="tab-btn-historial" onclick="activarPestanaOrden('historial')" class="px-4 py-2 rounded-lg text-xs font-semibold cursor-pointer" style="background: rgba(255,255,255,0.05); color: var(--taller-muted); border: 1px solid var(--taller-border);">
                        Resumen, bitácora e historial
                    </button>
                </div>
                <span class="text-xs" style="color: var(--taller-muted);">
                    Responsable actual: <strong style="color: var(--taller-text);">{{ $orden['asignado_a_nombre'] ?? 'Sin asignar' }}</strong>
                </span>
            </div>

            {{-- PESTAÑA 1: COTIZACIÓN Y SEGUIMIENTO --}}
            <div id="tab-panel-cotizacion" class="taller-card p-5 space-y-5">
                <h2 class="text-base font-bold">Registrar seguimiento y cotización</h2>

                <form method="POST" enctype="multipart/form-data" action="{{ route('taller.computadoras.ordenes.actualizar', $orden['folio']) }}" class="space-y-4 text-xs">
                    @csrf

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block mb-1 font-medium">Estado de la orden</label>
                            <select name="estado" class="taller-input w-full px-3 py-2">
                                @foreach(($estadosDisponibles ?? ['Recepción', 'Diagnóstico', 'En reparación', 'Listo para entrega', 'Entregada']) as $estOpt)
                                    <option value="{{ $estOpt }}" @selected(($orden['estado'] ?? '') === $estOpt)>{{ $estOpt }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block mb-1 font-medium">Costo estimado ($)</label>
                            <input type="number" step="0.01" min="0" id="costo_estimado_input" name="costo_estimado" value="{{ $orden['costo_estimado'] ?? '' }}" class="taller-input w-full px-3 py-2 font-mono">
                        </div>

                        <div>
                            <label class="block mb-1 font-medium">Responsable asignado</label>
                            @php
                                $listaResponsables = !empty($equipoTaller) ? $equipoTaller : ($equipoTrabajo ?? []);
                                $actualResponsableId = (string) ($orden['asignado_a_id'] ?? ($orden['asignado_a'] ?? ''));
                            @endphp
                            <select name="asignado_a_id" class="taller-input w-full px-3 py-2">
                                <option value="">Sin asignar</option>
                                @foreach($listaResponsables as $miembro)
                                    @php
                                        $mId = is_array($miembro) ? ($miembro['id'] ?? '') : ($miembro->id ?? '');
                                        $mNom = is_array($miembro) ? ($miembro['nombre'] ?? ($miembro['name'] ?? '')) : ($miembro->nombre ?? ($miembro->name ?? ''));
                                        $mRol = is_array($miembro) ? ($miembro['rol_empresa'] ?? ($miembro['rol'] ?? '')) : ($miembro->rol_empresa ?? ($miembro->rol ?? ''));
                                    @endphp
                                    <option value="{{ $mId }}" @selected($actualResponsableId !== '' && $actualResponsableId === (string) $mId)>
                                        {{ $mNom }}{{ $mRol ? ' (' . $mRol . ')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    @if(!empty($productosInventario))
                        <details id="acordeonArticulosInv" class="taller-surface p-3.5 space-y-3">
                            <summary class="cursor-pointer font-semibold text-xs">Artículos / refacciones del inventario sugeridos</summary>
                            <input type="text" id="filtroArticulosInv" oninput="filtrarArticulosInvOrden()" placeholder="Buscar refacción o categoría..." class="taller-input w-full px-3 py-1.5 text-xs">
                            <div class="space-y-2 max-h-64 overflow-y-auto pr-1">
                                @foreach($productosInventario as $prodInv)
                                    @php
                                        $pNom = is_array($prodInv) ? ($prodInv['nombre'] ?? '') : ($prodInv->nombre ?? '');
                                        $pCat = is_array($prodInv) ? ($prodInv['categoria'] ?? 'General') : ($prodInv->categoria ?? 'General');
                                        $pPre = is_array($prodInv) ? (float) ($prodInv['precio'] ?? 0) : (float) ($prodInv->precio ?? 0);
                                    @endphp
                                    <div class="art-inv-card p-2.5 rounded-lg flex items-center justify-between gap-2" style="background: rgba(255,255,255,0.02); border: 1px solid var(--taller-border);" data-buscar="{{ mb_strtolower($pNom . ' ' . $pCat) }}">
                                        <label class="inline-flex items-center gap-2 cursor-pointer flex-1">
                                            <input type="checkbox" name="articulos_sugeridos[]" value="{{ $pNom }}" data-precio="{{ $pPre }}" onchange="recalcularCostoConArticulos()" class="art-sugerido-chk rounded">
                                            <span class="font-medium">{{ $pNom }}</span>
                                            <span class="text-[11px]" style="color: var(--taller-muted);">({{ $pCat }} · ${{ number_format($pPre, 2) }})</span>
                                        </label>
                                        <input type="number" min="1" value="1" onchange="recalcularCostoConArticulos()" class="taller-input w-16 px-2 py-1 text-xs text-right font-mono">
                                    </div>
                                @endforeach
                            </div>
                        </details>
                    @endif

                    <div>
                        <label class="block mb-1 font-medium">Diagnóstico / avance técnico</label>
                        <textarea name="diagnostico" rows="3" class="taller-input w-full px-3 py-2">{{ $orden['diagnostico'] ?? '' }}</textarea>
                    </div>

                    <div>
                        <label class="block mb-1 font-medium">Nota de seguimiento / bitácora</label>
                        <input type="text" name="nota_seguimiento" placeholder="Describe el avance, cotización o entrega..." class="taller-input w-full px-3 py-2">
<div class="mt-2 p-2.5 rounded-lg border space-y-2" style="border-color: var(--taller-border); background: rgba(255,255,255,0.02);">
    <div class="flex flex-wrap items-center justify-between gap-2 text-[11px]">
        <span class="font-semibold">Croquis de estado físico y fotos</span>
        <div class="flex items-center gap-1.5">
            <button type="button" onclick="setColorCroquis('#ef4444')" class="px-2 py-0.5 rounded bg-rose-500/20 text-rose-300 font-semibold">Golpe/Roto</button>
            <button type="button" onclick="setColorCroquis('#f59e0b')" class="px-2 py-0.5 rounded bg-amber-500/20 text-amber-300 font-semibold">Rayón</button>
            <button type="button" onclick="limpiarCroquisEvidencia()" class="px-2 py-0.5 rounded taller-surface">Limpiar</button>
        </div>
    </div>
    <canvas id="canvasCroquisEvidencia" width="440" height="150" class="w-full max-w-md rounded border bg-slate-950/60 cursor-crosshair" style="border-color: var(--taller-border);"></canvas>
    <input type="hidden" name="croquis_evidencia_b64" id="inputCroquisEvidenciaB64">
    <div class="text-[11px]">
        <label class="block mb-1" style="color: var(--taller-muted);">Fotos de evidencia (opcional, múltiples)</label>
        <input type="file" name="evidencias_fotos[]" accept="image/*" multiple class="text-[11px] w-full">
    </div>
</div>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="px-4 py-2 rounded-lg text-xs font-semibold text-white cursor-pointer" style="background: var(--taller-primary);">
                            Guardar seguimiento
                        </button>
                    </div>
                </form>
            </div>

            {{-- PESTAÑA 2: RESUMEN, BITÁCORA E HISTORIAL --}}
            <div id="tab-panel-historial" class="hidden space-y-4">
                <div class="taller-card p-5 space-y-2 text-xs">
                    <h2 class="text-base font-bold mb-2">Resumen de orden y equipo</h2>
                    <p><span style="color: var(--taller-muted);">Responsable asignado:</span> <strong>{{ $orden['asignado_a_nombre'] ?? 'Sin asignar' }}</strong></p>
                    <p><span style="color: var(--taller-muted);">Servicio solicitado:</span> {{ $orden['servicio'] ?? 'Diagnóstico y hardware' }}</p>
                    <p><span style="color: var(--taller-muted);">Falla reportada:</span> {{ $orden['falla_reportada'] ?? ($orden['detalle'] ?? '—') }}</p>
                    <p><span style="color: var(--taller-muted);">Tipo de equipo:</span> {{ $orden['tipo_equipo'] ?? 'Equipo' }}</p>
                    <p><span style="color: var(--taller-muted);">Autorización cliente:</span> {{ $orden['autorizacion'] ?? 'Pendiente' }}</p>
                    <p><span style="color: var(--taller-muted);">Diagnóstico actual:</span> {{ $orden['diagnostico'] ?? 'Pendiente' }}</p>
                </div>

                <div class="taller-card p-5 space-y-3 text-xs">
                    <h2 class="text-base font-bold">Bitácora de acciones en el equipo</h2>
                    @if(empty($orden['bitacora_equipo']))
                        <p style="color: var(--taller-muted);">Aún no hay intervenciones registradas en el equipo.</p>
                    @else
                        <div class="space-y-2">
                            @foreach(array_reverse((array) $orden['bitacora_equipo']) as $actEq)
                                <div class="p-3 rounded-lg" style="background: rgba(255,255,255,0.02); border: 1px solid var(--taller-border);">
                                    <p class="font-medium">{{ is_array($actEq) ? ($actEq['detalle'] ?? ($actEq['nota'] ?? '')) : $actEq }}</p>
                                    <p class="text-[11px] mt-1" style="color: var(--taller-muted);">
                                        {{ is_array($actEq) ? ($actEq['fecha'] ?? '') : '' }}
                                        @if(is_array($actEq) && !empty($actEq['usuario'])) · {{ $actEq['usuario'] }} @endif
                                    </p>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="taller-card p-5 space-y-3 text-xs">
                    <h2 class="text-base font-bold">Historial completo de seguimiento</h2>
                    @php
                        $listaHist = !empty($orden['historial']) ? (array) $orden['historial'] : (!empty($orden['seguimiento']) ? (array) $orden['seguimiento'] : []);
                    @endphp
                    @if(empty($listaHist))
                        <p style="color: var(--taller-muted);">Sin movimientos registrados.</p>
                    @else
                        <div class="space-y-2">
                            @foreach(array_reverse($listaHist) as $hist)
                                <div class="p-3 rounded-lg flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1" style="background: rgba(255,255,255,0.02); border: 1px solid var(--taller-border);">
                                    <div>
                                        <span class="font-semibold uppercase text-[11px]" style="color: #38bdf8;">{{ is_array($hist) ? ($hist['estado'] ?? 'Actualización') : 'Movimiento' }}</span>
                                        <span class="ml-2">{{ is_array($hist) ? ($hist['nota'] ?? ($hist['detalle'] ?? '')) : $hist }}</span>
                                    </div>
                                    <span class="text-[11px] shrink-0" style="color: var(--taller-muted);">{{ is_array($hist) ? ($hist['fecha'] ?? '') : '' }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </main>

    <script>
        function activarPestanaOrden(pestana) {
            const esCot = pestana === 'cotizacion';
            const pCot = document.getElementById('tab-panel-cotizacion');
            const pHist = document.getElementById('tab-panel-historial');
            const bCot = document.getElementById('tab-btn-cotizacion');
            const bHist = document.getElementById('tab-btn-historial');

            if (pCot) {
                pCot.classList.toggle('hidden', !esCot);
                pCot.style.display = esCot ? '' : 'none';
            }
            if (pHist) {
                pHist.classList.toggle('hidden', esCot);
                pHist.style.display = !esCot ? 'block' : 'none';
            }
            if (bCot) {
                bCot.style.background = esCot ? '#0ea5e9' : 'rgba(255,255,255,0.05)';
                bCot.style.color = esCot ? '#ffffff' : 'var(--taller-muted)';
            }
            if (bHist) {
                bHist.style.background = !esCot ? '#0ea5e9' : 'rgba(255,255,255,0.05)';
                bHist.style.color = !esCot ? '#ffffff' : 'var(--taller-muted)';
            }
        }

        function filtrarArticulosInvOrden() {
            const q = (document.getElementById('filtroArticulosInv')?.value || '').trim().toLowerCase();
            document.querySelectorAll('.art-inv-card').forEach(el => {
                const txt = el.getAttribute('data-buscar') || '';
                el.style.display = (!q || txt.includes(q)) ? '' : 'none';
            });
        }

        function recalcularCostoConArticulos() {
            const costoInput = document.querySelector('input[name="costo_estimado"]');
            if (!costoInput) return;
            let sumaArt = 0;
            document.querySelectorAll('.art-sugerido-chk:checked').forEach(chk => {
                const precio = parseFloat(chk.getAttribute('data-precio') || '0') || 0;
                const card = chk.closest('.art-inv-card');
                const cantInp = card ? card.querySelector('input[type="number"]') : null;
                const cant = cantInp ? Math.max(1, parseInt(cantInp.value || '1', 10)) : 1;
                sumaArt += (precio * cant);
            });
            if (sumaArt > 0 && (!costoInput.value || parseFloat(costoInput.value) === 0)) {
                costoInput.value = sumaArt.toFixed(2);
            }
        }
    </script>
</body>
</html>
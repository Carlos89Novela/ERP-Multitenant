<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Autogestión — {{ $empresa->nombre ?? 'Taller' }}</title>
    

<script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root {
            --taller-font: {{ $config['fuente_familia'] ?? 'Inter, system-ui, -apple-system, sans-serif' }};
            --taller-primary: {{ $config['color_primario'] ?? '#6366f1' }};
            --taller-accent: {{ $config['color_acento'] ?? '#10b981' }};
            --taller-bg: {{ $config['color_fondo'] ?? '#09090b' }};
            --taller-card: {{ $config['color_tarjeta'] ?? '#111115' }};
            --taller-surface: #18181b;
            --taller-text: #f4f4f5;
            --taller-muted: #a1a1aa;
            --taller-border: #27272a;
            --taller-radius: 0.75rem;
        }
        body { font-family: var(--taller-font); background-color: var(--taller-bg); color: var(--taller-text); }
        .taller-card { background-color: var(--taller-card); border: 1px solid var(--taller-border); border-radius: var(--taller-radius); }
        .taller-input { background-color: var(--taller-surface); border: 1px solid var(--taller-border); border-radius: var(--taller-radius); }
        .taller-btn { background-color: var(--taller-primary); color: #ffffff; border-radius: var(--taller-radius); }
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
            html {
            scroll-behavior: smooth;
        }
        main, section, .taller-card, .taller-input {
            scroll-behavior: smooth;
        }
    </style>
<style>[x-cloak]{display:none !important;}</style>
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
    @php
        $esInternas = ($ambito ?? 'publica') === 'internas';
        $esPromosDescuentos = ($ambito ?? 'publica') === 'promociones_descuentos';
        $tab = $tabActivo ?? 'general';
        $rolAutogestion = str_replace(['-', ' '], '_', mb_strtolower(trim((string) ($usuario->rol_empresa ?? ''))));
        $esPropietarioAuto = $rolAutogestion === 'propietario';
        $puedeGestionarPromos = in_array($rolAutogestion, ['propietario', 'gerente', 'subgerente', 'sub_gerente', 'admin', 'administrador'], true);
    @endphp

    @include('taller_computadoras::partials.sidebar_taller')

    <main class="flex-1 md:h-screen md:overflow-y-auto p-6 md:p-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold">
                    {{ $esPromosDescuentos ? 'Promociones y Descuentos' : ($esInternas ? 'Autogestión de Páginas Internas' : 'Autogestión de Página Pública') }}
                </h1>
                <p class="text-xs mt-1" style="color: var(--taller-muted);">
                    {{ $esPromosDescuentos ? 'Configura el descuento automático en la primera orden del cliente y administra combos o promociones para el POS.' : ($esInternas ? 'Elige cómo se ven el dashboard y vistas internas del taller.' : 'Selecciona la pestaña de la sección que deseas modificar.') }}
                </p>
            </div>

            <div class="flex items-center gap-2">
@if($esPropietarioAuto)
                <a href="{{ route('taller.computadoras.autogestion', ['ambito' => 'publica', 'tab' => 'general']) }}" class="px-3.5 py-2 text-xs font-semibold rounded-lg border" style="border-color: var(--taller-border); background-color: {{ (! $esInternas && ! $esPromosDescuentos) ? 'var(--taller-primary)' : 'var(--taller-surface)' }}; color: #fff;">
                    Página pública
                </a>
                @endif
                <a href="{{ route('taller.computadoras.autogestion', ['ambito' => 'internas']) }}" class="px-3.5 py-2 text-xs font-semibold rounded-lg border" style="border-color: var(--taller-border); background-color: {{ $esInternas ? 'var(--taller-primary)' : 'var(--taller-surface)' }}; color: {{ $esInternas ? '#ffffff' : 'var(--taller-text)' }};">
                    Páginas internas
                </a>
<a href="{{ route('taller.computadoras.autogestion', ['ambito' => 'promociones_descuentos']) }}" class="px-3.5 py-2 text-xs font-semibold rounded-lg border" style="border-color: var(--taller-border); background-color: {{ $esPromosDescuentos ? 'var(--taller-primary)' : 'var(--taller-surface)' }}; color: {{ $esPromosDescuentos ? '#ffffff' : 'var(--taller-text)' }};">Promociones y Descuentos</a>
            </div>
        </div>

        @if(! $esPromosDescuentos && ($ambito ?? 'publica') === 'publica' && ! $esInternas)
            {{-- Pestanas exclusivas para Pagina Publica --}}
            <div class="flex flex-wrap gap-2 border-b pb-3" style="border-color: var(--taller-border);">
                @php
                    $tabsPublica = [
                        'general' => 'Información general',
                        'carrusel' => 'Carrusel de imágenes',
                        'servicios' => 'Servicios',
                        'promociones' => 'Promociones',
                    ];
                @endphp
                @foreach($tabsPublica as $claveTab => $labelTab)
                    <a href="{{ route('taller.computadoras.autogestion', ['ambito' => 'publica', 'tab' => $claveTab]) }}"
                       class="px-4 py-2 text-xs font-semibold rounded-lg border transition"
                       style="border-color: var(--taller-border); background-color: {{ $tab === $claveTab ? 'var(--taller-primary)' : 'var(--taller-surface)' }}; color: #fff;">
                        {{ $labelTab }}
                    </a>
                @endforeach
            </div>
        @endif

        @if(session('status'))
            <div class="p-3 rounded border border-emerald-500/60 bg-emerald-950/30 text-xs text-emerald-300">
                {{ session('status') }}
            </div>
        @endif

        @if($errors->any())
            <div class="p-3 rounded border border-rose-500/60 bg-rose-950/30 text-xs text-rose-300 space-y-1">
                @foreach($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        @if(! $esPromosDescuentos && ($esInternas || $tab === 'general'))
            {{-- 1. Datos generales y apariencia --}}
            <form method="POST" action="{{ route('taller.computadoras.autogestion.general') }}" enctype="multipart/form-data" class="taller-card p-6 space-y-4">
                @csrf
                <input type="hidden" name="ambito" value="{{ $ambito ?? 'publica' }}">
                <input type="hidden" name="tab" value="general">

                                <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b" style="border-color: var(--taller-border);">
                    <div>
                        <h2 class="text-base font-semibold">
                            {{ $esInternas ? 'Configuración de páginas internas' : 'Información general y apariencia pública' }}
                        </h2>
                        @if($esInternas)
                            <p class="text-xs mt-0.5" style="color: var(--taller-muted);">Elige un preset rápido o ajusta tus colores y tipografía.</p>
                        @endif
                    </div>
                    @if($esInternas)
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" onclick="aplicarPresetInterno('indigo')" class="px-3 py-1.5 rounded-lg text-xs font-medium border cursor-pointer transition hover:opacity-90" style="border-color: var(--taller-border); background-color: #111115; color: #f4f4f5;">
                                Preset Índigo Oscuro
                            </button>
                            <button type="button" onclick="aplicarPresetInterno('esmeralda')" class="px-3 py-1.5 rounded-lg text-xs font-medium border cursor-pointer transition hover:opacity-90" style="border-color: var(--taller-border); background-color: #0d1916; color: #ecfdf5;">
                                Preset Esmeralda
                            </button>
                            <button type="button" onclick="aplicarPresetInterno('ambar')" class="px-3 py-1.5 rounded-lg text-xs font-medium border cursor-pointer transition hover:opacity-90" style="border-color: var(--taller-border); background-color: #18140c; color: #fffbeb;">
                                Preset Ámbar Ejecutivo
                            </button>
                            <button type="button" onclick="aplicarPresetInterno('claro')" class="px-3 py-1.5 rounded-lg text-xs font-medium border cursor-pointer transition hover:opacity-90" style="border-color: #cbd5e1; background-color: #f8fafc; color: #0f172a;">
                                Preset Claro
                            </button>
                        </div>
                    @endif
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs mb-1" style="color: var(--taller-muted);">Nombre del taller</label>
                        <input type="text" name="nombre" value="{{ old('nombre', $empresa->nombre ?? '') }}" required class="w-full px-3.5 py-2 taller-input text-sm">
                    </div>

                    @if(($ambito ?? 'publica') === 'internas' || $esInternas && ($ambito ?? '') !== 'promociones_descuentos')
                        <div>
                            <label class="block text-xs mb-1" style="color: var(--taller-muted);">Título del panel interno</label>
                            <input type="text" name="titulo_panel" value="{{ old('titulo_panel', $config['titulo_panel'] ?? 'Panel de Control — Reparación de Computadoras') }}" class="w-full px-3.5 py-2 taller-input text-sm">
                        </div>
                    @else
                        <div>
                            <label class="block text-xs mb-1" style="color: var(--taller-muted);">Etiqueta superior (Hero)</label>
                            <input type="text" name="hero_badge" value="{{ old('hero_badge', $config['hero_badge'] ?? '') }}" class="w-full px-3.5 py-2 taller-input text-sm">
                        </div>
                    @endif
                </div>

                @if(($ambito ?? 'publica') === 'internas' || $esInternas && ($ambito ?? '') !== 'promociones_descuentos')
                    <div>
                        <label class="block text-xs mb-1" style="color: var(--taller-muted);">Subtítulo del panel interno</label>
                        <input type="text" name="subtitulo_panel" value="{{ old('subtitulo_panel', $config['subtitulo_panel'] ?? '') }}" class="w-full px-3.5 py-2 taller-input text-sm">
                    </div>

                    <div class="flex flex-wrap gap-6 pt-1 text-xs">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="mostrar_metricas" value="1" @checked(old('mostrar_metricas', $config['mostrar_metricas'] ?? true))>
                            <span>Mostrar tarjetas de métricas en el dashboard</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="mostrar_ultimas_ordenes" value="1" @checked(old('mostrar_ultimas_ordenes', $config['mostrar_ultimas_ordenes'] ?? true))>
                            <span>Mostrar tabla de últimas órdenes en el dashboard</span>
                        </label>
                    </div>
                @else
                    <div>
                        <label class="block text-xs mb-1" style="color: var(--taller-muted);">Título principal (Hero)</label>
                        <input type="text" name="hero_titulo" value="{{ old('hero_titulo', $config['hero_titulo'] ?? '') }}" class="w-full px-3.5 py-2 taller-input text-sm">
                    </div>

                    <div>
                        <label class="block text-xs mb-1" style="color: var(--taller-muted);">Descripción pública</label>
                        <textarea name="descripcion" rows="2" class="w-full px-3.5 py-2 taller-input text-sm">{{ old('descripcion', $config['descripcion'] ?? '') }}</textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
                        <div>
                            <label class="block text-xs mb-1" style="color: var(--taller-muted);">Teléfono</label>
                            <input type="text" name="telefono" value="{{ old('telefono', $config['telefono'] ?? '') }}" class="w-full px-3.5 py-2 taller-input text-sm">
                        </div>
                        <div>
                            <label class="block text-xs mb-1" style="color: var(--taller-muted);">WhatsApp</label>
                            <input type="text" name="whatsapp" value="{{ old('whatsapp', $config['whatsapp'] ?? '') }}" class="w-full px-3.5 py-2 taller-input text-sm">
                        </div>
                        <div>
                            <label class="block text-xs mb-1" style="color: var(--taller-muted);">Horario</label>
                            <input type="text" name="horario" value="{{ old('horario', $config['horario'] ?? '') }}" class="w-full px-3.5 py-2 taller-input text-sm">
                        </div>
                        <div>
                            <label class="block text-xs mb-1" style="color: var(--taller-muted);">Dirección</label>
                            <input type="text" name="direccion" value="{{ old('direccion', $config['direccion'] ?? '') }}" class="w-full px-3.5 py-2 taller-input text-sm">
                        </div>
                    </div>
                @endif

                <div class="grid grid-cols-2 sm:grid-cols-5 gap-4">
                    <div>
                        <label class="block text-xs mb-1" style="color: var(--taller-muted);">Ícono / Emoji</label>
                        <input type="text" name="icono_predeterminado" value="{{ old('icono_predeterminado', $config['icono_predeterminado'] ?? '💻') }}" class="w-full px-3.5 py-2 taller-input text-sm">
                    </div>
                                    <div>
                        <label class="block text-xs mb-1" style="color: var(--taller-muted);">Color primario</label>
                        <input type="color" name="color_primario" value="{{ old('color_primario', $config['color_primario'] ?? '#6366f1') }}" class="w-full h-10 px-1 py-1 taller-input">
                    </div>
                    <div>
                        <label class="block text-xs mb-1" style="color: var(--taller-muted);">Color acento</label>
                        <input type="color" name="color_acento" value="{{ old('color_acento', $config['color_acento'] ?? '#10b981') }}" class="w-full h-10 px-1 py-1 taller-input">
                    </div>
                    <div>
                        <label class="block text-xs mb-1" style="color: var(--taller-muted);">Fondo página</label>
                        <input type="color" name="color_fondo" value="{{ old('color_fondo', $config['color_fondo'] ?? '#09090b') }}" class="w-full h-10 px-1 py-1 taller-input">
                    </div>
                    <div>
                        <label class="block text-xs mb-1" style="color: var(--taller-muted);">Fondo tarjeta</label>
                        <input type="color" name="color_tarjeta" value="{{ old('color_tarjeta', $config['color_tarjeta'] ?? '#111115') }}" class="w-full h-10 px-1 py-1 taller-input">
                    </div>
                </div>

                <div>
                    <label class="block text-xs mb-1" style="color: var(--taller-muted);">Tipo de letra</label>
                    <select id="selectFuenteFamilia" name="fuente_familia" class="w-full px-3.5 py-2 taller-input text-sm">
                        @php $fuenteActual = old('fuente_familia', $config['fuente_familia'] ?? 'Inter, system-ui, -apple-system, sans-serif'); @endphp
                        @foreach(($fuentes ?? []) as $cssFont => $etiquetaFont)
                            <option value="{{ $cssFont }}" @selected($fuenteActual === $cssFont) style="font-family: {{ $cssFont }};">{{ $etiquetaFont }}</option>
                        @endforeach
                    </select>
                </div>

                <script>
                    (function () {
                        const sel = document.getElementById('selectFuenteFamilia');
                        if (!sel) return;
                        sel.addEventListener('change', () => { document.body.style.fontFamily = sel.value; });
                    })();
                </script>

                                @if(! $esPromosDescuentos && ($ambito ?? 'publica') === 'publica' && ! $esInternas)
                    <div class="p-4 taller-input space-y-4">
                        <h3 class="text-xs font-semibold uppercase tracking-wider" style="color: var(--taller-muted);">
                            Fondo, degradado y comportamiento al hacer scroll
                        </h3>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs mb-1" style="color: var(--taller-muted);">Imagen de fondo (opcional)</label>
                                <input type="file" name="fondo_imagen_archivo" accept=".jpg,.jpeg,.png,.webp" class="w-full px-3 py-1.5 taller-card text-xs">
                                @if(!empty($config['fondo_imagen']))
                                    <div class="mt-2 flex items-center gap-3">
                                        <img src="{{ $config['fondo_imagen'] }}" alt="Fondo actual" class="h-14 w-24 object-cover rounded border" style="border-color: var(--taller-border);">
                                        <label class="flex items-center gap-1.5 text-xs cursor-pointer text-rose-300">
                                            <input type="checkbox" name="quitar_fondo_imagen" value="1">
                                            <span>Quitar imagen de fondo</span>
                                        </label>
                                    </div>
                                @endif
                            </div>

                            <div>
                                <label class="block text-xs mb-1" style="color: var(--taller-muted);">Estilo de degradado</label>
                                @php $degActual = old('fondo_degradado', $config['fondo_degradado'] ?? 'oscuro_suave'); @endphp
                                <select name="fondo_degradado" class="w-full px-3.5 py-2 taller-card text-sm">
                                    @foreach(($degradados ?? []) as $claveDeg => $etiquetaDeg)
                                        <option value="{{ $claveDeg }}" @selected($degActual === $claveDeg)>{{ $etiquetaDeg }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <label class="flex items-center gap-2 text-xs cursor-pointer pt-1">
                            <input type="checkbox" name="fondo_estatico" value="1" @checked(old('fondo_estatico', $config['fondo_estatico'] ?? true))>
                            <span>Mantener fondo estático al hacer scroll (solo se mueve la información)</span>
                        </label>
                    </div>
                @endif

                                @if(! $esPromosDescuentos && ($ambito ?? 'publica') === 'publica' && ! $esInternas)
                    <div class="p-4 taller-input space-y-1.5">
                        @php $transpActual = (int) old('transparencia_flotantes', $config['transparencia_flotantes'] ?? 25); @endphp
                        <div class="flex items-center justify-between text-xs">
                            <label for="rangoTransparencia" style="color: var(--taller-muted);">Transparencia de tarjetas y paneles flotantes (página pública)</label>
                            <span id="valorTransparencia" class="font-semibold">{{ $transpActual }}%</span>
                        </div>
                        <input id="rangoTransparencia" type="range" min="0" max="85" step="5" name="transparencia_flotantes" value="{{ $transpActual }}" class="w-full cursor-pointer">
                        <script>
                            (function () {
                                const r = document.getElementById('rangoTransparencia');
                                const v = document.getElementById('valorTransparencia');
                                if (r && v) r.addEventListener('input', () => { v.textContent = r.value + '%'; });
                            })();
                        </script>
                    </div>
                @endif

                <button type="submit" class="px-5 py-2 text-xs font-semibold taller-btn hover:opacity-95">
                    Guardar cambios de {{ $esInternas ? 'páginas internas' : 'información general' }}
                </button>
            </form>
        @endif

        @if(! $esPromosDescuentos && ! $esInternas && $tab === 'carrusel')
            {{-- 2. Carrusel de imágenes (incluye velocidad) --}}
            <section class="taller-card p-6 space-y-6">
                <div>
                    <h2 class="text-base font-semibold">Carrusel de imágenes</h2>
                    <p class="text-xs" style="color: var(--taller-muted);">Ajusta la velocidad de transición, sube banners (JPG, PNG, WEBP, máx. 5 MB) o elimina imágenes actuales.</p>
                </div>

                <form method="POST" action="{{ route('taller.computadoras.autogestion.carrusel.config') }}" class="flex flex-wrap items-end gap-3 p-4 taller-input">
                    @csrf
                    <div class="w-64">
                        <label class="block text-xs mb-1" style="color: var(--taller-muted);">Velocidad de cambio (segundos)</label>
                        @php $segActual = round(((int) ($config['carrusel_intervalo_ms'] ?? 4500)) / 1000, 1); @endphp
                        <input type="number" step="0.5" min="1.5" max="30" name="carrusel_segundos" value="{{ old('carrusel_segundos', $segActual) }}" required class="w-full px-3.5 py-2 taller-card text-sm">
                    </div>
                    <button type="submit" class="px-4 py-2 text-xs font-semibold taller-btn hover:opacity-95">
                        Guardar velocidad
                    </button>
                </form>

                <form method="POST" action="{{ route('taller.computadoras.autogestion.imagenes.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                    @csrf
                    <div class="md:col-span-2">
                        <label class="block text-xs mb-1" style="color: var(--taller-muted);">Archivo de imagen</label>
                        <input type="file" name="imagen" accept=".jpg,.jpeg,.png,.webp" required class="w-full px-3 py-1.5 taller-input text-xs">
                    </div>
                    <div>
                        <label class="block text-xs mb-1" style="color: var(--taller-muted);">Título interno (opcional)</label>
                        <input type="text" name="titulo" placeholder="Referencia interna: ej. Promo Windows" class="w-full px-3 py-2 taller-input text-xs">
                    </div>
                    <div>
                        <label class="block text-xs mb-1" style="color: var(--taller-muted);">Nota interna (opcional)</label>
                        <input type="text" name="subtitulo" placeholder="Nota interna (opcional)" class="w-full px-3 py-2 taller-input text-xs">
                    </div>
                    <div class="md:col-span-4">
                        <button type="submit" class="px-4 py-2 text-xs font-semibold taller-btn hover:opacity-95">
                            Subir imagen al carrusel
                        </button>
                    </div>
                </form>

                @php $imgs = array_values(array_filter($config['imagenes'] ?? [], fn($s) => is_array($s) && !empty($s['url']))); @endphp
                <div class="pt-3 border-t space-y-3" style="border-color: var(--taller-border);">
                    <h3 class="text-xs font-semibold uppercase tracking-wider" style="color: var(--taller-muted);">
                        Miniaturas actuales del carrusel ({{ count($imgs) }})
                    </h3>

                    @if(count($imgs) > 0)
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                            @foreach($imgs as $idxImg => $img)
                                <div class="taller-input p-3 space-y-2.5 flex flex-col justify-between">
                                    <div class="space-y-2">
                                        <div class="flex items-center justify-between text-[11px]" style="color: var(--taller-muted);">
                                            <span>Banner #{{ $idxImg + 1 }}</span>
                                            <a href="{{ $img['url'] }}" target="_blank" class="underline hover:opacity-80">Ver tamaño real</a>
                                        </div>
                                        <img src="{{ $img['url'] }}" alt="{{ $img['titulo'] ?? ('Banner #' . ($idxImg + 1)) }}" class="w-full h-36 object-cover rounded">
                                        <div class="text-xs">
                                            <p class="font-semibold truncate">{{ $img['titulo'] ?: 'Sin referencia interna' }}</p>
                                            @if(!empty($img['subtitulo']))
                                                <p class="truncate" style="color: var(--taller-muted);">{{ $img['subtitulo'] }}</p>
                                            @endif
                                        </div>
                                    </div>

                                    <form method="POST" action="{{ route('taller.computadoras.autogestion.imagenes.destroy', ['imagenId' => $img['id']]) }}" onsubmit="return confirm('¿Quitar este banner del carrusel?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="w-full px-3 py-1.5 text-xs font-medium rounded border border-rose-500/60 text-rose-300 hover:bg-rose-950/40 transition">
                                            Quitar este banner
                                        </button>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-xs" style="color: var(--taller-muted);">
                            Todavía no hay banners cargados. Sube una imagen arriba para ver su miniatura aquí.
                        </p>
                    @endif
                </div>
            </section>
        @endif

        @if(! $esPromosDescuentos && ! $esInternas && $tab === 'servicios')
            {{-- 3. Servicios --}}
            <section class="taller-card p-6 space-y-4">
                <h2 class="text-base font-semibold">Servicios mostrados en la página pública</h2>

                <form method="POST" action="{{ route('taller.computadoras.autogestion.servicios.store') }}" class="grid grid-cols-1 md:grid-cols-3 gap-3 items-end">
                    @csrf
                    <div>
                        <label class="block text-xs mb-1" style="color: var(--taller-muted);">Nombre del servicio</label>
                        <input type="text" name="titulo" required placeholder="Ej. Cambio de pantalla" class="w-full px-3 py-2 taller-input text-xs">
                    </div>
                    <div>
                        <label class="block text-xs mb-1" style="color: var(--taller-muted);">Descripción</label>
                        <input type="text" name="descripcion" required placeholder="Ej. Pantallas LED/FHD originales" class="w-full px-3 py-2 taller-input text-xs">
                    </div>
                    <div>
                        <button type="submit" class="w-full px-4 py-2 text-xs font-semibold taller-btn hover:opacity-95">
                            Agregar servicio
                        </button>
                    </div>
                </form>

                <div class="space-y-2 pt-2">
                    @foreach(($config['servicios'] ?? []) as $i => $srv)
                        <div class="flex items-center justify-between gap-3 p-3 taller-input text-xs">
                            <div>
                                <p class="font-semibold">{{ $srv['titulo'] ?? $srv['nombre'] ?? 'Servicio' }}</p>
                                <p style="color: var(--taller-muted);">{{ $srv['descripcion'] }}</p>
                            </div>
                            <form method="POST" action="{{ route('taller.computadoras.autogestion.servicios.destroy', ['indice' => $i]) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2.5 py-1 text-[11px] rounded border border-rose-500/60 text-rose-300 hover:bg-rose-950/30">
                                    Quitar
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        @if(! $esPromosDescuentos && ! $esInternas && $tab === 'promociones')
            {{-- 4. Promociones --}}
            <section class="taller-card p-6 space-y-4">
                <h2 class="text-base font-semibold">Promociones</h2>

                <form method="POST" action="{{ route('taller.computadoras.autogestion.promociones.store') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                    @csrf
                    <div>
                        <label class="block text-xs mb-1" style="color: var(--taller-muted);">Etiqueta</label>
                        <input type="text" name="etiqueta" placeholder="Ej. 2X1 / PROMO" class="w-full px-3 py-2 taller-input text-xs">
                    </div>
                    <div>
                        <label class="block text-xs mb-1" style="color: var(--taller-muted);">Título</label>
                        <input type="text" name="titulo" required placeholder="Ej. Mantenimiento preventivo" class="w-full px-3 py-2 taller-input text-xs">
                    </div>
                    <div>
                        <label class="block text-xs mb-1" style="color: var(--taller-muted);">Descripción</label>
                        <input type="text" name="descripcion" required placeholder="Ej. Limpieza + pasta térmica" class="w-full px-3 py-2 taller-input text-xs">
                    </div>
                    <div>
                        <button type="submit" class="w-full px-4 py-2 text-xs font-semibold taller-btn hover:opacity-95">
                            Agregar promoción
                        </button>
                    </div>
                </form>

                <div class="space-y-2 pt-2">
                    @foreach(($config['promociones'] ?? []) as $j => $pr)
                        <div class="flex items-center justify-between gap-3 p-3 taller-input text-xs">
                            <div>
                                <p class="font-semibold">[{{ $pr['etiqueta'] ?? 'PROMO' }}] {{ $pr['titulo'] }}</p>
                                <p style="color: var(--taller-muted);">{{ $pr['descripcion'] }}</p>
                            </div>
                            <form method="POST" action="{{ route('taller.computadoras.autogestion.promociones.destroy', ['indice' => $j]) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2.5 py-1 text-[11px] rounded border border-rose-500/60 text-rose-300 hover:bg-rose-950/30">
                                    Quitar
                                </button>
                            </form>
                        </div>
                    @endforeach
                


                    </div>
                    @if($puedeGestionarPromos && !empty($cmb['id'] ?? null))
<form method="POST" action="{{ route('taller.computadoras.autogestion.combos.pos.destroy', ['comboId' => $cmb['id']]) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-rose-400 hover:underline text-xs">Eliminar</button>
                    </form>
@endif
                </div>
        </div>
    
@endif
</div>
</div>


</div>






@if(($ambito ?? 'publica') === 'promociones_descuentos')
@php
    $rolPromoActual = str_replace(['-', ' '], '_', mb_strtolower(trim((string) (($usuario->rol_empresa ?? null) ?? (\Illuminate\Support\Facades\Auth::user()->rol_empresa ?? '')))));
    $puedeGestionarPromos = in_array($rolPromoActual, ['propietario', 'gerente', 'subgerente', 'sub_gerente', 'admin', 'administrador'], true);
@endphp
@php
    $rolPromoCheck = str_replace(['-', ' '], '_', mb_strtolower(trim((string) (($usuario->rol_empresa ?? null) ?? (\Illuminate\Support\Facades\Auth::user()->rol_empresa ?? '')))));
    $puedeGestionarPromos = in_array($rolPromoCheck, ['propietario', 'gerente', 'subgerente', 'sub_gerente', 'admin', 'administrador'], true);
    $usuarioAuto = \Illuminate\Support\Facades\Auth::user();
    $empActivaAuto = (int) ($usuarioAuto->empresa_id ?? ($empresa->id ?? session('taller_empresa_id', 1) ?: 1));
    $empSlugAuto = preg_replace('/[^a-zA-Z0-9_-]/', '_', (string) $empActivaAuto);
    $rutaPromoAuto = storage_path('app/taller_computadoras/promos_descuentos_' . $empSlugAuto . '.json');
    $cfgPromoAuto = file_exists($rutaPromoAuto) ? (json_decode(file_get_contents($rutaPromoAuto), true) ?: []) : [];
    $combosAuto = is_array($cfgPromoAuto['combos'] ?? null) ? $cfgPromoAuto['combos'] : [];

    // Migrar regla legacy de 1.ª orden si existía activa y aún no está como tarjeta
    $tieneTarjetaPrimera = collect($combosAuto)->contains(fn($c) => ($c['tipo'] ?? '') === 'primera_orden');
    if (! $tieneTarjetaPrimera && array_key_exists('primera_orden_activa', $cfgPromoAuto) && ! empty($cfgPromoAuto['primera_orden_activa'])) {
        array_unshift($combosAuto, [
            'id' => 'cmb_primera_orden_default',
            'nombre' => 'Descuento Automático 1.ª Orden',
            'descripcion' => 'Aplica automáticamente en el POS en la primera orden o compra del cliente.',
            'tipo' => 'primera_orden',
            'primera_modo' => (string) ($cfgPromoAuto['primera_orden_tipo'] ?? 'porcentaje'),
            'valor' => (float) ($cfgPromoAuto['primera_orden_valor'] ?? 10),
            'tope' => $cfgPromoAuto['primera_orden_tope'] ?? null,
            'dias_semana' => [0, 1, 2, 3, 4, 5, 6],
            'sucursales' => (array) ($cfgPromoAuto['primera_orden_sucursales'] ?? []),
            'activo' => true,
        ]);
    }

    $hoyStr = now()->format('Y-m-d');
    $combosEvaluados = [];
    $totalVigentesInit = 0;
    $totalNoVigentesInit = 0;

    foreach ($combosAuto as $cmb) {
        $act = (bool) ($cmb['activo'] ?? true);
        $fIni = trim((string) ($cmb['fecha_inicio'] ?? ''));
        $fFin = trim((string) ($cmb['fecha_fin'] ?? ''));
        $enFecha = ($fIni === '' || $hoyStr >= $fIni) && ($fFin === '' || $hoyStr <= $fFin);
        $esVig = $act && $enFecha;
        $cmb['es_vigente'] = $esVig;
        $cmb['motivo_no_vigente'] = ! $act ? 'Pausada' : (! $enFecha ? 'Fuera de vigencia' : '');

        $tCmb = (string) ($cmb['tipo'] ?? 'descuento_porcentaje');
        $cmb['grupo_filtro'] = match ($tCmb) {
            'precio_fijo_combo' => 'combos',
            '2x1', 'segundo_al_porcentaje' => 'promociones',
            'primera_orden' => 'primera_orden',
            default => 'descuentos',
        };

        if ($esVig) {
            $totalVigentesInit++;
        } else {
            $totalNoVigentesInit++;
        }
        $combosEvaluados[] = $cmb;
    }

    // 1. Cargar sucursales reales del taller (SucursalTaller / sucursales_taller)
    $sucursalesTallerAuto = [];
    try {
        if (class_exists(\Giros\ReparacionComputadoras\Models\SucursalTaller::class)) {
            $rowsSuc = \Giros\ReparacionComputadoras\Models\SucursalTaller::query()
                ->orderByDesc('es_matriz')
                ->orderBy('id')
                ->get();
            foreach ($rowsSuc as $rs) {
                $nomSuc = trim((string) ($rs->nombre ?? ''));
                if ($nomSuc !== '') {
                    $sucursalesTallerAuto[] = [
                        'id' => (string) $rs->id,
                        'nombre' => $nomSuc,
                    ];
                }
            }
        }
    } catch (\Throwable $e) {
    }

    if (count($sucursalesTallerAuto) === 0) {
        foreach (['taller_rep_db', null] as $connName) {
            try {
                $conn = $connName ? \Illuminate\Support\Facades\DB::connection($connName) : \Illuminate\Support\Facades\DB::connection();
                if ($conn->getSchemaBuilder()->hasTable('sucursales_taller')) {
                    $q = $conn->table('sucursales_taller');
                    if ($conn->getSchemaBuilder()->hasColumn('sucursales_taller', 'empresa_id')) {
                        $q->where('empresa_id', $empActivaAuto);
                    }
                    foreach ($q->orderBy('id')->get() as $rs) {
                        $nomSuc = trim((string) ($rs->nombre ?? ''));
                        if ($nomSuc !== '') {
                            $sucursalesTallerAuto[] = ['id' => (string) $rs->id, 'nombre' => $nomSuc];
                        }
                    }
                    if (count($sucursalesTallerAuto) > 0) break;
                }
            } catch (\Throwable $e) {
            }
        }
    }

    if (count($sucursalesTallerAuto) === 0) {
        $sucursalesTallerAuto[] = ['id' => 'matriz', 'nombre' => 'Sucursal Matriz'];
        $sucursalesTallerAuto[] = ['id' => 'norte', 'nombre' => 'Sucursal Norte'];
    }
    $mapaSucursalesAuto = collect($sucursalesTallerAuto)->pluck('nombre', 'id')->all();

    // 2. Cargar artículos por categoría y servicios del taller
    $catalogoTallerAuto = [];
    $nombresVistos = [];

    foreach (['taller_rep_db', null] as $connName) {
        try {
            $conn = $connName ? \Illuminate\Support\Facades\DB::connection($connName) : \Illuminate\Support\Facades\DB::connection();
            $schema = $conn->getSchemaBuilder();
            if ($schema->hasTable('productos_taller')) {
                $mapaCats = [];
                if ($schema->hasTable('categorias_taller')) {
                    foreach ($conn->table('categorias_taller')->get() as $cRow) {
                        $mapaCats[(int) $cRow->id] = trim((string) ($cRow->nombre ?? 'General'));
                    }
                }
                $qProds = $conn->table('productos_taller');
                if ($schema->hasColumn('productos_taller', 'empresa_id')) {
                    $qProds->where('empresa_id', $empActivaAuto);
                }
                foreach ($qProds->orderBy('nombre')->get() as $pr) {
                    $nom = trim((string) ($pr->nombre ?? ''));
                    if ($nom !== '' && ! isset($nombresVistos[mb_strtolower($nom)])) {
                        $nombresVistos[mb_strtolower($nom)] = true;
                        $catNombre = $mapaCats[(int) ($pr->categoria_id ?? 0)] ?? 'General';
                        $precioVal = (float) ($pr->precio_venta ?? $pr->precio ?? $pr->precio_base ?? 0);
                        $catalogoTallerAuto[] = [
                            'nombre' => $nom,
                            'tipo' => $catNombre,
                            'precio' => $precioVal,
                        ];
                    }
                }
                if (count($catalogoTallerAuto) > 0) break;
            }
        } catch (\Throwable $e) {
        }
    }

    $rutaPublicaJson = storage_path('app/giros/reparacion_computadoras/empresa_' . $empSlugAuto . '_publica.json');
    if (file_exists($rutaPublicaJson)) {
        $pubData = json_decode(file_get_contents($rutaPublicaJson), true) ?: [];
        foreach (($pubData['servicios'] ?? []) as $srv) {
            $nom = trim((string) ($srv['titulo'] ?? $srv['nombre'] ?? ''));
            if ($nom !== '' && ! isset($nombresVistos[mb_strtolower($nom)])) {
                $nombresVistos[mb_strtolower($nom)] = true;
                $catalogoTallerAuto[] = [
                    'nombre' => $nom,
                    'tipo' => 'Servicios',
                    'precio' => (float) ($srv['precio'] ?? 0),
                ];
            }
        }
    }

    $nombresDiasPromo = [0 => 'Dom', 1 => 'Lun', 2 => 'Mar', 3 => 'Mié', 4 => 'Jue', 5 => 'Vie', 6 => 'Sáb'];
    $etiquetasMecanica = [
        '2x1' => 'Promoción · 2x1',
        'segundo_al_porcentaje' => 'Promoción · 2.ª unidad %',
        'descuento_porcentaje' => 'Descuento · % directo',
        'descuento_monto_fijo' => 'Descuento · Monto fijo',
        'precio_fijo_combo' => 'Combo · Precio fijo',
        'primera_orden' => '1.ª Orden · Bienvenida',
    ];
@endphp

<div class="space-y-5" id="panelDescuentosPrimeraOrdenCombos">

    {{-- BARRA SUPERIOR: PESTAÑAS VIGENTES / NO VIGENTES + BOTÓN CREAR --}}
    <div class="taller-card p-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" id="btnTabVigentes" data-tab-vigencia="vigentes"
                    class="px-4 py-2 rounded-lg text-xs font-semibold transition cursor-pointer"
                    style="background-color: var(--taller-primary); color: #fff;">
                Vigentes (<span id="cntVigentes">{{ $totalVigentesInit }}</span>)
            </button>
            <button type="button" id="btnTabNoVigentes" data-tab-vigencia="no_vigentes"
                    class="px-4 py-2 rounded-lg text-xs font-semibold transition cursor-pointer"
                    style="background-color: var(--taller-surface); color: var(--taller-muted);">
                No vigentes (<span id="cntNoVigentes">{{ $totalNoVigentesInit }}</span>)
            </button>
        </div>

@if($puedeGestionarPromos)
        <button type="button" id="btnNuevaPromoCombo" class="px-4 py-2 rounded-lg text-xs font-semibold text-white cursor-pointer" style="background-color: var(--taller-primary);">
            + Nueva Promoción / Combo
        </button>
        @else
            <span class="px-3 py-1.5 rounded-lg text-xs font-medium taller-surface" style="color: var(--taller-muted);">Solo visualización</span>
        @endif
    </div>

    {{-- SUBFILTROS POR TIPO DENTRO DE LA PESTAÑA ACTIVA --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2" id="barraSubfiltrosPromo">
            <button type="button" data-subfiltro="todos"
                    class="px-3 py-1.5 rounded-lg text-xs font-medium border cursor-pointer"
                    style="border-color: var(--taller-primary); background-color: var(--taller-primary); color: #fff;">
                Todos (<span id="cntSubTodos">0</span>)
            </button>
            <button type="button" data-subfiltro="combos"
                    class="px-3 py-1.5 rounded-lg text-xs font-medium border cursor-pointer"
                    style="border-color: var(--taller-border); background-color: var(--taller-card); color: var(--taller-muted);">
                Combos (<span id="cntSubCombos">0</span>)
            </button>
            <button type="button" data-subfiltro="promociones"
                    class="px-3 py-1.5 rounded-lg text-xs font-medium border cursor-pointer"
                    style="border-color: var(--taller-border); background-color: var(--taller-card); color: var(--taller-muted);">
                Promociones (<span id="cntSubPromociones">0</span>)
            </button>
            <button type="button" data-subfiltro="descuentos"
                    class="px-3 py-1.5 rounded-lg text-xs font-medium border cursor-pointer"
                    style="border-color: var(--taller-border); background-color: var(--taller-card); color: var(--taller-muted);">
                Descuentos (<span id="cntSubDescuentos">0</span>)
            </button>
            <button type="button" data-subfiltro="primera_orden"
                    class="px-3 py-1.5 rounded-lg text-xs font-medium border cursor-pointer"
                    style="border-color: var(--taller-border); background-color: var(--taller-card); color: var(--taller-muted);">
                1.ª Orden (<span id="cntSubPrimeraOrden">0</span>)
            </button>
        </div>

        <input type="text" id="inputBusquedaPromoCard" placeholder="Buscar por nombre o cupón..." class="px-3 py-1.5 taller-input text-xs w-full sm:w-64">
    </div>

    {{-- TARJETAS DE PROMOCIONES, COMBOS Y DESCUENTOS --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4" id="gridTarjetasPromos">
        @php
    $rolPromoFinal = str_replace(['-', ' '], '_', mb_strtolower(trim((string) (($usuario->rol_empresa ?? null) ?? ($usuarioAuto->rol_empresa ?? null) ?? (\Illuminate\Support\Facades\Auth::user()->rol_empresa ?? '')))));
    $puedeGestionarPromos = in_array($rolPromoFinal, ['propietario', 'gerente', 'subgerente', 'sub_gerente', 'admin', 'administrador'], true);
@endphp
@foreach($combosEvaluados as $cmb)
            @php
                $actCmb = (bool) ($cmb['activo'] ?? true);
                $esVig = (bool) ($cmb['es_vigente'] ?? true);
                $tipoCmb = (string) ($cmb['tipo'] ?? 'descuento_porcentaje');
                $grupoFiltro = (string) ($cmb['grupo_filtro'] ?? 'descuentos');
                $diasCmb = is_array($cmb['dias_semana'] ?? null) ? $cmb['dias_semana'] : [];
                $itemsCmb = is_array($cmb['items'] ?? null) ? $cmb['items'] : [];
                $sucsCmb = is_array($cmb['sucursales'] ?? null) ? $cmb['sucursales'] : [];
                $textoBusq = mb_strtolower(($cmb['nombre'] ?? '') . ' ' . ($cmb['descripcion'] ?? '') . ' ' . ($cmb['cupon'] ?? ''));
            @endphp
            <div data-promo-card
                 data-vigente="{{ $esVig ? '1' : '0' }}"
                 data-grupo="{{ $grupoFiltro }}"
                 data-busqueda="{{ $textoBusq }}"
                 class="taller-card p-4 flex flex-col justify-between space-y-3"
                 style="border-color: {{ $esVig ? 'var(--taller-primary)' : 'var(--taller-border)' }}; {{ $esVig ? '' : 'display:none;' }}">
                <div class="space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-semibold px-2 py-0.5 rounded taller-surface">
                            {{ $etiquetasMecanica[$tipoCmb] ?? $tipoCmb }}
                        </span>
                        <span class="text-[11px] font-semibold {{ $esVig ? 'text-emerald-400' : 'text-zinc-400' }}">
                            {{ $esVig ? '● Vigente' : ('○ ' . ($cmb['motivo_no_vigente'] ?: 'No vigente')) }}
                        </span>
                    </div>

                    <h3 class="text-sm font-bold">{{ $cmb['nombre'] ?? 'Promoción' }}</h3>
                    @if(!empty($cmb['descripcion']))
                        <p class="text-xs" style="color: var(--taller-muted);">{{ $cmb['descripcion'] }}</p>
                    @endif

                    <div class="p-2.5 rounded-lg border text-xs space-y-1 taller-surface" style="border-color: var(--taller-border);">
                        @if($tipoCmb === '2x1')
                            <div class="font-semibold text-emerald-400">Lleva 2 y paga 1 (100% desc. en la 2.ª unidad)</div>
                        @elseif($tipoCmb === 'segundo_al_porcentaje')
                            <div class="font-semibold text-emerald-400">2.ª unidad al {{ (float) ($cmb['valor'] ?? 0) }}% de descuento</div>
                        @elseif($tipoCmb === 'precio_fijo_combo')
                            <div class="font-semibold text-emerald-400">Precio especial de combo: ${{ number_format((float) ($cmb['precio_combo'] ?? $cmb['valor'] ?? 0), 2) }}</div>
                        @elseif($tipoCmb === 'descuento_monto_fijo')
                            <div class="font-semibold text-emerald-400">${{ number_format((float) ($cmb['valor'] ?? 0), 2) }} de descuento directo</div>
                        @elseif($tipoCmb === 'primera_orden')
                            @php $pModo = (string) ($cmb['primera_modo'] ?? 'porcentaje'); @endphp
                            <div class="font-semibold text-emerald-400">
                                1.ª orden: {{ $pModo === 'monto_fijo' ? ('$' . number_format((float) ($cmb['valor'] ?? 0), 2)) : ((float) ($cmb['valor'] ?? 0) . '%') }} de descuento
                                @if(!empty($cmb['tope']))
                                    <span class="font-normal text-xs" style="color: var(--taller-muted);">(Tope ${{ number_format((float) $cmb['tope'], 2) }})</span>
                                @endif
                            </div>
                        @else
                            <div class="font-semibold text-emerald-400">{{ (float) ($cmb['valor'] ?? 0) }}% de descuento directo</div>
                        @endif

                        <div class="text-[11px]" style="color: var(--taller-muted);">
                            <strong>Sucursal vigente:</strong>
                            @if(count($sucsCmb) === 0)
                                Todas las sucursales
                            @else
                                {{ collect($sucsCmb)->map(fn($sid) => $mapaSucursalesAuto[(string) $sid] ?? ('Sucursal #' . $sid))->implode(', ') }}
                            @endif
                        </div>

                        <div class="text-[11px]" style="color: var(--taller-muted);">
                            <strong>Días:</strong>
                            @if(count($diasCmb) === 0 || count($diasCmb) >= 7)
                                Todos los días
                            @else
                                {{ collect($diasCmb)->map(fn($d) => $nombresDiasPromo[(int) $d] ?? '')->filter()->implode(', ') }}
                            @endif
                        </div>

                        @if(!empty($cmb['hora_inicio']) || !empty($cmb['hora_fin']))
                            <div class="text-[11px] text-amber-300">
                                <strong>Horario:</strong> {{ $cmb['hora_inicio'] ?? '00:00' }} a {{ $cmb['hora_fin'] ?? '23:59' }}
                            </div>
                        @endif

                        @if(!empty($cmb['fecha_inicio']) || !empty($cmb['fecha_fin']))
                            <div class="text-[11px]" style="color: var(--taller-muted);">
                                <strong>Vigencia:</strong> {{ $cmb['fecha_inicio'] ?: 'Inicio' }} al {{ $cmb['fecha_fin'] ?: 'Indefinido' }}
                            </div>
                        @endif

                        @if(!empty($cmb['cupon']))
                            <div class="text-[11px] text-indigo-300">
                                <strong>Cupón:</strong> {{ $cmb['cupon'] }}
                            </div>
                        @endif
                    </div>

                    @if(count($itemsCmb) > 0 || !empty($cmb['categoria']))
                        <div class="space-y-1 pt-1">
                            <p class="text-[10px] font-semibold uppercase" style="color: var(--taller-muted);">Artículos / Servicios participantes:</p>
                            <div class="flex flex-wrap gap-1">
                                @foreach($itemsCmb as $itNom)
                                    <span class="text-[10px] px-2 py-0.5 rounded taller-surface border" style="border-color: var(--taller-border);">{{ $itNom }}</span>
                                @endforeach
                                @if(!empty($cmb['categoria']))
                                    <span class="text-[10px] px-2 py-0.5 rounded taller-surface border" style="border-color: var(--taller-border);">Categoría: {{ $cmb['categoria'] }}</span>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>

                <div class="pt-2 border-t flex items-center justify-between gap-2 text-xs" style="border-color: var(--taller-border);">
                    <div class="flex items-center gap-2">
                        @if($puedeGestionarPromos)
                        <form method="POST" action="{{ route('taller.computadoras.autogestion.combos.pos.update', ['comboId' => $cmb['id']]) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="toggle_activo" value="1">
                            <button type="submit" class="px-2.5 py-1 rounded text-xs font-medium cursor-pointer taller-surface">
                                {{ $actCmb ? 'Pausar' : 'Activar' }}
                            </button>
                        </form>
                        <button type="button" data-btn-editar-promo data-promo-json='@json($cmb)' class="px-2.5 py-1 rounded text-xs font-medium cursor-pointer taller-surface">
                            Editar
                        </button>
                    @else
                        <span class="text-[11px]" style="color: var(--taller-muted);">Solo visualización</span>
                    @endif
                    </div>
                    @if($puedeGestionarPromos)
<form method="POST" action="{{ route('taller.computadoras.autogestion.combos.pos.destroy', ['comboId' => $cmb['id']]) }}" onsubmit="return confirm('¿Eliminar esta promoción o combo?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-rose-400 hover:underline text-xs font-medium cursor-pointer">Eliminar</button>
                    </form>
@endif
                </div>
            </div>
        @endforeach
    </div>

    {{-- MENSAJE VACÍO --}}
    <div id="msgVacioPromos" style="display:none;" class="taller-card p-8 text-center text-xs" style="color: var(--taller-muted);">
        No hay elementos en <strong id="lblPestanaVacia">Vigentes</strong> para el filtro seleccionado. Usa <strong>+ Nueva Promoción / Combo</strong> para crear uno.
    </div>

    {{-- MODAL DE CREACIÓN / EDICIÓN (VANILLA JS) --}}
    <div id="modalNuevaPromoTaller" style="display:none;" class="fixed inset-0 z-50 overflow-y-auto bg-black/75 items-center justify-center p-4">
        <div class="taller-card p-6 max-w-3xl w-full space-y-4 max-h-[92vh] overflow-y-auto relative">
            <div class="flex items-center justify-between border-b pb-3" style="border-color: var(--taller-border);">
                <h3 class="text-sm font-bold" id="tituloModalPromo">Nueva Promoción, Combo o Descuento</h3>
                <button type="button" id="btnCerrarModalPromoX" class="text-lg cursor-pointer px-2" style="color: var(--taller-muted);">&times;</button>
            </div>

            <form method="POST" id="formModalPromoTaller" action="{{ route('taller.computadoras.autogestion.descuentos.pos.store') }}" class="space-y-4 text-xs">
                @csrf
                <input type="hidden" name="combo_id" id="inpComboId" value="">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block mb-1 font-medium">Nombre *</label>
                        <input type="text" name="combo_nombre" id="inpComboNombre" required placeholder="Ej. Combo SSD 512GB + Instalación" class="w-full px-3 py-2 taller-input text-xs">
                    </div>
                    <div>
                        <label class="block mb-1 font-medium">Tipo / Mecánica *</label>
                        <select name="combo_tipo" id="selComboTipo" class="w-full px-3 py-2 taller-input text-xs">
                            <option value="precio_fijo_combo">Combo · Paquete a precio fijo ($)</option>
                            <option value="2x1">Promoción · 2x1 (Lleva 2 y paga 1)</option>
                            <option value="segundo_al_porcentaje">Promoción · 2.ª unidad al % de descuento</option>
                            <option value="descuento_porcentaje">Descuento · Porcentaje directo (%)</option>
                            <option value="descuento_monto_fijo">Descuento · Monto fijo ($)</option>
                            <option value="primera_orden">1.ª Orden · Descuento automático primera orden</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block mb-1 font-medium">Descripción o condiciones (opcional)</label>
                    <input type="text" name="combo_descripcion" id="inpComboDescripcion" placeholder="Ej. Aplica en diagnóstico + limpieza o cambio de disco" class="w-full px-3 py-2 taller-input text-xs">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div id="grpPrimeraModo" style="display:none;">
                        <label class="block mb-1 font-medium">Modalidad 1.ª orden</label>
                        <select name="combo_primera_modo" id="selPrimeraModo" class="w-full px-3 py-2 taller-input text-xs">
                            <option value="porcentaje">Porcentaje (%)</option>
                            <option value="monto_fijo">Monto fijo ($)</option>
                        </select>
                    </div>

                    <div id="grpValorDesc" style="display:none;">
                        <label class="block mb-1 font-medium" id="lblValorDesc">% de descuento</label>
                        <input type="number" step="0.01" min="0" name="combo_valor" id="inpComboValor" placeholder="Ej. 15" class="w-full px-3 py-2 taller-input text-xs">
                    </div>

                    <div id="grpPrecioCombo">
                        <label class="block mb-1 font-medium">Precio final del combo ($)</label>
                        <input type="number" step="0.01" min="0" name="combo_precio" id="inpComboPrecio" placeholder="Ej. 899.00" class="w-full px-3 py-2 taller-input text-xs">
                    </div>

                    <div id="grpTopePrimera" style="display:none;">
                        <label class="block mb-1 font-medium">Tope máximo ($) (opcional)</label>
                        <input type="number" step="0.01" min="0" name="combo_tope" id="inpComboTope" placeholder="Sin tope" class="w-full px-3 py-2 taller-input text-xs">
                    </div>

                    <div id="grpCupon">
                        <label class="block mb-1 font-medium">Cupón opcional</label>
                        <input type="text" name="combo_cupon" id="inpComboCupon" placeholder="Ej. TALLER10" class="w-full px-3 py-2 taller-input text-xs uppercase">
                    </div>

                    <div id="grpCategoria">
                        <label class="block mb-1 font-medium">Categoría (opcional)</label>
                        <input type="text" name="combo_categoria" id="inpComboCategoria" placeholder="Ej. Almacenamiento o Mantenimiento" class="w-full px-3 py-2 taller-input text-xs">
                    </div>
                </div>

                {{-- Sucursales donde es vigente --}}
                <div class="p-3 rounded-xl border space-y-2 taller-surface" style="border-color: var(--taller-border);">
                    <div class="flex items-center justify-between">
                        <span class="font-semibold">Sucursal(es) donde es vigente:</span>
                        <label class="inline-flex items-center gap-1.5 cursor-pointer">
                            <input type="checkbox" id="chkTodasSucursales" checked class="rounded">
                            <span>Todas las sucursales</span>
                        </label>
                    </div>
                    <div class="flex flex-wrap gap-2" id="contenedorSucursalesPromo">
                        @foreach($sucursalesTallerAuto as $sucItem)
                            <label class="px-2.5 py-1.5 rounded-lg border flex items-center gap-1.5 cursor-pointer taller-card" style="border-color: var(--taller-border);">
                                <input type="checkbox" name="combo_sucursales[]" value="{{ $sucItem['id'] }}" class="chk-sucursal-promo rounded">
                                <span>{{ $sucItem['nombre'] }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                {{-- Días y horarios --}}
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <span class="font-medium">Días válidos:</span>
                        <label class="inline-flex items-center gap-1.5 cursor-pointer">
                            <input type="checkbox" id="chkTodosDias" checked class="rounded">
                            <span>Todos los días</span>
                        </label>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @foreach([1 => 'Lun', 2 => 'Mar', 3 => 'Mié', 4 => 'Jue', 5 => 'Vie', 6 => 'Sáb', 0 => 'Dom'] as $dNum => $dNom)
                            <label class="px-2.5 py-1 rounded border flex items-center gap-1.5 cursor-pointer taller-surface" style="border-color: var(--taller-border);">
                                <input type="checkbox" name="combo_dias[]" value="{{ $dNum }}" checked class="chk-dia-promo rounded">
                                <span>{{ $dNom }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div>
                        <label class="block mb-1 font-medium">Hora inicio</label>
                        <input type="time" name="combo_hora_inicio" id="inpHoraInicio" class="w-full px-3 py-2 taller-input text-xs">
                    </div>
                    <div>
                        <label class="block mb-1 font-medium">Hora fin</label>
                        <input type="time" name="combo_hora_fin" id="inpHoraFin" class="w-full px-3 py-2 taller-input text-xs">
                    </div>
                    <div>
                        <label class="block mb-1 font-medium">Vigencia desde</label>
                        <input type="date" name="combo_fecha_inicio" id="inpFechaInicio" class="w-full px-3 py-2 taller-input text-xs">
                    </div>
                    <div>
                        <label class="block mb-1 font-medium">Vigencia hasta</label>
                        <input type="date" name="combo_fecha_fin" id="inpFechaFin" class="w-full px-3 py-2 taller-input text-xs">
                    </div>
                </div>

                {{-- Listado de artículos y servicios específicos --}}
                <div id="grpArticulosParticipantes" class="p-3 rounded-xl border space-y-2 taller-surface" style="border-color: var(--taller-border);">
                    <div class="flex items-center justify-between">
                        <span class="font-semibold">Artículos / Servicios específicos que participan:</span>
                        <span class="text-[11px] font-semibold" id="lblContadorArticulos">0 seleccionados</span>
                    </div>

                    <div id="tagsArticulosSeleccionados" style="display:none;" class="flex flex-wrap gap-1.5 p-2 rounded-lg taller-card border" style="border-color: var(--taller-border);"></div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <input type="text" id="inpBuscarArticuloCatalogo" placeholder="Buscar artículo o servicio en catálogo..." class="sm:col-span-2 px-3 py-1.5 taller-input text-xs">
                        <div class="flex gap-1">
                            <input type="text" id="inpNuevoArticuloManual" placeholder="Agregar artículo manual..." class="w-full px-2.5 py-1.5 taller-input text-xs">
                            <button type="button" id="btnAgregarArticuloManual" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold text-white cursor-pointer" style="background-color: var(--taller-primary);">+</button>
                        </div>
                    </div>

                    <div id="listaCatalogoArticulos" class="max-h-40 overflow-y-auto rounded-lg border divide-y taller-card" style="border-color: var(--taller-border);">
                        @forelse($catalogoTallerAuto as $catItem)
                            <label data-item-catalogo data-nombre-lower="{{ mb_strtolower($catItem['nombre']) }}" class="flex items-center justify-between gap-2 px-3 py-2 cursor-pointer hover:opacity-85 select-none">
                                <span class="flex items-center gap-2 min-w-0">
                                    <input type="checkbox" name="combo_items[]" value="{{ $catItem['nombre'] }}" class="chk-articulo-promo rounded">
                                    <span class="truncate">{{ $catItem['nombre'] }}</span>
                                </span>
                                <span class="text-[11px] shrink-0" style="color: var(--taller-muted);">
                                    {{ $catItem['tipo'] }}{{ ($catItem['precio'] ?? 0) > 0 ? (' · $' . number_format((float) $catItem['precio'], 2)) : '' }}
                                </span>
                            </label>
                        @empty
                            <div id="msgCatalogoVacio" class="p-3 text-center text-[11px]" style="color: var(--taller-muted);">
                                No hay artículos precargados. Escribe el nombre en "Agregar artículo manual..." y pulsa +.
                            </div>
                        @endforelse
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t" style="border-color: var(--taller-border);">
                    <button type="button" id="btnCancelarModalPromo" class="px-4 py-2 rounded-lg taller-surface cursor-pointer">Cancelar</button>
                    <button type="submit" class="px-5 py-2 rounded-lg font-semibold text-white cursor-pointer" style="background-color: var(--taller-primary);">
                        Guardar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    let tabVigenciaActual = 'vigentes';
    let subfiltroActual = 'todos';

    const btnTabVig = document.getElementById('btnTabVigentes');
    const btnTabNoVig = document.getElementById('btnTabNoVigentes');
    const btnsSub = document.querySelectorAll('#barraSubfiltrosPromo [data-subfiltro]');
    const inpBusq = document.getElementById('inputBusquedaPromoCard');
    const cards = Array.from(document.querySelectorAll('#gridTarjetasPromos [data-promo-card]'));
    const msgVacio = document.getElementById('msgVacioPromos');
    const lblPestanaVacia = document.getElementById('lblPestanaVacia');

    function actualizarVistaYContadores() {
        const vigTarget = tabVigenciaActual === 'vigentes' ? '1' : '0';
        const q = (inpBusq ? inpBusq.value : '').toLowerCase().trim();

        let totalVig = 0;
        let totalNoVig = 0;
        const conteosSub = { todos: 0, combos: 0, promociones: 0, descuentos: 0, primera_orden: 0 };
        let visibles = 0;

        cards.forEach(function (card) {
            const esVig = card.getAttribute('data-vigente') === '1';
            const grupo = card.getAttribute('data-grupo') || 'descuentos';
            const busq = card.getAttribute('data-busqueda') || '';

            if (esVig) totalVig++; else totalNoVig++;

            if (card.getAttribute('data-vigente') === vigTarget) {
                conteosSub.todos++;
                if (Object.prototype.hasOwnProperty.call(conteosSub, grupo)) {
                    conteosSub[grupo]++;
                }
                const pasaSub = (subfiltroActual === 'todos' || subfiltroActual === grupo);
                const pasaBusq = (!q || busq.includes(q));
                if (pasaSub && pasaBusq) {
                    card.style.display = 'flex';
                    visibles++;
                } else {
                    card.style.display = 'none';
                }
            } else {
                card.style.display = 'none';
            }
        });

        const elVig = document.getElementById('cntVigentes');
        const elNoVig = document.getElementById('cntNoVigentes');
        if (elVig) elVig.textContent = totalVig;
        if (elNoVig) elNoVig.textContent = totalNoVig;

        const mapIds = {
            todos: 'cntSubTodos',
            combos: 'cntSubCombos',
            promociones: 'cntSubPromociones',
            descuentos: 'cntSubDescuentos',
            primera_orden: 'cntSubPrimeraOrden',
        };
        Object.keys(mapIds).forEach(function (k) {
            const el = document.getElementById(mapIds[k]);
            if (el) el.textContent = conteosSub[k] || 0;
        });

        if (btnTabVig && btnTabNoVig) {
            btnTabVig.style.backgroundColor = tabVigenciaActual === 'vigentes' ? 'var(--taller-primary)' : 'var(--taller-surface)';
            btnTabVig.style.color = tabVigenciaActual === 'vigentes' ? '#fff' : 'var(--taller-muted)';
            btnTabNoVig.style.backgroundColor = tabVigenciaActual === 'no_vigentes' ? 'var(--taller-primary)' : 'var(--taller-surface)';
            btnTabNoVig.style.color = tabVigenciaActual === 'no_vigentes' ? '#fff' : 'var(--taller-muted)';
        }

        btnsSub.forEach(function (b) {
            const activo = b.getAttribute('data-subfiltro') === subfiltroActual;
            b.style.borderColor = activo ? 'var(--taller-primary)' : 'var(--taller-border)';
            b.style.backgroundColor = activo ? 'var(--taller-primary)' : 'var(--taller-card)';
            b.style.color = activo ? '#fff' : 'var(--taller-muted)';
        });

        if (msgVacio) {
            msgVacio.style.display = visibles === 0 ? 'block' : 'none';
            if (lblPestanaVacia) {
                lblPestanaVacia.textContent = tabVigenciaActual === 'vigentes' ? 'Vigentes' : 'No vigentes';
            }
        }
    }

    if (btnTabVig) {
        btnTabVig.addEventListener('click', function () {
            tabVigenciaActual = 'vigentes';
            actualizarVistaYContadores();
        });
    }
    if (btnTabNoVig) {
        btnTabNoVig.addEventListener('click', function () {
            tabVigenciaActual = 'no_vigentes';
            actualizarVistaYContadores();
        });
    }
    btnsSub.forEach(function (b) {
        b.addEventListener('click', function () {
            subfiltroActual = b.getAttribute('data-subfiltro') || 'todos';
            actualizarVistaYContadores();
        });
    });
    if (inpBusq) {
        inpBusq.addEventListener('input', actualizarVistaYContadores);
    }

    // Modal y campos dinámicos
    const modal = document.getElementById('modalNuevaPromoTaller');
    const selTipo = document.getElementById('selComboTipo');
    const selPrimeraModo = document.getElementById('selPrimeraModo');

    function sincronizarCamposTipo() {
        const t = selTipo ? selTipo.value : 'precio_fijo_combo';
        const pModo = selPrimeraModo ? selPrimeraModo.value : 'porcentaje';

        const grpPrimeraModo = document.getElementById('grpPrimeraModo');
        const grpValorDesc = document.getElementById('grpValorDesc');
        const lblValorDesc = document.getElementById('lblValorDesc');
        const grpPrecioCombo = document.getElementById('grpPrecioCombo');
        const grpTopePrimera = document.getElementById('grpTopePrimera');
        const grpCupon = document.getElementById('grpCupon');
        const grpCategoria = document.getElementById('grpCategoria');
        const grpArticulos = document.getElementById('grpArticulosParticipantes');

        if (grpPrimeraModo) grpPrimeraModo.style.display = (t === 'primera_orden') ? 'block' : 'none';
        if (grpTopePrimera) grpTopePrimera.style.display = (t === 'primera_orden') ? 'block' : 'none';
        if (grpPrecioCombo) grpPrecioCombo.style.display = (t === 'precio_fijo_combo') ? 'block' : 'none';

        const mostrarValor = (t === 'segundo_al_porcentaje' || t === 'descuento_porcentaje' || t === 'descuento_monto_fijo' || t === 'primera_orden');
        if (grpValorDesc) grpValorDesc.style.display = mostrarValor ? 'block' : 'none';
        if (lblValorDesc) {
            const esMonto = (t === 'descuento_monto_fijo' || (t === 'primera_orden' && pModo === 'monto_fijo'));
            lblValorDesc.textContent = esMonto ? 'Monto de descuento ($)' : '% de descuento';
        }

        if (grpCupon) grpCupon.style.display = (t !== 'primera_orden') ? 'block' : 'none';
        if (grpCategoria) grpCategoria.style.display = (t !== 'primera_orden') ? 'block' : 'none';
        if (grpArticulos) grpArticulos.style.display = (t !== 'primera_orden') ? 'block' : 'none';
    }

    function actualizarTagsArticulos() {
        const chks = Array.from(document.querySelectorAll('.chk-articulo-promo'));
        const sel = chks.filter(c => c.checked).map(c => c.value);
        const lbl = document.getElementById('lblContadorArticulos');
        const box = document.getElementById('tagsArticulosSeleccionados');
        if (lbl) lbl.textContent = sel.length + ' seleccionados';
        if (box) {
            if (sel.length === 0) {
                box.style.display = 'none';
                box.innerHTML = '';
            } else {
                box.style.display = 'flex';
                box.innerHTML = '';
                sel.forEach(function (nombre) {
                    const sp = document.createElement('span');
                    sp.className = 'inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-[11px] font-medium taller-surface';
                    sp.textContent = nombre + ' ';
                    const btnX = document.createElement('button');
                    btnX.type = 'button';
                    btnX.className = 'text-rose-400 font-bold cursor-pointer';
                    btnX.textContent = '×';
                    btnX.addEventListener('click', function () {
                        const target = chks.find(c => c.value === nombre);
                        if (target) target.checked = false;
                        actualizarTagsArticulos();
                    });
                    sp.appendChild(btnX);
                    box.appendChild(sp);
                });
            }
        }
    }

    function agregarOpcionCatalogo(nombre, marcado) {
        const lista = document.getElementById('listaCatalogoArticulos');
        if (!lista) return;
        const msgV = document.getElementById('msgCatalogoVacio');
        if (msgV) msgV.remove();

        const existente = Array.from(lista.querySelectorAll('.chk-articulo-promo'))
            .find(c => c.value.toLowerCase() === nombre.toLowerCase());
        if (existente) {
            existente.checked = marcado;
            actualizarTagsArticulos();
            return;
        }

        const lbl = document.createElement('label');
        lbl.setAttribute('data-item-catalogo', '');
        lbl.setAttribute('data-nombre-lower', nombre.toLowerCase());
        lbl.className = 'flex items-center justify-between gap-2 px-3 py-2 cursor-pointer hover:opacity-85 select-none';

        const left = document.createElement('span');
        left.className = 'flex items-center gap-2 min-w-0';

        const chk = document.createElement('input');
        chk.type = 'checkbox';
        chk.name = 'combo_items[]';
        chk.value = nombre;
        chk.checked = marcado;
        chk.className = 'chk-articulo-promo rounded';
        chk.addEventListener('change', actualizarTagsArticulos);

        const txt = document.createElement('span');
        txt.className = 'truncate';
        txt.textContent = nombre;

        left.appendChild(chk);
        left.appendChild(txt);

        const right = document.createElement('span');
        right.className = 'text-[11px] shrink-0';
        right.style.color = 'var(--taller-muted)';
        right.textContent = 'Artículo específico';

        lbl.appendChild(left);
        lbl.appendChild(right);
        lista.prepend(lbl);
        actualizarTagsArticulos();
    }

    function abrirModalConDatos(datos) {
        if (!modal) return;
        document.getElementById('tituloModalPromo').textContent = datos ? 'Editar Promoción, Combo o Descuento' : 'Nueva Promoción, Combo o Descuento';
        document.getElementById('inpComboId').value = datos ? (datos.id || '') : '';
        document.getElementById('inpComboNombre').value = datos ? (datos.nombre || '') : '';
        document.getElementById('selComboTipo').value = datos ? (datos.tipo || 'precio_fijo_combo') : 'precio_fijo_combo';
        document.getElementById('inpComboDescripcion').value = datos ? (datos.descripcion || '') : '';
        document.getElementById('selPrimeraModo').value = datos ? (datos.primera_modo || 'porcentaje') : 'porcentaje';
        document.getElementById('inpComboValor').value = datos ? (datos.valor ?? '') : '15';
        document.getElementById('inpComboPrecio').value = datos ? (datos.precio_combo ?? '') : '';
        document.getElementById('inpComboTope').value = datos ? (datos.tope ?? '') : '';
        document.getElementById('inpComboCupon').value = datos ? (datos.cupon || '') : '';
        document.getElementById('inpComboCategoria').value = datos ? (datos.categoria || '') : '';
        document.getElementById('inpHoraInicio').value = datos ? (datos.hora_inicio || '') : '';
        document.getElementById('inpHoraFin').value = datos ? (datos.hora_fin || '') : '';
        document.getElementById('inpFechaInicio').value = datos ? (datos.fecha_inicio || '') : '';
        document.getElementById('inpFechaFin').value = datos ? (datos.fecha_fin || '') : '';

        // Sucursales
        const sucs = datos && Array.isArray(datos.sucursales) ? datos.sucursales.map(String) : [];
        const chksSuc = document.querySelectorAll('.chk-sucursal-promo');
        chksSuc.forEach(c => { c.checked = sucs.includes(String(c.value)); });
        const chkTodasSuc = document.getElementById('chkTodasSucursales');
        if (chkTodasSuc) chkTodasSuc.checked = (chksSuc.length > 0 && sucs.length === chksSuc.length);

        // Días
        const dias = datos && Array.isArray(datos.dias_semana) && datos.dias_semana.length > 0
            ? datos.dias_semana.map(Number)
            : [0, 1, 2, 3, 4, 5, 6];
        const chksDia = document.querySelectorAll('.chk-dia-promo');
        chksDia.forEach(c => { c.checked = dias.includes(Number(c.value)); });
        const chkTodosDias = document.getElementById('chkTodosDias');
        if (chkTodosDias) chkTodosDias.checked = (dias.length === 7);

        // Artículos
        const items = datos && Array.isArray(datos.items) ? datos.items : [];
        document.querySelectorAll('.chk-articulo-promo').forEach(c => { c.checked = false; });
        items.forEach(it => agregarOpcionCatalogo(it, true));
        actualizarTagsArticulos();

        sincronizarCamposTipo();
        modal.style.display = 'flex';
    }

    function cerrarModal() {
        if (modal) modal.style.display = 'none';
    }

    const btnNueva = document.getElementById('btnNuevaPromoCombo');
    if (btnNueva) btnNueva.addEventListener('click', function () { abrirModalConDatos(null); });

    const btnCerrarX = document.getElementById('btnCerrarModalPromoX');
    const btnCancelar = document.getElementById('btnCancelarModalPromo');
    if (btnCerrarX) btnCerrarX.addEventListener('click', cerrarModal);
    if (btnCancelar) btnCancelar.addEventListener('click', cerrarModal);
    if (modal) {
        modal.addEventListener('click', function (e) {
            if (e.target === modal) cerrarModal();
        });
    }

    document.querySelectorAll('[data-btn-editar-promo]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            try {
                const raw = btn.getAttribute('data-promo-json');
                const obj = raw ? JSON.parse(raw) : null;
                abrirModalConDatos(obj);
            } catch (e) {
                abrirModalConDatos(null);
            }
        });
    });

    if (selTipo) selTipo.addEventListener('change', sincronizarCamposTipo);
    if (selPrimeraModo) selPrimeraModo.addEventListener('change', sincronizarCamposTipo);

    const chkTodosDias = document.getElementById('chkTodosDias');
    if (chkTodosDias) {
        chkTodosDias.addEventListener('change', function () {
            document.querySelectorAll('.chk-dia-promo').forEach(c => { c.checked = chkTodosDias.checked; });
        });
    }
    document.querySelectorAll('.chk-dia-promo').forEach(function (c) {
        c.addEventListener('change', function () {
            const all = Array.from(document.querySelectorAll('.chk-dia-promo'));
            if (chkTodosDias) chkTodosDias.checked = all.every(x => x.checked);
        });
    });

    const chkTodasSuc = document.getElementById('chkTodasSucursales');
    if (chkTodasSuc) {
        chkTodasSuc.addEventListener('change', function () {
            if (chkTodasSuc.checked) {
                document.querySelectorAll('.chk-sucursal-promo').forEach(c => { c.checked = false; });
            }
        });
    }
    document.querySelectorAll('.chk-sucursal-promo').forEach(function (c) {
        c.addEventListener('change', function () {
            const anyChecked = Array.from(document.querySelectorAll('.chk-sucursal-promo')).some(x => x.checked);
            if (chkTodasSuc) chkTodasSuc.checked = !anyChecked;
        });
    });

    document.querySelectorAll('.chk-articulo-promo').forEach(function (c) {
        c.addEventListener('change', actualizarTagsArticulos);
    });

    const inpBuscarArt = document.getElementById('inpBuscarArticuloCatalogo');
    if (inpBuscarArt) {
        inpBuscarArt.addEventListener('input', function () {
            const q = inpBuscarArt.value.toLowerCase().trim();
            document.querySelectorAll('[data-item-catalogo]').forEach(function (row) {
                const nom = row.getAttribute('data-nombre-lower') || '';
                row.style.display = (!q || nom.includes(q)) ? 'flex' : 'none';
            });
        });
    }

    const btnAddManual = document.getElementById('btnAgregarArticuloManual');
    const inpManual = document.getElementById('inpNuevoArticuloManual');
    if (btnAddManual && inpManual) {
        btnAddManual.addEventListener('click', function () {
            const val = inpManual.value.trim();
            if (!val) return;
            agregarOpcionCatalogo(val, true);
            inpManual.value = '';
        });
        inpManual.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                btnAddManual.click();
            }
        });
    }

    // Inicializar recuentos y filtros al cargar
    actualizarVistaYContadores();
});
</script>
@endif
</body>
</html>

<script>
document.addEventListener('change', function (e) {
    const target = e.target;
    if (!target) return;

    if (target.id === 'chkTodasSucursales') {
        const estado = Boolean(target.checked);
        document.querySelectorAll('.chk-sucursal-promo').forEach(function (chk) {
            chk.checked = estado;
        });
        return;
    }

    if (target.classList && target.classList.contains('chk-sucursal-promo')) {
        const chkTodas = document.getElementById('chkTodasSucursales');
        const todas = Array.from(document.querySelectorAll('.chk-sucursal-promo'));
        if (chkTodas && todas.length > 0) {
            chkTodas.checked = todas.every(function (c) { return c.checked; });
        }
    }
});
</script>

<script>
function aplicarPresetInterno(clave) {
    const presets = {
        indigo: {
            primario: '#6366f1',
            acento: '#10b981',
            fondo: '#09090b',
            tarjeta: '#111115',
            fuente: 'Inter, system-ui, -apple-system, sans-serif',
            claro: false
        },
        esmeralda: {
            primario: '#10b981',
            acento: '#38bdf8',
            fondo: '#07110e',
            tarjeta: '#0f1d19',
            fuente: 'Inter, system-ui, -apple-system, sans-serif',
            claro: false
        },
        ambar: {
            primario: '#f59e0b',
            acento: '#6366f1',
            fondo: '#0c0a07',
            tarjeta: '#16120c',
            fuente: 'Georgia, serif',
            claro: false
        },
        claro: {
            primario: '#4f46e5',
            acento: '#059669',
            fondo: '#f4f6f9',
            tarjeta: '#ffffff',
            fuente: 'Inter, system-ui, -apple-system, sans-serif',
            claro: true
        }
    };

    const p = presets[clave];
    if (!p) return;

    const form = document.querySelector('input[name="color_primario"]')?.closest('form');
    if (!form) return;

    const inpPrimario = form.querySelector('input[name="color_primario"]');
    const inpAcento   = form.querySelector('input[name="color_acento"]');
    const inpFondo    = form.querySelector('input[name="color_fondo"]');
    const inpTarjeta  = form.querySelector('input[name="color_tarjeta"]');
    const selFuente   = form.querySelector('select[name="fuente_familia"]');

    if (inpPrimario) inpPrimario.value = p.primario;
    if (inpAcento)   inpAcento.value   = p.acento;
    if (inpFondo)    inpFondo.value    = p.fondo;
    if (inpTarjeta)  inpTarjeta.value  = p.tarjeta;

    if (selFuente) {
        const existe = Array.from(selFuente.options).some(opt => opt.value === p.fuente);
        if (existe) {
            selFuente.value = p.fuente;
        }
    }

    const root = document.documentElement;
    root.style.setProperty('--taller-primary', p.primario);
    root.style.setProperty('--taller-accent', p.acento);
    root.style.setProperty('--taller-bg', p.fondo);
    root.style.setProperty('--taller-card', p.tarjeta);
    if (selFuente && selFuente.value) {
        root.style.setProperty('--taller-font', selFuente.value);
    }

    if (p.claro) {
        root.style.setProperty('--taller-surface', '#e2e8f0');
        root.style.setProperty('--taller-text', '#0f172a');
        root.style.setProperty('--taller-muted', '#475569');
        root.style.setProperty('--taller-border', '#cbd5e1');
        document.documentElement.style.colorScheme = 'light';
        document.documentElement.classList.toggle('tema-claro-taller', true);
    } else {
        root.style.setProperty('--taller-surface', '#18181b');
        root.style.setProperty('--taller-text', '#f4f4f5');
        root.style.setProperty('--taller-muted', '#a1a1aa');
        root.style.setProperty('--taller-border', '#27272a');
        document.documentElement.style.colorScheme = 'dark';
        document.documentElement.classList.toggle('tema-claro-taller', false);
    }
}
</script>
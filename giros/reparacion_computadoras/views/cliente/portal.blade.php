<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Equipos en Reparación — {{ $empresa->nombre ?? 'Taller' }}</title>
    <style>
        @php
            $transpPct = max(0, min(85, (int) ($config['transparencia_flotantes'] ?? 25)));
            $alphaFloat = round((100 - $transpPct) / 100, 2);

            $parseHexRgb = static function (?string $hex, string $fallback = '17, 17, 21'): string {
                $h = ltrim(trim((string) $hex), '#');
                if (strlen($h) === 3) {
                    $h = $h[0].$h[0].$h[1].$h[1].$h[2].$h[2];
                }
                if (strlen($h) !== 6 || ! ctype_xdigit($h)) {
                    return $fallback;
                }
                return hexdec(substr($h, 0, 2)) . ', ' . hexdec(substr($h, 2, 2)) . ', ' . hexdec(substr($h, 4, 2));
            };

            $bgHex = trim((string) ($config['color_fondo'] ?? '#09090b'));
            if ($bgHex === '') { $bgHex = '#09090b'; }
            $cardHex = trim((string) ($config['color_tarjeta'] ?? '#111115'));
            if ($cardHex === '') { $cardHex = '#111115'; }
            $primHex = trim((string) ($config['color_primario'] ?? '#6366f1'));
            if ($primHex === '') { $primHex = '#6366f1'; }
            $accHex = trim((string) ($config['color_acento'] ?? '#10b981'));
            if ($accHex === '') { $accHex = '#10b981'; }

            $bgRgb = $parseHexRgb($bgHex, '9, 9, 11');
            $cardRgb = $parseHexRgb($cardHex, '17, 17, 21');
            $primRgb = $parseHexRgb($primHex, '99, 102, 241');
            $accRgb = $parseHexRgb($accHex, '16, 185, 129');

            $cardRgba = "rgba({$cardRgb}, {$alphaFloat})";
            $surfRgba = "rgba({$cardRgb}, " . max(0.35, round($alphaFloat * 0.85, 2)) . ")";

            $fondoImg = trim((string) ($config['fondo_imagen'] ?? ''));
            $degTipo = (string) ($config['fondo_degradado'] ?? 'oscuro_suave');
            $fondoEstatico = (bool) ($config['fondo_estatico'] ?? true);

            $capas = [];
            if ($degTipo === 'oscuro_suave') {
                $capas[] = "linear-gradient(180deg, rgba({$bgRgb}, 0.55) 0%, rgba({$bgRgb}, 0.80) 100%)";
            } elseif ($degTipo === 'diagonal_primario') {
                $capas[] = "linear-gradient(135deg, rgba({$primRgb}, 0.35) 0%, rgba({$bgRgb}, 0.82) 70%)";
            } elseif ($degTipo === 'horizontal_acento') {
                $capas[] = "linear-gradient(90deg, rgba({$bgRgb}, 0.82) 0%, rgba({$accRgb}, 0.28) 100%)";
            } elseif ($degTipo === 'vertical_profundo') {
                $capas[] = "linear-gradient(180deg, rgba({$bgRgb}, 0.35) 0%, rgba({$bgRgb}, 0.90) 100%)";
            }
            if ($fondoImg !== '') {
                $capas[] = 'url("' . e($fondoImg) . '")';
            }
            $bgImageCss = implode(', ', $capas);
        @endphp
        :root {
            --taller-font: {{ $config['fuente_familia'] ?? 'Inter, system-ui, -apple-system, sans-serif' }};
            --taller-primary: {{ $primHex }};
            --taller-accent: {{ $accHex }};
            --taller-bg: {{ $bgHex }};
            --taller-card: {{ $cardHex }};
            --taller-card-rgba: {{ $cardRgba }};
            --taller-surface: #18181b;
            --taller-surface-rgba: {{ $surfRgba }};
            --taller-text: #f4f4f5;
            --taller-muted: #a1a1aa;
            --taller-border: #27272a;
        }
        html { background-color: #09090b; color-scheme: dark; scroll-behavior: smooth; }
        body {
            font-family: var(--taller-font);
            background-color: var(--taller-bg);
            color: var(--taller-text);
            @if($bgImageCss !== '')
                background-image: {!! $bgImageCss !!};
                background-size: cover;
                background-position: center center;
                background-repeat: no-repeat;
                background-attachment: {{ $fondoEstatico ? 'fixed' : 'scroll' }};
            @endif
        }
        .taller-card { background-color: var(--taller-card-rgba); backdrop-filter: blur(8px); border: 1px solid var(--taller-border); border-radius: 0.75rem; }
        .taller-input { background-color: var(--taller-surface-rgba); backdrop-filter: blur(6px); border: 1px solid var(--taller-border); border-radius: 0.75rem; }
        .taller-btn { background-color: var(--taller-primary); color: #ffffff; border-radius: 0.75rem; }
        ::-webkit-scrollbar { width: 10px; height: 10px; }
        ::-webkit-scrollbar-track { background: var(--taller-bg); }
        ::-webkit-scrollbar-thumb { background: var(--taller-border); border-radius: 9999px; border: 2px solid var(--taller-bg); }
        ::-webkit-scrollbar-thumb:hover { background: var(--taller-primary); }    </style>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen antialiased">
    <header class="border-b" style="border-color: var(--taller-border); background-color: var(--taller-card);">
        <div class="max-w-6xl mx-auto px-4 py-4 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <span class="h-10 w-10 rounded-lg flex items-center justify-center text-lg" style="background-color: var(--taller-primary);">
                    {{ $config['icono_predeterminado'] ?? '💻' }}
                </span>
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-wider" style="color: var(--taller-accent);">PORTAL DE CLIENTE</p>
                    <h1 class="text-base font-bold leading-tight">{{ $empresa->nombre ?? 'Taller de Cómputo' }}</h1>
                </div>
            </div>
            <div class="flex items-center gap-2 text-xs">
                <span class="px-3 py-1.5 taller-input">{{ $cliente['nombre'] }}</span>
                <a href="{{ route('taller.computadoras.publica') }}" class="px-3 py-1.5 taller-input hover:opacity-90">Página pública</a>
                <form method="POST" action="{{ route('taller.computadoras.cliente.logout') }}">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-lg border border-rose-500/60 text-rose-300 hover:bg-rose-950/30">Salir</button>
                </form>
            </div>
        </div>
    </header>

    <main class="max-w-6xl mx-auto px-4 py-8 space-y-8">
        @if(session('status'))
            <div class="p-3 rounded border border-emerald-500/60 bg-emerald-950/30 text-xs text-emerald-300">{{ session('status') }}</div>
        @endif

        @if($errors->any())
            <div class="p-3 rounded border border-rose-500/60 bg-rose-950/30 text-xs text-rose-300 space-y-1">
                @foreach($errors->all() as $error) <p>{{ $error }}</p> @endforeach
            </div>
        @endif

                <div class="flex flex-wrap items-center gap-2 mb-5">
            <button type="button" id="tabBtnClienteEquipos" onclick="cambiarPestanaCliente('equipos')"
                    class="px-4 py-2 rounded-lg text-xs font-semibold text-white cursor-pointer"
                    style="background: var(--taller-primary);">
                Mis equipos en reparación ({{ count($ordenes ?? []) }})
            </button>
            <button type="button" id="tabBtnClienteSolicitud" onclick="cambiarPestanaCliente('solicitud')"
                    class="px-4 py-2 rounded-lg text-xs font-semibold taller-surface text-zinc-300 hover:text-white cursor-pointer">
                Registrar equipo y solicitar reparación
                </button>
                <button type="button" onclick="cambiarPestanaCliente('facturacion')" id="tabBtnFacturacion" class="px-4 py-2 rounded-lg text-xs font-semibold taller-surface text-zinc-300 hover:text-white cursor-pointer">
                    Datos de facturación
            </div>
        </div>
</div>
<div id="panelClienteSolicitud" class="hidden space-y-6">
<section class="taller-card p-6 space-y-4">
            <div>
                <h2 class="text-lg font-bold">Registrar equipo y solicitar reparación</h2>
                <p class="text-xs" style="color: var(--taller-muted);">Agrega tu equipo y genera una orden con folio para consultar su estado.</p>
            </div>
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- 1. Registrar equipo --}}
            <form method="POST" action="{{ route('taller.computadoras.cliente.equipos.store') }}" class="taller-card p-6 space-y-4">
                @csrf
                <input type="hidden" name="solo_registrar_equipo" value="1">
                <div>
                    <h2 class="text-lg font-bold">Registrar equipo</h2>
                    <p class="text-xs" style="color: var(--taller-muted);">Guarda tu equipo en tu perfil para solicitar servicios fácilmente.</p>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs mb-1" style="color: var(--taller-muted);">Tipo de equipo</label>
                        <select name="tipo_equipo" required class="w-full px-3.5 py-2 taller-input text-sm">
                            <option value="Laptop" {{ old('tipo_equipo') === 'Laptop' ? 'selected' : '' }}>Laptop</option>
                            <option value="PC Escritorio" {{ old('tipo_equipo') === 'PC Escritorio' ? 'selected' : '' }}>PC Escritorio</option>
                            <option value="All-in-One" {{ old('tipo_equipo') === 'All-in-One' ? 'selected' : '' }}>All-in-One</option>
                            <option value="MacBook / iMac" {{ old('tipo_equipo') === 'MacBook / iMac' ? 'selected' : '' }}>MacBook / iMac</option>
                            <option value="Otro" {{ old('tipo_equipo') === 'Otro' ? 'selected' : '' }}>Otro</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs mb-1" style="color: var(--taller-muted);">Marca</label>
                        <input type="text" name="marca" value="{{ old('marca') }}" placeholder="Ej. Dell, Lenovo, HP" required class="w-full px-3.5 py-2 taller-input text-sm">
                    </div>
                    <div>
                        <label class="block text-xs mb-1" style="color: var(--taller-muted);">Modelo</label>
                        <input type="text" name="modelo" value="{{ old('modelo') }}" placeholder="Ej. Inspiron 15" required class="w-full px-3.5 py-2 taller-input text-sm">
                    </div>
                    <div>
                        <label class="block text-xs mb-1" style="color: var(--taller-muted);">Número de serie (opcional)</label>
                        <input type="text" name="numero_serie" value="{{ old('numero_serie') }}" placeholder="Ej. SN-882910" class="w-full px-3.5 py-2 taller-input text-sm">
                    </div>
                </div>
                <button type="submit" class="px-5 py-2.5 text-xs font-semibold taller-input hover:opacity-95" style="border-color: var(--taller-primary);">
                    Registrar equipo
                </button>
            </form>

            {{-- 2. Solicitar reparación con menú desplegable de servicios --}}
                        @php
                $serviciosDisponibles = $config['servicios'] ?? [];
                $serviciosPorCatPortal = [];
                foreach ($serviciosDisponibles as $srvItem) {
                    if (! is_array($srvItem)) {
                        continue;
                    }
                    $nombreSrv = trim((string) ($srvItem['titulo'] ?? $srvItem['nombre'] ?? 'Servicio'));
                    if ($nombreSrv === '') {
                        continue;
                    }
                    $descSrv = trim((string) ($srvItem['descripcion'] ?? ''));
                    $catPortal = trim((string) ($srvItem['categoria'] ?? ''));
                    if ($catPortal === '') {
                        $textoSrv = mb_strtolower($nombreSrv . ' ' . $descSrv);
                        if (preg_match('/pantalla|bisagra|teclado|touchpad|bater[ií]a|centro de carga|parte|pieza/u', $textoSrv)) {
                            $catPortal = 'Cambio de partes';
                        } elseif (preg_match('/venta|accesorio|cat[aá]logo|equipo nuevo|perif[eé]rico/u', $textoSrv)) {
                            $catPortal = 'Venta de equipos y accesorios';
                        } elseif (preg_match('/ssd|ram|componente|ensamblaje|gamer|almacenamiento|velocidad|actualizaci[oó]n/u', $textoSrv)) {
                            $catPortal = 'Cambio / actualización de componentes';
                        } elseif (preg_match('/limpieza|formateo|sistema|driver|respaldo|recuperaci[oó]n|virus|malware/u', $textoSrv)) {
                            $catPortal = 'Limpieza, formateo y sistema';
                        } else {
                            $catPortal = 'Diagnóstico y soporte general';
                        }
                    }
                    $serviciosPorCatPortal[$catPortal][] = $srvItem;
                }
            @endphp
            <form method="POST" action="{{ route('taller.computadoras.cliente.equipos.store') }}" class="taller-card p-6 space-y-4">
                @csrf
                <div>
                    <h2 class="text-lg font-bold">Solicitar reparación</h2>
                    <p class="text-xs" style="color: var(--taller-muted);">Elige el servicio que requieres y genera una orden con folio.</p>
                </div>

                <div>
                                    @php
                    $listaSucursales = $sucursales ?? [];
                    $sucDefault = $sucursalDefaultId ?? ($listaSucursales[0]['id'] ?? '');
                @endphp
                @if(count($listaSucursales) > 1)
                    <div>
                        <label class="block text-xs mb-1" style="color: var(--taller-muted);">Sucursal</label>
                        <select name="sucursal_id" required class="w-full px-3.5 py-2 taller-input text-sm">
                            @foreach($listaSucursales as $sucItem)
                                <option value="{{ $sucItem['id'] }}" {{ (string) old('sucursal_id', $sucDefault) === (string) $sucItem['id'] ? 'selected' : '' }}>
                                    {{ $sucItem['nombre'] }}{{ !empty($sucItem['codigo']) ? ' (' . $sucItem['codigo'] . ')' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @elseif(!empty($sucDefault))
                    <input type="hidden" name="sucursal_id" value="{{ $sucDefault }}">
                @endif
                <label class="block text-xs mb-1" style="color: var(--taller-muted);">Servicio requerido</label>
                    <select name="servicio_seleccionado" id="servicioSeleccionadoPortal" class="w-full px-3.5 py-2 taller-input text-sm">
                        <option value="">-- Selecciona un servicio del catálogo --</option>
                        @foreach($serviciosPorCatPortal as $nombreCatPortal => $itemsCatPortal)
                            <optgroup label="{{ $nombreCatPortal }}">
                                @foreach($itemsCatPortal as $srv)
                                    @php
                                        $nombreSrv = $srv['titulo'] ?? $srv['nombre'] ?? 'Servicio';
                                        $precioSrv = $srv['precio'] ?? '';
                                    @endphp
                                    <option value="{{ $nombreSrv }}" {{ old('servicio_seleccionado') === $nombreSrv ? 'selected' : '' }}>
                                        {{ $nombreSrv }}{{ $precioSrv !== '' ? ' — $' . $precioSrv : '' }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                        <optgroup label="Otro">
                            <option value="Otro servicio / Diagnóstico" {{ old('servicio_seleccionado') === 'Otro servicio / Diagnóstico' ? 'selected' : '' }}>Otro servicio / Diagnóstico</option>
                        </optgroup>
                    </select>
                </div>

                                @php
                    $equiposRegistrados = $datosCliente['equipos'] ?? $equipos ?? [];
                @endphp
                @if(count($equiposRegistrados) > 0)
                    <div>
                        <label class="block text-xs mb-1" style="color: var(--taller-muted);">Usar un equipo ya registrado (opcional)</label>
                        <select id="equipoRegistradoSelect" class="w-full px-3.5 py-2 taller-input text-sm">
                            <option value="">-- Escribir equipo manualmente --</option>
                            @foreach($equiposRegistrados as $eqItem)
                                <option value="{{ $eqItem['tipo_equipo'] ?? 'Laptop' }}|{{ $eqItem['marca'] ?? '' }}|{{ $eqItem['modelo'] ?? '' }}|{{ $eqItem['numero_serie'] ?? '' }}">
                                    {{ $eqItem['tipo_equipo'] ?? 'Equipo' }} — {{ $eqItem['marca'] ?? '' }} {{ $eqItem['modelo'] ?? '' }}{{ !empty($eqItem['numero_serie']) ? ' (' . $eqItem['numero_serie'] . ')' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs mb-1" style="color: var(--taller-muted);">Tipo de equipo</label>
                        <select name="tipo_equipo" required class="w-full px-3.5 py-2 taller-input text-sm">
                            <option value="Laptop">Laptop</option>
                            <option value="PC Escritorio">PC Escritorio</option>
                            <option value="All-in-One">All-in-One</option>
                            <option value="MacBook / iMac">MacBook / iMac</option>
                            <option value="Otro">Otro</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs mb-1" style="color: var(--taller-muted);">Marca</label>
                        <input type="text" name="marca" value="{{ old('marca') }}" placeholder="Ej. HP, Asus" required class="w-full px-3.5 py-2 taller-input text-sm">
                    </div>
                    <div>
                        <label class="block text-xs mb-1" style="color: var(--taller-muted);">Modelo</label>
                        <input type="text" name="modelo" value="{{ old('modelo') }}" placeholder="Ej. Pavilion 14" required class="w-full px-3.5 py-2 taller-input text-sm">
                    </div>
                </div>

                <div>
                    <label class="block text-xs mb-1" style="color: var(--taller-muted);">Detalles o falla observada</label>
                    <input type="text" name="falla_reportada" id="fallaReportadaPortal" value="{{ old('falla_reportada') }}" placeholder="Ej. No enciende, va lento, detalles adicionales" required class="w-full px-3.5 py-2 taller-input text-sm">
                </div>

                <button type="submit" class="px-5 py-2.5 text-xs font-semibold taller-btn hover:opacity-95">
                    Solicitar reparación y generar orden
                </button>
            </form>
        </div>

        </section>
</div>
        <div id="panelClienteEquipos" class="space-y-6">
<section class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-lg font-bold">Mis equipos en reparación ({{ count($ordenes) }})</h2>
                    <p class="text-xs" style="color: var(--taller-muted);">Estado actual e historial de cada equipo.</p>
<!-- SUBPESTANAS_ESTADO_PORTAL_START -->
@php
    $ordenesLiteralLista = is_array($ordenes ?? null) ? $ordenes : (is_object($ordenes ?? null) ? $ordenes->all() : []);
    $estadosLiteralesUnicos = [];
    $conteoEstadosLiterales = [];

    foreach ($ordenesLiteralLista as $oLit) {
        $estLit = trim((string) ($oLit['estado'] ?? ''));
        if ($estLit === '') {
            continue;
        }
        $claveNorm = mb_strtolower($estLit);
        if (! isset($estadosLiteralesUnicos[$claveNorm])) {
            $estadosLiteralesUnicos[$claveNorm] = $estLit;
            $conteoEstadosLiterales[$claveNorm] = 0;
        }
        $conteoEstadosLiterales[$claveNorm]++;
    }
@endphp
<div class="flex flex-wrap items-center justify-between gap-2 mb-4" id="barraSubpestanasEstadoPortal">
    <div class="flex flex-wrap items-center gap-1.5" id="subtabsEstadoLiteral">
        <button type="button" data-estado-literal-btn="" onclick="filtrarEstadoLiteralPortal('')"
                class="subtab-estado-literal px-3 py-1.5 rounded-lg text-xs font-semibold text-white cursor-pointer"
                style="background: var(--taller-primary);">
            Todos ({{ count($ordenesLiteralLista) }})
        </button>
        @foreach($estadosLiteralesUnicos as $claveEst => $etiquetaEst)
            <button type="button" data-estado-literal-btn="{{ $etiquetaEst }}" onclick="filtrarEstadoLiteralPortal(@json($etiquetaEst))"
                    class="subtab-estado-literal px-3 py-1.5 rounded-lg text-xs font-semibold taller-surface text-zinc-300 hover:text-white cursor-pointer">
                {{ $etiquetaEst }} ({{ $conteoEstadosLiterales[$claveEst] ?? 0 }})
            </button>
        @endforeach
    </div>

    <div class="flex items-center gap-2">
        <label for="selectEstadoLiteralPortal" class="text-xs" style="color: var(--taller-muted);">Estado exacto:</label>
        <select id="selectEstadoLiteralPortal" onchange="filtrarEstadoLiteralPortal(this.value)" class="taller-input px-2.5 py-1.5 text-xs">
            <option value="">Todos ({{ count($ordenesLiteralLista) }})</option>
            @foreach($estadosLiteralesUnicos as $claveEst => $etiquetaEst)
                <option value="{{ $etiquetaEst }}">{{ $etiquetaEst }} ({{ $conteoEstadosLiterales[$claveEst] ?? 0 }})</option>
            @endforeach
        </select>
    </div>
</div>
<!-- SUBPESTANAS_ESTADO_PORTAL_END -->
</div>
                <form method="GET" action="{{ route('taller.computadoras.cliente.portal') }}" class="flex gap-2">
                    <input type="text" name="folio" value="{{ $folioBuscado }}" placeholder="Buscar folio (ej. ORD-2026-1001)" class="px-3 py-1.5 taller-input text-xs">
                    <button type="submit" class="px-3 py-1.5 text-xs font-semibold taller-btn">Buscar</button>
                </form>
            </div>

            @if($folioBuscado !== '')
                <div class="taller-card p-4 text-xs space-y-1">
                    @if($ordenFolio)
                        <p class="font-semibold" style="color: var(--taller-accent);">
                            Folio {{ $ordenFolio['folio'] }} · {{ $ordenFolio['equipo'] }} · Estado: {{ $ordenFolio['estado'] }}
                        </p>
                        <p style="color: var(--taller-muted);">{{ $ordenFolio['diagnostico'] ?? 'En revisión' }}</p>
                    @else
                        <p class="text-amber-300">No se encontró orden con el folio "{{ $folioBuscado }}".</p>
                    @endif
                </div>
            @endif

            @if(count($ordenes) > 0)
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach($ordenes as $ord)
                        @php
                            $estadoActual = $ord['estado'] ?? 'Recepción';
                            $badge = match ($estadoActual) {
                                'Listo para entrega', 'Entregado' => 'border-emerald-500/60 bg-emerald-950/30 text-emerald-300',
                                'En espera de autorización' => 'border-amber-500/60 bg-amber-950/30 text-amber-300',
                                default => 'border-indigo-500/60 bg-indigo-950/30 text-indigo-300',
                            };
                        @endphp
                        <article class="taller-card p-5 space-y-4" data-estado-literal="{{ trim((string) $estadoActual) }}">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="text-xs font-mono" style="color: var(--taller-muted);">{{ $ord['folio'] }}</p>
                                    <h3 class="text-base font-bold">{{ $ord['equipo'] }}</h3>
                                    @if(!empty($ord['serie']))
                                        <p class="text-[11px]" style="color: var(--taller-muted);">Serie: {{ $ord['serie'] }}</p>
                                    @endif
                                </div>
                                <span class="px-2.5 py-1 text-[11px] font-semibold rounded border {{ $badge }}">{{ $estadoActual }}</span>
                            </div>

                            <div class="text-xs space-y-1">
                                <p><span style="color: var(--taller-muted);">Falla:</span> {{ $ord['falla'] }}</p>
                                <p><span style="color: var(--taller-muted);">Diagnóstico / avance:</span> {{ $ord['diagnostico'] ?? 'En revisión' }}</p>
                                @if(isset($ord['costo_estimado']) && $ord['costo_estimado'] !== null)
                                    <p><span style="color: var(--taller-muted);">Costo estimado:</span> ${{ number_format((float) $ord['costo_estimado'], 2) }}</p>
                                @endif
                            </div>

                            @if(($ord['estado'] ?? '') !== 'En espera de autorización' && !empty($ord['servicios_sugeridos']))
                                    <div class="mt-2 p-2.5 rounded taller-surface text-[11px]" style="color: var(--taller-muted);">
                                        Servicios sugeridos registrados: {{ implode(', ', (array) $ord['servicios_sugeridos']) }}. Se habilitarán para aceptar o rechazar cuando la orden pase a <strong>En espera de autorización</strong>.
                                    </div>
                                @endif
                                                                @if(($ord['estado'] ?? '') === 'En espera de autorización')
                                    <form method="POST" action="{{ route('taller.computadoras.cliente.ordenes.autorizar', ['ordenId' => $ord['folio'] ?? $ord['id']]) }}" class="mt-3 rounded-lg border p-3 space-y-2.5" style="border-color: var(--taller-border); background: rgba(255,255,255,0.02);">
                                        @csrf
                                        <p class="text-xs font-semibold" style="color: var(--taller-accent);">Revisión de cotización — responde cada servicio o artículo sugerido:</p>
                                        @php
                                            $itemsCotPortal = is_array($ord['cotizacion_items'] ?? null) && ! empty($ord['cotizacion_items'])
                                                ? $ord['cotizacion_items']
                                                : array_map(fn ($s) => ['servicio' => $s, 'precio' => (float) ($ord['costo_estimado'] ?? 0), 'motivo' => ($ord['motivos_servicios_sugeridos'][$s] ?? '')], (array) ($ord['servicios_sugeridos'] ?? []));
                                            $artsCotPortal = is_array($ord['articulos_sugeridos'] ?? null) ? $ord['articulos_sugeridos'] : [];
                                        @endphp

                                        @if(count($itemsCotPortal) > 0)
                                            <p class="text-[11px] font-semibold uppercase tracking-wider text-zinc-400 pt-1">Servicios sugeridos</p>
                                            @foreach($itemsCotPortal as $idxSrv => $itSrv)
                                                @php
                                                    $candidatoSrv = trim((string) ($itSrv['servicio'] ?? ''));
$fallbackSrv = trim((string) ($ord['servicios_sugeridos'][$idxSrv] ?? ($ord['servicio'] ?? '')));
if ($candidatoSrv === '' || stripos($candidatoSrv, 'Servicio técnico sugerido') === 0) {
    $candidatoSrv = $fallbackSrv !== '' ? $fallbackSrv : ($candidatoSrv !== '' ? $candidatoSrv : 'Servicio técnico');
}
$nombreSrvReal = preg_replace('/\s*\($[0-9,\.]+\)\s*$/', '', $candidatoSrv) ?: $candidatoSrv;
                                                    $precioSrv = (float) ($itSrv['precio'] ?? 0);
                                                    $motivoSrv = (string) ($itSrv['motivo'] ?? '');
                                                    $estPrevSrv = (string) ($itSrv['estado'] ?? 'aceptar');
                                                @endphp
                                                <div class="rounded border p-2.5 text-xs space-y-1.5" style="border-color: var(--taller-border);">
                                                    <div class="flex items-center justify-between gap-2">
                                                        <span class="font-semibold text-zinc-100">{{ $nombreSrvReal }}</span>
                                                        <span class="font-mono font-semibold" style="color: var(--taller-accent);">${{ number_format($precioSrv, 2) }}</span>
                                                    </div>
                                                    @if($motivoSrv !== '')
                                                        <p class="text-[11px]" style="color: var(--taller-muted);">Motivo del técnico: {{ $motivoSrv }}</p>
                                                    @endif
                                                    <div class="flex items-center gap-4 pt-1">
                                                        <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                                            <input type="radio" name="decisiones_servicios[{{ $idxSrv }}]" value="aceptar" {{ $estPrevSrv !== 'rechazado' ? 'checked' : '' }}>
                                                            <span>Aceptar</span>
                                                        </label>
                                                        <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                                            <input type="radio" name="decisiones_servicios[{{ $idxSrv }}]" value="rechazar" {{ $estPrevSrv === 'rechazado' ? 'checked' : '' }}>
                                                            <span>Rechazar</span>
                                                        </label>
                                                    </div>
                                                </div>
                                            @endforeach
                                        @endif

                                        @if(count($artsCotPortal) > 0)
                                            <p class="text-[11px] font-semibold uppercase tracking-wider text-zinc-400 pt-1">Artículos y accesorios sugeridos (elige uno, varios o rechaza)</p>
                                            @foreach($artsCotPortal as $aIdx => $artItem)
                                                @php
                                                    $artId = (int) ($artItem['producto_id'] ?? $aIdx);
                                                    $artNom = (string) ($artItem['nombre'] ?? ('Artículo #' . ($aIdx + 1)));
                                                    $artCant = max(1, (int) ($artItem['cantidad'] ?? 1));
                                                    $artPrecio = (float) ($artItem['precio'] ?? 0);
                                                    $artSub = isset($artItem['subtotal']) ? (float) $artItem['subtotal'] : ($artPrecio * $artCant);
                                                    $artMot = (string) ($artItem['motivo'] ?? '');
                                                    $estPrevArt = (string) ($artItem['estado'] ?? 'rechazar');
                                                @endphp
                                                <div class="rounded border p-2.5 text-xs space-y-1.5" style="border-color: var(--taller-border);">
                                                    <div class="flex items-center justify-between gap-2">
                                                        <span class="font-semibold text-zinc-100">{{ $artNom }} <span class="font-mono text-[11px] text-zinc-400">(x{{ $artCant }})</span></span>
                                                        <span class="font-mono font-semibold" style="color: var(--taller-accent);">${{ number_format($artSub, 2) }}</span>
                                                    </div>
                                                    @if($artMot !== '')
                                                        <p class="text-[11px]" style="color: var(--taller-muted);">Motivo del técnico: {{ $artMot }}</p>
                                                    @endif
                                                    <div class="flex items-center gap-4 pt-1">
                                                        <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                                            <input type="radio" name="decisiones_articulos[{{ $artId }}]" value="aceptar" {{ $estPrevArt === 'aceptado' ? 'checked' : '' }}>
                                                            <span>Aceptar</span>
                                                        </label>
                                                        <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                                            <input type="radio" name="decisiones_articulos[{{ $artId }}]" value="rechazar" {{ $estPrevArt !== 'aceptado' ? 'checked' : '' }}>
                                                            <span>Rechazar</span>
                                                        </label>
                                                    </div>
                                                </div>
                                            @endforeach
                                        @endif

                                        <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold text-white cursor-pointer" style="background: var(--taller-primary);">
                                            Confirmar respuesta de cotización
                                        </button>
                                    </form>
                                @endif
                                @if(!empty($ord['cotizacion_resumen']))
                                    <p class="mt-2 text-[11px]" style="color: var(--taller-muted);">{{ $ord['cotizacion_resumen'] }}</p>
                                @endif
                                @if(!empty($ord['historial']))
                                <div class="pt-3 border-t space-y-2" style="border-color: var(--taller-border);">
                                    <p class="text-[11px] font-semibold uppercase tracking-wider" style="color: var(--taller-muted);">Historial de estados</p>
                                    <ul class="space-y-1.5 text-xs">
                                        @foreach(array_reverse($ord['historial']) as $paso)
                                            <li class="p-2 taller-input">
                                                <div class="flex items-center justify-between font-semibold">
                                                    <span>{{ $paso['estado'] }}</span>
                                                    <span class="text-[10px]" style="color: var(--taller-muted);">{{ $paso['fecha'] ?? '' }}</span>
                                                </div>
                                                @if(!empty($paso['nota']))
                                                    <p class="text-[11px] mt-0.5" style="color: var(--taller-muted);">{{ $paso['nota'] }}</p>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>
            @else
                <div class="taller-card p-6 text-xs" style="color: var(--taller-muted);">Aún no tienes órdenes registradas.</div>
            @endif
        </section>

        <section class="taller-card p-6 space-y-3">
            <h2 class="text-base font-bold">Mis equipos registrados ({{ count($equipos) }})</h2>
            @if(count($equipos) > 0)
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3 text-xs">
                    @foreach($equipos as $eq)
                        <div class="p-3 taller-input space-y-1">
                            <p class="font-semibold">{{ ($eq['nombre_completo'] ?? $eq['nombre'] ?? trim(($eq['tipo_equipo'] ?? '') . ' ' . ($eq['marca'] ?? '') . ' ' . ($eq['modelo'] ?? ''))) }}</p>
                            <p style="color: var(--taller-muted);">Tipo: {{ ($eq['tipo'] ?? $eq['tipo_equipo'] ?? 'Equipo') }}</p>
                            @if(!empty($eq['serie']))
                                <p style="color: var(--taller-muted);">Serie: {{ $eq['serie'] }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-xs" style="color: var(--taller-muted);">Todavía no has registrado equipos.</p>
            @endif
        </section>

</div>
</main>

<div id="seccionPortalFacturacion" class="{{ request('tab') === 'facturacion' ? '' : 'hidden' }} max-w-2xl mx-auto w-full">
            <form method="POST" action="{{ route('taller.computadoras.cliente.facturacion.guardar') }}" class="taller-card p-5 space-y-4 text-xs">
                @csrf
                <div>
                    <h2 class="text-sm font-bold">Datos de facturación (opcional)</h2>
                    <p style="color: var(--taller-muted);">Guarda tus datos fiscales para reutilizarlos automáticamente en futuras facturaciones.</p>
                </div>

                @php
    $regActualPortal = old('regimen_fiscal', $cliente['regimen_fiscal'] ?? '');
    $usoActualPortal = old('uso_cfdi', $cliente['uso_cfdi'] ?? 'G03');
@endphp
<div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block mb-1" style="color: var(--taller-muted);">RFC</label>
                        <input type="text" name="rfc" value="{{ old('rfc', $cliente['rfc'] ?? '') }}" placeholder="Ej. XAXX010101000" maxlength="20" class="w-full px-3 py-2 rounded-lg taller-input uppercase font-mono">
                    </div>
                    <div>
                        <label class="block mb-1" style="color: var(--taller-muted);">Código Postal fiscal</label>
                        <input type="text" name="codigo_postal" value="{{ old('codigo_postal', $cliente['codigo_postal'] ?? '') }}" placeholder="Ej. 83000" maxlength="10" class="w-full px-3 py-2 rounded-lg taller-input font-mono">
                    </div>
                </div>

                <div>
                    <label class="block mb-1" style="color: var(--taller-muted);">Razón social / Nombre fiscal</label>
                    <input type="text" name="razon_social" value="{{ old('razon_social', $cliente['razon_social'] ?? '') }}" placeholder="Nombre o razón social registrada ante el SAT" class="w-full px-3 py-2 rounded-lg taller-input">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block mb-1" style="color: var(--taller-muted);">Régimen fiscal</label>
                        <select name="regimen_fiscal" class="w-full px-3 py-2 rounded-lg taller-input">
                            <option value="">Selecciona un régimen fiscal...</option>
                            @foreach(($regimenesSat ?? collect()) as $reg)
                                <option value="{{ $reg->clave }}" {{ (string)$regActualPortal === (string)$reg->clave || str_starts_with((string)$regActualPortal, (string)$reg->clave . ' ') ? 'selected' : '' }}>{{ $reg->descripcion }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block mb-1" style="color: var(--taller-muted);">Uso de CFDI</label>
                        <select name="uso_cfdi" class="w-full px-3 py-2 rounded-lg taller-input">
                            <option value="">Selecciona un uso de CFDI...</option>
                            @foreach(($usosCfdiSat ?? collect()) as $uso)
                                <option value="{{ $uso->clave }}" {{ (string)$usoActualPortal === (string)$uso->clave || str_starts_with((string)$usoActualPortal, (string)$uso->clave . ' ') ? 'selected' : '' }}>{{ $uso->descripcion }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block mb-1" style="color: var(--taller-muted);">Correo para envío de factura</label>
                    <input type="email" name="correo_facturacion" value="{{ old('correo_facturacion', $cliente['correo_facturacion'] ?? ($cliente['email'] ?? '')) }}" placeholder="correo@ejemplo.com" class="w-full px-3 py-2 rounded-lg taller-input">
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="px-4 py-2 rounded-lg font-semibold text-white" style="background-color: var(--taller-primary);">
                        Guardar datos de facturación
                    </button>
                </div>
            </form</form>
        </div>

<script>
(function () {
    function autocompletarEquipoRegistradoPortal() {
        const selEq = document.getElementById('equipoRegistradoSelect');
        if (!selEq) return;

        const form = selEq.closest('form') || document;
        const inpTipo = form.querySelector('select[name="tipo_equipo"], input[name="tipo_equipo"]');
        const inpMarca = form.querySelector('input[name="marca"], select[name="marca"]');
        const inpModelo = form.querySelector('input[name="modelo"], select[name="modelo"]');
        const inpSerie = form.querySelector('input[name="numero_serie"], input[name="serie"]');

        const partes = String(selEq.value || '').split('|');
        if (!selEq.value || partes.length < 2) return;

        const tipo = (partes[0] || '').trim();
        const marca = (partes[1] || '').trim();
        const modelo = (partes[2] || '').trim();
        const serie = (partes[3] || '').trim();

        if (inpTipo && tipo) {
            // Intentar coincidencia exacta o case-insensitive en opciones del select
            const opts = Array.from(inpTipo.options || []);
            const match = opts.find(o => o.value === tipo) || opts.find(o => String(o.value || o.textContent || '').toLowerCase() === tipo.toLowerCase());
            if (match) {
                inpTipo.value = match.value;
            } else {
                inpTipo.value = tipo;
            }
            inpTipo.dispatchEvent(new Event('change', { bubbles: true }));
        }

        if (inpMarca && marca) {
            inpMarca.value = marca;
            inpMarca.dispatchEvent(new Event('input', { bubbles: true }));
            inpMarca.dispatchEvent(new Event('change', { bubbles: true }));
        }

        if (inpModelo && modelo) {
            inpModelo.value = modelo;
            inpModelo.dispatchEvent(new Event('input', { bubbles: true }));
            inpModelo.dispatchEvent(new Event('change', { bubbles: true }));
        }

        if (inpSerie && serie) {
            inpSerie.value = serie;
            inpSerie.dispatchEvent(new Event('input', { bubbles: true }));
            inpSerie.dispatchEvent(new Event('change', { bubbles: true }));
        }
    }

    document.addEventListener('change', function (e) {
        if (e.target && e.target.id === 'equipoRegistradoSelect') {
            autocompletarEquipoRegistradoPortal();
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        const selEq = document.getElementById('equipoRegistradoSelect');
        if (selEq && selEq.value) {
            autocompletarEquipoRegistradoPortal();
        }
    });
})();
</script>
<script>
 else {
            btn.style.background = '';
            btn.style.color = '';
            btn.classList.add('taller-surface', 'text-zinc-300');
        }
    });
}

</script>
<script>
window.cambiarPestanaCliente = function (tab) {
    const pEquipos = document.getElementById('panelClienteEquipos');
    const pSolicitud = document.getElementById('panelClienteSolicitud');
    const pFact = document.getElementById('seccionPortalFacturacion');

    const bEquipos = document.getElementById('tabBtnClienteEquipos');
    const bSolicitud = document.getElementById('tabBtnClienteSolicitud');
    const bFact = document.getElementById('tabBtnFacturacion');

    if (pEquipos) pEquipos.classList.toggle('hidden', tab !== 'equipos');
    if (pSolicitud) pSolicitud.classList.toggle('hidden', tab !== 'solicitud');
    if (pFact) pFact.classList.toggle('hidden', tab !== 'facturacion');

    [
        [bEquipos, tab === 'equipos'],
        [bSolicitud, tab === 'solicitud'],
        [bFact, tab === 'facturacion'],
    ].forEach(function (par) {
        const btn = par[0];
        const activo = par[1];
        if (!btn) return;
        if (activo) {
            btn.style.background = 'var(--taller-primary)';
            btn.style.color = '#ffffff';
            btn.classList.remove('taller-surface', 'text-zinc-300');
        } else {
            btn.style.background = '';
            btn.style.color = '';
            btn.classList.add('taller-surface', 'text-zinc-300');
        }
    });
};

document.addEventListener('DOMContentLoaded', function () {
    const params = new URLSearchParams(window.location.search);
    const tabInicial = params.get('tab');
    if (tabInicial === 'facturacion' || tabInicial === 'solicitud' || tabInicial === 'equipos') {
        window.cambiarPestanaCliente(tabInicial);
    }
});
</script>
</body>
</html>




<script>

    if (bSol) {
        bSol.style.background = !esEquipos ? 'var(--taller-primary)' : '';
        bSol.classList.toggle('taller-surface', esEquipos);
        bSol.classList.toggle('text-zinc-300', esEquipos);
        bSol.classList.toggle('text-white', !esEquipos);
    }
}
</script>

<script>
function filtrarEstadoLiteralPortal(estadoSeleccionado) {
    const objetivo = (estadoSeleccionado || '').trim().toLowerCase();

    const sel = document.getElementById('selectEstadoLiteralPortal');
    if (sel && sel.value.trim().toLowerCase() !== objetivo) {
        sel.value = estadoSeleccionado || '';
    }

    document.querySelectorAll('.subtab-estado-literal').forEach(btn => {
        const valBtn = (btn.getAttribute('data-estado-literal-btn') || '').trim().toLowerCase();
        const activa = valBtn === objetivo;
        btn.style.background = activa ? 'var(--taller-primary)' : '';
        btn.classList.toggle('taller-surface', !activa);
        btn.classList.toggle('text-zinc-300', !activa);
        btn.classList.toggle('text-white', activa);
    });

    const panelEq = document.getElementById('panelClienteEquipos');
    if (!panelEq) return;

    panelEq.querySelectorAll('[data-estado-literal]').forEach(el => {
        const estadoActual = (el.getAttribute('data-estado-literal') || '').trim().toLowerCase();
        const coincide = objetivo === '' || estadoActual === objetivo;
        el.style.display = coincide ? '' : 'none';
    });
}

document.addEventListener('click', function (e) {
    const btn = e.target.closest('.subtab-estado-literal');
    if (!btn) return;
    const val = btn.getAttribute('data-estado-literal-btn') || '';
    if (typeof filtrarEstadoLiteralPortal === 'function') {
        filtrarEstadoLiteralPortal(val);
    }
});
</script>

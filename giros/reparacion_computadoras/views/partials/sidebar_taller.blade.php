@php
    $slugActivoSidebar = request()->route('slug')
        ?? (session('taller_computadoras.empresa_slug') ?? session('taller_empresa_slug'))
        ?? (\Illuminate\Support\Facades\DB::connection('mysql')->table('empresas')->where('id', (int) (session('taller_computadoras.empresa_id') ?? session('taller_empresa_id') ?? session('empresa_id') ?? 0))->value('slug'));
    $rutaTaller = function (string $nombreBase, array $extra = []) use ($slugActivoSidebar) {
        $nombreConSlug = str_replace('taller.computadoras.', 'taller.computadoras.slug.', $nombreBase);
        if (! empty($slugActivoSidebar) && \Illuminate\Support\Facades\Route::has($nombreConSlug)) {
            return route($nombreConSlug, array_merge(['slug' => $slugActivoSidebar], $extra));
        }
        return route($nombreBase, $extra);
    };
@endphp
@php
    $rolSidebar = str_replace(['-', ' '], '_', mb_strtolower(trim((string) ($usuario->rol_empresa ?? ''))));
    $esPropietarioSidebar = $rolSidebar === 'propietario';
    $esGerenciaSidebar = in_array($rolSidebar, ['propietario', 'gerente', 'subgerente', 'sub_gerente', 'admin', 'administrador'], true);
    $esTecnicoSidebar = str_contains($rolSidebar, 'tecnico') || str_contains($rolSidebar, 'técnico');
    $esMostradorSidebar = str_contains($rolSidebar, 'mostrador') || $rolSidebar === 'cajero';

    $bgHexCheck = ltrim((string) ($configInternas['color_fondo'] ?? '#09090b'), '#');
    $esTemaClaroSidebar = false;
    if (preg_match('/^[0-9a-fA-F]{6}$/', $bgHexCheck)) {
        $rC = hexdec(substr($bgHexCheck, 0, 2));
        $gC = hexdec(substr($bgHexCheck, 2, 2));
        $bC = hexdec(substr($bgHexCheck, 4, 2));
        $esTemaClaroSidebar = ((0.299 * $rC + 0.587 * $gC + 0.114 * $bC) > 150);
    }

    $txtLinkInactivo = $esTemaClaroSidebar
        ? 'text-slate-800 hover:text-slate-950 hover:bg-black/5'
        : 'text-zinc-300 hover:bg-white/5 hover:text-white';
    $txtSubLinkInactivo = $esTemaClaroSidebar
        ? 'text-slate-700 hover:text-slate-950 hover:bg-black/5'
        : 'text-zinc-300 hover:bg-white/5 hover:text-white';
    $estiloIconoNeutral = $esTemaClaroSidebar ? 'color: #0f172a;' : 'color: #d4d4d8;';
@endphp
@if($esTemaClaroSidebar)
<style>
    aside nav > a:not(.bg-indigo-600):not(.taller-sublink-activo),
    aside nav details > a:not(.bg-indigo-600):not(.taller-sublink-activo),
    aside nav summary,
    aside button[type="submit"] {
        color: #0f172a !important;
    }
    aside nav > a:not(.bg-indigo-600):not(.taller-sublink-activo):hover,
    aside nav details > a:not(.bg-indigo-600):not(.taller-sublink-activo):hover,
    aside button[type="submit"]:hover {
        color: #020617 !important;
        background-color: #cbd5e1 !important;
    }
</style>
@endif
<style id="estilo-sidebar-claro-taller">
    html.tema-claro-taller aside a:not(.bg-indigo-600):not(.taller-sublink-activo),
    html.tema-claro-taller aside summary,
    html.tema-claro-taller aside button,
    html.tema-claro-taller aside h2 {
        color: #0f172a !important;
    }
    html.tema-claro-taller aside a:not(.bg-indigo-600):not(.taller-sublink-activo):hover,
    html.tema-claro-taller aside button:hover {
        background-color: #cbd5e1 !important;
        color: #020617 !important;
    }
</style>
@if($esTemaClaroSidebar)
<script>
    document.documentElement.classList.add('tema-claro-taller');
</script>
@endif
@unless($esTemaClaroSidebar)
<style id="estilo-sidebar-oscuro-taller">
    aside nav > a[style*="var(--taller-surface)"],
    aside nav details[style*="var(--taller-surface)"],
    aside button[type="submit"].taller-surface {
        background-color: rgba(255, 255, 255, 0.05) !important;
        border: 1px solid rgba(255, 255, 255, 0.08);
    }
    aside nav > a[style*="var(--taller-surface)"]:hover,
    aside button[type="submit"].taller-surface:hover {
        background-color: rgba(255, 255, 255, 0.10) !important;
    }
</style>
@endunless
<aside class="w-full md:w-64 md:h-screen md:sticky md:top-0 shrink-0 border-b md:border-b-0 md:border-r p-5 flex flex-col justify-between overflow-y-auto" style="border-color: var(--taller-border); background-color: var(--taller-card);">
    <div class="space-y-6">
        <div class="flex items-center gap-3">
            <div class="h-10 w-10 flex items-center justify-center rounded-lg text-lg font-bold" style="{{ request()->routeIs('taller.computadoras.dashboard') ? 'background-color: var(--taller-primary); color: #fff;' : 'background-color: var(--taller-surface); ' . $estiloIconoNeutral }}">
                {{ $configInternas['icono_predeterminado'] ?? '💻' }}
            </div>
            <div>
                <p class="text-[10px] font-semibold uppercase tracking-wider" style="color: var(--taller-accent);">TALLER DE CÓMPUTO</p>
                <h2 class="text-sm font-bold leading-tight" style="color: var(--taller-text);">{{ $empresa->nombre ?? 'Taller' }}</h2>
            </div>
        </div>

        <nav class="space-y-1.5 text-sm">
            @unless($esMostradorSidebar)
                <a href="{{ $rutaTaller('taller.computadoras.dashboard') }}" class="block px-3 py-2 rounded-lg transition {{ request()->routeIs('taller.computadoras.dashboard') ? 'font-semibold text-white' : $txtLinkInactivo }}" style="{{ request()->routeIs('taller.computadoras.dashboard') ? 'background-color: var(--taller-primary); color: #fff;' : 'background-color: var(--taller-surface);' }}">Dashboard</a>
            @endunless

            @if($esTecnicoSidebar)
                <a href="{{ $rutaTaller('taller.computadoras.ordenes') }}" class="block px-3 py-2 rounded-lg transition {{ request()->routeIs(['taller.computadoras.ordenes', 'taller.computadoras.ordenes.*']) ? 'font-semibold text-white' : $txtLinkInactivo }}" style="{{ request()->routeIs(['taller.computadoras.ordenes', 'taller.computadoras.ordenes.*']) ? 'background-color: var(--taller-primary); color: #fff;' : 'background-color: var(--taller-surface);' }}">Servicios / Estación</a>
            @endif

            @if($esGerenciaSidebar)
                <a href="{{ $rutaTaller('taller.computadoras.ordenes') }}" class="block px-3 py-2 rounded-lg transition {{ request()->routeIs(['taller.computadoras.ordenes', 'taller.computadoras.ordenes.*']) ? 'font-semibold text-white' : $txtLinkInactivo }}" style="{{ request()->routeIs(['taller.computadoras.ordenes', 'taller.computadoras.ordenes.*']) ? 'background-color: var(--taller-primary); color: #fff;' : 'background-color: var(--taller-surface);' }}">Órdenes solicitadas</a>
            @endif

            @if($esGerenciaSidebar || $esMostradorSidebar)
                <a href="{{ $rutaTaller('taller.computadoras.pos') }}" class="block px-3 py-2 rounded-lg transition {{ request()->routeIs('taller.computadoras.pos*') ? 'font-semibold text-white' : $txtLinkInactivo }}" style="{{ request()->routeIs('taller.computadoras.pos*') ? 'background-color: var(--taller-primary); color: #fff;' : 'background-color: var(--taller-surface);' }}">POS / Mostrador</a>
                <a href="{{ $rutaTaller('taller.computadoras.garantias') }}" class="block px-3 py-2 rounded-lg transition {{ request()->routeIs('taller.computadoras.garantias*') ? 'font-semibold text-white' : $txtLinkInactivo }}" style="{{ request()->routeIs('taller.computadoras.garantias*') ? 'background-color: var(--taller-primary); color: #fff;' : 'background-color: var(--taller-surface);' }}">Devoluciones / Garantías</a>
                <a href="{{ $rutaTaller('taller.computadoras.notas.credito') }}" class="block px-3 py-2 rounded-lg transition {{ request()->routeIs('taller.computadoras.notas.credito*') ? 'font-semibold text-white' : $txtLinkInactivo }}" style="{{ request()->routeIs('taller.computadoras.notas.credito*') ? 'background-color: var(--taller-primary); color: #fff;' : 'background-color: var(--taller-surface);' }}">Notas de Crédito</a>
            @endif

            @if($esGerenciaSidebar)
                <details {{ request()->routeIs('taller.computadoras.inventario*') ? 'open' : '' }} class="group rounded-lg overflow-hidden" style="background-color: var(--taller-surface);">
                    <summary class="flex items-center justify-between px-3 py-2 cursor-pointer select-none list-none hover:opacity-90" style="color: var(--taller-text);">
                        <span>Inventario</span>
                        <span class="text-xs transition-transform group-open:rotate-180" style="color: var(--taller-muted);">▾</span>
                    </summary>
                    <div class="px-2 pb-2 pt-1 space-y-1 border-t text-xs" style="border-color: var(--taller-border);">
                        <a href="{{ $rutaTaller('taller.computadoras.inventario') }}" class="block px-2.5 py-1.5 rounded transition {{ request()->routeIs('taller.computadoras.inventario') ? 'font-semibold text-white' : $txtSubLinkInactivo }}" style="{{ request()->routeIs('taller.computadoras.inventario') ? 'background-color: var(--taller-primary); color: #fff;' : '' }}">Panel general</a>
                        <a href="{{ $rutaTaller('taller.computadoras.inventario.sucursales') }}" class="block px-2.5 py-1.5 rounded transition {{ request()->routeIs('taller.computadoras.inventario.sucursales') ? 'font-semibold text-white' : $txtSubLinkInactivo }}" style="{{ request()->routeIs('taller.computadoras.inventario.sucursales') ? 'background-color: var(--taller-primary); color: #fff;' : '' }}">Sucursales y almacenes</a>
                        <a href="{{ $rutaTaller('taller.computadoras.inventario.entradas') }}" class="block px-2.5 py-1.5 rounded transition {{ request()->routeIs('taller.computadoras.inventario.entradas') ? 'font-semibold text-white' : $txtSubLinkInactivo }}" style="{{ request()->routeIs('taller.computadoras.inventario.entradas') ? 'background-color: var(--taller-primary); color: #fff;' : '' }}">Entradas y catálogo</a>
                        <a href="{{ $rutaTaller('taller.computadoras.inventario.movimientos') }}" class="block px-2.5 py-1.5 rounded transition {{ request()->routeIs('taller.computadoras.inventario.movimientos') ? 'font-semibold text-white' : $txtSubLinkInactivo }}" style="{{ request()->routeIs('taller.computadoras.inventario.movimientos') ? 'background-color: var(--taller-primary); color: #fff;' : '' }}">Salidas, consumos y traspasos</a>
                        <a href="{{ $rutaTaller('taller.computadoras.inventario.existencias') }}" class="block px-2.5 py-1.5 rounded transition {{ request()->routeIs('taller.computadoras.inventario.existencias') ? 'font-semibold text-white' : $txtSubLinkInactivo }}" style="{{ request()->routeIs('taller.computadoras.inventario.existencias') ? 'background-color: var(--taller-primary); color: #fff;' : '' }}">Existencias y Kardex</a>
                    </div>
                </details>
            @endif

            <details {{ request()->routeIs('taller.computadoras.autogestion') ? 'open' : '' }} class="group rounded-lg overflow-hidden" style="background-color: var(--taller-surface);">
                <summary class="flex items-center justify-between px-3 py-2 cursor-pointer select-none list-none hover:opacity-90" style="color: var(--taller-text);">
                    <span>Autogestión</span>
                    <span class="text-xs transition-transform group-open:rotate-180" style="color: var(--taller-muted);">▾</span>
                </summary>
                <div class="px-2 pb-2 pt-1 space-y-1 border-t text-xs" style="border-color: var(--taller-border);">
                    @if($esPropietarioSidebar)
                        <a href="{{ $rutaTaller('taller.computadoras.autogestion', ['ambito' => 'publica']) }}" class="block px-2.5 py-1.5 rounded {{ (request()->routeIs('taller.computadoras.autogestion') && request('ambito', 'publica') === 'publica') ? 'taller-sublink-activo text-white font-semibold shadow-sm' : $txtSubLinkInactivo }}" style="{{ (request()->routeIs('taller.computadoras.autogestion') && request('ambito', 'publica') === 'publica') ? 'background-color: var(--taller-primary); color: #fff;' : '' }}">
                            Página pública
                        </a>
                    @endif
                    <a href="{{ $rutaTaller('taller.computadoras.autogestion', ['ambito' => 'internas']) }}" class="block px-2.5 py-1.5 rounded {{ (request()->routeIs('taller.computadoras.autogestion') && (request('ambito') === 'internas' || (! $esPropietarioSidebar && request('ambito', 'internas') === 'internas'))) ? 'taller-sublink-activo text-white font-semibold shadow-sm' : $txtSubLinkInactivo }}" style="{{ (request()->routeIs('taller.computadoras.autogestion') && (request('ambito') === 'internas' || (! $esPropietarioSidebar && request('ambito', 'internas') === 'internas'))) ? 'background-color: var(--taller-primary); color: #fff;' : '' }}">
                        Páginas internas (Mi tema)
                    </a>
                    @if($esPropietarioSidebar)
                        <a href="{{ $rutaTaller('taller.computadoras.autogestion', ['ambito' => 'promociones_descuentos']) }}" class="block px-3 py-1.5 rounded-lg text-xs font-medium {{ request()->routeIs('taller.computadoras.autogestion') && request('ambito') === 'promociones_descuentos' ? 'taller-sublink-activo text-white font-semibold' : $txtSubLinkInactivo }}" style="{{ request()->routeIs('taller.computadoras.autogestion') && request('ambito') === 'promociones_descuentos' ? 'background-color: var(--taller-primary); color: #fff;' : '' }}">Promociones y Descuentos</a>
                    @endif
                </div>
            </details>

            @if($esPropietarioSidebar)
                <a href="{{ $rutaTaller('taller.computadoras.correos') }}" class="block px-3 py-2 rounded-lg transition {{ (request()->routeIs('taller.computadoras.correos*') || request()->is('*correos*')) ? 'font-semibold text-white' : $txtLinkInactivo }}" style="{{ (request()->routeIs('taller.computadoras.correos*') || request()->is('*correos*')) ? 'background-color: var(--taller-primary); color: #fff;' : 'background-color: var(--taller-surface);' }}">Correos de sucursales</a>
                <a href="{{ $rutaTaller('taller.computadoras.publica') }}" target="_blank" class="block px-3 py-2 rounded-lg hover:opacity-90 {{ $txtLinkInactivo }}" style="background-color: var(--taller-surface);">
                    Ver página pública
                </a>
            @endif
        </nav>
    </div>

    <div class="pt-4 border-t space-y-3" style="border-color: var(--taller-border);">
        <div class="text-xs">
            <p class="font-semibold" style="color: var(--taller-text);">{{ $usuario->name }}</p>
            <p class="uppercase text-[10px]" style="color: var(--taller-accent);">{{ $usuario->rol_empresa }}</p>
        </div>
            <div id="tallerEstadoServidorBox" class="mt-3 px-3 py-2 rounded-lg border transition-all duration-200" style="border-color: var(--taller-border); background-color: var(--taller-surface);">
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2 min-w-0">
                <span class="relative flex h-2 w-2 shrink-0">
                    <span id="tallerEstadoServidorPing" class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                    <span id="tallerEstadoServidorDot" style="display:inline-block;width:8px;height:8px;min-width:8px;min-height:8px;border-radius:9999px;background-color:#10b981;flex-shrink:0;"></span>
                </span>
                <span id="tallerEstadoServidorTitulo" class="text-[11px] font-semibold tracking-tight truncate">En línea</span>
            </div>
            <span id="tallerEstadoServidorBadge" class="text-[10px] font-medium px-1.5 py-0.5 rounded-md border shrink-0" style="border-color: var(--taller-border); color: var(--taller-muted);">
                Servidor central
            </span>
        </div>
        <p id="tallerEstadoServidorDetalle" class="hidden text-[10px] mt-1.5 leading-tight" style="color: var(--taller-muted);"></p>
        <button type="button" id="btnSidebarSyncOffline" class="hidden mt-2 w-full py-1 px-2 rounded-md text-[10px] font-semibold text-white transition hover:opacity-90" style="background-color: var(--taller-primary);">
            Sincronizar ahora
        </button>
    </div>
    <script>
    (function () {
        const PING_URL = "{{ $rutaTaller('taller.computadoras.ping') }}";
        const DB_NAME = 'taller_pos_offline_db_v1';
        const STORE_NAME = 'ventas_pendientes';

        function contarPendientesOffline() {
            return new Promise((resolve) => {
                if (!('indexedDB' in window)) { resolve(0); return; }
                const req = indexedDB.open(DB_NAME, 1);
                req.onupgradeneeded = function (ev) {
                    const db = ev.target.result;
                    if (!db.objectStoreNames.contains(STORE_NAME)) {
                        db.createObjectStore(STORE_NAME, { keyPath: 'folio_offline' });
                    }
                };
                req.onsuccess = function (ev) {
                    try {
                        const db = ev.target.result;
                        const tx = db.transaction(STORE_NAME, 'readonly');
                        const cReq = tx.objectStore(STORE_NAME).count();
                        cReq.onsuccess = function () { resolve(Number(cReq.result || 0)); };
                        cReq.onerror = function () { resolve(0); };
                    } catch (_) { resolve(0); }
                };
                req.onerror = function () { resolve(0); };
            });
        }

        async function verificarEstadoServidorCentral() {
            const box = document.getElementById('tallerEstadoServidorBox');
            const ping = document.getElementById('tallerEstadoServidorPing');
            const dot = document.getElementById('tallerEstadoServidorDot');
            const titulo = document.getElementById('tallerEstadoServidorTitulo');
            const badge = document.getElementById('tallerEstadoServidorBadge');
            const detalle = document.getElementById('tallerEstadoServidorDetalle');
            const btnSync = document.getElementById('btnSidebarSyncOffline');
            if (!box || !dot || !titulo || !badge) return;

            const pendientes = await contarPendientesOffline();
            let servidorActivo = false;

            if (navigator.onLine) {
                try {
                    const ctrl = new AbortController();
                    const timer = setTimeout(() => ctrl.abort(), 3500);
                    const resp = await fetch(PING_URL + '?_=' + Date.now(), {
                        method: 'GET',
                        cache: 'no-store',
                        signal: ctrl.signal,
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    clearTimeout(timer);
                    servidorActivo = resp.ok;
                } catch (_) {
                    servidorActivo = false;
                }
            }

            if (!servidorActivo) {
                ping.className = 'animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-400 opacity-75';
                dot.style.backgroundColor = '#ef4444';
                titulo.textContent = 'Modo Offline';
                badge.textContent = pendientes > 0 ? pendientes + ' en cola' : 'Local';
                detalle.textContent = pendientes > 0
                    ? pendientes + ' cobro(s) respaldado(s) localmente esperando red.'
                    : 'Sin conexión al servidor. Respaldo local listo.';
                detalle.classList.remove('hidden');
                if (btnSync) btnSync.classList.add('hidden');
            } else if (pendientes > 0) {
                ping.className = 'animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-400 opacity-75';
                dot.style.backgroundColor = '#f59e0b';
                titulo.textContent = 'Sincronizando';
                badge.textContent = pendientes + ' pend.';
                detalle.textContent = 'Enviando ' + pendientes + ' operación(es) al servidor central...';
                detalle.classList.remove('hidden');
                if (btnSync) btnSync.classList.remove('hidden');
                if (typeof window.sincronizarColaOfflinePos === 'function') {
                    window.sincronizarColaOfflinePos(false);
                }
            } else {
                ping.className = 'hidden';
                dot.style.backgroundColor = '#10b981';
                titulo.textContent = 'En línea';
                badge.textContent = 'Sincronizado';
                detalle.classList.add('hidden');
                if (btnSync) btnSync.classList.add('hidden');
            }
        }

        document.getElementById('btnSidebarSyncOffline')?.addEventListener('click', function () {
            if (typeof window.sincronizarColaOfflinePos === 'function') {
                window.sincronizarColaOfflinePos(true).then(verificarEstadoServidorCentral);
            } else {
                window.location.href = "{{ $rutaTaller('taller.computadoras.pos') }}";
            }
        });

        window.addEventListener('online', verificarEstadoServidorCentral);
        window.addEventListener('offline', verificarEstadoServidorCentral);
        verificarEstadoServidorCentral();
        setInterval(verificarEstadoServidorCentral, 15000);
    })();
    </script>
        <form method="POST" action="{{ $rutaTaller('taller.computadoras.logout') }}">
            @csrf
            <button type="submit" class="w-full py-2 px-3 text-xs font-medium taller-surface hover:opacity-90 text-left" style="color: var(--taller-text);">
                Cerrar sesión
            </button>
        </form>
    </div>
    </aside>
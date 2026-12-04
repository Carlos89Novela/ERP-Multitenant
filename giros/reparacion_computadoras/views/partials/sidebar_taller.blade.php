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
                <a href="{{ route('taller.computadoras.dashboard') }}" class="block px-3 py-2 rounded-lg transition {{ request()->routeIs('taller.computadoras.dashboard') ? 'font-semibold text-white' : $txtLinkInactivo }}" style="{{ request()->routeIs('taller.computadoras.dashboard') ? 'background-color: var(--taller-primary); color: #fff;' : 'background-color: var(--taller-surface);' }}">Dashboard</a>
            @endunless

            @if($esTecnicoSidebar)
                <a href="{{ route('taller.computadoras.ordenes') }}" class="block px-3 py-2 rounded-lg transition {{ request()->routeIs(['taller.computadoras.ordenes', 'taller.computadoras.ordenes.*']) ? 'font-semibold text-white' : $txtLinkInactivo }}" style="{{ request()->routeIs(['taller.computadoras.ordenes', 'taller.computadoras.ordenes.*']) ? 'background-color: var(--taller-primary); color: #fff;' : 'background-color: var(--taller-surface);' }}">Servicios / Estación</a>
            @endif

            @if($esGerenciaSidebar)
                <a href="{{ route('taller.computadoras.ordenes') }}" class="block px-3 py-2 rounded-lg transition {{ request()->routeIs(['taller.computadoras.ordenes', 'taller.computadoras.ordenes.*']) ? 'font-semibold text-white' : $txtLinkInactivo }}" style="{{ request()->routeIs(['taller.computadoras.ordenes', 'taller.computadoras.ordenes.*']) ? 'background-color: var(--taller-primary); color: #fff;' : 'background-color: var(--taller-surface);' }}">Órdenes solicitadas</a>
            @endif

            @if($esGerenciaSidebar || $esMostradorSidebar)
                <a href="{{ route('taller.computadoras.pos') }}" class="block px-3 py-2 rounded-lg transition {{ request()->routeIs('taller.computadoras.pos*') ? 'font-semibold text-white' : $txtLinkInactivo }}" style="{{ request()->routeIs('taller.computadoras.pos*') ? 'background-color: var(--taller-primary); color: #fff;' : 'background-color: var(--taller-surface);' }}">POS / Mostrador</a>
                <a href="{{ route('taller.computadoras.garantias') }}" class="block px-3 py-2 rounded-lg transition {{ request()->routeIs('taller.computadoras.garantias*') ? 'font-semibold text-white' : $txtLinkInactivo }}" style="{{ request()->routeIs('taller.computadoras.garantias*') ? 'background-color: var(--taller-primary); color: #fff;' : 'background-color: var(--taller-surface);' }}">Devoluciones / Garantías</a>
                <a href="{{ route('taller.computadoras.notas.credito') }}" class="block px-3 py-2 rounded-lg transition {{ request()->routeIs('taller.computadoras.notas.credito*') ? 'font-semibold text-white' : $txtLinkInactivo }}" style="{{ request()->routeIs('taller.computadoras.notas.credito*') ? 'background-color: var(--taller-primary); color: #fff;' : 'background-color: var(--taller-surface);' }}">Notas de Crédito</a>
            @endif

            @if($esGerenciaSidebar)
                <details {{ request()->routeIs('taller.computadoras.inventario*') ? 'open' : '' }} class="group rounded-lg overflow-hidden" style="background-color: var(--taller-surface);">
                    <summary class="flex items-center justify-between px-3 py-2 cursor-pointer select-none list-none hover:opacity-90" style="color: var(--taller-text);">
                        <span>Inventario</span>
                        <span class="text-xs transition-transform group-open:rotate-180" style="color: var(--taller-muted);">▾</span>
                    </summary>
                    <div class="px-2 pb-2 pt-1 space-y-1 border-t text-xs" style="border-color: var(--taller-border);">
                        <a href="{{ route('taller.computadoras.inventario') }}" class="block px-2.5 py-1.5 rounded transition {{ request()->routeIs('taller.computadoras.inventario') ? 'font-semibold text-white' : $txtSubLinkInactivo }}" style="{{ request()->routeIs('taller.computadoras.inventario') ? 'background-color: var(--taller-primary); color: #fff;' : '' }}">Panel general</a>
                        <a href="{{ route('taller.computadoras.inventario.sucursales') }}" class="block px-2.5 py-1.5 rounded transition {{ request()->routeIs('taller.computadoras.inventario.sucursales') ? 'font-semibold text-white' : $txtSubLinkInactivo }}" style="{{ request()->routeIs('taller.computadoras.inventario.sucursales') ? 'background-color: var(--taller-primary); color: #fff;' : '' }}">Sucursales y almacenes</a>
                        <a href="{{ route('taller.computadoras.inventario.entradas') }}" class="block px-2.5 py-1.5 rounded transition {{ request()->routeIs('taller.computadoras.inventario.entradas') ? 'font-semibold text-white' : $txtSubLinkInactivo }}" style="{{ request()->routeIs('taller.computadoras.inventario.entradas') ? 'background-color: var(--taller-primary); color: #fff;' : '' }}">Entradas y catálogo</a>
                        <a href="{{ route('taller.computadoras.inventario.movimientos') }}" class="block px-2.5 py-1.5 rounded transition {{ request()->routeIs('taller.computadoras.inventario.movimientos') ? 'font-semibold text-white' : $txtSubLinkInactivo }}" style="{{ request()->routeIs('taller.computadoras.inventario.movimientos') ? 'background-color: var(--taller-primary); color: #fff;' : '' }}">Salidas, consumos y traspasos</a>
                        <a href="{{ route('taller.computadoras.inventario.existencias') }}" class="block px-2.5 py-1.5 rounded transition {{ request()->routeIs('taller.computadoras.inventario.existencias') ? 'font-semibold text-white' : $txtSubLinkInactivo }}" style="{{ request()->routeIs('taller.computadoras.inventario.existencias') ? 'background-color: var(--taller-primary); color: #fff;' : '' }}">Existencias y Kardex</a>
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
                        <a href="{{ route('taller.computadoras.autogestion', ['ambito' => 'publica']) }}" class="block px-2.5 py-1.5 rounded {{ (request()->routeIs('taller.computadoras.autogestion') && request('ambito', 'publica') === 'publica') ? 'taller-sublink-activo text-white font-semibold shadow-sm' : $txtSubLinkInactivo }}" style="{{ (request()->routeIs('taller.computadoras.autogestion') && request('ambito', 'publica') === 'publica') ? 'background-color: var(--taller-primary); color: #fff;' : '' }}">
                            Página pública
                        </a>
                    @endif
                    <a href="{{ route('taller.computadoras.autogestion', ['ambito' => 'internas']) }}" class="block px-2.5 py-1.5 rounded {{ (request()->routeIs('taller.computadoras.autogestion') && (request('ambito') === 'internas' || (! $esPropietarioSidebar && request('ambito', 'internas') === 'internas'))) ? 'taller-sublink-activo text-white font-semibold shadow-sm' : $txtSubLinkInactivo }}" style="{{ (request()->routeIs('taller.computadoras.autogestion') && (request('ambito') === 'internas' || (! $esPropietarioSidebar && request('ambito', 'internas') === 'internas'))) ? 'background-color: var(--taller-primary); color: #fff;' : '' }}">
                        Páginas internas (Mi tema)
                    </a>
                    @if($esPropietarioSidebar)
                        <a href="{{ route('taller.computadoras.autogestion', ['ambito' => 'promociones_descuentos']) }}" class="block px-3 py-1.5 rounded-lg text-xs font-medium {{ request()->routeIs('taller.computadoras.autogestion') && request('ambito') === 'promociones_descuentos' ? 'taller-sublink-activo text-white font-semibold' : $txtSubLinkInactivo }}" style="{{ request()->routeIs('taller.computadoras.autogestion') && request('ambito') === 'promociones_descuentos' ? 'background-color: var(--taller-primary); color: #fff;' : '' }}">Promociones y Descuentos</a>
                    @endif
                </div>
            </details>

            @if($esPropietarioSidebar)
                <a href="{{ route('taller.computadoras.correos') }}" class="block px-3 py-2 rounded-lg transition {{ (request()->routeIs('taller.computadoras.correos*') || request()->is('*correos*')) ? 'font-semibold text-white' : $txtLinkInactivo }}" style="{{ (request()->routeIs('taller.computadoras.correos*') || request()->is('*correos*')) ? 'background-color: var(--taller-primary); color: #fff;' : 'background-color: var(--taller-surface);' }}">Correos de sucursales</a>
                <a href="{{ route('taller.computadoras.publica') }}" target="_blank" class="block px-3 py-2 rounded-lg hover:opacity-90 {{ $txtLinkInactivo }}" style="background-color: var(--taller-surface);">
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
        <form method="POST" action="{{ route('taller.computadoras.logout') }}">
            @csrf
            <button type="submit" class="w-full py-2 px-3 text-xs font-medium taller-surface hover:opacity-90 text-left" style="color: var(--taller-text);">
                Cerrar sesión
            </button>
        </form>
    </div>
</aside>
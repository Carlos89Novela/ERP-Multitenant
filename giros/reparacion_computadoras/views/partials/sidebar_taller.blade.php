<aside class="w-full md:w-64 md:h-screen md:sticky md:top-0 shrink-0 border-b md:border-b-0 md:border-r p-5 flex flex-col justify-between overflow-y-auto" style="border-color: var(--taller-border); background-color: var(--taller-card);">
        <div class="space-y-6">
            <div class="flex items-center gap-3">
                <div class="h-10 w-10 flex items-center justify-center rounded-lg text-lg font-bold" style="{{ request()->routeIs('taller.computadoras.dashboard') ? 'background-color: var(--taller-primary); color: #fff;' : 'background-color: var(--taller-surface); color: #d4d4d8;' }}">
                    {{ $configInternas['icono_predeterminado'] ?? '💻' }}
                </div>
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-wider" style="color: var(--taller-accent);">TALLER DE CÓMPUTO</p>
                    <h2 class="text-sm font-bold leading-tight">{{ $empresa->nombre ?? 'Taller' }}</h2>
                </div>
            </div>

                        <nav class="space-y-1.5 text-sm">
 <a href="{{ route('taller.computadoras.dashboard') }}" class="block px-3 py-2 rounded-lg transition {{ request()->routeIs('taller.computadoras.dashboard') ? 'font-semibold text-white' : 'text-zinc-300 hover:bg-white/5 hover:text-white' }}" style="{{ request()->routeIs('taller.computadoras.dashboard') ? 'background-color: var(--taller-primary); color: #fff;' : 'background-color: var(--taller-surface);' }}">Dashboard</a>

                @if(in_array(mb_strtolower((string) ($usuario->rol_empresa ?? '')), ['propietario', 'gerente', 'subgerente', 'admin', 'administrador'], true))
 <a href="{{ route('taller.computadoras.ordenes') }}" class="block px-3 py-2 rounded-lg transition {{ request()->routeIs(['taller.computadoras.ordenes', 'taller.computadoras.ordenes.*']) ? 'font-semibold text-white' : 'text-zinc-300 hover:bg-white/5 hover:text-white' }}" style="{{ request()->routeIs(['taller.computadoras.ordenes', 'taller.computadoras.ordenes.*']) ? 'background-color: var(--taller-primary); color: #fff;' : 'background-color: var(--taller-surface);' }}">Órdenes solicitadas</a>
                                @if(in_array(str_replace(['-', ' '], '_', mb_strtolower(trim((string) ($usuario->rol_empresa ?? '')))), ['mostrador', 'gerente', 'sub_gerente', 'subgerente', 'propietario'], true))
                <a href="{{ route('taller.computadoras.garantias') }}" class="block px-3 py-2 rounded-lg transition {{ request()->routeIs('taller.computadoras.garantias*') ? 'font-semibold text-white' : 'text-zinc-300 hover:bg-white/5 hover:text-white' }}" style="{{ request()->routeIs('taller.computadoras.garantias*') ? 'background-color: var(--taller-primary); color: #fff;' : 'background-color: var(--taller-surface);' }}">Devoluciones / Garantías</a>
                <a href="{{ route('taller.computadoras.notas.credito') }}" class="block px-3 py-2 rounded-lg transition {{ request()->routeIs('taller.computadoras.notas.credito*') ? 'font-semibold text-white' : 'text-zinc-300 hover:bg-white/5 hover:text-white' }}" style="{{ request()->routeIs('taller.computadoras.notas.credito*') ? 'background-color: var(--taller-primary); color: #fff;' : 'background-color: var(--taller-surface);' }}">Notas de Crédito</a>
                @endif
                <a href="{{ route('taller.computadoras.pos') }}" class="block px-3 py-2 rounded-lg transition {{ request()->routeIs('taller.computadoras.pos*') ? 'font-semibold text-white' : 'text-zinc-300 hover:bg-white/5 hover:text-white' }}" style="{{ request()->routeIs('taller.computadoras.pos*') ? 'background-color: var(--taller-primary); color: #fff;' : 'background-color: var(--taller-surface);' }}">POS / Mostrador</a>

                    <details {{ request()->routeIs('taller.computadoras.inventario*') ? 'open' : '' }} class="group rounded-lg overflow-hidden" style="background-color: var(--taller-surface);">
                        <summary class="flex items-center justify-between px-3 py-2 cursor-pointer select-none list-none hover:opacity-90">
                            <span>Inventario</span>
                            <span class="text-xs transition-transform group-open:rotate-180" style="color: var(--taller-muted);">▾</span>
                        </summary>
                        <div class="px-2 pb-2 pt-1 space-y-1 border-t text-xs" style="border-color: var(--taller-border);">
 <a href="{{ route('taller.computadoras.inventario') }}" class="block px-2.5 py-1.5 rounded transition {{ request()->routeIs('taller.computadoras.inventario') ? 'font-semibold text-white' : 'text-zinc-300 hover:bg-white/5 hover:text-white' }}" style="{{ request()->routeIs('taller.computadoras.inventario') ? 'background-color: var(--taller-primary); color: #fff;' : '' }}">Panel general</a>
                            <a href="{{ route('taller.computadoras.inventario.sucursales') }}" class="block px-2.5 py-1.5 rounded transition {{ request()->routeIs('taller.computadoras.inventario.sucursales') ? 'font-semibold text-white' : 'text-zinc-300 hover:bg-white/5 hover:text-white' }}" style="{{ request()->routeIs('taller.computadoras.inventario.sucursales') ? 'background-color: var(--taller-primary); color: #fff;' : '' }}">Sucursales y almacenes</a>
                            <a href="{{ route('taller.computadoras.inventario.entradas') }}" class="block px-2.5 py-1.5 rounded transition {{ request()->routeIs('taller.computadoras.inventario.entradas') ? 'font-semibold text-white' : 'text-zinc-300 hover:bg-white/5 hover:text-white' }}" style="{{ request()->routeIs('taller.computadoras.inventario.entradas') ? 'background-color: var(--taller-primary); color: #fff;' : '' }}">Entradas y catálogo</a>
                            <a href="{{ route('taller.computadoras.inventario.movimientos') }}" class="block px-2.5 py-1.5 rounded transition {{ request()->routeIs('taller.computadoras.inventario.movimientos') ? 'font-semibold text-white' : 'text-zinc-300 hover:bg-white/5 hover:text-white' }}" style="{{ request()->routeIs('taller.computadoras.inventario.movimientos') ? 'background-color: var(--taller-primary); color: #fff;' : '' }}">Salidas, consumos y traspasos</a>
                            <a href="{{ route('taller.computadoras.inventario.existencias') }}" class="block px-2.5 py-1.5 rounded transition {{ request()->routeIs('taller.computadoras.inventario.existencias') ? 'font-semibold text-white' : 'text-zinc-300 hover:bg-white/5 hover:text-white' }}" style="{{ request()->routeIs('taller.computadoras.inventario.existencias') ? 'background-color: var(--taller-primary); color: #fff;' : '' }}">Existencias y Kardex</a>
                        </div>
                    </details>
                @endif

                <details class="group rounded-lg overflow-hidden" style="background-color: var(--taller-surface);">
                    <summary class="flex items-center justify-between px-3 py-2 cursor-pointer select-none list-none hover:opacity-90">
                        <span>Autogestión</span>
                        <span class="text-xs transition-transform group-open:rotate-180" style="color: var(--taller-muted);">▾</span>
                    </summary>
                    <div class="px-2 pb-2 pt-1 space-y-1 border-t text-xs" style="border-color: var(--taller-border);">
 <a href="{{ route('taller.computadoras.autogestion', ['ambito' => 'publica']) }}" class="block px-2.5 py-1.5 rounded {{ (request()->routeIs('taller.computadoras.autogestion') && request('ambito', 'publica') === 'publica') ? 'bg-indigo-600 text-white font-semibold shadow-sm' : 'text-zinc-300 hover:bg-white/5 hover:text-white' }}">
                            Página pública
                        </a>
 <a href="{{ route('taller.computadoras.autogestion', ['ambito' => 'internas']) }}" class="block px-2.5 py-1.5 rounded {{ (request()->routeIs('taller.computadoras.autogestion') && request('ambito') === 'internas') ? 'bg-indigo-600 text-white font-semibold shadow-sm' : 'text-zinc-300 hover:bg-white/5 hover:text-white' }}">
                            Páginas internas
                        </a>
<a href="{{ route('taller.computadoras.autogestion', ['ambito' => 'promociones_descuentos']) }}" class="block px-3 py-1.5 rounded-lg text-xs font-medium {{ request()->routeIs('taller.computadoras.autogestion') && request('ambito') === 'promociones_descuentos' ? 'bg-white/10 text-white font-semibold' : 'text-zinc-300 hover:bg-white/5 hover:text-white' }} {{ request()->routeIs('taller.computadoras.autogestion') && request('ambito') === 'promociones_descuentos' ? '!bg-indigo-600 !text-white font-semibold' : '' }}">Promociones y Descuentos</a>
                    </div>
                </details>

                                @if(mb_strtolower((string) ($usuario->rol_empresa ?? '')) === 'propietario')
 <a href="{{ route('taller.computadoras.correos') }}" class="block px-3 py-2 rounded-lg transition {{ (request()->routeIs('taller.computadoras.correos*') || request()->is('*correos*')) ? 'font-semibold text-white' : 'text-zinc-300 hover:bg-white/5 hover:text-white' }}" style="{{ (request()->routeIs('taller.computadoras.correos*') || request()->is('*correos*')) ? 'background-color: var(--taller-primary); color: #fff;' : 'background-color: var(--taller-surface);' }}">Correos de sucursales</a>
                @endif
                <a href="{{ route('taller.computadoras.publica') }}" target="_blank" class="block px-3 py-2 rounded-lg hover:opacity-90" style="background-color: var(--taller-surface);">
                    Ver página pública
                </a>
            </nav>
        </div>

        <div class="pt-4 border-t space-y-3" style="border-color: var(--taller-border);">
            <div class="text-xs">
                <p class="font-semibold">{{ $usuario->name }}</p>
                <p class="uppercase text-[10px]" style="color: var(--taller-accent);">{{ $usuario->rol_empresa }}</p>
            </div>
            <form method="POST" action="{{ route('taller.computadoras.logout') }}">
                @csrf
                <button type="submit" class="w-full py-2 px-3 text-xs font-medium taller-surface hover:opacity-90 text-left">
                    Cerrar sesión
                </button>
            </form>
        </div>
    </aside>

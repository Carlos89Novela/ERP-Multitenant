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
</head>
<body class="min-h-screen md:h-screen md:overflow-hidden flex flex-col md:flex-row antialiased">
    @include('taller_computadoras::partials.sidebar_taller')

    <main class="flex-1 md:h-screen md:overflow-y-auto p-6 md:p-8 space-y-6">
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
        <form method="GET" action="{{ route('taller.computadoras.dashboard') }}" class="taller-card p-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-7 gap-3 items-end text-xs">
                @if (! empty($esPropietario))
                    <div>
                        <label class="block mb-1" style="color: var(--taller-muted);">Sucursal</label>
                        <select name="sucursal_id" class="w-full px-3 py-2 taller-input">
                            <option value="">Todas las sucursales</option>
                            @foreach (($sucursales ?? []) as $s)
                                <option value="{{ $s->id }}" {{ ($filtroSucursal ?? '') === (string) $s->id ? 'selected' : '' }}>
                                    #{{ $s->id }} — {{ $s->nombre }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @else
                    <input type="hidden" name="sucursal_id" value="{{ $sucursalFijaId ?? '' }}">
                @endif
                <div>
                    <label class="block mb-1" style="color: var(--taller-muted);">Año</label>
                    <select name="anio" class="w-full px-3 py-2 taller-input font-mono">
                        @for ($y = $filtrosPeriodo['anio_actual']; $y >= $filtrosPeriodo['anio_actual'] - 4; $y--)
                            <option value="{{ $y }}" {{ (int) $filtrosPeriodo['anio'] === $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endfor
                    </select>
                </div>
                <div>
                    <label class="block mb-1" style="color: var(--taller-muted);">Mes</label>
                    <select name="mes" class="w-full px-3 py-2 taller-input">
                        <option value="">Todo el año</option>
                        @foreach ([1=>'Enero',2=>'Febrero',3=>'Marzo',4=>'Abril',5=>'Mayo',6=>'Junio',7=>'Julio',8=>'Agosto',9=>'Septiembre',10=>'Octubre',11=>'Noviembre',12=>'Diciembre'] as $mNum => $mNom)
                            <option value="{{ $mNum }}" {{ (string) $filtrosPeriodo['mes'] === (string) $mNum ? 'selected' : '' }}>{{ $mNom }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block mb-1" style="color: var(--taller-muted);">Día específico</label>
                    <input type="date" name="dia" value="{{ $filtrosPeriodo['dia'] }}" class="w-full px-3 py-2 taller-input font-mono">
                </div>
                <div>
                    <label class="block mb-1" style="color: var(--taller-muted);">Rango desde</label>
                    <input type="date" name="fecha_inicio" value="{{ $filtrosPeriodo['fecha_inicio'] }}" class="w-full px-3 py-2 taller-input font-mono">
                </div>
                <div>
                    <label class="block mb-1" style="color: var(--taller-muted);">Rango hasta</label>
                    <input type="date" name="fecha_fin" value="{{ $filtrosPeriodo['fecha_fin'] }}" class="w-full px-3 py-2 taller-input font-mono">
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="px-3.5 py-2 rounded-lg font-semibold" style="background-color: var(--taller-primary); color: #fff;">
                        Aplicar
                    </button>
                    <a href="{{ route('taller.computadoras.dashboard') }}" class="px-3 py-2 rounded-lg taller-surface">
                        Año curso
                    </a>
                </div>
            </div>
        </form>

        {{-- Gráficas operativas: Servicios, Productos, Técnicos y Tiempos de solución --}}
        <section class="grid grid-cols-1 lg:grid-cols-2 gap-6">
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
        </section>

        @if(($configInternas['mostrar_ultimas_ordenes'] ?? true))
            <section class="taller-card p-5 space-y-4">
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
            </section>
        @endif
    </main>

    <script>
    (function () {
        if (typeof Chart === 'undefined') return;
        const rootStyle = getComputedStyle(document.documentElement);
        const primaryColor = (rootStyle.getPropertyValue('--taller-primary') || '#6366f1').trim();
        const accentColor = (rootStyle.getPropertyValue('--taller-accent') || '#10b981').trim();
        const mutedColor = '#a1a1aa';
        const gridColor = 'rgba(161, 161, 170, 0.14)';

        const baseOpts = {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { labels: { color: '#e4e4e7', boxWidth: 12, font: { size: 11 } } }
            },
            scales: {
                x: { ticks: { color: mutedColor, font: { size: 10 } }, grid: { color: gridColor } },
                y: { beginAtZero: true, ticks: { color: mutedColor, font: { size: 10 } }, grid: { color: gridColor } }
            }
        };

        const srvMas = @json($analitica['servicios_mas']);
        const srvMenos = @json($analitica['servicios_menos']);
        const srvLabels = Array.from(new Set([...Object.keys(srvMas), ...Object.keys(srvMenos)]));
        new Chart(document.getElementById('chartServicios'), {
            type: 'bar',
            data: {
                labels: srvLabels.length ? srvLabels : ['Sin datos'],
                datasets: [{
                    label: 'Solicitudes',
                    data: srvLabels.length ? srvLabels.map(k => (srvMas[k] ?? srvMenos[k] ?? 0)) : [0],
                    backgroundColor: primaryColor,
                    borderRadius: 6
                }]
            },
            options: baseOpts
        });

        const prodMas = @json($analitica['productos_mas']);
        const prodMenos = @json($analitica['productos_menos']);
        const prodLabels = Array.from(new Set([...Object.keys(prodMas), ...Object.keys(prodMenos)]));
        new Chart(document.getElementById('chartProductos'), {
            type: 'bar',
            data: {
                labels: prodLabels.length ? prodLabels : ['Sin ventas'],
                datasets: [{
                    label: 'Unidades',
                    data: prodLabels.length ? prodLabels.map(k => (prodMas[k] ?? prodMenos[k] ?? 0)) : [0],
                    backgroundColor: accentColor,
                    borderRadius: 6
                }]
            },
            options: baseOpts
        });

        const tecMap = @json($analitica['tecnicos_conteo']);
        const tecLabels = Object.keys(tecMap);
        new Chart(document.getElementById('chartTecnicos'), {
            type: 'bar',
            data: {
                labels: tecLabels.length ? tecLabels : ['Sin asignar'],
                datasets: [{
                    label: 'Servicios asignados',
                    data: tecLabels.length ? Object.values(tecMap) : [0],
                    backgroundColor: accentColor,
                    borderRadius: 6
                }]
            },
            options: baseOpts
        });

        const tiemposMap = @json($analitica['promedios_por_servicio']);
        const tmpLabels = Object.keys(tiemposMap);
        new Chart(document.getElementById('chartTiempos'), {
            type: 'bar',
            data: {
                labels: tmpLabels.length ? tmpLabels : ['Sin entregas con fecha'],
                datasets: [{
                    label: 'Promedio horas solución',
                    data: tmpLabels.length ? Object.values(tiemposMap) : [0],
                    backgroundColor: primaryColor,
                    borderRadius: 6
                }]
            },
            options: baseOpts
        });
    })();
    </script>
</body>
</html>
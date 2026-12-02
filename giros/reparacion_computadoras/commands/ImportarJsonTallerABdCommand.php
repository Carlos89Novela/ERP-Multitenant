<?php

/**
 * ============================================================================
 * Comando `taller:importar-json-bd` — Giro Reparación de Computadoras
 * ============================================================================
 * Migra de forma idempotente los registros existentes en los archivos JSON
 * (`empresa_{id}_clientes.json` y `empresa_{id}_ordenes.json`) hacia las
 * tablas `clientes_taller`, `equipos_clientes_taller` y la tabla de órdenes
 * en `erp_reparacion_computadoras` antes de retirar los archivos JSON.
 */

namespace Giros\ReparacionComputadoras\Commands;

use Giros\ReparacionComputadoras\Models\ClienteTaller;
use Giros\ReparacionComputadoras\Models\EquipoClienteTaller;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ImportarJsonTallerABdCommand extends Command
{
    protected $signature = 'taller:importar-json-bd {--empresa= : ID específico de empresa a importar}';

    protected $description = 'Importa clientes, equipos y órdenes desde JSON hacia la base de datos del giro';

    private const CONEXION = 'taller_rep_db';

    public function handle(): int
    {
        $dbCfg = config('database.connections.mysql', []);
        $dbCfg['database'] = 'erp_reparacion_computadoras';
        config(['database.connections.' . self::CONEXION => $dbCfg]);
        DB::purge(self::CONEXION);

        $conn = DB::connection(self::CONEXION);
        $schema = Schema::connection(self::CONEXION);
        $dir = storage_path('app/giros/reparacion_computadoras');
        $empresaFiltro = $this->option('empresa') ? (int) $this->option('empresa') : null;

        $tablaOrdenes = null;
        foreach (['ordenes_reparacion', 'ordenes_taller', 'orden_servicios', 'ordenes'] as $candidata) {
            if ($schema->hasTable($candidata)) {
                $tablaOrdenes = $candidata;
                break;
            }
        }

        if (! $tablaOrdenes) {
            $this->error('No se encontró la tabla de órdenes en erp_reparacion_computadoras.');

            return self::FAILURE;
        }

        $archivosClientes = glob("{$dir}/empresa_*_clientes.json") ?: [];
        $empresasDetectadas = [];

        foreach ($archivosClientes as $archivo) {
            if (preg_match('/empresa_(\d+)_clientes\.json$/', basename($archivo), $m)) {
                $empresasDetectadas[] = (int) $m[1];
            }
        }

        foreach (glob("{$dir}/empresa_*_ordenes.json") ?: [] as $archivo) {
            if (preg_match('/empresa_(\d+)_ordenes\.json$/', basename($archivo), $m)) {
                $empresasDetectadas[] = (int) $m[1];
            }
        }

        $empresasIds = array_values(array_unique($empresasDetectadas));
        if ($empresaFiltro !== null) {
            $empresasIds = array_values(array_filter($empresasIds, fn ($id) => $id === $empresaFiltro));
        }

        foreach ($empresasIds as $empresaId) {
            $conn->transaction(function () use ($conn, $schema, $tablaOrdenes, $dir, $empresaId) {
                $mapaClientes = [];

                $rutaCli = "{$dir}/empresa_{$empresaId}_clientes.json";
                if (file_exists($rutaCli)) {
                    $clientesJson = json_decode((string) file_get_contents($rutaCli), true);
                    if (is_array($clientesJson)) {
                        foreach ($clientesJson as $c) {
                            if (! is_array($c)) {
                                continue;
                            }
                            $emailNorm = mb_strtolower(trim((string) ($c['email'] ?? '')));
                            $codExt = trim((string) ($c['id'] ?? ''));

                            $cliente = ClienteTaller::query()
                                ->where('empresa_id', $empresaId)
                                ->when($emailNorm !== '', fn ($q) => $q->whereRaw('LOWER(email) = ?', [$emailNorm]))
                                ->first();

                            if (! $cliente && $codExt !== '') {
                                $cliente = ClienteTaller::query()
                                    ->where('empresa_id', $empresaId)
                                    ->where('codigo_externo', $codExt)
                                    ->first();
                            }

                            $equiposArr = is_array($c['equipos'] ?? null) ? $c['equipos'] : [];
                            $passwordHash = (string) ($c['password'] ?? '');
                            if ($passwordHash === '' || ! str_starts_with($passwordHash, '$2y$')) {
                                $passwordHash = Hash::make(Str::random(16));
                            }

                            if (! $cliente && $emailNorm !== '') {
                                $cliente = ClienteTaller::query()->create([
                                    'empresa_id' => $empresaId,
                                    'codigo_externo' => $codExt !== '' ? $codExt : ('cli_' . Str::lower(Str::random(10))),
                                    'nombre' => trim((string) ($c['nombre'] ?? 'Cliente')),
                                    'email' => $emailNorm,
                                    'telefono' => trim((string) ($c['telefono'] ?? '')),
                                    'password' => $passwordHash,
                                    'equipos_json' => $equiposArr,
                                    'activo' => true,
                                    'creado_en_origen' => (string) ($c['creado_en'] ?? now()->format('Y-m-d H:i')),
                                ]);
                            } elseif ($cliente) {
                                $cliente->update([
                                    'codigo_externo' => $cliente->codigo_externo ?: ($codExt !== '' ? $codExt : null),
                                    'equipos_json' => ! empty($equiposArr) ? $equiposArr : ($cliente->equipos_json ?? []),
                                ]);
                            }

                            if ($cliente) {
                                if ($codExt !== '') {
                                    $mapaClientes[$codExt] = (int) $cliente->id;
                                }
                                if ($emailNorm !== '') {
                                    $mapaClientes[$emailNorm] = (int) $cliente->id;
                                }

                                foreach ($equiposArr as $eq) {
                                    if (! is_array($eq)) {
                                        continue;
                                    }
                                    $eqCod = trim((string) ($eq['id'] ?? ''));
                                    $serie = trim((string) ($eq['serie'] ?? $eq['numero_serie'] ?? ''));
                                    $tipo = trim((string) ($eq['tipo_equipo'] ?? $eq['tipo'] ?? 'Equipo'));
                                    $marca = trim((string) ($eq['marca'] ?? 'Genérica'));
                                    $modelo = trim((string) ($eq['modelo'] ?? 'Estándar'));

                                    if ($tipo === '' && $marca === '' && $modelo === '' && ! empty($eq['nombre'])) {
                                        $partesNom = preg_split('/\s+/', trim((string) $eq['nombre'])) ?: [];
                                        $tipo = $partesNom[0] ?? 'Equipo';
                                        $marca = $partesNom[1] ?? 'Genérica';
                                        $modelo = implode(' ', array_slice($partesNom, 2)) ?: 'Estándar';
                                    }

                                    $yaExisteEq = EquipoClienteTaller::query()
                                        ->where('empresa_id', $empresaId)
                                        ->where('cliente_id', (int) $cliente->id)
                                        ->when($eqCod !== '', fn ($q) => $q->orWhere('codigo_externo', $eqCod))
                                        ->when($serie !== '', fn ($q) => $q->orWhere('numero_serie', $serie))
                                        ->exists();

                                    if (! $yaExisteEq) {
                                        EquipoClienteTaller::query()->create([
                                            'empresa_id' => $empresaId,
                                            'cliente_id' => (int) $cliente->id,
                                            'codigo_externo' => $eqCod !== '' ? $eqCod : ('eq_' . Str::lower(Str::random(8))),
                                            'tipo_equipo' => $tipo !== '' ? $tipo : 'Equipo',
                                            'marca' => $marca !== '' ? $marca : 'Genérica',
                                            'modelo' => $modelo !== '' ? $modelo : 'Estándar',
                                            'numero_serie' => $serie !== '' ? $serie : null,
                                        ]);
                                    }
                                }
                            }
                        }
                    }
                }

                $rutaOrd = "{$dir}/empresa_{$empresaId}_ordenes.json";
                if (file_exists($rutaOrd)) {
                    $decodedOrd = json_decode((string) file_get_contents($rutaOrd), true);
                    $listaOrd = isset($decodedOrd['ordenes']) && is_array($decodedOrd['ordenes'])
                        ? $decodedOrd['ordenes']
                        : (is_array($decodedOrd) && array_is_list($decodedOrd) ? $decodedOrd : []);

                    $columnasValidas = array_flip($schema->getColumnListing($tablaOrdenes));

                    foreach ($listaOrd as $ord) {
                        if (! is_array($ord)) {
                            continue;
                        }
                        $folio = trim((string) ($ord['folio'] ?? ''));
                        if ($folio === '') {
                            continue;
                        }

                        $yaExisteOrd = $conn->table($tablaOrdenes)
                            ->where('folio', $folio)
                            ->when($schema->hasColumn($tablaOrdenes, 'empresa_id'), fn ($q) => $q->where('empresa_id', $empresaId))
                            ->exists();

                        if ($yaExisteOrd) {
                            continue;
                        }

                        $cliIdRaw = (string) ($ord['cliente_id'] ?? '');
                        $cliCorreoNorm = mb_strtolower(trim((string) ($ord['cliente_correo'] ?? $ord['email'] ?? '')));
                        $clienteIdResuelto = $mapaClientes[$cliIdRaw] ?? ($mapaClientes[$cliCorreoNorm] ?? null);

                        if (! $clienteIdResuelto && is_numeric($cliIdRaw)) {
                            $clienteIdResuelto = (int) $cliIdRaw;
                        }

                        $serieOrd = trim((string) ($ord['serie'] ?? $ord['numero_serie'] ?? ''));
                        $equipoClienteId = null;
                        if ($clienteIdResuelto) {
                            $eqMatch = EquipoClienteTaller::query()
                                ->where('empresa_id', $empresaId)
                                ->where('cliente_id', $clienteIdResuelto)
                                ->when($serieOrd !== '', fn ($q) => $q->where('numero_serie', $serieOrd))
                                ->first();
                            $equipoClienteId = $eqMatch?->id;
                        }

                        $filaInsert = array_intersect_key([
                            'empresa_id' => $empresaId,
                            'folio' => $folio,
                            'cliente_id' => $clienteIdResuelto,
                            'cliente_nombre' => (string) ($ord['cliente_nombre'] ?? $ord['cliente'] ?? 'Cliente'),
                            'cliente_correo' => $cliCorreoNorm !== '' ? $cliCorreoNorm : null,
                            'equipo_cliente_id' => $equipoClienteId,
                            'equipo_id' => $equipoClienteId,
                            'equipo' => (string) ($ord['equipo'] ?? $ord['equipo_tipo'] ?? 'Equipo'),
                            'tipo_equipo' => (string) ($ord['tipo_equipo'] ?? ''),
                            'serie' => $serieOrd,
                            'servicio' => (string) ($ord['servicio'] ?? ''),
                            'falla' => (string) ($ord['falla'] ?? $ord['falla_reportada'] ?? ''),
                            'estado' => (string) ($ord['estado'] ?? 'Recepción'),
                            'asignado_a_id' => isset($ord['asignado_a_id']) && $ord['asignado_a_id'] !== '' ? (int) $ord['asignado_a_id'] : null,
                            'asignado_a_nombre' => $ord['asignado_a_nombre'] ?? null,
                            'asignado_a_rol' => $ord['asignado_a_rol'] ?? null,
                            'diagnostico' => (string) ($ord['diagnostico'] ?? ''),
                            'costo_estimado' => isset($ord['costo_estimado']) && $ord['costo_estimado'] !== '' ? $ord['costo_estimado'] : null,
                            'costo_final' => isset($ord['costo_final']) && $ord['costo_final'] !== '' ? $ord['costo_final'] : null,
                            'fecha_entrega' => $ord['fecha_entrega'] ?? null,
                            'estado_revision_cotizacion' => (string) ($ord['estado_revision_cotizacion'] ?? 'Sin solicitar'),
                            'observacion_revision_cotizacion' => (string) ($ord['observacion_revision_cotizacion'] ?? ''),
                            'autorizacion' => (string) ($ord['autorizacion'] ?? 'Pendiente'),
                            'fecha_autorizacion' => $ord['fecha_autorizacion'] ?? null,
                            'cotizacion_resumen' => (string) ($ord['cotizacion_resumen'] ?? ''),
                            'servicios_sugeridos' => json_encode($ord['servicios_sugeridos'] ?? [], JSON_UNESCAPED_UNICODE),
                            'motivos_servicios_sugeridos' => json_encode($ord['motivos_servicios_sugeridos'] ?? [], JSON_UNESCAPED_UNICODE),
                            'cotizacion_items' => json_encode($ord['cotizacion_items'] ?? [], JSON_UNESCAPED_UNICODE),
                            'articulos_sugeridos' => json_encode($ord['articulos_sugeridos'] ?? [], JSON_UNESCAPED_UNICODE),
                            'cotizacion_opciones_inventario' => json_encode($ord['cotizacion_opciones_inventario'] ?? [], JSON_UNESCAPED_UNICODE),
                            'partes_consumidas' => json_encode($ord['partes_consumidas'] ?? [], JSON_UNESCAPED_UNICODE),
                            'bitacora_orden' => json_encode($ord['bitacora_orden'] ?? [], JSON_UNESCAPED_UNICODE),
                            'bitacora_equipo' => json_encode($ord['bitacora_equipo'] ?? [], JSON_UNESCAPED_UNICODE),
                            'historial' => json_encode($ord['historial'] ?? [], JSON_UNESCAPED_UNICODE),
                            'actualizado_en' => (string) ($ord['actualizado_en'] ?? $ord['creado_en'] ?? now()->format('Y-m-d H:i')),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ], $columnasValidas);

                        $conn->table($tablaOrdenes)->insert($filaInsert);
                    }
                }
            });

            $this->info("Empresa {$empresaId} importada a base de datos correctamente.");
        }

        return self::SUCCESS;
    }
}

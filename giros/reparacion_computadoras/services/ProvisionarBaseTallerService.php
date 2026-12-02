<?php

/**
 * ============================================================================
 * Servicio de Aprovisionamiento de Base de Datos del Taller
 * (ProvisionarBaseTallerService) — ERP Multitenant
 * ============================================================================
 * Crea y prepara de forma aislada la base de datos MySQL de cada empresa en el
 * giro de reparación de computadoras:
 * - Generación normalizada, acotada y validada de nombres de base de datos
 *   (`generarNombreBaseDatos`).
 * - Creación del esquema en MySQL si no existe, ejecución ordenada de las
 *   migraciones del módulo, inicialización de estructura base mediante
 *   `GestionAlmacenesTallerService` y restauración segura del contexto de
 *   conexión (`aprovisionarEmpresa`).
 */

namespace Giros\ReparacionComputadoras\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class ProvisionarBaseTallerService
{
    // ------------------------------------------------------------------------
    // Prefijo estándar para bases de datos de empresas del giro
    // ------------------------------------------------------------------------

    private const PREFIJO_BASE = 'taller_pc_';

    // ------------------------------------------------------------------------
    // Generación y validación de nombres de base de datos
    // ------------------------------------------------------------------------

    /**
     * Genera un nombre de base de datos seguro y único para una empresa
     * en MySQL (sin colisiones entre empresas del mismo giro).
     */
    public function generarNombreBaseDatos(string $nombreEmpresa, int|string|null $identificadorUnico = null): string
    {
        // Normalizar nombre de empresa a slug alfanumérico en minúsculas
        $slug = Str::of(Str::ascii($nombreEmpresa))
            ->lower()
            ->replaceMatches('/[^a-z0-9]+/', '_')
            ->trim('_')
            ->limit(36, '')
            ->toString();

        if ($slug === '') {
            $slug = 'empresa';
        }

        // Construir sufijo determinístico a partir del identificador o aleatorio si falta
        $sufijo = '';
        if ($identificadorUnico !== null && trim((string) $identificadorUnico) !== '') {
            $sufijoClean = Str::of(Str::ascii((string) $identificadorUnico))
                ->lower()
                ->replaceMatches('/[^a-z0-9]+/', '_')
                ->trim('_')
                ->limit(12, '')
                ->toString();

            if ($sufijoClean !== '') {
                $sufijo = '_' . $sufijoClean;
            }
        } else {
            $sufijo = '_' . Str::lower(Str::random(6));
        }

        $candidato = self::PREFIJO_BASE . $slug . $sufijo;
        $candidato = substr($candidato, 0, 60);

        if (! preg_match('/^[a-z0-9_]+$/', $candidato)) {
            throw new InvalidArgumentException('No se pudo generar un nombre de base de datos MySQL válido.');
        }

        return $candidato;
    }

    // ------------------------------------------------------------------------
    // Creación de esquema, migraciones e inicialización de sucursal base
    // ------------------------------------------------------------------------

    /**
     * Crea la base de datos en MySQL si no existe y ejecuta las migraciones
     * del giro de reparación de computadoras sobre ella.
     *
     * @return array{database: string, created: bool, migrated: bool}
     */
    public function aprovisionarEmpresa(string $nombreEmpresa, int|string|null $identificadorUnico = null): array
    {
        $nombreBase = $this->generarNombreBaseDatos($nombreEmpresa, $identificadorUnico);

        // Abrir conexión administrativa sin base seleccionada para consultar y crear el esquema
        $mysqlCfg = config('database.connections.mysql', []);
        $adminCfg = $mysqlCfg;
        $adminCfg['database'] = null;
        config(['database.connections.taller_mysql_admin' => $adminCfg]);
        DB::purge('taller_mysql_admin');

        $existe = DB::connection('taller_mysql_admin')
            ->select('SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = ? LIMIT 1', [$nombreBase]);

        $creada = false;
        if (empty($existe)) {
            $charset = is_string($mysqlCfg['charset'] ?? null) && $mysqlCfg['charset'] !== '' ? $mysqlCfg['charset'] : 'utf8mb4';
            $collation = is_string($mysqlCfg['collation'] ?? null) && $mysqlCfg['collation'] !== '' ? $mysqlCfg['collation'] : 'utf8mb4_unicode_ci';

            DB::connection('taller_mysql_admin')->statement(
                "CREATE DATABASE IF NOT EXISTS `{$nombreBase}` CHARACTER SET {$charset} COLLATE {$collation}"
            );
            $creada = true;
        }

        $anterior = ContextoPropietarioTaller::resolverNombreBaseDatos();

        try {
            // Cambiar al contexto de la nueva base para ejecutar migraciones y sembrar estructura base
            ContextoPropietarioTaller::establecerBaseDatos($nombreBase);

            $migracionesDir = dirname(__DIR__) . '/migrations';
            $archivos = glob($migracionesDir . '/*.php') ?: [];
            sort($archivos);

            foreach ($archivos as $archivo) {
                $migracion = require $archivo;
                if (is_object($migracion) && method_exists($migracion, 'up')) {
                    $migracion->up();
                } elseif (is_array($migracion) && isset($migracion['up']) && is_callable($migracion['up'])) {
                    $migracion['up']();
                }
            }

            // Asegurar estructura base de sucursal matriz y almacén de traspaso en la nueva BD
            $almacenesService = new GestionAlmacenesTallerService();
            $almacenesService->asegurarEstructuraBase('Sucursal Matriz', 'SUC-MATRIZ');

            return [
                'database' => $nombreBase,
                'created' => $creada,
                'migrated' => true,
            ];
        } catch (\Throwable $e) {
            throw new RuntimeException("Error aprovisionando la base de datos {$nombreBase}: {$e->getMessage()}", 0, $e);
        } finally {
            // Restaurar el contexto previo antes de salir, ocurra error o no
            ContextoPropietarioTaller::establecerBaseDatos($anterior === 'erp_reparacion_computadoras' ? null : $anterior);
        }
    }
}

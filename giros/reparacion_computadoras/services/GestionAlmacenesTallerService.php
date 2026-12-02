<?php

/**
 * ============================================================================
 * Servicio de Gestión de Sucursales, Almacenes y Usuarios del Taller
 * (GestionAlmacenesTallerService) — ERP Multitenant
 * ============================================================================
 * Administra la estructura base de sucursales, almacenes físicos/de tránsito
 * y usuarios operativos por sucursal en el giro de reparación de computadoras:
 * - Constante `ROLES_SUCURSAL` para aprovisionamiento de personal operativo.
 * - Inicialización de sucursal matriz, almacén principal, almacén de
 *   tránsito y asignación de sucursal a usuarios huérfanos
 *   (`asegurarEstructuraBase`).
 * - Alta transaccional de sucursales con almacén y cuentas base
 *   (`crearSucursalConAlmacen` y `crearUsuariosBaseSucursal`).
 * - Resolución de dominio de correo (`resolverDominioBase`) y garantía de
 *   existencia de almacenes por sucursal o en tránsito
 *   (`asegurarAlmacenDeSucursal` y `asegurarAlmacenTransito`).
 */

namespace Giros\ReparacionComputadoras\Services;

use Giros\ReparacionComputadoras\Models\AlmacenTaller;
use Giros\ReparacionComputadoras\Models\SucursalTaller;
use Giros\ReparacionComputadoras\Models\UsuarioTaller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class GestionAlmacenesTallerService
{
    // ------------------------------------------------------------------------
    // Catálogo de roles operativos creados automáticamente por sucursal
    // ------------------------------------------------------------------------

    public const ROLES_SUCURSAL = [
        'gerente' => 'Gerente',
        'subgerente' => 'Subgerente',
        'tecnico' => 'Técnico',
        'mostrador' => 'Mostrador',
    ];

    // ------------------------------------------------------------------------
    // Inicialización de estructura base y creación de sucursales
    // ------------------------------------------------------------------------

    /**
     * Garantiza la existencia de la sucursal matriz, su almacén principal, el
     * almacén virtual de tránsito y la vinculación de usuarios sin sucursal.
     */
    public function asegurarEstructuraBase(string $nombreMatriz = 'Sucursal Matriz', string $codigoMatriz = 'SUC-MATRIZ'): array
    {
        ContextoPropietarioTaller::conexion();

        return DB::connection('taller_rep_db')->transaction(function () use ($nombreMatriz, $codigoMatriz): array {
            // Localizar sucursal matriz o la primera sucursal registrada para promoverla
            /** @var SucursalTaller|null $matriz */
            $matriz = SucursalTaller::query()
                ->where('es_matriz', true)
                ->lockForUpdate()
                ->first();

            if ($matriz === null) {
                $matriz = SucursalTaller::query()
                    ->orderBy('id', 'asc')
                    ->lockForUpdate()
                    ->first();
            }

            if ($matriz === null) {
                $codigoLimpio = strtoupper(trim($codigoMatriz)) ?: 'SUC-MATRIZ';
                if (SucursalTaller::query()->where('codigo', $codigoLimpio)->exists()) {
                    $codigoLimpio .= '-' . strtoupper(Str::random(4));
                }

                $matriz = SucursalTaller::query()->create([
                    'empresa_id' => 1,
                    'codigo' => $codigoLimpio,
                    'nombre' => trim($nombreMatriz) !== '' ? trim($nombreMatriz) : 'Sucursal Matriz',
                    'es_matriz' => true,
                    'activa' => true,
                ]);
            } elseif (! $matriz->es_matriz) {
                $matriz->update(['es_matriz' => true]);
            }

            // Asegurar almacenes base y asignar la matriz a usuarios sin sucursal
            $almacenMatriz = $this->asegurarAlmacenDeSucursal($matriz, AlmacenTaller::TIPO_PRINCIPAL);
            $almacenTransito = $this->asegurarAlmacenTransito();

            UsuarioTaller::query()
                ->whereNull('sucursal_id')
                ->update(['sucursal_id' => (int) $matriz->id]);

            return [
                'matriz' => $matriz->fresh(),
                'almacen_matriz' => $almacenMatriz->fresh(),
                'almacen_transito' => $almacenTransito->fresh(),
            ];
        }, 3);
    }

    /**
     * Crea una sucursal, su almacén y automáticamente los usuarios con roles:
     * gerente, subgerente, tecnico y mostrador vinculados a esa sucursal.
     *
     * @param  array{codigo?: mixed, nombre?: mixed, es_matriz?: mixed, empresa_id?: mixed}  $datos
     * @return array{sucursal: SucursalTaller, almacen: AlmacenTaller, usuarios_creados: list<array{rol: string, name: string, email: string, password_temporal: string}>}
     */
    public function crearSucursalConAlmacen(array $datos): array
    {
        ContextoPropietarioTaller::conexion();

        // Validar nombre, código, marca de matriz y empresa
        $nombre = is_string($datos['nombre'] ?? null) ? trim((string) $datos['nombre']) : '';
        if ($nombre === '' || mb_strlen($nombre) > 150) {
            throw ValidationException::withMessages([
                'nombre' => 'Debes indicar un nombre válido para la sucursal (máximo 150 caracteres).',
            ]);
        }

        $codigoRaw = is_string($datos['codigo'] ?? null) ? strtoupper(trim((string) $datos['codigo'])) : '';
        if ($codigoRaw === '') {
            $slug = strtoupper(preg_replace('/[^A-Za-z0-9]+/', '-', Str::ascii($nombre)) ?? 'SUC');
            $slug = trim($slug, '-');
            $codigoRaw = 'SUC-' . ($slug !== '' ? substr($slug, 0, 24) : strtoupper(Str::random(5)));
        }

        if (mb_strlen($codigoRaw) > 40) {
            throw ValidationException::withMessages([
                'codigo' => 'El código de sucursal no puede exceder los 40 caracteres.',
            ]);
        }

        $esMatriz = filter_var($datos['es_matriz'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $empresaId = filter_var($datos['empresa_id'] ?? null, FILTER_VALIDATE_INT);
        $empresaIdLimpio = ($empresaId !== false && (int) $empresaId > 0) ? (int) $empresaId : 1;

        return DB::connection('taller_rep_db')->transaction(function () use ($nombre, $codigoRaw, $esMatriz, $empresaIdLimpio): array {
            if (SucursalTaller::query()->where('codigo', $codigoRaw)->lockForUpdate()->exists()) {
                throw ValidationException::withMessages([
                    'codigo' => "Ya existe una sucursal con el código {$codigoRaw}.",
                ]);
            }

            // Si la nueva sucursal será matriz, desmarcar matrices anteriores
            if ($esMatriz) {
                SucursalTaller::query()->where('es_matriz', true)->update(['es_matriz' => false]);
            }

            /** @var SucursalTaller $sucursal */
            $sucursal = SucursalTaller::query()->create([
                'empresa_id' => $empresaIdLimpio,
                'codigo' => $codigoRaw,
                'nombre' => $nombre,
                'es_matriz' => $esMatriz,
                'activa' => true,
            ]);

            $tipoAlmacen = $esMatriz ? AlmacenTaller::TIPO_PRINCIPAL : AlmacenTaller::TIPO_SECUNDARIO;
            $almacen = $this->asegurarAlmacenDeSucursal($sucursal, $tipoAlmacen);
            $this->asegurarAlmacenTransito();

            $usuariosCreados = $this->crearUsuariosBaseSucursal($sucursal, $empresaIdLimpio);

            return [
                'sucursal' => $sucursal->fresh(),
                'almacen' => $almacen->fresh(),
                'usuarios_creados' => $usuariosCreados,
            ];
        }, 3);
    }

    // ------------------------------------------------------------------------
    // Aprovisionamiento de usuarios y resolución de dominio
    // ------------------------------------------------------------------------

    /**
     * Genera las cuentas de usuario iniciales para cada rol de sucursal con
     * contraseña temporal y cambio obligatorio en el primer acceso.
     *
     * @return list<array{rol: string, name: string, email: string, password_temporal: string}>
     */
    public function crearUsuariosBaseSucursal(SucursalTaller $sucursal, int $empresaId = 1): array
    {
        $dominio = $this->resolverDominioBase($empresaId);
        $sucId = (int) $sucursal->id;
        $passwordTemporal = 'Taller2026!';
        $ahora = now();

        $creados = [];
        foreach (self::ROLES_SUCURSAL as $rol => $etiquetaRol) {
            // Garantizar correo único aun si ya existen cuentas previas con el mismo patrón
            $emailBase = "{$rol}.suc{$sucId}@{$dominio}";
            $email = $emailBase;
            $contador = 1;
            while (UsuarioTaller::query()->where('email', $email)->exists()) {
                $email = "{$rol}.suc{$sucId}.{$contador}@{$dominio}";
                $contador++;
            }

            $nombreUsuario = "{$etiquetaRol} — {$sucursal->nombre}";

            UsuarioTaller::query()->create([
                'empresa_id' => $empresaId,
                'name' => $nombreUsuario,
                'email' => $email,
                'password' => Hash::make($passwordTemporal),
                'rol_empresa' => $rol,
                'sucursal_id' => $sucId,
                'debe_cambiar_password' => true,
                'password_temporal_generada_at' => $ahora,
                'activo' => true,
            ]);

            $creados[] = [
                'rol' => $rol,
                'name' => $nombreUsuario,
                'email' => $email,
                'password_temporal' => $passwordTemporal,
            ];
        }

        return $creados;
    }

    /**
     * Obtiene el dominio base a partir del correo del propietario de la empresa,
     * utilizando `canodevops.local` como valor por defecto.
     */
    public function resolverDominioBase(int $empresaId = 1): string
    {
        $prop = UsuarioTaller::query()
            ->where('empresa_id', $empresaId)
            ->where('rol_empresa', 'propietario')
            ->whereNotNull('email')
            ->first();

        if ($prop && str_contains((string) $prop->email, '@')) {
            $partes = explode('@', (string) $prop->email, 2);
            $dom = strtolower(trim($partes[1] ?? ''));
            if ($dom !== '') {
                return $dom;
            }
        }

        return 'canodevops.local';
    }

    // ------------------------------------------------------------------------
    // Garantía de almacenes físicos y de tránsito
    // ------------------------------------------------------------------------

    /**
     * Recupera o crea el almacén físico no virtual asociado a una sucursal.
     */
    public function asegurarAlmacenDeSucursal(SucursalTaller $sucursal, string $tipo = AlmacenTaller::TIPO_SECUNDARIO): AlmacenTaller
    {
        /** @var AlmacenTaller|null $existente */
        $existente = AlmacenTaller::query()
            ->where('sucursal_id', $sucursal->id)
            ->where('es_virtual', false)
            ->lockForUpdate()
            ->first();

        if ($existente !== null) {
            return $existente;
        }

        $prefijo = $sucursal->es_matriz ? 'ALM-MAT' : 'ALM-SUC';
        $codigoBase = strtoupper(preg_replace('/[^A-Za-z0-9]+/', '-', (string) $sucursal->codigo) ?? 'SUC');
        $codigo = substr($prefijo . '-' . $codigoBase, 0, 40);

        if (AlmacenTaller::query()->where('codigo', $codigo)->exists()) {
            $codigo = substr($codigo, 0, 34) . '-' . strtoupper(Str::random(4));
        }

        $nombreAlmacen = $sucursal->es_matriz
            ? 'Almacén Matriz - ' . $sucursal->nombre
            : 'Almacén ' . $sucursal->nombre;

        /** @var AlmacenTaller $almacen */
        $almacen = AlmacenTaller::query()->create([
            'empresa_id' => 1,
            'sucursal_id' => $sucursal->id,
            'codigo' => $codigo,
            'nombre' => mb_substr($nombreAlmacen, 0, 150),
            'tipo' => $sucursal->es_matriz ? AlmacenTaller::TIPO_PRINCIPAL : $tipo,
            'es_virtual' => false,
            'permite_existencias' => true,
            'activo' => true,
        ]);

        return $almacen;
    }

    /**
     * Recupera o crea el almacén virtual de traspaso/tránsito compartido para
     * movimientos inter-almacén.
     */
    public function asegurarAlmacenTransito(): AlmacenTaller
    {
        /** @var AlmacenTaller|null $transito */
        $transito = AlmacenTaller::query()
            ->where('tipo', AlmacenTaller::TIPO_TRANSITO)
            ->where('es_virtual', true)
            ->lockForUpdate()
            ->first();

        if ($transito !== null) {
            return $transito;
        }

        $codigo = 'ALM-TRASPASO';
        if (AlmacenTaller::query()->where('codigo', $codigo)->exists()) {
            $codigo .= '-' . strtoupper(Str::random(4));
        }

        /** @var AlmacenTaller $creado */
        $creado = AlmacenTaller::query()->create([
            'empresa_id' => 1,
            'sucursal_id' => null,
            'codigo' => $codigo,
            'nombre' => 'Almacén de Traspaso / Tránsito',
            'tipo' => AlmacenTaller::TIPO_TRANSITO,
            'es_virtual' => true,
            'permite_existencias' => true,
            'activo' => true,
        ]);

        return $creado;
    }
}

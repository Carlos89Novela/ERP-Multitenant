<?php

/**
 * ============================================================================
 * Controlador de Almacenes y Sucursales de Taller (AlmacenesTallerController)
 * ============================================================================
 * Gestiona operaciones y catálogos de sucursales y almacenes para el giro de
 * reparación de computadoras:
 * - Creación de sucursales con almacén asociado y usuarios base
 *   (restringida a propietarios mediante `ContextoPropietarioTaller`).
 * - Consulta de catálogos de sucursales y almacenes filtrados según el alcance
 *   del actor (propietario global vs. usuario restringido a sucursal).
 */

namespace Giros\ReparacionComputadoras\Controllers;

use Giros\ReparacionComputadoras\Models\AlmacenTaller;
use Giros\ReparacionComputadoras\Models\SucursalTaller;
use Giros\ReparacionComputadoras\Models\UsuarioTaller;
use Giros\ReparacionComputadoras\Services\ContextoPropietarioTaller;
use Giros\ReparacionComputadoras\Services\GestionAlmacenesTallerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AlmacenesTallerController
{
    // ------------------------------------------------------------------------
    // Alta de sucursales con almacén y usuarios base
    // ------------------------------------------------------------------------

    /**
     * Valida los datos de entrada, exige contexto de propietario y crea una
     * nueva sucursal junto con su almacén y cuentas base, devolviendo un
     * resumen de credenciales temporales generadas.
     */
    public function storeSucursal(Request $request, GestionAlmacenesTallerService $servicio): RedirectResponse
    {
        /** @var UsuarioTaller|null $usuario */
        $usuario = $request->attributes->get('usuario_taller');
        ContextoPropietarioTaller::validarPropietario($usuario);

        $validado = $request->validate([
            'codigo' => ['nullable', 'string', 'max:40'],
            'nombre' => ['required', 'string', 'max:150'],
            'es_matriz' => ['nullable', 'boolean'],
        ]);

        // Resolver empresa vinculada o valor por defecto (1)
        $validado['empresa_id'] = (int) ($usuario?->empresa_id ?? 1);
        $resultado = $servicio->crearSucursalConAlmacen($validado);

        // Construir resumen legible de los usuarios base creados
        $resumenUsuarios = collect($resultado['usuarios_creados'] ?? [])
            ->map(fn ($u) => "{$u['rol']}: {$u['email']} (clave: {$u['password_temporal']})")
            ->implode(' | ');

        return back()
            ->with('success', "Sucursal {$resultado['sucursal']->nombre} creada con su almacén {$resultado['almacen']->nombre} y usuarios base ({$resumenUsuarios}).")
            ->with('usuarios_sucursal_creados', $resultado['usuarios_creados'] ?? []);
    }

    // ------------------------------------------------------------------------
    // Resolución de catálogos para vistas según alcance del actor
    // ------------------------------------------------------------------------

    /**
     * Garantiza la existencia del almacén en tránsito y devuelve las
     * colecciones de sucursales y almacenes filtradas según si el actor tiene
     * alcance global o está asignado a una sucursal específica.
     *
     * @return array{sucursales: \Illuminate\Database\Eloquent\Collection, almacenes: \Illuminate\Database\Eloquent\Collection}
     */
    public function catalogosParaVista(GestionAlmacenesTallerService $servicio, ?UsuarioTaller $actor = null): array
    {
        $servicio->asegurarAlmacenTransito();

        $esGlobal = $actor === null || $actor->esPropietarioGlobal();
        $sucursalId = $actor?->sucursalAsignadaId();

        $sucursalesQuery = SucursalTaller::query()->with('almacenes')->orderByDesc('es_matriz')->orderBy('id');
        $almacenesQuery = AlmacenTaller::query()->with('sucursal')->orderBy('es_virtual')->orderBy('id');

        // Restringir sucursales y almacenes cuando el usuario no tiene alcance global
        if (! $esGlobal) {
            if ($sucursalId !== null) {
                $sucursalesQuery->where('id', $sucursalId);
                $almacenesQuery->where(function ($q) use ($sucursalId): void {
                    $q->where('sucursal_id', $sucursalId)
                        ->orWhere('es_virtual', true);
                });
            } else {
                // Sin sucursal asignada: sin sucursales visibles y solo almacenes virtuales
                $sucursalesQuery->whereRaw('1 = 0');
                $almacenesQuery->where('es_virtual', true);
            }
        }

        return [
            'sucursales' => $sucursalesQuery->get(),
            'almacenes' => $almacenesQuery->get(),
        ];
    }
}

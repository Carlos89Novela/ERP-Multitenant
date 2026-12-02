<?php

/**
 * ============================================================================
 * Controlador del Giro de Ferretería (FerreteriaController) — ERP Multitenant
 * ============================================================================
 * Administra el módulo operativo específico para empresas del giro de
 * ferretería sobre la conexión `giro_ferreteria`:
 * - Resolución y validación de empresa activa, licencia vigente y giro.
 * - Resolución de configuración visual (`TemplateConfiguracion`).
 * - Listado y registro de artículos (`productos_ferreteria`).
 * - Alta y alternancia de estado de promociones (`promociones_descuentos_ferreteria`).
 */

namespace Giros\Ferreteria\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Empresa;
use App\Models\TemplateConfiguracion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FerreteriaController extends Controller
{
    // ------------------------------------------------------------------------
    // Resolución de contexto empresarial y configuración visual
    // ------------------------------------------------------------------------

    /**
     * Obtiene la empresa del usuario autenticado y valida que esté activa,
     * que su licencia no esté suspendida por morosidad y que pertenezca al
     * giro `ferreteria`.
     */
    private function resolverEmpresaActiva(Request $request): Empresa
    {
        $user = $request->user();
        $empresa = Empresa::query()->findOrFail((int) $user->empresa_id);

        if (! $empresa->activa) {
            abort(403, 'Esta empresa se encuentra suspendida.');
        }

        if ($empresa->evaluarEstadoLicenciaEfectivo() === 'suspendida_morosidad') {
            abort(403, 'La licencia de la empresa superó el periodo de tolerancia tras el vencimiento.');
        }

        if ($empresa->giro_comercial !== 'ferreteria') {
            abort(403, 'Este módulo pertenece exclusivamente al giro de Ferretería.');
        }

        return $empresa;
    }

    /**
     * Resuelve la plantilla visual activa de la empresa, recurriendo a la
     * configuración global de plataforma o a los valores por defecto si no
     * existe un registro específico.
     */
    private function resolverTemplate(Empresa $empresa): TemplateConfiguracion
    {
        return TemplateConfiguracion::query()
            ->where('empresa_id', $empresa->id)
            ->where('activo', true)
            ->orderByDesc('id')
            ->first()
            ?? TemplateConfiguracion::query()
                ->where('ambito', 'plataforma')
                ->whereNull('empresa_id')
                ->orderByDesc('id')
                ->first()
            ?? new TemplateConfiguracion(TemplateConfiguracion::defaultsPlataforma());
    }

    // ------------------------------------------------------------------------
    // Vista principal y gestión de artículos de ferretería
    // ------------------------------------------------------------------------

    /**
     * Muestra el tablero principal del giro de ferretería con los últimos 100
     * artículos registrados y las promociones de la empresa.
     */
    public function index(Request $request): View
    {
        $empresa = $this->resolverEmpresaActiva($request);
        $template = $this->resolverTemplate($empresa);
        $conn = DB::connection('giro_ferreteria');

        // Consultar catálogo reciente de artículos de la empresa
        $productos = $conn->table('productos_ferreteria')
            ->where('empresa_id', $empresa->id)
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        // Consultar promociones y descuentos configurados para la empresa
        $promociones = $conn->table('promociones_descuentos_ferreteria')
            ->where('empresa_id', $empresa->id)
            ->orderByDesc('id')
            ->get();

        return view('giros.ferreteria.index', [
            'empresa' => $empresa,
            'template' => $template,
            'productos' => $productos,
            'promociones' => $promociones,
        ]);
    }

    /**
     * Valida y registra un nuevo artículo en `productos_ferreteria` para la
     * empresa activa.
     */
    public function storeProducto(Request $request): RedirectResponse
    {
        $empresa = $this->resolverEmpresaActiva($request);

        $data = $request->validate([
            'sku' => ['nullable', 'string', 'max:80'],
            'nombre' => ['required', 'string', 'max:160'],
            'unidad_venta' => ['required', 'string', 'max:30'],
            'costo_compra' => ['nullable', 'numeric', 'min:0'],
            'precio_venta' => ['required', 'numeric', 'min:0'],
            'existencia' => ['nullable', 'numeric', 'min:0'],
        ]);

        DB::connection('giro_ferreteria')->table('productos_ferreteria')->insert([
            'empresa_id' => $empresa->id,
            'sku' => $data['sku'] ? trim($data['sku']) : null,
            'nombre' => trim($data['nombre']),
            'unidad_venta' => trim($data['unidad_venta']),
            'costo_compra' => (float) ($data['costo_compra'] ?? 0),
            'precio_venta' => (float) $data['precio_venta'],
            'existencia' => (float) ($data['existencia'] ?? 0),
            'activo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('giro.ferreteria.index')->with('status', 'Artículo registrado en el catálogo de ferretería.');
    }

    // ------------------------------------------------------------------------
    // Gestión de promociones y descuentos
    // ------------------------------------------------------------------------

    /**
     * Valida y crea una nueva promoción o descuento en
     * `promociones_descuentos_ferreteria` para la empresa activa.
     */
    public function storePromocion(Request $request): RedirectResponse
    {
        $empresa = $this->resolverEmpresaActiva($request);

        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:140'],
            'proveedor_campana' => ['nullable', 'string', 'max:120'],
            'tipo_promocion' => ['required', 'in:porcentaje,volumen,precio_especial'],
            'valor_descuento' => ['nullable', 'numeric', 'min:0'],
        ]);

        DB::connection('giro_ferreteria')->table('promociones_descuentos_ferreteria')->insert([
            'empresa_id' => $empresa->id,
            'nombre' => trim($data['nombre']),
            'proveedor_campana' => $data['proveedor_campana'] ? trim($data['proveedor_campana']) : null,
            'tipo_promocion' => $data['tipo_promocion'],
            'valor_descuento' => (float) ($data['valor_descuento'] ?? 0),
            'activa' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('giro.ferreteria.index')->with('status', 'Promoción / descuento de ferretería registrada.');
    }

    /**
     * Alterna el estado (`activa`) de una promoción perteneciente a la empresa
     * activa.
     */
    public function togglePromocion(Request $request, int $promocionId): RedirectResponse
    {
        $empresa = $this->resolverEmpresaActiva($request);
        $conn = DB::connection('giro_ferreteria');

        // Verificar que la promoción exista y pertenezca a la empresa
        $promo = $conn->table('promociones_descuentos_ferreteria')
            ->where('id', $promocionId)
            ->where('empresa_id', $empresa->id)
            ->first();

        if (! $promo) {
            abort(404);
        }

        $conn->table('promociones_descuentos_ferreteria')
            ->where('id', $promocionId)
            ->update([
                'activa' => ! (bool) $promo->activa,
                'updated_at' => now(),
            ]);

        return redirect()->route('giro.ferreteria.index')->with('status', 'Estado de promoción actualizado.');
    }
}

<?php

/**
 * ============================================================================
 * Controlador del Portal de Empresa — ERP Multitenant
 * ============================================================================
 * Renderiza el portal principal de una empresa autenticada, validando que
 * la cuenta esté activa y que su licencia no se encuentre suspendida por
 * morosidad, además de resolver su plantilla visual y catálogos disponibles.
 */

namespace App\Http\Controllers\Empresa;

use App\Http\Controllers\Controller;
use App\Models\Empresa;
use App\Models\TemplateConfiguracion;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmpresaPortalController extends Controller
{
    // ------------------------------------------------------------------------
    // Vista principal del portal empresarial
    // ------------------------------------------------------------------------

    /**
     * Valida el estado operativo y de licencia de la empresa vinculada al
     * usuario autenticado, carga su plantilla activa y devuelve `empresa.portal`.
     */
    public function portal(Request $request): View
    {
        $user = $request->user();

        // Cargar la empresa con sus sucursales asociadas
        $empresa = Empresa::query()
            ->with('sucursales')
            ->findOrFail($user->empresa_id);

        // Bloquear acceso si la empresa fue desactivada administrativamente
        if (! $empresa->activa) {
            abort(403, 'Esta empresa se encuentra suspendida.');
        }

        // Evaluar vigencia y periodo de tolerancia de la licencia antes de mostrar el portal
        $estadoLicenciaEfectivo = $empresa->evaluarEstadoLicenciaEfectivo();
        if ($estadoLicenciaEfectivo === 'suspendida_morosidad') {
            abort(403, 'La licencia de la empresa superó el periodo de tolerancia tras el vencimiento. Contacta a CanoDevOps para renovar.');
        }

        // Resolver plantilla activa de la empresa; si no existe, usar plantilla global o defaults
        $template = TemplateConfiguracion::query()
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

        return view('empresa.portal', [
            'user' => $user,
            'empresa' => $empresa,
            'estadoLicenciaEfectivo' => $estadoLicenciaEfectivo,
            'template' => $template,
            'girosDisponibles' => Empresa::GIROS_DISPONIBLES,
            'paginasCatalogo' => Empresa::PAGINAS_CATALOGO,
        ]);
    }
}

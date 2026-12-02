<?php

/**
 * ============================================================================
 * Controlador de Vista Pública del Taller de Computadoras
 * (PublicaTallerController) — ERP Multitenant
 * ============================================================================
 * Renderiza la página pública del giro de reparación de computadoras para una
 * empresa activa (identificada por `slug` o la primera disponible):
 * - Registro del namespace de vistas `taller_computadoras` y carga de
 *   `AutogestionTallerController`.
 * - Resolución de empresa activa del giro, plantilla visual activa y
 *   configuración pública (`cargarConfiguracionPublica`).
 * - Consulta opcional de una orden de reparación por `folio` en la conexión
 *   `giro_reparacion_computadoras` y renderizado de la vista pública.
 */

namespace Giros\ReparacionComputadoras\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;

class PublicaTallerController extends Controller
{
    // ------------------------------------------------------------------------
    // Visualización pública del taller y consulta de orden por folio
    // ------------------------------------------------------------------------

    /**
     * Resuelve la empresa, configuración visual, plantilla y posible orden por
     * folio, y renderiza la vista pública del taller de computadoras.
     */
    public function show(Request $request, ?string $slug = null)
    {
        require_once __DIR__ . '/AutogestionTallerController.php';
        View::addNamespace('taller_computadoras', base_path('giros/reparacion_computadoras/views'));

        // Consultar empresa activa del giro (por slug si se indica o la primera por ID)
        $empresasQuery = DB::connection('mysql')
            ->table('empresas')
            ->where('giro_comercial', 'reparacion_computadoras')
            ->where('activa', true);

        $empresa = $slug
            ? (clone $empresasQuery)->where('slug', $slug)->first()
            : (clone $empresasQuery)->orderBy('id')->first();

        // Obtener plantilla visual activa y configuración pública asociada
        $template = $empresa
            ? DB::connection('mysql')
                ->table('template_configuraciones')
                ->where('empresa_id', $empresa->id)
                ->where('activo', true)
                ->orderByDesc('id')
                ->first()
            : null;

        $config = $empresa
            ? AutogestionTallerController::cargarConfiguracionPublica((int) $empresa->id)
            : AutogestionTallerController::cargarConfiguracionPublica(0);

        $connGiro = DB::connection('giro_reparacion_computadoras');
        $schemaGiro = Schema::connection('giro_reparacion_computadoras');

        // Buscar orden por folio si la empresa existe y la tabla está disponible
        $folioBuscado = trim((string) $request->query('folio', ''));
        $ordenConsultada = null;
        if ($empresa && $folioBuscado !== '' && $schemaGiro->hasTable('ordenes_reparacion')) {
            $ordenConsultada = $connGiro->table('ordenes_reparacion')
                ->where('empresa_id', $empresa->id)
                ->where('folio', $folioBuscado)
                ->first();
        }

        return view('taller_computadoras::publica', [
            'empresa' => $empresa,
            'template' => $template,
            'config' => $config,
            'folioBuscado' => $folioBuscado,
            'ordenConsultada' => $ordenConsultada,
        ]);
    }
}

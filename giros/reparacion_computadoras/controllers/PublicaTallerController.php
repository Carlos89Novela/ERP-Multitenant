<?php

namespace Giros\ReparacionComputadoras\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;

class PublicaTallerController extends Controller
{
    public function show(Request $request, ?string $slug = null)
    {
        require_once __DIR__ . '/AutogestionTallerController.php';
        View::addNamespace('taller_computadoras', base_path('giros/reparacion_computadoras/views'));

        $empresasActivasQuery = DB::connection('mysql')
            ->table('empresas')
            ->where('giro_comercial', 'reparacion_computadoras')
            ->where('activa', true);

        $empresasPublicas = (clone $empresasActivasQuery)
            ->orderBy('id')
            ->get(['id', 'nombre', 'slug', 'rfc']);

        $slugLimpio = $slug !== null ? trim($slug) : null;
        $slugNoEncontrado = false;
        $empresa = null;

        if ($slugLimpio !== null && $slugLimpio !== '') {
            $empresa = (clone $empresasActivasQuery)
                ->where('slug', $slugLimpio)
                ->first();

            if (! $empresa) {
                $slugNoEncontrado = true;
            }
        } else {
            $empresaSesionId = (int) (
                $request->session()->get('taller_empresa_id')
                ?? $request->session()->get('empresa_id')
                ?? optional($request->user())->empresa_id
                ?? 0
            );

            if ($empresaSesionId > 0) {
                $empresa = (clone $empresasActivasQuery)
                    ->where('id', $empresaSesionId)
                    ->first();
            }

            if (! $empresa) {
                $empresa = (clone $empresasActivasQuery)
                    ->orderBy('id')
                    ->first();
            }
        }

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
            'slugSolicitado' => $slugLimpio,
            'slugNoEncontrado' => $slugNoEncontrado,
            'empresasPublicas' => $empresasPublicas,
        ]);
    }
}
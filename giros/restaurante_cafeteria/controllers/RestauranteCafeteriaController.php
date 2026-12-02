<?php

/**
 * ============================================================================
 * Controlador Principal del Giro Restaurante / Cafetería
 * (RestauranteCafeteriaController) — ERP Multitenant
 * ============================================================================
 * Gestiona la operación y configuración visual del módulo de restaurante y
 * cafetería sobre la conexión dedicada `giro_restaurante_cafeteria`:
 * - Resolución y validación de empresa activa, vigencia de licencia y giro
 *   (`resolverEmpresaActiva`) y obtención de plantilla (`resolverTemplate`).
 * - Panel principal con mesas, recetas/platillos, comandas/KDS y promociones
 *   (`index`).
 * - Alta de mesas (`storeMesa`), alta y alternancia de estado de recetas
 *   (`storeReceta`, `toggleReceta`), apertura y actualización de comandas
 *   (`storeComanda`, `actualizarComanda`) y alta/alternancia de promociones
 *   (`storePromocion`, `togglePromocion`).
 */

namespace Giros\RestauranteCafeteria\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Empresa;
use App\Models\TemplateConfiguracion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RestauranteCafeteriaController extends Controller
{
    // ------------------------------------------------------------------------
    // Resolución de empresa activa y plantilla de configuración
    // ------------------------------------------------------------------------

    /**
     * Resuelve la empresa del usuario autenticado y verifica que esté activa,
     * no suspendida por morosidad y pertenezca al giro `restaurante_cafeteria`.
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

        if ($empresa->giro_comercial !== 'restaurante_cafeteria') {
            abort(403, 'Este módulo pertenece exclusivamente al giro de Restaurante / Cafetería.');
        }

        return $empresa;
    }

    /**
     * Obtiene la configuración de plantilla activa para la empresa o, en su
     * defecto, la plantilla de plataforma o los valores por defecto.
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
    // Vista principal del tablero operativo
    // ------------------------------------------------------------------------

    /**
     * Carga mesas, recetas, comandas recientes y promociones para renderizar la
     * vista principal del giro.
     */
    public function index(Request $request): View
    {
        $empresa = $this->resolverEmpresaActiva($request);
        $template = $this->resolverTemplate($empresa);
        $conn = DB::connection('giro_restaurante_cafeteria');

        // Consultar catálogos y registros operativos de la empresa activa
        $mesas = $conn->table('mesas_restaurante')
            ->where('empresa_id', $empresa->id)
            ->orderBy('id')
            ->get();

        $recetas = $conn->table('recetas_platillos')
            ->where('empresa_id', $empresa->id)
            ->orderByDesc('id')
            ->get();

        $comandas = $conn->table('comandas_restaurante')
            ->leftJoin('mesas_restaurante', 'mesas_restaurante.id', '=', 'comandas_restaurante.mesa_id')
            ->where('comandas_restaurante.empresa_id', $empresa->id)
            ->select([
                'comandas_restaurante.*',
                'mesas_restaurante.nombre_numero as mesa_nombre',
            ])
            ->orderByDesc('comandas_restaurante.id')
            ->limit(50)
            ->get();

        $promociones = $conn->table('promociones_combos_restaurante')
            ->where('empresa_id', $empresa->id)
            ->orderByDesc('id')
            ->get();

        return view('giros.restaurante_cafeteria.index', [
            'empresa' => $empresa,
            'template' => $template,
            'mesas' => $mesas,
            'recetas' => $recetas,
            'comandas' => $comandas,
            'promociones' => $promociones,
        ]);
    }

    // ------------------------------------------------------------------------
    // Gestión de mesas del salón
    // ------------------------------------------------------------------------

    /**
     * Registra una nueva mesa disponible y activa en el salón del restaurante.
     */
    public function storeMesa(Request $request): RedirectResponse
    {
        $empresa = $this->resolverEmpresaActiva($request);
        $data = $request->validate([
            'nombre_numero' => ['required', 'string', 'max:60'],
            'capacidad' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        DB::connection('giro_restaurante_cafeteria')->table('mesas_restaurante')->insert([
            'empresa_id' => $empresa->id,
            'nombre_numero' => trim($data['nombre_numero']),
            'capacidad' => (int) $data['capacidad'],
            'estado' => 'disponible',
            'activa' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('giro.restaurante.index')->with('status', 'Mesa registrada.');
    }

    // ------------------------------------------------------------------------
    // Gestión de recetas y platillos
    // ------------------------------------------------------------------------

    /**
     * Registra una nueva receta o platillo con costos, precio de venta e imagen
     * opcional almacenada en el disco público de la empresa.
     */
    public function storeReceta(Request $request): RedirectResponse
    {
        $empresa = $this->resolverEmpresaActiva($request);
        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:140'],
            'categoria' => ['nullable', 'string', 'max:80'],
            'ingredientes_instrucciones' => ['nullable', 'string', 'max:3000'],
            'costo_insumos' => ['nullable', 'numeric', 'min:0'],
            'precio_venta' => ['required', 'numeric', 'min:0'],
            'imagen_receta' => ['nullable', 'image', 'max:4096'],
        ]);

        DB::connection('giro_restaurante_cafeteria')->table('recetas_platillos')->insert([
            'empresa_id' => $empresa->id,
            'nombre' => trim($data['nombre']),
            'categoria' => $data['categoria'] ? trim($data['categoria']) : null,
            'ingredientes_instrucciones' => $data['ingredientes_instrucciones'] ? trim($data['ingredientes_instrucciones']) : null,
            'costo_insumos' => (float) ($data['costo_insumos'] ?? 0),
            'precio_venta' => (float) $data['precio_venta'],
            'imagen_path' => $request->hasFile('imagen_receta') ? $request->file('imagen_receta')->store("empresas/{$empresa->id}/recetas", 'public') : null,
            'activa' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('giro.restaurante.index')->with('status', 'Receta / platillo guardado.');
    }

    /**
     * Alterna el estado activo/inactivo de una receta perteneciente a la empresa.
     */
    public function toggleReceta(Request $request, int $recetaId): RedirectResponse
    {
        $empresa = $this->resolverEmpresaActiva($request);
        $conn = DB::connection('giro_restaurante_cafeteria');
        $receta = $conn->table('recetas_platillos')->where('id', $recetaId)->where('empresa_id', $empresa->id)->first();
        if (! $receta) {
            abort(404);
        }

        $conn->table('recetas_platillos')->where('id', $recetaId)->update([
            'activa' => ! (bool) $receta->activa,
            'updated_at' => now(),
        ]);

        return redirect()->route('giro.restaurante.index')->with('status', 'Estado de receta actualizado.');
    }

    // ------------------------------------------------------------------------
    // Gestión de comandas y flujo KDS
    // ------------------------------------------------------------------------

    /**
     * Abre una nueva comanda en estado `abierta` validando que el folio no esté
     * duplicado dentro de la empresa.
     */
    public function storeComanda(Request $request): RedirectResponse
    {
        $empresa = $this->resolverEmpresaActiva($request);
        $data = $request->validate([
            'folio' => ['required', 'string', 'max:50'],
            'mesa_id' => ['nullable', 'integer'],
            'total' => ['nullable', 'numeric', 'min:0'],
            'notas' => ['nullable', 'string', 'max:1500'],
        ]);

        $conn = DB::connection('giro_restaurante_cafeteria');
        $existe = $conn->table('comandas_restaurante')
            ->where('empresa_id', $empresa->id)
            ->where('folio', trim($data['folio']))
            ->exists();

        if ($existe) {
            return back()->withInput()->withErrors(['folio' => 'Ya existe una comanda con ese folio en esta empresa.']);
        }

        $conn->table('comandas_restaurante')->insert([
            'empresa_id' => $empresa->id,
            'mesa_id' => $data['mesa_id'] ?? null,
            'folio' => trim($data['folio']),
            'estado' => 'abierta',
            'total' => (float) ($data['total'] ?? 0),
            'notas' => $data['notas'] ? trim($data['notas']) : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('giro.restaurante.index')->with('status', 'Comanda abierta en comandero/KDS.');
    }

    /**
     * Actualiza el estado operativo de una comanda existente en la empresa.
     */
    public function actualizarComanda(Request $request, int $comandaId): RedirectResponse
    {
        $empresa = $this->resolverEmpresaActiva($request);
        $data = $request->validate([
            'estado' => ['required', 'in:abierta,preparacion,lista,cerrada,cancelada'],
        ]);

        $actualizadas = DB::connection('giro_restaurante_cafeteria')
            ->table('comandas_restaurante')
            ->where('id', $comandaId)
            ->where('empresa_id', $empresa->id)
            ->update([
                'estado' => $data['estado'],
                'updated_at' => now(),
            ]);

        if ($actualizadas === 0) {
            abort(404);
        }

        return redirect()->route('giro.restaurante.index')->with('status', 'Estado de comanda actualizado.');
    }

    // ------------------------------------------------------------------------
    // Gestión de promociones y combos
    // ------------------------------------------------------------------------

    /**
     * Crea una nueva promoción o combo activo para el restaurante.
     */
    public function storePromocion(Request $request): RedirectResponse
    {
        $empresa = $this->resolverEmpresaActiva($request);
        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:140'],
            'descripcion' => ['nullable', 'string', 'max:1500'],
            'precio_combo' => ['nullable', 'numeric', 'min:0'],
            'descuento_porcentaje' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        DB::connection('giro_restaurante_cafeteria')->table('promociones_combos_restaurante')->insert([
            'empresa_id' => $empresa->id,
            'nombre' => trim($data['nombre']),
            'descripcion' => $data['descripcion'] ? trim($data['descripcion']) : null,
            'precio_combo' => (float) ($data['precio_combo'] ?? 0),
            'descuento_porcentaje' => (float) ($data['descuento_porcentaje'] ?? 0),
            'activa' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('giro.restaurante.index')->with('status', 'Promoción / combo de restaurante guardado.');
    }

    /**
     * Alterna el estado activo/inactivo de una promoción o combo de la empresa.
     */
    public function togglePromocion(Request $request, int $promocionId): RedirectResponse
    {
        $empresa = $this->resolverEmpresaActiva($request);
        $conn = DB::connection('giro_restaurante_cafeteria');
        $promo = $conn->table('promociones_combos_restaurante')->where('id', $promocionId)->where('empresa_id', $empresa->id)->first();
        if (! $promo) {
            abort(404);
        }

        $conn->table('promociones_combos_restaurante')->where('id', $promocionId)->update([
            'activa' => ! (bool) $promo->activa,
            'updated_at' => now(),
        ]);

        return redirect()->route('giro.restaurante.index')->with('status', 'Estado de promoción actualizado.');
    }
}

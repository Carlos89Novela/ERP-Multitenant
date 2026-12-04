<?php

/**
 * ============================================================================
 * Controlador de Inventario del Taller de Computadoras
 * (InventarioTallerController) — ERP Multitenant
 * ============================================================================
 * Coordina las operaciones de catálogo, existencias, movimientos, ajustes y
 * traspasos de inventario para el giro de reparación de computadoras:
 * - Validación de contexto de operador de inventario.
 * - Alta de categorías y productos/refacciones (`CatalogoInventarioTallerService`).
 * - Registro de entradas (`RegistrarEntradaTallerService`), salidas directas,
 *   consumos en órdenes de reparación (`SalidasYConsumosTallerService`) y
 *   ajustes (`AjusteInventarioTallerService`).
 * - Solicitud, despacho a tránsito, recepción en destino, cancelación y
 *   cancelación de faltantes en transferencias
 *   (`TraspasosInventarioTallerService`).
 * - Consolidación de datos del panel (`datosPanel`) y renderizado de la vista
 *   principal según sección o ruta activa (`index`).
 */

namespace Giros\ReparacionComputadoras\Controllers;

use Giros\ReparacionComputadoras\Models\AlmacenTaller;
use Giros\ReparacionComputadoras\Models\CategoriaRefaccionTaller;
use Giros\ReparacionComputadoras\Models\ProductoTaller;
use Giros\ReparacionComputadoras\Models\TransferenciaInventarioTaller;
use Giros\ReparacionComputadoras\Models\UsuarioTaller;
use Giros\ReparacionComputadoras\Services\AjusteInventarioTallerService;
use Giros\ReparacionComputadoras\Services\CatalogoInventarioTallerService;
use Giros\ReparacionComputadoras\Services\ConsultaExistenciasTallerService;
use Giros\ReparacionComputadoras\Services\ContextoPropietarioTaller;
use Giros\ReparacionComputadoras\Services\GestionAlmacenesTallerService;
use Giros\ReparacionComputadoras\Services\RegistrarEntradaTallerService;
use Giros\ReparacionComputadoras\Services\SalidasYConsumosTallerService;
use Giros\ReparacionComputadoras\Services\TraspasosInventarioTallerService;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;

class InventarioTallerController
{
    // ------------------------------------------------------------------------
    // Resolución y validación del operador de inventario
    // ------------------------------------------------------------------------

    /**
     * Obtiene el usuario del taller desde los atributos de la solicitud y
     * valida que cuente con permisos de operación de inventario.
     */
    private function propietario(Request $request): UsuarioTaller
    {
        /** @var UsuarioTaller|null $usuario */
        $usuario = $request->attributes->get('usuario_taller');

        return ContextoPropietarioTaller::validarOperadorInventario($usuario);
    }

    // ------------------------------------------------------------------------
    // Catálogo de categorías y productos/refacciones
    // ------------------------------------------------------------------------

    /**
     * Valida y crea una nueva categoría de refacciones o artículos.
     */
    public function storeCategoria(Request $request, CatalogoInventarioTallerService $catalogo): RedirectResponse
    {
        $this->propietario($request);

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:140'],
            'descripcion' => ['nullable', 'string', 'max:1000'],
            'activa' => ['nullable', 'boolean'],
        ]);

        $categoria = $catalogo->crearCategoria($datos);

        return back()->with('success', "Categoría {$categoria->nombre} creada correctamente.");
    }

    /**
     * Valida y registra un nuevo producto o refacción en el catálogo del
     * taller.
     */
    public function storeProducto(Request $request, CatalogoInventarioTallerService $catalogo): RedirectResponse
    {
        $this->propietario($request);

        $datos = $request->validate([
            'categoria_id' => ['nullable', 'integer'],
            'sku' => ['nullable', 'string', 'max:80'],
            'nombre' => ['required', 'string', 'max:180'],
            'unidad_medida' => ['nullable', 'string', 'max:40'],
            'costo_referencia' => ['nullable', 'numeric', 'min:0'],
            'precio_venta' => ['nullable', 'numeric', 'min:0'],
            'activo' => ['nullable', 'boolean'],
        ]);

        $producto = $catalogo->crearProducto($datos);

        return back()->with('success', "Producto {$producto->nombre} ({$producto->sku}) registrado.");
    }

    // ------------------------------------------------------------------------
    // Entradas, salidas directas, consumos en orden y ajustes de stock
    // ------------------------------------------------------------------------

    /**
     * Valida y registra una entrada de mercancía o refacciones en el almacén
     * indicado.
     */
    public function storeEntrada(Request $request, RegistrarEntradaTallerService $entradas): RedirectResponse
    {
        $propietario = $this->propietario($request);

        $datos = $request->validate([
            'almacen_id' => ['required', 'integer'],
            'tipo' => ['nullable', 'string', 'max:40'],
            'referencia_externa' => ['nullable', 'string', 'max:150'],
            'motivo' => ['required', 'string', 'max:1000'],
            'lineas' => ['required', 'array', 'min:1'],
            'lineas.*.producto_id' => ['required', 'integer'],
            'lineas.*.cantidad' => ['required', 'numeric', 'gt:0'],
            'lineas.*.costo_unitario' => ['required', 'numeric', 'min:0'],
        ]);

        /** @var AlmacenTaller $almacen */
        $almacen = AlmacenTaller::query()->findOrFail((int) $datos['almacen_id']);
        $recepcion = $entradas->ejecutar($almacen, $propietario, $datos);

        return back()->with('success', "Entrada {$recepcion->folio} registrada en {$almacen->nombre}.");
    }

    /**
     * Valida y registra una salida directa de inventario para el producto y
     * almacén seleccionados.
     */
    public function storeSalidaDirecta(Request $request, SalidasYConsumosTallerService $salidas): RedirectResponse
    {
        $propietario = $this->propietario($request);

        $datos = $request->validate([
            'almacen_id' => ['required', 'integer'],
            'producto_id' => ['required', 'integer'],
            'cantidad' => ['required', 'numeric', 'gt:0'],
            'motivo' => ['required', 'string', 'max:1000'],
            'referencia_tipo' => ['nullable', 'string', 'max:150'],
            'referencia_id' => ['nullable', 'integer'],
        ]);

        /** @var AlmacenTaller $almacen */
        $almacen = AlmacenTaller::query()->findOrFail((int) $datos['almacen_id']);
        /** @var ProductoTaller $producto */
        $producto = ProductoTaller::query()->findOrFail((int) $datos['producto_id']);

        $salidas->registrarSalidaDirecta($almacen, $producto, $propietario, $datos);

        return back()->with('success', "Salida directa registrada para {$producto->nombre}.");
    }

    /**
     * Valida y aplica un consumo de refacción o producto vinculado a una
     * orden de reparación.
     */
    public function storeConsumoOrden(Request $request, SalidasYConsumosTallerService $salidas): RedirectResponse
    {
        $propietario = $this->propietario($request);

        $datos = $request->validate([
            'almacen_id' => ['required', 'integer'],
            'producto_id' => ['required', 'integer'],
            'orden_reparacion_id' => ['nullable', 'integer'],
            'orden_folio' => ['nullable', 'string', 'max:50'],
            'cantidad' => ['required', 'numeric', 'gt:0'],
            'motivo' => ['nullable', 'string', 'max:1000'],
        ]);

        /** @var AlmacenTaller $almacen */
        $almacen = AlmacenTaller::query()->findOrFail((int) $datos['almacen_id']);
        /** @var ProductoTaller $producto */
        $producto = ProductoTaller::query()->findOrFail((int) $datos['producto_id']);

        $mov = $salidas->consumirEnOrdenReparacion($almacen, $producto, $propietario, $datos);

        return back()->with('success', "Consumo {$mov->folio} aplicado a la orden de reparación.");
    }

    /**
     * Valida y ejecuta un ajuste de existencia hacia una cantidad objetivo en
     * el almacén indicado.
     */
    public function storeAjuste(Request $request, AjusteInventarioTallerService $ajustes): RedirectResponse
    {
        $propietario = $this->propietario($request);

        $datos = $request->validate([
            'almacen_id' => ['required', 'integer'],
            'producto_id' => ['required', 'integer'],
            'cantidad_objetivo' => ['required', 'numeric', 'min:0'],
            'motivo' => ['required', 'string', 'max:1000'],
        ]);

        /** @var AlmacenTaller $almacen */
        $almacen = AlmacenTaller::query()->findOrFail((int) $datos['almacen_id']);
        /** @var ProductoTaller $producto */
        $producto = ProductoTaller::query()->findOrFail((int) $datos['producto_id']);

        $ajustes->ejecutar($almacen, $producto, $propietario, $datos);

        return back()->with('success', "Ajuste de inventario aplicado a {$producto->nombre}.");
    }

    // ------------------------------------------------------------------------
    // Transferencias y traspasos entre almacenes
    // ------------------------------------------------------------------------

    /**
     * Valida y crea una solicitud de traspaso entre el almacén de origen y
     * el almacén de destino.
     */
    public function storeTransferencia(Request $request, TraspasosInventarioTallerService $traspasos): RedirectResponse
    {
        $propietario = $this->propietario($request);

        $datos = $request->validate([
            'almacen_origen_id' => ['required', 'integer'],
            'almacen_destino_id' => ['required', 'integer'],
            'motivo' => ['required', 'string', 'max:1000'],
            'lineas' => ['required', 'array', 'min:1'],
            'lineas.*.producto_id' => ['required', 'integer'],
            'lineas.*.cantidad' => ['required', 'numeric', 'gt:0'],
        ]);

        /** @var AlmacenTaller $origen */
        $origen = AlmacenTaller::query()->findOrFail((int) $datos['almacen_origen_id']);
        /** @var AlmacenTaller $destino */
        $destino = AlmacenTaller::query()->findOrFail((int) $datos['almacen_destino_id']);

        $trf = $traspasos->solicitarTraspaso($origen, $destino, $propietario, $datos);

        return back()->with('success', "Solicitud de traspaso {$trf->folio} creada.");
    }

    /**
     * Despacha una transferencia existente hacia el almacén de tránsito.
     */
    public function despacharTransferencia(
        Request $request,
        int $transferenciaId,
        TraspasosInventarioTallerService $traspasos
    ): RedirectResponse {
        $propietario = $this->propietario($request);

        $datos = $request->validate([
            'observaciones' => ['nullable', 'string', 'max:1000'],
            'lineas' => ['nullable', 'array'],
        ]);

        /** @var TransferenciaInventarioTaller $trf */
        $trf = TransferenciaInventarioTaller::query()->findOrFail($transferenciaId);
        $actualizada = $traspasos->despacharATransito($trf, $propietario, $datos);

        return back()->with('success', "Traspaso {$actualizada->folio} despachado a almacén de tránsito.");
    }

    /**
     * Registra la recepción de una transferencia en el almacén destino.
     */
    public function recibirTransferencia(
        Request $request,
        int $transferenciaId,
        TraspasosInventarioTallerService $traspasos
    ): RedirectResponse {
        $propietario = $this->propietario($request);

        $datos = $request->validate([
            'observaciones' => ['nullable', 'string', 'max:1000'],
            'lineas' => ['nullable', 'array'],
        ]);

        /** @var TransferenciaInventarioTaller $trf */
        $trf = TransferenciaInventarioTaller::query()->findOrFail($transferenciaId);
        $actualizada = $traspasos->recibirEnDestino($trf, $propietario, $datos);

        return back()->with('success', "Traspaso {$actualizada->folio} recibido en almacén destino.");
    }

    /**
     * Cancela una solicitud de traspaso completa con su motivo correspondiente.
     */
    public function cancelarTransferencia(
        Request $request,
        int $transferenciaId,
        TraspasosInventarioTallerService $traspasos
    ): RedirectResponse {
        $propietario = $this->propietario($request);

        $datos = $request->validate([
            'motivo' => ['required', 'string', 'max:1000'],
        ]);

        /** @var TransferenciaInventarioTaller $trf */
        $trf = TransferenciaInventarioTaller::query()->findOrFail($transferenciaId);
        $actualizada = $traspasos->cancelarSolicitud($trf, $propietario, (string) $datos['motivo']);

        return back()->with('success', "Traspaso {$actualizada->folio} cancelado.");
    }

    /**
     * Cancela un detalle faltante dentro de una transferencia sin cancelar el
     * traspaso completo.
     */
    public function cancelarDetalleFaltante(
        Request $request,
        int $transferenciaId,
        int $detalleId,
        TraspasosInventarioTallerService $traspasos
    ): RedirectResponse {
        $propietario = $this->propietario($request);

        $datos = $request->validate([
            'motivo' => ['nullable', 'string', 'max:1000'],
        ]);

        /** @var TransferenciaInventarioTaller $trf */
        $trf = TransferenciaInventarioTaller::query()->findOrFail($transferenciaId);
        $actualizada = $traspasos->cancelarDetalleFaltante(
            $trf,
            $detalleId,
            $propietario,
            (string) ($datos['motivo'] ?? 'Cancelado por falta de existencia')
        );

        return back()->with('success', "Faltante cancelado en {$actualizada->folio} sin cancelar el traspaso completo.");
    }

    // ------------------------------------------------------------------------
    // Consolidación de datos y renderizado del panel de inventario
    // ------------------------------------------------------------------------

    /**
     * Datos consolidados para la vista principal de inventario y consulta entre almacenes.
     *
     * @param  array{sucursal_id?: mixed, almacen_id?: mixed, producto_id?: mixed, buscar?: mixed}  $filtros
     * @return array<string, mixed>
     */
    public function datosPanel(
        Request $request,
        GestionAlmacenesTallerService $almacenesService,
        ConsultaExistenciasTallerService $consultaService,
        array $filtros = []
    ): array {
        $this->propietario($request);
        $estructura = $almacenesService->asegurarEstructuraBase();

        $filtrosActivos = array_merge([
            'buscar' => $request->query('buscar'),
            'sucursal_id' => $request->query('sucursal_id'),
            'almacen_id' => $request->query('almacen_id'),
            'producto_id' => $request->query('producto_id'),
        ], $filtros);

        return [
            'estructura' => $estructura,
            'matriz' => $consultaService->matrizEntreAlmacenes(
                is_string($filtrosActivos['buscar'] ?? null) ? $filtrosActivos['buscar'] : null
            ),
            'existencias' => $consultaService->listarExistencias($filtrosActivos),
            'kardex' => $consultaService->kardex($filtrosActivos),
            'transferencias' => TransferenciaInventarioTaller::query()
                ->with(['almacenOrigen.sucursal', 'almacenDestino.sucursal', 'almacenTransito', 'detalles.producto'])
                ->orderByDesc('id')
                ->limit(50)
                ->get(),
        ];
    }

    /**
     * Renderiza la vista principal del panel de inventario con los datos del
     * panel, configuración visual, sección activa, categorías y productos.
     */
    public function index(
        Request $request,
        GestionAlmacenesTallerService $almacenesService,
        ConsultaExistenciasTallerService $consultaService
    ): ViewContract {
        $propietario = $this->propietario($request);
        View::addNamespace('taller_computadoras', base_path('giros/reparacion_computadoras/views'));

        $datos = $this->datosPanel($request, $almacenesService, $consultaService);

        // Consultar empresa y plantilla activa en la conexión principal
        $empresa = DB::connection('mysql')
            ->table('empresas')
            ->where('id', $propietario->empresa_id)
            ->first();

        $template = $empresa
            ? DB::connection('mysql')
                ->table('template_configuraciones')
                ->where('empresa_id', $empresa->id)
                ->where('activo', true)
                ->orderByDesc('id')
                ->first()
            : null;

        require_once __DIR__ . '/AutogestionTallerController.php';
        $uidInv = isset($usuario->id) ? (int) $usuario->id : (isset($propietario->id) ? (int) $propietario->id : null);
        $configInternas = AutogestionTallerController::cargarConfiguracionPorAmbitoUsuario((int) $propietario->empresa_id, 'internas', $uidInv);

        // Determinar sección activa a partir de la ruta nombrada o parámetro
        $seccion = (string) ($request->route('seccion') ?? $request->query('seccion', 'general'));
        if ($request->routeIs('taller.computadoras.inventario.salidas_ajustes')) {
            $seccion = 'salidas_ajustes';
        } elseif ($request->routeIs('taller.computadoras.inventario.traspasos')) {
            $seccion = 'traspasos';
        } elseif ($request->routeIs('taller.computadoras.inventario.movimientos')) {
            $seccion = 'movimientos';
        } elseif ($request->routeIs('taller.computadoras.inventario.existencias')) {
            $seccion = 'existencias';
        }

        $categorias = CategoriaRefaccionTaller::query()->orderBy('nombre')->get();
        $productos = ProductoTaller::query()->with('categoria')->orderBy('nombre')->get();

        return view('taller_computadoras::inventario.panel', array_merge($datos, [
            'usuario' => $propietario,
            'empresa' => $empresa,
            'template' => $template,
            'configInternas' => $configInternas,
            'seccionActiva' => $seccion,
            'categorias' => $categorias,
            'productos' => $productos,
        ]));
    }
}

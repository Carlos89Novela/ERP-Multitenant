<?php

/**
 * ============================================================================
 * Controlador del Portal de Clientes del Taller de Computadoras
 * (ClienteTallerController) — ERP Multitenant (Persistencia en BD)
 * ============================================================================
 * Gestiona el acceso, registro, perfil de equipos en `equipos_clientes_taller`,
 * consulta de órdenes y autorización de cotizaciones directamente en base de
 * datos bajo estándar de producción:
 * - Constantes de claves de sesión y catálogo de estados de orden.
 * - Resolución de empresa activa, conexión de BD del giro y sesión de cliente.
 * - Autenticación de cliente (`mostrarAcceso`, `registrar`, `iniciarSesion`,
 *   `cerrarSesion`) y vista del portal (`portal`).
 * - Alta de equipos en `equipos_clientes_taller` y reserva de órdenes en BD
 *   (`registrarEquipoYOrden`).
 * - Evaluación y autorización transaccional de servicios y artículos
 *   cotizados (`autorizarOrden`).
 */

namespace Giros\ReparacionComputadoras\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Empresa;
use Giros\ReparacionComputadoras\Models\ClienteTaller;
use Giros\ReparacionComputadoras\Models\EquipoClienteTaller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ClienteTallerController extends Controller
{
    // ------------------------------------------------------------------------
    // Constantes de sesión, conexión y estados de orden de reparación
    // ------------------------------------------------------------------------

    public const SESSION_CLIENTE_KEY = 'taller_computadoras_cliente_id';
    public const SESSION_EMPRESA_KEY = 'taller_computadoras_cliente_empresa_id';

    private const CONEXION_GIRO = 'taller_rep_db';

    public const ESTADOS = [
        'Pendiente de recepción' => 'Pendiente de recepción',
        'Recepción' => 'Recepción',
        'Diagnóstico' => 'Diagnóstico',
        'En reparación' => 'En reparación',
        'En espera de autorización' => 'En espera de autorización',
        'Listo para entrega' => 'Listo para entrega',
        'Entregado' => 'Entregado',
    ];

    // ------------------------------------------------------------------------
    // Resolución de empresa, conexión de BD del giro y sesión de cliente
    // ------------------------------------------------------------------------

    /**
     * Resuelve la empresa activa (o la primera disponible) vinculada al giro.
     */
    protected function resolverEmpresa(): Empresa
    {
        $empresa = Empresa::query()->where('activa', true)->orderBy('id')->first();
        if (! $empresa) {
            $empresa = Empresa::query()->orderBy('id')->first();
        }
        if (! $empresa) {
            abort(404, 'No hay una empresa configurada para el giro de reparación de computadoras.');
        }

        return $empresa;
    }

    /**
     * Configura y devuelve la conexión de base de datos del giro de
     * reparación de computadoras (`erp_reparacion_computadoras`).
     */
    protected function conexionGiro()
    {
        $dbCfg = config('database.connections.mysql', []);
        $dbCfg['database'] = 'erp_reparacion_computadoras';
        config(['database.connections.' . self::CONEXION_GIRO => $dbCfg]);
        DB::purge(self::CONEXION_GIRO);

        return DB::connection(self::CONEXION_GIRO);
    }

    /**
     * Detecta el nombre de tabla de órdenes existente en la base de datos del giro.
     */
    protected function resolverTablaOrdenes(): string
    {
        $this->conexionGiro();
        $schema = Schema::connection(self::CONEXION_GIRO);

        foreach (['ordenes_reparacion', 'ordenes_taller', 'orden_servicios', 'ordenes'] as $candidata) {
            if ($schema->hasTable($candidata)) {
                return $candidata;
            }
        }

        return 'ordenes_reparacion';
    }

    /**
     * Decodifica de forma segura un campo JSON almacenado en columna de BD.
     */
    protected function decodificarJson(mixed $valor, array $predeterminado = []): array
    {
        if (is_array($valor)) {
            return $valor;
        }
        if (! is_string($valor) || trim($valor) === '') {
            return $predeterminado;
        }
        $decoded = json_decode($valor, true);

        return is_array($decoded) ? $decoded : $predeterminado;
    }

    /**
     * Recupera el cliente autenticado en sesión para la empresa especificada,
     * o `null` si no hay sesión válida.
     */
    protected function clienteActual(Request $request, int $empresaId): ?ClienteTaller
    {
        $this->conexionGiro();

        $clienteId = (int) $request->session()->get(self::SESSION_CLIENTE_KEY, 0);
        $sesionEmpresa = (int) $request->session()->get(self::SESSION_EMPRESA_KEY, 0);
        if ($clienteId <= 0 || $sesionEmpresa !== $empresaId) {
            return null;
        }

        return ClienteTaller::query()
            ->where('id', $clienteId)
            ->where('empresa_id', $empresaId)
            ->where('activo', true)
            ->first();
    }

    /**
     * Obtiene los equipos registrados de un cliente desde `equipos_clientes_taller`,
     * normalizados como arreglos para las vistas y formularios del portal.
     */
    protected function obtenerEquiposCliente(int $empresaId, int $clienteId): array
    {
        $this->conexionGiro();

        $filas = EquipoClienteTaller::query()
            ->where('empresa_id', $empresaId)
            ->where('cliente_id', $clienteId)
            ->orderByDesc('id')
            ->get();

        $resultado = [];
        foreach ($filas as $eq) {
            $nombreCompleto = trim("{$eq->tipo_equipo} {$eq->marca} {$eq->modelo}");
            $resultado[] = [
                'id' => (int) $eq->id,
                'codigo_externo' => (string) ($eq->codigo_externo ?? ''),
                'nombre' => $nombreCompleto,
                'nombre_completo' => $nombreCompleto,
                'tipo_equipo' => (string) $eq->tipo_equipo,
                'tipo' => (string) $eq->tipo_equipo,
                'marca' => (string) $eq->marca,
                'modelo' => (string) $eq->modelo,
                'serie' => (string) ($eq->numero_serie ?? ''),
                'numero_serie' => (string) ($eq->numero_serie ?? ''),
                'registrado_en' => optional($eq->created_at)->format('Y-m-d H:i') ?? '',
            ];
        }

        return $resultado;
    }

    /**
     * Normaliza un registro de orden proveniente de la tabla de órdenes en BD
     * al arreglo esperado por las vistas del portal.
     */
    protected function normalizarOrdenBd(object $fila): array
    {
        $id = (int) ($fila->id ?? 0);
        $folio = (string) ($fila->folio ?? ('ORD-' . $id));

        return [
            'id' => $id,
            'folio' => $folio,
            'cliente_id' => $fila->cliente_id ?? null,
            'cliente_nombre' => (string) ($fila->cliente_nombre ?? 'Cliente'),
            'cliente_correo' => (string) ($fila->cliente_correo ?? ''),
            'equipo_cliente_id' => $fila->equipo_cliente_id ?? null,
            'equipo' => (string) ($fila->equipo ?? 'Equipo'),
            'tipo_equipo' => (string) ($fila->tipo_equipo ?? ''),
            'serie' => (string) ($fila->serie ?? $fila->numero_serie ?? ''),
            'servicio' => (string) ($fila->servicio ?? ''),
            'falla' => (string) ($fila->falla ?? ''),
            'estado' => (string) ($fila->estado ?? 'Recepción'),
            'diagnostico' => (string) ($fila->diagnostico ?? 'En revisión'),
            'costo_estimado' => isset($fila->costo_estimado) && $fila->costo_estimado !== null ? (float) $fila->costo_estimado : null,
            'actualizado_en' => (string) ($fila->actualizado_en ?? $fila->updated_at ?? now()->format('Y-m-d H:i')),
            'estado_revision_cotizacion' => (string) ($fila->estado_revision_cotizacion ?? 'Sin solicitar'),
            'autorizacion' => (string) ($fila->autorizacion ?? 'Pendiente'),
            'fecha_autorizacion' => $fila->fecha_autorizacion ?? null,
            'cotizacion_resumen' => (string) ($fila->cotizacion_resumen ?? ''),
            'servicios_sugeridos' => $this->decodificarJson($fila->servicios_sugeridos ?? null, []),
            'motivos_servicios_sugeridos' => $this->decodificarJson($fila->motivos_servicios_sugeridos ?? null, []),
            'cotizacion_items' => $this->decodificarJson($fila->cotizacion_items ?? null, []),
            'articulos_sugeridos' => $this->decodificarJson($fila->articulos_sugeridos ?? null, []),
            'historial' => $this->decodificarJson($fila->historial ?? null, []),
        ];
    }

    // ------------------------------------------------------------------------
    // Autenticación y vista del portal de clientes
    // ------------------------------------------------------------------------

    /**
     * Muestra la vista de inicio de sesión o registro del cliente, o redirige
     * al portal si ya cuenta con sesión activa.
     */
    public function mostrarAcceso(Request $request, string $modo = 'login'): View|RedirectResponse
    {
        $empresa = $this->resolverEmpresa();
        if ($this->clienteActual($request, (int) $empresa->id)) {
            return redirect()->route('taller.computadoras.cliente.portal');
        }

        $config = AutogestionTallerController::cargarConfiguracionPublica((int) $empresa->id);

        return view('taller_computadoras::cliente.auth', [
            'empresa' => $empresa,
            'config' => $config,
            'modo' => $modo === 'registro' ? 'registro' : 'login',
        ]);
    }

    /**
     * Registra una nueva cuenta de cliente en `clientes_taller`, valida
     * unicidad de correo por empresa e inicia su sesión.
     */
    public function registrar(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160'],
            'telefono' => ['nullable', 'string', 'max:40'],
            'password' => ['required', 'string', 'min:6', 'max:100'],
        ]);

        $empresa = $this->resolverEmpresa();
        $empresaId = (int) $empresa->id;
        $this->conexionGiro();
        $emailNorm = mb_strtolower(trim($datos['email']));

        $existe = ClienteTaller::query()
            ->where('empresa_id', $empresaId)
            ->whereRaw('LOWER(email) = ?', [$emailNorm])
            ->exists();

        if ($existe) {
            return back()->withInput($request->except('password'))
                ->withErrors(['email' => 'Ya existe una cuenta de cliente registrada con ese correo en este taller.']);
        }

        $cliente = ClienteTaller::query()->create([
            'empresa_id' => $empresaId,
            'codigo_externo' => 'cli_' . Str::lower(Str::random(10)),
            'nombre' => trim($datos['nombre']),
            'email' => $emailNorm,
            'telefono' => trim((string) ($datos['telefono'] ?? '')),
            'password' => Hash::make($datos['password']),
            'equipos_json' => [],
            'activo' => true,
            'creado_en_origen' => now()->format('Y-m-d H:i'),
        ]);

        $request->session()->put(self::SESSION_CLIENTE_KEY, (int) $cliente->id);
        $request->session()->put(self::SESSION_EMPRESA_KEY, $empresaId);

        return redirect()->route('taller.computadoras.cliente.portal')
            ->with('status', 'Cuenta de cliente creada. Ya puedes registrar tus equipos y consultar el estado de tus reparaciones.');
    }

    /**
     * Valida credenciales del cliente contra `clientes_taller` e inicia su
     * sesión en el portal.
     */
    public function iniciarSesion(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $empresa = $this->resolverEmpresa();
        $empresaId = (int) $empresa->id;
        $this->conexionGiro();
        $emailNorm = mb_strtolower(trim($datos['email']));

        $cliente = ClienteTaller::query()
            ->where('empresa_id', $empresaId)
            ->where('activo', true)
            ->whereRaw('LOWER(email) = ?', [$emailNorm])
            ->first();

        if ($cliente && Hash::check($datos['password'], (string) $cliente->password)) {
            $request->session()->put(self::SESSION_CLIENTE_KEY, (int) $cliente->id);
            $request->session()->put(self::SESSION_EMPRESA_KEY, $empresaId);

            return redirect()->route('taller.computadoras.cliente.portal')
                ->with('status', 'Bienvenido, ' . $cliente->nombre . '.');
        }

        return back()->withInput($request->except('password'))
            ->withErrors(['email' => 'Correo o contraseña incorrectos.']);
    }

    /**
     * Cierra la sesión activa del cliente y redirige al acceso del portal.
     */
    public function cerrarSesion(Request $request): RedirectResponse
    {
        $request->session()->forget([self::SESSION_CLIENTE_KEY, self::SESSION_EMPRESA_KEY]);

        return redirect()->route('taller.computadoras.cliente.login')
            ->with('status', 'Sesión de cliente cerrada.');
    }

    /**
     * Renderiza el portal del cliente con sus equipos registrados en
     * `equipos_clientes_taller`, órdenes asociadas y búsqueda opcional por folio.
     */
    public function portal(Request $request): View|RedirectResponse
    {
        $empresa = $this->resolverEmpresa();
        $empresaId = (int) $empresa->id;
        $cliente = $this->clienteActual($request, $empresaId);
        if (! $cliente) {
            return redirect()->route('taller.computadoras.cliente.login');
        }

        $config = AutogestionTallerController::cargarConfiguracionPublica($empresaId);
        $equipos = $this->obtenerEquiposCliente($empresaId, (int) $cliente->id);

        $conn = $this->conexionGiro();
        $tablaOrdenes = $this->resolverTablaOrdenes();
        $schema = Schema::connection(self::CONEXION_GIRO);

        $queryOrdenes = $conn->table($tablaOrdenes);
        if ($schema->hasColumn($tablaOrdenes, 'empresa_id')) {
            $queryOrdenes->where('empresa_id', $empresaId);
        }

        $filasOrdenes = $queryOrdenes->orderByDesc('id')->get();
        $misOrdenes = [];
        $ordenFolio = null;
        $folioBuscado = strtoupper(trim((string) $request->query('folio', '')));

        foreach ($filasOrdenes as $fila) {
            $ordNorm = $this->normalizarOrdenBd($fila);

            if ($folioBuscado !== '' && strtoupper($ordNorm['folio']) === $folioBuscado && $ordenFolio === null) {
                $ordenFolio = $ordNorm;
            }

            $mismoId = ! empty($ordNorm['cliente_id']) && (string) $ordNorm['cliente_id'] === (string) $cliente->id;
            $mismoCorreo = ! empty($ordNorm['cliente_correo'])
                && mb_strtolower((string) $ordNorm['cliente_correo']) === mb_strtolower((string) $cliente->email);

            if ($mismoId || $mismoCorreo) {
                $misOrdenes[] = $ordNorm;
            }
        }

        $sucursalesPortal = $this->obtenerSucursalesPortal($empresaId);

        $regimenesSat = $schema->hasTable('sat_regimenes_fiscales')
            ? $conn->table('sat_regimenes_fiscales')->where('activo', true)->orderBy('clave')->get()
            : collect();
        $usosCfdiSat = $schema->hasTable('sat_usos_cfdi')
            ? $conn->table('sat_usos_cfdi')->where('activo', true)->orderBy('clave')->get()
            : collect();

        return view('taller_computadoras::cliente.portal', [
            'empresa' => $empresa,
            'config' => $config,
            'cliente' => $cliente->toArray(),
            'sucursales' => $sucursalesPortal,
            'sucursalDefaultId' => $sucursalesPortal[0]['id'] ?? ($empresa->sucursal_id ?? null),
            'equipos' => $equipos,
            'ordenes' => $misOrdenes,
            'folioBuscado' => $folioBuscado,
            'ordenFolio' => $ordenFolio,
            'estados' => self::ESTADOS,
            'regimenesSat' => $regimenesSat,
            'usosCfdiSat' => $usosCfdiSat,
        ]);
    }

    // ------------------------------------------------------------------------
    // Registro de equipos en BD y generación de órdenes de reparación
    // ------------------------------------------------------------------------

    /**
     * Registra o reutiliza un equipo en `equipos_clientes_taller` y, salvo que
     * se indique `solo_registrar_equipo`, genera una orden reservada en estado
     * `Pendiente de recepción` dentro de una transacción de BD.
     */
    public function registrarEquipoYOrden(Request $request): RedirectResponse
    {
        $soloEquipo = $request->boolean('solo_registrar_equipo');

        $datos = $request->validate([
            'tipo_equipo' => ['required', 'string', 'max:70'],
            'marca' => ['required', 'string', 'max:70'],
            'modelo' => ['required', 'string', 'max:90'],
            'serie' => ['nullable', 'string', 'max:80'],
            'numero_serie' => ['nullable', 'string', 'max:80'],
            'servicio_seleccionado' => ['nullable', 'string', 'max:150'],
            'falla_reportada' => ['nullable', 'string', 'max:500'],
            'falla' => ['nullable', 'string', 'max:500'],
        ]);

        $servicioElegido = trim((string) ($datos['servicio_seleccionado'] ?? ''));
        $fallaTexto = trim((string) ($datos['falla_reportada'] ?? $datos['falla'] ?? ''));

        if ($servicioElegido !== '' && $fallaTexto !== '' && ! str_contains(mb_strtolower($fallaTexto), mb_strtolower($servicioElegido))) {
            $fallaTexto = $servicioElegido . ' — ' . $fallaTexto;
        } elseif ($servicioElegido !== '' && $fallaTexto === '') {
            $fallaTexto = $servicioElegido;
        }

        if (! $soloEquipo && $fallaTexto === '') {
            return back()
                ->withInput()
                ->withErrors(['falla' => 'Selecciona un servicio o describe la falla para solicitar reparación.']);
        }

        $empresa = $this->resolverEmpresa();
        $empresaId = (int) $empresa->id;
        $cliente = $this->clienteActual($request, $empresaId);
        if (! $cliente) {
            return redirect()->route('taller.computadoras.cliente.login');
        }

        $serieLimpia = trim((string) ($datos['numero_serie'] ?? $datos['serie'] ?? ''));
        $tipoLimpio = trim($datos['tipo_equipo']);
        $marcaLimpia = trim($datos['marca']);
        $modeloLimpio = trim($datos['modelo']);
        $nombreEquipo = trim("{$tipoLimpio} {$marcaLimpia} {$modeloLimpio}");

        $conn = $this->conexionGiro();
        $tablaOrdenes = $this->resolverTablaOrdenes();
        $schema = Schema::connection(self::CONEXION_GIRO);

        [$equipo, $folio] = $conn->transaction(function () use (
            $conn,
            $schema,
            $tablaOrdenes,
            $empresaId,
            $cliente,
            $soloEquipo,
            $tipoLimpio,
            $marcaLimpia,
            $modeloLimpio,
            $serieLimpia,
            $nombreEquipo,
            $servicioElegido,
            $fallaTexto
        ) {
            $candidatos = EquipoClienteTaller::query()
                ->where('empresa_id', $empresaId)
                ->where('cliente_id', (int) $cliente->id)
                ->lockForUpdate()
                ->get();

            $equipoExistente = null;
            foreach ($candidatos as $eq) {
                $mismoNombre = mb_strtolower(trim("{$eq->tipo_equipo} {$eq->marca} {$eq->modelo}")) === mb_strtolower($nombreEquipo);
                $mismaSerie = $serieLimpia !== '' && mb_strtolower(trim((string) $eq->numero_serie)) === mb_strtolower($serieLimpia);
                if ($mismaSerie || ($mismoNombre && $serieLimpia === '')) {
                    $equipoExistente = $eq;
                    break;
                }
            }

            if (! $equipoExistente) {
                $equipoExistente = EquipoClienteTaller::query()->create([
                    'empresa_id' => $empresaId,
                    'cliente_id' => (int) $cliente->id,
                    'codigo_externo' => 'eq_' . Str::lower(Str::random(8)),
                    'tipo_equipo' => $tipoLimpio,
                    'marca' => $marcaLimpia,
                    'modelo' => $modeloLimpio,
                    'numero_serie' => $serieLimpia !== '' ? $serieLimpia : null,
                ]);
            }

            if ($soloEquipo) {
                return [$equipoExistente, null];
            }

            $folioGenerado = 'ORD-' . now()->format('Y') . '-' . strtoupper(Str::random(5));
            $ahora = now()->format('Y-m-d H:i');

            $registroOrden = [
            'sucursal_id' => request()->filled('sucursal_id') ? (int) request()->input('sucursal_id') : ($this->obtenerSucursalesPortal($empresaId)[0]['id'] ?? null),
                'folio' => $folioGenerado,
                'cliente_id' => (int) $cliente->id,
                'cliente_nombre' => (string) $cliente->nombre,
                'cliente_correo' => (string) $cliente->email,
                'equipo_cliente_id' => (int) $equipoExistente->id,
                'equipo_id' => (int) $equipoExistente->id,
                'equipo' => $nombreEquipo,
                'tipo_equipo' => $tipoLimpio,
                'serie' => $serieLimpia,
                'servicio' => $servicioElegido,
                'falla' => $fallaTexto,
                'estado' => 'Pendiente de recepción',
                'diagnostico' => 'Equipo pendiente de recepción física en mostrador.',
                'costo_estimado' => null,
                'autorizacion' => 'Pendiente',
                'estado_revision_cotizacion' => 'Sin solicitar',
                'actualizado_en' => $ahora,
                'historial' => json_encode([[
                    'estado' => 'Pendiente de recepción',
                    'nota' => 'Orden generada por el cliente. Detalle: ' . $fallaTexto,
                    'fecha' => $ahora,
                ]], JSON_UNESCAPED_UNICODE),
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if ($schema->hasColumn($tablaOrdenes, 'empresa_id')) {
                $registroOrden['empresa_id'] = $empresaId;
            }

            $columnasValidas = array_flip($schema->getColumnListing($tablaOrdenes));
            if (array_key_exists('costo_estimado', $registroOrden) && ($registroOrden['costo_estimado'] === null || $registroOrden['costo_estimado'] === '')) {
            $registroOrden['costo_estimado'] = 0;
        }
        $payloadInsert = array_intersect_key($registroOrden, $columnasValidas);

            $conn->table($tablaOrdenes)->insert($payloadInsert);

            return [$equipoExistente, $folioGenerado];
        });

        if ($soloEquipo || $folio === null) {
            return redirect()->route('taller.computadoras.cliente.portal')
                ->with('status', 'Equipo "' . $nombreEquipo . '" registrado en tus equipos. Ya puedes solicitar reparación cuando lo requieras.');
        }

        return redirect()->route('taller.computadoras.cliente.portal')
            ->with('status', 'Equipo "' . $nombreEquipo . '" registrado y orden ' . $folio . ' reservada en estado Pendiente de recepción. Preséntate en mostrador con tu equipo para ingresarlo a taller.');
    }

    // ------------------------------------------------------------------------
    // Autorización o rechazo de cotizaciones por el cliente en BD
    // ------------------------------------------------------------------------

    /**
     * Procesa de forma transaccional las decisiones del cliente sobre
     * servicios y artículos cotizados en una orden, actualizando totales,
     * estado e historial en base de datos.
     */
    public function autorizarOrden(Request $request, string $ordenId): RedirectResponse
    {
        $empresa = $this->resolverEmpresa();
        $empresaId = (int) $empresa->id;
        $cliente = $this->clienteActual($request, $empresaId);

        if (! $cliente) {
            return redirect()->route('taller.computadoras.cliente.acceso', ['modo' => 'login']);
        }

        $decisionesSrv = is_array($request->input('decisiones_servicios')) ? $request->input('decisiones_servicios') : [];
        $decisionesArt = is_array($request->input('decisiones_articulos')) ? $request->input('decisiones_articulos') : [];

        $conn = $this->conexionGiro();
        $tablaOrdenes = $this->resolverTablaOrdenes();
        $schema = Schema::connection(self::CONEXION_GIRO);

        $actualizada = $conn->transaction(function () use (
            $conn,
            $schema,
            $tablaOrdenes,
            $empresaId,
            $cliente,
            $ordenId,
            $decisionesSrv,
            $decisionesArt
        ) {
            $query = $conn->table($tablaOrdenes);
            if ($schema->hasColumn($tablaOrdenes, 'empresa_id')) {
                $query->where('empresa_id', $empresaId);
            }

            $fila = $query->where(function ($q) use ($ordenId) {
                $q->where('folio', $ordenId);
                if (ctype_digit($ordenId)) {
                    $q->orWhere('id', (int) $ordenId);
                }
            })->lockForUpdate()->first();

            if (! $fila) {
                return false;
            }

            $perteneceCliente = false;
            if (isset($fila->cliente_id) && $fila->cliente_id !== null && (string) $fila->cliente_id === (string) $cliente->id) {
                $perteneceCliente = true;
            } elseif (! empty($fila->cliente_correo) && strcasecmp((string) $fila->cliente_correo, (string) $cliente->email) === 0) {
                $perteneceCliente = true;
            }

            if (! $perteneceCliente) {
                return false;
            }

            $ahora = now()->format('Y-m-d H:i');
            $itemsCot = $this->decodificarJson($fila->cotizacion_items ?? null, []);
            $sugeridos = $this->decodificarJson($fila->servicios_sugeridos ?? null, []);
            $articulosSug = $this->decodificarJson($fila->articulos_sugeridos ?? null, []);
            $motivosSrv = $this->decodificarJson($fila->motivos_servicios_sugeridos ?? null, []);
            $historial = $this->decodificarJson($fila->historial ?? null, []);

            if (empty($itemsCot) && ! empty($sugeridos)) {
                foreach ($sugeridos as $srvLbl) {
                    $itemsCot[] = [
                        'servicio' => (string) $srvLbl,
                        'precio' => (float) ($fila->costo_estimado ?? 0),
                        'motivo' => (string) ($motivosSrv[$srvLbl] ?? ''),
                        'estado' => 'pendiente',
                    ];
                }
            }

            $aceptados = [];
            $rechazados = [];
            $totalAceptado = 0.0;

            foreach ($itemsCot as $idx => &$it) {
                $srvNombre = (string) ($it['servicio'] ?? ('Servicio #' . ($idx + 1)));
                $precio = round((float) ($it['precio'] ?? 0), 2);
                $dec = strtolower(trim((string) ($decisionesSrv[$idx] ?? $decisionesSrv[$srvNombre] ?? 'aceptar')));
                if (! in_array($dec, ['aceptar', 'rechazar'], true)) {
                    $dec = 'aceptar';
                }
                $it['estado'] = $dec === 'aceptar' ? 'aceptado' : 'rechazado';
                if ($dec === 'aceptar') {
                    $aceptados[] = $srvNombre . ' ($' . number_format($precio, 2) . ')';
                    $totalAceptado = round($totalAceptado + $precio, 2);
                } else {
                    $rechazados[] = $srvNombre . ' ($' . number_format($precio, 2) . ')';
                }
            }
            unset($it);

            foreach ($articulosSug as $aIdx => &$art) {
                $artId = (int) ($art['producto_id'] ?? $aIdx);
                $artNombre = (string) ($art['nombre'] ?? ('Artículo #' . ($aIdx + 1)));
                $artCant = max(1, (int) ($art['cantidad'] ?? 1));
                $artPrecio = round((float) ($art['precio'] ?? 0), 2);
                $artSub = isset($art['subtotal']) ? round((float) $art['subtotal'], 2) : round($artPrecio * $artCant, 2);

                $decArt = strtolower(trim((string) ($decisionesArt[$artId] ?? $decisionesArt[$aIdx] ?? 'rechazar')));
                if (! in_array($decArt, ['aceptar', 'rechazar'], true)) {
                    $decArt = 'rechazar';
                }
                $art['estado'] = $decArt === 'aceptar' ? 'aceptado' : 'rechazado';
                $etiquetaArt = $artNombre . ' x' . $artCant . ' ($' . number_format($artSub, 2) . ')';

                if ($decArt === 'aceptar') {
                    $aceptados[] = $etiquetaArt;
                    $totalAceptado = round($totalAceptado + $artSub, 2);
                } else {
                    $rechazados[] = $etiquetaArt;
                }
            }
            unset($art);

            if (count($aceptados) === 0) {
                $estadoNuevo = 'Listo para entrega';
                $autorizacion = 'Rechazada';
                $estadoRevision = 'Rechazada';
                $costoEstimado = 0.0;
                $resumenCot = 'Cliente rechazó todos los servicios y artículos sugeridos. Equipo listo para retiro/entrega en mostrador.';
                $historial[] = [
                    'estado' => $estadoNuevo,
                    'nota' => 'Cliente rechazó los conceptos sugeridos' . (count($rechazados) ? ' (' . implode(', ', $rechazados) . ')' : '') . '. Se deja listo para entrega en mostrador.',
                    'fecha' => $ahora,
                ];
            } else {
                $estadoNuevo = 'En reparación';
                $autorizacion = 'Autorizada';
                $estadoRevision = 'Aprobada';
                $costoEstimado = $totalAceptado;
                $resumenCot = 'Aceptados: ' . implode(', ', $aceptados)
                    . (count($rechazados) ? ' | Rechazados: ' . implode(', ', $rechazados) : '');
                $historial[] = [
                    'estado' => $estadoNuevo,
                    'nota' => 'Decisión del cliente — ' . $resumenCot . ' (Total autorizado: $' . number_format($totalAceptado, 2) . ').',
                    'fecha' => $ahora,
                ];
            }

            $camposUpdate = [
                'estado' => $estadoNuevo,
                'autorizacion' => $autorizacion,
                'fecha_autorizacion' => $ahora,
                'estado_revision_cotizacion' => $estadoRevision,
                'costo_estimado' => $costoEstimado,
                'cotizacion_resumen' => $resumenCot,
                'cotizacion_items' => json_encode($itemsCot, JSON_UNESCAPED_UNICODE),
                'articulos_sugeridos' => json_encode($articulosSug, JSON_UNESCAPED_UNICODE),
                'historial' => json_encode($historial, JSON_UNESCAPED_UNICODE),
                'actualizado_en' => $ahora,
                'updated_at' => now(),
            ];

            $columnasValidas = array_flip($schema->getColumnListing($tablaOrdenes));
            $payloadUpdate = array_intersect_key($camposUpdate, $columnasValidas);

            $conn->table($tablaOrdenes)
                ->where('id', (int) $fila->id)
                ->update($payloadUpdate);

            return true;
        });

        if (! $actualizada) {
            return redirect()->route('taller.computadoras.cliente.portal')
                ->with('error', 'No se encontró la orden indicada en tu cuenta.');
        }

        return redirect()->route('taller.computadoras.cliente.portal')
            ->with('success', 'Tu respuesta sobre la cotización fue registrada correctamente.');
    }
    private function obtenerSucursalesPortal(int $empresaId): array
    {
        $baseConfig = config('database.connections.' . config('database.default'));
        $candidatos = [
            ['bd' => 'erp_reparacion_computadoras', 'tabla' => 'sucursales_taller', 'flag' => 'activa', 'orden_flag' => 'es_matriz'],
            ['bd' => 'cano_computadoras', 'tabla' => 'sucursales', 'flag' => 'activo', 'orden_flag' => 'es_principal'],
        ];

        foreach ($candidatos as $c) {
            try {
                $cfg = $baseConfig;
                $cfg['database'] = $c['bd'];
                config(['database.connections.taller_suc_tmp' => $cfg]);
                $sc = \Illuminate\Support\Facades\Schema::connection('taller_suc_tmp');
                if (! $sc->hasTable($c['tabla'])) {
                    continue;
                }
                $q = \Illuminate\Support\Facades\DB::connection('taller_suc_tmp')->table($c['tabla']);
                if ($sc->hasColumn($c['tabla'], 'empresa_id') && $empresaId > 0) {
                    $q->where('empresa_id', $empresaId);
                }
                if ($sc->hasColumn($c['tabla'], $c['flag'])) {
                    $q->where($c['flag'], 1);
                }
                if ($sc->hasColumn($c['tabla'], $c['orden_flag'])) {
                    $q->orderByDesc($c['orden_flag']);
                }
                $rows = $q->orderBy('id')->get();
                if ($rows->count() > 0) {
                    return $rows->map(fn($r) => [
                        'id' => (int) $r->id,
                        'nombre' => (string) ($r->nombre ?? ('Sucursal #' . $r->id)),
                        'codigo' => (string) ($r->codigo ?? ''),
                    ])->all();
                }
            } catch (\Throwable $e) {
                // Continuar con siguiente origen
            }
        }

        return [];
    }

    /**
     * Guarda o actualiza los datos de facturación opcionales del cliente autenticado
     * para reutilizarlos en futuras facturaciones.
     */
    public function guardarDatosFacturacion(Request $request): RedirectResponse
    {
        $empresa = $this->resolverEmpresa();
        $empresaId = (int) $empresa->id;
        $cliente = $this->clienteActual($request, $empresaId);
        if (! $cliente) {
            return redirect()->route('taller.computadoras.cliente.login');
        }

        $datos = $request->validate([
            'rfc' => ['nullable', 'string', 'max:20'],
            'razon_social' => ['nullable', 'string', 'max:220'],
            'codigo_postal' => ['nullable', 'string', 'max:10'],
            'regimen_fiscal' => ['nullable', 'string', 'max:15'],
            'uso_cfdi' => ['nullable', 'string', 'max:15'],
            'correo_facturacion' => ['nullable', 'email', 'max:160'],
            'alias' => ['nullable', 'string', 'max:100'],
        ]);

        $this->conexionGiro();
        $conn = DB::connection(self::CONEXION_GIRO);
        $schema = Schema::connection(self::CONEXION_GIRO);

        $rfc = strtoupper(trim((string) ($datos['rfc'] ?? '')));
        $razon = trim((string) ($datos['razon_social'] ?? '')) ?: null;
        $cp = trim((string) ($datos['codigo_postal'] ?? '')) ?: null;
        $reg = trim((string) ($datos['regimen_fiscal'] ?? '')) ?: null;
        $uso = trim((string) ($datos['uso_cfdi'] ?? '')) ?: null;
        $correo = trim((string) ($datos['correo_facturacion'] ?? '')) ?: null;
        $alias = trim((string) ($datos['alias'] ?? '')) ?: 'Perfil fiscal';
        $ahora = now();

        if ($rfc !== '' && $schema->hasTable('datos_fiscales_taller') && $schema->hasTable('cliente_datos_fiscales')) {
            $df = $conn->table('datos_fiscales_taller')
                ->where('empresa_id', $empresaId)
                ->where('rfc', $rfc)
                ->first();

            $payloadDf = [
                'razon_social' => $razon,
                'codigo_postal' => $cp,
                'regimen_fiscal' => $reg,
                'uso_cfdi' => $uso,
                'correo_facturacion' => $correo,
                'updated_at' => $ahora,
            ];

            if ($df) {
                $conn->table('datos_fiscales_taller')->where('id', (int) $df->id)->update($payloadDf);
                $dfId = (int) $df->id;
            } else {
                $dfId = (int) $conn->table('datos_fiscales_taller')->insertGetId(array_merge($payloadDf, [
                    'empresa_id' => $empresaId,
                    'rfc' => $rfc,
                    'created_at' => $ahora,
                ]));
            }

            $conn->table('cliente_datos_fiscales')->where('cliente_id', (int) $cliente->id)->update([
                'predeterminado' => false,
                'updated_at' => $ahora,
            ]);

            $piv = $conn->table('cliente_datos_fiscales')
                ->where('cliente_id', (int) $cliente->id)
                ->where('dato_fiscal_id', $dfId)
                ->first();

            if ($piv) {
                $conn->table('cliente_datos_fiscales')->where('id', (int) $piv->id)->update([
                    'alias' => $alias,
                    'predeterminado' => true,
                    'updated_at' => $ahora,
                ]);
            } else {
                $conn->table('cliente_datos_fiscales')->insert([
                    'empresa_id' => $empresaId,
                    'cliente_id' => (int) $cliente->id,
                    'dato_fiscal_id' => $dfId,
                    'alias' => $alias,
                    'predeterminado' => true,
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ]);
            }
        }

        // Mantener último perfil usado como referencia rápida en clientes_taller sin restringir N:M
        $updateCli = [];
        foreach (['rfc', 'razon_social', 'codigo_postal', 'regimen_fiscal', 'uso_cfdi', 'correo_facturacion'] as $campo) {
            if ($schema->hasColumn('clientes_taller', $campo)) {
                $val = trim((string) ($datos[$campo] ?? ''));
                if ($campo === 'rfc') $val = strtoupper($val);
                $updateCli[$campo] = $val !== '' ? $val : null;
            }
        }
        if (! empty($updateCli)) {
            $updateCli['updated_at'] = $ahora;
            $conn->table('clientes_taller')
                ->where('id', (int) $cliente->id)
                ->where('empresa_id', $empresaId)
                ->update($updateCli);
        }

        $rutaPortal = \Illuminate\Support\Facades\Route::has('taller.computadoras.cliente.portal')
            ? 'taller.computadoras.cliente.portal'
            : (\Illuminate\Support\Facades\Route::has('taller.computadoras.cliente') ? 'taller.computadoras.cliente' : null);

        if ($rutaPortal) {
            return redirect()
                ->route($rutaPortal, ['tab' => 'facturacion'])
                ->with('status', 'Datos fiscales guardados y vinculados a tu cuenta (puedes registrar varios RFC).');
        }

        return back()->with('status', 'Datos fiscales guardados y vinculados a tu cuenta.');
    }
}

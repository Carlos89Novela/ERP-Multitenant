<?php

namespace Giros\ReparacionComputadoras\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class GarantiasDevolucionesTallerController extends Controller
{
    public const ESTADOS_GARANTIA_SERVICIO = [
        'Recepción por garantía',
        'Diagnóstico por garantía',
        'En reparación por garantía',
        'Listo para entrega por garantía',
        'Entregado por garantía',
    ];

    protected function conexionGiro()
    {
        $dbCfg = config('database.connections.' . config('database.default'));
        $dbCfg['database'] = 'erp_reparacion_computadoras';
        config(['database.connections.taller_garantias_conn' => $dbCfg]);
        DB::purge('taller_garantias_conn');

        return DB::connection('taller_garantias_conn');
    }

    protected function normalizarObjetoUsuario(object $u): object
    {
        $obj = clone $u;
        $obj->name = $obj->name
            ?? $obj->nombre
            ?? $obj->nombre_completo
            ?? $obj->usuario
            ?? $obj->email
            ?? 'Usuario Taller';

        $rolRaw = $obj->rol_empresa
            ?? $obj->rol
            ?? $obj->role
            ?? 'MOSTRADOR';

        $obj->rol_empresa = $rolRaw;
        $obj->rol_normalizado = $this->normalizarRol((string) $rolRaw);

        if (empty($obj->sucursal_id)) {
            $obj->sucursal_id = $obj->sucursalAsignada_id
                ?? $obj->sucursal_asignada_id
                ?? (method_exists($u, 'sucursalAsignadaId') ? $u->sucursalAsignadaId() : null);
        }

        if (empty($obj->sucursal_id) && class_exists(\Giros\ReparacionComputadoras\Models\UsuarioTaller::class)) {
            $queryU = \Giros\ReparacionComputadoras\Models\UsuarioTaller::query();
            if (! empty($obj->id)) {
                $modeloU = $queryU->find($obj->id);
            } elseif (! empty($obj->email)) {
                $modeloU = $queryU->where('email', $obj->email)->first();
            } else {
                $modeloU = null;
            }
            if ($modeloU && ! empty($modeloU->sucursal_id)) {
                $obj->sucursal_id = (int) $modeloU->sucursal_id;
            }
        }

        return $obj;
    }

    protected function normalizarRol(string $rol): string
    {
        $r = mb_strtolower(trim($rol));
        $r = str_replace(['-', ' '], '_', $r);
        if ($r === 'subgerente') {
            return 'sub_gerente';
        }
        return $r;
    }

    protected function tieneAccesoModulo(object $usuario): bool
    {
        $rol = $this->normalizarRol((string) ($usuario->rol_empresa ?? ''));
        return in_array($rol, ['mostrador', 'gerente', 'sub_gerente', 'propietario'], true);
    }

    protected function puedeAprobarAccesorio(object $usuario): bool
    {
        $rol = $this->normalizarRol((string) ($usuario->rol_empresa ?? ''));
        return in_array($rol, ['sub_gerente', 'gerente', 'propietario'], true);
    }

    protected function esPropietario(object $usuario): bool
    {
        return $this->normalizarRol((string) ($usuario->rol_empresa ?? '')) === 'propietario';
    }

    protected function resolverSucursalPermitida(Request $request, object $usuario, ?int $solicitada): ?int
    {
        if ($this->esPropietario($usuario)) {
            return $solicitada ?: (! empty($usuario->sucursal_id) ? (int) $usuario->sucursal_id : null);
        }

        if (! empty($usuario->sucursal_id)) {
            return (int) $usuario->sucursal_id;
        }

        $db = $this->conexionGiro();
        if (Schema::connection('taller_garantias_conn')->hasTable('sucursales_taller')) {
            $primera = $db->table('sucursales_taller')
                ->where('empresa_id', (int) $usuario->empresa_id)
                ->orderBy('id')
                ->first();
            if ($primera) {
                return (int) $primera->id;
            }
        }

        return $solicitada;
    }

    protected function obtenerUsuarioTaller(Request $request): ?object
    {
        foreach (['usuario_taller', 'taller_usuario'] as $attrKey) {
            $u = $request->attributes->get($attrKey);
            if (is_object($u) && ! empty($u->empresa_id)) {
                return $this->normalizarObjetoUsuario($u);
            }
        }

        if (class_exists(\Giros\ReparacionComputadoras\Models\UsuarioTaller::class)) {
            foreach (['taller_usuario_id', 'usuario_taller_id', 'taller_user_id', 'taller_auth_id', 'taller_computadoras_usuario_id'] as $key) {
                $uid = $request->session()->get($key);
                if (! empty($uid)) {
                    $modelo = \Giros\ReparacionComputadoras\Models\UsuarioTaller::query()->find((int) $uid);
                    if ($modelo && ! empty($modelo->empresa_id)) {
                        return $this->normalizarObjetoUsuario($modelo);
                    }
                }
            }

            foreach ($request->session()->all() as $v) {
                if (is_object($v) && ! empty($v->id) && isset($v->email) && ! empty($v->empresa_id)) {
                    $modelo = \Giros\ReparacionComputadoras\Models\UsuarioTaller::query()->find((int) $v->id);
                    if ($modelo && ! empty($modelo->empresa_id)) {
                        return $this->normalizarObjetoUsuario($modelo);
                    }
                }
                if (is_array($v) && ! empty($v['id']) && isset($v['email']) && ! empty($v['empresa_id'])) {
                    $modelo = \Giros\ReparacionComputadoras\Models\UsuarioTaller::query()->find((int) $v['id']);
                    if ($modelo && ! empty($modelo->empresa_id)) {
                        return $this->normalizarObjetoUsuario($modelo);
                    }
                }
            }
        }

        $db = $this->conexionGiro();
        foreach (['taller_usuario_id', 'usuario_taller_id', 'taller_user_id', 'taller_auth_id'] as $key) {
            $uid = $request->session()->get($key);
            if (! empty($uid) && Schema::connection('taller_garantias_conn')->hasTable('usuarios_empresa')) {
                $row = $db->table('usuarios_empresa')->where('id', (int) $uid)->first();
                if ($row && ! empty($row->empresa_id)) {
                    return $this->normalizarObjetoUsuario($row);
                }
            }
        }

        return null;
    }

    public function index(Request $request)
    {
        $usuario = $this->obtenerUsuarioTaller($request);
        if (! $usuario || empty($usuario->empresa_id)) {
            return redirect()->route('taller.computadoras.login');
        }

        if (! $this->tieneAccesoModulo($usuario)) {
            return redirect()->route('taller.computadoras.dashboard')
                ->withErrors(['acceso' => 'Solo Mostrador, Subgerente/Sub-Gerente, Gerente y Propietario tienen acceso a Devoluciones y Garantías.']);
        }

        $empresaId = (int) $usuario->empresa_id;
        $esProp = $this->esPropietario($usuario);
        $puedeAprobarAcc = $this->puedeAprobarAccesorio($usuario);
        $sucursalFijaId = $esProp ? null : $this->resolverSucursalPermitida($request, $usuario, null);

        $db = $this->conexionGiro();
        $sc = Schema::connection('taller_garantias_conn');

        $empresa = $sc->hasTable('empresas')
            ? $db->table('empresas')->where('id', $empresaId)->first()
            : null;
        if (! $empresa && Schema::hasTable('empresas')) {
            $empresa = DB::table('empresas')->where('id', $empresaId)->first();
        }

        $sucursales = $sc->hasTable('sucursales_taller')
            ? $db->table('sucursales_taller')->where('empresa_id', $empresaId)->orderBy('id')->get()
            : collect();

        $almacenes = $sc->hasTable('almacenes_taller')
            ? $db->table('almacenes_taller')->where('empresa_id', $empresaId)->orderBy('id')->get()
            : collect();

        $productos = $sc->hasTable('productos_taller')
            ? $db->table('productos_taller')->where('empresa_id', $empresaId)->orderBy('nombre')->get()
            : collect();

        $ordenesPrevias = $sc->hasTable('ordenes_reparacion')
            ? $db->table('ordenes_reparacion')->where('empresa_id', $empresaId)->orderByDesc('id')->limit(50)->get()
            : collect();

        $filtroSucursal = $esProp
            ? trim((string) $request->query('sucursal_id', ''))
            : (string) ($sucursalFijaId ?? '');
        $filtroTipoAccesorio = trim((string) $request->query('tipo_accesorio', ''));
        $filtroEstadoGarantia = trim((string) $request->query('estado_garantia', ''));

        $qGarantias = $sc->hasTable('garantias_servicio_taller')
            ? $db->table('garantias_servicio_taller')->where('empresa_id', $empresaId)->orderByDesc('id')
            : null;
        if ($qGarantias && $filtroSucursal !== '') {
            $qGarantias->where('sucursal_id', (int) $filtroSucursal);
        }
        if ($qGarantias && $filtroEstadoGarantia !== '') {
            $qGarantias->where('estado_garantia', $filtroEstadoGarantia);
        }
        $garantiasServicio = $qGarantias ? $qGarantias->get() : collect();

        $qAccesorios = $sc->hasTable('devoluciones_garantias_accesorios_taller')
            ? $db->table('devoluciones_garantias_accesorios_taller')->where('empresa_id', $empresaId)->orderByDesc('id')
            : null;
        if ($qAccesorios && $filtroSucursal !== '') {
            $qAccesorios->where('sucursal_id', (int) $filtroSucursal);
        }
        if ($qAccesorios && $filtroTipoAccesorio !== '') {
            $qAccesorios->where('tipo_recepcion', $filtroTipoAccesorio);
        }
        $recepcionesAccesorios = $qAccesorios ? $qAccesorios->get() : collect();
        if ($recepcionesAccesorios->isNotEmpty() && $sc->hasTable('notas_credito_taller')) {
            $ncsPorDev = $db->table('notas_credito_taller')
                ->where('empresa_id', $empresaId)
                ->whereIn('devolucion_accesorio_id', $recepcionesAccesorios->pluck('id')->all())
                ->orderByDesc('id')
                ->get()
                ->keyBy('devolucion_accesorio_id');

            foreach ($recepcionesAccesorios as $accRow) {
                $ncRow = $ncsPorDev->get((int) $accRow->id);
                if ($ncRow) {
                    $accRow->nota_credito_folio = $accRow->nota_credito_folio ?: $ncRow->folio_nota_credito;
                    $accRow->nc_uuid = $ncRow->uuid_fiscal ?? '';
                    $accRow->nc_total = $ncRow->total ?? 0;
                    $accRow->nc_tipo_rel = $ncRow->tipo_relacion_sat ?? '01';
                    $accRow->nc_uso_cfdi = $ncRow->uso_cfdi ?? 'G02';
                    $accRow->nc_rfc = $ncRow->rfc ?? 'XAXX010101000';
                    $accRow->nc_razon_social = $ncRow->razon_social ?? 'PÚBLICO EN GENERAL';
                }
            }
        }

        $mapaSucursales = [];
        foreach ($sucursales as $s) {
            $mapaSucursales[(int) $s->id] = (string) $s->nombre;
        }

        $mapaAlmacenes = [];
        foreach ($almacenes as $a) {
            $mapaAlmacenes[(int) $a->id] = (string) $a->nombre;
        }

        $configInternas = AutogestionTallerController::cargarConfiguracionPorAmbitoUsuario($empresaId, 'internas', isset($usuario->id) ? (int) $usuario->id : null);

        return view('taller_computadoras::garantias_devoluciones', [
            'usuario' => $usuario,
            'empresa' => $empresa,
            'configInternas' => $configInternas,
            'sucursales' => $sucursales,
            'almacenes' => $almacenes,
            'productos' => $productos,
            'ordenesPrevias' => $ordenesPrevias,
            'garantiasServicio' => $garantiasServicio,
            'recepcionesAccesorios' => $recepcionesAccesorios,
            'mapaSucursales' => $mapaSucursales,
            'mapaAlmacenes' => $mapaAlmacenes,
            'estadosGarantiaServicio' => self::ESTADOS_GARANTIA_SERVICIO,
            'filtroSucursal' => $filtroSucursal,
            'filtroTipoAccesorio' => $filtroTipoAccesorio,
            'filtroEstadoGarantia' => $filtroEstadoGarantia,
            'esPropietario' => $esProp,
            'puedeAprobarAccesorio' => $puedeAprobarAcc,
            'sucursalFijaId' => $sucursalFijaId,
        ]);
    }

    public function storeServicio(Request $request)
    {
        $usuario = $this->obtenerUsuarioTaller($request);
        if (! $usuario || empty($usuario->empresa_id)) {
            return redirect()->route('taller.computadoras.login');
        }
        if (! $this->tieneAccesoModulo($usuario)) {
            return redirect()->route('taller.computadoras.dashboard')
                ->withErrors(['acceso' => 'No tienes permiso para registrar garantías de servicio.']);
        }
        $empresaId = (int) $usuario->empresa_id;

        $data = $request->validate([
            'sucursal_id' => ['nullable', 'integer'],
            'almacen_id' => ['nullable', 'integer'],
            'folio_orden_origen' => ['nullable', 'string', 'max:50'],
            'cliente_nombre' => ['required', 'string', 'max:160'],
            'equipo' => ['required', 'string', 'max:180'],
            'serie' => ['nullable', 'string', 'max:120'],
            'estado_garantia' => ['required', 'string', 'in:' . implode(',', self::ESTADOS_GARANTIA_SERVICIO)],
            'motivo_garantia' => ['required', 'string', 'max:2000'],
        ]);

        $db = $this->conexionGiro();
        $solicitada = ! empty($data['sucursal_id']) ? (int) $data['sucursal_id'] : null;
        $sucursalId = $this->resolverSucursalPermitida($request, $usuario, $solicitada);

        $almacenId = ! empty($data['almacen_id']) ? (int) $data['almacen_id'] : null;
        if (! $almacenId && $sucursalId && Schema::connection('taller_garantias_conn')->hasTable('almacenes_taller')) {
            $alm = $db->table('almacenes_taller')->where('empresa_id', $empresaId)->where('sucursal_id', $sucursalId)->first();
            $almacenId = $alm?->id ? (int) $alm->id : null;
        }

        $folio = 'GAR-SRV-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
        $folioOrdenGarantia = 'ORD-GAR-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        $folioOrigenLimpiado = trim((string) ($data['folio_orden_origen'] ?? '')) ?: null;
        $motivoLimpiado = trim((string) $data['motivo_garantia']);
        $clienteLimpiado = trim((string) $data['cliente_nombre']);
        $equipoLimpiado = trim((string) $data['equipo']);
        $serieLimpiada = trim((string) ($data['serie'] ?? '')) ?: null;

        $ordenGarantiaId = null;
        if (Schema::connection('taller_garantias_conn')->hasTable('ordenes_reparacion')) {
            $colsOrd = Schema::connection('taller_garantias_conn')->getColumnListing('ordenes_reparacion');
            $ordOrigen = $folioOrigenLimpiado
                ? $db->table('ordenes_reparacion')->where('empresa_id', $empresaId)->where('folio', $folioOrigenLimpiado)->first()
                : null;

            $payloadOrden = [
                'empresa_id' => $empresaId,
                'sucursal_id' => $sucursalId,
                'almacen_id' => $almacenId,
                'folio' => $folioOrdenGarantia,
                'estado' => $data['estado_garantia'],
                'falla_reportada' => '[GARANTÍA ' . $folio . ($folioOrigenLimpiado ? ' · Origen: ' . $folioOrigenLimpiado : '') . '] ' . $motivoLimpiado,
                'cliente_nombre' => $clienteLimpiado,
                'equipo' => $equipoLimpiado,
                'serie' => $serieLimpiada,
                'servicio' => 'Atención por garantía (' . $folio . ')',
                'falla' => $motivoLimpiado,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if (in_array('cliente_id', $colsOrd, true) && $ordOrigen && ! empty($ordOrigen->cliente_id)) {
                $payloadOrden['cliente_id'] = (int) $ordOrigen->cliente_id;
            }
            if (in_array('cliente_correo', $colsOrd, true) && $ordOrigen && ! empty($ordOrigen->cliente_correo)) {
                $payloadOrden['cliente_correo'] = $ordOrigen->cliente_correo;
            }
            if (in_array('equipo_id', $colsOrd, true) && $ordOrigen && ! empty($ordOrigen->equipo_id)) {
                $payloadOrden['equipo_id'] = (int) $ordOrigen->equipo_id;
            }
            if (in_array('tipo_equipo', $colsOrd, true)) {
                $payloadOrden['tipo_equipo'] = $ordOrigen->tipo_equipo ?? 'Equipo de cómputo';
            }
            if (in_array('historial', $colsOrd, true)) {
                $payloadOrden['historial'] = json_encode([[
                    'fecha' => now()->format('Y-m-d H:i'),
                    'estado' => $data['estado_garantia'],
                    'autor' => (string) ($usuario->name ?? 'Usuario'),
                    'detalle' => "Recepción por garantía {$folio}" . ($folioOrigenLimpiado ? " (orden origen {$folioOrigenLimpiado})" : "") . ". Motivo: {$motivoLimpiado}",
                ]], JSON_UNESCAPED_UNICODE);
            }
            if (in_array('actualizado_en', $colsOrd, true)) {
                $payloadOrden['actualizado_en'] = now()->format('Y-m-d H:i');
            }

            $filtradaOrden = array_intersect_key($payloadOrden, array_flip($colsOrd));
            $ordenGarantiaId = (int) $db->table('ordenes_reparacion')->insertGetId($filtradaOrden);
        }

        $insertGar = [
            'empresa_id' => $empresaId,
            'sucursal_id' => $sucursalId,
            'almacen_id' => $almacenId,
            'folio_garantia' => $folio,
            'folio_orden_origen' => $folioOrigenLimpiado,
            'cliente_nombre' => $clienteLimpiado,
            'equipo' => $equipoLimpiado,
            'serie' => $serieLimpiada,
            'estado_garantia' => $data['estado_garantia'],
            'es_garantia_servicio' => true,
            'motivo_garantia' => $motivoLimpiado,
            'seguimiento_garantia' => now()->format('Y-m-d H:i') . ' - ' . $data['estado_garantia'] . ' · Orden: ' . $folioOrdenGarantia . ' (' . ($usuario->name ?? 'Usuario') . ')',
            'usuario_id' => (int) ($usuario->id ?? 0),
            'created_at' => now(),
            'updated_at' => now(),
        ];

        $colsGar = Schema::connection('taller_garantias_conn')->getColumnListing('garantias_servicio_taller');
        if ($ordenGarantiaId) {
            foreach (['orden_id', 'orden_garantia_id', 'folio_orden_garantia'] as $colGarOrd) {
                if (in_array($colGarOrd, $colsGar, true)) {
                    $insertGar[$colGarOrd] = $colGarOrd === 'folio_orden_garantia' ? $folioOrdenGarantia : $ordenGarantiaId;
                }
            }
        }

        $db->table('garantias_servicio_taller')->insert(array_intersect_key($insertGar, array_flip($colsGar)));

        return redirect()
            ->route('taller.computadoras.garantias', ['sucursal_id' => $this->esPropietario($usuario) ? $request->input('filtro_sucursal', '') : (string) $sucursalId])
            ->with('success', "Garantía por servicio {$folio} registrada en sucursal y enviada a Órdenes solicitadas bajo folio {$folioOrdenGarantia}.");
    }

    public function actualizarEstadoServicio(Request $request, int $garantiaId)
    {
        $usuario = $this->obtenerUsuarioTaller($request);
        if (! $usuario || empty($usuario->empresa_id)) {
            return redirect()->route('taller.computadoras.login');
        }
        if (! $this->tieneAccesoModulo($usuario)) {
            return redirect()->route('taller.computadoras.dashboard')
                ->withErrors(['acceso' => 'No tienes permiso para actualizar garantías de servicio.']);
        }
        $empresaId = (int) $usuario->empresa_id;

        $data = $request->validate([
            'estado_garantia' => ['required', 'string', 'in:' . implode(',', self::ESTADOS_GARANTIA_SERVICIO)],
            'nota_seguimiento' => ['nullable', 'string', 'max:1000'],
        ]);

        $db = $this->conexionGiro();
        $row = $db->table('garantias_servicio_taller')
            ->where('id', $garantiaId)
            ->where('empresa_id', $empresaId)
            ->first();

        if (! $row) {
            return back()->withErrors(['garantia' => 'No se encontro la garantia de servicio solicitada.']);
        }

        $sucFija = $this->resolverSucursalPermitida($request, $usuario, null);
        if (! $this->esPropietario($usuario) && $sucFija && (int) $row->sucursal_id !== (int) $sucFija) {
            return back()->withErrors(['garantia' => 'Solo puedes gestionar garantías de tu propia sucursal.']);
        }

        $linea = now()->format('Y-m-d H:i') . ' - ' . $data['estado_garantia'];
        if (! empty($data['nota_seguimiento'])) {
            $linea .= ': ' . trim((string) $data['nota_seguimiento']);
        }
        $bitacora = trim((string) ($row->seguimiento_garantia ?? ''));
        $bitacora = $bitacora !== '' ? ($bitacora . "\n" . $linea) : $linea;

        $db->table('garantias_servicio_taller')
            ->where('id', $garantiaId)
            ->update([
                'estado_garantia' => $data['estado_garantia'],
                'seguimiento_garantia' => $bitacora,
                'updated_at' => now(),
            ]);

        return back()->with('success', "Estado de {$row->folio_garantia} actualizado a '{$data['estado_garantia']}'.");
    }

    public function storeAccesorio(Request $request)
    {
        $usuario = $this->obtenerUsuarioTaller($request);
        if (! $usuario || empty($usuario->empresa_id)) {
            return redirect()->route('taller.computadoras.login');
        }
        if (! $this->tieneAccesoModulo($usuario)) {
            return redirect()->route('taller.computadoras.dashboard')
                ->withErrors(['acceso' => 'No tienes permiso para recepcionar accesorios.']);
        }
        $empresaId = (int) $usuario->empresa_id;

        $data = $request->validate([
            'tipo_recepcion' => ['required', 'string', 'in:garantia_defecto,devolucion_sin_abrir'],
            'sucursal_id' => ['nullable', 'integer'],
            'almacen_id' => ['nullable', 'integer'],
            'producto_id' => ['nullable', 'integer'],
            'accesorio_nombre' => ['required', 'string', 'max:180'],
            'sku' => ['required', 'string', 'max:80'],
            'cantidad' => ['required', 'integer', 'min:1', 'max:9999'],
            'folio_referencia' => ['required', 'string', 'max:60'],
            'modalidad_resolucion' => ['nullable', 'string', 'in:reembolso_efectivo,credito_tienda,cambio_mismo_articulo,cambio_menor_valor,cambio_mayor_valor'],
            'destino_diferencia' => ['nullable', 'string', 'in:efectivo,credito_tienda,cobro_pos'],
            'monto_diferencia' => ['nullable', 'numeric', 'min:0'],
            'articulo_reemplazo' => ['nullable', 'string', 'max:180'],
            'emitir_nota_credito' => ['nullable'],
            'cliente_nombre' => ['nullable', 'string', 'max:160'],
            'motivo' => ['nullable', 'string', 'max:1500'],
        ]);

        $db = $this->conexionGiro();
        $sc = Schema::connection('taller_garantias_conn');

        $solicitada = ! empty($data['sucursal_id']) ? (int) $data['sucursal_id'] : null;
        $sucursalId = $this->resolverSucursalPermitida($request, $usuario, $solicitada);

        $almacenId = ! empty($data['almacen_id']) ? (int) $data['almacen_id'] : null;
        if (! $almacenId && $sucursalId && $sc->hasTable('almacenes_taller')) {
            $alm = $db->table('almacenes_taller')->where('empresa_id', $empresaId)->where('sucursal_id', $sucursalId)->first();
            $almacenId = $alm?->id ? (int) $alm->id : null;
        }

        $sku = trim((string) ($data['sku'] ?? ''));
        $nombreAccesorio = trim((string) $data['accesorio_nombre']);
        $productoResueltoId = ! empty($data['producto_id']) ? (int) $data['producto_id'] : null;

        if ($sc->hasTable('productos_taller')) {
            $prod = null;
            if ($productoResueltoId) {
                $prod = $db->table('productos_taller')->where('id', $productoResueltoId)->where('empresa_id', $empresaId)->first();
            }
            if (! $prod && $nombreAccesorio !== '') {
                $prod = $db->table('productos_taller')->where('empresa_id', $empresaId)->where('nombre', $nombreAccesorio)->first();
            }
            if (! $prod && $sku !== '') {
                $prod = $db->table('productos_taller')->where('empresa_id', $empresaId)->where('sku', $sku)->first();
            }
            if ($prod) {
                $productoResueltoId = (int) $prod->id;
                if ($nombreAccesorio === '') {
                    $nombreAccesorio = (string) $prod->nombre;
                }
                if (! empty($prod->sku)) {
                    $sku = (string) $prod->sku;
                }
            }
        }

        $folioVentaReq = trim((string) $data['folio_referencia']);
        $notaCreditoPorDefecto = $request->has('emitir_nota_credito') ? $request->boolean('emitir_nota_credito') : true;
        $tieneFacturaVenta = false;

        try {
            if ($sc->hasTable('ventas_taller')) {
                $ventaRef = $db->table('ventas_taller')
                    ->where('empresa_id', $empresaId)
                    ->where('folio', $folioVentaReq)
                    ->first();
                if ($ventaRef && ((int) ($ventaRef->requiere_factura ?? 0) === 1 || ! empty($ventaRef->factura_folio ?? $ventaRef->cfdi_uuid ?? ''))) {
                    $tieneFacturaVenta = true;
                }
            }
        } catch (\Throwable) {
        }

        $motivoTexto = trim((string) ($data['motivo'] ?? ''));
        if ($notaCreditoPorDefecto && $tieneFacturaVenta && ! str_contains(mb_strtolower($motivoTexto), 'nota de crédito') && ! str_contains(mb_strtolower($motivoTexto), 'nota de credito')) {
            $etiquetaNc = "Nota de crédito por defecto (venta facturada {$folioVentaReq})";
            $motivoTexto = $motivoTexto !== '' ? ($etiquetaNc . ' · ' . $motivoTexto) : $etiquetaNc;
        }

        $esDefecto = $data['tipo_recepcion'] === 'garantia_defecto';
        $banderaItem = $esDefecto ? 'GARANTIA POR DEFECTO' : 'DEVOLUCION SIN ABRIR';
        $folio = ($esDefecto ? 'GAR-ACC-' : 'DEV-ACC-') . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));

        $requiereAprobacion = ! $this->puedeAprobarAccesorio($usuario);
        $estadoAprobacion = $requiereAprobacion ? 'Pendiente de aceptación' : 'Aceptada';

        $devAccId = $db->table('devoluciones_garantias_accesorios_taller')->insertGetId([
            'empresa_id' => $empresaId,
            'sucursal_id' => $sucursalId,
            'almacen_id' => $almacenId,
            'folio_recepcion' => $folio,
            'tipo_recepcion' => $data['tipo_recepcion'],
            'es_garantia_devolucion' => true,
            'bandera_item' => $banderaItem,
            'producto_id' => $productoResueltoId,
            'accesorio_nombre' => $nombreAccesorio,
            'sku' => $sku !== '' ? $sku : null,
            'cantidad' => (int) $data['cantidad'],
            'folio_referencia' => $folioVentaReq,
            'cliente_nombre' => trim((string) ($data['cliente_nombre'] ?? '')) ?: null,
            'motivo' => $motivoTexto !== '' ? $motivoTexto : null,
            'estado_recepcion' => $estadoAprobacion,
            'estado_aprobacion' => $estadoAprobacion,
            'aprobado_por_id' => $requiereAprobacion ? null : (int) ($usuario->id ?? 0),
            'aprobado_por_nombre' => $requiereAprobacion ? null : (string) ($usuario->name ?? 'Usuario'),
            'aprobada_at' => $requiereAprobacion ? null : now(),
            'usuario_id' => (int) ($usuario->id ?? 0),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $ncGenerada = null;
        try {
            $ncGenerada = FacturacionTallerController::emitirNotaCreditoPorDevolucion([
                'empresa_id' => $empresaId,
                'sucursal_id' => $sucursalId,
                'devolucion_accesorio_id' => $devAccId,
                'folio_devolucion' => $folio,
                'folio_venta' => $folioVentaReq,
                'sku' => $sku,
                'concepto' => $nombreAccesorio,
                'cantidad' => (int) $data['cantidad'],
                'cliente_nombre' => trim((string) ($data['cliente_nombre'] ?? '')),
            ]);
        } catch (\Throwable) {
        }

        $modalidadRes = trim((string) ($data['modalidad_resolucion'] ?? 'reembolso_efectivo'));
        $destinoDifRes = trim((string) ($data['destino_diferencia'] ?? ''));
        $montoDifRes = round((float) ($data['monto_diferencia'] ?? 0), 2);
        $artReemplazoRes = trim((string) ($data['articulo_reemplazo'] ?? ''));

        $db->table('devoluciones_garantias_accesorios_taller')
            ->where('id', $devAccId)
            ->update([
                'modalidad_resolucion' => $modalidadRes,
                'monto_diferencia' => $montoDifRes,
                'destino_diferencia' => $destinoDifRes !== '' ? $destinoDifRes : null,
                'articulo_reemplazo' => $artReemplazoRes !== '' ? $artReemplazoRes : null,
                'updated_at' => now(),
            ]);

        $resCredito = ['credito_guardado' => false, 'sin_registro' => false];
        if ($ncGenerada) {
            try {
                $resCredito = FacturacionTallerController::registrarResolucionCreditoDevolucion([
                    'empresa_id' => $empresaId,
                    'cliente_nombre' => trim((string) ($data['cliente_nombre'] ?? '')),
                    'folio_nota_credito' => (string) $ncGenerada->folio_nota_credito,
                    'folio_devolucion' => $folio,
                    'folio_venta' => $folioVentaReq,
                    'modalidad' => $modalidadRes,
                    'destino_diferencia' => $destinoDifRes,
                    'monto_base' => (float) ($ncGenerada->total ?? 0),
                    'monto_diferencia' => $montoDifRes,
                ]);
            } catch (\Throwable) {
            }
        }

        $textoNcMsg = $ncGenerada ? " · Nota de crédito {$ncGenerada->folio_nota_credito} generada." : '';
        if (! empty($resCredito['sin_registro']) && ($modalidadRes === 'credito_tienda' || $destinoDifRes === 'credito_tienda')) {
            $textoNcMsg .= ' Aviso: cliente sin registro (público en general); no se acumuló crédito en tienda, resuelva con artículo en el acto.';
        } elseif (! empty($resCredito['credito_guardado'])) {
            $textoNcMsg .= ' Saldo a favor abonado al cliente en tienda.';
        }

        $msg = $requiereAprobacion
            ? "Recepción de accesorio {$folio} registrada{$textoNcMsg} Queda pendiente de aceptación por Subgerente/Sub-Gerente, Gerente o Propietario."
            : "Accesorio recepcionado bajo {$folio} ({$banderaItem}){$textoNcMsg}";

        return redirect()
            ->route('taller.computadoras.garantias', ['sucursal_id' => $this->esPropietario($usuario) ? $request->input('filtro_sucursal', '') : (string) $sucursalId])
            ->with('success', $msg);
    }

    public function aceptarAccesorio(Request $request, int $accesorioId)
    {
        $usuario = $this->obtenerUsuarioTaller($request);
        if (! $usuario || empty($usuario->empresa_id)) {
            return redirect()->route('taller.computadoras.login');
        }
        if (! $this->puedeAprobarAccesorio($usuario)) {
            return back()->withErrors(['accesorio' => 'Solo Subgerente/Sub-Gerente, Gerente o Propietario pueden aceptar la devolución o garantía del accesorio.']);
        }

        $empresaId = (int) $usuario->empresa_id;
        $db = $this->conexionGiro();
        $row = $db->table('devoluciones_garantias_accesorios_taller')
            ->where('id', $accesorioId)
            ->where('empresa_id', $empresaId)
            ->first();

        if (! $row) {
            return back()->withErrors(['accesorio' => 'No se encontró la recepción de accesorio solicitada.']);
        }

        $sucFija = $this->resolverSucursalPermitida($request, $usuario, null);
        if (! $this->esPropietario($usuario) && $sucFija && (int) $row->sucursal_id !== (int) $sucFija) {
            return back()->withErrors(['accesorio' => 'Solo puedes aceptar devoluciones de accesorios de tu propia sucursal.']);
        }

        $db->table('devoluciones_garantias_accesorios_taller')
            ->where('id', $accesorioId)
            ->update([
                'estado_aprobacion' => 'Aceptada',
                'estado_recepcion' => 'Aceptada',
                'aprobado_por_id' => (int) ($usuario->id ?? 0),
                'aprobado_por_nombre' => (string) ($usuario->name ?? 'Usuario'),
                'aprobada_at' => now(),
                'updated_at' => now(),
            ]);

        $scAcc = Schema::connection('taller_garantias_conn');
        $almacenDestinoId = ! empty($row->almacen_id) ? (int) $row->almacen_id : null;
        if (! $almacenDestinoId && ! empty($row->sucursal_id) && $scAcc->hasTable('almacenes_taller')) {
            $almRow = $db->table('almacenes_taller')
                ->where('empresa_id', $empresaId)
                ->where('sucursal_id', (int) $row->sucursal_id)
                ->orderBy('id')
                ->first();
            $almacenDestinoId = $almRow?->id ? (int) $almRow->id : null;
        }

        $productoId = ! empty($row->producto_id) ? (int) $row->producto_id : null;
        if (! $productoId && $scAcc->hasTable('productos_taller')) {
            $qProd = $db->table('productos_taller')->where('empresa_id', $empresaId);
            if (! empty($row->sku)) {
                $pFound = (clone $qProd)->where('sku', $row->sku)->first();
            } else {
                $pFound = (clone $qProd)->where('nombre', $row->accesorio_nombre)->first();
            }
            $productoId = $pFound?->id ? (int) $pFound->id : null;
        }

        if ($almacenDestinoId && $productoId && $scAcc->hasTable('movimientos_inventario_taller') && $scAcc->hasTable('existencias_almacen_taller')) {
            $cantMov = (float) ($row->cantidad ?? 1);
            $extActual = $db->table('existencias_almacen_taller')
                ->where('empresa_id', $empresaId)
                ->where('almacen_id', $almacenDestinoId)
                ->where('producto_id', $productoId)
                ->first();

            $extAnt = $extActual ? (float) $extActual->cantidad : 0.0;
            $extNueva = $extAnt + $cantMov;
            $costoUnit = $extActual && isset($extActual->costo_promedio) ? (float) $extActual->costo_promedio : 0.0;

            if ($extActual) {
                $db->table('existencias_almacen_taller')
                    ->where('id', $extActual->id)
                    ->update([
                        'cantidad' => $extNueva,
                        'updated_at' => now(),
                    ]);
            } else {
                $db->table('existencias_almacen_taller')->insert([
                    'empresa_id' => $empresaId,
                    'almacen_id' => $almacenDestinoId,
                    'producto_id' => $productoId,
                    'cantidad' => $extNueva,
                    'cantidad_reservada' => 0,
                    'costo_promedio' => $costoUnit,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $refTipo = ($row->tipo_recepcion ?? '') === 'devolucion_sin_abrir' ? 'devolucion_sin_abrir' : 'garantia_defecto';
            $etiquetaTipo = $refTipo === 'devolucion_sin_abrir' ? 'Devolución sin abrir' : 'Garantía por defecto';
            $motivoMov = "[{$etiquetaTipo}] Recepción {$row->folio_recepcion}" . (! empty($row->motivo) ? ': ' . $row->motivo : '');

            $db->table('movimientos_inventario_taller')->insert([
                'empresa_id' => $empresaId,
                'almacen_id' => $almacenDestinoId,
                'producto_id' => $productoId,
                'grupo_id' => (string) \Illuminate\Support\Str::uuid(),
                'folio' => 'ENT-' . $row->folio_recepcion,
                'tipo' => 'entrada',
                'cantidad' => $cantMov,
                'existencia_anterior' => $extAnt,
                'existencia_nueva' => $extNueva,
                'costo_unitario' => $costoUnit,
                'referencia_tipo' => $refTipo,
                'referencia_id' => (int) $row->id,
                'motivo' => $motivoMov,
                'usuario_id' => (int) ($usuario->id ?? 0),
                'ocurrido_at' => now(),
                'created_at' => now(),
            ]);
        }

        return back()->with('success', "Devolución/garantía de accesorio {$row->folio_recepcion} aceptada por {$usuario->name} e integrada al inventario.");
    }
}
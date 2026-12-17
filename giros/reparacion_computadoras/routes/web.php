<?php

/**
 * ============================================================================
 * Rutas y Bootstrap del Módulo de Reparación de Computadoras
 * — ERP Multitenant
 * ============================================================================
 * Registra el namespace de vistas, carga controladores, modelos, middleware
 * y servicios del giro, e incluye los grupos de rutas HTTP bajo el prefijo
 * `giros/reparacion-computadoras`:
 * - Registro de vistas (`taller_computadoras`) y carga de dependencias.
 * - Imports de controladores, middleware y fachadas/clases de soporte.
 * - Autenticación de usuarios del taller, panel operativo, órdenes, POS,
 *   correos por sucursal, inventario y cambio de contraseña temporal.
 * - Vista pública del taller (`publica`) y portal/acceso de clientes.
 * - Autogestión de apariencia, carrusel, servicios, promociones, descuentos y
 *   combos POS, además de la inclusión de `inventario.php`.
 */

if (is_dir(__DIR__ . '/../views')) {
    View::replaceNamespace('taller_computadoras', [__DIR__ . '/../views']);
}

// ------------------------------------------------------------------------
// Carga de controladores, middleware, modelos y servicios del módulo
// ------------------------------------------------------------------------

require_once __DIR__ . '/../controllers/AutogestionTallerController.php';
require_once __DIR__ . '/../controllers/ClienteTallerController.php';
require_once __DIR__ . '/../controllers/PublicaTallerController.php';
require_once __DIR__ . '/../models/UsuarioTaller.php';
require_once __DIR__ . '/../middleware/AutenticadoTaller.php';
require_once __DIR__ . '/../controllers/LoginTallerController.php';
require_once __DIR__ . '/../controllers/DashboardTallerController.php';
require_once __DIR__ . '/../controllers/OrdenesTallerController.php';
require_once __DIR__ . '/../controllers/PosTallerController.php';
require_once __DIR__ . '/../controllers/ReportesTallerController.php';
require_once __DIR__ . '/../controllers/FacturacionTallerController.php';
require_once __DIR__ . '/../controllers/CambioPasswordTemporalTallerController.php';
require_once __DIR__ . '/../controllers/CorreosSucursalTallerController.php';
require_once __DIR__ . '/../controllers/GarantiasDevolucionesTallerController.php';

// Cargar trait base de conexión y modelos/servicios del giro
$traitReparacion = __DIR__ . '/../models/UsaConexionTallerReparacion.php';
if (file_exists($traitReparacion)) {
    require_once $traitReparacion;
}
foreach (glob(__DIR__ . '/../models/*.php') ?: [] as $modeloArchivo) {
    require_once $modeloArchivo;
}
foreach (glob(__DIR__ . '/../services/*.php') ?: [] as $servicioArchivo) {
    require_once $servicioArchivo;
}

require_once __DIR__ . '/../controllers/AlmacenesTallerController.php';
require_once __DIR__ . '/../controllers/InventarioTallerController.php';

use Giros\ReparacionComputadoras\Controllers\AlmacenesTallerController;
use Giros\ReparacionComputadoras\Controllers\AutogestionTallerController;
use Giros\ReparacionComputadoras\Controllers\CambioPasswordTemporalTallerController;
use Giros\ReparacionComputadoras\Controllers\ClienteTallerController;
use Giros\ReparacionComputadoras\Controllers\CorreosSucursalTallerController;
use Giros\ReparacionComputadoras\Controllers\GarantiasDevolucionesTallerController;
use Giros\ReparacionComputadoras\Controllers\DashboardTallerController;
use Giros\ReparacionComputadoras\Controllers\InventarioTallerController;
use Giros\ReparacionComputadoras\Controllers\LoginTallerController;
use Giros\ReparacionComputadoras\Controllers\OrdenesTallerController;
use Giros\ReparacionComputadoras\Controllers\PosTallerController;
use Giros\ReparacionComputadoras\Controllers\ReportesTallerController;
use Giros\ReparacionComputadoras\Controllers\TurnosCajaTallerController;
use Giros\ReparacionComputadoras\Controllers\FacturacionTallerController;
use Giros\ReparacionComputadoras\Controllers\PublicaTallerController;
use Giros\ReparacionComputadoras\Middleware\AutenticadoTaller;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;

// ------------------------------------------------------------------------
// Rutas de acceso, operación interna, POS, inventario y contraseña temporal
// ------------------------------------------------------------------------

Route::middleware('web')->prefix('giros/reparacion-computadoras')->group(function () {
    // Login del taller
    Route::get('/login', [LoginTallerController::class, 'showLogin'])
        ->name('taller.computadoras.login');
    Route::post('/login', [LoginTallerController::class, 'login'])
        ->name('taller.computadoras.login.submit');

    // Rutas autenticadas del taller
    Route::middleware(AutenticadoTaller::class)->group(function () {
        // Dashboard y órdenes de reparación
        Route::get('/', [DashboardTallerController::class, 'index'])
            ->name('taller.computadoras.dashboard');
        Route::get('/ordenes', [OrdenesTallerController::class, 'index'])
            ->name('taller.computadoras.ordenes');
        Route::get('/ordenes/{folio}', [OrdenesTallerController::class, 'ver'])
            ->name('taller.computadoras.ordenes.ver');
        Route::post('/ordenes/{folio}/actualizar', [OrdenesTallerController::class, 'actualizar'])
            ->name('taller.computadoras.ordenes.actualizar');
        Route::post('/ordenes/{folio}/tomar', [OrdenesTallerController::class, 'tomarServicio'])
            ->name('taller.computadoras.ordenes.tomar');

        // Punto de venta (POS)
        Route::get('/pos', [PosTallerController::class, 'index'])
            ->name('taller.computadoras.pos');
        Route::post('/pos', [PosTallerController::class, 'store'])
            ->name('taller.computadoras.pos.store');
Route::post('/pos/sincronizar-offline', [PosTallerController::class, 'sincronizarOffline'])
    ->name('taller.computadoras.pos.sincronizar.offline');
Route::get('/ping-servidor', fn () => response()->json(['ok' => true, 'ts' => now()->toIso8601String()]))->name('taller.computadoras.ping');
        Route::post('/pos/ordenes/{folio}/recibir', [PosTallerController::class, 'recibirOrden'])
            ->name('taller.computadoras.pos.ordenes.recibir');
        Route::get('/pos/ticket/{ventaId}/termico', [PosTallerController::class, 'ticketTermico'])
            ->name('taller.computadoras.pos.ticket.termico');
        Route::post('/pos/turnos/abrir', [TurnosCajaTallerController::class, 'abrirTurno'])
            ->name('taller.computadoras.pos.turnos.abrir');
        Route::post('/pos/turnos/{turnoId}/conteo', [TurnosCajaTallerController::class, 'completarConteoTurno'])
            ->name('taller.computadoras.pos.turnos.conteo');
        Route::post('/pos/cortes', [TurnosCajaTallerController::class, 'generarCorte'])
            ->name('taller.computadoras.pos.cortes.store');
        Route::get('/pos/cortes/{corteId}/ticket', [TurnosCajaTallerController::class, 'ticketCorte'])
            ->name('taller.computadoras.pos.corte.ticket');
        Route::post('/pos/ventas/{ventaId}/asignar-turno', [TurnosCajaTallerController::class, 'asignarTurnoVenta'])
            ->name('taller.computadoras.pos.ventas.asignar.turno');



        // Devoluciones y garantías (servicio y accesorios)
        Route::get('/garantias-devoluciones', [GarantiasDevolucionesTallerController::class, 'index'])
            ->name('taller.computadoras.garantias');
        Route::post('/garantias-devoluciones/servicio', [GarantiasDevolucionesTallerController::class, 'storeServicio'])
            ->name('taller.computadoras.garantias.servicio.store');
        Route::post('/garantias-devoluciones/servicio/{garantiaId}/estado', [GarantiasDevolucionesTallerController::class, 'actualizarEstadoServicio'])
            ->name('taller.computadoras.garantias.servicio.estado');
        Route::post('/garantias-devoluciones/accesorios', [GarantiasDevolucionesTallerController::class, 'storeAccesorio'])
            ->name('taller.computadoras.garantias.accesorio.store');
        Route::post('/garantias-devoluciones/accesorios/{accesorioId}/aceptar', [GarantiasDevolucionesTallerController::class, 'aceptarAccesorio'])
            ->name('taller.computadoras.garantias.accesorios.aceptar');

        Route::get('/notas-credito', [FacturacionTallerController::class, 'historialNotasCredito'])
            ->name('taller.computadoras.notas.credito');

        // Correos por sucursal
        Route::get('/correos-sucursales', [CorreosSucursalTallerController::class, 'index'])
            ->name('taller.computadoras.correos');
        Route::post('/correos-sucursales/{usuarioId}', [CorreosSucursalTallerController::class, 'actualizar'])
            ->name('taller.computadoras.correos.actualizar');

        // Vistas por sección del módulo de inventario
        Route::get('/inventario', [InventarioTallerController::class, 'index'])
            ->name('taller.computadoras.inventario');
        Route::get('/inventario/sucursales', [InventarioTallerController::class, 'index'])
            ->defaults('seccion', 'sucursales')
            ->name('taller.computadoras.inventario.sucursales');
        Route::get('/inventario/entradas', [InventarioTallerController::class, 'index'])
            ->defaults('seccion', 'entradas')
            ->name('taller.computadoras.inventario.entradas');
        Route::get('/inventario/movimientos', [InventarioTallerController::class, 'index'])
            ->defaults('seccion', 'movimientos')
            ->name('taller.computadoras.inventario.movimientos');
        Route::get('/inventario/salidas-ajustes', [InventarioTallerController::class, 'index'])
            ->defaults('seccion', 'salidas_ajustes')
            ->name('taller.computadoras.inventario.salidas_ajustes');
        Route::get('/inventario/traspasos', [InventarioTallerController::class, 'index'])
            ->defaults('seccion', 'traspasos')
            ->name('taller.computadoras.inventario.traspasos');
        Route::get('/inventario/existencias', [InventarioTallerController::class, 'index'])
            ->defaults('seccion', 'existencias')
            ->name('taller.computadoras.inventario.existencias');

        // Cierre de sesión y cambio de contraseña temporal
        
    Route::get('/evidencias/{folio}/{etapa}/{archivo}', function (string $folio, string $etapa, string $archivo) {
        $folioLimpio = preg_replace('/[^A-Za-z0-9_-]/', '_', $folio) ?: 'orden';
        $etapaLimpia = preg_replace('/[^a-z0-9_-]/', '_', strtolower($etapa)) ?: 'evidencia';
        $archivoLimpio = basename($archivo);
        $abs = storage_path("app/giros/reparacion_computadoras/evidencias/{$folioLimpio}/{$etapaLimpia}/{$archivoLimpio}");
        if (! is_file($abs)) {
            abort(404);
        }
        return response()->file($abs);
    })->where('archivo', '[^/]+')->name('taller.computadoras.evidencias.ver');

        Route::post('/logout', [LoginTallerController::class, 'logout'])
            ->name('taller.computadoras.logout');
        Route::get('/logout', [LoginTallerController::class, 'logout']);
        Route::get('/cambiar-password-temporal', [CambioPasswordTemporalTallerController::class, 'show'])
            ->name('taller.computadoras.password.temporal');
        Route::post('/cambiar-password-temporal', [CambioPasswordTemporalTallerController::class, 'update'])
            ->name('taller.computadoras.password.temporal.guardar');
    });
});

// ------------------------------------------------------------------------
// Rutas públicas del taller y portal de clientes
// ------------------------------------------------------------------------

Route::middleware('web')->prefix('giros/reparacion-computadoras')->group(function () {
    Route::get('/publica', [PublicaTallerController::class, 'show'])
        ->name('taller.computadoras.publica');
    Route::get('/publica/{slug}', [PublicaTallerController::class, 'show'])
        ->name('taller.computadoras.publica.slug');
});

Route::middleware('web')->prefix('giros/reparacion-computadoras')->group(function () {
    Route::get('/cliente/acceso', [ClienteTallerController::class, 'mostrarAcceso'])
        ->defaults('modo', 'login')
        ->name('taller.computadoras.cliente.acceso');
    Route::get('/cliente/login', [ClienteTallerController::class, 'mostrarAcceso'])
        ->defaults('modo', 'login')
        ->name('taller.computadoras.cliente.login');
    Route::post('/cliente/login', [ClienteTallerController::class, 'iniciarSesion'])
        ->name('taller.computadoras.cliente.login.store');
    Route::get('/cliente/registro', [ClienteTallerController::class, 'mostrarAcceso'])
        ->defaults('modo', 'registro')
        ->name('taller.computadoras.cliente.registro');
    Route::post('/cliente/registro', [ClienteTallerController::class, 'registrar'])
        ->name('taller.computadoras.cliente.registro.store');
    Route::post('/cliente/logout', [ClienteTallerController::class, 'cerrarSesion'])
        ->name('taller.computadoras.cliente.logout');
    Route::get('/cliente', [ClienteTallerController::class, 'portal'])
        ->name('taller.computadoras.cliente.portal');
    Route::post('/cliente/equipos', [ClienteTallerController::class, 'registrarEquipoYOrden'])
        ->name('taller.computadoras.cliente.equipos.store');
    Route::post('/cliente/ordenes/{ordenId}/autorizar', [ClienteTallerController::class, 'autorizarOrden'])
        ->name('taller.computadoras.cliente.ordenes.autorizar');
        Route::post('/cliente/datos-facturacion', [ClienteTallerController::class, 'guardarDatosFacturacion'])
            ->name('taller.computadoras.cliente.facturacion.guardar');
});

// ------------------------------------------------------------------------
// Rutas de autogestión del taller, inventario extendido y reglas/combos POS
// ------------------------------------------------------------------------

Route::middleware(['web', AutenticadoTaller::class])->prefix('giros/reparacion-computadoras')->group(function () {
    Route::get('/autogestion', [AutogestionTallerController::class, 'edit'])
        ->name('taller.computadoras.autogestion');
    Route::post('/autogestion/general', [AutogestionTallerController::class, 'updateGeneral'])
        ->name('taller.computadoras.autogestion.general');
    Route::post('/autogestion/carrusel/config', [AutogestionTallerController::class, 'actualizarCarruselConfig'])
        ->name('taller.computadoras.autogestion.carrusel.config');
    Route::post('/autogestion/imagenes', [AutogestionTallerController::class, 'agregarImagen'])
        ->name('taller.computadoras.autogestion.imagenes.store');
    Route::delete('/autogestion/imagenes/{imagenId}', [AutogestionTallerController::class, 'eliminarImagen'])
        ->name('taller.computadoras.autogestion.imagenes.destroy');
    Route::post('/autogestion/servicios', [AutogestionTallerController::class, 'agregarServicio'])
        ->name('taller.computadoras.autogestion.servicios.store');
    Route::delete('/autogestion/servicios/{indice}', [AutogestionTallerController::class, 'eliminarServicio'])
        ->name('taller.computadoras.autogestion.servicios.destroy');
    Route::post('/autogestion/promociones', [AutogestionTallerController::class, 'agregarPromocion'])
        ->name('taller.computadoras.autogestion.promociones.store');
    Route::delete('/autogestion/promociones/{indice}', [AutogestionTallerController::class, 'eliminarPromocion'])
        ->name('taller.computadoras.autogestion.promociones.destroy');
});

require_once __DIR__ . '/inventario.php';

Route::middleware(['web', AutenticadoTaller::class])->prefix('giros/reparacion-computadoras')->group(function () {
    Route::post('/autogestion/descuentos-pos', [AutogestionTallerController::class, 'guardarReglasDescuentoPos'])->name('taller.computadoras.autogestion.descuentos.pos.store');
    Route::match(['put', 'patch'], '/autogestion/combos-pos/{comboId}', [AutogestionTallerController::class, 'actualizarComboPos'])->name('taller.computadoras.autogestion.combos.pos.update');
    Route::delete('/autogestion/combos-pos/{comboId}', [AutogestionTallerController::class, 'eliminarComboPos'])->name('taller.computadoras.autogestion.combos.pos.destroy');
});


// Módulo de Facturación (POS + Página Principal/Portal + QR)
Route::middleware(['web', AutenticadoTaller::class])->prefix('giros/reparacion-computadoras')->group(function () {
    Route::post('/pos/facturar', [FacturacionTallerController::class, 'facturarDesdePos'])
        ->name('taller.computadoras.pos.facturar');
});

Route::middleware('web')->prefix('giros/reparacion-computadoras')->group(function () {
    Route::get('/facturacion', [FacturacionTallerController::class, 'portalPublico'])
        ->name('taller.computadoras.facturacion.portal');
        Route::get('/facturacion/buscar-rfc', [FacturacionTallerController::class, 'buscarRfcPublico'])
            ->name('taller.computadoras.publica.facturacion.buscar_rfc');
    Route::post('/facturacion', [FacturacionTallerController::class, 'procesarDesdePortal'])
        ->name('taller.computadoras.facturacion.portal.store');
    Route::get('/autofactura/{token}', [FacturacionTallerController::class, 'showPorQr'])
        ->name('taller.computadoras.autofactura.qr');
    Route::post('/autofactura/{token}', [FacturacionTallerController::class, 'procesarPorQr'])
        ->name('taller.computadoras.autofactura.qr.store');
    Route::get('/facturacion/comprobante/{uuid}', [FacturacionTallerController::class, 'verComprobante'])
        ->name('taller.computadoras.facturacion.comprobante');
});

Route::get('/reportes/cortes.csv', [ReportesTallerController::class, 'cortesCsv'])->name('taller.computadoras.reportes.cortes.csv');
Route::get('/reportes/cortes.pdf', [ReportesTallerController::class, 'cortesPdf'])->name('taller.computadoras.reportes.cortes.pdf');
Route::get('/reportes/kardex.csv', [ReportesTallerController::class, 'kardexCsv'])->name('taller.computadoras.reportes.kardex.csv');
Route::get('/reportes/kardex.pdf', [ReportesTallerController::class, 'kardexPdf'])->name('taller.computadoras.reportes.kardex.pdf');


// Soporte de {slug} explícito en todas las rutas del giro
Route::middleware('web')->prefix('giros/reparacion-computadoras/{slug}')->where(['slug' => '[a-z0-9-]+'])->group(function () {
    Route::get('/login', [LoginTallerController::class, 'showLogin'])->name('taller.computadoras.slug.login');
    Route::post('/login', [LoginTallerController::class, 'login'])->name('taller.computadoras.slug.login.submit');

    Route::middleware(AutenticadoTaller::class)->group(function () {
        Route::get('/', [DashboardTallerController::class, 'index'])->name('taller.computadoras.slug.dashboard');
        Route::get('/ordenes', [OrdenesTallerController::class, 'index'])->name('taller.computadoras.slug.ordenes');
        Route::get('/ordenes/{folio}', [OrdenesTallerController::class, 'ver'])->name('taller.computadoras.slug.ordenes.ver');
        Route::post('/ordenes/{folio}/actualizar', [OrdenesTallerController::class, 'actualizar'])->name('taller.computadoras.slug.ordenes.actualizar');
        Route::post('/ordenes/{folio}/tomar', [OrdenesTallerController::class, 'tomarServicio'])->name('taller.computadoras.slug.ordenes.tomar');

        Route::get('/pos', [PosTallerController::class, 'index'])->name('taller.computadoras.slug.pos');
        Route::post('/pos', [PosTallerController::class, 'store'])->name('taller.computadoras.slug.pos.store');
        Route::post('/pos/sincronizar-offline', [PosTallerController::class, 'sincronizarOffline'])->name('taller.computadoras.slug.pos.sincronizar.offline');
        Route::get('/ping-servidor', fn () => response()->json(['ok' => true, 'ts' => now()->toIso8601String()]))->name('taller.computadoras.slug.ping');
        Route::post('/pos/ordenes/{folio}/recibir', [PosTallerController::class, 'recibirOrden'])->name('taller.computadoras.slug.pos.ordenes.recibir');
        Route::get('/pos/ticket/{ventaId}/termico', [PosTallerController::class, 'ticketTermico'])->name('taller.computadoras.slug.pos.ticket.termico');
        Route::post('/pos/turnos/abrir', [TurnosCajaTallerController::class, 'abrirTurno'])->name('taller.computadoras.slug.pos.turnos.abrir');
        Route::post('/pos/turnos/{turnoId}/conteo', [TurnosCajaTallerController::class, 'completarConteoTurno'])->name('taller.computadoras.slug.pos.turnos.conteo');
        Route::post('/pos/cortes', [TurnosCajaTallerController::class, 'generarCorte'])->name('taller.computadoras.slug.pos.cortes.store');
        Route::get('/pos/cortes/{corteId}/ticket', [TurnosCajaTallerController::class, 'ticketCorte'])->name('taller.computadoras.slug.pos.corte.ticket');
        Route::post('/pos/ventas/{ventaId}/asignar-turno', [TurnosCajaTallerController::class, 'asignarTurnoVenta'])->name('taller.computadoras.slug.pos.ventas.asignar.turno');

        Route::get('/garantias-devoluciones', [GarantiasDevolucionesTallerController::class, 'index'])->name('taller.computadoras.slug.garantias');
        Route::post('/garantias-devoluciones/servicio', [GarantiasDevolucionesTallerController::class, 'storeServicio'])->name('taller.computadoras.slug.garantias.servicio.store');
        Route::post('/garantias-devoluciones/servicio/{garantiaId}/estado', [GarantiasDevolucionesTallerController::class, 'actualizarEstadoServicio'])->name('taller.computadoras.slug.garantias.servicio.estado');
        Route::post('/garantias-devoluciones/accesorios', [GarantiasDevolucionesTallerController::class, 'storeAccesorio'])->name('taller.computadoras.slug.garantias.accesorio.store');
        Route::post('/garantias-devoluciones/accesorios/{accesorioId}/aceptar', [GarantiasDevolucionesTallerController::class, 'aceptarAccesorio'])->name('taller.computadoras.slug.garantias.accesorios.aceptar');

        Route::get('/notas-credito', [FacturacionTallerController::class, 'historialNotasCredito'])->name('taller.computadoras.slug.notas.credito');

        Route::get('/correos-sucursales', [CorreosSucursalTallerController::class, 'index'])->name('taller.computadoras.slug.correos');
        Route::post('/correos-sucursales/{usuarioId}', [CorreosSucursalTallerController::class, 'actualizar'])->name('taller.computadoras.slug.correos.actualizar');

        Route::get('/inventario', [InventarioTallerController::class, 'index'])->name('taller.computadoras.slug.inventario');
        Route::get('/inventario/sucursales', [InventarioTallerController::class, 'index'])->defaults('seccion', 'sucursales')->name('taller.computadoras.slug.inventario.sucursales');
        Route::get('/inventario/entradas', [InventarioTallerController::class, 'index'])->defaults('seccion', 'entradas')->name('taller.computadoras.slug.inventario.entradas');
        Route::get('/inventario/movimientos', [InventarioTallerController::class, 'index'])->defaults('seccion', 'movimientos')->name('taller.computadoras.slug.inventario.movimientos');
        Route::get('/inventario/salidas-ajustes', [InventarioTallerController::class, 'index'])->defaults('seccion', 'salidas_ajustes')->name('taller.computadoras.slug.inventario.salidas_ajustes');
        Route::get('/inventario/traspasos', [InventarioTallerController::class, 'index'])->defaults('seccion', 'traspasos')->name('taller.computadoras.slug.inventario.traspasos');
        Route::get('/inventario/existencias', [InventarioTallerController::class, 'index'])->defaults('seccion', 'existencias')->name('taller.computadoras.slug.inventario.existencias');

        Route::get('/autogestion', [AutogestionTallerController::class, 'edit'])->name('taller.computadoras.slug.autogestion');
        Route::post('/autogestion/general', [AutogestionTallerController::class, 'updateGeneral'])->name('taller.computadoras.slug.autogestion.general');
        Route::post('/autogestion/carrusel/config', [AutogestionTallerController::class, 'actualizarCarruselConfig'])->name('taller.computadoras.slug.autogestion.carrusel.config');
        Route::post('/autogestion/imagenes', [AutogestionTallerController::class, 'agregarImagen'])->name('taller.computadoras.slug.autogestion.imagenes.store');
        Route::delete('/autogestion/imagenes/{imagenId}', [AutogestionTallerController::class, 'eliminarImagen'])->name('taller.computadoras.slug.autogestion.imagenes.destroy');
        Route::post('/autogestion/servicios', [AutogestionTallerController::class, 'agregarServicio'])->name('taller.computadoras.slug.autogestion.servicios.store');
        Route::delete('/autogestion/servicios/{indice}', [AutogestionTallerController::class, 'eliminarServicio'])->name('taller.computadoras.slug.autogestion.servicios.destroy');
        Route::post('/autogestion/promociones', [AutogestionTallerController::class, 'agregarPromocion'])->name('taller.computadoras.slug.autogestion.promociones.store');
        Route::delete('/autogestion/promociones/{indice}', [AutogestionTallerController::class, 'eliminarPromocion'])->name('taller.computadoras.slug.autogestion.promociones.destroy');
        Route::post('/autogestion/descuentos-pos', [AutogestionTallerController::class, 'guardarReglasDescuentoPos'])->name('taller.computadoras.slug.autogestion.descuentos.pos.store');
        Route::match(['put', 'patch'], '/autogestion/combos-pos/{comboId}', [AutogestionTallerController::class, 'actualizarComboPos'])->name('taller.computadoras.slug.autogestion.combos.pos.update');
        Route::delete('/autogestion/combos-pos/{comboId}', [AutogestionTallerController::class, 'eliminarComboPos'])->name('taller.computadoras.slug.autogestion.combos.pos.destroy');
        Route::post('/pos/facturar', [FacturacionTallerController::class, 'facturarDesdePos'])->name('taller.computadoras.slug.pos.facturar');

        Route::post('/logout', [LoginTallerController::class, 'logout'])->name('taller.computadoras.slug.logout');
        Route::get('/logout', [LoginTallerController::class, 'logout']);
        Route::get('/cambiar-password-temporal', [CambioPasswordTemporalTallerController::class, 'show'])->name('taller.computadoras.slug.password.temporal');
        Route::post('/cambiar-password-temporal', [CambioPasswordTemporalTallerController::class, 'update'])->name('taller.computadoras.slug.password.temporal.guardar');
    });

    Route::get('/publica', [PublicaTallerController::class, 'show'])->name('taller.computadoras.slug.publica');
    Route::get('/cliente/acceso', [ClienteTallerController::class, 'mostrarAcceso'])->defaults('modo', 'login')->name('taller.computadoras.slug.cliente.acceso');
    Route::get('/cliente/login', [ClienteTallerController::class, 'mostrarAcceso'])->defaults('modo', 'login')->name('taller.computadoras.slug.cliente.login');
    Route::post('/cliente/login', [ClienteTallerController::class, 'iniciarSesion'])->name('taller.computadoras.slug.cliente.login.store');
    Route::get('/cliente/registro', [ClienteTallerController::class, 'mostrarAcceso'])->defaults('modo', 'registro')->name('taller.computadoras.slug.cliente.registro');
    Route::post('/cliente/registro', [ClienteTallerController::class, 'registrar'])->name('taller.computadoras.slug.cliente.registro.store');
    Route::post('/cliente/logout', [ClienteTallerController::class, 'cerrarSesion'])->name('taller.computadoras.slug.cliente.logout');
    Route::get('/cliente', [ClienteTallerController::class, 'portal'])->name('taller.computadoras.slug.cliente.portal');
    Route::post('/cliente/equipos', [ClienteTallerController::class, 'registrarEquipoYOrden'])->name('taller.computadoras.slug.cliente.equipos.store');
    Route::post('/cliente/ordenes/{ordenId}/autorizar', [ClienteTallerController::class, 'autorizarOrden'])->name('taller.computadoras.slug.cliente.ordenes.autorizar');
    Route::post('/cliente/datos-facturacion', [ClienteTallerController::class, 'guardarDatosFacturacion'])->name('taller.computadoras.slug.cliente.facturacion.guardar');

    Route::get('/facturacion', [FacturacionTallerController::class, 'portalPublico'])->name('taller.computadoras.slug.facturacion.portal');
    Route::get('/facturacion/buscar-rfc', [FacturacionTallerController::class, 'buscarRfcPublico'])->name('taller.computadoras.slug.publica.facturacion.buscar_rfc');
    Route::post('/facturacion', [FacturacionTallerController::class, 'procesarDesdePortal'])->name('taller.computadoras.slug.facturacion.portal.store');
    Route::get('/autofactura/{token}', [FacturacionTallerController::class, 'showPorQr'])->name('taller.computadoras.slug.autofactura.qr');
    Route::post('/autofactura/{token}', [FacturacionTallerController::class, 'procesarPorQr'])->name('taller.computadoras.slug.autofactura.qr.store');
    Route::get('/facturacion/comprobante/{uuid}', [FacturacionTallerController::class, 'verComprobante'])->name('taller.computadoras.slug.facturacion.comprobante');
});

<?php

/**
 * ============================================================================
 * Rutas Web Principales — ERP Multitenant
 * ============================================================================
 * Define las rutas HTTP de entrada para la consola de plataforma, autenticación,
 * portal de empresas, tiendas/autogestión pública y rutas modulares por giro.
 */

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Empresa\AutogestionPublicaController;
use App\Http\Controllers\Empresa\EmpresaPortalController;
use App\Http\Controllers\Plataforma\PlataformaController;
use App\Models\Empresa;
use App\Models\UsuarioGiro;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;

// ----------------------------------------------------------------------------
// Página de bienvenida / raíz
// ----------------------------------------------------------------------------

Route::get('/', function () {
    return view('welcome');
});

// ----------------------------------------------------------------------------
// Autenticación y portal base de empresa
// ----------------------------------------------------------------------------

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->prefix('empresa')->name('empresa.')->group(function () {
    Route::get('/portal', [EmpresaPortalController::class, 'portal'])->name('portal');
});

/**
 * Cambio obligatorio de contraseña para usuarios autenticados bajo el guard `empresa`.
 */
Route::middleware('auth:empresa')->group(function () {
    Route::get('/empresa/cambiar-password-obligatorio', [AuthController::class, 'showCambioPasswordForzoso'])->name('empresa.password.forzoso');
    Route::post('/empresa/cambiar-password-obligatorio', [AuthController::class, 'actualizarPasswordForzoso'])->name('empresa.password.forzoso.update');
});

// ----------------------------------------------------------------------------
// Tienda / autogestión pública y administración de vitrina por empresa
// ----------------------------------------------------------------------------

Route::get('/tienda/{slug}', [AutogestionPublicaController::class, 'verPublica'])->name('empresa.publica');
Route::get('/tienda/{slug}/login', [AuthController::class, 'showLogin'])->name('empresa.login');
Route::post('/tienda/{slug}/login', [AuthController::class, 'login'])->name('empresa.login.submit');

/**
 * Gestión de apariencia y carrusel de slides para la vista pública de la empresa.
 */
Route::middleware('auth')->prefix('empresa/autogestion')->name('empresa.autogestion.')->group(function () {
    Route::post('/apariencia', [AutogestionPublicaController::class, 'guardarApariencia'])->name('apariencia');
    Route::post('/slides', [AutogestionPublicaController::class, 'storeSlide'])->name('slides.store');
    Route::post('/slides/{slideId}/toggle', [AutogestionPublicaController::class, 'toggleSlide'])->name('slides.toggle');
    Route::delete('/slides/{slideId}', [AutogestionPublicaController::class, 'destroySlide'])->name('slides.destroy');
});

// ----------------------------------------------------------------------------
// Consola de plataforma (operadores y soporte)
// ----------------------------------------------------------------------------

Route::prefix('plataforma')->name('plataforma.')->middleware('operador.plataforma')->group(function () {
    // Vistas principales de administración y monitoreo
    Route::get('/', [PlataformaController::class, 'index'])->name('consola');
    Route::get('/monitoreo', [PlataformaController::class, 'monitoreo'])->name('monitoreo');
    Route::get('/empresas', [PlataformaController::class, 'empresas'])->name('empresas');
    Route::get('/timbres', [PlataformaController::class, 'timbres'])->name('timbres');
    Route::get('/facturacion', [PlataformaController::class, 'facturacion'])->name('facturacion');
    Route::get('/apariencia', [PlataformaController::class, 'apariencia'])->name('apariencia');

    // Acciones sobre empresas, plantilla y monitoreo
    Route::post('/template', [PlataformaController::class, 'guardarTemplatePlataforma'])->name('template.guardar');
    Route::post('/empresas', [PlataformaController::class, 'registrarEmpresa'])->name('empresas.store');
    Route::post('/empresas/{empresa}/servicio', [PlataformaController::class, 'actualizarEstadoEmpresa'])->name('empresas.servicio');
    Route::post('/empresas/{empresa}/ping', [PlataformaController::class, 'pingMonitoreo'])->name('empresas.ping');

    // Gestión de lotes, comprobantes y asignación de timbres
    Route::post('/timbres/lote', [PlataformaController::class, 'comprarLoteTimbres'])->name('timbres.lote');
    Route::get('/timbres/lote/{lote}/comprobante/{tipo}', [PlataformaController::class, 'descargarComprobanteLote'])->name('timbres.comprobante');
    Route::post('/timbres/asignar', [PlataformaController::class, 'asignarTimbresEmpresa'])->name('timbres.asignar');

    // Facturación y registro de operadores
    Route::post('/facturacion', [PlataformaController::class, 'crearFacturaCliente'])->name('facturacion.store');
    Route::post('/facturacion/{factura}/pagar', [PlataformaController::class, 'marcarFacturaPagada'])->name('facturacion.pagar');
    Route::post('/operador', [PlataformaController::class, 'registrarOperador'])->name('operador.store');
});

/**
 * Restablece la contraseña del usuario propietario en la conexión de base de datos
 * correspondiente al giro comercial de la empresa y fuerza el cambio en el próximo acceso.
 */
Route::middleware('auth:web')->post('/plataforma/empresas/{empresaId}/reset-password-propietario', function (Request $request, int $empresaId) {
    $empresa = Empresa::query()->findOrFail($empresaId);
    $connGiro = UsuarioGiro::conexionPorGiro($empresa->giro_comercial);

    Config::set('database.connections.usuario_giro_runtime', config("database.connections.{$connGiro}"));
    DB::purge('usuario_giro_runtime');

    $propietario = UsuarioGiro::on('usuario_giro_runtime')
        ->where('empresa_id', $empresa->id)
        ->where('rol_empresa', 'propietario')
        ->orderBy('id')
        ->first();

    if (! $propietario) {
        return back()->withErrors(['email' => 'No existe un usuario propietario registrado en la BD del giro para esta empresa.']);
    }

    $temporal = 'CanoTemp' . random_int(1000, 9999) . '!';
    $propietario->update([
        'password' => Hash::make($temporal),
        'debe_cambiar_password' => true,
        'password_temporal_generada_at' => now(),
    ]);

    return back()->with('status', "Contraseña temporal generada para {$propietario->email}: {$temporal} (se exigirá cambio al ingresar).");
})->name('plataforma.empresas.reset_password_propietario');

// ----------------------------------------------------------------------------
// Rutas de giros comerciales
// ----------------------------------------------------------------------------

require base_path('giros/reparacion_computadoras/routes/web.php');
require base_path('giros/restaurante_cafeteria/routes/web.php');
require base_path('giros/abarrotes/routes/web.php');
require base_path('giros/ferreteria/routes/web.php');
require base_path('giros/reparacion_celulares/routes/web.php');

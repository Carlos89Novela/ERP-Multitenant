<?php

/**
 * ============================================================================
 * Rutas Web del Giro de Abarrotes (giros/abarrotes/routes/web.php)
 * ============================================================================
 * Define las rutas protegidas por el guard `auth:empresa` bajo el prefijo
 * `giros/abarrotes` y el nombre `giro.abarrotes.*`:
 * - Panel operativo del giro, gestión de productos y promociones.
 * - Vista y acciones de autogestión de apariencia y elementos del carrusel
 *   delegadas a `AutogestionPublicaController`.
 */

use App\Http\Controllers\Empresa\AutogestionPublicaController;
use Giros\Abarrotes\Controllers\AbarrotesController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

// ----------------------------------------------------------------------------
// Grupo de rutas protegidas del giro de Abarrotes (`auth:empresa`)
// ----------------------------------------------------------------------------

Route::middleware('auth:empresa')
    ->prefix('giros/abarrotes')
    ->name('giro.abarrotes.')
    ->group(function () {
        // --------------------------------------------------------------------
        // 1. Operación del giro: tablero, productos y promociones
        // --------------------------------------------------------------------
        Route::get('/', [AbarrotesController::class, 'index'])->name('index');
        Route::post('/productos', [AbarrotesController::class, 'storeProducto'])->name('productos.store');
        Route::post('/promociones', [AbarrotesController::class, 'storePromocion'])->name('promociones.store');
        Route::post('/promociones/{promocionId}/toggle', [AbarrotesController::class, 'togglePromocion'])->name('promociones.toggle');

        // --------------------------------------------------------------------
        // 2. Autogestión visual y elementos de vitrina/carrusel
        // --------------------------------------------------------------------
        Route::get('/autogestion', function (Request $request) {
            $empresa = \App\Models\Empresa::query()->findOrFail((int) $request->user()->empresa_id);

            // Resolver plantilla activa de la empresa o valores por defecto de plataforma
            $template = \App\Models\TemplateConfiguracion::query()
                ->where('empresa_id', $empresa->id)
                ->orderByDesc('id')
                ->first()
                ?? new \App\Models\TemplateConfiguracion(\App\Models\TemplateConfiguracion::defaultsPlataforma());

            // Obtener slides y elementos destacados ordenados para la empresa
            $elementos = DB::table('empresa_carrusel_slides')
                ->where('empresa_id', $empresa->id)
                ->orderBy('orden')
                ->orderByDesc('id')
                ->get();

            $etiquetaGiro = 'Abarrotes';
            $giroRutaPrefix = 'giro.abarrotes';
            $iconoDefault = '🛒';

            return view('giros.abarrotes.autogestion', compact(
                'empresa',
                'template',
                'elementos',
                'etiquetaGiro',
                'giroRutaPrefix',
                'iconoDefault'
            ));
        })->name('autogestion');

        // Persistencia de apariencia y administración de elementos del carrusel
        Route::post('/autogestion/apariencia', fn (Request $r) => app(AutogestionPublicaController::class)->guardarApariencia($r))->name('autogestion.apariencia');
        Route::post('/autogestion/elementos', fn (Request $r) => app(AutogestionPublicaController::class)->storeSlide($r))->name('autogestion.elementos.store');
        Route::post('/autogestion/elementos/{elementoId}/toggle', fn (Request $r, int $elementoId) => app(AutogestionPublicaController::class)->toggleSlide($r, $elementoId))->name('autogestion.elementos.toggle');
        Route::delete('/autogestion/elementos/{elementoId}', fn (Request $r, int $elementoId) => app(AutogestionPublicaController::class)->destroySlide($r, $elementoId))->name('autogestion.elementos.destroy');
    });

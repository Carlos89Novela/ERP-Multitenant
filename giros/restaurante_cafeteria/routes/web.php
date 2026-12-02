<?php

/**
 * ============================================================================
 * Definición de Rutas del Giro Restaurante / Cafetería — ERP Multitenant
 * ============================================================================
 * Registra bajo el middleware `auth:empresa`, prefijo `giros/restaurante-cafeteria`
 * y nombre `giro.restaurante.*` las rutas operativas y de autogestión:
 * - Tablero principal y operaciones de salón, recetas, comandas y promociones
 *   (`index`, `mesas.store`, `recetas.store`, `recetas.toggle`,
 *   `comandas.store`, `comandas.estado`, `promociones.store`,
 *   `promociones.toggle`).
 * - Vista y acciones de autogestión pública, apariencia y elementos del
 *   carrusel (`autogestion`, `autogestion.apariencia`,
 *   `autogestion.elementos.store`, `autogestion.elementos.toggle`,
 *   `autogestion.elementos.destroy`).
 */

use App\Http\Controllers\Empresa\AutogestionPublicaController;
use Giros\RestauranteCafeteria\Controllers\RestauranteCafeteriaController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

// ----------------------------------------------------------------------------
// Grupo principal protegido por autenticación de empresa
// ----------------------------------------------------------------------------

Route::middleware('auth:empresa')
    ->prefix('giros/restaurante-cafeteria')
    ->name('giro.restaurante.')
    ->group(function () {
        // --------------------------------------------------------------------
        // Operación de restaurante: tablero, mesas, recetas, comandas y combos
        // --------------------------------------------------------------------

        Route::get('/', [RestauranteCafeteriaController::class, 'index'])->name('index');
        Route::post('/mesas', [RestauranteCafeteriaController::class, 'storeMesa'])->name('mesas.store');
        Route::post('/recetas', [RestauranteCafeteriaController::class, 'storeReceta'])->name('recetas.store');
        Route::post('/recetas/{recetaId}/toggle', [RestauranteCafeteriaController::class, 'toggleReceta'])->name('recetas.toggle');
        Route::post('/comandas', [RestauranteCafeteriaController::class, 'storeComanda'])->name('comandas.store');
        Route::post('/comandas/{comandaId}/estado', [RestauranteCafeteriaController::class, 'actualizarComanda'])->name('comandas.estado');
        Route::post('/promociones', [RestauranteCafeteriaController::class, 'storePromocion'])->name('promociones.store');
        Route::post('/promociones/{promocionId}/toggle', [RestauranteCafeteriaController::class, 'togglePromocion'])->name('promociones.toggle');

        // --------------------------------------------------------------------
        // Autogestión visual, apariencia y slides del carrusel público
        // --------------------------------------------------------------------

        Route::get('/autogestion', function (Request $request) {
            // Resolver empresa activa, plantilla vigente y slides ordenados del carrusel
            $empresa = \App\Models\Empresa::query()->findOrFail((int) $request->user()->empresa_id);
            $template = \App\Models\TemplateConfiguracion::query()->where('empresa_id', $empresa->id)->orderByDesc('id')->first()
                ?? new \App\Models\TemplateConfiguracion(\App\Models\TemplateConfiguracion::defaultsPlataforma());
            $elementos = DB::table('empresa_carrusel_slides')->where('empresa_id', $empresa->id)->orderBy('orden')->orderByDesc('id')->get();
            return view('giros.restaurante_cafeteria.autogestion', compact('empresa', 'template', 'elementos'));
        })->name('autogestion');

        // Delegar mutaciones de apariencia y carrusel a AutogestionPublicaController
        Route::post('/autogestion/apariencia', fn (Request $r) => app(AutogestionPublicaController::class)->guardarApariencia($r))->name('autogestion.apariencia');
        Route::post('/autogestion/elementos', fn (Request $r) => app(AutogestionPublicaController::class)->storeSlide($r))->name('autogestion.elementos.store');
        Route::post('/autogestion/elementos/{elementoId}/toggle', fn (Request $r, int $elementoId) => app(AutogestionPublicaController::class)->toggleSlide($r, $elementoId))->name('autogestion.elementos.toggle');
        Route::delete('/autogestion/elementos/{elementoId}', fn (Request $r, int $elementoId) => app(AutogestionPublicaController::class)->destroySlide($r, $elementoId))->name('autogestion.elementos.destroy');
    });

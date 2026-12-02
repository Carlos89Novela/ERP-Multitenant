<?php

/**
 * ============================================================================
 * Rutas Web del Giro de Reparación de Celulares
 * ============================================================================
 * Define las rutas protegidas por el guard `auth:empresa` bajo el prefijo
 * `giros/reparacion-celulares` y el nombre `giro.celulares.*`:
 * - Panel operativo del taller, alta y actualización de estado de órdenes de
 *   reparación, y administración de promociones/combos.
 * - Vista y acciones de autogestión de apariencia y elementos del carrusel
 *   delegadas a `AutogestionTallerController` con alcance
 *   `reparacion_celulares`.
 */

use App\Http\Controllers\Empresa\AutogestionTallerController;
use Giros\ReparacionCelulares\Controllers\TallerCelularesController;
use Illuminate\Support\Facades\Route;

// ----------------------------------------------------------------------------
// Grupo de rutas protegidas del giro de Reparación de Celulares (`auth:empresa`)
// ----------------------------------------------------------------------------

Route::middleware('auth:empresa')
    ->prefix('giros/reparacion-celulares')
    ->name('giro.celulares.')
    ->group(function () {
        // --------------------------------------------------------------------
        // 1. Operación del taller: órdenes de reparación y promociones/combos
        // --------------------------------------------------------------------
        Route::get('/', [TallerCelularesController::class, 'index'])->name('index');
        Route::post('/ordenes', [TallerCelularesController::class, 'storeOrden'])->name('ordenes.store');
        Route::post('/ordenes/{ordenId}/estado', [TallerCelularesController::class, 'actualizarEstadoOrden'])->name('ordenes.estado');
        Route::post('/promociones', [TallerCelularesController::class, 'storePromocion'])->name('promociones.store');
        Route::post('/promociones/{promocionId}/toggle', [TallerCelularesController::class, 'togglePromocion'])->name('promociones.toggle');

        // --------------------------------------------------------------------
        // 2. Autogestión visual y elementos de vitrina/carrusel del taller
        // --------------------------------------------------------------------
        Route::get('/autogestion', [AutogestionTallerController::class, 'vistaCelulares'])->name('autogestion');
        Route::post('/autogestion/apariencia', fn (\Illuminate\Http\Request $r) => app(AutogestionTallerController::class)->guardarAparienciaTaller($r, 'reparacion_celulares'))->name('autogestion.apariencia');
        Route::post('/autogestion/elementos', fn (\Illuminate\Http\Request $r) => app(AutogestionTallerController::class)->storeElementoTaller($r, 'reparacion_celulares'))->name('autogestion.elementos.store');
        Route::post('/autogestion/elementos/{elementoId}/toggle', fn (\Illuminate\Http\Request $r, int $elementoId) => app(AutogestionTallerController::class)->toggleElementoTaller($r, 'reparacion_celulares', $elementoId))->name('autogestion.elementos.toggle');
        Route::delete('/autogestion/elementos/{elementoId}', fn (\Illuminate\Http\Request $r, int $elementoId) => app(AutogestionTallerController::class)->destroyElementoTaller($r, 'reparacion_celulares', $elementoId))->name('autogestion.elementos.destroy');
    });

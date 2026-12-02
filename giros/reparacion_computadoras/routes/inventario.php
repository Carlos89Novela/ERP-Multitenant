<?php

/**
 * ============================================================================
 * Rutas de Inventario y Almacenes del Taller de Computadoras
 * — ERP Multitenant
 * ============================================================================
 * Define los endpoints POST protegidos por sesión y autenticación del taller
 * (`web` y `AutenticadoTaller`), agrupados bajo el prefijo
 * `giros/reparacion-computadoras/inventario` y el nombre `taller.inventario.`:
 * - Alta de sucursales (`AlmacenesTallerController`).
 * - Catálogos y operaciones de movimiento de inventario (categorías,
 *   productos, entradas, salidas directas, consumos en orden y ajustes).
 * - Flujo completo de transferencias entre almacenes (creación, despacho,
 *   recepción, cancelación y cancelación de faltante por detalle).
 */

use Giros\ReparacionComputadoras\Controllers\AlmacenesTallerController;
use Giros\ReparacionComputadoras\Controllers\InventarioTallerController;
use Giros\ReparacionComputadoras\Middleware\AutenticadoTaller;
use Illuminate\Support\Facades\Route;

// ------------------------------------------------------------------------
// Grupo de rutas protegidas de inventario del taller
// ------------------------------------------------------------------------

Route::middleware(['web', AutenticadoTaller::class])
    ->prefix('giros/reparacion-computadoras/inventario')
    ->name('taller.inventario.')
    ->group(function (): void {
        // Sucursales
        Route::post('/sucursales', [AlmacenesTallerController::class, 'storeSucursal'])->name('sucursales.store');

        // Catálogos y movimientos operativos de inventario
        Route::post('/categorias', [InventarioTallerController::class, 'storeCategoria'])->name('categorias.store');
        Route::post('/productos', [InventarioTallerController::class, 'storeProducto'])->name('productos.store');
        Route::post('/entradas', [InventarioTallerController::class, 'storeEntrada'])->name('entradas.store');
        Route::post('/salidas-directas', [InventarioTallerController::class, 'storeSalidaDirecta'])->name('salidas.store');
        Route::post('/consumos-orden', [InventarioTallerController::class, 'storeConsumoOrden'])->name('consumos.store');
        Route::post('/ajustes', [InventarioTallerController::class, 'storeAjuste'])->name('ajustes.store');

        // Ciclo de vida de transferencias entre almacenes y líneas faltantes
        Route::post('/transferencias', [InventarioTallerController::class, 'storeTransferencia'])->name('transferencias.store');
        Route::post('/transferencias/{transferenciaId}/despachar', [InventarioTallerController::class, 'despacharTransferencia'])->name('transferencias.despachar');
        Route::post('/transferencias/{transferenciaId}/recibir', [InventarioTallerController::class, 'recibirTransferencia'])->name('transferencias.recibir');
        Route::post('/transferencias/{transferenciaId}/cancelar', [InventarioTallerController::class, 'cancelarTransferencia'])->name('transferencias.cancelar');
        Route::post('/transferencias/{transferenciaId}/detalles/{detalleId}/cancelar-faltante', [InventarioTallerController::class, 'cancelarDetalleFaltante'])->name('transferencias.detalles.cancelar_faltante');
    });

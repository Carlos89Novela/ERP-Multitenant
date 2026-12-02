<?php

/**
 * ============================================================================
 * Registro de Proveedores de Servicios (bootstrap/providers.php)
 * ============================================================================
 * Define la lista de Service Providers propios de la aplicación que Laravel
 * registrará y arrancará junto con los proveedores base del framework y los
 * paquetes descubiertos automáticamente.
 */

use App\Providers\AppServiceProvider;

// ----------------------------------------------------------------------------
// Proveedores de servicios de la aplicación
// ----------------------------------------------------------------------------

return [
    // Proveedor principal del ERP multitenant (conexión por giro, rutas y auth)
    AppServiceProvider::class,
];

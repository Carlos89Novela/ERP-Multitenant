<?php

/**
 * ============================================================================
 * Seeder Principal de Base de Datos (DatabaseSeeder) — ERP Multitenant
 * ============================================================================
 * Punto de entrada para poblar la base de datos inicial de la aplicación,
 * utilizando `WithoutModelEvents` para evitar disparos de eventos de modelos
 * durante el sembrado y creando el usuario de prueba predeterminado.
 */

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    // ------------------------------------------------------------------------
    // Ejecución del sembrado inicial
    // ------------------------------------------------------------------------

    /**
     * Pobla la base de datos de la aplicación con registros iniciales o de
     * prueba.
     */
    public function run(): void
    {
        // Ejemplo para generar múltiples usuarios de prueba mediante factory:
        // User::factory(10)->create();

        // Usuario de prueba base
        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);
    }
}

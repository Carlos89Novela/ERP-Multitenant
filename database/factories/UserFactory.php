<?php

/**
 * ============================================================================
 * Factory de Usuario (UserFactory) — ERP Multitenant
 * ============================================================================
 * Define el estado predeterminado y los estados modificadores para generar
 * instancias de prueba del modelo `User` mediante Eloquent Factories y Faker.
 */

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    // ------------------------------------------------------------------------
    // Propiedad compartida de contraseña para pruebas y seeders
    // ------------------------------------------------------------------------

    /**
     * Contraseña hasheada reutilizada entre instancias generadas en el ciclo
     * actual para evitar recalcular el hash repetidamente.
     */
    protected static ?string $password;

    // ------------------------------------------------------------------------
    // Definición del estado base y estados modificadores
    // ------------------------------------------------------------------------

    /**
     * Define los atributos por defecto de un usuario de prueba.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indica que el correo electrónico del usuario debe quedar sin verificar.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}

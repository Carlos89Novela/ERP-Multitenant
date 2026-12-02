<?php

/**
 * ============================================================================
 * Migración Base de Usuarios, Tokens y Sesiones — ERP Multitenant
 * ============================================================================
 * Crea las tablas fundamentales de autenticación y estado de sesión:
 * - `users`: cuentas de usuario del sistema.
 * - `password_reset_tokens`: tokens temporales para recuperación de contraseña.
 * - `sessions`: almacenamiento de sesiones HTTP en base de datos.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // ------------------------------------------------------------------------
    // Creación de tablas base (up)
    // ------------------------------------------------------------------------

    /**
     * Ejecuta la migración creando las tablas `users`,
     * `password_reset_tokens` y `sessions`.
     */
    public function up(): void
    {
        // Tabla principal de usuarios
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        // Tokens para restablecimiento de contraseña por correo
        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        // Sesiones activas persistidas en base de datos
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    // ------------------------------------------------------------------------
    // Reversión de migración (down)
    // ------------------------------------------------------------------------

    /**
     * Revierte la migración eliminando las tablas creadas en `up()`.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};

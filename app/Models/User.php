<?php

/**
 * ============================================================================
 * Modelo User — ERP Multitenant
 * ============================================================================
 * Modelo autenticable para usuarios de plataforma y vinculación empresarial,
 * protegiendo la inmutabilidad y no eliminación de la cuenta principal del
 * operador de plataforma y exponiendo verificadores de rol y pertenencia.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use RuntimeException;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    // ------------------------------------------------------------------------
    // Configuración de asignación masiva, ocultación y casts
    // ------------------------------------------------------------------------

    /**
     * Atributos permitidos para asignación masiva.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'empresa_id',
        'role',
        'es_propietario',
        'puede_autogestionar_template',
        'es_operador_plataforma',
        'es_operador_principal',
    ];

    /**
     * Atributos sensibles ocultos en serializaciones de modelo.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Conversión de tipos para fechas, contraseña hasheada y banderas de rol.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'es_propietario' => 'boolean',
            'puede_autogestionar_template' => 'boolean',
            'es_operador_plataforma' => 'boolean',
            'es_operador_principal' => 'boolean',
        ];
    }

    // ------------------------------------------------------------------------
    // Eventos del ciclo de vida (protección del operador principal)
    // ------------------------------------------------------------------------

    /**
     * Registra guardas de modelo para impedir que la cuenta principal del
     * operador de plataforma pierda sus privilegios o sea eliminada.
     */
    protected static function booted(): void
    {
        static::updating(function (User $user): void {
            if ($user->getOriginal('es_operador_principal')) {
                // La cuenta principal es inmutable en su rol, privilegios y estado principal
                $user->es_operador_principal = true;
                $user->es_operador_plataforma = true;
                $user->role = 'operador_plataforma';
                $user->empresa_id = null;
            }
        });

        static::deleting(function (User $user): void {
            if ($user->es_operador_principal || $user->getOriginal('es_operador_principal')) {
                throw new RuntimeException('La cuenta principal del operador de plataforma es inmutable y no puede eliminarse.');
            }
        });
    }

    // ------------------------------------------------------------------------
    // Relaciones y comprobaciones de rol
    // ------------------------------------------------------------------------

    /**
     * Empresa asociada al usuario (nula para operadores de plataforma).
     */
    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

    /**
     * Indica si el usuario corresponde a la cuenta principal de plataforma.
     */
    public function esOperadorPrincipal(): bool
    {
        return (bool) $this->es_operador_principal;
    }

    /**
     * Indica si el usuario tiene acceso como operador de plataforma (incluyendo
     * al operador principal).
     */
    public function esOperadorPlataforma(): bool
    {
        return (bool) $this->es_operador_plataforma || (bool) $this->es_operador_principal;
    }

    /**
     * Indica si el usuario tiene rol o marca de propietario de empresa.
     */
    public function esPropietario(): bool
    {
        return (bool) $this->es_propietario || $this->role === 'propietario';
    }
}

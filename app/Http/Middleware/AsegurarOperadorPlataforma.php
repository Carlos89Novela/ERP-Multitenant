<?php

/**
 * ============================================================================
 * Middleware AsegurarOperadorPlataforma — ERP Multitenant
 * ============================================================================
 * Protege las rutas de la consola de plataforma verificando que el usuario
 * autenticado tenga privilegios de operador de plataforma, permitiendo el paso
 * inicial únicamente cuando aún no existe ningún operador registrado.
 */

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AsegurarOperadorPlataforma
{
    // ------------------------------------------------------------------------
    // Verificación de acceso a la consola de plataforma
    // ------------------------------------------------------------------------

    /**
     * Evalúa si existe un operador de plataforma registrado y valida la
     * sesión y el rol del usuario antes de continuar con la petición.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Permitir bootstrap inicial si aún no existe ninguna cuenta de operador de plataforma
        $existeOperador = User::query()->where('es_operador_plataforma', true)->exists();
        if (! $existeOperador) {
            return $next($request);
        }

        // Redirigir al login si no hay usuario autenticado en la petición
        $user = $request->user();
        if (! $user) {
            return redirect()->guest(route('login'));
        }

        // Denegar acceso si el usuario autenticado no es operador de plataforma
        if (! $user->esOperadorPlataforma()) {
            abort(403, 'Acceso restringido al operador de la plataforma.');
        }

        return $next($request);
    }
}

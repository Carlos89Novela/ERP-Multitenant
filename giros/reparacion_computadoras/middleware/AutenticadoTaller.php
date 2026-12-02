<?php

/**
 * ============================================================================
 * Middleware de Autenticación del Taller de Computadoras
 * (AutenticadoTaller) — ERP Multitenant
 * ============================================================================
 * Verifica que exista una sesión activa del taller con un usuario válido y
 * activo, inyecta el modelo `UsuarioTaller` en los atributos de la petición y
 * exige el cambio de contraseña temporal antes de acceder a rutas operativas
 * distintas a las permitidas.
 */

namespace Giros\ReparacionComputadoras\Middleware;

use Closure;
use Giros\ReparacionComputadoras\Models\UsuarioTaller;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AutenticadoTaller
{
    // ------------------------------------------------------------------------
    // Verificación de sesión, usuario activo y política de contraseña temporal
    // ------------------------------------------------------------------------

    /**
     * Valida la sesión del taller, adjunta el usuario autenticado en la
     * petición y redirige al cambio de contraseña temporal si corresponde.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Verificar identificador de usuario almacenado en la sesión del taller
        $usuarioId = $request->session()->get('taller_computadoras.usuario_id');

        if (! $usuarioId) {
            return redirect()->route('taller.computadoras.login');
        }

        // Consultar y validar que el usuario exista y se encuentre activo
        /** @var UsuarioTaller|null $usuario */
        $usuario = UsuarioTaller::query()
            ->where('id', $usuarioId)
            ->where('activo', true)
            ->first();

        if (! $usuario) {
            $request->session()->forget('taller_computadoras');

            return redirect()->route('taller.computadoras.login');
        }

        // Exponer el usuario autenticado para controladores y servicios posteriores
        $request->attributes->set('usuario_taller', $usuario);

        // Restringir navegación cuando el usuario debe actualizar su contraseña temporal
        $rutaActual = $request->route()?->getName();
        $rutasPermitidasConTemporal = [
            'taller.computadoras.password.temporal',
            'taller.computadoras.password.temporal.guardar',
            'taller.computadoras.logout',
        ];

        if ((bool) $usuario->debe_cambiar_password && ! in_array($rutaActual, $rutasPermitidasConTemporal, true)) {
            return redirect()->route('taller.computadoras.password.temporal');
        }

        return $next($request);
    }
}

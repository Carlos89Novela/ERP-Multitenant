<?php

/**
 * ============================================================================
 * Controlador de Cambio de Contraseña Temporal del Taller
 * (CambioPasswordTemporalTallerController) — ERP Multitenant
 * ============================================================================
 * Gestiona el flujo obligatorio de actualización de contraseña cuando un
 * usuario del taller de reparación de computadoras inicia sesión con una
 * contraseña temporal (`debe_cambiar_password`):
 * - `show`: verifica si el usuario requiere cambio de contraseña, carga la
 *   empresa y la configuración visual interna, y renderiza la vista
 *   correspondiente.
 * - `update`: valida la nueva contraseña, impide reutilizar la contraseña
 *   temporal vigente y actualiza credenciales y banderas del usuario.
 */

namespace Giros\ReparacionComputadoras\Controllers;

use Giros\ReparacionComputadoras\Models\UsuarioTaller;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\ValidationException;

class CambioPasswordTemporalTallerController extends Controller
{
    // ------------------------------------------------------------------------
    // Visualización del formulario de cambio de contraseña temporal
    // ------------------------------------------------------------------------

    /**
     * Muestra la vista para cambiar la contraseña temporal si el usuario lo
     * tiene pendiente; en caso contrario redirige al dashboard del taller.
     */
    public function show(Request $request): ViewContract|RedirectResponse
    {
        /** @var UsuarioTaller $usuario */
        $usuario = $request->attributes->get('usuario_taller');

        if (! (bool) $usuario->debe_cambiar_password) {
            return redirect()->route('taller.computadoras.dashboard');
        }

        View::addNamespace('taller_computadoras', base_path('giros/reparacion_computadoras/views'));

        // Consultar datos de la empresa vinculada desde la conexión principal
        $empresa = DB::connection('mysql')
            ->table('empresas')
            ->where('id', $usuario->empresa_id)
            ->first();

        // Cargar configuración visual del ámbito interno para el taller
        require_once __DIR__ . '/AutogestionTallerController.php';
        $configInternas = AutogestionTallerController::cargarConfiguracionPorAmbito((int) $usuario->empresa_id, 'internas');

        return view('taller_computadoras::cambiar_password_temporal', [
            'usuario' => $usuario,
            'empresa' => $empresa,
            'configInternas' => $configInternas,
        ]);
    }

    // ------------------------------------------------------------------------
    // Procesamiento y guardado de la nueva contraseña
    // ------------------------------------------------------------------------

    /**
     * Valida y guarda la nueva contraseña definitiva del usuario, asegurando
     * que sea distinta a la contraseña temporal y limpiando el indicador de
     * cambio pendiente.
     */
    public function update(Request $request): RedirectResponse
    {
        /** @var UsuarioTaller $usuario */
        $usuario = $request->attributes->get('usuario_taller');

        $datos = $request->validate([
            'password' => ['required', 'string', 'min:8', 'max:120', 'confirmed'],
        ], [
            'password.required' => 'Debes escribir una nueva contraseña.',
            'password.min' => 'La nueva contraseña debe tener al menos 8 caracteres.',
            'password.confirmed' => 'La confirmación de contraseña no coincide.',
        ]);

        // Evitar que la nueva contraseña coincida con la contraseña temporal actual
        if (is_string($usuario->password) && Hash::check($datos['password'], $usuario->password)) {
            throw ValidationException::withMessages([
                'password' => 'La nueva contraseña debe ser diferente a la contraseña temporal.',
            ]);
        }

        $usuario->update([
            'password' => Hash::make($datos['password']),
            'debe_cambiar_password' => false,
            'password_temporal_generada_at' => null,
        ]);

        return redirect()
            ->route('taller.computadoras.dashboard')
            ->with('success', 'Contraseña actualizada correctamente. Ya puedes continuar operando en el taller.');
    }
}

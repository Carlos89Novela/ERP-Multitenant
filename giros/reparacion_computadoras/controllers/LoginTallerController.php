<?php

/**
 * ============================================================================
 * Controlador de Acceso al Taller de Computadoras (LoginTallerController)
 * ============================================================================
 * Gestiona la autenticación, restauración de sesión persistente mediante
 * cookies y cierre de sesión para el giro de reparación de computadoras:
 * - Constantes de nombres de cookies y duración de 30 días.
 * - Registro de namespace de vistas locales (`taller_computadoras`).
 * - Restauración de sesión desde cookie firmada/validada si aplica.
 * - Visualización del formulario de inicio de sesión (`showLogin`), validación
 *   de credenciales y estado de cuenta (`login`) y cierre de sesión (`logout`).
 */

namespace Giros\ReparacionComputadoras\Controllers;

use Giros\ReparacionComputadoras\Models\UsuarioTaller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\View;

class LoginTallerController extends Controller
{
    // ------------------------------------------------------------------------
    // Constantes de cookies y vigencia de sesión/recordatorio
    // ------------------------------------------------------------------------

    private const COOKIE_CORREO = 'taller_rep_correo_recordado';

    private const COOKIE_SESION_ABIERTA = 'taller_rep_sesion_persistente';

    private const MINUTOS_TREINTA_DIAS = 43200;

    // ------------------------------------------------------------------------
    // Utilidades de vistas y restauración de sesión persistente
    // ------------------------------------------------------------------------

    /**
     * Registra el espacio de nombres de vistas correspondiente al giro de
     * reparación de computadoras.
     */
    private function registrarVistasLocales(): void
    {
        View::addNamespace('taller_computadoras', base_path('giros/reparacion_computadoras/views'));
    }

    /**
     * Intenta restaurar la sesión del taller a partir de la cookie de sesión
     * persistente si el usuario aún no tiene sesión activa y la cookie no ha
     * expirado.
     */
    private function restaurarSesionPersistenteSiAplica(Request $request): bool
    {
        if ($request->session()->has('taller_computadoras.usuario_id')) {
            return true;
        }

        $rawCookie = $request->cookie(self::COOKIE_SESION_ABIERTA);
        if (! is_string($rawCookie) || $rawCookie === '') {
            return false;
        }

        $datosCookie = json_decode($rawCookie, true);
        if (! is_array($datosCookie)) {
            return false;
        }

        $usuarioId = filter_var($datosCookie['usuario_id'] ?? null, FILTER_VALIDATE_INT);
        $expiraEn = filter_var($datosCookie['expira_en'] ?? null, FILTER_VALIDATE_INT);

        // Validar integridad de identificadores y vigencia temporal
        if ($usuarioId === false || (int) $usuarioId <= 0 || $expiraEn === false || time() > (int) $expiraEn) {
            return false;
        }

        /** @var UsuarioTaller|null $usuario */
        $usuario = UsuarioTaller::query()->find((int) $usuarioId);
        if (! $usuario || ! $usuario->activo) {
            return false;
        }

        $request->session()->regenerate();
        $request->session()->put('taller_computadoras', [
            'usuario_id' => $usuario->id,
            'empresa_id' => $usuario->empresa_id,
            'rol' => $usuario->rol_empresa,
            'nombre' => $usuario->name,
        ]);

        return true;
    }

    // ------------------------------------------------------------------------
    // Inicio de sesión, autenticación y cierre de sesión
    // ------------------------------------------------------------------------

    /**
     * Muestra la vista de login del taller, o redirige al flujo correspondiente
     * si se restaura una sesión persistente válida.
     */
    public function showLogin(Request $request)
    {
        if ($this->restaurarSesionPersistenteSiAplica($request)) {
            $uAct = UsuarioTaller::query()->find($request->session()->get('taller_computadoras.usuario_id'));
            if ($uAct && (bool) $uAct->debe_cambiar_password) {
                return redirect()->route('taller.computadoras.password.temporal');
            }

            $rolPostLogin = str_replace(['-', ' '], '_', mb_strtolower(trim((string) ($uAct->rol_empresa ?? ''))));
        return (str_contains($rolPostLogin, 'mostrador') || $rolPostLogin === 'cajero')
            ? redirect()->route('taller.computadoras.pos')
            : redirect()->route('taller.computadoras.dashboard');
        }

        $this->registrarVistasLocales();

        // Consultar empresa activa del giro y su plantilla visual vigente
        $empresa = DB::connection('mysql')
            ->table('empresas')
            ->where('giro_comercial', 'reparacion_computadoras')
            ->where('activa', true)
            ->orderBy('id')
            ->first();

        $template = $empresa
            ? DB::connection('mysql')
                ->table('template_configuraciones')
                ->where('empresa_id', $empresa->id)
                ->where('activo', true)
                ->orderByDesc('id')
                ->first()
            : null;

        // Recuperar estado de correo recordado y casillas de preferencia
        $correoRecordadoRaw = $request->cookie(self::COOKIE_CORREO);
        $correoRecordado = (is_string($correoRecordadoRaw) && filter_var(trim($correoRecordadoRaw), FILTER_VALIDATE_EMAIL))
            ? trim(mb_strtolower($correoRecordadoRaw))
            : null;

        $sesionAbiertaCookie = $request->cookie(self::COOKIE_SESION_ABIERTA);
        $mantenerSesionMarcado = old('_submitted')
            ? (bool) old('mantener_sesion', false)
            : (is_string($sesionAbiertaCookie) && $sesionAbiertaCookie !== '');

        $recordarUsuarioMarcado = old('_submitted')
            ? (bool) old('recordar_usuario', false)
            : ($correoRecordado !== null);

        return view('taller_computadoras::login', [
            'empresa' => $empresa,
            'template' => $template,
            'correoRecordado' => $correoRecordado,
            'recordarUsuarioMarcado' => $recordarUsuarioMarcado,
            'mantenerSesionMarcado' => $mantenerSesionMarcado,
        ]);
    }

    /**
     * Procesa las credenciales enviadas, inicia la sesión del taller,
     * configura las cookies de recordatorio/persistencia y redirige a cambio
     * de contraseña temporal o al dashboard.
     */
    public function login(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'recordar_usuario' => ['nullable', 'boolean'],
            'mantener_sesion' => ['nullable', 'boolean'],
        ]);

        $email = trim(mb_strtolower($datos['email']));
        $recordarUsuario = $request->boolean('recordar_usuario');
        $mantenerSesion = $request->boolean('mantener_sesion');

        $usuario = UsuarioTaller::query()
            ->where('email', $email)
            ->first();

        if (! $usuario || ! is_string($usuario->password) || ! Hash::check($datos['password'], $usuario->password)) {
            return back()
                ->withInput($request->only('email', 'recordar_usuario', 'mantener_sesion') + ['_submitted' => '1'])
                ->withErrors(['email' => 'Correo o contraseña incorrectos.']);
        }

        if (! $usuario->activo) {
            return back()
                ->withInput($request->only('email', 'recordar_usuario', 'mantener_sesion') + ['_submitted' => '1'])
                ->withErrors(['email' => 'Esta cuenta está desactivada en el taller.']);
        }

        $request->session()->regenerate();
        $request->session()->put('taller_computadoras', [
            'usuario_id' => $usuario->id,
            'empresa_id' => $usuario->empresa_id,
            'rol' => $usuario->rol_empresa,
            'nombre' => $usuario->name,
        ]);

        $respuesta = (bool) $usuario->debe_cambiar_password
            ? redirect()->route('taller.computadoras.password.temporal')
            : (str_contains(str_replace(['-', ' '], '_', mb_strtolower(trim((string) ($usuario->rol_empresa ?? '')))), 'mostrador') || str_replace(['-', ' '], '_', mb_strtolower(trim((string) ($usuario->rol_empresa ?? '')))) === 'cajero' ? redirect()->route('taller.computadoras.pos') : redirect()->route('taller.computadoras.dashboard'));

        // Configurar cookie para recordar correo electrónico
        if ($recordarUsuario) {
            $respuesta->withCookie(Cookie::make(
                self::COOKIE_CORREO,
                $email,
                self::MINUTOS_TREINTA_DIAS
            ));
        } else {
            $respuesta->withCookie(Cookie::forget(self::COOKIE_CORREO));
        }

        // Configurar cookie para mantener sesión abierta durante 30 días
        if ($mantenerSesion) {
            $payload = json_encode([
                'usuario_id' => (int) $usuario->id,
                'expira_en' => time() + (self::MINUTOS_TREINTA_DIAS * 60),
            ], JSON_THROW_ON_ERROR);

            $respuesta->withCookie(Cookie::make(
                self::COOKIE_SESION_ABIERTA,
                $payload,
                self::MINUTOS_TREINTA_DIAS
            ));
        } else {
            $respuesta->withCookie(Cookie::forget(self::COOKIE_SESION_ABIERTA));
        }

        return $respuesta;
    }

    /**
     * Limpia los datos de sesión del taller, invalida la sesión y elimina la
     * cookie de sesión persistente.
     */
    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget('taller_computadoras');
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('taller.computadoras.login')
            ->withCookie(Cookie::forget(self::COOKIE_SESION_ABIERTA));
    }
}

<?php

/**
 * Controlador de Autogestion del Taller de Computadoras
 * (AutogestionTallerController) - ERP Multitenant
 * Persistencia en base de datos (`erp_reparacion_computadoras` / `configuraciones_taller`).
 */

namespace Giros\ReparacionComputadoras\Controllers;

use Giros\ReparacionComputadoras\Models\UsuarioTaller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;

class AutogestionTallerController extends Controller
{
    /**
     * Devuelve la clave logica en base de datos (`configuraciones_taller`) para
     * la configuracion publica de una empresa (sin uso de archivos JSON).
     */
    public static function rutaConfigJson(int $empresaId): string
    {
        return "bd://erp_reparacion_computadoras/configuraciones_taller/{$empresaId}/publica";
    }

    /**
     * Devuelve el catálogo de opciones de degradado disponibles para el fondo.
     */
    public static function catalogoDegradados(): array
    {
        return [
            'ninguno' => 'Sin degradado (limpio)',
            'oscuro_suave' => 'Degradado oscuro suave (ideal sobre imagen)',
            'diagonal_primario' => 'Diagonal con color primario y fondo',
            'horizontal_acento' => 'Horizontal sutil con color acento',
            'vertical_profundo' => 'Vertical profundo de arriba hacia abajo',
        ];
    }

    /**
     * Devuelve el catálogo de familias tipográficas permitidas en la
     * autogestión del taller.
     */
    public static function catalogoFuentes(): array
    {
        return [
            'Inter, system-ui, -apple-system, sans-serif' => 'Moderna (Inter / Sistema)',
            'Arial, Helvetica, sans-serif' => 'Arial',
            '"Times New Roman", Times, serif' => 'Times New Roman',
            'Georgia, "Times New Roman", serif' => 'Georgia',
            'Verdana, Geneva, sans-serif' => 'Verdana',
            'Tahoma, Geneva, sans-serif' => 'Tahoma',
            '"Trebuchet MS", Helvetica, sans-serif' => 'Trebuchet MS',
            '"Courier New", Courier, monospace' => 'Courier New',
            'Impact, Haettenschweiler, "Arial Narrow Bold", sans-serif' => 'Impact',
        ];
    }

    /**
     * Carga la configuración pública de la empresa combinando valores por
     * defecto con los datos persistidos en JSON.
     */
    protected static function conexionGiroBd()
    {
        $dbCfg = config('database.connections.mysql', []);
        $dbCfg['database'] = 'erp_reparacion_computadoras';
        config(['database.connections.taller_rep_db' => $dbCfg]);
        DB::purge('taller_rep_db');

        return DB::connection('taller_rep_db');
    }

    protected static function leerConfigBd(int $empresaId, string $clave): ?array
    {
        try {
            $conn = static::conexionGiroBd();
            $schema = \Illuminate\Support\Facades\Schema::connection('taller_rep_db');
            if (! $schema->hasTable('configuraciones_taller')) {
                return null;
            }
            $fila = $conn->table('configuraciones_taller')
                ->where('empresa_id', $empresaId)
                ->where('clave', $clave)
                ->first();
            if (! $fila || ! isset($fila->valor_json)) {
                return null;
            }
            $decoded = is_array($fila->valor_json) ? $fila->valor_json : json_decode((string) $fila->valor_json, true);

            return is_array($decoded) ? $decoded : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected static function guardarConfigBd(int $empresaId, string $clave, array $datos): void
    {
        $conn = static::conexionGiroBd();
        $schema = \Illuminate\Support\Facades\Schema::connection('taller_rep_db');
        if (! $schema->hasTable('configuraciones_taller')) {
            $schema->create('configuraciones_taller', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('empresa_id')->index();
                $table->string('clave', 80)->index();
                $table->longText('valor_json')->nullable();
                $table->timestamps();
                $table->unique(['empresa_id', 'clave']);
            });
        }

        $conn->table('configuraciones_taller')->updateOrInsert(
            ['empresa_id' => $empresaId, 'clave' => $clave],
            [
                'valor_json' => json_encode($datos, JSON_UNESCAPED_UNICODE),
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
    }

    public static function cargarPromosDescuentosPosBd(int $empresaId): array
    {
        return static::leerConfigBd($empresaId, 'promociones_descuentos') ?? [];
    }

    public static function guardarPromosDescuentosPosBd(int $empresaId, array $datos): void
    {
        static::guardarConfigBd($empresaId, 'promociones_descuentos', $datos);
    }
    public static function cargarConfiguracionPublica(int $empresaId): array
    {
        $defaults = [
            'hero_badge' => 'Servicio técnico especializado',
            'hero_titulo' => 'Diagnóstico, reparación y mantenimiento de laptops y PCs',
            'descripcion' => '',
            'telefono' => '',
            'whatsapp' => '',
            'direccion' => '',
            'horario' => 'Lun - Vie 9:00 a 18:00',
            'fuente_familia' => 'Inter, system-ui, -apple-system, sans-serif',
            'color_primario' => '#6366f1',
            'color_acento' => '#10b981',
            'icono_predeterminado' => '💻',
            'color_fondo' => '#09090b',
            'color_tarjeta' => '#111115',
            'fondo_imagen' => '',
            'fondo_degradado' => 'oscuro_suave',
            'fondo_estatico' => true,
            'transparencia_flotantes' => 25,
            'carrusel_intervalo_ms' => 4500,
            'imagenes' => [],
            'servicios' => [
                [
                    'titulo' => 'Diagnóstico y hardware',
                    'descripcion' => 'Revisión de fuente, tarjeta madre, pantallas, teclados, baterías y ventilación.',
                ],
                [
                    'titulo' => 'Almacenamiento y velocidad',
                    'descripcion' => 'Migración a SSD/NVMe, ampliación de memoria RAM y limpieza térmica preventiva.',
                ],
                [
                    'titulo' => 'Sistema y respaldo',
                    'descripcion' => 'Instalación limpia de sistema operativo, controladores, antivirus y respaldo de datos.',
                ],
            ],
            'promociones' => [],
        ];

        $decoded = static::leerConfigBd($empresaId, 'publica');
        if (! is_array($decoded)) {
            return $defaults;
        }

        return array_replace($defaults, $decoded, [
            'imagenes' => is_array($decoded['imagenes'] ?? null) ? $decoded['imagenes'] : $defaults['imagenes'],
            'servicios' => is_array($decoded['servicios'] ?? null) ? $decoded['servicios'] : $defaults['servicios'],
            'promociones' => is_array($decoded['promociones'] ?? null) ? $decoded['promociones'] : $defaults['promociones'],
        ]);
    }

    public static function guardarConfiguracionPublica(int $empresaId, array $data): void
    {
        static::guardarConfigBd($empresaId, 'publica', $data);
    }
        public static function cargarConfiguracionPorAmbitoUsuario(int $empresaId, string $ambito, ?int $usuarioId = null): array
    {
        $baseCfg = static::cargarConfiguracionPorAmbito($empresaId, $ambito);
        if ($ambito === 'internas' && $usuarioId) {
            $rutaUsr = storage_path("app/giros/reparacion_computadoras/empresa_{$empresaId}_usuario_{$usuarioId}_internas.json");
            if (file_exists($rutaUsr)) {
                $decoded = json_decode((string) file_get_contents($rutaUsr), true);
                if (is_array($decoded)) {
                    return array_replace_recursive($baseCfg, $decoded);
                }
            }
        }

        return $baseCfg;
    }

    public static function cargarConfiguracionPorAmbito(int $empresaId, string $ambito = 'publica'): array
    {
        $ambito = in_array($ambito, ['publica', 'internas', 'promociones_descuentos'], true) ? $ambito : 'publica';
        $baseConfig = static::cargarConfiguracionPublica($empresaId);

        if ($ambito === 'publica') {
            return $baseConfig;
        }

        $internasDefaults = [
            'titulo_panel' => 'Panel de Control — Reparación de Computadoras',
            'subtitulo_panel' => 'Gestión operativa aislada del taller',
            'fuente_familia' => $baseConfig['fuente_familia'] ?? 'Inter, system-ui, -apple-system, sans-serif',
            'icono_predeterminado' => $baseConfig['icono_predeterminado'] ?? '💻',
            'color_primario' => $baseConfig['color_primario'] ?? '#6366f1',
            'color_acento' => $baseConfig['color_acento'] ?? '#10b981',
            'color_fondo' => $baseConfig['color_fondo'] ?? '#09090b',
            'color_tarjeta' => $baseConfig['color_tarjeta'] ?? '#111115',
            'mostrar_metricas' => true,
            'mostrar_ultimas_ordenes' => true,
        ];

        $guardadas = $baseConfig['internas'] ?? [];
        if (! is_array($guardadas)) {
            $guardadas = [];
        }

        return array_replace($internasDefaults, $guardadas);
    }

    // ------------------------------------------------------------------------
    // Vista de autogestión y actualización de ajustes generales
    // ------------------------------------------------------------------------

    /**
     * Renderiza la vista de autogestión del taller cargando los datos de la
     * empresa, plantilla activa, ámbitos, pestaña activa y catálogos.
     */
    public function edit(Request $request)
    {
        View::addNamespace('taller_computadoras', base_path('giros/reparacion_computadoras/views'));

        /** @var UsuarioTaller $usuario */
        $usuario = $request->attributes->get('usuario_taller');

        $empresa = DB::connection('mysql')
            ->table('empresas')
            ->where('id', $usuario->empresa_id)
            ->first();

        $template = $empresa
            ? DB::connection('mysql')
                ->table('template_configuraciones')
                ->where('empresa_id', $empresa->id)
                ->where('activo', true)
                ->orderByDesc('id')
                ->first()
            : null;

        $ambito = (string) $request->query('ambito', $request->input('ambito', 'publica'));
        $ambito = in_array($ambito, ['publica', 'internas', 'promociones_descuentos'], true) ? $ambito : 'publica';
        $tabActivo = (string) $request->query('tab', 'general');
        $tabActivo = in_array($tabActivo, ['general', 'carrusel', 'servicios', 'promociones'], true) ? $tabActivo : 'general';

        $configPublica = static::cargarConfiguracionPublica((int) $usuario->empresa_id);
        $configInternas = static::cargarConfiguracionPorAmbitoUsuario((int) $usuario->empresa_id, 'internas', (int) $usuario->id);
        $config = $ambito === 'internas' ? $configInternas : $configPublica;

        return view('taller_computadoras::autogestion', [
            'usuario' => $usuario,
            'empresa' => $empresa,
            'template' => $template,
            'ambito' => $ambito,
            'tabActivo' => $tabActivo,
            'config' => $config,
            'configPublica' => $configPublica,
            'configInternas' => $configInternas,
            'fuentes' => static::catalogoFuentes(),
            'degradados' => static::catalogoDegradados(),
        ]);
    }

    /**
     * Valida y guarda los ajustes generales del nombre de empresa y del
     * ámbito seleccionado (`internas` o `publica`), gestionando el archivo de
     * imagen de fondo.
     */
    public function updateGeneral(Request $request): RedirectResponse
    {
        $ambito = (string) $request->input('ambito', 'publica');
        $ambito = in_array($ambito, ['publica', 'internas', 'promociones_descuentos'], true) ? $ambito : 'publica';

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string', 'max:600'],
            'hero_badge' => ['nullable', 'string', 'max:100'],
            'hero_titulo' => ['nullable', 'string', 'max:180'],
            'titulo_panel' => ['nullable', 'string', 'max:160'],
            'subtitulo_panel' => ['nullable', 'string', 'max:220'],
            'mostrar_metricas' => ['nullable', 'boolean'],
            'mostrar_ultimas_ordenes' => ['nullable', 'boolean'],
            'telefono' => ['nullable', 'string', 'max:40'],
            'whatsapp' => ['nullable', 'string', 'max:40'],
            'direccion' => ['nullable', 'string', 'max:250'],
            'horario' => ['nullable', 'string', 'max:120'],
            'icono_predeterminado' => ['nullable', 'string', 'max:16'],
            'fuente_familia' => ['nullable', 'string', 'max:160'],
            'fondo_imagen_archivo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:6144'],
            'fondo_degradado' => ['nullable', 'string', 'max:60'],
            'fondo_estatico' => ['nullable', 'boolean'],
            'quitar_fondo_imagen' => ['nullable', 'boolean'],
            'transparencia_flotantes' => ['nullable', 'integer', 'min:0', 'max:85'],
            'color_primario' => ['required', 'string', 'max:30'],
            'color_acento' => ['required', 'string', 'max:30'],
            'color_fondo' => ['required', 'string', 'max:30'],
            'color_tarjeta' => ['required', 'string', 'max:30'],
        ]);

        /** @var UsuarioTaller $usuario */
        $usuario = $request->attributes->get('usuario_taller');
        $empresaId = (int) $usuario->empresa_id;

        // Actualizar nombre comercial de la empresa en la base principal
        DB::connection('mysql')
            ->table('empresas')
            ->where('id', $empresaId)
            ->update([
                'nombre' => $datos['nombre'],
                'updated_at' => now(),
            ]);

        $config = static::cargarConfiguracionPublica($empresaId);
        $fuentesValidas = array_keys(static::catalogoFuentes());
        $fuenteElegida = $datos['fuente_familia'] ?? 'Inter, system-ui, -apple-system, sans-serif';
        if (! in_array($fuenteElegida, $fuentesValidas, true)) {
            $fuenteElegida = 'Inter, system-ui, -apple-system, sans-serif';
        }

        if ($ambito === 'internas') {
            $datosInternasUsr = [
                'titulo_panel' => $datos['titulo_panel'] ?: 'Panel de Control — Reparación de Computadoras',
                'subtitulo_panel' => $datos['subtitulo_panel'] ?? '',
                'fuente_familia' => $fuenteElegida,
                'icono_predeterminado' => $datos['icono_predeterminado'] ?: '💻',
                'color_primario' => $datos['color_primario'],
                'color_acento' => $datos['color_acento'],
                'color_fondo' => $datos['color_fondo'],
                'color_tarjeta' => $datos['color_tarjeta'],
                'mostrar_metricas' => $request->boolean('mostrar_metricas'),
                'mostrar_ultimas_ordenes' => $request->boolean('mostrar_ultimas_ordenes'),
            ];
            static::guardarConfiguracionInternasUsuario($empresaId, (int) $usuario->id, $datosInternasUsr);

            return redirect()
                ->route('taller.computadoras.autogestion', ['ambito' => $ambito, 'tab' => $request->input('tab', 'general')])
                ->with('status', 'Configuración de las páginas internas guardada para tu usuario.');
        } else {
            $config['color_primario'] = $datos['color_primario'];
            $config['color_acento'] = $datos['color_acento'];
            $config['icono_predeterminado'] = $datos['icono_predeterminado'] ?: '💻';
            $config['descripcion'] = $datos['descripcion'] ?? '';
            $config['hero_badge'] = $datos['hero_badge'] ?: 'Servicio técnico especializado';
            $config['hero_titulo'] = $datos['hero_titulo'] ?: 'Diagnóstico, reparación y mantenimiento de laptops y PCs';
            $config['telefono'] = $datos['telefono'] ?? '';
            $config['whatsapp'] = $datos['whatsapp'] ?? '';
            $config['direccion'] = $datos['direccion'] ?? '';
            $config['horario'] = $datos['horario'] ?? '';
            $config['fuente_familia'] = $fuenteElegida;
            $config['color_fondo'] = $datos['color_fondo'];
            $config['color_tarjeta'] = $datos['color_tarjeta'];

            // Gestionar eliminación o subida de imagen de fondo pública
            if ($request->boolean('quitar_fondo_imagen')) {
                $actualImg = ltrim((string) ($config['fondo_imagen'] ?? ''), '/');
                if ($actualImg !== '' && str_starts_with($actualImg, 'uploads/giros/reparacion_computadoras/')) {
                    $full = public_path($actualImg);
                    if (file_exists($full)) {
                        @unlink($full);
                    }
                }
                $config['fondo_imagen'] = '';
            } elseif ($request->hasFile('fondo_imagen_archivo')) {
                $actualImg = ltrim((string) ($config['fondo_imagen'] ?? ''), '/');
                if ($actualImg !== '' && str_starts_with($actualImg, 'uploads/giros/reparacion_computadoras/')) {
                    $full = public_path($actualImg);
                    if (file_exists($full)) {
                        @unlink($full);
                    }
                }

                $relDir = "uploads/giros/reparacion_computadoras/empresa_{$empresaId}";
                $absDir = public_path($relDir);
                if (! is_dir($absDir)) {
                    mkdir($absDir, 0777, true);
                }

                $archivo = $request->file('fondo_imagen_archivo');
                $ext = strtolower($archivo->getClientOriginalExtension() ?: 'jpg');
                $nombreFondo = 'fondo_' . time() . '_' . Str::random(6) . '.' . $ext;
                $archivo->move($absDir, $nombreFondo);
                $config['fondo_imagen'] = '/' . trim($relDir, '/') . '/' . $nombreFondo;
            }

            $degradadosValidos = array_keys(static::catalogoDegradados());
            $degElegido = $datos['fondo_degradado'] ?? 'oscuro_suave';
            $config['fondo_degradado'] = in_array($degElegido, $degradadosValidos, true) ? $degElegido : 'oscuro_suave';
            $config['fondo_estatico'] = $request->boolean('fondo_estatico');
            $config['transparencia_flotantes'] = max(0, min(85, (int) ($datos['transparencia_flotantes'] ?? 25)));
        }

        static::guardarConfiguracionPublica($empresaId, $config);

        return redirect()
            ->route('taller.computadoras.autogestion', ['ambito' => $ambito, 'tab' => $request->input('tab', 'general')])
            ->with('status', $ambito === 'internas'
                ? 'Configuración de las páginas internas guardada.'
                : 'Configuración de la página pública guardada.');
    }

    // ------------------------------------------------------------------------
    // Gestión de carrusel, servicios y promociones públicas
    // ------------------------------------------------------------------------

    /**
     * Actualiza el intervalo de transición del carrusel público en
     * milisegundos.
     */
    public function actualizarCarruselConfig(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'carrusel_segundos' => ['required', 'numeric', 'min:1.5', 'max:30'],
        ]);

        /** @var UsuarioTaller $usuario */
        $usuario = $request->attributes->get('usuario_taller');
        $empresaId = (int) $usuario->empresa_id;

        $config = static::cargarConfiguracionPublica($empresaId);
        $seg = max(1.5, min(30, (float) $datos['carrusel_segundos']));
        $config['carrusel_intervalo_ms'] = (int) round($seg * 1000);
        static::guardarConfiguracionPublica($empresaId, $config);

        return redirect()
            ->route('taller.computadoras.autogestion', ['ambito' => 'publica', 'tab' => 'carrusel'])
            ->with('status', 'Velocidad del carrusel actualizada.');
    }

    /**
     * Sube una nueva imagen al directorio público de la empresa y la agrega
     * al carrusel.
     */
    public function agregarImagen(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'imagen' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'titulo' => ['nullable', 'string', 'max:120'],
            'subtitulo' => ['nullable', 'string', 'max:200'],
        ]);

        /** @var UsuarioTaller $usuario */
        $usuario = $request->attributes->get('usuario_taller');
        $empresaId = (int) $usuario->empresa_id;

        $relDir = "uploads/giros/reparacion_computadoras/empresa_{$empresaId}";
        $absDir = public_path($relDir);
        if (! is_dir($absDir)) {
            mkdir($absDir, 0777, true);
        }

        $ext = strtolower($datos['imagen']->getClientOriginalExtension() ?: 'jpg');
        $filename = 'slide_' . time() . '_' . Str::random(6) . '.' . $ext;
        $datos['imagen']->move($absDir, $filename);

        $config = static::cargarConfiguracionPublica($empresaId);
        $config['imagenes'][] = [
            'id' => Str::uuid()->toString(),
            'url' => '/' . trim($relDir, '/') . '/' . $filename,
            'titulo' => $datos['titulo'] ?? '',
            'subtitulo' => $datos['subtitulo'] ?? '',
        ];

        static::guardarConfiguracionPublica($empresaId, $config);

        return redirect()
            ->route('taller.computadoras.autogestion', ['ambito' => 'publica', 'tab' => 'carrusel'])
            ->with('status', 'Imagen agregada al carrusel.');
    }

    /**
     * Elimina una imagen del carrusel por su identificador y borra su archivo
     * físico si pertenece a la carpeta de cargas del giro.
     */
    public function eliminarImagen(Request $request, string $imagenId): RedirectResponse
    {
        /** @var UsuarioTaller $usuario */
        $usuario = $request->attributes->get('usuario_taller');
        $empresaId = (int) $usuario->empresa_id;

        $config = static::cargarConfiguracionPublica($empresaId);
        $restantes = [];

        foreach ($config['imagenes'] as $img) {
            if (($img['id'] ?? '') === $imagenId) {
                $url = ltrim((string) ($img['url'] ?? ''), '/');
                if ($url !== '' && str_starts_with($url, 'uploads/giros/reparacion_computadoras/')) {
                    $full = public_path($url);
                    if (file_exists($full)) {
                        @unlink($full);
                    }
                }
                continue;
            }
            $restantes[] = $img;
        }

        $config['imagenes'] = array_values($restantes);
        static::guardarConfiguracionPublica($empresaId, $config);

        return redirect()
            ->route('taller.computadoras.autogestion', ['ambito' => 'publica', 'tab' => 'carrusel'])
            ->with('status', 'Imagen eliminada del carrusel.');
    }

    /**
     * Agrega un nuevo servicio a la lista pública de la empresa.
     */
    public function agregarServicio(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'titulo' => ['required', 'string', 'max:120'],
            'descripcion' => ['required', 'string', 'max:300'],
        ]);

        /** @var UsuarioTaller $usuario */
        $usuario = $request->attributes->get('usuario_taller');
        $empresaId = (int) $usuario->empresa_id;

        $config = static::cargarConfiguracionPublica($empresaId);
        $config['servicios'][] = [
            'id' => Str::uuid()->toString(),
            'titulo' => $datos['titulo'],
            'descripcion' => $datos['descripcion'],
        ];
        static::guardarConfiguracionPublica($empresaId, $config);

        return redirect()
            ->route('taller.computadoras.autogestion', ['ambito' => 'publica', 'tab' => 'servicios'])
            ->with('status', 'Servicio agregado.');
    }

    /**
     * Elimina un servicio de la configuración pública según su índice.
     */
    public function eliminarServicio(Request $request, int $indice): RedirectResponse
    {
        /** @var UsuarioTaller $usuario */
        $usuario = $request->attributes->get('usuario_taller');
        $empresaId = (int) $usuario->empresa_id;

        $config = static::cargarConfiguracionPublica($empresaId);
        if (isset($config['servicios'][$indice])) {
            unset($config['servicios'][$indice]);
            $config['servicios'] = array_values($config['servicios']);
            static::guardarConfiguracionPublica($empresaId, $config);
        }

        return redirect()
            ->route('taller.computadoras.autogestion', ['ambito' => 'publica', 'tab' => 'servicios'])
            ->with('status', 'Servicio eliminado.');
    }

    /**
     * Agrega una promoción pública a la configuración de la empresa.
     */
    public function agregarPromocion(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'titulo' => ['required', 'string', 'max:120'],
            'descripcion' => ['required', 'string', 'max:300'],
            'etiqueta' => ['nullable', 'string', 'max:50'],
        ]);

        /** @var UsuarioTaller $usuario */
        $usuario = $request->attributes->get('usuario_taller');
        $empresaId = (int) $usuario->empresa_id;

        $config = static::cargarConfiguracionPublica($empresaId);
        $config['promociones'][] = [
            'id' => Str::uuid()->toString(),
            'titulo' => $datos['titulo'],
            'descripcion' => $datos['descripcion'],
            'etiqueta' => $datos['etiqueta'] ?? 'PROMO',
        ];
        static::guardarConfiguracionPublica($empresaId, $config);

        return redirect()
            ->route('taller.computadoras.autogestion', ['ambito' => 'publica', 'tab' => 'promociones'])
            ->with('status', 'Promoción agregada.');
    }

    /**
     * Elimina una promoción pública de la configuración según su índice.
     */
    public function eliminarPromocion(Request $request, int $indice): RedirectResponse
    {
        /** @var UsuarioTaller $usuario */
        $usuario = $request->attributes->get('usuario_taller');
        $empresaId = (int) $usuario->empresa_id;

        $config = static::cargarConfiguracionPublica($empresaId);
        if (isset($config['promociones'][$indice])) {
            unset($config['promociones'][$indice]);
            $config['promociones'] = array_values($config['promociones']);
            static::guardarConfiguracionPublica($empresaId, $config);
        }

        return redirect()
            ->route('taller.computadoras.autogestion', ['ambito' => 'publica', 'tab' => 'promociones'])
            ->with('status', 'Promoción eliminada.');
    }

    // ------------------------------------------------------------------------
    // Reglas de combos y descuentos para POS
    // ------------------------------------------------------------------------

    /**
     * Crea o actualiza una regla de combo/descuento en el archivo JSON de
     * promociones POS y sincroniza los campos legacy de `primera_orden`.
     */
    public function guardarReglasDescuentoPos(\Illuminate\Http\Request $request)
    {
        $datos = $request->validate([
            'combo_id' => ['nullable', 'string', 'max:80'],
            'combo_nombre' => ['required', 'string', 'max:140'],
            'combo_descripcion' => ['nullable', 'string', 'max:250'],
            'combo_tipo' => ['required', 'in:2x1,segundo_al_porcentaje,descuento_porcentaje,descuento_monto_fijo,precio_fijo_combo,primera_orden'],
            'combo_valor' => ['nullable', 'numeric', 'min:0'],
            'combo_precio' => ['nullable', 'numeric', 'min:0'],
            'combo_tope' => ['nullable', 'numeric', 'min:0'],
            'combo_primera_modo' => ['nullable', 'in:porcentaje,monto_fijo'],
            'combo_cupon' => ['nullable', 'string', 'max:50'],
            'combo_dias' => ['nullable', 'array'],
            'combo_hora_inicio' => ['nullable', 'string', 'max:10'],
            'combo_hora_fin' => ['nullable', 'string', 'max:10'],
            'combo_fecha_inicio' => ['nullable', 'string', 'max:30'],
            'combo_fecha_fin' => ['nullable', 'string', 'max:30'],
            'combo_items' => ['nullable', 'array'],
            'combo_categoria' => ['nullable', 'string', 'max:120'],
            'combo_sucursales' => ['nullable', 'array'],
        ]);

        $usuario = \Illuminate\Support\Facades\Auth::user();
        $empresaId = (int) ($usuario->empresa_id ?? $request->session()->get('taller_empresa_id', 1) ?: 1);
        $actual = static::cargarPromosDescuentosPosBd($empresaId);
        $combos = is_array($actual['combos'] ?? null) ? $actual['combos'] : [];

        $tipo = (string) $datos['combo_tipo'];
        $valorDesc = isset($datos['combo_valor']) && $datos['combo_valor'] !== ''
            ? round((float) $datos['combo_valor'], 2)
            : ($tipo === '2x1' ? 100.0 : 0.0);

        $precioCombo = isset($datos['combo_precio']) && $datos['combo_precio'] !== ''
            ? round((float) $datos['combo_precio'], 2)
            : null;

        $tope = isset($datos['combo_tope']) && $datos['combo_tope'] !== ''
            ? round((float) $datos['combo_tope'], 2)
            : null;

        $primeraModo = (string) ($datos['combo_primera_modo'] ?? 'porcentaje');
        $diasSel = array_values(array_unique(array_map('intval', $datos['combo_dias'] ?? [0, 1, 2, 3, 4, 5, 6])));
        $itemsSel = array_values(array_unique(array_filter(array_map('trim', (array) ($datos['combo_items'] ?? [])))));
        $sucsSel = array_values(array_unique(array_filter(array_map('strval', (array) ($datos['combo_sucursales'] ?? [])))));

        $comboEditId = trim((string) ($datos['combo_id'] ?? ''));
        $registro = [
            'id' => $comboEditId !== '' ? $comboEditId : ('cmb_' . uniqid()),
            'nombre' => trim((string) $datos['combo_nombre']),
            'descripcion' => trim((string) ($datos['combo_descripcion'] ?? '')),
            'tipo' => $tipo,
            'valor' => $valorDesc,
            'precio_combo' => $precioCombo,
            'tope' => $tope,
            'primera_modo' => $primeraModo,
            'cupon' => strtoupper(trim((string) ($datos['combo_cupon'] ?? ''))),
            'dias_semana' => $diasSel,
            'hora_inicio' => trim((string) ($datos['combo_hora_inicio'] ?? '')),
            'hora_fin' => trim((string) ($datos['combo_hora_fin'] ?? '')),
            'fecha_inicio' => trim((string) ($datos['combo_fecha_inicio'] ?? '')),
            'fecha_fin' => trim((string) ($datos['combo_fecha_fin'] ?? '')),
            'items' => $itemsSel,
            'categoria' => trim((string) ($datos['combo_categoria'] ?? '')),
            'sucursales' => $sucsSel,
            'solo_primera_orden' => $tipo === 'primera_orden',
            'activo' => true,
        ];

        // Actualizar existente o anexar nuevo combo
        if ($comboEditId !== '') {
            $encontrado = false;
            foreach ($combos as $idx => $c) {
                if ((string) ($c['id'] ?? '') === $comboEditId) {
                    $registro['activo'] = (bool) ($c['activo'] ?? true);
                    $combos[$idx] = $registro;
                    $encontrado = true;
                    break;
                }
            }
            if (! $encontrado) {
                $combos[] = $registro;
            }
        } else {
            $combos[] = $registro;
        }

        // Sincronizar campos legacy de primera_orden para compatibilidad con POS
        $primeraActiva = false;
        $primeraTipo = 'porcentaje';
        $primeraValor = 0;
        $primeraTope = null;
        $primeraSucs = [];
        foreach ($combos as $c) {
            if (($c['tipo'] ?? '') === 'primera_orden' && ($c['activo'] ?? true)) {
                $primeraActiva = true;
                $primeraTipo = (string) ($c['primera_modo'] ?? 'porcentaje');
                $primeraValor = (float) ($c['valor'] ?? 0);
                $primeraTope = $c['tope'] ?? null;
                $primeraSucs = (array) ($c['sucursales'] ?? []);
                break;
            }
        }

        $nuevaCfg = [
            'primera_orden_activa' => $primeraActiva,
            'primera_orden_tipo' => $primeraTipo,
            'primera_orden_valor' => $primeraValor,
            'primera_orden_tope' => $primeraTope,
            'primera_orden_sucursales' => $primeraSucs,
            'combos' => array_values($combos),
            'actualizado_en' => now()->toDateTimeString(),
        ];

        static::guardarPromosDescuentosPosBd($empresaId, $nuevaCfg);

        return redirect()
            ->route('taller.computadoras.autogestion', ['ambito' => 'promociones_descuentos'])
            ->with('status', 'Promoción / descuento guardado correctamente.');
    }

    /**
     * Alterna o establece el estado activo/inactivo de un combo o regla POS.
     */
    public function actualizarComboPos(\Illuminate\Http\Request $request, string $comboId)
    {
        $usuario = \Illuminate\Support\Facades\Auth::user();
        $empresaId = (int) ($usuario->empresa_id ?? $request->session()->get('taller_empresa_id', 1) ?: 1);
        $actual = static::cargarPromosDescuentosPosBd($empresaId);
        $combos = is_array($actual['combos'] ?? null) ? $actual['combos'] : [];

        foreach ($combos as $idx => $cmb) {
            if ((string) ($cmb['id'] ?? '') === $comboId) {
                if ($request->has('toggle_activo')) {
                    $combos[$idx]['activo'] = ! (bool) ($cmb['activo'] ?? true);
                } else {
                    $combos[$idx]['activo'] = $request->boolean('activo', true);
                }
                break;
            }
        }

        $actual['combos'] = array_values($combos);
        $actual['actualizado_en'] = now()->toDateTimeString();
        static::guardarPromosDescuentosPosBd($empresaId, $actual);

        return redirect()
            ->route('taller.computadoras.autogestion', ['ambito' => 'promociones_descuentos'])
            ->with('status', 'Estado de la promoción / combo actualizado.');
    }

    /**
     * Elimina un combo o regla de descuento POS y ajusta el estado de la
     * promoción de primera orden si aplica.
     */
    public function eliminarComboPos(\Illuminate\Http\Request $request, string $comboId)
    {
        $usuario = \Illuminate\Support\Facades\Auth::user();
        $empresaId = (int) ($usuario->empresa_id ?? $request->session()->get('taller_empresa_id', 1) ?: 1);
        $actual = static::cargarPromosDescuentosPosBd($empresaId);
        $combos = is_array($actual['combos'] ?? null) ? $actual['combos'] : [];

        if ($comboId === 'cmb_primera_orden_default') {
            $actual['primera_orden_activa'] = false;
        }

        $combosFiltrados = array_values(array_filter($combos, function ($cmb) use ($comboId) {
            return (string) ($cmb['id'] ?? '') !== $comboId;
        }));

        $actual['combos'] = $combosFiltrados;

        // Recalcular estado de 1.ª orden si se eliminó o pausó la regla de primera orden
        $quedaActivaPrimera = false;
        foreach ($combosFiltrados as $c) {
            if (($c['tipo'] ?? '') === 'primera_orden' && ($c['activo'] ?? true)) {
                $quedaActivaPrimera = true;
                break;
            }
        }
        if ($comboId === 'cmb_primera_orden_default' || ! $quedaActivaPrimera) {
            if ($comboId === 'cmb_primera_orden_default') {
                $actual['primera_orden_activa'] = false;
            }
        }

        $actual['actualizado_en'] = now()->toDateTimeString();
        static::guardarPromosDescuentosPosBd($empresaId, $actual);

        return redirect()
            ->route('taller.computadoras.autogestion', ['ambito' => 'promociones_descuentos'])
            ->with('status', 'Promoción / descuento eliminado.');
    }
    private function exigirPermisoPromociones(\Illuminate\Http\Request $request): void
    {
        $u = $request->attributes->get('usuario_taller') ?? \Illuminate\Support\Facades\Auth::user();
        $rol = str_replace(['-', ' '], '_', mb_strtolower(trim((string) ($u->rol_empresa ?? ''))));
        if (! in_array($rol, ['propietario', 'gerente', 'subgerente', 'sub_gerente', 'admin', 'administrador'], true)) {
            abort(403, 'Solo propietario, gerente o subgerente pueden crear o modificar promociones y descuentos.');
        }
    }
    public static function guardarConfiguracionInternasUsuario(int $empresaId, int $usuarioId, array $datosInternas): void
    {
        $dir = storage_path('app/giros/reparacion_computadoras');
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $rutaUsr = $dir . "/empresa_{$empresaId}_usuario_{$usuarioId}_internas.json";
        file_put_contents($rutaUsr, json_encode($datosInternas, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
}

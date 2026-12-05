<?php
/*******************************************************************************************************************/
/*                                              Se define la clase                                                 */
/*******************************************************************************************************************/
/**
 * Class InternalFunctionsPlantillasCorreo
 *
 * Catalogo, archivos base, muestras, validacion, vista previa y render de las plantillas de correo del sistema
 * (`core_plantillas_correo`; casos de uso: recuperacion de contrasena, avisos de reservas, correo de prueba).
 * Lo comparten el administrador de plantillas (`plantillasCorreo`) y `MailTemplateService` (envio).
 *
 * Reutiliza el motor `Agente\Notify\Templates` de asistenteCorreos (sintaxis {{var}}, {{{var}}}, {{#if}}, {{#each}}) y
 * la validacion de seguridad del html (`InternalFunctionsAsistenteCorreosPlantillas::erroresHtml`). El marco comun
 * `_layout.html` (logo, direccion, contacto, redes) se aplica al renderizar y NO se edita. Sin fila en
 * `core_plantillas_correo` rige el archivo base de `functions/plantillas_correo_base/`.
 *
 * @see docs/architecture/decisions/ (ADR de unificacion del envio de correo)
 */
class InternalFunctionsPlantillasCorreo {

    /*******************************************************************/
    // Constantes
    /*******************************************************************/
    public const MAX_BYTES  = 200000;
    public const MAX_ASUNTO = 255;
    private const LAYOUT    = '_layout';

    /**
     * nombre => [titulo, cuando se envia, variables [nombre => descripcion], configurable]
     * `configurable` = tiene Activo/Motor/CC en Editar Configuracion (la prueba no: es un envio manual).
     */
    private const TIPOS = [
        'recuperar_password'  => ['Recuperación de contraseña', 'El usuario pide recuperar su contraseña desde el login.',
            ['email' => 'Email del usuario', 'reset_url' => 'Enlace de restablecimiento (un solo uso)', 'vigencia_min' => 'Minutos de validez del enlace'], true],
        'reserva_creada'      => ['Reserva creada', 'Se crea una reserva con aviso al solicitante.',
            ['nombre' => 'Nombre del solicitante', 'apellido' => 'Apellido paterno', 'estado' => 'Estado de la reserva'], true],
        'reserva_actualizada' => ['Reserva actualizada', 'Se edita una reserva y se marca avisar al solicitante.',
            ['nombre' => 'Nombre del solicitante', 'apellido' => 'Apellido paterno', 'estado' => 'Estado de la reserva'], true],
        'prueba_correo'       => ['Correo de prueba', 'Envío manual desde Sistema de Testeos para probar un motor.',
            ['asunto' => 'Asunto escrito en el formulario', 'mensaje' => 'Mensaje escrito en el formulario', 'motor' => 'Nombre del motor usado'], false],
    ];

    /** Muestras para validar y previsualizar */
    private const MUESTRAS = [
        'recuperar_password'  => ['email' => 'usuario@ejemplo.cl', 'reset_url' => 'https://ejemplo.cl/reset-password?token=abc123', 'vigencia_min' => 60],
        'reserva_creada'      => ['nombre' => 'Ana', 'apellido' => 'Pérez', 'estado' => 'Pendiente'],
        'reserva_actualizada' => ['nombre' => 'Ana', 'apellido' => 'Pérez', 'estado' => 'Confirmada'],
        'prueba_correo'       => ['asunto' => 'Prueba de correo', 'mensaje' => 'Este es un mensaje de prueba.', 'motor' => 'SMTP'],
    ];

    /*******************************************************************/
    // Catalogo: nombre => [titulo, cuando, variables, configurable]
    /*******************************************************************/
    public static function catalogo(): array {
        $out = [];
        foreach (self::TIPOS as $nombre => [$titulo, $cuando, $vars, $config]) {
            $out[$nombre] = ['titulo' => $titulo, 'cuando' => $cuando, 'variables' => $vars, 'configurable' => $config];
        }
        return $out;
    }

    /*******************************************************************/
    // ¿Existe el nombre en el catalogo? (lista blanca)
    /*******************************************************************/
    public static function existe($nombre): bool {
        return is_string($nombre) && isset(self::TIPOS[$nombre]);
    }

    /*******************************************************************/
    // Casos de uso configurables (Activo / Motor / CC en Editar Configuracion): nombre => titulo
    /*******************************************************************/
    public static function casosConfigurables(): array {
        $out = [];
        foreach (self::TIPOS as $nombre => [$titulo, , , $config]) {
            if ($config) {
                $out[$nombre] = $titulo;
            }
        }
        return $out;
    }

    /*******************************************************************/
    // Archivo base (vacio si falta)
    /*******************************************************************/
    private static function leer(string $archivo): string {
        $ruta = __DIR__ . '/plantillas_correo_base/' . $archivo;
        return is_file($ruta) ? (string) file_get_contents($ruta) : '';
    }

    /*******************************************************************/
    // Contenido base de una plantilla (html SIN marco: el marco se aplica al renderizar)
    /*******************************************************************/
    public static function base(string $nombre): array {
        if (!isset(self::TIPOS[$nombre])) {
            throw new InvalidArgumentException('La plantilla no existe.');
        }
        return [
            'html'    => self::leer($nombre . '.html'),
            'text'    => self::leer($nombre . '.txt'),
            'subject' => rtrim(self::leer($nombre . '.subject.txt')),
        ];
    }

    /*******************************************************************/
    // Variables de ejemplo de una plantilla
    /*******************************************************************/
    public static function muestras(string $nombre): array {
        if (!isset(self::MUESTRAS[$nombre])) {
            throw new InvalidArgumentException('La plantilla no existe.');
        }
        return self::MUESTRAS[$nombre];
    }

    /*******************************************************************/
    // Variables comunes del marco para vista previa / validacion (datos de ejemplo)
    /*******************************************************************/
    public static function globalesMuestra(): array {
        return [
            'brand_name'    => 'Nombre del sistema',
            'logo_url'      => '',
            'address'       => 'Dirección de ejemplo 123',
            'contact_email' => 'contacto@ejemplo.cl',
            'socials'       => [['name' => 'Facebook', 'url' => 'https://facebook.com/ejemplo']],
            'base_url'      => '',
        ];
    }

    /*******************************************************************/
    // Valida una plantilla: lista de errores legibles (vacia = valida)
    /*******************************************************************/
    public static function validar(string $nombre, string $html, string $text, string $subject): array {
        if (!isset(self::TIPOS[$nombre])) {
            return ['La plantilla «' . mb_substr($nombre, 0, 40) . '» no existe.'];
        }
        $errores = [];
        $asunto  = trim($subject);

        /*=========== Asunto ===========*/
        if ($asunto === '') {
            $errores[] = 'El asunto no puede estar vacío.';
        } elseif (preg_match('/[\r\n]/', $asunto) === 1) {
            $errores[] = 'El asunto debe ser una sola línea.';
        } elseif (mb_strlen($asunto) > self::MAX_ASUNTO) {
            $errores[] = 'El asunto supera los ' . self::MAX_ASUNTO . ' caracteres.';
        }

        /*=========== Tamano y vacios ===========*/
        if (trim($html) === '') {
            $errores[] = 'El HTML no puede estar vacío.';
        }
        if (trim($text) === '') {
            $errores[] = 'El texto plano no puede estar vacío.';
        }
        if (strlen($html) > self::MAX_BYTES) {
            $errores[] = 'El HTML supera el máximo de ' . self::MAX_BYTES . ' bytes.';
        }
        if (strlen($text) > self::MAX_BYTES) {
            $errores[] = 'El texto plano supera el máximo de ' . self::MAX_BYTES . ' bytes.';
        }

        /*=========== XSS y contenido activo en el html (misma validacion que asistenteCorreos) ===========*/
        foreach (InternalFunctionsAsistenteCorreosPlantillas::erroresHtml($html) as $e) {
            $errores[] = $e;
        }
        if ($errores !== []) {
            return $errores;
        }

        /*=========== Render con las muestras ===========*/
        try {
            $r = self::renderizar($nombre, $html, $text, $subject, self::muestras($nombre), self::globalesMuestra());
        } catch (Throwable $e) {
            return ['No se pudo renderizar con datos de ejemplo: ' . $e->getMessage()];
        }
        if ($r['missing'] !== []) {
            $errores[] = 'Usa variables que esta plantilla no recibe: ' . implode(', ', $r['missing']) . '. Revise la referencia de variables.';
        }
        if (str_contains($r['html'] . $r['text'] . $r['subject'], '{{')) {
            $errores[] = 'Quedaron llaves {{ }} sin resolver: revise la sintaxis.';
        }
        if (mb_strlen($r['subject']) > self::MAX_ASUNTO) {
            $errores[] = 'El asunto renderizado supera los ' . self::MAX_ASUNTO . ' caracteres.';
        }
        return $errores;
    }

    /*******************************************************************/
    // Vista previa con muestras: [subject, html, text, error]. Nunca lanza
    /*******************************************************************/
    public static function previsualizar(string $nombre, string $html, string $text, string $subject): array {
        try {
            if (!isset(self::TIPOS[$nombre])) {
                throw new InvalidArgumentException('La plantilla no existe.');
            }
            $r = self::renderizar($nombre, $html, $text, $subject, self::muestras($nombre), self::globalesMuestra());
            return ['subject' => $r['subject'], 'html' => $r['html'], 'text' => $r['text'], 'error' => null];
        } catch (Throwable $e) {
            return ['subject' => '', 'html' => '', 'text' => '', 'error' => $e->getMessage()];
        }
    }

    /*******************************************************************/
    // Html para `<iframe sandbox srcdoc>` (CSP propia, sin <meta>/<base>); null si no se estabiliza
    /*******************************************************************/
    public static function armarSrcdocHtml(string $html): ?string {
        return InternalFunctionsAsistenteCorreosPlantillas::armarSrcdocHtml($html);
    }

    /*******************************************************************/
    // Renderiza con el motor: carpeta temporal privada con el contenido y el marco.
    // Devuelve [subject, html, text, missing]; lanza si el motor falla (llaves sin cerrar, etc.)
    /*******************************************************************/
    public static function renderizar(string $nombre, string $html, string $text, string $subject, array $vars, array $globales): array {
        if (!isset(self::TIPOS[$nombre])) {
            throw new InvalidArgumentException('La plantilla no existe.');
        }
        // El motor es de asistenteCorreos (clase sin dependencias): se carga el archivo directamente, sin su bootstrap
        if (!class_exists('Agente\\Notify\\Templates', false)) {
            require_once __DIR__ . '/../../asistenteCorreos/functions/agente/Notify/Templates.php';
        }
        $tmp = rtrim(sys_get_temp_dir(), '/') . '/plantillas_correo_' . bin2hex(random_bytes(6));
        if (!mkdir($tmp, 0700) && !is_dir($tmp)) {
            throw new RuntimeException('No se pudo crear la carpeta temporal de render.');
        }
        try {
            file_put_contents($tmp . '/' . $nombre . '.html', $html);
            file_put_contents($tmp . '/' . $nombre . '.txt', $text);
            file_put_contents($tmp . '/' . $nombre . '.subject.txt', $subject);
            file_put_contents($tmp . '/' . self::LAYOUT . '.html', self::leer(self::LAYOUT . '.html'));
            $motor = new \Agente\Notify\Templates($tmp, $globales);
            $r     = $motor->render($nombre, $vars);
            return $r + ['missing' => $motor->missing()];
        } finally {
            foreach (glob($tmp . '/*') ?: [] as $archivo) {
                @unlink($archivo);
            }
            @rmdir($tmp);
        }
    }

}

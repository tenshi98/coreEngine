<?php
/*******************************************************************************************************************/
/*                                              Se define la clase                                                 */
/*******************************************************************************************************************/
/**
 * Politica de seguridad y sesion de la plataforma (RF-020, technical.md §6).
 *
 * Los 9 valores se editan en la configuracion de la plataforma (`core_sistemas.Config_Opciones`,
 * claves `Seguridad_*`) y se publican en un archivo JSON cache (`admin/security/securityPolicy.json`)
 * para poder leerlos en `public/index.php` antes de `session_start`, sin consultar la BD.
 *
 * - DEFAULTS: valor actual hardcodeado de cada clave y su rango.
 * - get(): lee el archivo (una sola vez por proceso) y devuelve el valor acotado o el default.
 * - publish(): escribe el archivo de forma atomica (tmp + rename, 0640).
 * - bloqueoSegundos(): duracion del bloqueo por reincidencia.
 */
class SecurityPolicyService {

    /*******************************************************************/
    // Nombre del archivo cache (dentro de ConfigAPP::APP['auditLoggerPath'])
    /*******************************************************************/
    const FILE = 'securityPolicy.json';

    /*******************************************************************/
    // Clave => [default, minimo, maximo, piso de retencion]
    // El piso (4º elemento, solo retenciones) indica que 0 = "no purgar" y que un valor distinto
    // de 0 debe ser >= piso; para el resto de claves el rango es [min, max].
    // Origen de los defaults: ConfigAPP.php:81 (5 intentos), BruteForceService.php:46 (7200 s),
    // AuthenticationService.php:282 (largo 3), SessionService.php:44 / index.php:91-92 /
    // AuthenticationService.php:393 (86400 s).
    /*******************************************************************/
    const DEFAULTS = [
        'Seguridad_SesionInactividadSeg'   => ['default' => 86400, 'min' => 60,  'max' => 86400],
        'Seguridad_SesionDuracionSeg'      => ['default' => 86400, 'min' => 300, 'max' => 604800],
        'Seguridad_BloqueoIntentos'        => ['default' => 5,     'min' => 1,   'max' => 50],
        'Seguridad_BloqueoBaseSeg'         => ['default' => 7200,  'min' => 10,  'max' => 86400],
        'Seguridad_BloqueoMaxSeg'          => ['default' => 7200,  'min' => 10,  'max' => 604800],
        'Seguridad_PasswordLargoMin'       => ['default' => 3,     'min' => 3,   'max' => 72],
        'Seguridad_RetencionAuditoriaDias' => ['default' => 0,     'min' => 30,  'max' => 3650, 'cero' => true],
        'Seguridad_RetencionCorreosDias'   => ['default' => 0,     'min' => 1,   'max' => 3650, 'cero' => true],
        'Seguridad_RetencionRateLimitDias' => ['default' => 0,     'min' => 1,   'max' => 3650, 'cero' => true],
    ];

    /*******************************************************************/
    // Cache por peticion (D-39): una sola lectura del archivo por proceso
    /*******************************************************************/
    private static $cache = null;

    /******************************************************************************/
    /**
     * Ruta del archivo cache.
     *
     * @return string
     */
    private static function path(): string {
        return ConfigAPP::APP['auditLoggerPath'] . self::FILE;
    }

    /******************************************************************************/
    /**
     * Acota un valor al rango de su clave.
     *
     * @param string $clave Clave conocida de DEFAULTS.
     * @param mixed  $valor Valor candidato.
     *
     * @return int|null El entero valido, o null si no es entero o esta fuera de rango.
     */
    private static function acotar(string $clave, $valor): ?int {
        if (is_string($valor) && preg_match('/^-?\d+$/', trim($valor))) {
            $valor = (int) trim($valor);
        }
        if (!is_int($valor)) {
            return null;
        }
        $r = self::DEFAULTS[$clave];
        if (!empty($r['cero']) && $valor === 0) {
            return 0;
        }
        return ($valor >= $r['min'] && $valor <= $r['max']) ? $valor : null;
    }

    /******************************************************************************/
    /**
     * Devuelve el valor publicado de una clave, o su default si el archivo falta,
     * esta corrupto, no contiene la clave o el valor esta fuera de rango.
     *
     * Para claves desconocidas devuelve 0 sin lanzar.
     *
     * @param string $clave Clave `Seguridad_*`.
     *
     * @return int
     */
    public static function get(string $clave): int {
        if (!isset(self::DEFAULTS[$clave])) {
            return 0;
        }
        if (self::$cache === null) {
            self::$cache = [];
            try {
                $file = self::path();
                if (is_file($file) && is_readable($file)) {
                    $json = json_decode((string) file_get_contents($file), true);
                    if (is_array($json)) {
                        self::$cache = $json;
                    }
                }
            } catch (\Throwable $e) {
                self::$cache = [];
            }
        }
        if (array_key_exists($clave, self::$cache)) {
            $v = self::acotar($clave, self::$cache[$clave]);
            if ($v !== null) {
                return $v;
            }
        }
        return self::DEFAULTS[$clave]['default'];
    }

    /******************************************************************************/
    /**
     * Publica la politica en el archivo cache: JSON escrito en un temporal y renombrado
     * (atomico), permisos 0640. Solo se escriben las 9 claves conocidas con enteros validos;
     * las ausentes o invalidas se omiten (get() usara su default).
     *
     * @param array $valores clave => valor (p. ej. el flatten de Config_Opciones).
     *
     * @return bool true si se publico; false si no pudo (sin lanzar).
     */
    public static function publish(array $valores): bool {
        try {
            $out = [];
            foreach (self::DEFAULTS as $clave => $r) {
                if (array_key_exists($clave, $valores)) {
                    $v = self::acotar($clave, $valores[$clave]);
                    if ($v !== null) {
                        $out[$clave] = $v;
                    }
                }
            }
            $file = self::path();
            $tmp  = $file . '.' . bin2hex(random_bytes(6)) . '.tmp';
            $json = json_encode($out, JSON_UNESCAPED_UNICODE);
            if ($json === false || @file_put_contents($tmp, $json, LOCK_EX) === false) {
                @unlink($tmp);
                return false;
            }
            @chmod($tmp, 0640);
            if (!@rename($tmp, $file)) {
                @unlink($tmp);
                return false;
            }
            self::$cache = null; // la siguiente lectura del proceso ve la politica nueva
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /******************************************************************************/
    /**
     * Duracion del bloqueo por reincidencia:
     * min(Base * 2 ** intdiv(max(0, $fallos - 1), Intentos), Max). Con los defaults siempre 7200.
     *
     * @param int $fallos Fallos contados en la ventana.
     *
     * @return int Segundos.
     */
    public static function bloqueoSegundos(int $fallos): int {
        $base     = self::get('Seguridad_BloqueoBaseSeg');
        $max      = self::get('Seguridad_BloqueoMaxSeg');
        $intentos = max(1, self::get('Seguridad_BloqueoIntentos'));
        $pot      = intdiv(max(0, $fallos - 1), $intentos);
        // Evita desbordar: con pot >= 40 el resultado ya supera cualquier Max (<= 604800)
        if ($pot > 40) {
            return $max;
        }
        return (int) min($base * (2 ** $pot), $max);
    }

}

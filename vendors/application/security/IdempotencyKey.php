<?php
/*******************************************************************************************************************/
/*                                              Se define la clase                                                 */
/*******************************************************************************************************************/
/**
 * Clase IdempotencyKey
 *
 * Implementa idempotencia de escrituras HTTP mediante una clave de operación enviada por el
 * cliente (cabecera `X-Idempotency-Key` o campo `_idem`). Complementa a `CsrfToken`: el token
 * CSRF es único por sesión y no distingue una operación nueva de un reintento; esta clave sí.
 *
 * Funcionalidad:
 * - Reclama la clave (INSERT atómico en `core_idempotencia`, UNIQUE usuario+clave+ruta) antes de
 *   ejecutar el controlador.
 * - Clave ya completada con el mismo cuerpo: reproduce la respuesta guardada sin ejecutar nada
 *   (cabecera `Idempotent-Replay: true`).
 * - Clave en proceso (petición concurrente): 409. Misma clave con otro cuerpo: 422.
 * - Al terminar, `finish()` (llamado por `Response`) guarda las respuestas 2xx y libera la clave
 *   en errores (>= 400) para permitir corregir y reintentar.
 * - Un `register_shutdown_function` cubre las salidas que no pasan por `Response`.
 *
 * Estrategia:
 * - Solo verbos de escritura y solo si el cliente envía la clave: sin clave el comportamiento no
 *   cambia (MCP, runner de pruebas, integraciones). Rutas listadas en `idempotenciaRequiredRoutes`
 *   la exigen (428).
 * - El claim usa la conexión del controlador ANTES de que abra su transacción (autocommit), por lo
 *   que es visible de inmediato para peticiones concurrentes.
 * - "Fail-open" si la tabla aún no existe (instalador pendiente): se registra y se continúa.
 *
 * Configuración (ConfigAPP::APP, todas opcionales):
 * - idempotenciaEnabled        (bool)   Habilita el mecanismo (por defecto true).
 * - idempotenciaHeaderName     (string) Cabecera HTTP (por defecto X-Idempotency-Key).
 * - idempotenciaFieldName      (string) Campo del cuerpo (por defecto _idem).
 * - idempotenciaTtl            (int)    Segundos que se conserva la respuesta (por defecto 86400).
 * - idempotenciaTimeout        (int)    Segundos antes de retomar una clave "en proceso" (por defecto 60).
 * - idempotenciaWait           (int)    Segundos que espera una petición concurrente con la misma clave (por defecto 10).
 * - idempotenciaRequiredRoutes (array)  Rutas ("VERBO /ruta" o "/ruta") que exigen la clave.
 *
 * @package App\Security
 *
 * @example
 * // Validación central (ControllerBase::beforeroute), tras CsrfToken::guard()
 * IdempotencyKey::guard($f3, $DBConn);
 */
class IdempotencyKey {

    /** Estado: operación en curso. */
    const STATE_RUNNING = 1;

    /** Estado: operación completada (respuesta guardada). */
    const STATE_DONE = 2;

    /** Tabla de claves. */
    const TABLE = 'core_idempotencia';

    /** Tamaño máximo de respuesta que se guarda para reproducirla (bytes). */
    const MAX_BODY = 1048576;

    /** @var mixed Conexión usada en el claim (se reutiliza en finish). */
    private static $conn = null;

    /** @var int|null Id de la clave reclamada por la petición actual (null = no aplica). */
    private static $currentId = null;

    /** @var bool Indica si ya se registró el cierre de seguridad. */
    private static $shutdownRegistered = false;

    /**
     * Obtiene un valor de configuración con valor por defecto.
     *
     * @param string $key     Clave de ConfigAPP::APP.
     * @param mixed  $default Valor por defecto.
     *
     * @return mixed
     */
    private static function cfg($key, $default) {
        return (class_exists('ConfigAPP') && isset(ConfigAPP::APP[$key])) ? ConfigAPP::APP[$key] : $default;
    }

    /**
     * Recupera la clave de idempotencia enviada por el cliente.
     *
     * Orden: cuerpo POST (`_idem`), cabecera HTTP, superglobal $_SERVER.
     * Solo se aceptan claves de 16 a 64 caracteres `[A-Za-z0-9_-]`.
     *
     * @param \Base|null $f3 Instancia de Fat-Free Framework (opcional).
     *
     * @return string|null Clave válida o null si no viene o no es válida.
     */
    public static function fromRequest($f3 = null) {

        // Nombres configurables
        $field  = self::cfg('idempotenciaFieldName', '_idem');
        $header = self::cfg('idempotenciaHeaderName', 'X-Idempotency-Key');

        // 1) Campo en el cuerpo POST
        $key = $_POST[$field] ?? null;

        // 2) Cabecera HTTP vía F3
        if ($key === null && $f3 !== null) {
            $headers = $f3->get('HEADERS');
            if (is_array($headers)) {
                foreach ($headers as $name => $value) {
                    if (strcasecmp($name, $header) === 0) {
                        $key = $value;
                        break;
                    }
                }
            }
        }

        // 3) Respaldo directo en $_SERVER
        if ($key === null) {
            $serverKey = 'HTTP_'.strtoupper(str_replace('-', '_', $header));
            if (isset($_SERVER[$serverKey])) {
                $key = $_SERVER[$serverKey];
            }
        }

        // Solo cadenas con formato válido
        if (!is_string($key) || !preg_match('/^[A-Za-z0-9_\-]{16,64}$/D', $key)) {
            return null;
        }

        return $key;
    }

    /**
     * Calcula la huella del cuerpo de la petición (sin tokens de seguridad).
     *
     * Formularios: $_POST normalizado (claves ordenadas, sin `_token` ni `_idem`) más nombre y
     * tamaño de los archivos. Otros tipos de contenido (JSON): el cuerpo crudo.
     *
     * @return string SHA-256 hexadecimal.
     */
    public static function bodyHash() {

        // Campos de seguridad que no forman parte de la operación
        $skip = [self::cfg('csrfTokenName', '_token'), self::cfg('idempotenciaFieldName', '_idem')];

        // Contenido JSON u otro: cuerpo crudo
        $type = strtolower((string)($_SERVER['CONTENT_TYPE'] ?? ''));
        if ($type !== '' && strpos($type, 'application/x-www-form-urlencoded') === false && strpos($type, 'multipart/form-data') === false) {
            return hash('sha256', (string)file_get_contents('php://input'));
        }

        // Formulario: se normaliza
        $post = $_POST;
        foreach ($skip as $name) {
            unset($post[$name]);
        }
        $sorter = static function (&$data) use (&$sorter) {
            if (is_array($data)) {
                ksort($data);
                foreach ($data as &$item) {
                    $sorter($item);
                }
            }
        };
        $sorter($post);

        // Archivos: solo metadatos
        $files = [];
        foreach ($_FILES as $field => $info) {
            $files[$field] = [$info['name'] ?? '', $info['size'] ?? 0];
        }

        return hash('sha256', json_encode([$post, $files], JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR));
    }

    /**
     * Ruta normalizada de la petición (verbo + path, sin query).
     *
     * @param \Base $f3 Instancia de Fat-Free Framework.
     *
     * @return string Ruta de hasta 190 caracteres.
     */
    private static function route($f3) {
        $verb = strtoupper((string)($f3->get('VERB') ?: 'POST'));
        $path = (string)parse_url((string)($f3->get('URI') ?: ''), PHP_URL_PATH);
        return substr($verb.' '.$path, 0, 190);
    }

    /**
     * Indica si el método del controlador que atiende la ruta es de solo lectura.
     *
     * Muchas lecturas del backoffice viajan por POST (filtros, recarga de listas, carga de formularios).
     * Se detectan por el nombre del método enrutado (`controlador->Metodo`) según la convención de
     * `getRouteDefinitions()`: listAll, UpdateList, View, GetID, Resumen, ResumenUpdate, New, Search*, Export*.
     * Si el método no puede resolverse se trata como escritura.
     *
     * @param \Base $f3 Instancia de Fat-Free Framework.
     *
     * @return bool true si es una lectura (no aplica idempotencia).
     */
    private static function isReadHandler($f3) {

        // Ruta y verbo actuales
        $pattern = (string)($f3->get('PATTERN') ?: '');
        $verb    = strtoupper((string)($f3->get('VERB') ?: 'POST'));
        $routes  = $f3->get('ROUTES');
        if ($pattern === '' || !is_array($routes) || !isset($routes[$pattern]) || !is_array($routes[$pattern])) {
            return false;
        }

        // Se busca el manejador entre los tipos de petición (sync/ajax/cli)
        foreach ($routes[$pattern] as $byVerb) {
            $handler = (is_array($byVerb) && isset($byVerb[$verb][0])) ? $byVerb[$verb][0] : null;
            if (is_string($handler) && strpos($handler, '->') !== false) {
                $method = substr($handler, strpos($handler, '->') + 2);
                return (bool)preg_match('/^(listAll|UpdateList|View|GetID|Resumen|ResumenUpdate|New|Search\w*|Export\w*)(_\d+)?$/i', $method);
            }
        }

        return false;
    }

    /**
     * Indica si la ruta actual exige clave de idempotencia.
     *
     * @param \Base $f3 Instancia de Fat-Free Framework.
     *
     * @return bool
     */
    private static function isRequired($f3) {
        $verb     = strtoupper((string)($f3->get('VERB') ?: 'GET'));
        $pattern  = (string)($f3->get('PATTERN') ?: '');
        $routeKey = $verb.' '.$pattern;
        foreach ((array)self::cfg('idempotenciaRequiredRoutes', []) as $required) {
            if ($required !== '' && (strcasecmp($routeKey, $required) === 0 || strcasecmp($pattern, $required) === 0)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Guardián central de idempotencia (se invoca tras `CsrfToken::guard()`).
     *
     * @param \Base|null $f3     Instancia de Fat-Free Framework (opcional).
     * @param mixed      $DBConn Conexión a la base de datos del controlador.
     *
     * @return bool true si la petición debe ejecutarse (o no aplica). Si es un reintento
     *              completado, reproduce la respuesta y corta la ejecución.
     */
    public static function guard($f3 = null, $DBConn = null) {

        // Se resuelve la instancia del framework
        $f3 = $f3 ?: \Base::instance();

        // Deshabilitado globalmente, solo verbos de escritura
        $verb = strtoupper((string)($f3->get('VERB') ?: 'GET'));
        if (!self::cfg('idempotenciaEnabled', true) || in_array($verb, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return true;
        }

        // Las rutas de lectura (listados, filtros, vistas, formularios) no se registran
        if (self::isReadHandler($f3)) {
            return true;
        }

        // Sin clave: se exige solo en rutas configuradas
        $key = self::fromRequest($f3);
        if ($key === null) {
            if (self::isRequired($f3)) {
                Response::error('Falta la clave de idempotencia de la operación.', 428);
            }
            return true;
        }

        // Sin conexión no se puede garantizar nada
        if ($DBConn === null) {
            return true;
        }

        try {

            // Datos de la operación
            $idUsuario = (int)$f3->get('SESSION.DataInfo.UserID');
            $ruta      = self::route($f3);
            $hash      = self::bodyHash();
            $ttl       = max(60, (int)self::cfg('idempotenciaTtl', 86400));
            $timeout   = max(10, (int)self::cfg('idempotenciaTimeout', 60));
            $now       = date('Y-m-d H:i:s');
            $running   = date('Y-m-d H:i:s', time() + $timeout);

            // Espera maxima por una peticion concurrente con la misma clave (doble clic)
            $deadline = microtime(true) + max(0, (int)self::cfg('idempotenciaWait', 10));

            // Reintenta mientras la fila se libera o completa en paralelo
            do {

                // Claim atómico (UNIQUE usuario + clave + ruta)
                $claimed = $DBConn->exec(
                    'INSERT IGNORE INTO '.self::TABLE.' (idUsuario, Clave, Ruta, HashCuerpo, Estado, Codigo, Creacion, Expira) VALUES (?,?,?,?,?,0,?,?)',
                    [$idUsuario, $key, $ruta, $hash, self::STATE_RUNNING, $now, $running]
                );

                // Reclamada: se ejecuta el controlador
                if ((int)$claimed === 1) {
                    $row = $DBConn->exec('SELECT idIdem FROM '.self::TABLE.' WHERE idUsuario = ? AND Clave = ? AND Ruta = ?', [$idUsuario, $key, $ruta]);
                    self::$conn      = $DBConn;
                    self::$currentId = isset($row[0]['idIdem']) ? (int)$row[0]['idIdem'] : null;
                    self::registerShutdown();
                    return true;
                }

                // Ya existe: se lee su estado
                $rows = $DBConn->exec('SELECT idIdem, HashCuerpo, Estado, Codigo, Respuesta, Expira FROM '.self::TABLE.' WHERE idUsuario = ? AND Clave = ? AND Ruta = ?', [$idUsuario, $key, $ruta]);
                if (empty($rows)) {
                    // Liberada entre el claim y la lectura: se reclama de nuevo
                    continue;
                }
                $row = $rows[0];

                // Misma clave con otro cuerpo: uso indebido
                if (!hash_equals((string)$row['HashCuerpo'], $hash)) {
                    Response::error('La clave de idempotencia ya se usó con datos distintos.', 422);
                }

                // Completada: se reproduce la respuesta guardada
                if ((int)$row['Estado'] === self::STATE_DONE) {
                    self::replay($row);
                }

                // En proceso vencida: se retoma de forma atómica
                if ($row['Expira'] < date('Y-m-d H:i:s')) {
                    $taken = $DBConn->exec(
                        'UPDATE '.self::TABLE.' SET Expira = ?, Creacion = ? WHERE idIdem = ? AND Estado = ? AND Expira < ?',
                        [$running, $now, (int)$row['idIdem'], self::STATE_RUNNING, date('Y-m-d H:i:s')]
                    );
                    if ((int)$taken === 1) {
                        self::$conn      = $DBConn;
                        self::$currentId = (int)$row['idIdem'];
                        self::registerShutdown();
                        return true;
                    }
                }

                // En proceso vigente: se espera a que termine para reproducir su resultado
                usleep(250000);

            } while (microtime(true) < $deadline);

            // Sigue en proceso tras la espera
            Response::error('La operación ya se está procesando. Espere un momento.', 409);

        } catch (\Throwable $e) {
            // Fail-open: tabla ausente o error de BD. Se registra y se continúa sin idempotencia
            self::$currentId = null;
            AuditLogger::log('IDEMPOTENCY', 'Mecanismo no disponible: '.$e->getMessage());
        }

        return true;
    }

    /**
     * Reproduce la respuesta guardada y corta la ejecución.
     *
     * @param array $row Fila de core_idempotencia (Codigo, Respuesta).
     *
     * @return void
     */
    private static function replay($row) {

        // Sin cuerpo guardado (respuesta no JSON o demasiado grande): aviso genérico
        $body = $row['Respuesta'];
        if ($body === null || $body === '') {
            $body = json_encode(['status' => 200, 'message' => 'La operación ya fue procesada.', 'data' => null], JSON_UNESCAPED_UNICODE);
            $code = 200;
        } else {
            $code = (int)$row['Codigo'] ?: 200;
        }

        // Cabeceras (mismo criterio que Response::json)
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        header('Idempotent-Replay: true');
        if (!headers_sent() && session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['csrf_token'])) {
            header('X-CSRF-Token: '.$_SESSION['csrf_token']);
        }

        echo $body;
        exit;
    }

    /**
     * Cierra la operación: guarda la respuesta 2xx o libera la clave en errores.
     *
     * Lo invoca `Response` justo antes de enviar la respuesta. Sin clave reclamada no hace nada.
     *
     * @param int         $status Código HTTP de la respuesta.
     * @param string|null $body   Cuerpo ya codificado (JSON) o null.
     *
     * @return void
     */
    public static function finish($status, $body = null) {

        // Sin operación reclamada
        if (self::$currentId === null || self::$conn === null) {
            return;
        }

        // Se consume el identificador (evita doble cierre)
        $id   = self::$currentId;
        $conn = self::$conn;
        self::$currentId = null;

        try {
            if ($status >= 200 && $status < 300) {
                // Éxito: se guarda para reproducirla
                $store = (is_string($body) && strlen($body) <= self::MAX_BODY) ? $body : null;
                $conn->exec(
                    'UPDATE '.self::TABLE.' SET Estado = ?, Codigo = ?, Respuesta = ?, Expira = ? WHERE idIdem = ?',
                    [self::STATE_DONE, (int)$status, $store, date('Y-m-d H:i:s', time() + max(60, (int)self::cfg('idempotenciaTtl', 86400))), $id]
                );
            } else {
                // Error: se libera para permitir corregir y reintentar
                $conn->exec('DELETE FROM '.self::TABLE.' WHERE idIdem = ?', [$id]);
            }
        } catch (\Throwable $e) {
            AuditLogger::log('IDEMPOTENCY', 'No se pudo cerrar la clave '.$id.': '.$e->getMessage());
        }
    }

    /**
     * Registra el cierre de seguridad para salidas que no pasan por `Response`
     * (vistas HTML, redirecciones, errores fatales).
     *
     * @return void
     */
    private static function registerShutdown() {

        if (self::$shutdownRegistered) {
            return;
        }
        self::$shutdownRegistered = true;

        register_shutdown_function(static function () {
            // Si Response ya cerró la clave no hay nada que hacer
            if (self::$currentId === null) {
                return;
            }
            // Código actual: >= 400 libera; en otro caso queda como completada sin cuerpo
            $code = (int)http_response_code();
            self::finish($code >= 400 ? $code : 200, null);
        });
    }

    /**
     * Elimina las claves vencidas (las usa el cron de purga).
     *
     * @param mixed $DBConn Conexión a la base de datos.
     * @param int   $limit  Máximo de filas a borrar por llamada.
     *
     * @return int Filas eliminadas.
     */
    public static function purge($DBConn, $limit = 5000) {

        try {
            return (int)$DBConn->exec('DELETE FROM '.self::TABLE.' WHERE Expira < ? LIMIT '.(int)$limit, [date('Y-m-d H:i:s')]);
        } catch (\Throwable $e) {
            AuditLogger::log('IDEMPOTENCY', 'Purga fallida: '.$e->getMessage());
            return 0;
        }
    }

}

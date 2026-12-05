<?php
/*******************************************************************************************************************/
/*                                              Se define la clase                                                 */
/*******************************************************************************************************************/
/**
 * Class idempotencyKeyTesting
 *
 * Pruebas del modulo `sistema` - componente de nucleo `IdempotencyKey` (idempotencia de escrituras,
 * ADR-0034): `vendors/application/security/IdempotencyKey.php`, su guard en `ControllerBase::beforeroute`,
 * el cierre en `Response`, la tabla `core_idempotencia`, el cron de purga y el JS cliente.
 *
 * Convenciones del sistema de testeos:
 *  - Toda prueba es un metodo publico que termina en "Test" (las descubre automaticamente
 *    `sistemaTesteos::discoverTests()`).
 *  - Cada metodo devuelve un arreglo [caso => 'OK'|'FALLO: razon']. Los textos de los casos
 *    correctos NO deben contener las palabras 'error', 'fail' ni 'fallo'.
 *
 * Alcance: las rutas que terminan en `exit` (`Response::error()`, replay de una respuesta guardada) NO se
 * ejecutan: se verifican por reflexion y lectura del fuente (codigos 409/422/428, cabecera
 * `Idempotent-Replay`). La logica pura (`fromRequest`, `bodyHash`, `isReadHandler`, `isRequired`, el
 * fail-open del guard con una conexion simulada) se ejecuta directamente con un `$f3` simulado, sin tocar la
 * sesion real; las superglobales se restauran en `finally`. `purge()` se prueba contra un fixture propio
 * (`zz_test_*`) en `core_idempotencia` dentro de una transaccion que se revierte y con limpieza explicita
 * verificada.
 *
 * @see skills/testing/SKILL.md
 */
class idempotencyKeyTesting extends ControllerBase {

    /*******************************************************************/
    // Variables
    /*******************************************************************/
    /*=========== Constantes de las pruebas ===========*/
    private const CLASE_NUCLEO = 'IdempotencyKey';
    private const TABLA        = 'core_idempotencia';
    private const PREFIJO      = 'zz_test_';
    // Clave valida de ejemplo (16-64 caracteres [A-Za-z0-9_-])
    private const CLAVE_OK     = '0b8f2c1e-5d3a-4e7b-9c10-aa11bb22cc33';
    // Rutas que deben exigir la clave (altas de pagos de facturacion y de movimientos de bodega)
    private const RUTAS_EXIGIDAS = [
        'POST /gestionDocumentos/compras/listado/pagos',
        'POST /gestionDocumentos/ventas/listado/pagos',
        'POST /gestionCampanas/pagos/listado/pagos',
        'POST /gestionBodegas/ingresos/listado',
        'POST /gestionBodegas/egresos/listado',
        'POST /gestionBodegas/traspaso/listado',
    ];

    /*******************************************************************/
    // Constructor
    /*******************************************************************/
    public function __construct(){
        /*=========== Se instancian los datos ===========*/
        $DB_conn_1     = Database::getSQLConnection(ConfigDataBase::MySQL_1);
        $queryBuilder  = new QueryBuilder();
        $checkData     = new CheckData();
        /*========== Datos para la clase padre ==========*/
        parent::__construct($DB_conn_1, $queryBuilder, $checkData);
    }

    /******************************************************************************/
    /*                             HELPERS INTERNOS                               */
    /******************************************************************************/
    /*******************************************************************/
    // Registra el resultado de un caso (privado: no se descubre como prueba)
    /*******************************************************************/
    private function addCase(array &$results, string $caso, bool $ok, string $razon = ''){
        $results[$caso] = $ok ? 'OK' : 'FALLO: '.$razon;
    }

    /*******************************************************************/
    // Ruta absoluta dentro del modulo (la carpeta testing/ es la base)
    /*******************************************************************/
    private function rutaModulo(string $sub = ''): string{
        return rtrim(__DIR__.'/'.$sub, '/');
    }

    /*******************************************************************/
    // Ruta absoluta desde la raiz del proyecto (coreEngine/)
    /*******************************************************************/
    private function rutaRaiz(string $sub = ''): string{
        return rtrim(__DIR__.'/../../../../../'.$sub, '/');
    }

    /*******************************************************************/
    // Lectura del fuente de un archivo
    /*******************************************************************/
    private function codigoFuente(string $ruta): string{
        return is_file($ruta) ? (string)file_get_contents($ruta) : '';
    }

    /*******************************************************************/
    // Fuente de un unico metodo (publico o privado) de una clase
    /*******************************************************************/
    private function cuerpoMetodo(string $clase, string $metodo): string{
        try {
            $reflector = new ReflectionMethod($clase, $metodo);
            $lineas    = file((string)$reflector->getFileName());
            if (!is_array($lineas)) {
                return '';
            }
            return implode('', array_slice($lineas, $reflector->getStartLine() - 1, $reflector->getEndLine() - $reflector->getStartLine() + 1));
        } catch (Throwable $e) {
            return '';
        }
    }

    /*******************************************************************/
    // Indica si los fragmentos aparecen en el texto en ese mismo orden
    /*******************************************************************/
    private function enOrden(string $texto, array $fragmentos): bool{
        $desde = 0;
        foreach ($fragmentos as $fragmento) {
            $pos = strpos($texto, $fragmento, $desde);
            if ($pos === false) {
                return false;
            }
            $desde = $pos + strlen($fragmento);
        }
        return true;
    }

    /*******************************************************************/
    // Invoca un metodo (privado o publico) estatico del nucleo
    /*******************************************************************/
    private function invocar(string $metodo, array $args = []){
        $reflector = new ReflectionMethod(self::CLASE_NUCLEO, $metodo);
        return $reflector->invokeArgs(null, $args);
    }

    /*******************************************************************/
    // $f3 simulado: solo implementa get() sobre un arreglo plano de claves
    /*******************************************************************/
    private function f3Simulado(array $vars): object{
        return new class($vars) {
            private array $vars;
            public function __construct(array $vars){ $this->vars = $vars; }
            public function get($clave){ return $this->vars[$clave] ?? null; }
        };
    }

    /*******************************************************************/
    // Conexion simulada: cuenta las llamadas a exec() y opcionalmente lanza una excepcion
    /*******************************************************************/
    private function conexionSimulada(bool $lanza): object{
        return new class($lanza) {
            public int $llamadas = 0;
            private bool $lanza;
            public function __construct(bool $lanza){ $this->lanza = $lanza; }
            public function exec($sql, $params = null){
                $this->llamadas++;
                if ($this->lanza) {
                    throw new PDOException('Base table or view not found: tabla simulada ausente');
                }
                return 0;
            }
        };
    }

    /*******************************************************************/
    // Ejecuta un bloque con $_POST / $_SERVER / $_FILES aislados y los restaura siempre
    /*******************************************************************/
    private function conSuperglobales(array $post, array $server, callable $bloque, array $files = []){
        $postOrig   = $_POST;
        $serverOrig = $_SERVER;
        $filesOrig  = $_FILES;
        try {
            $_POST   = $post;
            $_FILES  = $files;
            foreach ($server as $clave => $valor) {
                if ($valor === null) {
                    unset($_SERVER[$clave]);
                } else {
                    $_SERVER[$clave] = $valor;
                }
            }
            return $bloque();
        } finally {
            $_POST   = $postOrig;
            $_SERVER = $serverOrig;
            $_FILES  = $filesOrig;
        }
    }

    /*******************************************************************/
    // Rutas de los instaladores: ["<idMetodo> /<RutaWeb>" => handler]
    /*******************************************************************/
    private function rutasInstaladores(): array{
        $rutas = [];
        foreach (glob($this->rutaRaiz('admin/app/modules/*/installer/*Installer.php')) ?: [] as $archivo) {
            foreach (preg_split('/\r\n|\r|\n/', (string)file_get_contents($archivo)) as $linea) {
                if (preg_match("/'idMetodo'\s*=>\s*(\d+)\s*,\s*'RutaWeb'\s*=>\s*'([^']+)'\s*,\s*'RutaController'\s*=>\s*'([^']+)'/", $linea, $m) === 1) {
                    $rutas[$m[1].' /'.trim($m[2])] = $m[3];
                }
            }
        }
        return $rutas;
    }

    /******************************************************************************/
    /*                                  ESTRUCTURA                                */
    /******************************************************************************/
    /**
     * Baseline del componente: archivos, proteccion del directorio de pruebas, clase cargada, constantes,
     * metodos publicos y privados esperados, y documentacion (ADR y regla de seguridad).
     *
     * @return array Resultado por caso
     */
    public function estructuraModuloTest(){

        $results = [];

        /*====================================*/
        // Archivos del componente
        /*====================================*/
        $arrArchivos = [
            'nucleo'      => $this->rutaRaiz('vendors/application/security/IdempotencyKey.php'),
            'testing'     => $this->rutaModulo('idempotencyKeyTesting.php'),
            'cron'        => $this->rutaModulo('../cron/idempotenciaPurgaCron.php'),
            'instalador'  => $this->rutaModulo('../installer/coreSistemaInstaller.php'),
            'js_cliente'  => $this->rutaRaiz('admin/public/js/functions_v2.js'),
            'adr_0034'    => $this->rutaRaiz('docs/architecture/decisions/0034-idempotencia-escrituras.md'),
            'doc_regla'   => $this->rutaRaiz('docs/architecture/security/idempotency.md'),
        ];
        foreach ($arrArchivos as $nombre => $ruta) {
            $this->addCase($results, 'archivo_'.$nombre, is_file($ruta), 'no se encuentra '.$ruta);
        }

        /*====================================*/
        // Proteccion de acceso directo al directorio de pruebas
        /*====================================*/
        $htaccess = $this->rutaModulo('.htaccess');
        $this->addCase($results, 'htaccess_testing',
            is_file($htaccess) && stripos((string)file_get_contents($htaccess), 'deny from all') !== false,
            'sistema/testing/.htaccess debe existir y contener "deny from all"');

        /*====================================*/
        // Clase, herencia y contrato publico
        /*====================================*/
        $this->addCase($results, 'clase_nucleo_cargada', class_exists(self::CLASE_NUCLEO),
            'la clase '.self::CLASE_NUCLEO.' no esta disponible (autoload)');
        $this->addCase($results, 'herencia_testing', get_parent_class('idempotencyKeyTesting') === 'ControllerBase',
            'el testing no extiende ControllerBase');
        if (class_exists(self::CLASE_NUCLEO)) {
            $this->addCase($results, 'constante_tabla', IdempotencyKey::TABLE === self::TABLA,
                'IdempotencyKey::TABLE debe ser '.self::TABLA);
            $this->addCase($results, 'constantes_estado',
                IdempotencyKey::STATE_RUNNING === 1 && IdempotencyKey::STATE_DONE === 2,
                'STATE_RUNNING debe ser 1 y STATE_DONE 2');
            $this->addCase($results, 'constante_tamano_maximo', IdempotencyKey::MAX_BODY === 1048576,
                'MAX_BODY debe ser 1 MB (1048576)');
            foreach (['fromRequest', 'bodyHash', 'guard', 'finish', 'purge'] as $metodo) {
                $ok = method_exists(self::CLASE_NUCLEO, $metodo)
                    && (new ReflectionMethod(self::CLASE_NUCLEO, $metodo))->isPublic()
                    && (new ReflectionMethod(self::CLASE_NUCLEO, $metodo))->isStatic();
                $this->addCase($results, 'publico_estatico_'.$metodo, $ok, $metodo.'() debe ser public static');
            }
            foreach (['route', 'isReadHandler', 'isRequired', 'replay', 'registerShutdown', 'cfg'] as $metodo) {
                $ok = method_exists(self::CLASE_NUCLEO, $metodo)
                    && (new ReflectionMethod(self::CLASE_NUCLEO, $metodo))->isPrivate()
                    && (new ReflectionMethod(self::CLASE_NUCLEO, $metodo))->isStatic();
                $this->addCase($results, 'privado_estatico_'.$metodo, $ok, $metodo.'() debe ser private static');
            }
        }

        /*====================================*/
        // Documentacion vigente
        /*====================================*/
        $adr = $this->codigoFuente($arrArchivos['adr_0034']);
        $this->addCase($results, 'adr_aceptada', preg_match('/^estado:\s*aceptada\s*$/m', $adr) === 1,
            'el ADR-0034 debe estar en estado "aceptada"');
        $this->addCase($results, 'adr_menciona_capas', str_contains($adr, 'Capa A') && str_contains($adr, 'Capa B'),
            'el ADR-0034 debe describir la capa A y la capa B');
        $doc = $this->codigoFuente($arrArchivos['doc_regla']);
        $this->addCase($results, 'doc_regla_claves',
            str_contains($doc, 'X-Idempotency-Key') && str_contains($doc, 'core_idempotencia') && str_contains($doc, 'idempotenciaRequiredRoutes'),
            'docs/architecture/security/idempotency.md debe documentar la cabecera, la tabla y idempotenciaRequiredRoutes');
        foreach (self::RUTAS_EXIGIDAS as $ruta) {
            $this->addCase($results, 'doc_lista_ruta_'.preg_replace('/[^A-Za-z0-9]+/', '_', $ruta), str_contains($doc, $ruta),
                'la regla de idempotencia debe listar la ruta exigida '.$ruta);
        }

        /************************************/
        // Retorno los datos
        return $results;

    }

    /******************************************************************************/
    /*                              fromRequest()                                 */
    /******************************************************************************/
    /**
     * `fromRequest()`: orden de lectura (campo `_idem`, cabecera via F3, `$_SERVER`), insensibilidad a
     * mayusculas del nombre de la cabecera y validacion de formato (16-64 caracteres `[A-Za-z0-9_-]`).
     *
     * @return array Resultado por caso
     */
    public function fromRequestTest(){

        $results = [];
        $clave   = self::CLAVE_OK;
        $sinHttp = ['HTTP_X_IDEMPOTENCY_KEY' => null];

        // 1) Campo del cuerpo
        $r = $this->conSuperglobales(['_idem' => $clave], $sinHttp, fn() => IdempotencyKey::fromRequest());
        $this->addCase($results, 'campo_idem_valido', $r === $clave, 'esperaba "'.$clave.'" y devolvio '.var_export($r, true));

        // 2) Cabecera via F3 (nombre en minusculas: comparacion insensible)
        $f3 = $this->f3Simulado(['HEADERS' => ['x-idempotency-key' => $clave]]);
        $r  = $this->conSuperglobales([], $sinHttp, fn() => IdempotencyKey::fromRequest($f3));
        $this->addCase($results, 'cabecera_f3_insensible_a_mayusculas', $r === $clave, 'esperaba la clave de HEADERS y devolvio '.var_export($r, true));

        // 3) Respaldo en $_SERVER
        $r = $this->conSuperglobales([], ['HTTP_X_IDEMPOTENCY_KEY' => $clave], fn() => IdempotencyKey::fromRequest());
        $this->addCase($results, 'respaldo_server', $r === $clave, 'esperaba la clave de HTTP_X_IDEMPOTENCY_KEY y devolvio '.var_export($r, true));

        // Precedencia: el campo del cuerpo gana a la cabecera
        $otra = 'ffffffff-0000-4000-8000-000000000001';
        $f3   = $this->f3Simulado(['HEADERS' => ['X-Idempotency-Key' => $otra]]);
        $r    = $this->conSuperglobales(['_idem' => $clave], $sinHttp, fn() => IdempotencyKey::fromRequest($f3));
        $this->addCase($results, 'precedencia_campo_sobre_cabecera', $r === $clave, 'el campo _idem debe ganar a la cabecera; devolvio '.var_export($r, true));

        // Sin clave
        $r = $this->conSuperglobales([], $sinHttp, fn() => IdempotencyKey::fromRequest($this->f3Simulado(['HEADERS' => []])));
        $this->addCase($results, 'sin_clave_null', $r === null, 'sin clave debe devolver null y devolvio '.var_export($r, true));

        // Limites de longitud
        $c16 = str_repeat('a', 16);
        $c64 = str_repeat('b', 64);
        $this->addCase($results, 'longitud_16_valida',
            $this->conSuperglobales(['_idem' => $c16], $sinHttp, fn() => IdempotencyKey::fromRequest()) === $c16, '16 caracteres debe ser valido');
        $this->addCase($results, 'longitud_64_valida',
            $this->conSuperglobales(['_idem' => $c64], $sinHttp, fn() => IdempotencyKey::fromRequest()) === $c64, '64 caracteres debe ser valido');

        // Formatos invalidos -> null
        $invalidos = [
            'longitud_15'          => str_repeat('a', 15),
            'longitud_65'          => str_repeat('a', 65),
            'con_espacio'          => 'abcdefgh ijklmnopq',
            'con_barra'            => 'abcdefgh/ijklmnopq',
            'con_punto_y_coma'     => 'abcdefghijklmnop;--',
            'con_salto_de_linea'   => "abcdefghijklmnop\n",
            'cadena_vacia'         => '',
            'caracter_unicode'     => 'abcdefghijklmnoñ12',
            'array_en_el_cuerpo'   => ['abcdefghijklmnop'],
        ];
        foreach ($invalidos as $nombre => $valor) {
            $r = $this->conSuperglobales(['_idem' => $valor], $sinHttp, fn() => IdempotencyKey::fromRequest());
            $this->addCase($results, 'formato_invalido_'.$nombre, $r === null,
                'una clave invalida ('.$nombre.') debe devolver null y devolvio '.var_export($r, true));
        }

        // Cabecera invalida via $_SERVER
        $r = $this->conSuperglobales([], ['HTTP_X_IDEMPOTENCY_KEY' => 'corta'], fn() => IdempotencyKey::fromRequest());
        $this->addCase($results, 'cabecera_invalida_null', $r === null, 'una cabecera corta debe devolver null y devolvio '.var_export($r, true));

        /************************************/
        // Retorno los datos
        return $results;

    }

    /******************************************************************************/
    /*                               bodyHash()                                   */
    /******************************************************************************/
    /**
     * `bodyHash()`: ignora `_token`/`_idem`, es estable al reordenar claves (incluidas las anidadas), cambia
     * si cambia el cuerpo o los metadatos de archivos, y con contenido JSON usa el cuerpo crudo
     * (`php://input`), no `$_POST`.
     *
     * @return array Resultado por caso
     */
    public function bodyHashTest(){

        $results = [];
        $form    = ['CONTENT_TYPE' => 'application/x-www-form-urlencoded'];
        $hash    = fn(array $post, array $server = ['CONTENT_TYPE' => 'application/x-www-form-urlencoded'], array $files = []) =>
            $this->conSuperglobales($post, $server, fn() => IdempotencyKey::bodyHash(), $files);

        $base = ['idEntidad' => '5', 'N_Doc' => 'A1', 'items' => ['x' => '1', 'y' => '2']];
        $h0   = $hash($base);
        $this->addCase($results, 'hash_sha256_hex', is_string($h0) && preg_match('/^[a-f0-9]{64}$/', $h0) === 1,
            'el hash debe ser SHA-256 hexadecimal y es '.var_export($h0, true));
        $this->addCase($results, 'hash_determinista', $hash($base) === $h0, 'dos llamadas con el mismo cuerpo deben dar el mismo hash');

        // Ignora los campos de seguridad
        $this->addCase($results, 'ignora_token', $hash($base + ['_token' => 'abc']) === $h0, '_token no debe afectar el hash');
        $this->addCase($results, 'ignora_idem', $hash($base + ['_idem' => self::CLAVE_OK]) === $h0, '_idem no debe afectar el hash');
        $this->addCase($results, 'token_distinto_mismo_hash',
            $hash($base + ['_token' => 'uno']) === $hash($base + ['_token' => 'dos']),
            'dos tokens CSRF distintos (reintento tras 419) deben dar el mismo hash');

        // Estable al reordenar (primer nivel y anidado)
        $reordenado = ['items' => ['y' => '2', 'x' => '1'], 'N_Doc' => 'A1', 'idEntidad' => '5'];
        $this->addCase($results, 'estable_al_reordenar_claves', $hash($reordenado) === $h0, 'reordenar claves (tambien anidadas) no debe cambiar el hash');

        // Cambia si cambia el cuerpo
        $this->addCase($results, 'cambia_valor', $hash(['N_Doc' => 'A2'] + $base) !== $h0, 'cambiar un valor debe cambiar el hash');
        $this->addCase($results, 'cambia_valor_anidado', $hash(['items' => ['x' => '1', 'y' => '3']] + $base) !== $h0, 'cambiar un valor anidado debe cambiar el hash');
        $this->addCase($results, 'cambia_campo_extra', $hash($base + ['Observaciones' => 'x']) !== $h0, 'anadir un campo debe cambiar el hash');
        $this->addCase($results, 'cambia_campo_quitado', $hash(array_diff_key($base, ['N_Doc' => 1])) !== $h0, 'quitar un campo debe cambiar el hash');

        // Archivos: solo metadatos (nombre y tamano)
        $f1 = ['doc' => ['name' => 'a.pdf', 'size' => 10, 'tmp_name' => '/tmp/aaa']];
        $f2 = ['doc' => ['name' => 'a.pdf', 'size' => 10, 'tmp_name' => '/tmp/bbb']];
        $f3 = ['doc' => ['name' => 'b.pdf', 'size' => 10, 'tmp_name' => '/tmp/aaa']];
        $this->addCase($results, 'archivos_ignora_tmp_name', $hash($base, $form, $f1) === $hash($base, $form, $f2), 'la ruta temporal del archivo no debe afectar el hash');
        $this->addCase($results, 'archivos_cuentan_en_hash', $hash($base, $form, $f1) !== $h0 && $hash($base, $form, $f1) !== $hash($base, $form, $f3),
            'el nombre del archivo debe formar parte del hash');

        // multipart/form-data usa la misma normalizacion que el formulario
        $this->addCase($results, 'multipart_como_formulario',
            $hash($base, ['CONTENT_TYPE' => 'multipart/form-data; boundary=xyz']) === $h0, 'multipart debe normalizarse igual que urlencoded');

        // JSON: cuerpo crudo (php://input), no $_POST
        $json     = ['CONTENT_TYPE' => 'application/json'];
        $crudo    = hash('sha256', (string)file_get_contents('php://input'));
        $hJsonA   = $hash(['a' => '1'], $json);
        $hJsonB   = $hash(['b' => '2', '_token' => 'z'], $json);
        $this->addCase($results, 'json_usa_cuerpo_crudo', $hJsonA === $crudo, 'con application/json el hash debe ser sha256(php://input)');
        $this->addCase($results, 'json_ignora_post', $hJsonA === $hJsonB, 'con application/json $_POST no debe influir en el hash');
        $this->addCase($results, 'json_distinto_de_formulario', $hJsonA !== $h0, 'el hash JSON no debe coincidir con el de un formulario con datos');
        $this->addCase($results, 'fuente_lee_php_input',
            str_contains($this->cuerpoMetodo(self::CLASE_NUCLEO, 'bodyHash'), "file_get_contents('php://input')"),
            'bodyHash() debe leer el cuerpo crudo con file_get_contents(\'php://input\')');

        /************************************/
        // Retorno los datos
        return $results;

    }

    /******************************************************************************/
    /*                                 purge()                                    */
    /******************************************************************************/
    /**
     * `purge()` contra un fixture propio en `core_idempotencia`: filas `zz_test_*` vencidas y vigentes (en
     * proceso y completadas); solo se borran las vencidas y se respeta el limite. Todo ocurre en una
     * transaccion que se revierte en `finally`, mas una limpieza explicita cuya efectividad se verifica.
     *
     * @return array Resultado por caso
     */
    public function purgeTest(){

        $results = [];
        $db      = $this->getDBConn();

        $contar = fn(string $extra = '', array $p = []) => (int)($db->exec(
            'SELECT COUNT(*) AS n FROM '.self::TABLA.' WHERE Clave LIKE ?'.$extra, array_merge([self::PREFIJO.'%'], $p))[0]['n'] ?? -1);
        $crear = function (string $sufijo, int $estado, string $expira) use ($db): void {
            $db->exec('INSERT INTO '.self::TABLA.' (idUsuario, Clave, Ruta, HashCuerpo, Estado, Codigo, Creacion, Expira) VALUES (?,?,?,?,?,0,?,?)',
                [0, self::PREFIJO.$sufijo, 'POST /zz_test', str_repeat('0', 64), $estado, date('Y-m-d H:i:s'), $expira]);
        };

        try {

            // Precondicion: la tabla existe (si no, el instalador de sistema esta pendiente)
            $existe = (int)($db->exec("SELECT COUNT(*) AS n FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = '".self::TABLA."'")[0]['n'] ?? 0);
            $this->addCase($results, 'tabla_existe', $existe === 1, 'falta la tabla '.self::TABLA.' (ejecutar InstallModule() de coreSistemaInstaller)');
            if ($existe !== 1) {
                return $results;
            }
            $this->addCase($results, 'fixture_previo_limpio', $contar() === 0, 'quedaron filas '.self::PREFIJO.'* de una ejecucion anterior');

            // Fixture dentro de una transaccion
            $db->begin();
            $venc   = date('Y-m-d H:i:s', time() - 3600);
            $vigen  = date('Y-m-d H:i:s', time() + 3600);
            $crear('venc_hecha_1', IdempotencyKey::STATE_DONE, $venc);
            $crear('venc_hecha_2', IdempotencyKey::STATE_DONE, $venc);
            $crear('venc_proceso', IdempotencyKey::STATE_RUNNING, $venc);
            $crear('vigente_hecha', IdempotencyKey::STATE_DONE, $vigen);
            $crear('vigente_proceso', IdempotencyKey::STATE_RUNNING, $vigen);
            $this->addCase($results, 'fixture_creado', $contar() === 5, 'se esperaban 5 filas de fixture y hay '.$contar());

            // Purga con limite: no puede borrar mas de lo pedido
            $n1 = IdempotencyKey::purge($db, 1);
            $this->addCase($results, 'purge_respeta_limite', $n1 === 1, 'purge(limit=1) debe borrar exactamente 1 fila vencida y borro '.$n1);

            // Purga completa
            $n2 = IdempotencyKey::purge($db, 100000);
            $this->addCase($results, 'purge_devuelve_borradas', $n2 >= 2, 'tras el lote de 1 debian quedar al menos 2 vencidas por borrar y purge() devolvio '.$n2);
            $this->addCase($results, 'purge_borra_todas_las_vencidas',
                $contar(' AND Expira < ?', [date('Y-m-d H:i:s')]) === 0, 'quedaron filas vencidas del fixture: '.$contar(' AND Expira < ?', [date('Y-m-d H:i:s')]));
            $this->addCase($results, 'purge_conserva_vigentes',
                $contar(' AND Expira >= ?', [date('Y-m-d H:i:s')]) === 2, 'las 2 filas vigentes del fixture debian conservarse y hay '.$contar(' AND Expira >= ?', [date('Y-m-d H:i:s')]));
            $this->addCase($results, 'purge_conserva_vigente_en_proceso',
                $contar(' AND Clave = ?', [self::PREFIJO.'vigente_proceso']) === 1, 'la fila en proceso vigente no debe purgarse');

            // Segunda purga: idempotente sobre el fixture (no hay mas vencidas propias)
            IdempotencyKey::purge($db, 100000);
            $this->addCase($results, 'purge_idempotente', $contar() === 2, 'una segunda purga no debe tocar las vigentes; quedan '.$contar());

            // Conexion rota: devuelve 0 sin lanzar excepcion (la fallida se registra en AuditLogger)
            $this->addCase($results, 'purge_conexion_rota_devuelve_0', IdempotencyKey::purge($this->conexionSimulada(true), 10) === 0,
                'con una conexion que lanza excepcion purge() debe devolver 0');

        } finally {
            // Limpieza: se revierte la transaccion y, por seguridad, se borra el fixture de forma explicita
            try { $db->rollback(); } catch (Throwable $e) { /* sin transaccion activa */ }
            try { $db->exec('DELETE FROM '.self::TABLA.' WHERE Clave LIKE ?', [self::PREFIJO.'%']); } catch (Throwable $e) { /* tabla ausente */ }
        }

        // Verificacion de la limpieza
        try {
            $this->addCase($results, 'fixture_limpiado', $contar() === 0, 'quedaron filas '.self::PREFIJO.'* tras la limpieza: '.$contar());
        } catch (Throwable $e) {
            $this->addCase($results, 'fixture_limpiado', false, 'no se pudo verificar la limpieza: '.$e->getMessage());
        }

        /************************************/
        // Retorno los datos
        return $results;

    }

    /******************************************************************************/
    /*                              guard(): logica                               */
    /******************************************************************************/
    /**
     * Comportamiento de `guard()` en las ramas que no terminan en `exit`: verbos de lectura, mecanismo
     * deshabilitado por configuracion de la ruta, rutas de lectura enrutadas por POST, ausencia de
     * clave, ausencia de conexion y fail-open ante un error de BD (tabla ausente simulada). Las ramas con
     * `Response::error()` (428/409/422) y el replay se verifican por lectura del fuente
     * (`codigosYReplayTest`).
     *
     * @return array Resultado por caso
     */
    public function guardRamasSinExitTest(){

        $results = [];
        $sinHttp = ['HTTP_X_IDEMPOTENCY_KEY' => null];
        $conClave = ['HTTP_X_IDEMPOTENCY_KEY' => self::CLAVE_OK];
        $escritura = ['VERB' => 'POST', 'PATTERN' => '/zz_test/escritura', 'URI' => '/zz_test/escritura', 'HEADERS' => [], 'SESSION.DataInfo.UserID' => 1,
                      'ROUTES' => ['/zz_test/escritura' => [0 => ['POST' => ['zzTesting->Insert', 0, 512]]]]];

        // GET / HEAD / OPTIONS: pasan sin tocar la BD
        foreach (['GET', 'HEAD', 'OPTIONS'] as $verbo) {
            $conn = $this->conexionSimulada(false);
            $r    = $this->conSuperglobales([], $conClave, fn() => IdempotencyKey::guard($this->f3Simulado(['VERB' => $verbo] + $escritura), $conn));
            $this->addCase($results, 'verbo_lectura_'.strtolower($verbo).'_pasa_sin_bd', $r === true && $conn->llamadas === 0,
                $verbo.' no debe registrar clave: devolvio '.var_export($r, true).' con '.$conn->llamadas.' consultas');
        }

        // Ruta de lectura (handler listAll) por POST con clave: no se registra
        $lectura = ['PATTERN' => '/zz_test/listAll', 'URI' => '/zz_test/listAll', 'ROUTES' => ['/zz_test/listAll' => [0 => ['POST' => ['zzTesting->listAll_1', 0, 512]]]]] + $escritura;
        $conn    = $this->conexionSimulada(false);
        $r       = $this->conSuperglobales([], $conClave, fn() => IdempotencyKey::guard($this->f3Simulado($lectura), $conn));
        $this->addCase($results, 'ruta_lectura_post_no_registra', $r === true && $conn->llamadas === 0,
            'una ruta listAll por POST no debe consultar core_idempotencia: devolvio '.var_export($r, true).' con '.$conn->llamadas.' consultas');

        // Escritura sin clave y ruta no exigida: pasa sin tocar la BD
        $conn = $this->conexionSimulada(false);
        $r    = $this->conSuperglobales([], $sinHttp, fn() => IdempotencyKey::guard($this->f3Simulado($escritura), $conn));
        $this->addCase($results, 'sin_clave_ruta_no_exigida_pasa', $r === true && $conn->llamadas === 0,
            'sin clave y ruta no exigida debe continuar sin consultas: devolvio '.var_export($r, true).' con '.$conn->llamadas.' consultas');

        // Con clave pero sin conexion: continua
        $r = $this->conSuperglobales([], $conClave, fn() => IdempotencyKey::guard($this->f3Simulado($escritura), null));
        $this->addCase($results, 'sin_conexion_continua', $r === true, 'sin conexion debe devolver true y devolvio '.var_export($r, true));

        // Fail-open: la BD lanza una excepcion (tabla ausente)
        $conn = $this->conexionSimulada(true);
        $r    = $this->conSuperglobales([], $conClave, fn() => IdempotencyKey::guard($this->f3Simulado($escritura), $conn));
        $this->addCase($results, 'fail_open_tabla_ausente', $r === true && $conn->llamadas >= 1,
            'ante una excepcion de BD el guard debe continuar (true) tras intentar el claim; devolvio '.var_export($r, true).' con '.$conn->llamadas.' consultas');
        $fuente = $this->cuerpoMetodo(self::CLASE_NUCLEO, 'guard');
        $this->addCase($results, 'fail_open_registra_auditoria',
            $this->enOrden($fuente, ['catch (\\Throwable $e)', "AuditLogger::log('IDEMPOTENCY'", 'return true;']),
            'el catch del guard debe registrar en AuditLogger (IDEMPOTENCY) y devolver true');
        // Tras el fail-open no debe quedar una clave reclamada (finish() no hace nada)
        $propiedad = new ReflectionProperty(self::CLASE_NUCLEO, 'currentId');
        $this->addCase($results, 'fail_open_sin_clave_reclamada', $propiedad->getValue() === null, 'tras un fail-open currentId debe ser null');
        $conn = $this->conexionSimulada(false);
        IdempotencyKey::finish(200, '{}');
        $this->addCase($results, 'finish_sin_reclamo_no_hace_nada', $conn->llamadas === 0, 'finish() sin clave reclamada no debe consultar la BD');

        // Deshabilitado por configuracion: el guard lee idempotenciaEnabled
        $this->addCase($results, 'guard_respeta_enabled', str_contains($fuente, "cfg('idempotenciaEnabled', true)"),
            'guard() debe respetar idempotenciaEnabled');

        /************************************/
        // Retorno los datos
        return $results;

    }

    /******************************************************************************/
    /*                       isReadHandler() e isRequired()                       */
    /******************************************************************************/
    /**
     * `isReadHandler()` (privado, por reflexion con un `$f3` simulado): lecturas por POST omitidas
     * (listAll, UpdateList, View, GetID, Resumen*, New, Search*, Export*, con sufijo `_n`), escrituras no
     * omitidas, y casos limite (patron sin resolver, manejador no cadena o sin `->`).
     *
     * @return array Resultado por caso
     */
    public function isReadHandlerTest(){

        $results = [];
        $rutas   = fn($handler) => ['/zz/x' => [0 => ['POST' => [$handler, 0, 512]]]];
        $evalua  = fn($handler, string $verbo = 'POST', string $patron = '/zz/x') => $this->invocar('isReadHandler', [$this->f3Simulado([
            'PATTERN' => $patron, 'VERB' => $verbo, 'ROUTES' => $rutas($handler),
        ])]);

        $lecturas = ['zz->listAll', 'zz->listAll_1', 'zz->UpdateList', 'zz->UpdateList_2', 'zz->View', 'zz->View_3', 'zz->GetID', 'zz->GetID_1',
                     'zz->Resumen', 'zz->Resumen_1', 'zz->ResumenUpdate', 'zz->ResumenUpdate_2', 'zz->New', 'zz->New_1',
                     'zz->SearchFiltro', 'zz->Search', 'zz->ExportExcel', 'zz->Export', 'zz->listall'];
        foreach ($lecturas as $handler) {
            $this->addCase($results, 'lectura_omitida_'.str_replace('->', '_', $handler), $evalua($handler) === true,
                $handler.' debe tratarse como lectura (no se registra)');
        }
        $escrituras = ['zz->Insert', 'zz->Update', 'zz->Delete', 'zz->DelFiles', 'zz->createDoc', 'zz->insertPago', 'zz->Viewer', 'zz->NewDoc', 'zz->listAllMas', 'zz->ResumenX'];
        foreach ($escrituras as $handler) {
            $this->addCase($results, 'escritura_no_omitida_'.str_replace('->', '_', $handler), $evalua($handler) === false,
                $handler.' debe tratarse como escritura (se registra)');
        }

        // Casos limite
        $this->addCase($results, 'limite_patron_no_enrutado', $evalua('zz->listAll', 'POST', '/otro') === false, 'un patron ausente de ROUTES debe tratarse como escritura');
        $this->addCase($results, 'limite_patron_vacio', $evalua('zz->listAll', 'POST', '') === false, 'un patron vacio debe tratarse como escritura');
        $this->addCase($results, 'limite_verbo_sin_manejador', $evalua('zz->listAll', 'DELETE') === false, 'sin manejador para el verbo debe tratarse como escritura');
        $this->addCase($results, 'limite_manejador_sin_flecha', $evalua('listAll') === false, 'un manejador sin "->" debe tratarse como escritura');
        $this->addCase($results, 'limite_manejador_closure', $evalua(function () {}) === false, 'un manejador no cadena debe tratarse como escritura');
        $this->addCase($results, 'limite_routes_no_arreglo', $this->invocar('isReadHandler', [$this->f3Simulado(['PATTERN' => '/zz/x', 'VERB' => 'POST', 'ROUTES' => null])]) === false,
            'ROUTES no arreglo debe tratarse como escritura');

        // Contrato del fuente
        $fuente = $this->cuerpoMetodo(self::CLASE_NUCLEO, 'isReadHandler');
        foreach (['listAll', 'UpdateList', 'View', 'GetID', 'Resumen', 'ResumenUpdate', 'New', 'Search', 'Export'] as $nombre) {
            $this->addCase($results, 'fuente_lista_'.$nombre, str_contains($fuente, $nombre), 'isReadHandler() debe contemplar '.$nombre);
        }

        /************************************/
        // Retorno los datos
        return $results;

    }

    /**
     * `isRequired()` (privado) con el `ConfigAPP::APP['idempotenciaRequiredRoutes']` vigente: formato
     * `"VERBO /patron"` contra `PATTERN` de F3, y que cada ruta exigida exista como alta (`->Insert`, POST)
     * en un instalador y no sea una ruta de lectura.
     *
     * @return array Resultado por caso
     */
    public function rutasExigidasConfiguracionTest(){

        $results = [];

        /*====================================*/
        // Claves de configuracion
        /*====================================*/
        $cfg = ConfigAPP::APP;
        $this->addCase($results, 'cfg_enabled_bool', isset($cfg['idempotenciaEnabled']) && is_bool($cfg['idempotenciaEnabled']), 'idempotenciaEnabled debe existir y ser booleano');
        $this->addCase($results, 'cfg_header', ($cfg['idempotenciaHeaderName'] ?? '') === 'X-Idempotency-Key', 'idempotenciaHeaderName debe ser X-Idempotency-Key');
        $this->addCase($results, 'cfg_field', ($cfg['idempotenciaFieldName'] ?? '') === '_idem', 'idempotenciaFieldName debe ser _idem');
        $this->addCase($results, 'cfg_ttl', is_int($cfg['idempotenciaTtl'] ?? null) && $cfg['idempotenciaTtl'] >= 60, 'idempotenciaTtl debe ser un entero >= 60');
        $this->addCase($results, 'cfg_timeout', is_int($cfg['idempotenciaTimeout'] ?? null) && $cfg['idempotenciaTimeout'] >= 10, 'idempotenciaTimeout debe ser un entero >= 10');
        $this->addCase($results, 'cfg_wait', is_int($cfg['idempotenciaWait'] ?? null) && $cfg['idempotenciaWait'] >= 0 && $cfg['idempotenciaWait'] <= $cfg['idempotenciaTimeout'],
            'idempotenciaWait debe ser un entero entre 0 y idempotenciaTimeout');
        $this->addCase($results, 'cfg_required_routes_arreglo', isset($cfg['idempotenciaRequiredRoutes']) && is_array($cfg['idempotenciaRequiredRoutes']),
            'idempotenciaRequiredRoutes debe existir y ser un arreglo');

        /*====================================*/
        // Rutas exigidas: pagos de facturacion y altas de movimientos de bodega
        /*====================================*/
        $exigidas = (array)($cfg['idempotenciaRequiredRoutes'] ?? []);
        $esperadas = self::RUTAS_EXIGIDAS;
        $this->addCase($results, 'required_incluye_esperadas', array_diff($esperadas, $exigidas) === [],
            'faltan rutas exigidas: '.implode(', ', array_diff($esperadas, $exigidas)));
        $this->addCase($results, 'required_sin_extras_inesperadas', array_diff($exigidas, $esperadas) === [],
            'hay rutas exigidas no previstas (revisar clientes antes de exigirlas): '.implode(', ', array_diff($exigidas, $esperadas)));
        $this->addCase($results, 'required_sin_duplicados', count($exigidas) === count(array_unique($exigidas)), 'idempotenciaRequiredRoutes tiene rutas repetidas');

        $instaladores = $this->rutasInstaladores();
        $this->addCase($results, 'instaladores_leidos', !empty($instaladores), 'no se pudieron leer las rutas de los instaladores');
        $verbos = ['1' => 'GET', '2' => 'POST', '3' => 'DELETE', '4' => 'PUT'];
        foreach ($exigidas as $ruta) {
            $nombre = preg_replace('/[^A-Za-z0-9]+/', '_', (string)$ruta);
            // Formato "VERBO /patron" (sin query ni espacios finales)
            $ok = is_string($ruta) && preg_match('#^(POST|PUT|DELETE) /[A-Za-z0-9_/\-]+$#', $ruta) === 1;
            $this->addCase($results, 'formato_'.$nombre, $ok, '"'.$ruta.'" debe tener el formato "POST /ruta" (verbo + patron de F3 con "/" inicial)');
            if (!$ok) {
                continue;
            }
            [$verbo, $patron] = explode(' ', $ruta, 2);
            // Existe como alta en un instalador (idMetodo 2 = POST, ->Insert)
            $handler = $instaladores[array_search($verbo, $verbos).' '.$patron] ?? null;
            $this->addCase($results, 'existe_en_instalador_'.$nombre, $handler !== null, '"'.$ruta.'" no existe en ningun instalador (idMetodo '.array_search($verbo, $verbos).')');
            $this->addCase($results, 'es_alta_'.$nombre, is_string($handler) && preg_match('/->Insert$/', $handler) === 1,
                '"'.$ruta.'" debe ser un alta (->Insert) y es '.var_export($handler, true));
            // No es una lectura (isReadHandler la omitiria antes de exigir la clave)
            $f3 = $this->f3Simulado(['PATTERN' => $patron, 'VERB' => $verbo, 'ROUTES' => [$patron => [0 => [$verbo => [(string)$handler, 0, 512]]]]]);
            $this->addCase($results, 'no_es_lectura_'.$nombre, $this->invocar('isReadHandler', [$f3]) === false, '"'.$ruta.'" se trataria como lectura y la clave nunca se exigiria');
            // isRequired() la reconoce con el formato configurado
            $this->addCase($results, 'isRequired_reconoce_'.$nombre,
                $this->invocar('isRequired', [$this->f3Simulado(['VERB' => $verbo, 'PATTERN' => $patron])]) === true, 'isRequired() debe reconocer "'.$ruta.'"');
            // No se exige a rutas vecinas (editar / borrar / otro verbo)
            $this->addCase($results, 'isRequired_no_exige_update_'.$nombre,
                $this->invocar('isRequired', [$this->f3Simulado(['VERB' => 'POST', 'PATTERN' => $patron.'/update'])]) === false, 'la ruta de edicion de "'.$ruta.'" no debe exigirse');
            $this->addCase($results, 'isRequired_no_exige_get_'.$nombre,
                $this->invocar('isRequired', [$this->f3Simulado(['VERB' => 'GET', 'PATTERN' => $patron])]) === false, 'el GET de "'.$ruta.'" no debe exigirse');
            $this->addCase($results, 'isRequired_no_exige_delete_'.$nombre,
                $this->invocar('isRequired', [$this->f3Simulado(['VERB' => 'DELETE', 'PATTERN' => $patron])]) === false, 'el DELETE de "'.$ruta.'" no debe exigirse');
        }
        $this->addCase($results, 'isRequired_ruta_ajena', $this->invocar('isRequired', [$this->f3Simulado(['VERB' => 'POST', 'PATTERN' => '/zz/otra'])]) === false,
            'una ruta no configurada no debe exigirse');

        /*====================================*/
        // Clientes: las vistas de las rutas exigidas envian por $.ajax (SendDataForms) y el JS anade la cabecera
        /*====================================*/
        $vistas = [
            'pagos'       => $this->rutaRaiz('admin/app/modules/facturacion/views/gestionDocumentos-Resumen-Pagos-formNew.php'),
            'movimientos' => $this->rutaRaiz('admin/app/modules/bodegas/views/bodegasMovimiento-formNew.php'),
        ];
        foreach ($vistas as $nombre => $ruta) {
            $fuente = $this->codigoFuente($ruta);
            $this->addCase($results, 'cliente_'.$nombre.'_usa_SendDataForms', $fuente !== '' && str_contains($fuente, 'SendDataForms(Metodo, Direccion, Informacion, Options)')
                && !preg_match('/fetch\(|XMLHttpRequest|\.submit\(\)/', $fuente),
                'el formulario de alta de '.$nombre.' debe enviar por SendDataForms ($.ajax) y no por fetch/XHR/submit nativo');
        }
        $js = $this->codigoFuente($this->rutaRaiz('admin/public/js/functions_v2.js'));
        $this->addCase($results, 'cliente_sendAjaxForm_usa_ajax', str_contains($js, '$.ajax(config)'), 'sendAjaxForm() debe enviar con $.ajax para pasar por el ajaxPrefilter');

        /************************************/
        // Retorno los datos
        return $results;

    }

    /******************************************************************************/
    /*                    ESTRUCTURA: integracion y respuestas                    */
    /******************************************************************************/
    /**
     * Integracion estatica: `guard` en `ControllerBase::beforeroute` tras `CsrfToken::guard` y protegido
     * por `class_exists`; `Response::json/direct/fileData` llaman a `closeIdempotency` antes de emitir la
     * respuesta; `closeIdempotency` delega en `IdempotencyKey::finish`; las rutas con salida (`exit`) del
     * guard devuelven 409/422/428 y el replay marca `Idempotent-Replay: true`; la cabecera se declara en
     * CORS.
     *
     * @return array Resultado por caso
     */
    public function integracionYCodigosTest(){

        $results = [];

        /*====================================*/
        // ControllerBase::beforeroute
        /*====================================*/
        $before = $this->cuerpoMetodo('ControllerBase', 'beforeroute');
        $this->addCase($results, 'beforeroute_leido', $before !== '', 'no se pudo leer ControllerBase::beforeroute()');
        $this->addCase($results, 'beforeroute_guard_tras_csrf',
            $this->enOrden($before, ['CsrfToken::guard($f3)', 'IdempotencyKey::guard($f3, $this->DBConn)']),
            'IdempotencyKey::guard($f3, $this->DBConn) debe invocarse DESPUES de CsrfToken::guard($f3)');
        $this->addCase($results, 'beforeroute_guard_protegido',
            $this->enOrden($before, ["class_exists('IdempotencyKey')", 'IdempotencyKey::guard']),
            'la llamada a IdempotencyKey::guard debe protegerse con class_exists');
        $this->addCase($results, 'guard_una_sola_vez_en_controlbase',
            substr_count($this->codigoFuente($this->rutaRaiz('vendors/application/controller/ControllerBase.php')), 'IdempotencyKey::guard(') === 1,
            'ControllerBase debe invocar IdempotencyKey::guard() una unica vez');

        /*====================================*/
        // Response: cierre de la clave
        /*====================================*/
        foreach (['json', 'direct', 'fileData'] as $metodo) {
            $cuerpo = $this->cuerpoMetodo('Response', $metodo);
            $this->addCase($results, 'response_'.$metodo.'_cierra_clave',
                $cuerpo !== '' && str_contains($cuerpo, 'self::closeIdempotency('), 'Response::'.$metodo.'() debe llamar a closeIdempotency()');
            $this->addCase($results, 'response_'.$metodo.'_cierra_antes_de_emitir',
                $this->enOrden($cuerpo, ['self::closeIdempotency(', 'echo ']),
                'Response::'.$metodo.'() debe cerrar la clave ANTES de hacer echo de la respuesta');
        }
        $cierre = $this->cuerpoMetodo('Response', 'closeIdempotency');
        $this->addCase($results, 'response_closeIdempotency_delega',
            $this->enOrden($cierre, ["class_exists('IdempotencyKey', false)", 'IdempotencyKey::finish(']),
            'closeIdempotency() debe delegar en IdempotencyKey::finish() solo si la clase esta cargada');
        $this->addCase($results, 'response_cors_cabecera',
            str_contains($this->codigoFuente($this->rutaRaiz('vendors/application/utils/Response.php')), 'X-Idempotency-Key'),
            'Response::json debe permitir la cabecera X-Idempotency-Key en Access-Control-Allow-Headers');

        /*====================================*/
        // Codigos de respuesta del guard y replay (rutas con exit: solo lectura de fuente)
        /*====================================*/
        $guard  = $this->cuerpoMetodo(self::CLASE_NUCLEO, 'guard');
        $replay = $this->cuerpoMetodo(self::CLASE_NUCLEO, 'replay');
        $this->addCase($results, 'codigo_428_ruta_exigida',
            $this->enOrden($guard, ['self::isRequired($f3)', "Response::error('Falta la clave de idempotencia", '428']),
            'una ruta exigida sin clave debe responder 428 mediante Response::error');
        $this->addCase($results, 'codigo_422_cuerpo_distinto',
            $this->enOrden($guard, ['hash_equals(', "Response::error('La clave de idempotencia ya se us", '422']),
            'la misma clave con otro cuerpo debe responder 422 (comparacion con hash_equals)');
        $this->addCase($results, 'codigo_409_en_proceso',
            $this->enOrden($guard, ['usleep(', 'while (microtime(true) < $deadline)', "Response::error('La operación ya se está procesando", '409']),
            'una clave en proceso tras la espera debe responder 409');
        $this->addCase($results, 'replay_si_completada',
            $this->enOrden($guard, ['self::STATE_DONE', 'self::replay($row)']),
            'una clave completada debe reproducir la respuesta guardada');
        $this->addCase($results, 'replay_cabecera_y_exit',
            str_contains($replay, "header('Idempotent-Replay: true')") && $this->enOrden($replay, ['echo $body', 'exit;']),
            'replay() debe enviar Idempotent-Replay: true, el cuerpo guardado y terminar');
        $this->addCase($results, 'retoma_en_proceso_vencida',
            $this->enOrden($guard, ["'UPDATE '.self::TABLE.' SET Expira", 'Estado = ? AND Expira < ?']),
            'una clave en proceso vencida debe retomarse con UPDATE atomico (Estado = en proceso AND Expira vencida)');
        $this->addCase($results, 'claim_atomico_insert_ignore', str_contains($guard, 'INSERT IGNORE INTO'),
            'el claim debe ser un INSERT IGNORE atomico sobre la clave unica');

        $finish = $this->cuerpoMetodo(self::CLASE_NUCLEO, 'finish');
        $this->addCase($results, 'finish_2xx_guarda_respuesta',
            $this->enOrden($finish, ['$status >= 200 && $status < 300', 'Respuesta = ?', 'self::STATE_DONE']),
            'finish() debe guardar la respuesta en los 2xx');
        $this->addCase($results, 'finish_error_libera_clave',
            $this->enOrden($finish, ['} else {', "'DELETE FROM '.self::TABLE"]),
            'finish() debe liberar (DELETE) la clave en los >= 400 para permitir reintentar');
        $this->addCase($results, 'finish_limita_tamano', str_contains($finish, 'self::MAX_BODY'), 'finish() debe limitar el cuerpo guardado a MAX_BODY');
        $this->addCase($results, 'shutdown_cierra_salidas_sin_response',
            str_contains($this->cuerpoMetodo(self::CLASE_NUCLEO, 'registerShutdown'), 'register_shutdown_function')
            && str_contains($this->cuerpoMetodo(self::CLASE_NUCLEO, 'registerShutdown'), 'self::finish('),
            'registerShutdown() debe cerrar la clave en salidas que no pasan por Response');

        /************************************/
        // Retorno los datos
        return $results;

    }

    /******************************************************************************/
    /*                    TABLA, INSTALADOR, CRON Y CLIENTE JS                    */
    /******************************************************************************/
    /**
     * Instalador de `sistema`: tabla `core_idempotencia` en `listTables()` con las columnas que usa
     * `IdempotencyKey` y los indices de `optimizeTables()` (UNIQUE `(idUsuario, Clave, Ruta)` e indice por
     * `Expira`); el indice vivo en la BD; cron `idempotenciaPurgaCron` con `ListDataCron()`/`Run()`; y el
     * cliente JS (`X-Idempotency-Key`, `$.ajaxPrefilter`, excepcion `idempotent: false`).
     *
     * @return array Resultado por caso
     */
    public function tablaCronYClienteTest(){

        $results = [];

        /*====================================*/
        // Instalador: tabla e indices (metodos puros, sin constructor ni BD)
        /*====================================*/
        $existeInstalador = class_exists('coreSistemaInstaller');
        $this->addCase($results, 'instalador_cargado', $existeInstalador, 'la clase coreSistemaInstaller no esta disponible');
        if ($existeInstalador) {
            $instalador = (new ReflectionClass('coreSistemaInstaller'))->newInstanceWithoutConstructor();
            $tabla = null;
            foreach ($instalador->listTables() as $t) {
                if (($t['table'] ?? '') === self::TABLA) {
                    $tabla = $t;
                }
            }
            $this->addCase($results, 'listTables_incluye_tabla', $tabla !== null, 'listTables() debe declarar la tabla '.self::TABLA);
            if ($tabla !== null) {
                $this->addCase($results, 'tabla_clave_primaria', ($tabla['primaryKey'] ?? '') === 'idIdem', 'la clave primaria debe ser idIdem');
                foreach (['idIdem', 'idUsuario', 'Clave', 'Ruta', 'HashCuerpo', 'Estado', 'Codigo', 'Respuesta', 'Creacion', 'Expira'] as $columna) {
                    $this->addCase($results, 'tabla_columna_'.$columna, str_contains((string)$tabla['data'], '`'.$columna.'`'), 'falta la columna '.$columna);
                }
                $this->addCase($results, 'tabla_clave_64', str_contains((string)$tabla['data'], '`Clave` varchar(64)'), 'Clave debe ser varchar(64) (maximo del formato)');
                $this->addCase($results, 'tabla_ruta_190', str_contains((string)$tabla['data'], '`Ruta` varchar(190)'), 'Ruta debe ser varchar(190) (route() trunca a 190)');
                $this->addCase($results, 'tabla_hash_64', str_contains((string)$tabla['data'], '`HashCuerpo` char(64)'), 'HashCuerpo debe ser char(64) (sha256 hexadecimal)');
                $this->addCase($results, 'tabla_respuesta_mediumtext', str_contains((string)$tabla['data'], '`Respuesta` mediumtext'), 'Respuesta debe ser mediumtext (hasta 1 MB)');
            }
            $optimizaciones = implode("\n", $instalador->optimizeTables());
            $this->addCase($results, 'indice_unique_usuario_clave_ruta',
                str_contains($optimizaciones, 'ALTER TABLE '.self::TABLA)
                && str_contains($optimizaciones, 'ADD UNIQUE INDEX IF NOT EXISTS uk_idem_usuario_clave_ruta (idUsuario, Clave, Ruta)'),
                'optimizeTables() debe crear UNIQUE (idUsuario, Clave, Ruta) de forma idempotente');
            $this->addCase($results, 'indice_expira', str_contains($optimizaciones, 'ADD INDEX IF NOT EXISTS idx_idem_expira (Expira)'),
                'optimizeTables() debe crear el indice por Expira (purga)');
        }

        /*====================================*/
        // Base de datos: tabla e indices vivos
        /*====================================*/
        try {
            $db    = $this->getDBConn();
            $filas = $db->exec("SHOW INDEX FROM ".self::TABLA." WHERE Key_name = 'uk_idem_usuario_clave_ruta'");
            $cols  = [];
            $unico = false;
            foreach ($filas as $f) {
                $cols[(int)$f['Seq_in_index']] = $f['Column_name'];
                $unico = (int)$f['Non_unique'] === 0;
            }
            ksort($cols);
            $this->addCase($results, 'bd_indice_unique_vivo', $unico && array_values($cols) === ['idUsuario', 'Clave', 'Ruta'],
                'la BD debe tener UNIQUE (idUsuario, Clave, Ruta) y tiene ('.implode(',', $cols).'); ejecutar InstallModule() de coreSistemaInstaller');
        } catch (Throwable $e) {
            $this->addCase($results, 'bd_indice_unique_vivo', false, 'no se pudo consultar '.self::TABLA.': '.$e->getMessage());
        }

        /*====================================*/
        // Cron de purga
        /*====================================*/
        $rutaCron = $this->rutaModulo('../cron/idempotenciaPurgaCron.php');
        $fuenteCron = $this->codigoFuente($rutaCron);
        $this->addCase($results, 'cron_clase', str_contains($fuenteCron, 'class idempotenciaPurgaCron'), 'falta la clase idempotenciaPurgaCron');
        $this->addCase($results, 'cron_listdata_y_run',
            str_contains($fuenteCron, 'public static function ListDataCron') && str_contains($fuenteCron, 'public function Run('),
            'el cron debe declarar ListDataCron() (static) y Run()');
        $this->addCase($results, 'cron_usa_purge', str_contains($fuenteCron, 'IdempotencyKey::purge('), 'Run() debe purgar con IdempotencyKey::purge()');
        if (class_exists('idempotenciaPurgaCron', false) || $fuenteCron !== '') {
            if (!class_exists('idempotenciaPurgaCron', false)) {
                require_once $rutaCron;   // solo declara la clase
            }
            $meta = idempotenciaPurgaCron::ListDataCron();
            $this->addCase($results, 'cron_metadatos',
                trim((string)($meta['Nombre'] ?? '')) !== '' && preg_match('/^(\S+\s+){4}\S+$/', trim((string)($meta['Expresion'] ?? ''))) === 1
                && is_int($meta['Timeout'] ?? null) && $meta['Timeout'] > 0,
                'ListDataCron() debe declarar Nombre, Expresion cron de 5 campos y Timeout entero positivo');
        }

        /*====================================*/
        // Cliente JS
        /*====================================*/
        $js = $this->codigoFuente($this->rutaRaiz('admin/public/js/functions_v2.js'));
        $this->addCase($results, 'js_cabecera', str_contains($js, "const HEADER = 'X-Idempotency-Key'"), 'functions_v2.js debe definir la cabecera X-Idempotency-Key');
        $this->addCase($results, 'js_prefilter', str_contains($js, '$.ajaxPrefilter(function (opts, orig, jqXHR)'), 'functions_v2.js debe registrar un $.ajaxPrefilter');
        $this->addCase($results, 'js_omite_lecturas', str_contains($js, "verb === 'GET' || verb === 'HEAD' || verb === 'OPTIONS'"), 'el prefilter no debe poner clave en GET/HEAD/OPTIONS');
        $this->addCase($results, 'js_excepcion_idempotent_false', str_contains($js, 'opts.idempotent === false'), 'debe poder excluirse una llamada con idempotent: false');
        $this->addCase($results, 'js_campos_seguridad_fuera_de_huella', str_contains($js, "const FIELDS = ['_token', '_idem']"), 'la huella debe excluir _token y _idem (igual que bodyHash en servidor)');
        $this->addCase($results, 'js_descarta_clave_en_exito', str_contains($js, 'jqXHR.done(function () { delete pending[fp]; })'), 'la clave debe descartarse al recibir 2xx');

        /************************************/
        // Retorno los datos
        return $results;

    }

}
